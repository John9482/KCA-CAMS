<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is logged in and is a student
requirePermission('student', '../login.php');

$currentUser = getCurrentUser($pdo);
$studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);

// Check if student can log attendance (must have ongoing attachment)
if ($studentInfo['attachment_status'] != 'ongoing') {
    if ($studentInfo['attachment_status'] == 'approved') {
        $_SESSION['error'] = "Your application is approved but you need a supervisor assigned before you can log attendance.";
    } elseif ($studentInfo['attachment_status'] == 'pending') {
        $_SESSION['error'] = "Your application is still pending approval. You cannot log attendance yet.";
    } elseif ($studentInfo['attachment_status'] == 'not_applied') {
        $_SESSION['error'] = "You need to apply for attachment first.";
    } else {
        $_SESSION['error'] = "You cannot log attendance at this time.";
    }
    header('Location: index.php');
    exit();
}

$pageTitle = "My Attendance";
$breadcrumb = ['Attendance Management'];

// Handle check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_in'])) {
    try {
        // Check if already checked in today
        $stmt = $pdo->prepare("
            SELECT attendance_id FROM attendance 
            WHERE student_id = ? AND date = CURDATE() AND check_out IS NULL
        ");
        $stmt->execute([$studentInfo['student_id']]);
        
        if ($stmt->fetch()) {
            $_SESSION['error'] = "You have already checked in today. Please check out first.";
        } else {
            // Insert check-in record
            $stmt = $pdo->prepare("
                INSERT INTO attendance (student_id, date, check_in, task_description, created_at) 
                VALUES (?, CURDATE(), NOW(), ?, NOW())
            ");
            
            $stmt->execute([
                $studentInfo['student_id'],
                sanitize($_POST['task_description'])
            ]);
            
            $attendanceId = $pdo->lastInsertId();
            
            // Send notification to supervisor
            if ($studentInfo['supervisor_id']) {
                $supervisorStmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
                $supervisorStmt->execute([$studentInfo['supervisor_id']]);
                $supervisor = $supervisorStmt->fetch();
                
                if ($supervisor) {
                    sendNotification(
                        $pdo,
                        $supervisor['user_id'],
                        'Student Checked In',
                        $currentUser['first_name'] . ' ' . $currentUser['last_name'] . ' has checked in.',
                        'info',
                        $attendanceId,
                        'attendance'
                    );
                }
            }
            
            $_SESSION['success'] = "✓ Check-in recorded successfully! Don't forget to check out at the end of the day.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error recording check-in: " . $e->getMessage();
    }
    
    header('Location: attendance.php');
    exit();
}

// Handle check-out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_out'])) {
    try {
        $attendanceId = (int)$_POST['attendance_id'];
        
        // Get check-in time
        $stmt = $pdo->prepare("
            SELECT check_in, date FROM attendance 
            WHERE attendance_id = ? AND student_id = ? AND check_out IS NULL
        ");
        $stmt->execute([$attendanceId, $studentInfo['student_id']]);
        $attendance = $stmt->fetch();
        
        if (!$attendance) {
            $_SESSION['error'] = "No active check-in found.";
        } else {
            // Calculate hours worked
            $checkIn = new DateTime($attendance['check_in']);
            $checkOut = new DateTime();
            $interval = $checkIn->diff($checkOut);
            $hoursWorked = round($interval->h + ($interval->i / 60), 2);
            
            // Update attendance record
            $stmt = $pdo->prepare("
                UPDATE attendance 
                SET check_out = NOW(), 
                    hours_worked = ?,
                    skills_learned = ?,
                    supervisor_verification = 'pending'
                WHERE attendance_id = ?
            ");
            
            $stmt->execute([
                $hoursWorked,
                sanitize($_POST['skills_learned']),
                $attendanceId
            ]);
            
            // Send notification to supervisor
            if ($studentInfo['supervisor_id']) {
                $supervisorStmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
                $supervisorStmt->execute([$studentInfo['supervisor_id']]);
                $supervisor = $supervisorStmt->fetch();
                
                if ($supervisor) {
                    sendNotification(
                        $pdo,
                        $supervisor['user_id'],
                        'Attendance Pending Verification',
                        $currentUser['first_name'] . ' ' . $currentUser['last_name'] . ' has checked out. Hours worked: ' . $hoursWorked,
                        'warning',
                        $attendanceId,
                        'attendance'
                    );
                }
            }
            
            $_SESSION['success'] = "✓ Check-out recorded successfully! Hours worked: $hoursWorked. Waiting for supervisor verification.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error recording check-out: " . $e->getMessage();
    }
    
    header('Location: attendance.php');
    exit();
}

// Handle delete (only pending records from today)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $attendanceId = (int)$_GET['id'];
    
    try {
        // Check if attendance can be deleted (only pending and today's date)
        $stmt = $pdo->prepare("
            DELETE FROM attendance 
            WHERE attendance_id = ? 
            AND student_id = ? 
            AND supervisor_verification = 'pending'
            AND DATE(date) = CURDATE()
        ");
        $stmt->execute([$attendanceId, $studentInfo['student_id']]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Attendance record deleted successfully.";
        } else {
            $_SESSION['error'] = "Cannot delete this attendance record. Only pending records from today can be deleted.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error deleting record: " . $e->getMessage();
    }
    
    header('Location: attendance.php');
    exit();
}

// Get current date filter
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Check if currently checked in
$stmt = $pdo->prepare("
    SELECT attendance_id, check_in 
    FROM attendance 
    WHERE student_id = ? AND date = CURDATE() AND check_out IS NULL
");
$stmt->execute([$studentInfo['student_id']]);
$activeSession = $stmt->fetch();

// Get today's attendance
$stmt = $pdo->prepare("
    SELECT * FROM attendance 
    WHERE student_id = ? AND date = CURDATE()
");
$stmt->execute([$studentInfo['student_id']]);
$todayAttendance = $stmt->fetch();

// Get attendance records for selected month
$stmt = $pdo->prepare("
    SELECT a.*, 
           DATEDIFF(NOW(), a.created_at) as days_ago,
           u.first_name as supervisor_first,
           u.last_name as supervisor_last
    FROM attendance a
    LEFT JOIN supervisors s ON a.supervisor_id = s.supervisor_id
    LEFT JOIN users u ON s.user_id = u.user_id
    WHERE a.student_id = ? 
    AND MONTH(a.date) = ? 
    AND YEAR(a.date) = ?
    ORDER BY a.date DESC, a.created_at DESC
");
$stmt->execute([$studentInfo['student_id'], $month, $year]);
$attendanceRecords = $stmt->fetchAll();

// Get attendance summary
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN supervisor_verification = 'verified' THEN 1 ELSE 0 END) as verified_days,
        SUM(CASE WHEN supervisor_verification = 'pending' THEN 1 ELSE 0 END) as pending_days,
        SUM(CASE WHEN supervisor_verification = 'disputed' THEN 1 ELSE 0 END) as disputed_days,
        SUM(hours_worked) as total_hours,
        AVG(hours_worked) as avg_hours,
        MAX(hours_worked) as max_hours,
        MIN(hours_worked) as min_hours
    FROM attendance 
    WHERE student_id = ?
");
$stmt->execute([$studentInfo['student_id']]);
$summary = $stmt->fetch();

// Get monthly statistics for chart
$stmt = $pdo->prepare("
    SELECT 
        MONTH(date) as month,
        YEAR(date) as year,
        COUNT(*) as days,
        SUM(hours_worked) as total_hours,
        AVG(hours_worked) as avg_hours
    FROM attendance 
    WHERE student_id = ?
    GROUP BY YEAR(date), MONTH(date)
    ORDER BY year DESC, month DESC
    LIMIT 6
");
$stmt->execute([$studentInfo['student_id']]);
$monthlyStats = $stmt->fetchAll();

// Include header
include '../includes/header.php';
?>

<!-- Custom CSS for Attendance Page -->
<style>
    :root {
        --primary-color: #3498db;
        --success-color: #2ecc71;
        --warning-color: #f39c12;
        --danger-color: #e74c3c;
        --info-color: #3498db;
        --dark-color: #2c3e50;
    }

    .attendance-container {
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Header Styles */
    .page-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 15px;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        position: relative;
        overflow: hidden;
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: rotate 20s linear infinite;
    }

    @keyframes rotate {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .page-header h1 {
        color: white;
        margin: 0;
        font-size: 2.2rem;
        font-weight: 600;
        position: relative;
        z-index: 1;
    }

    .page-header p {
        color: rgba(255,255,255,0.9);
        margin: 5px 0 0;
        font-size: 1.1rem;
        position: relative;
        z-index: 1;
    }

    /* Active Session Alert */
    .active-session-alert {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        color: #155724;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 25px;
        box-shadow: 0 5px 20px rgba(67, 233, 123, 0.3);
        border: none;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% { box-shadow: 0 5px 20px rgba(67, 233, 123, 0.3); }
        50% { box-shadow: 0 10px 30px rgba(67, 233, 123, 0.5); }
        100% { box-shadow: 0 5px 20px rgba(67, 233, 123, 0.3); }
    }

    /* Statistics Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
        border: 1px solid rgba(0,0,0,0.05);
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-color), var(--success-color));
        opacity: 0;
        transition: opacity 0.3s;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.15);
    }

    .stat-card:hover::before {
        opacity: 1;
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        color: white;
        margin-bottom: 15px;
    }

    .stat-icon.primary { background: linear-gradient(135deg, #667eea, #764ba2); }
    .stat-icon.success { background: linear-gradient(135deg, #43e97b, #38f9d7); color: #155724; }
    .stat-icon.warning { background: linear-gradient(135deg, #fa709a, #fee140); color: #856404; }
    .stat-icon.info { background: linear-gradient(135deg, #3b41c5, #a981bb); color: white; }

    .stat-number {
        font-size: 2.2rem;
        font-weight: 700;
        margin: 0 0 5px;
        color: #2d3748;
    }

    .stat-label {
        color: #718096;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin: 0;
    }

    /* Progress Bars */
    .progress {
        height: 8px;
        border-radius: 4px;
        background: #edf2f7;
        overflow: hidden;
    }

    .progress-bar {
        border-radius: 4px;
        transition: width 0.6s ease;
    }

    .progress-bar-striped {
        background-image: linear-gradient(45deg, rgba(255,255,255,0.15) 25%, transparent 25%, transparent 50%, rgba(255,255,255,0.15) 50%, rgba(255,255,255,0.15) 75%, transparent 75%, transparent);
        background-size: 1rem 1rem;
    }

    /* Table Styles */
    .table-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        border: 1px solid rgba(0,0,0,0.05);
        overflow: hidden;
        margin-top: 25px;
    }

    .table-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 20px 25px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .table-header h5 {
        margin: 0;
        font-size: 1.2rem;
        font-weight: 600;
        color: #2d3748;
    }

    .table-responsive {
        padding: 0;
    }

    .table {
        margin: 0;
        width: 100%;
    }

    .table thead th {
        background: #f8fafc;
        color: #4a5568;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 15px 20px;
        border-bottom: 2px solid #e2e8f0;
    }

    .table tbody td {
        padding: 20px;
        vertical-align: middle;
        border-bottom: 1px solid #edf2f7;
        color: #4a5568;
    }

    .table tbody tr {
        transition: all 0.3s;
    }

    .table tbody tr:hover {
        background-color: #f8fafc;
    }

    .table tbody tr.verified-row {
        background-color: #f0fff4;
    }

    .table tbody tr.pending-row {
        background-color: #fffaf0;
    }

    .table tbody tr.disputed-row {
        background-color: #fff5f5;
    }

    /* Status Badges */
    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-block;
        text-align: center;
        min-width: 80px;
    }

    .status-verified {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .status-pending {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeeba;
    }

    .status-disputed {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    /* Action Buttons */
    .btn-group {
        display: flex;
        gap: 5px;
    }

    .btn-action {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 0.9rem;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
    }

    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }

    .btn-view { background: #667eea; }
    .btn-delete { background: #e74c3c; }

    /* Modal Styles */
    .modal-content {
        border: none;
        border-radius: 20px;
        overflow: hidden;
    }

    .modal-header {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 20px 25px;
        border: none;
    }

    .modal-header h5 {
        color: white;
        margin: 0;
        font-size: 1.3rem;
    }

    .modal-header .btn-close {
        background: rgba(255,255,255,0.2);
        opacity: 1;
    }

    .modal-body {
        padding: 25px;
    }

    .modal-footer {
        padding: 20px 25px;
        border-top: 1px solid #e2e8f0;
    }

    .form-control, .form-select {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 15px;
        font-size: 0.95rem;
        transition: all 0.3s;
    }

    .form-control:focus, .form-select:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        outline: none;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-state i {
        font-size: 4rem;
        color: #cbd5e0;
        margin-bottom: 20px;
    }

    .empty-state h4 {
        color: #4a5568;
        margin-bottom: 10px;
    }

    .empty-state p {
        color: #718096;
        margin-bottom: 20px;
    }

    .empty-state .btn {
        background: linear-gradient(135deg, #667eea, #764ba2);
        border: none;
        color: white;
        padding: 12px 30px;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .empty-state .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .page-header {
            padding: 20px;
        }
        
        .page-header h1 {
            font-size: 1.8rem;
        }
        
        .table-header {
            flex-direction: column;
            gap: 15px;
        }
    }
</style>

<div class="attendance-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="fas fa-calendar-check me-3"></i>My Attendance</h1>
                <p>Track your daily attendance and view verification status</p>
            </div>
            <div class="d-none d-md-block">
                <i class="fas fa-clock fa-3x" style="opacity: 0.3;"></i>
            </div>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Active Session Alert -->
    <?php if ($activeSession): ?>
        <div class="active-session-alert">
            <div class="d-flex align-items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-play-circle fa-3x me-3"></i>
                </div>
                <div class="flex-grow-1">
                    <h4 class="mb-1">You are currently checked in! ⏰</h4>
                    <p class="mb-0">
                        <strong>Check-in time:</strong> <?php echo date('g:i A', strtotime($activeSession['check_in'])); ?> • 
                        <strong>Session ID:</strong> #<?php echo $activeSession['attendance_id']; ?>
                    </p>
                </div>
                <button class="btn btn-danger btn-lg ms-3" data-bs-toggle="modal" data-bs-target="#checkOutModal">
                    <i class="fas fa-sign-out-alt me-2"></i>Check Out
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Quick Action Cards -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body text-center p-4">
                    <?php if (!$activeSession && !$todayAttendance): ?>
                        <i class="fas fa-sign-in-alt fa-4x text-success mb-3"></i>
                        <h4>Ready to start your day?</h4>
                        <p class="text-muted mb-4">Check in to begin tracking your attendance for today</p>
                        <button class="btn btn-success btn-lg px-5" data-bs-toggle="modal" data-bs-target="#checkInModal">
                            <i class="fas fa-sign-in-alt me-2"></i>Check In Now
                        </button>
                    <?php elseif ($activeSession): ?>
                        <i class="fas fa-hourglass-half fa-4x text-warning mb-3"></i>
                        <h4>Session in Progress</h4>
                        <p class="text-muted mb-2">You checked in at <?php echo date('g:i A', strtotime($activeSession['check_in'])); ?></p>
                        <p class="text-muted mb-4">Don't forget to check out at the end of the day</p>
                        <button class="btn btn-warning btn-lg px-5" data-bs-toggle="modal" data-bs-target="#checkOutModal">
                            <i class="fas fa-sign-out-alt me-2"></i>Check Out
                        </button>
                    <?php else: ?>
                        <i class="fas fa-check-circle fa-4x text-info mb-3"></i>
                        <h4>Today's Attendance Logged</h4>
                        <p class="text-muted mb-2">You've already completed today's attendance</p>
                        <p class="text-muted mb-0">Check back tomorrow for a new session</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="card-title mb-3">Today's Summary</h5>
                    <?php if ($todayAttendance): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Check In:</span>
                                <strong><?php echo date('g:i A', strtotime($todayAttendance['check_in'])); ?></strong>
                            </div>
                            <?php if ($todayAttendance['check_out']): ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Check Out:</span>
                                    <strong><?php echo date('g:i A', strtotime($todayAttendance['check_out'])); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Hours Worked:</span>
                                    <strong class="text-success"><?php echo $todayAttendance['hours_worked']; ?> hrs</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Status:</span>
                                    <?php
                                    $statusClass = [
                                        'verified' => 'success',
                                        'pending' => 'warning',
                                        'disputed' => 'danger'
                                    ][$todayAttendance['supervisor_verification']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass; ?> p-2">
                                        <?php echo ucfirst($todayAttendance['supervisor_verification']); ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning mt-3">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    You haven't checked out yet. Please check out at the end of the day.
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-day fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-0">No attendance logged for today</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon primary">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h3 class="stat-number"><?php echo $summary['total_days'] ?? 0; ?></h3>
            <p class="stat-label">Total Days</p>
            <div class="mt-3">
                <small class="text-muted">Lifetime attendance</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3 class="stat-number"><?php echo $summary['verified_days'] ?? 0; ?></h3>
            <p class="stat-label">Verified Days</p>
            <div class="mt-3">
                <div class="progress">
                    <?php $verifiedPercent = $summary['total_days'] ? ($summary['verified_days'] / $summary['total_days'] * 100) : 0; ?>
                    <div class="progress-bar bg-success" style="width: <?php echo $verifiedPercent; ?>%"></div>
                </div>
                <small class="text-muted"><?php echo round($verifiedPercent); ?>% verified</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-clock"></i>
            </div>
            <h3 class="stat-number"><?php echo $summary['pending_days'] ?? 0; ?></h3>
            <p class="stat-label">Pending Verification</p>
            <div class="mt-3">
                <div class="progress">
                    <?php $pendingPercent = $summary['total_days'] ? ($summary['pending_days'] / $summary['total_days'] * 100) : 0; ?>
                    <div class="progress-bar bg-warning" style="width: <?php echo $pendingPercent; ?>%"></div>
                </div>
                <small class="text-muted">Awaiting supervisor review</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon info">
                <i class="fas fa-chart-line"></i>
            </div>
            <h3 class="stat-number"><?php echo number_format($summary['total_hours'] ?? 0, 1); ?></h3>
            <p class="stat-label">Total Hours</p>
            <div class="mt-3">
                <?php
                $targetHours = 160; // 8 hours * 20 days
                $progressPercent = min(($summary['total_hours'] / $targetHours) * 100, 100);
                ?>
                <div class="progress">
                    <div class="progress-bar bg-info progress-bar-striped" style="width: <?php echo $progressPercent; ?>%"></div>
                </div>
                <small class="text-muted"><?php echo round($progressPercent); ?>% of target (160 hrs)</small>
            </div>
        </div>
    </div>

    <!-- Attendance Records -->
    <div class="table-card">
        <div class="table-header">
            <h5><i class="fas fa-history me-2"></i>Attendance History</h5>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm" style="width: auto;" onchange="changeMonth(this)">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo $month == $i ? 'selected' : ''; ?>>
                            <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <select class="form-select form-select-sm" style="width: auto;" onchange="changeYear(this)">
                    <?php for ($i = date('Y'); $i >= 2024; $i--): ?>
                        <option value="<?php echo $i; ?>" <?php echo $year == $i ? 'selected' : ''; ?>>
                            <?php echo $i; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="card-body p-0">
            <?php if (empty($attendanceRecords)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h4>No Attendance Records Found</h4>
                    <p>No records found for <?php echo date('F Y', mktime(0, 0, 0, $month, 1, $year)); ?></p>
                    <?php if ($month == date('m') && $year == date('Y')): ?>
                        <button class="btn" data-bs-toggle="modal" data-bs-target="#checkInModal">
                            <i class="fas fa-sign-in-alt me-2"></i>Check In Now
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Hours</th>
                                <th>Task</th>
                                <th>Skills</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendanceRecords as $record): 
                                $rowClass = $record['supervisor_verification'] . '-row';
                            ?>
                                <tr class="<?php echo $rowClass; ?>">
                                    <td>
                                        <strong><?php echo date('M d, Y', strtotime($record['date'])); ?></strong>
                                        <?php if ($record['date'] == date('Y-m-d')): ?>
                                            <span class="badge bg-primary ms-1">Today</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <i class="fas fa-sign-in-alt text-success me-1"></i>
                                        <?php echo $record['check_in'] ? date('g:i A', strtotime($record['check_in'])) : '-'; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['check_out']): ?>
                                            <i class="fas fa-sign-out-alt text-danger me-1"></i>
                                            <?php echo date('g:i A', strtotime($record['check_out'])); ?>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $record['hours_worked'] >= 8 ? 'success' : 
                                                ($record['hours_worked'] >= 6 ? 'warning' : 'danger'); 
                                        ?> p-2">
                                            <?php echo number_format($record['hours_worked'], 1); ?> hrs
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($record['task_description']): ?>
                                            <button class="btn btn-sm btn-outline-info" 
                                                    onclick="viewTask('<?php echo addslashes($record['task_description']); ?>')">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['skills_learned']): ?>
                                            <button class="btn btn-sm btn-outline-success" 
                                                    onclick="viewSkills('<?php echo addslashes($record['skills_learned']); ?>')">
                                                <i class="fas fa-graduation-cap"></i> View
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = [
                                            'verified' => 'success',
                                            'pending' => 'warning',
                                            'disputed' => 'danger'
                                        ][$record['supervisor_verification']] ?? 'secondary';
                                        ?>
                                        <span class="status-badge status-<?php echo $record['supervisor_verification']; ?>">
                                            <i class="fas fa-<?php 
                                                echo $record['supervisor_verification'] == 'verified' ? 'check-circle' : 
                                                    ($record['supervisor_verification'] == 'pending' ? 'clock' : 'exclamation-circle'); 
                                            ?> me-1"></i>
                                            <?php echo ucfirst($record['supervisor_verification']); ?>
                                        </span>
                                        <?php if ($record['supervisor_verification'] == 'disputed' && $record['supervisor_first']): ?>
                                            <br>
                                            <small class="text-muted">by <?php echo $record['supervisor_first']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn-action btn-view" 
                                                    onclick="viewAttendanceDetails(<?php echo htmlspecialchars(json_encode($record)); ?>)"
                                                    title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($record['supervisor_verification'] == 'pending' && $record['date'] == date('Y-m-d')): ?>
                                                <a href="?action=delete&id=<?php echo $record['attendance_id']; ?>" 
                                                   class="btn-action btn-delete" 
                                                   onclick="return confirmDelete()"
                                                   title="Delete Record">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Check In Modal -->
<div class="modal fade" id="checkInModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-sign-in-alt me-2"></i>Check In
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" onsubmit="return validateCheckIn()">
                <div class="modal-body">
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        Check-in time will be recorded as: <strong><?php echo date('g:i A'); ?></strong>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">What will you be working on today?</label>
                        <textarea name="task_description" class="form-control" rows="4" 
                                  placeholder="Describe your planned tasks for today..." 
                                  required minlength="10"></textarea>
                        <small class="text-muted">Minimum 10 characters</small>
                        <div class="invalid-feedback">Please describe your tasks for today</div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Remember:</strong> You must check out at the end of the day to record your hours.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="check_in" class="btn btn-success">
                        <i class="fas fa-sign-in-alt me-2"></i>Check In Now
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Check Out Modal -->
<div class="modal fade" id="checkOutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-sign-out-alt me-2"></i>Check Out
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" onsubmit="return validateCheckOut()">
                <input type="hidden" name="attendance_id" value="<?php echo $activeSession['attendance_id'] ?? ''; ?>">
                
                <div class="modal-body">
                    <?php if ($activeSession): ?>
                        <div class="mb-4">
                            <label class="form-label">Check-in Time</label>
                            <div class="alert alert-info">
                                <i class="fas fa-clock me-2"></i>
                                <?php echo date('g:i A', strtotime($activeSession['check_in'])); ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">What skills did you learn today?</label>
                            <textarea name="skills_learned" class="form-control" rows="4" 
                                      placeholder="Describe the skills you acquired..." 
                                      required minlength="10"></textarea>
                            <small class="text-muted">Minimum 10 characters</small>
                            <div class="invalid-feedback">Please describe the skills you learned</div>
                        </div>
                        
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            Great job today! Your attendance will be sent to your supervisor for verification.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            No active session found. Please check in first.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="check_out" class="btn btn-warning">
                        <i class="fas fa-sign-out-alt me-2"></i>Check Out Now
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Task Modal -->
<div class="modal fade" id="taskModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-tasks me-2"></i>Task Description
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="taskDescription" class="lead"></p>
            </div>
        </div>
    </div>
</div>

<!-- View Skills Modal -->
<div class="modal fade" id="skillsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-graduation-cap me-2"></i>Skills Learned
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="skillsDescription" class="lead"></p>
            </div>
        </div>
    </div>
</div>

<!-- View Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-info-circle me-2"></i>Attendance Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <!-- Content loaded dynamically -->
            </div>
        </div>
    </div>
</div>

<script>
function validateCheckIn() {
    const task = document.querySelector('textarea[name="task_description"]');
    if (task.value.trim().length < 10) {
        task.classList.add('is-invalid');
        task.focus();
        return false;
    }
    return true;
}

function validateCheckOut() {
    const skills = document.querySelector('textarea[name="skills_learned"]');
    if (skills && skills.value.trim().length < 10) {
        skills.classList.add('is-invalid');
        skills.focus();
        return false;
    }
    return true;
}

function viewTask(task) {
    document.getElementById('taskDescription').textContent = task || 'No task description provided.';
    new bootstrap.Modal(document.getElementById('taskModal')).show();
}

function viewSkills(skills) {
    document.getElementById('skillsDescription').textContent = skills || 'No skills learned specified.';
    new bootstrap.Modal(document.getElementById('skillsModal')).show();
}

function viewAttendanceDetails(record) {
    const details = document.getElementById('detailsContent');
    
    const statusClass = record.supervisor_verification == 'verified' ? 'success' : 
                       (record.supervisor_verification == 'pending' ? 'warning' : 'danger');
    
    const statusIcon = record.supervisor_verification == 'verified' ? 'check-circle' : 
                      (record.supervisor_verification == 'pending' ? 'clock' : 'exclamation-circle');
    
    details.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">Basic Information</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Date:</strong> ${new Date(record.date).toLocaleDateString('en-US', { 
                            weekday: 'long', 
                            year: 'numeric', 
                            month: 'long', 
                            day: 'numeric' 
                        })}</p>
                        <p><strong>Check In:</strong> ${new Date('1970-01-01T' + record.check_in).toLocaleTimeString()}</p>
                        <p><strong>Check Out:</strong> ${record.check_out ? new Date('1970-01-01T' + record.check_out).toLocaleTimeString() : 'Not checked out'}</p>
                        <p><strong>Hours Worked:</strong> <span class="badge bg-info p-2">${record.hours_worked} hours</span></p>
                        <p><strong>Status:</strong> <span class="badge bg-${statusClass} p-2"><i class="fas fa-${statusIcon} me-1"></i>${record.supervisor_verification}</span></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">Task Description</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">${record.task_description || 'No description provided'}</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">Skills Learned</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">${record.skills_learned || 'Not specified'}</p>
                    </div>
                </div>
            </div>
        </div>
        ${record.supervisor_first ? `
            <div class="alert alert-info mt-3">
                <i class="fas fa-user-tie me-2"></i>
                <strong>Verified by:</strong> ${record.supervisor_first} ${record.supervisor_last}
                ${record.verified_at ? ` on ${new Date(record.verified_at).toLocaleString()}` : ''}
            </div>
        ` : ''}
    `;
    
    new bootstrap.Modal(document.getElementById('detailsModal')).show();
}

function changeMonth(select) {
    const month = select.value;
    const year = document.querySelector('select[onchange="changeYear(this)"]').value;
    window.location.href = `attendance.php?month=${month}&year=${year}`;
}

function changeYear(select) {
    const year = select.value;
    const month = document.querySelector('select[onchange="changeMonth(this)"]').value;
    window.location.href = `attendance.php?month=${month}&year=${year}`;
}

function confirmDelete() {
    return confirm('Are you sure you want to delete this attendance record? This action cannot be undone.');
}

// Auto-refresh page every minute to update session status
let refreshInterval = setInterval(function() {
    location.reload();
}, 60000);

// Clear interval when leaving page
window.addEventListener('beforeunload', function() {
    clearInterval(refreshInterval);
});
</script>

<?php include '../includes/footer.php'; ?>