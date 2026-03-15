<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is logged in and is a supervisor
if (!isLoggedIn() || $_SESSION['user_type'] != 'supervisor') {
    header('Location: ../login.php');
    exit();
}

$currentUser = getCurrentUser($pdo);
$supervisorInfo = getSupervisorByUserId($pdo, $currentUser['user_id']);

if (!$supervisorInfo) {
    $_SESSION['error'] = "Supervisor information not found.";
    header('Location: ../dashboard.php');
    exit();
}

$pageTitle = "Attendance Management";

// Handle attendance verification (POST submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_attendance'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header('Location: attendance.php');
        exit();
    }
    
    $attendanceId = (int)$_POST['attendance_id'];
    $status = sanitize($_POST['verification_status']);
    
    try {
        $pdo->beginTransaction();
        
        // Check if attendance belongs to supervisor's student
        $stmt = $pdo->prepare("
            SELECT a.*, s.user_id as student_user_id, u.first_name, u.last_name, u.email
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE a.attendance_id = ? AND s.supervisor_id = ?
        ");
        $stmt->execute([$attendanceId, $supervisorInfo['supervisor_id']]);
        $attendance = $stmt->fetch();
        
        if (!$attendance) {
            throw new Exception("Attendance record not found or not assigned to you");
        }
        
        // Update attendance record (without supervisor_notes)
        $updateStmt = $pdo->prepare("
            UPDATE attendance 
            SET supervisor_verification = ?, 
                supervisor_id = ?,
                verified_at = NOW()
            WHERE attendance_id = ?
        ");
        $updateStmt->execute([$status, $supervisorInfo['supervisor_id'], $attendanceId]);
        
        // Send notification to student
        $notificationTitle = $status == 'verified' ? 'Attendance Verified' : 'Attendance Disputed';
        $notificationMessage = $status == 'verified' 
            ? "Your attendance for " . date('M d, Y', strtotime($attendance['date'])) . " has been verified."
            : "Your attendance for " . date('M d, Y', strtotime($attendance['date'])) . " has been disputed.";
        
        sendNotification(
            $pdo,
            $attendance['student_user_id'],
            $notificationTitle,
            $notificationMessage,
            $status == 'verified' ? 'success' : 'warning',
            $attendanceId,
            'attendance'
        );
        
        // Log activity
        logActivity($pdo, 'attendance_verified', 
            "Attendance #$attendanceId marked as $status by supervisor", 
            $currentUser['user_id']
        );
        
        $pdo->commit();
        $_SESSION['success'] = "Attendance " . ($status == 'verified' ? 'verified' : 'disputed') . " successfully!";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header('Location: attendance.php');
    exit();
}

// Handle AJAX verification requests
if (isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    
    // Verify CSRF token for AJAX
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token']);
        exit();
    }
    
    $action = $_POST['ajax_action'];
    
    if ($action == 'verify_single') {
        $attendanceId = (int)$_POST['attendance_id'];
        $status = $_POST['status'];
        
        try {
            $pdo->beginTransaction();
            
            // Check if attendance belongs to supervisor's student
            $stmt = $pdo->prepare("
                SELECT a.*, s.user_id as student_user_id, u.first_name, u.last_name, u.email
                FROM attendance a
                JOIN students s ON a.student_id = s.student_id
                JOIN users u ON s.user_id = u.user_id
                WHERE a.attendance_id = ? AND s.supervisor_id = ?
            ");
            $stmt->execute([$attendanceId, $supervisorInfo['supervisor_id']]);
            $attendance = $stmt->fetch();
            
            if (!$attendance) {
                throw new Exception("Attendance record not found or not assigned to you");
            }
            
            // Update attendance record (without supervisor_notes)
            $updateStmt = $pdo->prepare("
                UPDATE attendance 
                SET supervisor_verification = ?, 
                    supervisor_id = ?,
                    verified_at = NOW()
                WHERE attendance_id = ?
            ");
            $updateStmt->execute([$status, $supervisorInfo['supervisor_id'], $attendanceId]);
            
            // Send notification to student
            $notificationTitle = $status == 'verified' ? 'Attendance Verified' : 'Attendance Disputed';
            $notificationMessage = $status == 'verified' 
                ? "Your attendance for " . date('M d, Y', strtotime($attendance['date'])) . " has been verified."
                : "Your attendance for " . date('M d, Y', strtotime($attendance['date'])) . " has been disputed.";
            
            sendNotification(
                $pdo,
                $attendance['student_user_id'],
                $notificationTitle,
                $notificationMessage,
                $status == 'verified' ? 'success' : 'warning',
                $attendanceId,
                'attendance'
            );
            
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Attendance ' . ($status == 'verified' ? 'verified' : 'disputed') . ' successfully'
            ]);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
    
    if ($action == 'verify_all_pending') {
        try {
            $pdo->beginTransaction();
            
            // Get all pending attendance for this supervisor
            $stmt = $pdo->prepare("
                SELECT a.attendance_id, a.student_id, a.date, s.user_id as student_user_id
                FROM attendance a
                JOIN students s ON a.student_id = s.student_id
                WHERE s.supervisor_id = ? AND a.supervisor_verification = 'pending'
            ");
            $stmt->execute([$supervisorInfo['supervisor_id']]);
            $pendingRecords = $stmt->fetchAll();
            
            $count = 0;
            foreach ($pendingRecords as $record) {
                // Update each record
                $updateStmt = $pdo->prepare("
                    UPDATE attendance 
                    SET supervisor_verification = 'verified', 
                        supervisor_id = ?,
                        verified_at = NOW()
                    WHERE attendance_id = ?
                ");
                $updateStmt->execute([$supervisorInfo['supervisor_id'], $record['attendance_id']]);
                
                // Send notification
                sendNotification(
                    $pdo,
                    $record['student_user_id'],
                    'Attendance Verified',
                    "Your attendance for " . date('M d, Y', strtotime($record['date'])) . " has been verified.",
                    'success',
                    $record['attendance_id'],
                    'attendance'
                );
                
                $count++;
            }
            
            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'message' => "$count attendance records verified successfully"
            ]);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
}

// Get filter parameters
$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : 'pending';
$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$dateFrom = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : date('Y-m-01');
$dateTo = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : date('Y-m-t');

// Get all students for this supervisor
$stmt = $pdo->prepare("
    SELECT s.student_id, u.first_name, u.last_name, s.student_number
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    WHERE s.supervisor_id = ?
    ORDER BY u.first_name
");
$stmt->execute([$supervisorInfo['supervisor_id']]);
$students = $stmt->fetchAll();

// Build attendance query based on filters
$sql = "
    SELECT 
        a.*,
        s.student_number,
        u.first_name,
        u.last_name,
        u.email,
        u.phone,
        u.profile_image
    FROM attendance a
    JOIN students s ON a.student_id = s.student_id
    JOIN users u ON s.user_id = u.user_id
    WHERE s.supervisor_id = ?
";

$params = [$supervisorInfo['supervisor_id']];

if ($filter == 'pending') {
    $sql .= " AND a.supervisor_verification = 'pending'";
} elseif ($filter == 'verified') {
    $sql .= " AND a.supervisor_verification = 'verified'";
} elseif ($filter == 'disputed') {
    $sql .= " AND a.supervisor_verification = 'disputed'";
}

if ($studentId > 0) {
    $sql .= " AND a.student_id = ?";
    $params[] = $studentId;
}

$sql .= " AND a.date BETWEEN ? AND ?";
$params[] = $dateFrom;
$params[] = $dateTo;

$sql .= " ORDER BY a.date DESC, a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attendanceRecords = $stmt->fetchAll();

// Get attendance statistics
$stats = [
    'total' => count($attendanceRecords),
    'pending' => 0,
    'verified' => 0,
    'disputed' => 0,
    'total_hours' => 0
];

foreach ($attendanceRecords as $record) {
    $stats[$record['supervisor_verification']]++;
    $stats['total_hours'] += $record['hours_worked'];
}

// Get pending count for each student
$pendingCounts = [];
foreach ($students as $student) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM attendance 
        WHERE student_id = ? AND supervisor_verification = 'pending'
    ");
    $stmt->execute([$student['student_id']]);
    $pendingCounts[$student['student_id']] = $stmt->fetch()['count'];
}

// Generate CSRF token for AJAX calls
$csrfToken = generateCsrfToken();

include '../includes/header.php';
?>

<!-- Custom CSS -->
<style>
    :root {
        --primary-color: #3498db;
        --success-color: #2ecc71;
        --warning-color: #f39c12;
        --danger-color: #e74c3c;
        --info-color: #17a2b8;
        --dark-color: #2c3e50;
        --light-bg: #f8f9fa;
    }

    .page-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, #2980b9 100%);
        color: white;
        padding: 25px 30px;
        border-radius: 12px;
        margin-bottom: 25px;
        box-shadow: 0 5px 20px rgba(52, 152, 219, 0.3);
    }

    .page-header h2 {
        margin: 0;
        font-size: 1.8rem;
        font-weight: 600;
    }

    .page-header p {
        margin: 5px 0 0;
        opacity: 0.9;
    }

    /* Statistics Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }

    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
        border: 1px solid rgba(0,0,0,0.05);
        cursor: pointer;
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }

    .stat-icon {
        width: 55px;
        height: 55px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        color: white;
        margin-bottom: 15px;
    }

    .stat-total { background: linear-gradient(135deg, #3498db, #2980b9); }
    .stat-pending { background: linear-gradient(135deg, #f39c12, #e67e22); }
    .stat-verified { background: linear-gradient(135deg, #2ecc71, #27ae60); }
    .stat-disputed { background: linear-gradient(135deg, #e74c3c, #c0392b); }

    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        margin: 0;
        color: #2c3e50;
    }

    .stat-label {
        color: #7f8c8d;
        font-size: 0.9rem;
        margin: 5px 0 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Filter Card */
    .filter-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 25px;
        box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        border: 1px solid rgba(0,0,0,0.05);
    }

    .filter-card .form-label {
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 5px;
        font-size: 0.9rem;
    }

    .filter-card .form-control,
    .filter-card .form-select {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 10px 15px;
        transition: all 0.3s;
    }

    .filter-card .form-control:focus,
    .filter-card .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        outline: none;
    }

    .filter-card .btn-primary {
        background: linear-gradient(135deg, var(--primary-color), #2980b9);
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .filter-card .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
    }

    .filter-card .btn-secondary {
        background: #95a5a6;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .filter-card .btn-secondary:hover {
        background: #7f8c8d;
    }

    /* Table Card */
    .table-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        border: 1px solid rgba(0,0,0,0.05);
        overflow: hidden;
    }

    .table-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 15px 20px;
        border-bottom: 1px solid #dee2e6;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
    }

    .table-header h5 {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 600;
        color: #2c3e50;
    }

    .status-badges {
        display: flex;
        gap: 10px;
    }

    .status-badges .badge {
        padding: 8px 12px;
        font-size: 0.85rem;
    }

    /* Table Styles */
    .table-responsive {
        overflow-x: auto;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
    }

    .table thead th {
        background: #f8f9fa;
        color: #2c3e50;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 15px 20px;
        border-bottom: 2px solid #dee2e6;
        text-align: left;
    }

    .table tbody td {
        padding: 15px 20px;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }

    .table tbody tr {
        transition: background-color 0.2s;
    }

    .table tbody tr:hover {
        background-color: #f8f9fa;
    }

    .table tbody tr.pending-row {
        background-color: #fff9e6;
    }

    .table tbody tr.verified-row {
        background-color: #e8f5e9;
    }

    .table tbody tr.disputed-row {
        background-color: #ffebee;
    }

    /* Student Avatar */
    .student-avatar {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 1.2rem;
    }

    /* Status Badges */
    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .status-pending {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeeba;
    }

    .status-verified {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .status-disputed {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    /* Hours Badge */
    .hours-badge {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .hours-good {
        background: #d4edda;
        color: #155724;
    }

    .hours-average {
        background: #fff3cd;
        color: #856404;
    }

    .hours-low {
        background: #f8d7da;
        color: #721c24;
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }

    .btn-action {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 0.9rem;
        transition: all 0.2s;
        border: none;
        cursor: pointer;
    }

    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    .btn-verify { background: var(--success-color); }
    .btn-dispute { background: var(--danger-color); }
    .btn-view { background: var(--info-color); }
    .btn-message { background: var(--primary-color); }

    /* Modal Styles */
    .modal-content {
        border: none;
        border-radius: 15px;
        overflow: hidden;
    }

    .modal-header {
        background: linear-gradient(135deg, var(--primary-color), #2980b9);
        color: white;
        padding: 20px 25px;
        border: none;
    }

    .modal-header h5 {
        color: white;
        margin: 0;
        font-size: 1.2rem;
    }

    .modal-header .btn-close {
        background: rgba(255,255,255,0.2);
        opacity: 1;
        border-radius: 50%;
        padding: 8px;
    }

    .modal-body {
        padding: 25px;
    }

    .modal-footer {
        padding: 15px 25px;
        border-top: 1px solid #e9ecef;
    }

    /* Confirm Modal */
    .confirm-modal .modal-content {
        max-width: 400px;
        margin: 0 auto;
    }

    .confirm-modal .modal-body {
        text-align: center;
        padding: 30px;
    }

    .confirm-modal .confirm-icon {
        font-size: 4rem;
        margin-bottom: 20px;
    }

    .confirm-modal .confirm-icon.success { color: var(--success-color); }
    .confirm-modal .confirm-icon.warning { color: var(--warning-color); }
    .confirm-modal .confirm-icon.danger { color: var(--danger-color); }

    .confirm-modal .confirm-message {
        font-size: 1.2rem;
        margin-bottom: 10px;
        font-weight: 600;
    }

    .confirm-modal .confirm-details {
        color: #7f8c8d;
        margin-bottom: 25px;
    }

    .confirm-modal .modal-footer {
        justify-content: center;
        border-top: none;
        padding-top: 0;
    }

    .confirm-modal .btn {
        min-width: 120px;
        padding: 10px 20px;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-state i {
        font-size: 4rem;
        color: #bdc3c7;
        margin-bottom: 20px;
    }

    .empty-state h4 {
        color: #2c3e50;
        margin-bottom: 10px;
    }

    .empty-state p {
        color: #7f8c8d;
        margin-bottom: 20px;
    }

    .empty-state .btn {
        background: linear-gradient(135deg, var(--primary-color), #2980b9);
        border: none;
        color: white;
        padding: 10px 25px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
    }

    .empty-state .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .table-header {
            flex-direction: column;
            align-items: stretch;
        }
        
        .action-buttons {
            justify-content: flex-start;
        }
        
        .btn-action {
            width: 32px;
            height: 32px;
        }
    }
</style>

<div class="container-fluid px-4">
    <!-- Page Header -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2><i class="fas fa-calendar-check me-2"></i>Attendance Management</h2>
                <p class="mb-0">Review and verify student attendance records</p>
            </div>
            <div class="btn-group">
                <button class="btn btn-light" onclick="exportAttendance()">
                    <i class="fas fa-download me-1"></i> Export
                </button>
                <button class="btn btn-light" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Print
                </button>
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

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card" onclick="filterByStatus('all')">
            <div class="stat-icon stat-total">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h3 class="stat-number"><?php echo $stats['total']; ?></h3>
            <p class="stat-label">Total Records</p>
        </div>

        <div class="stat-card" onclick="filterByStatus('pending')">
            <div class="stat-icon stat-pending">
                <i class="fas fa-clock"></i>
            </div>
            <h3 class="stat-number"><?php echo $stats['pending']; ?></h3>
            <p class="stat-label">Pending</p>
            <?php if ($stats['pending'] > 0): ?>
                <span class="badge bg-warning mt-2">Needs Review</span>
            <?php endif; ?>
        </div>

        <div class="stat-card" onclick="filterByStatus('verified')">
            <div class="stat-icon stat-verified">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3 class="stat-number"><?php echo $stats['verified']; ?></h3>
            <p class="stat-label">Verified</p>
        </div>

        <div class="stat-card" onclick="filterByStatus('disputed')">
            <div class="stat-icon stat-disputed">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h3 class="stat-number"><?php echo $stats['disputed']; ?></h3>
            <p class="stat-label">Disputed</p>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="filter-card">
        <form method="GET" id="filterForm">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="filter" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Records</option>
                        <option value="pending" <?php echo $filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="verified" <?php echo $filter == 'verified' ? 'selected' : ''; ?>>Verified</option>
                        <option value="disputed" <?php echo $filter == 'disputed' ? 'selected' : ''; ?>>Disputed</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Student</label>
                    <select name="student_id" class="form-select" onchange="this.form.submit()">
                        <option value="0">All Students</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['student_id']; ?>" <?php echo $studentId == $student['student_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                <?php if ($pendingCounts[$student['student_id']] > 0): ?>
                                    (<?php echo $pendingCounts[$student['student_id']]; ?> pending)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">From</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo $dateFrom; ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label">To</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo $dateTo; ?>">
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-search"></i> Apply
                    </button>
                    <a href="attendance.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Attendance Records -->
    <div class="table-card">
        <div class="table-header">
            <h5><i class="fas fa-list me-2"></i>Attendance Records</h5>
            <div class="status-badges">
                <span class="badge bg-warning">Pending: <?php echo $stats['pending']; ?></span>
                <span class="badge bg-success">Verified: <?php echo $stats['verified']; ?></span>
                <span class="badge bg-danger">Disputed: <?php echo $stats['disputed']; ?></span>
            </div>
        </div>

        <div class="card-body p-0">
            <?php if (empty($attendanceRecords)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h4>No Records Found</h4>
                    <p>No attendance records match your current filters.</p>
                    <a href="attendance.php" class="btn">
                        <i class="fas fa-redo me-2"></i>Clear Filters
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Date</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Hours</th>
                                <th>Task</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendanceRecords as $record): 
                                $rowClass = $record['supervisor_verification'] == 'pending' ? 'pending-row' : 
                                           ($record['supervisor_verification'] == 'verified' ? 'verified-row' : 'disputed-row');
                                
                                $hoursClass = $record['hours_worked'] >= 8 ? 'hours-good' : 
                                             ($record['hours_worked'] >= 6 ? 'hours-average' : 'hours-low');
                            ?>
                                <tr class="<?php echo $rowClass; ?>">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="student-avatar me-3" style="background-color: <?php echo '#' . substr(md5($record['student_number']), 0, 6); ?>">
                                                <?php echo strtoupper(substr($record['first_name'], 0, 1) . substr($record['last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></h6>
                                                <small class="text-muted"><?php echo $record['student_number']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?php echo date('M d, Y', strtotime($record['date'])); ?></strong>
                                        <?php if ($record['date'] == date('Y-m-d')): ?>
                                            <br><span class="badge bg-primary mt-1">Today</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <i class="fas fa-sign-in-alt text-success me-1"></i>
                                        <?php echo date('g:i A', strtotime($record['check_in'])); ?>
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
                                        <span class="hours-badge <?php echo $hoursClass; ?>">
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
                                        <span class="status-badge status-<?php echo $record['supervisor_verification']; ?>">
                                            <i class="fas fa-<?php 
                                                echo $record['supervisor_verification'] == 'verified' ? 'check-circle' : 
                                                    ($record['supervisor_verification'] == 'pending' ? 'clock' : 'exclamation-circle'); 
                                            ?>"></i>
                                            <?php echo ucfirst($record['supervisor_verification']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($record['supervisor_verification'] == 'pending'): ?>
                                                <button class="btn-action btn-verify" 
                                                        onclick="verifyAttendance(<?php echo $record['attendance_id']; ?>, 'verified')"
                                                        title="Verify Attendance">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button class="btn-action btn-dispute" 
                                                        onclick="verifyAttendance(<?php echo $record['attendance_id']; ?>, 'disputed')"
                                                        title="Dispute Attendance">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button class="btn-action btn-view" 
                                                    onclick="viewDetails(<?php echo htmlspecialchars(json_encode($record)); ?>)"
                                                    title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            
                                            <button class="btn-action btn-message" 
                                                    onclick="sendMessage(<?php echo $record['student_id']; ?>)"
                                                    title="Message Student">
                                                <i class="fas fa-comment"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($filter == 'pending' && $stats['pending'] > 0): ?>
                <div class="card-footer p-3">
                    <div class="d-flex justify-content-end">
                        <button class="btn btn-success" onclick="verifyAllPending()">
                            <i class="fas fa-check-double me-2"></i>Verify All Pending
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Task Modal -->
<div class="modal fade" id="taskModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Task Description</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="taskDescription" class="lead"></p>
            </div>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Attendance Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <!-- Content loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden CSRF token for AJAX -->
<input type="hidden" id="csrfToken" value="<?php echo $csrfToken; ?>">

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Filter by status
function filterByStatus(status) {
    const filterSelect = document.querySelector('select[name="filter"]');
    if (filterSelect) {
        filterSelect.value = status;
        filterSelect.form.submit();
    }
}

// View task description
function viewTask(task) {
    document.getElementById('taskDescription').textContent = task || 'No task description provided.';
    new bootstrap.Modal(document.getElementById('taskModal')).show();
}

// View attendance details
function viewDetails(record) {
    const details = document.getElementById('detailsContent');
    
    const statusClass = record.supervisor_verification == 'verified' ? 'success' : 
                       (record.supervisor_verification == 'pending' ? 'warning' : 'danger');
    
    const statusIcon = record.supervisor_verification == 'verified' ? 'check-circle' : 
                      (record.supervisor_verification == 'pending' ? 'clock' : 'exclamation-circle');
    
    const checkInTime = new Date('1970-01-01T' + record.check_in).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const checkOutTime = record.check_out ? new Date('1970-01-01T' + record.check_out).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : 'Not checked out';
    
    details.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">Student Information</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Name:</strong> ${record.first_name} ${record.last_name}</p>
                        <p><strong>Student No:</strong> ${record.student_number}</p>
                        <p><strong>Email:</strong> ${record.email || 'N/A'}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">Attendance Details</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Date:</strong> ${new Date(record.date).toLocaleDateString('en-US', { 
                            weekday: 'long', 
                            year: 'numeric', 
                            month: 'long', 
                            day: 'numeric' 
                        })}</p>
                        <p><strong>Check In:</strong> ${checkInTime}</p>
                        <p><strong>Check Out:</strong> ${checkOutTime}</p>
                        <p><strong>Hours Worked:</strong> <span class="badge bg-info">${record.hours_worked} hours</span></p>
                        <p><strong>Status:</strong> <span class="badge bg-${statusClass}"><i class="fas fa-${statusIcon} me-1"></i>${record.supervisor_verification}</span></p>
                        ${record.verified_at ? `<p><small class="text-muted">Verified on: ${new Date(record.verified_at).toLocaleString()}</small></p>` : ''}
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-12">
                <div class="card mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">Task Description</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">${record.task_description || 'No description provided'}</p>
                    </div>
                </div>
            </div>
        </div>
        ${record.skills_learned ? `
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">Skills Learned</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">${record.skills_learned}</p>
                    </div>
                </div>
            </div>
        </div>
        ` : ''}
    `;
    
    new bootstrap.Modal(document.getElementById('detailsModal')).show();
}

// Send message to student
function sendMessage(studentId) {
    window.location.href = 'communication.php?student_id=' + studentId;
}

// Verify attendance using AJAX - SIMPLIFIED VERSION
function verifyAttendance(attendanceId, status) {
    const csrfToken = document.getElementById('csrfToken').value;
    const actionText = status === 'verified' ? 'verify' : 'dispute';
    const iconColor = status === 'verified' ? '#28a745' : '#dc3545';
    const icon = status === 'verified' ? 'check-circle' : 'times-circle';
    
    Swal.fire({
        title: 'Are you sure?',
        html: `Do you want to <strong>${actionText}</strong> this attendance record?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: status === 'verified' ? '#28a745' : '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: `Yes, ${actionText} it!`,
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Send AJAX request
            $.ajax({
                url: 'attendance.php',
                method: 'POST',
                data: {
                    ajax_action: 'verify_single',
                    attendance_id: attendanceId,
                    status: status,
                    csrf_token: csrfToken
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Success!',
                            text: response.message,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message || 'Failed to process attendance',
                            icon: 'error',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    Swal.fire({
                        title: 'Error!',
                        text: 'An error occurred while processing your request.',
                        icon: 'error',
                        confirmButtonColor: '#dc3545'
                    });
                }
            });
        }
    });
}

// Verify all pending attendance
function verifyAllPending() {
    const csrfToken = document.getElementById('csrfToken').value;
    
    Swal.fire({
        title: 'Verify All Pending?',
        text: 'This will verify all pending attendance records.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, verify all!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Send AJAX request
            $.ajax({
                url: 'attendance.php',
                method: 'POST',
                data: {
                    ajax_action: 'verify_all_pending',
                    csrf_token: csrfToken
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Success!',
                            text: response.message,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message || 'Failed to verify attendance',
                            icon: 'error',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    Swal.fire({
                        title: 'Error!',
                        text: 'An error occurred while processing your request.',
                        icon: 'error',
                        confirmButtonColor: '#dc3545'
                    });
                }
            });
        }
    });
}

// Export attendance
function exportAttendance() {
    const params = new URLSearchParams({
        filter: '<?php echo $filter; ?>',
        student_id: '<?php echo $studentId; ?>',
        date_from: '<?php echo $dateFrom; ?>',
        date_to: '<?php echo $dateTo; ?>'
    });
    
    window.location.href = '../api/attendance.php?action=export&' + params;
}

// Auto-refresh pending count every 30 seconds
setInterval(() => {
    fetch('../api/attendance.php?action=pending_count')
        .then(response => response.json())
        .then(data => {
            if (data.pending > 0) {
                // Update UI if needed
                console.log('Pending records:', data.pending);
            }
        })
        .catch(error => console.error('Error:', error));
}, 30000);

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+F for search
    if (e.ctrlKey && e.key === 'f') {
        e.preventDefault();
        document.querySelector('input[type="search"]')?.focus();
    }
    
    // Ctrl+E for export
    if (e.ctrlKey && e.key === 'e') {
        e.preventDefault();
        exportAttendance();
    }
});
</script>

<?php include '../includes/footer.php'; ?>