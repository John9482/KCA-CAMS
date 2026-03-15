<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is admin
requirePermission('admin', 'login.php');

// Get current admin user
$currentUser = getCurrentUser($pdo);
$pageTitle = "Manage Applications - CAMS Admin";

// Pagination setup
$limit = 10; // Number of applications per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Status filter
$statusFilter = isset($_GET['status']) ? sanitize($_GET['status']) : 'all';

// Search filter
$searchQuery = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Handle application actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $applicationId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
        $notes = isset($_POST['admin_notes']) ? sanitize($_POST['admin_notes']) : '';
        
        switch ($_POST['action']) {
            case 'approve':
                approveApplication($pdo, $applicationId, $currentUser['user_id'], $notes);
                break;
                
            case 'reject':
                rejectApplication($pdo, $applicationId, $currentUser['user_id'], $notes);
                break;
                
            case 'request_revision':
                requestRevision($pdo, $applicationId, $currentUser['user_id'], $notes);
                break;
                
            case 'assign_supervisor':
                $supervisorId = isset($_POST['supervisor_id']) ? (int)$_POST['supervisor_id'] : 0;
                if ($supervisorId > 0) {
                    assignSupervisor($pdo, $applicationId, $supervisorId, $currentUser['user_id']);
                }
                break;
        }
    }
}

// Functions for application actions
function approveApplication($pdo, $applicationId, $adminId, $notes = '') {
    try {
        $pdo->beginTransaction();
        
        // Update application status
        $sql = "UPDATE applications SET 
                status = 'approved',
                reviewed_by = ?,
                reviewed_at = NOW(),
                admin_notes = ?
                WHERE application_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$adminId, $notes, $applicationId]);
        
        // Get student ID from application
        $stmt = $pdo->prepare("SELECT student_id FROM applications WHERE application_id = ?");
        $stmt->execute([$applicationId]);
        $app = $stmt->fetch();
        
        if ($app) {
            // Update student attachment status
            $sql = "UPDATE students SET 
                    attachment_status = 'approved',
                    application_date = NOW(),
                    approval_date = NOW()
                    WHERE student_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$app['student_id']]);
            
            // Get student user ID
            $stmt = $pdo->prepare("SELECT u.user_id, u.first_name, u.last_name, u.email 
                                  FROM students s 
                                  JOIN users u ON s.user_id = u.user_id 
                                  WHERE s.student_id = ?");
            $stmt->execute([$app['student_id']]);
            $student = $stmt->fetch();
            
            // Send notification to student
            if ($student) {
                sendNotification($pdo, $student['user_id'], 
                    'Application Approved', 
                    'Your attachment application has been approved. You can now upload required documents.',
                    'success', $applicationId, 'application');
                
                // Log activity
                logActivity($pdo, 'application_approved', 
                    "Application #$applicationId approved for {$student['first_name']} {$student['last_name']}", 
                    $adminId);
            }
        }
        
        $pdo->commit();
        $_SESSION['success'] = "Application approved successfully!";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Failed to approve application: " . $e->getMessage();
    }
}

function rejectApplication($pdo, $applicationId, $adminId, $notes = '') {
    try {
        $pdo->beginTransaction();
        
        // Update application status
        $sql = "UPDATE applications SET 
                status = 'rejected',
                reviewed_by = ?,
                reviewed_at = NOW(),
                admin_notes = ?
                WHERE application_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$adminId, $notes, $applicationId]);
        
        // Update student attachment status
        $stmt = $pdo->prepare("SELECT student_id FROM applications WHERE application_id = ?");
        $stmt->execute([$applicationId]);
        $app = $stmt->fetch();
        
        if ($app) {
            $sql = "UPDATE students SET attachment_status = 'rejected' WHERE student_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$app['student_id']]);
            
            // Get student user ID
            $stmt = $pdo->prepare("SELECT u.user_id, u.first_name, u.last_name FROM students s 
                                  JOIN users u ON s.user_id = u.user_id 
                                  WHERE s.student_id = ?");
            $stmt->execute([$app['student_id']]);
            $student = $stmt->fetch();
            
            // Send notification to student
            if ($student) {
                sendNotification($pdo, $student['user_id'], 
                    'Application Rejected', 
                    'Your attachment application has been rejected. Please check admin notes for details.',
                    'error', $applicationId, 'application');
                
                // Log activity
                logActivity($pdo, 'application_rejected', 
                    "Application #$applicationId rejected for {$student['first_name']} {$student['last_name']}", 
                    $adminId);
            }
        }
        
        $pdo->commit();
        $_SESSION['success'] = "Application rejected successfully!";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Failed to reject application: " . $e->getMessage();
    }
}

function requestRevision($pdo, $applicationId, $adminId, $notes = '') {
    try {
        $sql = "UPDATE applications SET 
                status = 'requires_revision',
                reviewed_by = ?,
                reviewed_at = NOW(),
                admin_notes = ?
                WHERE application_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$adminId, $notes, $applicationId]);
        
        // Get student user ID
        $stmt = $pdo->prepare("SELECT u.user_id, u.first_name, u.last_name FROM applications a 
                              JOIN students s ON a.student_id = s.student_id 
                              JOIN users u ON s.user_id = u.user_id 
                              WHERE a.application_id = ?");
        $stmt->execute([$applicationId]);
        $student = $stmt->fetch();
        
        // Send notification to student
        if ($student) {
            sendNotification($pdo, $student['user_id'], 
                'Application Requires Revision', 
                'Your attachment application requires revision. Please check admin notes and resubmit.',
                'warning', $applicationId, 'application');
            
            // Log activity
            logActivity($pdo, 'application_revision_requested', 
                "Application #$applicationId requires revision for {$student['first_name']} {$student['last_name']}", 
                $adminId);
        }
        
        $_SESSION['success'] = "Revision requested successfully!";
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to request revision: " . $e->getMessage();
    }
}

function assignSupervisor($pdo, $applicationId, $supervisorId, $adminId) {
    try {
        $pdo->beginTransaction();
        
        // Get student ID from application
        $stmt = $pdo->prepare("SELECT a.student_id, u.first_name, u.last_name FROM applications a 
                              JOIN students s ON a.student_id = s.student_id 
                              JOIN users u ON s.user_id = u.user_id 
                              WHERE a.application_id = ?");
        $stmt->execute([$applicationId]);
        $result = $stmt->fetch();
        
        if (!$result) {
            throw new Exception("Application not found");
        }
        
        $studentId = $result['student_id'];
        $studentName = $result['first_name'] . ' ' . $result['last_name'];
        
        // Get supervisor details
        $stmt = $pdo->prepare("SELECT s.supervisor_id, u.first_name, u.last_name, u.email, u.user_id,
                              s.current_students, s.max_students 
                              FROM supervisors s 
                              JOIN users u ON s.user_id = u.user_id 
                              WHERE s.supervisor_id = ?");
        $stmt->execute([$supervisorId]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            throw new Exception("Supervisor not found");
        }
        
        // Check if supervisor has capacity
        if ($supervisor['current_students'] >= $supervisor['max_students']) {
            throw new Exception("Supervisor has reached maximum student capacity");
        }
        
        // Check if already assigned
        $stmt = $pdo->prepare("SELECT * FROM assignments WHERE student_id = ? AND status = 'active'");
        $stmt->execute([$studentId]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("Student already has an active supervisor assignment");
        }
        
        // Create assignment
        $sql = "INSERT INTO assignments (student_id, supervisor_id, assigned_by, assignment_date, status) 
                VALUES (?, ?, ?, CURDATE(), 'active')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$studentId, $supervisorId, $adminId]);
        
        // Update student record
        $sql = "UPDATE students SET supervisor_id = ?, attachment_status = 'ongoing' WHERE student_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$supervisorId, $studentId]);
        
        // Update supervisor current students count
        $sql = "UPDATE supervisors SET current_students = current_students + 1 WHERE supervisor_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$supervisorId]);
        
        // Get student user ID
        $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $studentUserId = $stmt->fetchColumn();
        
        // Send notifications
        if ($studentUserId) {
            sendNotification($pdo, $studentUserId, 
                'Supervisor Assigned', 
                "Supervisor {$supervisor['first_name']} {$supervisor['last_name']} has been assigned to you.",
                'success', $supervisorId, 'supervisor');
        }
        
        sendNotification($pdo, $supervisor['user_id'], 
            'New Student Assigned', 
            "Student $studentName has been assigned to you for supervision.",
            'info', $studentId, 'student');
        
        // Log activity
        logActivity($pdo, 'supervisor_assigned', 
            "Supervisor {$supervisor['first_name']} {$supervisor['last_name']} assigned to student $studentName", 
            $adminId);
        
        $pdo->commit();
        $_SESSION['success'] = "Supervisor assigned successfully!";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Failed to assign supervisor: " . $e->getMessage();
    }
}

// Get all applications with filters - FIXED VERSION (course column corrected)
function getApplications($pdo, $statusFilter, $searchQuery, $limit, $offset) {
    $params = [];
    $sql = "SELECT a.*, 
            u.first_name, u.last_name, u.email, u.phone, u.department, u.course,
            s.student_number, s.year_of_study,
            ur.username as reviewed_by_name
            FROM applications a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN users ur ON a.reviewed_by = ur.user_id
            WHERE 1=1";
    
    // Apply status filter
    if ($statusFilter != 'all') {
        $sql .= " AND a.status = ?";
        $params[] = $statusFilter;
    }
    
    // Apply search filter
    if (!empty($searchQuery)) {
        $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? 
                OR a.organization_name LIKE ? OR s.student_number LIKE ?)";
        $searchTerm = "%$searchQuery%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // Add LIMIT and OFFSET directly to SQL to avoid parameter issues
    $sql .= " ORDER BY a.created_at DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Get total applications count for pagination - FIXED VERSION
function getTotalApplications($pdo, $statusFilter, $searchQuery) {
    $params = [];
    $sql = "SELECT COUNT(*) as total FROM applications a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE 1=1";
    
    if ($statusFilter != 'all') {
        $sql .= " AND a.status = ?";
        $params[] = $statusFilter;
    }
    
    if (!empty($searchQuery)) {
        $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? 
                OR a.organization_name LIKE ? OR s.student_number LIKE ?)";
        $searchTerm = "%$searchQuery%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// Get available supervisors
function getAvailableSupervisors($pdo) {
    $sql = "SELECT s.supervisor_id, u.first_name, u.last_name, u.email, u.user_id,
            s.department, s.designation, s.current_students, s.max_students,
            s.specialization, s.availability
            FROM supervisors s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.availability IN ('available', 'limited')
            AND u.status = 'active'
            ORDER BY u.first_name, u.last_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Get application statistics
function getApplicationStats($pdo) {
    $stats = [
        'total' => 0,
        'pending' => 0,
        'approved' => 0,
        'rejected' => 0,
        'requires_revision' => 0,
        'under_review' => 0
    ];
    
    $sql = "SELECT status, COUNT(*) as count FROM applications GROUP BY status";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $results = $stmt->fetchAll();
    
    foreach ($results as $row) {
        $stats[$row['status']] = $row['count'];
        $stats['total'] += $row['count'];
    }
    
    return $stats;
}

// Get pending applications count for admin
function getPendingApplicationsCount($pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM applications WHERE status IN ('pending', 'under_review')");
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['count'] ?? 0;
}

// Get applications data using the fixed function
$applications = getApplications($pdo, $statusFilter, $searchQuery, $limit, $offset);
$totalApplications = getTotalApplications($pdo, $statusFilter, $searchQuery);
$totalPages = ceil($totalApplications / $limit);

// Get statistics
$stats = getApplicationStats($pdo);

// Get supervisors for assignment
$supervisors = getAvailableSupervisors($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-approved { background-color: #d4edda; color: #155724; }
        .status-rejected { background-color: #f8d7da; color: #721c24; }
        .status-requires_revision { background-color: #ffeaa7; color: #2d3436; }
        .status-under_review { background-color: #d1ecf1; color: #0c5460; }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .application-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 80%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }
        
        .supervisor-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .supervisor-card:hover {
            background-color: #f8f9fa;
            border-color: #3498db;
        }
        
        .supervisor-card.selected {
            background-color: #e3f2fd;
            border-color: #3498db;
        }
        
        .supervisor-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .supervisor-details h5 {
            margin: 0;
            color: #2c3e50;
        }
        
        .supervisor-details p {
            margin: 5px 0;
            color: #666;
            font-size: 0.9rem;
        }
        
        .capacity-badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .capacity-good { background-color: #d4edda; color: #155724; }
        .capacity-warning { background-color: #fff3cd; color: #856404; }
        .capacity-full { background-color: #f8d7da; color: #721c24; }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .btn-group .btn {
            margin: 2px;
        }
        
        .pagination {
            margin-top: 20px;
        }
        
        .alert {
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="page-header">
                <h1><i class="fas fa-file-alt"></i> Manage Applications</h1>
                <p>Review and process student attachment applications</p>
            </div>
            
            <!-- Flash Messages -->
            <?php 
            if (isset($_SESSION['success'])) {
                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> ' . $_SESSION['success'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                      </div>';
                unset($_SESSION['success']);
            }
            
            if (isset($_SESSION['error'])) {
                echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> ' . $_SESSION['error'] . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                      </div>';
                unset($_SESSION['error']);
            }
            ?>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-2 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-number" style="color: #3498db;"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Total Applications</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-number" style="color: #f39c12;"><?php echo $stats['pending']; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-number" style="color: #27ae60;"><?php echo $stats['approved']; ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-number" style="color: #e74c3c;"><?php echo $stats['rejected']; ?></div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-number" style="color: #9b59b6;"><?php echo $stats['requires_revision']; ?></div>
                        <div class="stat-label">Needs Revision</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-number" style="color: #1abc9c;"><?php echo $stats['under_review']; ?></div>
                        <div class="stat-label">Under Review</div>
                    </div>
                </div>
            </div>
            
            <!-- Filters and Search -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status Filter</label>
                            <select name="status" id="status" class="form-select" onchange="this.form.submit()">
                                <option value="all" <?php echo $statusFilter == 'all' ? 'selected' : ''; ?>>All Applications</option>
                                <option value="pending" <?php echo $statusFilter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="under_review" <?php echo $statusFilter == 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                <option value="approved" <?php echo $statusFilter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo $statusFilter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                <option value="requires_revision" <?php echo $statusFilter == 'requires_revision' ? 'selected' : ''; ?>>Requires Revision</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="search" class="form-label">Search</label>
                            <div class="input-group">
                                <input type="text" name="search" id="search" class="form-control" 
                                       placeholder="Search by name, email, organization, or student number..."
                                       value="<?php echo htmlspecialchars($searchQuery); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <a href="applications.php" class="btn btn-secondary w-100">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Applications Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list"></i> Applications List
                        <span class="badge bg-secondary"><?php echo $totalApplications; ?> total</span>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($applications)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> No applications found matching your criteria.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Student</th>
                                        <th>Organization</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th>Applied On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $app): 
                                        $statusClass = 'status-' . $app['status'];
                                        $statusText = ucwords(str_replace('_', ' ', $app['status']));
                                    ?>
                                        <tr>
                                            <td>#<?php echo str_pad($app['application_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($app['student_number']); ?> | 
                                                    <?php echo htmlspecialchars($app['course']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($app['organization_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars(substr($app['organization_address'], 0, 50)); ?>...</small>
                                            </td>
                                            <td>
                                                <?php echo date('M j, Y', strtotime($app['start_date'])); ?> - <br>
                                                <?php echo date('M j, Y', strtotime($app['end_date'])); ?>
                                            </td>
                                            <td>
                                                <span class="status-badge <?php echo $statusClass; ?>">
                                                    <?php echo $statusText; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo date('M j, Y', strtotime($app['created_at'])); ?><br>
                                                <small class="text-muted"><?php echo date('h:i A', strtotime($app['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-info" 
                                                            onclick="viewApplication(<?php echo $app['application_id']; ?>)">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    <?php if ($app['status'] == 'pending' || $app['status'] == 'under_review'): ?>
                                                        <button type="button" class="btn btn-sm btn-success" 
                                                                onclick="approveApplication(<?php echo $app['application_id']; ?>)">
                                                            <i class="fas fa-check"></i> Approve
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick="rejectApplication(<?php echo $app['application_id']; ?>)">
                                                            <i class="fas fa-times"></i> Reject
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-warning" 
                                                                onclick="requestRevision(<?php echo $app['application_id']; ?>)">
                                                            <i class="fas fa-edit"></i> Revise
                                                        </button>
                                                    <?php elseif ($app['status'] == 'approved'): ?>
                                                        <button type="button" class="btn btn-sm btn-primary" 
                                                                onclick="assignSupervisor(<?php echo $app['application_id']; ?>)">
                                                            <i class="fas fa-user-tie"></i> Assign Supervisor
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page-1; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($searchQuery); ?>">
                                                <i class="fas fa-chevron-left"></i> Previous
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($searchQuery); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page+1; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($searchQuery); ?>">
                                                Next <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Application Details Modal -->
    <div id="applicationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4 id="modalTitle">Application Details</h4>
                <button type="button" class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div id="modalBody">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>
    
    <!-- Approve/Reject Modal -->
    <div id="actionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4 id="actionModalTitle">Application Action</h4>
                <button type="button" class="close-modal" onclick="closeActionModal()">&times;</button>
            </div>
            <div id="actionModalBody">
                <form id="actionForm" method="POST">
                    <input type="hidden" id="actionApplicationId" name="application_id">
                    <input type="hidden" id="actionType" name="action">
                    <?php echo csrfField(); ?>
                    
                    <div class="mb-3">
                        <label for="admin_notes" class="form-label">Admin Notes (Optional)</label>
                        <textarea id="admin_notes" name="admin_notes" class="form-control" rows="4" 
                                  placeholder="Add any notes or comments..."></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" onclick="closeActionModal()">Cancel</button>
                        <button type="submit" class="btn" id="actionSubmitBtn">
                            <i class="fas fa-check"></i> Confirm
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Assign Supervisor Modal -->
    <div id="assignSupervisorModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4>Assign Supervisor</h4>
                <button type="button" class="close-modal" onclick="closeAssignModal()">&times;</button>
            </div>
            <div id="assignModalBody">
                <form id="assignForm" method="POST">
                    <input type="hidden" id="assignApplicationId" name="application_id">
                    <input type="hidden" name="action" value="assign_supervisor">
                    <?php echo csrfField(); ?>
                    
                    <div class="mb-3">
                        <p class="text-muted">Select a supervisor to assign to this student:</p>
                        
                        <?php if (empty($supervisors)): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> No available supervisors found.
                            </div>
                        <?php else: ?>
                            <div id="supervisorList">
                                <?php foreach ($supervisors as $supervisor): 
                                    $capacityPercentage = ($supervisor['current_students'] / $supervisor['max_students']) * 100;
                                    $capacityClass = $capacityPercentage >= 90 ? 'capacity-full' : 
                                                   ($capacityPercentage >= 70 ? 'capacity-warning' : 'capacity-good');
                                    $capacityText = "{$supervisor['current_students']}/{$supervisor['max_students']} students";
                                ?>
                                    <div class="supervisor-card" onclick="selectSupervisor(this, <?php echo $supervisor['supervisor_id']; ?>)">
                                        <div class="supervisor-info">
                                            <div class="supervisor-details">
                                                <h5><?php echo htmlspecialchars($supervisor['first_name'] . ' ' . $supervisor['last_name']); ?></h5>
                                                <p>
                                                    <i class="fas fa-building"></i> <?php echo htmlspecialchars($supervisor['department']); ?> |
                                                    <i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($supervisor['designation']); ?>
                                                </p>
                                                <p>
                                                    <i class="fas fa-star"></i> 
                                                    <?php echo htmlspecialchars(substr($supervisor['specialization'], 0, 100)); ?>...
                                                </p>
                                                <p>
                                                    <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($supervisor['email']); ?>
                                                </p>
                                            </div>
                                            <div>
                                                <span class="capacity-badge <?php echo $capacityClass; ?>">
                                                    <?php echo $capacityText; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <input type="hidden" id="selectedSupervisorId" name="supervisor_id" required>
                            
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i> 
                                The student will be notified about their assigned supervisor.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" onclick="closeAssignModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary" <?php echo empty($supervisors) ? 'disabled' : ''; ?>>
                            <i class="fas fa-user-tie"></i> Assign Supervisor
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // View Application Details
        function viewApplication(applicationId) {
            $('#modalTitle').html('<i class="fas fa-spinner fa-spin"></i> Loading...');
            $('#modalBody').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i> Loading application details...</div>');
            $('#applicationModal').show();
            
            // AJAX call to get application details
            $.ajax({
                url: '../api/get_application_details.php',
                method: 'POST',
                data: { 
                    application_id: applicationId,
                    csrf_token: '<?php echo $_SESSION["csrf_token"] ?? ""; ?>'
                },
                success: function(response) {
                    $('#modalTitle').html('Application Details');
                    $('#modalBody').html(response);
                },
                error: function(xhr, status, error) {
                    $('#modalBody').html('<div class="alert alert-danger">Failed to load application details: ' + error + '</div>');
                }
            });
        }
        
        // Approve Application
        function approveApplication(applicationId) {
            $('#actionModalTitle').html('<i class="fas fa-check-circle text-success"></i> Approve Application');
            $('#actionApplicationId').val(applicationId);
            $('#actionType').val('approve');
            $('#actionSubmitBtn').removeClass('btn-danger btn-warning').addClass('btn-success').html('<i class="fas fa-check"></i> Approve Application');
            $('#actionModal').show();
        }
        
        // Reject Application
        function rejectApplication(applicationId) {
            $('#actionModalTitle').html('<i class="fas fa-times-circle text-danger"></i> Reject Application');
            $('#actionApplicationId').val(applicationId);
            $('#actionType').val('reject');
            $('#actionSubmitBtn').removeClass('btn-success btn-warning').addClass('btn-danger').html('<i class="fas fa-times"></i> Reject Application');
            $('#actionModal').show();
        }
        
        // Request Revision
        function requestRevision(applicationId) {
            $('#actionModalTitle').html('<i class="fas fa-edit text-warning"></i> Request Revision');
            $('#actionApplicationId').val(applicationId);
            $('#actionType').val('request_revision');
            $('#actionSubmitBtn').removeClass('btn-success btn-danger').addClass('btn-warning').html('<i class="fas fa-edit"></i> Request Revision');
            $('#actionModal').show();
        }
        
        // Assign Supervisor
        function assignSupervisor(applicationId) {
            $('#assignApplicationId').val(applicationId);
            $('#assignSupervisorModal').show();
        }
        
        // Select Supervisor
        function selectSupervisor(element, supervisorId) {
            $('.supervisor-card').removeClass('selected');
            $(element).addClass('selected');
            $('#selectedSupervisorId').val(supervisorId);
        }
        
        // Close Modals
        function closeModal() {
            $('#applicationModal').hide();
        }
        
        function closeActionModal() {
            $('#actionModal').hide();
            $('#actionForm')[0].reset();
        }
        
        function closeAssignModal() {
            $('#assignSupervisorModal').hide();
            $('.supervisor-card').removeClass('selected');
            $('#selectedSupervisorId').val('');
            $('#assignForm')[0].reset();
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeModal();
                closeActionModal();
                closeAssignModal();
            }
        }
        
        // Form submissions with SweetAlert2
        $(document).ready(function() {
            // Action form submission
            $('#actionForm').submit(function(e) {
                e.preventDefault();
                
                const actionType = $('#actionType').val();
                const actionText = actionType === 'approve' ? 'approve' : 
                                 actionType === 'reject' ? 'reject' : 'request revision for';
                
                Swal.fire({
                    title: 'Confirm Action',
                    text: `Are you sure you want to ${actionText} this application?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: actionType === 'approve' ? '#28a745' : 
                                       actionType === 'reject' ? '#dc3545' : '#ffc107',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: `Yes, ${actionText} it!`,
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading
                        Swal.fire({
                            title: 'Processing...',
                            text: 'Please wait while we process your request',
                            allowOutsideClick: false,
                            showConfirmButton: false,
                            willOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        
                        // Submit form
                        $.ajax({
                            url: '',
                            method: 'POST',
                            data: $(this).serialize(),
                            success: function(response) {
                                closeActionModal();
                                Swal.fire({
                                    title: 'Success!',
                                    text: 'Application action completed successfully.',
                                    icon: 'success',
                                    confirmButtonColor: '#28a745'
                                }).then(() => {
                                    location.reload();
                                });
                            },
                            error: function() {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Failed to process the request. Please try again.',
                                    icon: 'error',
                                    confirmButtonColor: '#dc3545'
                                });
                            }
                        });
                    }
                });
            });
            
            // Assign supervisor form submission
            $('#assignForm').submit(function(e) {
                e.preventDefault();
                
                if (!$('#selectedSupervisorId').val()) {
                    Swal.fire({
                        title: 'Selection Required',
                        text: 'Please select a supervisor first.',
                        icon: 'warning',
                        confirmButtonColor: '#ffc107'
                    });
                    return;
                }
                
                Swal.fire({
                    title: 'Assign Supervisor?',
                    text: 'Are you sure you want to assign this supervisor to the student?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, assign supervisor!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading
                        Swal.fire({
                            title: 'Assigning...',
                            text: 'Please wait while we assign the supervisor',
                            allowOutsideClick: false,
                            showConfirmButton: false,
                            willOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        
                        // Submit form
                        $.ajax({
                            url: '',
                            method: 'POST',
                            data: $(this).serialize(),
                            success: function(response) {
                                closeAssignModal();
                                Swal.fire({
                                    title: 'Success!',
                                    text: 'Supervisor assigned successfully.',
                                    icon: 'success',
                                    confirmButtonColor: '#28a745'
                                }).then(() => {
                                    location.reload();
                                });
                            },
                            error: function() {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Failed to assign supervisor. Please try again.',
                                    icon: 'error',
                                    confirmButtonColor: '#dc3545'
                                });
                            }
                        });
                    }
                });
            });
            
            // Initialize DataTable
            $('.table').DataTable({
                pageLength: 10,
                responsive: true,
                order: [[0, 'desc']],
                language: {
                    search: "Search applications:",
                    lengthMenu: "Show _MENU_ applications per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ applications",
                    infoEmpty: "Showing 0 to 0 of 0 applications",
                    infoFiltered: "(filtered from _MAX_ total applications)",
                    paginate: {
                        previous: "<i class='fas fa-chevron-left'></i>",
                        next: "<i class='fas fa-chevron-right'></i>"
                    }
                }
            });
        });
    </script>
</body>
</html>