<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || $_SESSION['user_type'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Get current user data
$currentUser = getCurrentUser($pdo);

// Set page title
$pageTitle = "Supervisor Management";
$breadcrumb = ['Supervisors'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_supervisor'])) {
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $department = sanitize($_POST['department']);
        $designation = sanitize($_POST['designation']);
        $staffId = sanitize($_POST['staff_id']);
        $specialization = sanitize($_POST['specialization']);
        $maxStudents = (int)$_POST['max_students'];
        
        // Generate username from email
        $username = explode('@', $email)[0];
        
        // Check if email already exists
        if (emailExists($pdo, $email)) {
            $_SESSION['error'] = "Email already registered. Please use a different email.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Create user account
                $sql = "INSERT INTO users (username, email, password, user_type, first_name, last_name, phone, department, status, email_verified) 
                        VALUES (?, ?, ?, 'supervisor', ?, ?, ?, ?, 'active', 1)";
                $stmt = $pdo->prepare($sql);
                $defaultPassword = hashPassword('password123'); // Default password
                $stmt->execute([$username, $email, $defaultPassword, $firstName, $lastName, $phone, $department]);
                
                $userId = $pdo->lastInsertId();
                
                // Create supervisor record
                $sql = "INSERT INTO supervisors (user_id, staff_id, department, designation, specialization, max_students) 
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$userId, $staffId, $department, $designation, $specialization, $maxStudents]);
                
                // Send welcome notification
                sendSystemNotification($pdo, $userId, 'Welcome to CAMS', 
                    "Your supervisor account has been created. You can login with your email and default password: password123", 
                    'success');
                
                $pdo->commit();
                $_SESSION['success'] = "Supervisor added successfully! Default password: password123";
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error'] = "Failed to add supervisor: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['update_supervisor'])) {
        $supervisorId = sanitize($_POST['supervisor_id']);
        $maxStudents = (int)$_POST['max_students'];
        $availability = sanitize($_POST['availability']);
        $status = sanitize($_POST['status']);
        
        // Update supervisor
        $stmt = $pdo->prepare("UPDATE supervisors SET max_students = ?, availability = ? WHERE supervisor_id = ?");
        $stmt->execute([$maxStudents, $availability, $supervisorId]);
        
        // Update user status
        $stmt = $pdo->prepare("UPDATE users u JOIN supervisors s ON u.user_id = s.user_id 
                              SET u.status = ? WHERE s.supervisor_id = ?");
        $stmt->execute([$status, $supervisorId]);
        
        $_SESSION['success'] = "Supervisor updated successfully!";
    }
    
    if (isset($_POST['delete_supervisor'])) {
        $supervisorId = sanitize($_POST['supervisor_id']);
        
        // Check if supervisor has students
        $stmt = $pdo->prepare("SELECT COUNT(*) as student_count FROM students WHERE supervisor_id = ?");
        $stmt->execute([$supervisorId]);
        $studentCount = $stmt->fetch()['student_count'];
        
        if ($studentCount > 0) {
            $_SESSION['error'] = "Cannot delete supervisor with assigned students. Please reassign students first.";
        } else {
            // Get user ID
            $stmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
            $stmt->execute([$supervisorId]);
            $supervisor = $stmt->fetch();
            
            if ($supervisor) {
                // Delete supervisor record
                $stmt = $pdo->prepare("DELETE FROM supervisors WHERE supervisor_id = ?");
                $stmt->execute([$supervisorId]);
                
                // Update user type to student (or delete user)
                $stmt = $pdo->prepare("UPDATE users SET user_type = 'inactive_supervisor', status = 'inactive' WHERE user_id = ?");
                $stmt->execute([$supervisor['user_id']]);
                
                $_SESSION['success'] = "Supervisor removed successfully!";
            }
        }
    }
    
    // Redirect to avoid form resubmission
    header('Location: supervisors.php');
    exit();
}

// Get action from URL
$action = isset($_GET['action']) ? sanitize($_GET['action']) : 'list';
$supervisorId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch supervisors data
if ($action == 'list' || $action == 'delete') {
    $stmt = $pdo->prepare("
        SELECT sp.*, u.first_name, u.last_name, u.email, u.phone, u.status as user_status,
               (SELECT COUNT(*) FROM students WHERE supervisor_id = sp.supervisor_id) as student_count
        FROM supervisors sp
        JOIN users u ON sp.user_id = u.user_id
        ORDER BY sp.created_at DESC
    ");
    $stmt->execute();
    $supervisors = $stmt->fetchAll();
}

// Fetch specific supervisor for edit/view
if ($supervisorId > 0 && ($action == 'edit' || $action == 'view')) {
    $stmt = $pdo->prepare("
        SELECT sp.*, u.*
        FROM supervisors sp
        JOIN users u ON sp.user_id = u.user_id
        WHERE sp.supervisor_id = ?
    ");
    $stmt->execute([$supervisorId]);
    $supervisor = $stmt->fetch();
    
    if (!$supervisor) {
        $_SESSION['error'] = "Supervisor not found!";
        header('Location: supervisors.php');
        exit();
    }
    
    // Get supervisor's students
    $stmt = $pdo->prepare("
        SELECT s.*, u.first_name, u.last_name, u.email, u.course
        FROM students s
        JOIN users u ON s.user_id = u.user_id
        WHERE s.supervisor_id = ?
        ORDER BY s.student_id DESC
    ");
    $stmt->execute([$supervisorId]);
    $supervisorStudents = $stmt->fetchAll();
    
    // Get supervisor's evaluations
    $stmt = $pdo->prepare("
        SELECT e.*, u.first_name, u.last_name, s.student_number
        FROM evaluations e
        JOIN students s ON e.student_id = s.student_id
        JOIN users u ON s.user_id = u.user_id
        WHERE e.supervisor_id = ?
        ORDER BY e.evaluation_date DESC
        LIMIT 10
    ");
    $stmt->execute([$supervisorId]);
    $supervisorEvaluations = $stmt->fetchAll();
}

// Include header
include '../includes/header.php';
?>

<div class="dashboard-content">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title mb-2">
                    <i class="fas fa-user-tie me-2"></i><?php echo $pageTitle; ?>
                </h1>
                <p class="text-muted mb-0">Manage academic supervisors and their assignments</p>
            </div>
            <div class="col-md-6 text-end">
                <?php if ($action == 'list'): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSupervisorModal">
                        <i class="fas fa-user-plus me-1"></i> Add Supervisor
                    </button>
                    <button class="btn btn-outline-primary" onclick="exportSupervisors()">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                <?php else: ?>
                    <a href="supervisors.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-1"></i> Back to List
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($action == 'list'): ?>
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon me-3">
                                <i class="fas fa-user-tie fa-2x"></i>
                            </div>
                            <div>
                                <?php
                                $totalSupervisors = count($supervisors);
                                $activeSupervisors = count(array_filter($supervisors, fn($s) => $s['user_status'] == 'active'));
                                ?>
                                <h2 class="stat-number mb-0"><?php echo $totalSupervisors; ?></h2>
                                <p class="stat-label mb-0">Total Supervisors</p>
                                <small class="opacity-75"><?php echo $activeSupervisors; ?> active</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon me-3">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                            <div>
                                <?php
                                $totalStudents = array_sum(array_column($supervisors, 'student_count'));
                                $avgStudents = $totalSupervisors > 0 ? round($totalStudents / $totalSupervisors, 1) : 0;
                                ?>
                                <h2 class="stat-number mb-0"><?php echo $totalStudents; ?></h2>
                                <p class="stat-label mb-0">Assigned Students</p>
                                <small class="opacity-75">Avg: <?php echo $avgStudents; ?> per supervisor</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon me-3">
                                <i class="fas fa-chart-pie fa-2x"></i>
                            </div>
                            <div>
                                <?php
                                $availableSupervisors = count(array_filter($supervisors, 
                                    fn($s) => $s['availability'] == 'available' && $s['user_status'] == 'active'));
                                ?>
                                <h2 class="stat-number mb-0"><?php echo $availableSupervisors; ?></h2>
                                <p class="stat-label mb-0">Available</p>
                                <small class="opacity-75">Ready for assignments</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon me-3">
                                <i class="fas fa-exclamation-triangle fa-2x"></i>
                            </div>
                            <div>
                                <?php
                                $fullSupervisors = count(array_filter($supervisors, 
                                    fn($s) => $s['availability'] == 'full' && $s['user_status'] == 'active'));
                                ?>
                                <h2 class="stat-number mb-0"><?php echo $fullSupervisors; ?></h2>
                                <p class="stat-label mb-0">At Capacity</p>
                                <small class="opacity-75">Cannot accept more students</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Supervisors Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list me-2"></i>Supervisor Directory
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <input type="text" class="form-control form-control-sm" id="searchSupervisors" 
                           placeholder="Search supervisors..." style="width: 200px;">
                    <select class="form-select form-select-sm" id="filterDepartment" style="width: 150px;">
                        <option value="">All Departments</option>
                        <?php
                        $departments = array_unique(array_column($supervisors, 'department'));
                        sort($departments);
                        foreach ($departments as $dept):
                            if ($dept):
                        ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>">
                            <?php echo htmlspecialchars($dept); ?>
                        </option>
                        <?php endif; endforeach; ?>
                    </select>
                    <select class="form-select form-select-sm" id="filterAvailability" style="width: 150px;">
                        <option value="">All Status</option>
                        <option value="available">Available</option>
                        <option value="limited">Limited</option>
                        <option value="full">Full</option>
                        <option value="unavailable">Unavailable</option>
                    </select>
                </div>
            </div>
            
            <div class="card-body p-0">
                <?php if (empty($supervisors)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                        <h4>No Supervisors Found</h4>
                        <p class="text-muted">Add your first supervisor to get started.</p>
                        <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#addSupervisorModal">
                            <i class="fas fa-user-plus me-1"></i> Add Supervisor
                        </button>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="supervisorsTable">
                            <thead>
                                <tr>
                                    <th>Supervisor</th>
                                    <th>Department</th>
                                    <th>Contact</th>
                                    <th>Students</th>
                                    <th>Capacity</th>
                                    <th>Availability</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($supervisors as $sup): ?>
                                    <tr data-department="<?php echo htmlspecialchars($sup['department']); ?>"
                                        data-availability="<?php echo $sup['availability']; ?>">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle bg-warning text-white me-3">
                                                    <?php echo strtoupper(substr($sup['first_name'], 0, 1) . substr($sup['last_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($sup['first_name'] . ' ' . $sup['last_name']); ?></strong>
                                                    <div class="text-muted small">
                                                        <i class="fas fa-id-badge me-1"></i> <?php echo $sup['staff_id']; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($sup['department']); ?>
                                            <?php if ($sup['designation']): ?>
                                                <br><small class="text-muted"><?php echo $sup['designation']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 200px;">
                                                <i class="fas fa-envelope me-1"></i> <?php echo $sup['email']; ?><br>
                                                <?php if ($sup['phone']): ?>
                                                    <i class="fas fa-phone me-1"></i> <?php echo $sup['phone']; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-2">
                                                    <strong class="text-primary"><?php echo $sup['student_count']; ?></strong>
                                                </div>
                                                <div class="progress flex-grow-1" style="height: 6px;">
                                                    <?php
                                                    $utilization = $sup['max_students'] > 0 ? 
                                                        round(($sup['student_count'] / $sup['max_students']) * 100) : 0;
                                                    $progressColor = 'bg-success';
                                                    if ($utilization >= 80) $progressColor = 'bg-warning';
                                                    if ($utilization >= 100) $progressColor = 'bg-danger';
                                                    ?>
                                                    <div class="progress-bar <?php echo $progressColor; ?>" 
                                                         role="progressbar" style="width: <?php echo min($utilization, 100); ?>%">
                                                    </div>
                                                </div>
                                            </div>
                                            <small class="text-muted"><?php echo $utilization; ?>% utilized</small>
                                        </td>
                                        <td>
                                            <?php echo $sup['student_count']; ?>/<?php echo $sup['max_students']; ?>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo $sup['max_students'] - $sup['student_count']; ?> slots available
                                            </small>
                                        </td>
                                        <td>
                                            <?php
                                            $availabilityBadge = 'secondary';
                                            $availabilityText = ucfirst($sup['availability']);
                                            switch($sup['availability']) {
                                                case 'available': $availabilityBadge = 'success'; break;
                                                case 'limited': $availabilityBadge = 'warning'; break;
                                                case 'full': $availabilityBadge = 'danger'; break;
                                                case 'unavailable': $availabilityBadge = 'secondary'; break;
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $availabilityBadge; ?>">
                                                <?php echo $availabilityText; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $statusBadge = 'secondary';
                                            switch($sup['user_status']) {
                                                case 'active': $statusBadge = 'success'; break;
                                                case 'pending': $statusBadge = 'warning'; break;
                                                case 'inactive': $statusBadge = 'secondary'; break;
                                                case 'suspended': $statusBadge = 'danger'; break;
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $statusBadge; ?>">
                                                <?php echo ucfirst($sup['user_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="supervisors.php?action=view&id=<?php echo $sup['supervisor_id']; ?>" 
                                                   class="btn btn-outline-primary" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="supervisors.php?action=edit&id=<?php echo $sup['supervisor_id']; ?>" 
                                                   class="btn btn-outline-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button class="btn btn-outline-danger" 
                                                        onclick="confirmDelete(<?php echo $sup['supervisor_id']; ?>, '<?php echo htmlspecialchars($sup['first_name'] . ' ' . $sup['last_name']); ?>')"
                                                        title="Delete" <?php echo $sup['student_count'] > 0 ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($supervisors)): ?>
                <div class="card-footer">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <small class="text-muted">
                                Showing <?php echo count($supervisors); ?> supervisors
                            </small>
                        </div>
                        <div class="col-md-6 text-end">
                            <nav aria-label="Page navigation">
                                <ul class="pagination pagination-sm mb-0 justify-content-end">
                                    <li class="page-item disabled">
                                        <a class="page-link" href="#" tabindex="-1">Previous</a>
                                    </li>
                                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                                    <li class="page-item">
                                        <a class="page-link" href="#">Next</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (($action == 'view' || $action == 'edit') && isset($supervisor)): ?>
        <!-- Supervisor Details View/Edit -->
        <div class="row">
            <!-- Left Column: Supervisor Information -->
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-tie me-2"></i>Supervisor Profile
                        </h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <div class="avatar-circle-xl bg-warning text-white mx-auto mb-3">
                                <?php echo strtoupper(substr($supervisor['first_name'], 0, 1) . substr($supervisor['last_name'], 0, 1)); ?>
                            </div>
                            <h4><?php echo htmlspecialchars($supervisor['first_name'] . ' ' . $supervisor['last_name']); ?></h4>
                            <p class="text-muted mb-0">
                                <?php echo $supervisor['designation'] ?: 'Supervisor'; ?>
                                <?php if ($supervisor['department']): ?>
                                    <br><?php echo $supervisor['department']; ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-id-badge me-2 text-primary"></i> Staff ID</span>
                                <strong><?php echo $supervisor['staff_id']; ?></strong>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-envelope me-2 text-primary"></i> Email</span>
                                <a href="mailto:<?php echo $supervisor['email']; ?>" class="text-decoration-none">
                                    <?php echo $supervisor['email']; ?>
                                </a>
                            </div>
                            <?php if ($supervisor['phone']): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-phone me-2 text-primary"></i> Phone</span>
                                <a href="tel:<?php echo $supervisor['phone']; ?>" class="text-decoration-none">
                                    <?php echo $supervisor['phone']; ?>
                                </a>
                            </div>
                            <?php endif; ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-calendar me-2 text-primary"></i> Member Since</span>
                                <span><?php echo date('M d, Y', strtotime($supervisor['created_at'])); ?></span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-users me-2 text-primary"></i> Current Students</span>
                                <span class="badge bg-primary"><?php echo count($supervisorStudents); ?></span>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <?php
                            $availabilityBadge = 'secondary';
                            switch($supervisor['availability']) {
                                case 'available': $availabilityBadge = 'success'; break;
                                case 'limited': $availabilityBadge = 'warning'; break;
                                case 'full': $availabilityBadge = 'danger'; break;
                                case 'unavailable': $availabilityBadge = 'secondary'; break;
                            }
                            
                            $statusBadge = 'secondary';
                            switch($supervisor['status']) {
                                case 'active': $statusBadge = 'success'; break;
                                case 'pending': $statusBadge = 'warning'; break;
                                case 'inactive': $statusBadge = 'secondary'; break;
                                case 'suspended': $statusBadge = 'danger'; break;
                            }
                            ?>
                            <span class="badge bg-<?php echo $availabilityBadge; ?> me-2">
                                <i class="fas fa-circle me-1"></i> <?php echo ucfirst($supervisor['availability']); ?>
                            </span>
                            <span class="badge bg-<?php echo $statusBadge; ?>">
                                <i class="fas fa-user me-1"></i> <?php echo ucfirst($supervisor['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Capacity & Stats -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-bar me-2"></i>Capacity & Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $utilization = $supervisor['max_students'] > 0 ? 
                            round((count($supervisorStudents) / $supervisor['max_students']) * 100) : 0;
                        $availableSlots = $supervisor['max_students'] - count($supervisorStudents);
                        ?>
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Capacity Utilization</span>
                                <span class="fw-bold"><?php echo $utilization; ?>%</span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-<?php echo $utilization >= 80 ? ($utilization >= 100 ? 'danger' : 'warning') : 'success'; ?>" 
                                     role="progressbar" style="width: <?php echo min($utilization, 100); ?>%">
                                </div>
                            </div>
                            <small class="text-muted">
                                <?php echo count($supervisorStudents); ?> of <?php echo $supervisor['max_students']; ?> slots filled
                            </small>
                        </div>
                        
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="stat-box">
                                    <h3 class="stat-number text-primary"><?php echo $availableSlots; ?></h3>
                                    <p class="stat-label">Available Slots</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-box">
                                    <h3 class="stat-number text-success"><?php echo count($supervisorStudents); ?></h3>
                                    <p class="stat-label">Current Students</p>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($supervisor['specialization']): ?>
                            <div class="mt-4">
                                <h6 class="mb-2">Specialization</h6>
                                <p class="text-muted mb-0"><?php echo htmlspecialchars($supervisor['specialization']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Students & Actions -->
            <div class="col-lg-8">
                <?php if ($action == 'edit'): ?>
                    <!-- Edit Form -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-edit me-2"></i>Edit Supervisor Details
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="supervisor_id" value="<?php echo $supervisorId; ?>">
                                
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($supervisor['first_name']); ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($supervisor['last_name']); ?>" disabled>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" value="<?php echo $supervisor['email']; ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($supervisor['phone']); ?>" disabled>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Department</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($supervisor['department']); ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Designation</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($supervisor['designation']); ?>" disabled>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label" for="max_students">Maximum Students</label>
                                        <input type="number" class="form-control" id="max_students" name="max_students" 
                                               value="<?php echo $supervisor['max_students']; ?>" min="1" max="20" required>
                                        <small class="text-muted">Maximum number of students this supervisor can handle</small>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label" for="availability">Availability</label>
                                        <select class="form-select" id="availability" name="availability" required>
                                            <option value="available" <?php echo $supervisor['availability'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                            <option value="limited" <?php echo $supervisor['availability'] == 'limited' ? 'selected' : ''; ?>>Limited</option>
                                            <option value="full" <?php echo $supervisor['availability'] == 'full' ? 'selected' : ''; ?>>Full</option>
                                            <option value="unavailable" <?php echo $supervisor['availability'] == 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label" for="status">Account Status</label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="active" <?php echo $supervisor['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="pending" <?php echo $supervisor['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="inactive" <?php echo $supervisor['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                            <option value="suspended" <?php echo $supervisor['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <button type="submit" name="update_supervisor" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i> Save Changes
                                    </button>
                                    <a href="supervisors.php?action=view&id=<?php echo $supervisorId; ?>" class="btn btn-outline-secondary">
                                        Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Assigned Students -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-graduate me-2"></i>Assigned Students
                            <span class="badge bg-primary ms-1"><?php echo count($supervisorStudents); ?></span>
                        </h5>
                        <a href="assignments.php" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-user-plus me-1"></i> Assign New
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($supervisorStudents)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-user-slash fa-2x text-muted mb-3"></i>
                                <p class="text-muted mb-0">No students assigned yet</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Course</th>
                                            <th>Status</th>
                                            <th>Progress</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($supervisorStudents as $student): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-circle-sm bg-primary text-white me-2">
                                                            <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                                                        </div>
                                                        <div>
                                                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                            <div class="text-muted small"><?php echo $student['student_number']; ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($student['course']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        switch($student['attachment_status']) {
                                                            case 'ongoing': echo 'info'; break;
                                                            case 'completed': echo 'success'; break;
                                                            case 'approved': echo 'primary'; break;
                                                            default: echo 'warning';
                                                        }
                                                    ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $student['attachment_status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $progress = getAttachmentProgress($pdo, $student['student_id']);
                                                    $completion = $progress['completion'] ?? 0;
                                                    ?>
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar bg-success" role="progressbar" 
                                                             style="width: <?php echo $completion; ?>%">
                                                        </div>
                                                    </div>
                                                    <small class="text-muted"><?php echo round($completion); ?>% complete</small>
                                                </td>
                                                <td>
                                                    <a href="students.php?action=view&id=<?php echo $student['student_id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($action == 'edit'): ?>
                                                        <button class="btn btn-sm btn-outline-danger" 
                                                                onclick="removeStudent(<?php echo $student['student_id']; ?>, <?php echo $supervisorId; ?>)">
                                                            <i class="fas fa-user-minus"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent Evaluations -->
                <?php if (!empty($supervisorEvaluations)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-clipboard-check me-2"></i>Recent Evaluations
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Type</th>
                                            <th>Date</th>
                                            <th>Score</th>
                                            <th>Grade</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($supervisorEvaluations as $eval): ?>
                                            <tr>
                                                <td>
                                                    <?php echo htmlspecialchars($eval['first_name'] . ' ' . $eval['last_name']); ?>
                                                    <div class="text-muted small"><?php echo $eval['student_number']; ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?php echo ucfirst($eval['evaluation_type']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($eval['evaluation_date'])); ?></td>
                                                <td>
                                                    <strong class="<?php echo $eval['total_score'] >= 70 ? 'text-success' : ($eval['total_score'] >= 50 ? 'text-warning' : 'text-danger'); ?>">
                                                        <?php echo $eval['total_score']; ?>%
                                                    </strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        switch($eval['grade']) {
                                                            case 'A': echo 'success'; break;
                                                            case 'B': echo 'info'; break;
                                                            case 'C': echo 'warning'; break;
                                                            case 'D': echo 'secondary'; break;
                                                            default: echo 'danger';
                                                        }
                                                    ?>">
                                                        <?php echo $eval['grade']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Add Supervisor Modal -->
<div class="modal fade" id="addSupervisorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="" id="addSupervisorForm">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Add New Supervisor
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name *</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name *</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required 
                                   placeholder="supervisor.supervisor@kca.ac.ke">
                            <small class="text-muted">Must be a KCA supervisor email</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Department *</label>
                            <input type="text" class="form-control" name="department" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designation</label>
                            <input type="text" class="form-control" name="designation" 
                                   placeholder="e.g., Senior Lecturer, Professor">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Staff ID *</label>
                            <input type="text" class="form-control" name="staff_id" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Maximum Students *</label>
                            <input type="number" class="form-control" name="max_students" value="5" min="1" max="20" required>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Specialization/Expertise</label>
                            <textarea class="form-control" name="specialization" rows="3" 
                                      placeholder="Areas of specialization, research interests, etc."></textarea>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        A default password will be generated and the supervisor will be notified via email.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_supervisor" class="btn btn-primary">
                        <i class="fas fa-check me-1"></i> Add Supervisor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="deleteForm">
                <input type="hidden" name="supervisor_id" id="deleteSupervisorId">
                
                <div class="modal-header">
                    <h5 class="modal-title text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirm Deletion
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <span id="deleteMessage"></span>
                    </div>
                    <p class="mb-0">This action cannot be undone. The supervisor will be marked as inactive and removed from the active list.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_supervisor" class="btn btn-danger">
                        <i class="fas fa-trash me-1"></i> Delete Supervisor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .stat-card {
        border-radius: 12px;
        border: none;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255,255,255,0.2);
    }
    
    .stat-number {
        font-size: 2.2rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    
    .stat-label {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .avatar-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 1rem;
    }
    
    .avatar-circle-sm {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.8rem;
    }
    
    .avatar-circle-xl {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 2rem;
    }
    
    .table th {
        font-weight: 600;
        color: #495057;
        background-color: #f8f9fa;
        border-bottom-width: 2px;
    }
    
    .table tbody tr {
        transition: background-color 0.2s ease;
    }
    
    .table tbody tr:hover {
        background-color: rgba(52, 152, 219, 0.05);
    }
    
    .btn-group-sm .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
    
    .list-group-item {
        border: none;
        padding: 0.75rem 0;
    }
    
    .stat-box {
        padding: 1rem;
        background-color: #f8f9fa;
        border-radius: 8px;
    }
    
    .stat-box .stat-number {
        font-size: 1.8rem;
        margin-bottom: 0.5rem;
    }
    
    .stat-box .stat-label {
        color: #666;
        font-size: 0.85rem;
        margin: 0;
    }
    
    .modal-header {
        background: linear-gradient(135deg, var(--primary-color), #1a73e8);
        color: white;
        border-radius: 12px 12px 0 0;
        padding: 1.5rem;
    }
    
    .modal-title {
        font-weight: 600;
    }
    
    .btn-close {
        filter: invert(1) brightness(100);
    }
    
    .form-control, .form-select {
        border-radius: 8px;
        border: 1px solid #dee2e6;
        padding: 0.75rem 1rem;
        transition: all 0.3s ease;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
    }
    
    .badge {
        font-weight: 500;
        padding: 0.35em 0.65em;
        border-radius: 6px;
    }
    
    .progress {
        background-color: #e9ecef;
        border-radius: 4px;
    }
    
    .progress-bar {
        border-radius: 4px;
    }
    
    .page-header {
        padding: 1.5rem;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 12px;
        margin-bottom: 1.5rem;
    }
    
    .page-title {
        font-weight: 700;
        color: var(--primary-color);
        margin-bottom: 0.5rem;
    }
    
    .card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        margin-bottom: 1.5rem;
    }
    
    .card-header {
        background-color: white;
        border-bottom: 1px solid #e9ecef;
        padding: 1.25rem 1.5rem;
        border-radius: 12px 12px 0 0 !important;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    .card-footer {
        background-color: white;
        border-top: 1px solid #e9ecef;
        padding: 1rem 1.5rem;
        border-radius: 0 0 12px 12px;
    }
    
    .btn {
        border-radius: 8px;
        padding: 0.625rem 1.25rem;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, var(--primary-color), #1a73e8);
        border: none;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
    }
    
    .pagination {
        margin-bottom: 0;
    }
    
    .pagination .page-link {
        border-radius: 6px;
        margin: 0 2px;
        border: none;
        color: #495057;
    }
    
    .pagination .page-item.active .page-link {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }
    
    @media (max-width: 768px) {
        .stat-number {
            font-size: 1.8rem;
        }
        
        .page-header {
            padding: 1rem;
        }
        
        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .card-header .d-flex {
            margin-top: 10px;
            width: 100%;
        }
        
        .avatar-circle-xl {
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize search and filter functionality
    const searchInput = document.getElementById('searchSupervisors');
    const deptFilter = document.getElementById('filterDepartment');
    const availFilter = document.getElementById('filterAvailability');
    const table = document.getElementById('supervisorsTable');
    
    if (searchInput && table) {
        searchInput.addEventListener('keyup', filterSupervisors);
        deptFilter.addEventListener('change', filterSupervisors);
        availFilter.addEventListener('change', filterSupervisors);
    }
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize modals
    const addModal = document.getElementById('addSupervisorModal');
    if (addModal) {
        const modal = new bootstrap.Modal(addModal);
        // Reset form when modal is hidden
        addModal.addEventListener('hidden.bs.modal', function() {
            document.getElementById('addSupervisorForm').reset();
        });
    }
});

function filterSupervisors() {
    const searchTerm = document.getElementById('searchSupervisors').value.toLowerCase();
    const deptFilter = document.getElementById('filterDepartment').value;
    const availFilter = document.getElementById('filterAvailability').value;
    const rows = document.querySelectorAll('#supervisorsTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const department = row.dataset.department;
        const availability = row.dataset.availability;
        
        const matchesSearch = text.includes(searchTerm);
        const matchesDept = !deptFilter || department === deptFilter;
        const matchesAvail = !availFilter || availability === availFilter;
        
        row.style.display = (matchesSearch && matchesDept && matchesAvail) ? '' : 'none';
    });
}

function confirmDelete(supervisorId, supervisorName) {
    document.getElementById('deleteSupervisorId').value = supervisorId;
    document.getElementById('deleteMessage').textContent = `Are you sure you want to delete "${supervisorName}"?`;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
}

function removeStudent(studentId, supervisorId) {
    if (confirm('Are you sure you want to remove this student from this supervisor?')) {
        fetch(`../api/admin.php?action=remove_student&student_id=${studentId}&supervisor_id=${supervisorId}`, {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Student removed successfully', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showToast(data.message || 'Failed to remove student', 'error');
            }
        })
        .catch(error => {
            showToast('Error removing student', 'error');
            console.error('Error:', error);
        });
    }
}

function exportSupervisors() {
    showLoading('Preparing export...');
    
    const searchTerm = document.getElementById('searchSupervisors')?.value || '';
    const department = document.getElementById('filterDepartment')?.value || '';
    const availability = document.getElementById('filterAvailability')?.value || '';
    
    const params = new URLSearchParams({
        search: searchTerm,
        department: department,
        availability: availability
    });
    
    fetch(`../api/admin.php?action=export_supervisors&${params}`)
    .then(response => response.blob())
    .then(blob => {
        hideLoading();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `supervisors_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        
        showToast('Supervisors exported successfully', 'success');
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to export supervisors', 'error');
    });
}

function showLoading(message) {
    const loading = document.createElement('div');
    loading.id = 'loadingOverlay';
    loading.innerHTML = `
        <div class="loading-content">
            <div class="spinner"></div>
            <p>${message}</p>
        </div>
    `;
    
    loading.style.position = 'fixed';
    loading.style.top = '0';
    loading.style.left = '0';
    loading.style.width = '100%';
    loading.style.height = '100%';
    loading.style.background = 'rgba(255, 255, 255, 0.9)';
    loading.style.display = 'flex';
    loading.style.alignItems = 'center';
    loading.style.justifyContent = 'center';
    loading.style.zIndex = '99999';
    
    const content = loading.querySelector('.loading-content');
    content.style.textAlign = 'center';
    
    const spinner = loading.querySelector('.spinner');
    spinner.style.width = '40px';
    spinner.style.height = '40px';
    spinner.style.border = '4px solid #f3f3f3';
    spinner.style.borderTop = '4px solid var(--primary-color)';
    spinner.style.borderRadius = '50%';
    spinner.style.animation = 'spin 1s linear infinite';
    spinner.style.margin = '0 auto 15px';
    
    document.body.appendChild(loading);
}

function hideLoading() {
    const loading = document.getElementById('loadingOverlay');
    if (loading) {
        loading.remove();
    }
}

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-times-circle' : 'fa-info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.background = type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#17a2b8';
    toast.style.color = 'white';
    toast.style.padding = '12px 20px';
    toast.style.borderRadius = '8px';
    toast.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
    toast.style.zIndex = '9999';
    toast.style.animation = 'slideInRight 0.3s ease';
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(100%);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes slideOutRight {
        from {
            opacity: 1;
            transform: translateX(0);
        }
        to {
            opacity: 0;
            transform: translateX(100%);
        }
    }
`;
document.head.appendChild(style);
</script>

<?php
// Include footer
include '../includes/footer.php';
?>