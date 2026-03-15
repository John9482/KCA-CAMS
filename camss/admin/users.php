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

$currentUser = getCurrentUser($pdo);

$pageTitle = "User Management";
$breadcrumb = ['User Management'];

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $username = sanitize($_POST['username']);
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $userType = sanitize($_POST['user_type']);
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $phone = sanitize($_POST['phone']);
        $department = sanitize($_POST['department']);
        
        // Check if username or email exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        $exists = $stmt->fetch()['count'];
        
        if ($exists > 0) {
            $_SESSION['error'] = "Username or email already exists.";
        } else {
            $hashedPassword = hashPassword($password);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, user_type, first_name, last_name, phone, department, status, email_verified, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', 1, NOW())
            ");
            
            if ($stmt->execute([$username, $email, $hashedPassword, $userType, $firstName, $lastName, $phone, $department])) {
                $userId = $pdo->lastInsertId();
                
                // If adding supervisor, add to supervisors table
                if ($userType === 'supervisor') {
                    $staffId = 'SUP' . str_pad($userId, 6, '0', STR_PAD_LEFT);
                    $stmt = $pdo->prepare("
                        INSERT INTO supervisors (user_id, staff_id, department, max_students, current_students, availability) 
                        VALUES (?, ?, ?, 5, 0, 'available')
                    ");
                    $stmt->execute([$userId, $staffId, $department]);
                }
                
                // If adding student, add to students table
                if ($userType === 'student') {
                    $studentNumber = 'STU' . str_pad($userId, 6, '0', STR_PAD_LEFT);
                    $stmt = $pdo->prepare("
                        INSERT INTO students (user_id, student_number, attachment_status) 
                        VALUES (?, ?, 'not_applied')
                    ");
                    $stmt->execute([$userId, $studentNumber]);
                }
                
                $_SESSION['success'] = "User added successfully.";
                logActivity($pdo, 'user_added', "Added new user: {$username}", $currentUser['user_id']);
            } else {
                $_SESSION['error'] = "Failed to add user.";
            }
        }
        
    } elseif (isset($_POST['update_user'])) {
        $userId = $_POST['user_id'];
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $phone = sanitize($_POST['phone']);
        $department = sanitize($_POST['department']);
        $status = sanitize($_POST['status']);
        
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, phone = ?, department = ?, status = ?, updated_at = NOW()
            WHERE user_id = ?
        ");
        
        if ($stmt->execute([$firstName, $lastName, $phone, $department, $status, $userId])) {
            $_SESSION['success'] = "User updated successfully.";
            logActivity($pdo, 'user_updated', "Updated user ID: {$userId}", $currentUser['user_id']);
        } else {
            $_SESSION['error'] = "Failed to update user.";
        }
        
    } elseif (isset($_POST['delete_user'])) {
        $userId = $_POST['user_id'];
        
        // Get user info before deletion for logging
        $stmt = $pdo->prepare("SELECT username, user_type FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user && $user['user_type'] !== 'admin') {
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            
            if ($stmt->execute([$userId])) {
                $_SESSION['success'] = "User deleted successfully.";
                logActivity($pdo, 'user_deleted', "Deleted user: {$user['username']}", $currentUser['user_id']);
            } else {
                $_SESSION['error'] = "Failed to delete user.";
            }
        } else {
            $_SESSION['error'] = "Cannot delete admin users.";
        }
        
    } elseif (isset($_POST['reset_password'])) {
        $userId = $_POST['user_id'];
        $newPassword = 'Password123'; // Default password
        $hashedPassword = hashPassword($newPassword);
        
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        
        if ($stmt->execute([$hashedPassword, $userId])) {
            $_SESSION['success'] = "Password reset successfully. New password: Password123";
            logActivity($pdo, 'password_reset', "Reset password for user ID: {$userId}", $currentUser['user_id']);
        } else {
            $_SESSION['error'] = "Failed to reset password.";
        }
    }
    
    header('Location: users.php');
    exit();
}

// Get filter parameters
$userType = isset($_GET['type']) ? sanitize($_GET['type']) : 'all';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : 'all';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query for users with pagination - FIXED: Use direct integers for LIMIT and OFFSET
$query = "
    SELECT u.*, 
           s.student_number,
           sup.staff_id,
           sup.current_students,
           sup.max_students
    FROM users u
    LEFT JOIN students s ON u.user_id = s.user_id
    LEFT JOIN supervisors sup ON u.user_id = sup.user_id
    WHERE 1=1
";

$countQuery = "
    SELECT COUNT(*) as total 
    FROM users u
    WHERE 1=1
";

$params = [];
$countParams = [];

if ($userType !== 'all') {
    $query .= " AND u.user_type = ?";
    $countQuery .= " AND u.user_type = ?";
    $params[] = $userType;
    $countParams[] = $userType;
}

if ($status !== 'all') {
    $query .= " AND u.status = ?";
    $countQuery .= " AND u.status = ?";
    $params[] = $status;
    $countParams[] = $status;
}

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $countQuery .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $countParams[] = $searchTerm;
    $countParams[] = $searchTerm;
    $countParams[] = $searchTerm;
    $countParams[] = $searchTerm;
}

$query .= " ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset"; // FIXED: Use direct integers, not placeholders

// Execute main query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Execute count query
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($countParams);
$totalCount = $countStmt->fetch()['total'];
$totalPages = ceil($totalCount / $limit);

// Get login counts separately
$loginCounts = [];
if (!empty($users)) {
    $userIds = array_column($users, 'user_id');
    $placeholders = implode(',', array_fill(0, count($userIds), '?'));
    $loginStmt = $pdo->prepare("
        SELECT user_id, COUNT(*) as login_count 
        FROM logs 
        WHERE action = 'user_login' AND user_id IN ($placeholders)
        GROUP BY user_id
    ");
    $loginStmt->execute($userIds);
    $loginResults = $loginStmt->fetchAll();
    
    foreach ($loginResults as $result) {
        $loginCounts[$result['user_id']] = $result['login_count'];
    }
}

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) as admins,
        SUM(CASE WHEN user_type = 'supervisor' THEN 1 ELSE 0 END) as supervisors,
        SUM(CASE WHEN user_type = 'student' THEN 1 ELSE 0 END) as students,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended
    FROM users
");
$stats = $statsStmt->fetch();

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">User Management</h1>
        <button class="btn btn-primary" data-toggle="modal" data-target="#addUserModal">
            <i class="fas fa-user-plus fa-sm text-white-50"></i> Add New User
        </button>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Users</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Admins</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['admins']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-shield fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Supervisors</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['supervisors']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-tie fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Students</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['students']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['active']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card border-left-secondary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                Inactive</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['inactive'] + $stats['suspended']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filter Users</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label for="type" class="form-label">User Type</label>
                    <select name="type" id="type" class="form-control">
                        <option value="all" <?php echo $userType === 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="admin" <?php echo $userType === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="supervisor" <?php echo $userType === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                        <option value="student" <?php echo $userType === 'student' ? 'selected' : ''; ?>>Student</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" name="search" id="search" class="form-control" 
                           placeholder="Search by name, username, or email..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Users List</h6>
            <span class="badge badge-primary">Total: <?php echo $totalCount; ?></span>
        </div>
        <div class="card-body">
            <?php if (empty($users)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-4x text-gray-300 mb-3"></i>
                    <h5>No users found</h5>
                    <p class="text-muted"><?php echo empty($search) ? 'There are no users yet.' : 'No users match your search criteria.'; ?></p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="usersTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User Info</th>
                                <th>Type & Status</th>
                                <th>Additional Info</th>
                                <th>Last Login</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $index => $user): ?>
                                <?php $loginCount = isset($loginCounts[$user['user_id']]) ? $loginCounts[$user['user_id']] : 0; ?>
                                <tr>
                                    <td><?php echo $offset + $index + 1; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong><br>
                                        <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small><br>
                                        <small><?php echo htmlspecialchars($user['email']); ?></small><br>
                                        <small><?php echo htmlspecialchars($user['phone']); ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        // User type badge
                                        $typeColors = [
                                            'admin' => 'danger',
                                            'supervisor' => 'warning',
                                            'student' => 'info'
                                        ];
                                        $typeColor = $typeColors[$user['user_type']] ?? 'secondary';
                                        ?>
                                        <span class="badge badge-<?php echo $typeColor; ?> mb-1">
                                            <?php echo ucfirst($user['user_type']); ?>
                                        </span>
                                        
                                        <?php
                                        // Status badge
                                        $statusColors = [
                                            'active' => 'success',
                                            'inactive' => 'secondary',
                                            'pending' => 'warning',
                                            'suspended' => 'danger'
                                        ];
                                        $statusColor = $statusColors[$user['status']] ?? 'secondary';
                                        ?>
                                        <br>
                                        <span class="badge badge-<?php echo $statusColor; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['user_type'] === 'student' && $user['student_number']): ?>
                                            <strong>Student No:</strong> <?php echo htmlspecialchars($user['student_number']); ?><br>
                                            <strong>Department:</strong> <?php echo htmlspecialchars($user['department']); ?>
                                        <?php elseif ($user['user_type'] === 'supervisor' && $user['staff_id']): ?>
                                            <strong>Staff ID:</strong> <?php echo htmlspecialchars($user['staff_id']); ?><br>
                                            <strong>Students:</strong> <?php echo $user['current_students']; ?>/<?php echo $user['max_students']; ?><br>
                                            <strong>Department:</strong> <?php echo htmlspecialchars($user['department']); ?>
                                        <?php elseif ($user['user_type'] === 'admin'): ?>
                                            <strong>Role:</strong> Administrator<br>
                                            <strong>Department:</strong> <?php echo htmlspecialchars($user['department']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">No additional info</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['last_login']): ?>
                                            <?php echo formatDate($user['last_login'], 'd/m/Y H:i'); ?><br>
                                            <small class="text-muted">Logins: <?php echo $loginCount; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">Never logged in</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo formatDate($user['created_at'], 'd/m/Y'); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-info view-user" 
                                                    data-id="<?php echo $user['user_id']; ?>">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary edit-user" 
                                                    data-id="<?php echo $user['user_id']; ?>"
                                                    data-firstname="<?php echo htmlspecialchars($user['first_name']); ?>"
                                                    data-lastname="<?php echo htmlspecialchars($user['last_name']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($user['phone']); ?>"
                                                    data-department="<?php echo htmlspecialchars($user['department']); ?>"
                                                    data-status="<?php echo $user['status']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-warning reset-password" 
                                                    data-id="<?php echo $user['user_id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>">
                                                <i class="fas fa-key"></i>
                                            </button>
                                            <?php if ($user['user_type'] !== 'admin'): ?>
                                                <button type="button" class="btn btn-sm btn-danger delete-user" 
                                                        data-id="<?php echo $user['user_id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>">
                                                    <i class="fas fa-trash"></i>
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
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&type=<?php echo urlencode($userType); ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&type=<?php echo urlencode($userType); ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&type=<?php echo urlencode($userType); ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" role="dialog" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="username">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="password">Password *</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="generatePassword()">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_type">User Type *</label>
                                <select class="form-control" id="user_type" name="user_type" required>
                                    <option value="">Select Type</option>
                                    <option value="admin">Administrator</option>
                                    <option value="supervisor">Supervisor</option>
                                    <option value="student">Student</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="first_name">First Name *</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="last_name">Last Name *</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="department">Department</label>
                                <input type="text" class="form-control" id="department" name="department">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" role="dialog" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_first_name">First Name *</label>
                        <input type="text" class="form-control" id="edit_first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_last_name">Last Name *</label>
                        <input type="text" class="form-control" id="edit_last_name" name="last_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_phone">Phone Number</label>
                        <input type="tel" class="form-control" id="edit_phone" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="edit_department">Department</label>
                        <input type="text" class="form-control" id="edit_department" name="department">
                    </div>
                    <div class="form-group">
                        <label for="edit_status">Status *</label>
                        <select class="form-control" id="edit_status" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="pending">Pending</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    <input type="hidden" name="user_id" id="edit_user_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" role="dialog" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title" id="resetPasswordModalLabel">Reset Password</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to reset password for <strong id="resetUserName"></strong>?</p>
                    <p class="text-warning">The password will be reset to: <strong>Password123</strong></p>
                    <input type="hidden" name="user_id" id="reset_user_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" name="reset_password" class="btn btn-warning">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteUserModalLabel">Delete User</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete user <strong id="deleteUserName"></strong>?</p>
                    <p class="text-danger">This action cannot be undone. All user data will be permanently deleted.</p>
                    <input type="hidden" name="user_id" id="delete_user_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_user" class="btn btn-danger">Delete User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
// View user details (simplified version - you can implement AJAX later)
$('.view-user').on('click', function() {
    var userId = $(this).data('id');
    alert('View user details functionality - User ID: ' + userId);
    // Implement AJAX call to get user details
});

// Edit user modal
$('.edit-user').on('click', function() {
    var button = $(this);
    var userId = button.data('id');
    var firstName = button.data('firstname');
    var lastName = button.data('lastname');
    var phone = button.data('phone');
    var department = button.data('department');
    var status = button.data('status');
    
    $('#edit_user_id').val(userId);
    $('#edit_first_name').val(firstName);
    $('#edit_last_name').val(lastName);
    $('#edit_phone').val(phone);
    $('#edit_department').val(department);
    $('#edit_status').val(status);
    
    $('#editUserModal').modal('show');
});

// Reset password modal
$('.reset-password').on('click', function() {
    var button = $(this);
    var userId = button.data('id');
    var userName = button.data('name');
    
    $('#reset_user_id').val(userId);
    $('#resetUserName').text(userName);
    
    $('#resetPasswordModal').modal('show');
});

// Delete user modal
$('.delete-user').on('click', function() {
    var button = $(this);
    var userId = button.data('id');
    var userName = button.data('name');
    
    $('#delete_user_id').val(userId);
    $('#deleteUserName').text(userName);
    
    $('#deleteUserModal').modal('show');
});

// Generate random password
function generatePassword() {
    var length = 12;
    var charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()";
    var password = "";
    for (var i = 0, n = charset.length; i < length; ++i) {
        password += charset.charAt(Math.floor(Math.random() * n));
    }
    $('#password').val(password);
}

// Toggle password visibility
function togglePassword() {
    var passwordField = $('#password');
    var type = passwordField.attr('type') === 'password' ? 'text' : 'password';
    passwordField.attr('type', type);
    $(this).find('i').toggleClass('fa-eye fa-eye-slash');
}

// Initialize tooltips
$(document).ready(function() {
    $('[data-toggle="tooltip"]').tooltip();
    
    // Show flash messages
    <?php if (isset($_SESSION['success'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: '<?php echo $_SESSION['success']; ?>',
            timer: 3000,
            showConfirmButton: false
        });
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: '<?php echo $_SESSION['error']; ?>',
            timer: 3000,
            showConfirmButton: false
        });
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
});
</script>

<style>
.border-left-primary { border-left: 4px solid #4e73df !important; }
.border-left-danger { border-left: 4px solid #e74a3b !important; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
.border-left-info { border-left: 4px solid #36b9cc !important; }
.border-left-success { border-left: 4px solid #1cc88a !important; }
.border-left-secondary { border-left: 4px solid #858796 !important; }

.badge-danger { background-color: #e74c3c; color: white; }
.badge-warning { background-color: #f39c12; color: white; }
.badge-info { background-color: #3498db; color: white; }
.badge-success { background-color: #27ae60; color: white; }
.badge-secondary { background-color: #95a5a6; color: white; }

.table th {
    background-color: #f8f9fc;
    border-top: 1px solid #e3e6f0;
}

.btn-group .btn {
    margin-right: 3px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

.modal-body {
    max-height: 70vh;
    overflow-y: auto;
}

.input-group-append .btn {
    border: 1px solid #ced4da;
    border-left: none;
}

.input-group-append .btn:hover {
    background-color: #f8f9fa;
}
</style>