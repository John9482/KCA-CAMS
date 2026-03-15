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
$pageTitle = "Supervisor Assignments";
$breadcrumb = ['Assignments'];

/**
 * Function to send notifications when supervisor is assigned
 */
function notifySupervisorAssignment($pdo, $studentId, $supervisorId) {
    try {
        // Get student details
        $stmt = $pdo->prepare("
            SELECT s.user_id, u.first_name as student_first, u.last_name as student_last, u.email as student_email,
                   s.student_number
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ?
        ");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();

        // Get supervisor details
        $stmt = $pdo->prepare("
            SELECT s.user_id, u.first_name as supervisor_first, u.last_name as supervisor_last, u.email as supervisor_email
            FROM supervisors s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
        ");
        $stmt->execute([$supervisorId]);
        $supervisor = $stmt->fetch();

        if ($student && $supervisor) {
            // Notify student
            sendNotification(
                $pdo,
                $student['user_id'],
                'Supervisor Assigned',
                "Supervisor {$supervisor['supervisor_first']} {$supervisor['supervisor_last']} has been assigned to you. You can now communicate with them and log attendance.",
                'success',
                $supervisorId,
                'supervisor'
            );

            // Notify supervisor
            sendNotification(
                $pdo,
                $supervisor['user_id'],
                'New Student Assigned',
                "Student {$student['student_first']} {$student['student_last']} ({$student['student_number']}) has been assigned to you for supervision.",
                'info',
                $studentId,
                'student'
            );

            // Log the activity
            logActivity($pdo, 'supervisor_assigned', 
                "Supervisor {$supervisor['supervisor_first']} {$supervisor['supervisor_last']} assigned to student {$student['student_first']} {$student['student_last']}", 
                $_SESSION['user_id']
            );
        }
    } catch (Exception $e) {
        error_log("Error in notifySupervisorAssignment: " . $e->getMessage());
    }
}

/**
 * Function to check if supervisor has capacity
 */
function checkSupervisorCapacity($pdo, $supervisorId) {
    $stmt = $pdo->prepare("
        SELECT current_students, max_students 
        FROM supervisors 
        WHERE supervisor_id = ?
    ");
    $stmt->execute([$supervisorId]);
    $supervisor = $stmt->fetch();
    
    return $supervisor && $supervisor['current_students'] < $supervisor['max_students'];
}

/**
 * Function to get supervisor workload statistics
 */
function getSupervisorWorkload($pdo) {
    $stmt = $pdo->query("
        SELECT 
            sp.supervisor_id,
            u.first_name,
            u.last_name,
            sp.staff_id,
            sp.department,
            sp.current_students,
            sp.max_students,
            (sp.max_students - sp.current_students) as available_slots,
            CASE 
                WHEN sp.current_students = 0 THEN 'No Students'
                WHEN sp.current_students < sp.max_students * 0.5 THEN 'Light'
                WHEN sp.current_students < sp.max_students * 0.8 THEN 'Moderate'
                ELSE 'Heavy'
            END as workload
        FROM supervisors sp
        JOIN users u ON sp.user_id = u.user_id
        ORDER BY sp.current_students DESC
    ");
    return $stmt->fetchAll();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['assign_supervisor'])) {
        $studentId = (int)$_POST['student_id'];
        $supervisorId = (int)$_POST['supervisor_id'];
        $notes = isset($_POST['assignment_notes']) ? sanitize($_POST['assignment_notes']) : '';
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Check if supervisor has capacity
            if (!checkSupervisorCapacity($pdo, $supervisorId)) {
                throw new Exception("Supervisor has reached maximum capacity");
            }
            
            // Check if student already has a supervisor
            $checkStmt = $pdo->prepare("SELECT supervisor_id FROM students WHERE student_id = ? AND supervisor_id IS NOT NULL");
            $checkStmt->execute([$studentId]);
            if ($checkStmt->fetch()) {
                throw new Exception("Student already has a supervisor assigned");
            }
            
            // Assign supervisor to student
            $stmt = $pdo->prepare("UPDATE students SET supervisor_id = ?, attachment_status = 'ongoing' WHERE student_id = ?");
            $stmt->execute([$supervisorId, $studentId]);
            
            // Update supervisor's student count
            $stmt = $pdo->prepare("UPDATE supervisors SET current_students = current_students + 1 WHERE supervisor_id = ?");
            $stmt->execute([$supervisorId]);
            
            // Create assignment record
            $stmt = $pdo->prepare("INSERT INTO assignments (student_id, supervisor_id, assigned_by, assignment_date, status, notes) 
                                   VALUES (?, ?, ?, CURDATE(), 'active', ?)");
            $stmt->execute([$studentId, $supervisorId, $currentUser['user_id'], $notes]);
            
            // Send notifications
            notifySupervisorAssignment($pdo, $studentId, $supervisorId);
            
            $pdo->commit();
            $_SESSION['success'] = "Supervisor assigned successfully!";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Failed to assign supervisor: " . $e->getMessage();
        }
        
        header('Location: assignments.php');
        exit();
    }
    
    if (isset($_POST['reassign_supervisor'])) {
        $assignmentId = (int)$_POST['assignment_id'];
        $newSupervisorId = (int)$_POST['new_supervisor_id'];
        $reason = sanitize($_POST['reason']);
        
        $pdo->beginTransaction();
        
        try {
            // Get old assignment details
            $stmt = $pdo->prepare("SELECT * FROM assignments WHERE assignment_id = ?");
            $stmt->execute([$assignmentId]);
            $assignment = $stmt->fetch();
            
            if (!$assignment) {
                throw new Exception("Assignment not found");
            }
            
            // Check if new supervisor has capacity
            if (!checkSupervisorCapacity($pdo, $newSupervisorId)) {
                throw new Exception("New supervisor has reached maximum capacity");
            }
            
            // Update old supervisor count
            $stmt = $pdo->prepare("UPDATE supervisors SET current_students = current_students - 1 WHERE supervisor_id = ?");
            $stmt->execute([$assignment['supervisor_id']]);
            
            // Update new supervisor count
            $stmt = $pdo->prepare("UPDATE supervisors SET current_students = current_students + 1 WHERE supervisor_id = ?");
            $stmt->execute([$newSupervisorId]);
            
            // Update student record
            $stmt = $pdo->prepare("UPDATE students SET supervisor_id = ? WHERE student_id = ?");
            $stmt->execute([$newSupervisorId, $assignment['student_id']]);
            
            // Update old assignment status
            $stmt = $pdo->prepare("UPDATE assignments SET status = 'transferred', notes = CONCAT(notes, '\nReassigned: ', ?) WHERE assignment_id = ?");
            $stmt->execute([$reason, $assignmentId]);
            
            // Create new assignment record
            $stmt = $pdo->prepare("INSERT INTO assignments (student_id, supervisor_id, assigned_by, assignment_date, status, notes) 
                                   VALUES (?, ?, ?, CURDATE(), 'active', 'Reassigned from previous supervisor')");
            $stmt->execute([$assignment['student_id'], $newSupervisorId, $currentUser['user_id']]);
            
            // Send notifications
            notifySupervisorAssignment($pdo, $assignment['student_id'], $newSupervisorId);
            
            $pdo->commit();
            $_SESSION['success'] = "Student reassigned successfully!";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Failed to reassign: " . $e->getMessage();
        }
        
        header('Location: assignments.php');
        exit();
    }
    
    if (isset($_POST['terminate_assignment'])) {
        $assignmentId = (int)$_POST['assignment_id'];
        $reason = sanitize($_POST['reason']);
        
        $pdo->beginTransaction();
        
        try {
            // Get assignment details
            $stmt = $pdo->prepare("SELECT * FROM assignments WHERE assignment_id = ?");
            $stmt->execute([$assignmentId]);
            $assignment = $stmt->fetch();
            
            if (!$assignment) {
                throw new Exception("Assignment not found");
            }
            
            // Update supervisor count
            $stmt = $pdo->prepare("UPDATE supervisors SET current_students = current_students - 1 WHERE supervisor_id = ?");
            $stmt->execute([$assignment['supervisor_id']]);
            
            // Update student record
            $stmt = $pdo->prepare("UPDATE students SET supervisor_id = NULL, attachment_status = 'approved' WHERE student_id = ?");
            $stmt->execute([$assignment['student_id']]);
            
            // Update assignment status
            $stmt = $pdo->prepare("UPDATE assignments SET status = 'terminated', notes = CONCAT(notes, '\nTerminated: ', ?) WHERE assignment_id = ?");
            $stmt->execute([$reason, $assignmentId]);
            
            // Get student details for notification
            $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
            $stmt->execute([$assignment['student_id']]);
            $student = $stmt->fetch();
            
            if ($student) {
                sendNotification(
                    $pdo,
                    $student['user_id'],
                    'Supervisor Assignment Terminated',
                    "Your supervisor assignment has been terminated. Reason: " . $reason,
                    'warning',
                    $assignmentId,
                    'assignment'
                );
            }
            
            $pdo->commit();
            $_SESSION['success'] = "Assignment terminated successfully!";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Failed to terminate: " . $e->getMessage();
        }
        
        header('Location: assignments.php');
        exit();
    }
}

// Get data for the page
// Students without supervisors
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.course, u.department
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    WHERE s.supervisor_id IS NULL 
    AND s.attachment_status IN ('approved', 'pending')
    ORDER BY s.student_id DESC
");
$stmt->execute();
$unassignedStudents = $stmt->fetchAll();

// Available supervisors
$stmt = $pdo->prepare("
    SELECT sp.*, u.first_name, u.last_name, u.email, u.department,
           (sp.max_students - sp.current_students) as available_slots
    FROM supervisors sp
    JOIN users u ON sp.user_id = u.user_id
    WHERE sp.availability IN ('available', 'limited')
    AND sp.current_students < sp.max_students
    ORDER BY available_slots DESC, sp.current_students ASC
");
$stmt->execute();
$availableSupervisors = $stmt->fetchAll();

// Current assignments
$stmt = $pdo->prepare("
    SELECT a.*, 
           s.student_number, stu.first_name as student_first, stu.last_name as student_last,
           sp.staff_id, sup.first_name as supervisor_first, sup.last_name as supervisor_last,
           u.first_name as assigned_by_first, u.last_name as assigned_by_last
    FROM assignments a
    JOIN students s ON a.student_id = s.student_id
    JOIN users stu ON s.user_id = stu.user_id
    JOIN supervisors sp ON a.supervisor_id = sp.supervisor_id
    JOIN users sup ON sp.user_id = sup.user_id
    JOIN users u ON a.assigned_by = u.user_id
    WHERE a.status = 'active'
    ORDER BY a.assignment_date DESC
");
$stmt->execute();
$currentAssignments = $stmt->fetchAll();

// All supervisors with workload
$supervisorWorkload = getSupervisorWorkload($pdo);

// Calculate statistics
$totalSlots = array_sum(array_column($supervisorWorkload, 'max_students'));
$usedSlots = array_sum(array_column($supervisorWorkload, 'current_students'));
$utilization = $totalSlots > 0 ? round(($usedSlots / $totalSlots) * 100) : 0;

// Include header
include '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Custom Styles */
        :root {
            --primary-color: #3498db;
            --secondary-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --dark-color: #2c3e50;
        }

        .stat-card {
            border-radius: 12px;
            border: none;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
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
            font-size: 2rem;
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
        
        .table th {
            font-weight: 600;
            color: #495057;
            border-bottom-width: 2px;
        }
        
        .table tbody tr {
            transition: background-color 0.2s ease;
        }
        
        .table tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.05);
        }
        
        .nav-tabs .nav-link {
            color: #6c757d;
            font-weight: 500;
            padding: 0.75rem 1.25rem;
            border: none;
            position: relative;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background-color: transparent;
            border-bottom: 3px solid var(--primary-color);
        }
        
        .nav-tabs .nav-link:hover {
            color: var(--primary-color);
            background-color: rgba(52, 152, 219, 0.05);
        }
        
        .page-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        
        .page-title {
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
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
        }
        
        .card-body {
            padding: 1.5rem;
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
        
        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
        }
        
        .capacity-bar {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .capacity-fill {
            height: 100%;
            background: var(--primary-color);
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .alert {
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            min-width: 300px;
            max-width: 400px;
            padding: 1rem;
            border-radius: 8px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 9999;
            animation: slideInRight 0.3s ease;
        }
        
        .toast-success { background: #28a745; }
        .toast-error { background: #dc3545; }
        .toast-info { background: #17a2b8; }
        .toast-warning { background: #ffc107; color: #333; }
        
        .toast-close {
            background: none;
            border: none;
            color: inherit;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0;
            margin-left: 1rem;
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
        
        @media print {
            .sidebar, .top-header, .page-header .btn, .card-header .btn,
            .modal, .nav-tabs, .badge, .toast {
                display: none !important;
            }
            
            .card {
                border: 1px solid #dee2e6 !important;
                box-shadow: none !important;
            }
            
            .table {
                border: 1px solid #dee2e6;
            }
            
            .table th, .table td {
                border: 1px solid #dee2e6;
            }
        }
        
        @media (max-width: 768px) {
            .stat-number {
                font-size: 1.5rem;
            }
            
            .page-header {
                padding: 1rem;
            }
            
            .modal-dialog {
                margin: 0.5rem;
            }
            
            .table-responsive {
                font-size: 0.875rem;
            }
            
            .btn-sm {
                padding: 0.25rem 0.5rem;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <!-- Flash Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Page Header -->
            <div class="page-header mb-4">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h1 class="page-title mb-2">
                            <i class="fas fa-user-check me-2"></i><?php echo $pageTitle; ?>
                        </h1>
                        <p class="text-muted mb-0">Manage supervisor assignments for students</p>
                    </div>
                    <div class="col-md-6 text-end">
                        <?php if (!empty($unassignedStudents) && !empty($availableSupervisors)): ?>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal">
                                <i class="fas fa-user-plus me-1"></i> New Assignment
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-outline-primary" onclick="window.print()">
                            <i class="fas fa-print me-1"></i> Print
                        </button>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon me-3">
                                    <i class="fas fa-user-graduate fa-2x"></i>
                                </div>
                                <div>
                                    <h2 class="stat-number mb-0"><?php echo count($unassignedStudents); ?></h2>
                                    <p class="stat-label mb-0">Unassigned Students</p>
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
                                    <i class="fas fa-user-tie fa-2x"></i>
                                </div>
                                <div>
                                    <h2 class="stat-number mb-0"><?php echo count($availableSupervisors); ?></h2>
                                    <p class="stat-label mb-0">Available Supervisors</p>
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
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                                <div>
                                    <h2 class="stat-number mb-0"><?php echo count($currentAssignments); ?></h2>
                                    <p class="stat-label mb-0">Active Assignments</p>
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
                                    <i class="fas fa-chart-pie fa-2x"></i>
                                </div>
                                <div>
                                    <h2 class="stat-number mb-0"><?php echo $utilization; ?>%</h2>
                                    <p class="stat-label mb-0">Supervisor Utilization</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Tabs -->
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" id="assignmentsTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="unassigned-tab" data-bs-toggle="tab" data-bs-target="#unassigned" type="button">
                                <i class="fas fa-user-clock me-1"></i> Unassigned Students
                                <?php if (count($unassignedStudents) > 0): ?>
                                    <span class="badge bg-danger ms-1"><?php echo count($unassignedStudents); ?></span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="assignments-tab" data-bs-toggle="tab" data-bs-target="#assignments" type="button">
                                <i class="fas fa-list-check me-1"></i> Current Assignments
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="supervisors-tab" data-bs-toggle="tab" data-bs-target="#supervisors" type="button">
                                <i class="fas fa-user-tie me-1"></i> Supervisor Workload
                            </button>
                        </li>
                    </ul>
                </div>
                
                <div class="card-body">
                    <div class="tab-content" id="assignmentsTabContent">
                        <!-- Unassigned Students Tab -->
                        <div class="tab-pane fade show active" id="unassigned" role="tabpanel">
                            <?php if (empty($unassignedStudents)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <h4>No Unassigned Students</h4>
                                    <p class="text-muted">All students have been assigned supervisors.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Student Details</th>
                                                <th>Course/Program</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($unassignedStudents as $student): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar-circle bg-primary text-white me-3">
                                                                <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                                                            </div>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                                                <div class="text-muted small">
                                                                    <i class="fas fa-id-card me-1"></i> <?php echo $student['student_number']; ?>
                                                                    <span class="mx-2">|</span>
                                                                    <i class="fas fa-envelope me-1"></i> <?php echo $student['email']; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($student['course'] ?? 'Not specified'); ?>
                                                        <?php if (!empty($student['year_of_study'])): ?>
                                                            <br><small class="text-muted">Year <?php echo $student['year_of_study']; ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            switch($student['attachment_status']) {
                                                                case 'approved': echo 'success'; break;
                                                                case 'pending': echo 'warning'; break;
                                                                default: echo 'secondary';
                                                            }
                                                        ?>">
                                                            <?php echo ucfirst(str_replace('_', ' ', $student['attachment_status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-primary" 
                                                                onclick="assignStudent(<?php echo $student['student_id']; ?>, '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')">
                                                            <i class="fas fa-user-plus me-1"></i> Assign
                                                        </button>
                                                        <a href="students.php?action=view&id=<?php echo $student['student_id']; ?>" 
                                                           class="btn btn-sm btn-outline-secondary">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Current Assignments Tab -->
                        <div class="tab-pane fade" id="assignments" role="tabpanel">
                            <?php if (empty($currentAssignments)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-user-check fa-3x text-info mb-3"></i>
                                    <h4>No Active Assignments</h4>
                                    <p class="text-muted">Assign supervisors to students to get started.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Supervisor</th>
                                                <th>Assigned On</th>
                                                <th>Assigned By</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($currentAssignments as $assignment): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar-circle bg-primary text-white me-2">
                                                                <?php echo strtoupper(substr($assignment['student_first'], 0, 1) . substr($assignment['student_last'], 0, 1)); ?>
                                                            </div>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($assignment['student_first'] . ' ' . $assignment['student_last']); ?></strong>
                                                                <div class="text-muted small"><?php echo $assignment['student_number']; ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar-circle bg-warning text-white me-2">
                                                                <?php echo strtoupper(substr($assignment['supervisor_first'], 0, 1) . substr($assignment['supervisor_last'], 0, 1)); ?>
                                                            </div>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($assignment['supervisor_first'] . ' ' . $assignment['supervisor_last']); ?></strong>
                                                                <div class="text-muted small"><?php echo $assignment['staff_id']; ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php echo date('M d, Y', strtotime($assignment['assignment_date'])); ?>
                                                        <div class="text-muted small">
                                                            <?php echo time_ago($assignment['created_at']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($assignment['assigned_by_first'] . ' ' . $assignment['assigned_by_last']); ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success">Active</span>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-warning" 
                                                                onclick="reassignSupervisor(<?php echo $assignment['assignment_id']; ?>, '<?php echo htmlspecialchars($assignment['student_first'] . ' ' . $assignment['student_last']); ?>')">
                                                            <i class="fas fa-exchange-alt"></i> Reassign
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" 
                                                                onclick="terminateAssignment(<?php echo $assignment['assignment_id']; ?>, '<?php echo htmlspecialchars($assignment['student_first'] . ' ' . $assignment['student_last']); ?>')">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Supervisor Workload Tab -->
                        <div class="tab-pane fade" id="supervisors" role="tabpanel">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">Workload Distribution</h6>
                                            <canvas id="workloadChart" height="200"></canvas>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">Capacity Overview</h6>
                                            <div class="capacity-stats">
                                                <div class="d-flex justify-content-between mb-2">
                                                    <small>Used: <?php echo $usedSlots; ?> slots (<?php echo $utilization; ?>%)</small>
                                                    <small>Available: <?php echo $totalSlots - $usedSlots; ?> slots</small>
                                                </div>
                                                <div class="capacity-bar">
                                                    <div class="capacity-fill" style="width: <?php echo $utilization; ?>%"></div>
                                                </div>
                                                <div class="mt-3 text-center">
                                                    <h3><?php echo $totalSlots; ?> Total Capacity</h3>
                                                    <small class="text-muted">Across all supervisors</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Supervisor</th>
                                            <th>Department</th>
                                            <th>Current Students</th>
                                            <th>Max Capacity</th>
                                            <th>Available Slots</th>
                                            <th>Workload</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($supervisorWorkload as $supervisor): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-circle bg-warning text-white me-2">
                                                            <?php echo strtoupper(substr($supervisor['first_name'], 0, 1) . substr($supervisor['last_name'], 0, 1)); ?>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($supervisor['first_name'] . ' ' . $supervisor['last_name']); ?></strong>
                                                            <div class="text-muted small"><?php echo $supervisor['staff_id']; ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($supervisor['department']); ?></td>
                                                <td>
                                                    <strong class="text-primary"><?php echo $supervisor['current_students']; ?></strong>
                                                </td>
                                                <td><?php echo $supervisor['max_students']; ?></td>
                                                <td>
                                                    <?php if ($supervisor['available_slots'] > 0): ?>
                                                        <span class="badge bg-success"><?php echo $supervisor['available_slots']; ?> available</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Full</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $workloadColor = 'success';
                                                    switch($supervisor['workload']) {
                                                        case 'Heavy': $workloadColor = 'danger'; break;
                                                        case 'Moderate': $workloadColor = 'warning'; break;
                                                        case 'Light': $workloadColor = 'info'; break;
                                                        default: $workloadColor = 'secondary';
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?php echo $workloadColor; ?>">
                                                        <?php echo $supervisor['workload']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($supervisor['current_students'] < $supervisor['max_students']): ?>
                                                        <span class="badge bg-success">Available</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">At Capacity</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Supervisor Modal -->
    <div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="" id="assignForm">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-user-plus me-2"></i>Assign Supervisor
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Select Student</label>
                                    <select class="form-select" id="studentSelect" name="student_id" required>
                                        <option value="">-- Choose Student --</option>
                                        <?php foreach ($unassignedStudents as $student): ?>
                                            <option value="<?php echo $student['student_id']; ?>">
                                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> 
                                                (<?php echo $student['student_number']; ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Student Information</label>
                                    <div id="studentInfo" class="card bg-light p-3" style="display: none;">
                                        <div class="row">
                                            <div class="col-6">
                                                <small class="text-muted">Course:</small>
                                                <div id="studentCourse" class="fw-bold"></div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Year:</small>
                                                <div id="studentYear" class="fw-bold"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Select Supervisor</label>
                                    <select class="form-select" id="supervisorSelect" name="supervisor_id" required>
                                        <option value="">-- Choose Supervisor --</option>
                                        <?php foreach ($availableSupervisors as $supervisor): ?>
                                            <option value="<?php echo $supervisor['supervisor_id']; ?>" 
                                                    data-slots="<?php echo $supervisor['available_slots']; ?>"
                                                    data-department="<?php echo htmlspecialchars($supervisor['department']); ?>">
                                                <?php echo htmlspecialchars($supervisor['first_name'] . ' ' . $supervisor['last_name']); ?> 
                                                (<?php echo $supervisor['available_slots']; ?> slots available)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Supervisor Information</label>
                                    <div id="supervisorInfo" class="card bg-light p-3" style="display: none;">
                                        <div class="row">
                                            <div class="col-6">
                                                <small class="text-muted">Department:</small>
                                                <div id="supervisorDept" class="fw-bold"></div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Available Slots:</small>
                                                <div id="supervisorSlots"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Assignment Notes (Optional)</label>
                            <textarea class="form-control" name="assignment_notes" rows="3" 
                                      placeholder="Add any special instructions or notes about this assignment..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="assign_supervisor" class="btn btn-primary">
                            <i class="fas fa-check me-1"></i> Assign Supervisor
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reassign Modal -->
    <div class="modal fade" id="reassignModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="" id="reassignForm">
                    <input type="hidden" name="assignment_id" id="reassignAssignmentId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-exchange-alt me-2"></i>Reassign Supervisor
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <span id="reassignStudentName"></span> will be reassigned to a new supervisor.
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Select New Supervisor</label>
                            <select class="form-select" name="new_supervisor_id" required>
                                <option value="">-- Choose Supervisor --</option>
                                <?php foreach ($availableSupervisors as $supervisor): ?>
                                    <option value="<?php echo $supervisor['supervisor_id']; ?>">
                                        <?php echo htmlspecialchars($supervisor['first_name'] . ' ' . $supervisor['last_name']); ?> 
                                        (<?php echo $supervisor['available_slots']; ?> slots available)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Reason for Reassignment</label>
                            <textarea class="form-control" name="reason" rows="3" 
                                      placeholder="Explain why this reassignment is necessary..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="reassign_supervisor" class="btn btn-warning">
                            <i class="fas fa-exchange-alt me-1"></i> Reassign
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Terminate Modal -->
    <div class="modal fade" id="terminateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="" id="terminateForm">
                    <input type="hidden" name="assignment_id" id="terminateAssignmentId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-times-circle me-2"></i>Terminate Assignment
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <span id="terminateStudentName"></span> will be unassigned from their supervisor.
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Reason for Termination</label>
                            <textarea class="form-control" name="reason" rows="3" 
                                      placeholder="Explain why this assignment is being terminated..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="terminate_assignment" class="btn btn-danger">
                            <i class="fas fa-times me-1"></i> Terminate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Initialize when document is ready
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize workload chart
            initWorkloadChart();
            
            // Student select change event
            document.getElementById('studentSelect')?.addEventListener('change', function() {
                const studentId = this.value;
                if (studentId) {
                    fetchStudentInfo(studentId);
                } else {
                    document.getElementById('studentInfo').style.display = 'none';
                }
            });
            
            // Supervisor select change event
            document.getElementById('supervisorSelect')?.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption.value) {
                    document.getElementById('supervisorInfo').style.display = 'block';
                    document.getElementById('supervisorDept').textContent = selectedOption.dataset.department;
                    document.getElementById('supervisorSlots').innerHTML = `
                        <span class="badge bg-success">${selectedOption.dataset.slots} slots available</span>
                    `;
                } else {
                    document.getElementById('supervisorInfo').style.display = 'none';
                }
            });
            
            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        function initWorkloadChart() {
            const ctx = document.getElementById('workloadChart')?.getContext('2d');
            if (!ctx) return;
            
            // Calculate workload distribution
            const workloads = <?php 
                $heavy = count(array_filter($supervisorWorkload, fn($s) => $s['workload'] === 'Heavy'));
                $moderate = count(array_filter($supervisorWorkload, fn($s) => $s['workload'] === 'Moderate'));
                $light = count(array_filter($supervisorWorkload, fn($s) => $s['workload'] === 'Light'));
                $none = count(array_filter($supervisorWorkload, fn($s) => $s['workload'] === 'No Students'));
                echo json_encode([$heavy, $moderate, $light, $none]);
            ?>;
            
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Heavy Workload', 'Moderate Workload', 'Light Workload', 'No Students'],
                    datasets: [{
                        data: workloads,
                        backgroundColor: [
                            'rgba(220, 53, 69, 0.8)',
                            'rgba(255, 193, 7, 0.8)',
                            'rgba(40, 167, 69, 0.8)',
                            'rgba(108, 117, 125, 0.8)'
                        ],
                        borderWidth: 2,
                        borderColor: 'white'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    },
                    cutout: '60%'
                }
            });
        }

        function fetchStudentInfo(studentId) {
            fetch(`../api/admin.php?action=get_student_info&id=${studentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('studentInfo').style.display = 'block';
                        document.getElementById('studentCourse').textContent = data.student.course || 'Not specified';
                        document.getElementById('studentYear').textContent = data.student.year_of_study ? 
                            `Year ${data.student.year_of_study}` : 'Not specified';
                    }
                })
                .catch(error => {
                    console.error('Error fetching student info:', error);
                });
        }

        function assignStudent(studentId, studentName) {
            const select = document.getElementById('studentSelect');
            if (select) {
                select.value = studentId;
                // Trigger change event
                const event = new Event('change', { bubbles: true });
                select.dispatchEvent(event);
            }
            
            const modal = new bootstrap.Modal(document.getElementById('assignModal'));
            modal.show();
            
            // Update modal title
            document.querySelector('#assignModal .modal-title').innerHTML = 
                `<i class="fas fa-user-plus me-2"></i>Assign Supervisor to ${studentName}`;
        }

        function reassignSupervisor(assignmentId, studentName) {
            document.getElementById('reassignAssignmentId').value = assignmentId;
            document.getElementById('reassignStudentName').textContent = `Reassigning ${studentName}`;
            
            const modal = new bootstrap.Modal(document.getElementById('reassignModal'));
            modal.show();
        }

        function terminateAssignment(assignmentId, studentName) {
            Swal.fire({
                title: 'Terminate Assignment?',
                html: `Are you sure you want to terminate the assignment for <strong>${studentName}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, terminate it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show prompt for reason
                    Swal.fire({
                        title: 'Reason for Termination',
                        input: 'textarea',
                        inputLabel: 'Please provide a reason',
                        inputPlaceholder: 'Enter the reason for terminating this assignment...',
                        inputAttributes: {
                            'aria-label': 'Enter reason'
                        },
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Terminate',
                        cancelButtonText: 'Cancel'
                    }).then((reasonResult) => {
                        if (reasonResult.isConfirmed && reasonResult.value) {
                            // Submit termination
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.innerHTML = `
                                <input type="hidden" name="assignment_id" value="${assignmentId}">
                                <input type="hidden" name="reason" value="${reasonResult.value}">
                                <input type="hidden" name="terminate_assignment" value="1">
                            `;
                            document.body.appendChild(form);
                            form.submit();
                        }
                    });
                }
            });
        }

        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-times-circle' : 'fa-info-circle'} me-2"></i>
                    <span>${message}</span>
                </div>
                <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => toast.remove(), 300);
                }
            }, 5000);
        }

        function time_ago(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diff = now - date;
            
            const minute = 60 * 1000;
            const hour = minute * 60;
            const day = hour * 24;
            const week = day * 7;
            
            if (diff < minute) {
                return 'Just now';
            } else if (diff < hour) {
                const minutes = Math.floor(diff / minute);
                return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
            } else if (diff < day) {
                const hours = Math.floor(diff / hour);
                return `${hours} hour${hours > 1 ? 's' : ''} ago`;
            } else if (diff < week) {
                const days = Math.floor(diff / day);
                return `${days} day${days > 1 ? 's' : ''} ago`;
            } else {
                return date.toLocaleDateString();
            }
        }
    </script>
</body>
</html>

<?php
// Include footer
include '../includes/footer.php';
?>