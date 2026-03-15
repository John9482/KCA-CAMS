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
$pageTitle = "Student Management";
$breadcrumb = ['Users', 'Student Management'];

// Handle actions
$action = isset($_GET['action']) ? sanitize($_GET['action']) : 'list';
$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$documentId = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 0;
$message = '';
$error = '';

// Handle document verification (for admin)
if (isset($_POST['verify_document'])) {
    $documentId = (int)$_POST['document_id'];
    $verificationStatus = sanitize($_POST['verification_status']);
    $comments = sanitize($_POST['verification_comments'] ?? '');
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Get document details
        $stmt = $pdo->prepare("
            SELECT d.*, s.student_id, s.user_id as student_user_id, 
                   u.first_name, u.last_name, u.email
            FROM documents d
            JOIN students s ON d.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE d.document_id = ?
        ");
        $stmt->execute([$documentId]);
        $document = $stmt->fetch();
        
        if (!$document) {
            throw new Exception('Document not found');
        }
        
        // Update document status
        $stmt = $pdo->prepare("
            UPDATE documents 
            SET status = ?, reviewed_by = ?, reviewed_at = NOW(), comments = ?
            WHERE document_id = ?
        ");
        $stmt->execute([
            $verificationStatus,
            $currentUser['user_id'],
            $comments,
            $documentId
        ]);
        
        // Send notification to student
        $notificationTitle = "Document " . ucfirst($verificationStatus) . " by Admin";
        $notificationMessage = "Your " . ucfirst($document['document_type']) . " document '" . 
                               $document['document_name'] . "' has been " . 
                               $verificationStatus . " by the administrator.";
        
        if (!empty($comments)) {
            $notificationMessage .= "\n\nComments: " . $comments;
        }
        
        sendNotification(
            $pdo,
            $document['student_user_id'],
            $notificationTitle,
            $notificationMessage,
            $verificationStatus == 'approved' ? 'success' : ($verificationStatus == 'rejected' ? 'error' : 'info'),
            $documentId,
            'document'
        );
        
        // Also notify supervisor if assigned
        if ($document['supervisor_id']) {
            $stmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
            $stmt->execute([$document['supervisor_id']]);
            $supervisor = $stmt->fetch();
            
            if ($supervisor) {
                sendNotification(
                    $pdo,
                    $supervisor['user_id'],
                    "Document " . ucfirst($verificationStatus) . " by Admin",
                    "Document for " . $document['first_name'] . " " . $document['last_name'] . 
                    " has been " . $verificationStatus . " by administrator.",
                    'info',
                    $documentId,
                    'document'
                );
            }
        }
        
        // Log activity
        logActivity($pdo, 'document_verification_admin', 
            "Document ID: $documentId - Status: $verificationStatus - Comments: $comments",
            $currentUser['user_id']
        );
        
        $pdo->commit();
        
        $_SESSION['success'] = "Document has been " . $verificationStatus . " successfully.";
        
        // Redirect back to appropriate page
        if (isset($_POST['from_student'])) {
            redirect("students.php?action=view&id=" . $document['student_id']);
        } elseif (isset($_POST['from_documents'])) {
            redirect("students.php?action=documents&id=" . $document['student_id']);
        } else {
            redirect("students.php");
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
        redirect("students.php");
    }
}

// Handle user status update (approve/reject/suspend)
if (isset($_POST['update_user_status'])) {
    $studentId = (int)$_POST['student_id'];
    $newStatus = sanitize($_POST['status']);
    $reason = sanitize($_POST['reason'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        // Get student details
        $stmt = $pdo->prepare("
            SELECT s.*, u.user_id, u.first_name, u.last_name, u.email, u.status as current_status
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ?
        ");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            throw new Exception('Student not found');
        }
        
        // Update user status
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?");
        $stmt->execute([$newStatus, $student['user_id']]);
        
        // If approving, also update email_verified
        if ($newStatus == 'active') {
            $stmt = $pdo->prepare("UPDATE users SET email_verified = 1 WHERE user_id = ?");
            $stmt->execute([$student['user_id']]);
        }
        
        // Send notification to student
        $statusMessages = [
            'active' => 'approved and activated',
            'inactive' => 'deactivated',
            'suspended' => 'suspended'
        ];
        
        $statusIcons = [
            'active' => 'success',
            'inactive' => 'warning',
            'suspended' => 'error'
        ];
        
        $notificationMessage = "Your account has been " . $statusMessages[$newStatus] . " by the administrator.";
        if ($reason) {
            $notificationMessage .= "\n\nReason: " . $reason;
        }
        
        sendNotification(
            $pdo,
            $student['user_id'],
            "Account " . ucfirst($newStatus),
            $notificationMessage,
            $statusIcons[$newStatus],
            $studentId,
            'student'
        );
        
        // Log activity
        logActivity($pdo, 'student_status_update', 
            "Student ID: $studentId - Status changed from {$student['current_status']} to $newStatus - Reason: $reason",
            $currentUser['user_id']
        );
        
        $pdo->commit();
        
        $_SESSION['success'] = "Student account has been " . $statusMessages[$newStatus] . " successfully.";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    redirect("students.php");
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_student'])) {
        // Add new student
        try {
            $pdo->beginTransaction();
            
            // Validate email domain
            $email = sanitize($_POST['email']);
            if (!validateKCAEmail($email, 'student')) {
                throw new Exception('Invalid student email. Must use @kca.ac.ke domain');
            }
            
            // Check if username or email exists
            if (usernameExists($pdo, $_POST['username'])) {
                throw new Exception('Username already exists');
            }
            if (emailExists($pdo, $email)) {
                throw new Exception('Email already exists');
            }
            
            // Generate student number if not provided
            $studentNumber = !empty($_POST['student_number']) ? 
                sanitize($_POST['student_number']) : 
                'STU' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Insert user (default status 'pending' for admin approval)
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, user_type, first_name, last_name, phone, 
                                  department, course, registration_number, status, email_verified, created_at) 
                VALUES (?, ?, ?, 'student', ?, ?, ?, ?, ?, ?, 'pending', 0, NOW())
            ");
            
            $hashedPassword = hashPassword($_POST['password']);
            $stmt->execute([
                sanitize($_POST['username']),
                $email,
                $hashedPassword,
                sanitize($_POST['first_name']),
                sanitize($_POST['last_name']),
                sanitize($_POST['phone']),
                sanitize($_POST['department']),
                sanitize($_POST['course']),
                sanitize($_POST['registration_number'] ?? '')
            ]);
            
            $userId = $pdo->lastInsertId();
            
            // Insert student
            $stmt = $pdo->prepare("
                INSERT INTO students (user_id, student_number, year_of_study, semester, attachment_status, created_at) 
                VALUES (?, ?, ?, ?, 'not_applied', NOW())
            ");
            
            $stmt->execute([
                $userId,
                $studentNumber,
                $_POST['year_of_study'] ?? 1,
                $_POST['semester'] ?? 1
            ]);
            
            $pdo->commit();
            
            logActivity($pdo, 'student_added', "Added new student: " . $_POST['first_name'] . ' ' . $_POST['last_name'], $currentUser['user_id']);
            
            $_SESSION['success'] = "Student added successfully. Account is pending approval.";
            header('Location: students.php');
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error adding student: " . $e->getMessage();
        }
    }
    
    elseif (isset($_POST['edit_student'])) {
        // Edit student
        try {
            $studentId = (int)$_POST['student_id'];
            
            // Update user
            $stmt = $pdo->prepare("
                UPDATE users 
                SET first_name = ?, last_name = ?, phone = ?, 
                    department = ?, course = ?, registration_number = ?
                WHERE user_id = (SELECT user_id FROM students WHERE student_id = ?)
            ");
            
            $stmt->execute([
                sanitize($_POST['first_name']),
                sanitize($_POST['last_name']),
                sanitize($_POST['phone']),
                sanitize($_POST['department']),
                sanitize($_POST['course']),
                sanitize($_POST['registration_number']),
                $studentId
            ]);
            
            // Update student
            $stmt = $pdo->prepare("
                UPDATE students 
                SET year_of_study = ?, semester = ?, student_number = ?,
                    attachment_status = ?, start_date = ?, end_date = ?, supervisor_id = ?
                WHERE student_id = ?
            ");
            
            $stmt->execute([
                $_POST['year_of_study'],
                $_POST['semester'],
                $_POST['student_number'],
                $_POST['attachment_status'],
                !empty($_POST['start_date']) ? $_POST['start_date'] : null,
                !empty($_POST['end_date']) ? $_POST['end_date'] : null,
                !empty($_POST['supervisor_id']) ? $_POST['supervisor_id'] : null,
                $studentId
            ]);
            
            logActivity($pdo, 'student_updated', "Updated student ID: $studentId", $currentUser['user_id']);
            
            $_SESSION['success'] = "Student updated successfully";
            header('Location: students.php');
            exit();
            
        } catch (Exception $e) {
            $error = "Error updating student: " . $e->getMessage();
        }
    }
    
    elseif (isset($_POST['bulk_action'])) {
        // Handle bulk actions
        $action = $_POST['bulk_action_type'];
        $selected = $_POST['selected_students'] ?? [];
        
        if (empty($selected)) {
            $error = "Please select at least one student";
        } else {
            $placeholders = implode(',', array_fill(0, count($selected), '?'));
            
            switch ($action) {
                case 'activate':
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET status = 'active', email_verified = 1
                        WHERE user_id IN (
                            SELECT user_id FROM students WHERE student_id IN ($placeholders)
                        )
                    ");
                    $stmt->execute($selected);
                    $message = count($selected) . " students activated successfully";
                    
                    // Send notifications
                    foreach ($selected as $sid) {
                        $stmt2 = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
                        $stmt2->execute([$sid]);
                        $uid = $stmt2->fetch()['user_id'];
                        
                        sendNotification(
                            $pdo,
                            $uid,
                            "Account Activated",
                            "Your account has been activated by the administrator. You can now log in.",
                            'success',
                            $sid,
                            'student'
                        );
                    }
                    break;
                    
                case 'deactivate':
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET status = 'inactive' 
                        WHERE user_id IN (
                            SELECT user_id FROM students WHERE student_id IN ($placeholders)
                        )
                    ");
                    $stmt->execute($selected);
                    $message = count($selected) . " students deactivated successfully";
                    break;
                    
                case 'approve':
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET status = 'active', email_verified = 1
                        WHERE user_id IN (
                            SELECT user_id FROM students WHERE student_id IN ($placeholders)
                        ) AND status = 'pending'
                    ");
                    $stmt->execute($selected);
                    $message = count($selected) . " students approved successfully";
                    
                    // Send notifications
                    foreach ($selected as $sid) {
                        $stmt2 = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
                        $stmt2->execute([$sid]);
                        $uid = $stmt2->fetch()['user_id'];
                        
                        sendNotification(
                            $pdo,
                            $uid,
                            "Account Approved",
                            "Your registration has been approved! You can now log in to the system.",
                            'success',
                            $sid,
                            'student'
                        );
                    }
                    break;
                    
                case 'delete':
                    // Soft delete - set status to suspended
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET status = 'suspended' 
                        WHERE user_id IN (
                            SELECT user_id FROM students WHERE student_id IN ($placeholders)
                        )
                    ");
                    $stmt->execute($selected);
                    $message = count($selected) . " students suspended successfully";
                    break;
            }
            
            if (!empty($message)) {
                $_SESSION['success'] = $message;
                header('Location: students.php');
                exit();
            }
        }
    }
}

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    if ($_GET['ajax'] == 'get_student') {
        $stmt = $pdo->prepare("
            SELECT s.*, u.*, 
                   sup.first_name as supervisor_first, 
                   sup.last_name as supervisor_last,
                   sup.supervisor_id
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN supervisors sup ON s.supervisor_id = sup.supervisor_id
            WHERE s.student_id = ?
        ");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if ($student) {
            // Don't send password
            unset($student['password']);
            echo json_encode(['success' => true, 'student' => $student]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Student not found']);
        }
        exit();
    }
    
    elseif ($_GET['ajax'] == 'get_documents') {
        $stmt = $pdo->prepare("
            SELECT d.*, u.first_name as reviewer_first, u.last_name as reviewer_last
            FROM documents d
            LEFT JOIN users u ON d.reviewed_by = u.user_id
            WHERE d.student_id = ?
            ORDER BY 
                CASE d.status 
                    WHEN 'pending' THEN 1 
                    WHEN 'approved' THEN 2 
                    WHEN 'rejected' THEN 3 
                END,
                d.uploaded_at DESC
        ");
        $stmt->execute([$studentId]);
        $documents = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'documents' => $documents]);
        exit();
    }
    
    elseif ($_GET['ajax'] == 'search') {
        $searchTerm = '%' . $_GET['q'] . '%';
        $stmt = $pdo->prepare("
            SELECT s.student_id, u.first_name, u.last_name, u.email, s.student_number, u.status
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR s.student_number LIKE ?
            LIMIT 10
        ");
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        $results = $stmt->fetchAll();
        echo json_encode($results);
        exit();
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$supervisor = isset($_GET['supervisor']) ? (int)$_GET['supervisor'] : 0;
$year = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'name';
$order = isset($_GET['order']) ? sanitize($_GET['order']) : 'ASC';

// Build query
$query = "
    SELECT 
        s.*, 
        u.first_name, 
        u.last_name, 
        u.email, 
        u.phone, 
        u.status as user_status,
        u.department, 
        u.course, 
        u.registration_number, 
        u.created_at as registered_date,
        u.email_verified,
        sup.supervisor_id,
        sup_user.first_name as supervisor_first,
        sup_user.last_name as supervisor_last,
        COUNT(DISTINCT a.attendance_id) as attendance_count,
        COALESCE(SUM(a.hours_worked), 0) as total_hours,
        COUNT(DISTINCT e.evaluation_id) as evaluation_count,
        MAX(e.evaluation_date) as last_evaluation,
        (SELECT grade FROM evaluations WHERE student_id = s.student_id ORDER BY evaluation_date DESC LIMIT 1) as latest_grade,
        (SELECT COUNT(*) FROM applications WHERE student_id = s.student_id) as has_application,
        (SELECT COUNT(*) FROM documents WHERE student_id = s.student_id AND status = 'pending') as pending_docs
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    LEFT JOIN supervisors sup ON s.supervisor_id = sup.supervisor_id
    LEFT JOIN users sup_user ON sup.user_id = sup_user.user_id
    LEFT JOIN attendance a ON s.student_id = a.student_id
    LEFT JOIN evaluations e ON s.student_id = e.student_id
    WHERE 1=1
";

$params = [];

if (!empty($search)) {
    $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR s.student_number LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
}

if (!empty($status)) {
    $query .= " AND u.status = ?";
    $params[] = $status;
}

if ($supervisor > 0) {
    $query .= " AND s.supervisor_id = ?";
    $params[] = $supervisor;
}

if ($year > 0) {
    $query .= " AND s.year_of_study = ?";
    $params[] = $year;
}

$query .= " GROUP BY s.student_id";

// Add sorting
switch ($sort) {
    case 'name':
        $query .= " ORDER BY u.first_name $order, u.last_name $order";
        break;
    case 'student_number':
        $query .= " ORDER BY s.student_number $order";
        break;
    case 'status':
        $query .= " ORDER BY u.status $order, s.attachment_status $order";
        break;
    case 'supervisor':
        $query .= " ORDER BY sup_user.first_name $order, sup_user.last_name $order";
        break;
    case 'progress':
        $query .= " ORDER BY s.attachment_status $order";
        break;
    case 'hours':
        $query .= " ORDER BY total_hours $order";
        break;
    case 'pending_docs':
        $query .= " ORDER BY pending_docs $order";
        break;
    default:
        $query .= " ORDER BY u.first_name ASC, u.last_name ASC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Get all supervisors for filter
$supervisors = $pdo->query("
    SELECT s.supervisor_id, u.first_name, u.last_name, 
           COUNT(DISTINCT st.student_id) as current_students,
           s.max_students
    FROM supervisors s
    JOIN users u ON s.user_id = u.user_id
    LEFT JOIN students st ON s.supervisor_id = st.supervisor_id
    WHERE u.status = 'active'
    GROUP BY s.supervisor_id, u.first_name, u.last_name, s.max_students
    ORDER BY u.first_name
")->fetchAll();

// Get statistics
$stats = [
    'total' => count($students),
    'active' => 0,
    'pending' => 0,
    'inactive' => 0,
    'suspended' => 0,
    'pending_approval' => 0,
    'completed' => 0,
    'ongoing' => 0,
    'without_supervisor' => 0,
    'pending_docs' => 0
];

foreach ($students as $student) {
    if ($student['user_status'] == 'active') $stats['active']++;
    if ($student['user_status'] == 'inactive') $stats['inactive']++;
    if ($student['user_status'] == 'suspended') $stats['suspended']++;
    if ($student['user_status'] == 'pending') $stats['pending_approval']++;
    if ($student['attachment_status'] == 'pending') $stats['pending']++;
    if ($student['attachment_status'] == 'completed') $stats['completed']++;
    if ($student['attachment_status'] == 'ongoing') $stats['ongoing']++;
    if (!$student['supervisor_id']) $stats['without_supervisor']++;
    $stats['pending_docs'] += $student['pending_docs'];
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Student Management</h2>
            <p class="text-muted">Manage all student accounts, approvals, and document reviews</p>
        </div>
        <div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                <i class="fas fa-user-plus me-2"></i>Add New Student
            </button>
            <button class="btn btn-outline-secondary ms-2" onclick="exportStudents()">
                <i class="fas fa-download me-2"></i>Export
            </button>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p class="mb-0">Total Students</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-success text-white">
                <div class="card-body">
                    <h3><?php echo $stats['active']; ?></h3>
                    <p class="mb-0">Active</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-warning text-white">
                <div class="card-body">
                    <h3><?php echo $stats['pending_approval']; ?></h3>
                    <p class="mb-0">Pending Approval</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-info text-white">
                <div class="card-body">
                    <h3><?php echo $stats['ongoing']; ?></h3>
                    <p class="mb-0">Ongoing Attachment</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-danger text-white">
                <div class="card-body">
                    <h3><?php echo $stats['pending_docs']; ?></h3>
                    <p class="mb-0">Pending Documents</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-secondary text-white">
                <div class="card-body">
                    <h3><?php echo $stats['completed']; ?></h3>
                    <p class="mb-0">Completed</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-dark text-white">
                <div class="card-body">
                    <h3><?php echo $stats['without_supervisor']; ?></h3>
                    <p class="mb-0">No Supervisor</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-purple text-white">
                <div class="card-body">
                    <h3><?php echo $stats['inactive'] + $stats['suspended']; ?></h3>
                    <p class="mb-0">Inactive/Suspended</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search students..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
                        <option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="suspended" <?php echo $status == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="supervisor">
                        <option value="0">All Supervisors</option>
                        <?php foreach ($supervisors as $sup): ?>
                            <option value="<?php echo $sup['supervisor_id']; ?>" <?php echo $supervisor == $sup['supervisor_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sup['first_name'] . ' ' . $sup['last_name']); ?>
                                (<?php echo $sup['current_students']; ?>/<?php echo $sup['max_students']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="year">
                        <option value="0">All Years</option>
                        <option value="1" <?php echo $year == 1 ? 'selected' : ''; ?>>Year 1</option>
                        <option value="2" <?php echo $year == 2 ? 'selected' : ''; ?>>Year 2</option>
                        <option value="3" <?php echo $year == 3 ? 'selected' : ''; ?>>Year 3</option>
                        <option value="4" <?php echo $year == 4 ? 'selected' : ''; ?>>Year 4</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i>
                    </button>
                </div>
                <div class="col-md-2">
                    <a href="students.php" class="btn btn-outline-secondary w-100">Clear Filters</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Students Table -->
    <div class="card">
        <div class="card-body">
            <form id="bulkActionForm" method="POST" onsubmit="return confirmBulkAction()">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center">
                        <span class="me-2">Bulk Actions:</span>
                        <select name="bulk_action_type" class="form-select form-select-sm me-2" style="width: 150px;">
                            <option value="approve">Approve Registration</option>
                            <option value="activate">Activate</option>
                            <option value="deactivate">Deactivate</option>
                            <option value="delete">Suspend</option>
                        </select>
                        <button type="submit" name="bulk_action" class="btn btn-sm btn-outline-primary">Apply</button>
                    </div>
                    <div class="table-info">
                        Showing <?php echo count($students); ?> students
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover" id="studentsTable">
                        <thead>
                            <tr>
                                <th width="30">
                                    <input type="checkbox" id="selectAll" onclick="toggleAll(this)">
                                </th>
                                <th>
                                    <a href="?sort=name&order=<?php echo $sort == 'name' && $order == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&supervisor=<?php echo $supervisor; ?>&year=<?php echo $year; ?>" class="text-decoration-none text-dark">
                                        Student
                                        <?php if ($sort == 'name'): ?>
                                            <i class="fas fa-chevron-<?php echo $order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="?sort=student_number&order=<?php echo $sort == 'student_number' && $order == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&supervisor=<?php echo $supervisor; ?>&year=<?php echo $year; ?>" class="text-decoration-none text-dark">
                                        Student ID
                                        <?php if ($sort == 'student_number'): ?>
                                            <i class="fas fa-chevron-<?php echo $order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>Contact</th>
                                <th>Department/Course</th>
                                <th>
                                    <a href="?sort=status&order=<?php echo $sort == 'status' && $order == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&supervisor=<?php echo $supervisor; ?>&year=<?php echo $year; ?>" class="text-decoration-none text-dark">
                                        Status
                                        <?php if ($sort == 'status'): ?>
                                            <i class="fas fa-chevron-<?php echo $order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="?sort=supervisor&order=<?php echo $sort == 'supervisor' && $order == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&supervisor=<?php echo $supervisor; ?>&year=<?php echo $year; ?>" class="text-decoration-none text-dark">
                                        Supervisor
                                        <?php if ($sort == 'supervisor'): ?>
                                            <i class="fas fa-chevron-<?php echo $order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="?sort=pending_docs&order=<?php echo $sort == 'pending_docs' && $order == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&supervisor=<?php echo $supervisor; ?>&year=<?php echo $year; ?>" class="text-decoration-none text-dark">
                                        Documents
                                        <?php if ($sort == 'pending_docs'): ?>
                                            <i class="fas fa-chevron-<?php echo $order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="?sort=progress&order=<?php echo $sort == 'progress' && $order == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&supervisor=<?php echo $supervisor; ?>&year=<?php echo $year; ?>" class="text-decoration-none text-dark">
                                        Progress
                                        <?php if ($sort == 'progress'): ?>
                                            <i class="fas fa-chevron-<?php echo $order == 'ASC' ? 'up' : 'down'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-5">
                                        <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No students found</p>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                                            Add your first student
                                        </button>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($students as $student): 
                                    $progress = getAttachmentProgress($pdo, $student['student_id']);
                                ?>
                                    <tr class="<?php echo $student['user_status'] == 'pending' ? 'table-warning' : ''; ?>">
                                        <td>
                                            <input type="checkbox" name="selected_students[]" value="<?php echo $student['student_id']; ?>" class="student-checkbox">
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle me-2 bg-<?php 
                                                    echo $student['user_status'] == 'active' ? 'success' : 
                                                         ($student['user_status'] == 'pending' ? 'warning' : 
                                                         ($student['user_status'] == 'inactive' ? 'secondary' : 'danger')); 
                                                ?>">
                                                    <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h6>
                                                    <small class="text-muted">Registered: <?php echo date('M d, Y', strtotime($student['registered_date'])); ?></small>
                                                    <?php if (!$student['email_verified']): ?>
                                                        <br><small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Email not verified</small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-bold"><?php echo htmlspecialchars($student['student_number']); ?></span>
                                            <br>
                                            <small class="text-muted">Year <?php echo $student['year_of_study']; ?>, Sem <?php echo $student['semester']; ?></small>
                                        </td>
                                        <td>
                                            <div><i class="fas fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($student['email']); ?></div>
                                            <?php if ($student['phone']): ?>
                                                <small><i class="fas fa-phone me-1 text-muted"></i><?php echo htmlspecialchars($student['phone']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($student['department'] ?? 'N/A'); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($student['course'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $statusColors = [
                                                'active' => 'success',
                                                'pending' => 'warning',
                                                'inactive' => 'secondary',
                                                'suspended' => 'danger'
                                            ];
                                            $statusIcons = [
                                                'active' => 'fa-check-circle',
                                                'pending' => 'fa-clock',
                                                'inactive' => 'fa-pause-circle',
                                                'suspended' => 'fa-ban'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $statusColors[$student['user_status']]; ?>">
                                                <i class="fas <?php echo $statusIcons[$student['user_status']]; ?> me-1"></i>
                                                <?php echo ucfirst($student['user_status']); ?>
                                            </span>
                                            <br>
                                            <small class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $student['attachment_status'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($student['supervisor_id']): ?>
                                                <div><?php echo htmlspecialchars($student['supervisor_first'] . ' ' . $student['supervisor_last']); ?></div>
                                                <small class="text-muted">Supervisor</small>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Not Assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($student['pending_docs'] > 0): ?>
                                                <span class="badge bg-warning"><?php echo $student['pending_docs']; ?> pending</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">All verified</span>
                                            <?php endif; ?>
                                            <br>
                                            <small class="text-muted">
                                                <a href="#" onclick="viewDocuments(<?php echo $student['student_id']; ?>)">View all</a>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($student['attachment_status'] == 'ongoing'): ?>
                                                <div class="progress mb-2" style="height: 6px;">
                                                    <div class="progress-bar bg-success" style="width: <?php echo $progress['completion']; ?>%"></div>
                                                </div>
                                                <small><?php echo round($progress['completion']); ?>% Complete</small>
                                            <?php elseif ($student['attachment_status'] == 'completed'): ?>
                                                <span class="badge bg-success">Completed</span>
                                                <?php if ($student['latest_grade']): ?>
                                                    <br><small>Grade: <?php echo $student['latest_grade']; ?></small>
                                                <?php endif; ?>
                                            <?php elseif ($student['has_application'] > 0): ?>
                                                <span class="badge bg-info">Applied</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Not Applied</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewStudent(<?php echo $student['student_id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-success" onclick="editStudent(<?php echo $student['student_id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($student['user_status'] == 'pending'): ?>
                                                    <button class="btn btn-sm btn-outline-warning" onclick="approveStudent(<?php echo $student['student_id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-outline-info" onclick="viewDocuments(<?php echo $student['student_id']; ?>)">
                                                    <i class="fas fa-file-alt"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="updateStatus(<?php echo $student['student_id']; ?>, '<?php echo $student['first_name'] . ' ' . $student['last_name']; ?>')">
                                                    <i class="fas fa-user-cog"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" onsubmit="return validateStudentForm(this)">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        New students will be created with <strong>pending</strong> status and require approval before they can log in.
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username *</label>
                            <input type="text" name="username" class="form-control" required 
                                   onblur="checkUsername(this)">
                            <small class="form-text text-muted">3-20 characters, letters and numbers only</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Student Number</label>
                            <input type="text" name="student_number" class="form-control" 
                                   placeholder="Auto-generated if empty">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required 
                                   onblur="checkEmail(this)">
                            <small class="form-text text-muted">Must end with @kca.ac.ke</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password *</label>
                            <input type="password" name="password" class="form-control" required 
                                   minlength="8">
                            <small class="form-text text-muted">Minimum 8 characters</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Confirm Password *</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Course</label>
                            <input type="text" name="course" class="form-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Registration Number</label>
                            <input type="text" name="registration_number" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Year of Study</label>
                            <select name="year_of_study" class="form-select">
                                <option value="1">Year 1</option>
                                <option value="2">Year 2</option>
                                <option value="3">Year 3</option>
                                <option value="4">Year 4</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                                <option value="3">Semester 3</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="student_id" id="edit_student_id">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Student Number</label>
                            <input type="text" name="student_number" id="edit_student_number" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" id="edit_phone" class="form-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" id="edit_department" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Course</label>
                            <input type="text" name="course" id="edit_course" class="form-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Registration Number</label>
                            <input type="text" name="registration_number" id="edit_registration_number" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Year of Study</label>
                            <select name="year_of_study" id="edit_year_of_study" class="form-select">
                                <option value="1">Year 1</option>
                                <option value="2">Year 2</option>
                                <option value="3">Year 3</option>
                                <option value="4">Year 4</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" id="edit_semester" class="form-select">
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                                <option value="3">Semester 3</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Attachment Status</label>
                            <select name="attachment_status" id="edit_attachment_status" class="form-select">
                                <option value="not_applied">Not Applied</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                                <option value="ongoing">Ongoing</option>
                                <option value="completed">Completed</option>
                                <option value="terminated">Terminated</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Supervisor</label>
                            <select name="supervisor_id" id="edit_supervisor_id" class="form-select">
                                <option value="">None</option>
                                <?php foreach ($supervisors as $sup): ?>
                                    <option value="<?php echo $sup['supervisor_id']; ?>">
                                        <?php echo htmlspecialchars($sup['first_name'] . ' ' . $sup['last_name']); ?>
                                        (<?php echo $sup['current_students']; ?>/<?php echo $sup['max_students']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" id="edit_start_date" class="form-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" id="edit_end_date" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_student" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Student Modal -->
<div class="modal fade" id="viewStudentModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="studentDetails">
                <!-- Loaded via AJAX -->
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Document Verification Modal -->
<div class="modal fade" id="verifyDocumentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Verify Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="document_id" id="verify_doc_id">
                    <input type="hidden" name="from_student" id="from_student" value="1">
                    
                    <div class="form-group mb-3">
                        <label>Document Type</label>
                        <p id="verify_doc_type" class="form-control-static"></p>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label>Student</label>
                        <p id="verify_student_name" class="form-control-static"></p>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label>Verification Status</label>
                        <select name="verification_status" class="form-control" required>
                            <option value="">Select Status</option>
                            <option value="approved">Approve</option>
                            <option value="rejected">Reject</option>
                            <option value="pending">Mark as Pending</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label>Comments (Optional)</label>
                        <textarea name="verification_comments" class="form-control" rows="4"></textarea>
                        <small class="text-muted">
                            Provide detailed feedback about the document, especially if rejecting
                        </small>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="notify_student" checked>
                        <label class="form-check-label" for="notify_student">
                            Send notification to student
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="verify_document" class="btn btn-primary">Submit Verification</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Student Documents Modal -->
<div class="modal fade" id="documentsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Student Documents</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="documentsContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Update Student Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="student_id" id="status_student_id">
                    
                    <div class="form-group mb-3">
                        <label>Student</label>
                        <p id="status_student_name" class="form-control-static"></p>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label>New Status</label>
                        <select name="status" class="form-control" required>
                            <option value="">Select Status</option>
                            <option value="active">Active (Approved)</option>
                            <option value="pending">Pending Approval</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label>Reason (Optional)</label>
                        <textarea name="reason" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_user_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .avatar-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        font-size: 0.9rem;
    }
    
    .stat-card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
    }
    
    .stat-card .card-body {
        padding: 1.5rem;
    }
    
    .stat-card h3 {
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    
    .bg-purple {
        background-color: #9b59b6 !important;
    }
    
    .table th {
        background-color: #f8f9fa;
        border-bottom: 2px solid #dee2e6;
        font-weight: 600;
        color: var(--primary-color);
    }
    
    .table td {
        vertical-align: middle;
    }
    
    .table-warning {
        background-color: #fff3cd !important;
    }
    
    .btn-group {
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .btn-group .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.8rem;
    }
    
    .btn-group .btn:hover {
        transform: translateY(-2px);
    }
    
    .progress {
        background-color: #e9ecef;
        border-radius: 10px;
    }
    
    .progress-bar {
        border-radius: 10px;
    }
    
    .badge {
        padding: 0.5em 0.8em;
        font-weight: 500;
    }
    
    .table-hover tbody tr:hover {
        background-color: #f8f9fa;
        cursor: pointer;
    }
    
    .form-text {
        font-size: 0.8rem;
        color: #6c757d;
    }
    
    .modal-xl {
        max-width: 90%;
    }
</style>

<script>
let currentStudentId = null;

function toggleAll(checkbox) {
    const checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
}

function confirmBulkAction() {
    const selected = document.querySelectorAll('.student-checkbox:checked').length;
    if (selected === 0) {
        alert('Please select at least one student');
        return false;
    }
    
    const action = document.querySelector('select[name="bulk_action_type"]').value;
    const actionText = action === 'approve' ? 'approve' : 
                      action === 'activate' ? 'activate' : 
                      action === 'deactivate' ? 'deactivate' : 'suspend';
    
    return confirm(`Are you sure you want to ${actionText} ${selected} student(s)?`);
}

function viewStudent(id) {
    currentStudentId = id;
    const modal = new bootstrap.Modal(document.getElementById('viewStudentModal'));
    
    // Load student details via AJAX
    fetch(`students.php?ajax=get_student&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayStudentDetails(data.student);
            } else {
                document.getElementById('studentDetails').innerHTML = `
                    <div class="alert alert-danger">Error loading student details</div>
                `;
            }
        })
        .catch(error => {
            document.getElementById('studentDetails').innerHTML = `
                <div class="alert alert-danger">Error loading student details</div>
            `;
        });
    
    modal.show();
}

function displayStudentDetails(student) {
    const statusColor = student.user_status == 'active' ? 'success' : 
                       student.user_status == 'pending' ? 'warning' : 
                       student.user_status == 'inactive' ? 'secondary' : 'danger';
    
    const html = `
        <div class="row">
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-body text-center">
                        <div class="avatar-circle mx-auto mb-3 bg-${statusColor}" style="width: 80px; height: 80px; font-size: 2rem;">
                            ${student.first_name.charAt(0)}${student.last_name.charAt(0)}
                        </div>
                        <h4>${student.first_name} ${student.last_name}</h4>
                        <p class="text-muted mb-1">${student.student_number}</p>
                        <span class="badge bg-${statusColor}">
                            ${student.user_status}
                        </span>
                        ${!student.email_verified ? '<br><span class="badge bg-warning mt-2">Email not verified</span>' : ''}
                    </div>
                </div>
                
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0">Quick Stats</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Year of Study:</span>
                            <strong>Year ${student.year_of_study}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Semester:</span>
                            <strong>${student.semester}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Attachment Status:</span>
                            <span class="badge bg-info">${student.attachment_status}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Registered:</span>
                            <strong>${new Date(student.created_at).toLocaleDateString()}</strong>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0">Personal Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="text-muted">Email</label>
                                <p class="mb-0">${student.email}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted">Phone</label>
                                <p class="mb-0">${student.phone || 'Not provided'}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted">Department</label>
                                <p class="mb-0">${student.department || 'Not set'}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted">Course</label>
                                <p class="mb-0">${student.course || 'Not set'}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted">Registration Number</label>
                                <p class="mb-0">${student.registration_number || 'Not set'}</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Attachment Information</h6>
                        <button class="btn btn-sm btn-primary" onclick="viewDocuments(${student.student_id})">
                            <i class="fas fa-file-alt"></i> View Documents
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="text-muted">Supervisor</label>
                                <p class="mb-0">${student.supervisor_first ? student.supervisor_first + ' ' + student.supervisor_last : 'Not assigned'}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted">Start Date</label>
                                <p class="mb-0">${student.start_date ? new Date(student.start_date).toLocaleDateString() : 'Not started'}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted">End Date</label>
                                <p class="mb-0">${student.end_date ? new Date(student.end_date).toLocaleDateString() : 'Not set'}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('studentDetails').innerHTML = html;
}

function editStudent(id) {
    fetch(`students.php?ajax=get_student&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const student = data.student;
                
                document.getElementById('edit_student_id').value = student.student_id;
                document.getElementById('edit_first_name').value = student.first_name;
                document.getElementById('edit_last_name').value = student.last_name;
                document.getElementById('edit_student_number').value = student.student_number;
                document.getElementById('edit_phone').value = student.phone || '';
                document.getElementById('edit_department').value = student.department || '';
                document.getElementById('edit_course').value = student.course || '';
                document.getElementById('edit_registration_number').value = student.registration_number || '';
                document.getElementById('edit_year_of_study').value = student.year_of_study;
                document.getElementById('edit_semester').value = student.semester;
                document.getElementById('edit_attachment_status').value = student.attachment_status;
                document.getElementById('edit_supervisor_id').value = student.supervisor_id || '';
                document.getElementById('edit_start_date').value = student.start_date || '';
                document.getElementById('edit_end_date').value = student.end_date || '';
                
                const modal = new bootstrap.Modal(document.getElementById('editStudentModal'));
                modal.show();
            }
        });
}

function viewDocuments(studentId) {
    const modal = new bootstrap.Modal(document.getElementById('documentsModal'));
    
    fetch(`students.php?ajax=get_documents&id=${studentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayDocuments(data.documents, studentId);
            } else {
                document.getElementById('documentsContent').innerHTML = `
                    <div class="alert alert-danger">Error loading documents</div>
                `;
            }
        })
        .catch(error => {
            document.getElementById('documentsContent').innerHTML = `
                <div class="alert alert-danger">Error loading documents</div>
            `;
        });
    
    modal.show();
}

function displayDocuments(documents, studentId) {
    if (documents.length === 0) {
        document.getElementById('documentsContent').innerHTML = `
            <div class="text-center py-5">
                <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                <h5>No Documents Found</h5>
                <p class="text-muted">This student hasn't uploaded any documents yet.</p>
            </div>
        `;
        return;
    }
    
    let html = `
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Type</th>
                        <th>Uploaded</th>
                        <th>Size</th>
                        <th>Status</th>
                        <th>Reviewer</th>
                        <th>Comments</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    documents.forEach(doc => {
        const statusClass = doc.status == 'approved' ? 'success' : 
                           doc.status == 'pending' ? 'warning' : 'danger';
        
        html += `
            <tr class="${doc.status}-row">
                <td>
                    <strong>${escapeHtml(doc.document_name)}</strong>
                    ${doc.description ? '<br><small>' + escapeHtml(doc.description.substring(0, 50)) + '</small>' : ''}
                </td>
                <td><span class="badge bg-info">${doc.document_type}</span></td>
                <td>${new Date(doc.uploaded_at).toLocaleDateString()}</td>
                <td>${formatFileSize(doc.file_size)}</td>
                <td><span class="badge bg-${statusClass}">${doc.status}</span></td>
                <td>${doc.reviewer_first ? doc.reviewer_first + ' ' + doc.reviewer_last : '-'}</td>
                <td>
                    ${doc.comments ? 
                        '<button class="btn btn-sm btn-link" onclick="alert(\'' + escapeHtml(doc.comments) + '\')">View</button>' : 
                        '-'}
                </td>
                <td>
                    <div class="btn-group">
                        <a href="../assets/uploads/documents/${doc.file_path}" class="btn btn-sm btn-outline-primary" target="_blank">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="../assets/uploads/documents/${doc.file_path}" class="btn btn-sm btn-outline-success" download>
                            <i class="fas fa-download"></i>
                        </a>
                        <button class="btn btn-sm btn-outline-warning" onclick="verifyDocument(${doc.document_id}, '${doc.document_type}', ${studentId})">
                            <i class="fas fa-check-circle"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    
    html += `
                </tbody>
            </table>
        </div>
    `;
    
    document.getElementById('documentsContent').innerHTML = html;
}

function verifyDocument(docId, docType, studentId) {
    document.getElementById('verify_doc_id').value = docId;
    document.getElementById('verify_doc_type').textContent = docType;
    document.getElementById('verify_student_name').textContent = 'Student ID: ' + studentId;
    document.getElementById('from_student').value = '1';
    
    new bootstrap.Modal(document.getElementById('verifyDocumentModal')).show();
}

function updateStatus(studentId, studentName) {
    document.getElementById('status_student_id').value = studentId;
    document.getElementById('status_student_name').textContent = studentName;
    
    new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
}

function approveStudent(studentId) {
    document.getElementById('status_student_id').value = studentId;
    document.querySelector('select[name="status"]').value = 'active';
    
    new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
}

function deleteStudent(id) {
    if (confirm('Are you sure you want to suspend this student? This action can be reversed.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="bulk_action" value="1">
            <input type="hidden" name="bulk_action_type" value="delete">
            <input type="hidden" name="selected_students[]" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function viewProgress(id) {
    window.location.href = `reports.php?student_id=${id}`;
}

function checkUsername(input) {
    const username = input.value;
    if (username.length < 3) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
        input.nextElementSibling.innerHTML = 'Username must be at least 3 characters';
        return false;
    }
    
    if (!/^[a-zA-Z0-9_]+$/.test(username)) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
        input.nextElementSibling.innerHTML = 'Only letters, numbers and underscore allowed';
        return false;
    }
    
    // Check availability via AJAX
    fetch(`../api/auth.php?action=check_username&username=${username}`)
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');
                input.nextElementSibling.innerHTML = 'Username already taken';
            } else {
                input.classList.remove('is-invalid');
                input.classList.add('is-valid');
                input.nextElementSibling.innerHTML = 'Username available';
            }
        });
}

function checkEmail(input) {
    const email = input.value;
    
    if (!email.endsWith('@kca.ac.ke')) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
        input.nextElementSibling.innerHTML = 'Must be a valid KCA email (@kca.ac.ke)';
        return false;
    }
    
    // Check availability via AJAX
    fetch(`../api/auth.php?action=check_email&email=${email}`)
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');
                input.nextElementSibling.innerHTML = 'Email already registered';
            } else {
                input.classList.remove('is-invalid');
                input.classList.add('is-valid');
                input.nextElementSibling.innerHTML = 'Email available';
            }
        });
}

function validateStudentForm(form) {
    const password = form.password.value;
    const confirm = form.confirm_password.value;
    
    if (password !== confirm) {
        alert('Passwords do not match');
        return false;
    }
    
    if (password.length < 8) {
        alert('Password must be at least 8 characters long');
        return false;
    }
    
    return true;
}

function exportStudents() {
    window.location.href = `reports.php?export=students&format=csv`;
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Search functionality
let searchTimeout;
const searchInput = document.querySelector('input[name="search"]');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            this.form.submit();
        }, 500);
    });
}

// Double click to view student
document.querySelectorAll('tbody tr').forEach(row => {
    row.addEventListener('dblclick', function() {
        const viewBtn = this.querySelector('.btn-outline-primary');
        if (viewBtn) {
            const onclick = viewBtn.getAttribute('onclick');
            const match = onclick.match(/\d+/);
            if (match) {
                viewStudent(match[0]);
            }
        }
    });
});

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.remove();
        }, 500);
    });
}, 5000);
</script>

<?php
include '../includes/footer.php';
?>