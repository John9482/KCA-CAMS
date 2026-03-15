<?php
/**
 * CAMS - Attendance API
 * Complete API for attendance management with database integration
 */

session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/constants.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$user = getCurrentUser($pdo);
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'No action specified']);
    exit();
}

// Log the API call for debugging
error_log("Attendance API called - Action: $action, User: {$user['user_id']}, Type: {$user['user_type']}");

// Handle different actions based on user type
switch ($action) {
    // ==================== STUDENT ACTIONS ====================
    case 'get_my_attendance':
        requireStudent();
        getMyAttendance($pdo, $user);
        break;
        
    case 'check_in':
        requireStudent();
        checkIn($pdo, $user);
        break;
        
    case 'check_out':
        requireStudent();
        checkOut($pdo, $user);
        break;
        
    case 'get_today_status':
        requireStudent();
        getTodayStatus($pdo, $user);
        break;
        
    case 'get_monthly_summary':
        requireStudent();
        getMonthlySummary($pdo, $user);
        break;
        
    case 'get_stats':
        requireStudent();
        getStudentStats($pdo, $user);
        break;
        
    // ==================== SUPERVISOR ACTIONS ====================
    case 'get_students_attendance':
        requireSupervisor();
        getStudentsAttendance($pdo, $user);
        break;
        
    case 'get_pending_verifications':
        requireSupervisor();
        getPendingVerifications($pdo, $user);
        break;
        
    case 'verify_attendance':
        requireSupervisor();
        verifyAttendance($pdo, $user);
        break;
        
    case 'verify_single':
        requireSupervisor();
        verifySingleAttendance($pdo, $user);
        break;
        
    case 'bulk_verify':
        requireSupervisor();
        bulkVerifyAttendance($pdo, $user);
        break;
        
    case 'get_student_attendance':
        requireSupervisor();
        getStudentAttendance($pdo, $user);
        break;
        
    case 'pending_count':
        requireSupervisor();
        getPendingCount($pdo, $user);
        break;
        
    // ==================== ADMIN ACTIONS ====================
    case 'get_all_attendance':
        requireAdmin();
        getAllAttendance($pdo, $user);
        break;
        
    case 'get_attendance_stats':
        requireAdmin();
        getAttendanceStatistics($pdo, $user);
        break;
        
    case 'export':
        requireAdmin();
        exportAttendance($pdo, $user);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
        break;
}

// ==================== AUTHORIZATION FUNCTIONS ====================

function requireStudent() {
    global $user;
    if ($user['user_type'] != 'student') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Student access required.']);
        exit();
    }
}

function requireSupervisor() {
    global $user;
    if ($user['user_type'] != 'supervisor') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Supervisor access required.']);
        exit();
    }
}

function requireAdmin() {
    global $user;
    if ($user['user_type'] != 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Admin access required.']);
        exit();
    }
}

// ==================== HELPER FUNCTIONS ====================

/**
 * Get student ID from user ID
 */
function getStudentId($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result ? $result['student_id'] : null;
}

/**
 * Get supervisor ID from user ID
 */
function getSupervisorId($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT supervisor_id FROM supervisors WHERE user_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result ? $result['supervisor_id'] : null;
}

// ==================== STUDENT FUNCTIONS ====================

/**
 * Get student's own attendance records
 */
function getMyAttendance($pdo, $user) {
    try {
        $studentId = getStudentId($pdo, $user['user_id']);
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        // Pagination
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 30;
        $offset = ($page - 1) * $limit;
        
        // Date filters
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        
        $startDate = "$year-$month-01";
        $endDate = date('Y-m-t', strtotime($startDate));
        
        // Get attendance records
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   u.first_name as supervisor_first, 
                   u.last_name as supervisor_last
            FROM attendance a
            LEFT JOIN supervisors s ON a.supervisor_id = s.supervisor_id
            LEFT JOIN users u ON s.user_id = u.user_id
            WHERE a.student_id = ? 
            AND a.date BETWEEN ? AND ?
            ORDER BY a.date DESC, a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$studentId, $startDate, $endDate, $limit, $offset]);
        $attendance = $stmt->fetchAll();
        
        // Get total count for pagination
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM attendance 
            WHERE student_id = ? AND date BETWEEN ? AND ?
        ");
        $stmt->execute([$studentId, $startDate, $endDate]);
        $totalCount = $stmt->fetch()['count'];
        
        // Get statistics
        $stats = getAttendanceSummary($pdo, $studentId);
        
        echo json_encode([
            'success' => true,
            'data' => $attendance,
            'stats' => $stats,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $totalCount,
                'total_pages' => ceil($totalCount / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getMyAttendance: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Student check in
 */
function checkIn($pdo, $user) {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        $studentId = getStudentId($pdo, $user['user_id']);
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        $today = date('Y-m-d');
        $currentTime = date('H:i:s');
        
        // Check if already checked in today
        $stmt = $pdo->prepare("
            SELECT * FROM attendance 
            WHERE student_id = ? AND date = ? 
        ");
        $stmt->execute([$studentId, $today]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            if ($existing['check_in'] && !$existing['check_out']) {
                echo json_encode(['success' => false, 'message' => 'You are already checked in today']);
                return;
            } elseif ($existing['check_in'] && $existing['check_out']) {
                echo json_encode(['success' => false, 'message' => 'You have already completed today\'s attendance']);
                return;
            }
        }
        
        // Validate task description
        $taskDescription = isset($_POST['task_description']) ? sanitize($_POST['task_description']) : '';
        if (empty($taskDescription)) {
            echo json_encode(['success' => false, 'message' => 'Please describe your planned tasks for today']);
            return;
        }
        
        // Begin transaction
        $pdo->beginTransaction();
        
        if ($existing) {
            // Update existing record
            $sql = "UPDATE attendance SET check_in = ?, task_description = ? WHERE attendance_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$currentTime, $taskDescription, $existing['attendance_id']]);
            $attendanceId = $existing['attendance_id'];
        } else {
            // Insert new record
            $sql = "INSERT INTO attendance (student_id, date, check_in, task_description) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$studentId, $today, $currentTime, $taskDescription]);
            $attendanceId = $pdo->lastInsertId();
        }
        
        // Log activity
        logActivity($pdo, 'attendance_check_in', "Checked in at $currentTime", $user['user_id']);
        
        // Send notification to supervisor if assigned
        $stmt = $pdo->prepare("SELECT supervisor_id FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $studentInfo = $stmt->fetch();
        
        if ($studentInfo && $studentInfo['supervisor_id']) {
            $stmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
            $stmt->execute([$studentInfo['supervisor_id']]);
            $supervisor = $stmt->fetch();
            
            if ($supervisor) {
                $message = "{$user['first_name']} {$user['last_name']} has checked in at $currentTime.";
                sendNotification($pdo, $supervisor['user_id'], 'Student Check-in', $message, 'info', $attendanceId, 'attendance');
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Check-in successful!',
            'data' => [
                'attendance_id' => $attendanceId,
                'check_in' => $currentTime,
                'date' => $today
            ]
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in checkIn: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Student check out
 */
function checkOut($pdo, $user) {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        $studentId = getStudentId($pdo, $user['user_id']);
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        $today = date('Y-m-d');
        $currentTime = date('H:i:s');
        
        // Get today's attendance
        $stmt = $pdo->prepare("
            SELECT * FROM attendance 
            WHERE student_id = ? AND date = ? 
        ");
        $stmt->execute([$studentId, $today]);
        $attendance = $stmt->fetch();
        
        if (!$attendance || !$attendance['check_in']) {
            echo json_encode(['success' => false, 'message' => 'You have not checked in today']);
            return;
        }
        
        if ($attendance['check_out']) {
            echo json_encode(['success' => false, 'message' => 'You have already checked out today']);
            return;
        }
        
        // Validate required fields
        $skillsLearned = isset($_POST['skills_learned']) ? sanitize($_POST['skills_learned']) : '';
        if (empty($skillsLearned)) {
            echo json_encode(['success' => false, 'message' => 'Please describe the skills you learned today']);
            return;
        }
        
        // Calculate hours worked
        $checkIn = new DateTime($attendance['check_in']);
        $checkOut = new DateTime($currentTime);
        $interval = $checkIn->diff($checkOut);
        $hoursWorked = round($interval->h + ($interval->i / 60), 2);
        
        // Begin transaction
        $pdo->beginTransaction();
        
        // Update attendance record
        $sql = "UPDATE attendance SET 
                check_out = ?, 
                hours_worked = ?, 
                skills_learned = ?,
                supervisor_verification = 'pending'
                WHERE attendance_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$currentTime, $hoursWorked, $skillsLearned, $attendance['attendance_id']]);
        
        // Log activity
        logActivity($pdo, 'attendance_check_out', "Checked out at $currentTime, hours: $hoursWorked", $user['user_id']);
        
        // Send notification to supervisor
        $stmt = $pdo->prepare("SELECT supervisor_id FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $studentInfo = $stmt->fetch();
        
        if ($studentInfo && $studentInfo['supervisor_id']) {
            $stmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
            $stmt->execute([$studentInfo['supervisor_id']]);
            $supervisor = $stmt->fetch();
            
            if ($supervisor) {
                $message = "{$user['first_name']} {$user['last_name']} has checked out. Hours: $hoursWorked";
                sendNotification($pdo, $supervisor['user_id'], 'Attendance Pending', $message, 'warning', $attendance['attendance_id'], 'attendance');
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Check-out successful! Hours worked: ' . $hoursWorked,
            'data' => [
                'attendance_id' => $attendance['attendance_id'],
                'check_out' => $currentTime,
                'hours_worked' => $hoursWorked
            ]
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in checkOut: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get today's attendance status
 */
function getTodayStatus($pdo, $user) {
    try {
        $studentId = getStudentId($pdo, $user['user_id']);
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        $today = date('Y-m-d');
        
        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? AND date = ?");
        $stmt->execute([$studentId, $today]);
        $attendance = $stmt->fetch();
        
        if (!$attendance) {
            echo json_encode([
                'success' => true,
                'status' => 'not_started',
                'message' => 'No attendance recorded for today',
                'can_check_in' => true,
                'can_check_out' => false
            ]);
            return;
        }
        
        $status = 'checked_in';
        $canCheckIn = false;
        $canCheckOut = false;
        
        if ($attendance['check_in'] && !$attendance['check_out']) {
            $status = 'checked_in';
            $canCheckOut = true;
        } elseif ($attendance['check_in'] && $attendance['check_out']) {
            $status = 'completed';
        }
        
        echo json_encode([
            'success' => true,
            'status' => $status,
            'can_check_in' => $canCheckIn,
            'can_check_out' => $canCheckOut,
            'data' => $attendance
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getTodayStatus: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get monthly summary for student
 */
function getMonthlySummary($pdo, $user) {
    try {
        $studentId = getStudentId($pdo, $user['user_id']);
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        
        $startDate = "$year-$month-01";
        $endDate = date('Y-m-t', strtotime($startDate));
        
        // Get daily attendance
        $stmt = $pdo->prepare("
            SELECT date, hours_worked, supervisor_verification
            FROM attendance 
            WHERE student_id = ? AND date BETWEEN ? AND ?
            ORDER BY date
        ");
        $stmt->execute([$studentId, $startDate, $endDate]);
        $attendance = $stmt->fetchAll();
        
        // Calculate statistics
        $totalDays = count($attendance);
        $totalHours = 0;
        $verifiedDays = 0;
        $pendingDays = 0;
        
        foreach ($attendance as $day) {
            $totalHours += $day['hours_worked'];
            if ($day['supervisor_verification'] == 'verified') {
                $verifiedDays++;
            } elseif ($day['supervisor_verification'] == 'pending') {
                $pendingDays++;
            }
        }
        
        // Get working days (Mon-Fri)
        $workingDays = 0;
        $date = new DateTime($startDate);
        $lastDay = new DateTime($endDate);
        
        while ($date <= $lastDay) {
            if ($date->format('N') < 6) { // Monday = 1, Sunday = 7
                $workingDays++;
            }
            $date->modify('+1 day');
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'year' => $year,
                'month' => $month,
                'month_name' => date('F', strtotime($startDate)),
                'total_days' => $totalDays,
                'working_days' => $workingDays,
                'attendance_rate' => $workingDays > 0 ? round(($totalDays / $workingDays) * 100, 1) : 0,
                'total_hours' => round($totalHours, 1),
                'average_hours' => $totalDays > 0 ? round($totalHours / $totalDays, 1) : 0,
                'verified_days' => $verifiedDays,
                'pending_days' => $pendingDays,
                'daily' => $attendance
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getMonthlySummary: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get student statistics
 */
function getStudentStats($pdo, $user) {
    try {
        $studentId = getStudentId($pdo, $user['user_id']);
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        $stats = getAttendanceSummary($pdo, $studentId);
        
        // Get monthly data for chart
        $stmt = $pdo->prepare("
            SELECT 
                DATE_FORMAT(date, '%Y-%m') as month,
                COUNT(*) as days,
                SUM(hours_worked) as total_hours,
                AVG(hours_worked) as avg_hours
            FROM attendance 
            WHERE student_id = ? AND date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(date, '%Y-%m')
            ORDER BY month DESC
        ");
        $stmt->execute([$studentId]);
        $monthlyData = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'monthly' => $monthlyData
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getStudentStats: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

// ==================== SUPERVISOR FUNCTIONS ====================

/**
 * Get pending count for supervisor
 */
function getPendingCount($pdo, $user) {
    try {
        $supervisorId = getSupervisorId($pdo, $user['user_id']);
        
        if (!$supervisorId) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            WHERE s.supervisor_id = ? AND a.supervisor_verification = 'pending'
        ");
        $stmt->execute([$supervisorId]);
        $result = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'pending' => (int)$result['count']
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getPendingCount: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get students attendance for supervisor
 */
function getStudentsAttendance($pdo, $user) {
    try {
        $supervisorId = getSupervisorId($pdo, $user['user_id']);
        
        if (!$supervisorId) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
        $studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
        $dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
        $dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-t');
        
        $sql = "
            SELECT 
                a.*,
                s.student_number,
                u.first_name,
                u.last_name,
                u.email
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
        ";
        $params = [$supervisorId];
        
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
        $attendance = $stmt->fetchAll();
        
        // Calculate statistics
        $stats = [
            'total' => 0,
            'pending' => 0,
            'verified' => 0,
            'disputed' => 0,
            'total_hours' => 0
        ];
        
        foreach ($attendance as $record) {
            $stats['total']++;
            $stats[$record['supervisor_verification']]++;
            $stats['total_hours'] += $record['hours_worked'];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $attendance,
            'stats' => $stats
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getStudentsAttendance: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get pending verifications for supervisor
 */
function getPendingVerifications($pdo, $user) {
    try {
        $supervisorId = getSupervisorId($pdo, $user['user_id']);
        
        if (!$supervisorId) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $stmt = $pdo->prepare("
            SELECT 
                a.*,
                s.student_number,
                u.first_name,
                u.last_name,
                u.email,
                u.phone
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ? AND a.supervisor_verification = 'pending'
            ORDER BY a.date DESC, a.created_at DESC
        ");
        $stmt->execute([$supervisorId]);
        $pending = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'count' => count($pending),
            'data' => $pending
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getPendingVerifications: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Verify a single attendance record (via POST)
 */
function verifySingleAttendance($pdo, $user) {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        $attendanceId = isset($_POST['attendance_id']) ? (int)$_POST['attendance_id'] : 0;
        $status = isset($_POST['status']) ? $_POST['status'] : 'verified';
        $notes = isset($_POST['notes']) ? sanitize($_POST['notes']) : '';
        
        if (!$attendanceId) {
            echo json_encode(['success' => false, 'message' => 'Attendance ID is required']);
            return;
        }
        
        if (!in_array($status, ['verified', 'disputed'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            return;
        }
        
        $supervisorId = getSupervisorId($pdo, $user['user_id']);
        
        if (!$supervisorId) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        // Begin transaction
        $pdo->beginTransaction();
        
        // Check if attendance belongs to this supervisor's student
        $stmt = $pdo->prepare("
            SELECT a.*, s.user_id as student_user_id, u.first_name, u.last_name
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE a.attendance_id = ? AND s.supervisor_id = ?
        ");
        $stmt->execute([$attendanceId, $supervisorId]);
        $attendance = $stmt->fetch();
        
        if (!$attendance) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Attendance record not found or not assigned to you']);
            return;
        }
        
        if ($attendance['supervisor_verification'] != 'pending') {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'This attendance has already been processed']);
            return;
        }
        
        // Update attendance
        $stmt = $pdo->prepare("
            UPDATE attendance 
            SET supervisor_verification = ?, 
                supervisor_id = ?,
                verified_at = NOW(),
                supervisor_notes = ?
            WHERE attendance_id = ?
        ");
        $stmt->execute([$status, $supervisorId, $notes, $attendanceId]);
        
        // Send notification to student
        $title = $status == 'verified' ? 'Attendance Verified ✓' : 'Attendance Disputed ✗';
        $message = $status == 'verified' 
            ? "Your attendance for " . date('M d, Y', strtotime($attendance['date'])) . " has been verified."
            : "Your attendance for " . date('M d, Y', strtotime($attendance['date'])) . " has been disputed. " . ($notes ? "Reason: $notes" : "");
        
        sendNotification($pdo, $attendance['student_user_id'], $title, $message, 
                        $status == 'verified' ? 'success' : 'warning', $attendanceId, 'attendance');
        
        // Log activity
        logActivity($pdo, 'attendance_verified', "Attendance #$attendanceId marked as $status", $user['user_id']);
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Attendance ' . ($status == 'verified' ? 'verified' : 'disputed') . ' successfully',
            'data' => [
                'attendance_id' => $attendanceId,
                'status' => $status
            ]
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in verifySingleAttendance: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Verify attendance (legacy method - kept for compatibility)
 */
function verifyAttendance($pdo, $user) {
    // Redirect to the new method
    verifySingleAttendance($pdo, $user);
}

/**
 * Bulk verify attendance records
 */
function bulkVerifyAttendance($pdo, $user) {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        $attendanceIds = isset($_POST['attendance_ids']) ? $_POST['attendance_ids'] : [];
        $status = isset($_POST['status']) ? $_POST['status'] : 'verified';
        
        if (empty($attendanceIds)) {
            echo json_encode(['success' => false, 'message' => 'No attendance records selected']);
            return;
        }
        
        if (!in_array($status, ['verified', 'disputed'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            return;
        }
        
        $supervisorId = getSupervisorId($pdo, $user['user_id']);
        
        if (!$supervisorId) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $pdo->beginTransaction();
        
        $successCount = 0;
        $failedIds = [];
        
        foreach ($attendanceIds as $id) {
            // Check if attendance belongs to this supervisor
            $stmt = $pdo->prepare("
                SELECT a.*, s.user_id as student_user_id
                FROM attendance a
                JOIN students s ON a.student_id = s.student_id
                WHERE a.attendance_id = ? AND s.supervisor_id = ?
            ");
            $stmt->execute([$id, $supervisorId]);
            $attendance = $stmt->fetch();
            
            if ($attendance && $attendance['supervisor_verification'] == 'pending') {
                // Update attendance
                $stmt = $pdo->prepare("
                    UPDATE attendance 
                    SET supervisor_verification = ?, 
                        supervisor_id = ?,
                        verified_at = NOW()
                    WHERE attendance_id = ?
                ");
                $stmt->execute([$status, $supervisorId, $id]);
                $successCount++;
                
                // Send notification
                $title = $status == 'verified' ? 'Attendance Verified ✓' : 'Attendance Disputed ✗';
                $message = $status == 'verified' 
                    ? "Your attendance for " . date('M d, Y', strtotime($attendance['date'])) . " has been verified."
                    : "Your attendance for " . date('M d, Y', strtotime($attendance['date'])) . " has been disputed.";
                
                sendNotification($pdo, $attendance['student_user_id'], $title, $message, 
                                $status == 'verified' ? 'success' : 'warning', $id, 'attendance');
            } else {
                $failedIds[] = $id;
            }
        }
        
        // Log activity
        logActivity($pdo, 'attendance_bulk_verified', "Bulk verified $successCount records", $user['user_id']);
        
        $pdo->commit();
        
        $message = "$successCount attendance records " . ($status == 'verified' ? 'verified' : 'disputed') . " successfully";
        if (!empty($failedIds)) {
            $message .= ". " . count($failedIds) . " records could not be processed.";
        }
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'processed' => $successCount,
            'failed' => $failedIds
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in bulkVerifyAttendance: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get attendance for a specific student (supervisor view)
 */
function getStudentAttendance($pdo, $user) {
    try {
        $studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student ID is required']);
            return;
        }
        
        $supervisorId = getSupervisorId($pdo, $user['user_id']);
        
        if (!$supervisorId) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        // Verify student belongs to this supervisor
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE student_id = ? AND supervisor_id = ?");
        $stmt->execute([$studentId, $supervisorId]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Student not found or not assigned to you']);
            return;
        }
        
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        
        $startDate = "$year-$month-01";
        $endDate = date('Y-m-t', strtotime($startDate));
        
        // Get attendance
        $stmt = $pdo->prepare("
            SELECT * FROM attendance 
            WHERE student_id = ? AND date BETWEEN ? AND ?
            ORDER BY date DESC
        ");
        $stmt->execute([$studentId, $startDate, $endDate]);
        $attendance = $stmt->fetchAll();
        
        // Get summary
        $summary = getAttendanceSummary($pdo, $studentId);
        
        echo json_encode([
            'success' => true,
            'data' => $attendance,
            'summary' => $summary
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getStudentAttendance: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

// ==================== ADMIN FUNCTIONS ====================

/**
 * Get all attendance records (admin)
 */
function getAllAttendance($pdo, $user) {
    try {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        $offset = ($page - 1) * $limit;
        
        $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : null;
        $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : null;
        $department = isset($_GET['department']) ? $_GET['department'] : null;
        
        $sql = "
            SELECT 
                a.*,
                s.student_number,
                u.first_name,
                u.last_name,
                u.email,
                s.department,
                CONCAT(sup.first_name, ' ', sup.last_name) as supervisor_name
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN supervisors sv ON s.supervisor_id = sv.supervisor_id
            LEFT JOIN users sup ON sv.user_id = sup.user_id
            WHERE 1=1
        ";
        $params = [];
        
        if ($startDate && $endDate) {
            $sql .= " AND a.date BETWEEN ? AND ?";
            $params[] = $startDate;
            $params[] = $endDate;
        }
        
        if ($department) {
            $sql .= " AND s.department = ?";
            $params[] = $department;
        }
        
        // Get total count
        $countSql = str_replace("SELECT a.*, s.student_number, u.first_name, u.last_name, u.email, s.department, CONCAT(sup.first_name, ' ', sup.last_name) as supervisor_name", "SELECT COUNT(*) as count", $sql);
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalCount = $stmt->fetch()['count'];
        
        // Get paginated results
        $sql .= " ORDER BY a.date DESC, a.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $attendance = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => $attendance,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $totalCount,
                'total_pages' => ceil($totalCount / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getAllAttendance: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get attendance statistics (admin)
 */
function getAttendanceStatistics($pdo, $user) {
    try {
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        
        $startDate = "$year-$month-01";
        $endDate = date('Y-m-t', strtotime($startDate));
        
        // Overall statistics
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT student_id) as students_with_attendance,
                COUNT(*) as total_entries,
                SUM(hours_worked) as total_hours,
                AVG(hours_worked) as average_hours,
                COUNT(CASE WHEN supervisor_verification = 'verified' THEN 1 END) as verified_count,
                COUNT(CASE WHEN supervisor_verification = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN supervisor_verification = 'disputed' THEN 1 END) as disputed_count
            FROM attendance
            WHERE date BETWEEN ? AND ?
        ");
        $stmt->execute([$startDate, $endDate]);
        $overall = $stmt->fetch();
        
        // By department
        $stmt = $pdo->prepare("
            SELECT 
                s.department,
                COUNT(DISTINCT a.student_id) as students,
                COUNT(*) as entries,
                SUM(a.hours_worked) as total_hours
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            WHERE a.date BETWEEN ? AND ?
            GROUP BY s.department
            ORDER BY total_hours DESC
        ");
        $stmt->execute([$startDate, $endDate]);
        $byDepartment = $stmt->fetchAll();
        
        // Daily statistics
        $stmt = $pdo->prepare("
            SELECT 
                date,
                COUNT(*) as entries,
                SUM(hours_worked) as total_hours,
                COUNT(DISTINCT student_id) as students
            FROM attendance
            WHERE date BETWEEN ? AND ?
            GROUP BY date
            ORDER BY date
        ");
        $stmt->execute([$startDate, $endDate]);
        $daily = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'overall' => $overall,
                'by_department' => $byDepartment,
                'daily' => $daily,
                'period' => [
                    'year' => $year,
                    'month' => $month,
                    'month_name' => date('F', strtotime($startDate)),
                    'start_date' => $startDate,
                    'end_date' => $endDate
                ]
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Error in getAttendanceStatistics: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Export attendance data
 */
function exportAttendance($pdo, $user) {
    try {
        $format = isset($_GET['format']) ? $_GET['format'] : 'csv';
        $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
        $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
        
        // Get data
        $stmt = $pdo->prepare("
            SELECT 
                a.date,
                u.first_name,
                u.last_name,
                u.email,
                s.student_number,
                s.department,
                a.check_in,
                a.check_out,
                a.hours_worked,
                a.supervisor_verification,
                a.task_description,
                a.skills_learned,
                CONCAT(sup.first_name, ' ', sup.last_name) as verified_by
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN supervisors sv ON a.supervisor_id = sv.supervisor_id
            LEFT JOIN users sup ON sv.user_id = sup.user_id
            WHERE a.date BETWEEN ? AND ?
            ORDER BY a.date DESC, u.last_name
        ");
        $stmt->execute([$startDate, $endDate]);
        $data = $stmt->fetchAll();
        
        if ($format == 'csv') {
            // Set headers for CSV download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="attendance_export_' . date('Y-m-d') . '.csv"');
            
            $output = fopen('php://output', 'w');
            
            // Add UTF-8 BOM for Excel compatibility
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Headers
            fputcsv($output, [
                'Date', 'First Name', 'Last Name', 'Email', 'Student Number', 'Department',
                'Check In', 'Check Out', 'Hours Worked', 'Status', 'Tasks', 'Skills Learned', 'Verified By'
            ]);
            
            // Data
            foreach ($data as $row) {
                fputcsv($output, [
                    $row['date'],
                    $row['first_name'],
                    $row['last_name'],
                    $row['email'],
                    $row['student_number'],
                    $row['department'],
                    $row['check_in'],
                    $row['check_out'],
                    $row['hours_worked'],
                    $row['supervisor_verification'],
                    $row['task_description'],
                    $row['skills_learned'],
                    $row['verified_by']
                ]);
            }
            
            fclose($output);
            exit();
            
        } elseif ($format == 'excel') {
            // HTML table for Excel
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename="attendance_export_' . date('Y-m-d') . '.xls"');
            
            echo '<table border="1">';
            echo '<tr>
                    <th>Date</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Email</th>
                    <th>Student Number</th>
                    <th>Department</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Hours</th>
                    <th>Status</th>
                    <th>Tasks</th>
                    <th>Skills</th>
                    <th>Verified By</th>
                  </tr>';
            
            foreach ($data as $row) {
                echo '<tr>';
                echo '<td>' . $row['date'] . '</td>';
                echo '<td>' . htmlspecialchars($row['first_name']) . '</td>';
                echo '<td>' . htmlspecialchars($row['last_name']) . '</td>';
                echo '<td>' . htmlspecialchars($row['email']) . '</td>';
                echo '<td>' . $row['student_number'] . '</td>';
                echo '<td>' . htmlspecialchars($row['department']) . '</td>';
                echo '<td>' . $row['check_in'] . '</td>';
                echo '<td>' . $row['check_out'] . '</td>';
                echo '<td>' . $row['hours_worked'] . '</td>';
                echo '<td>' . $row['supervisor_verification'] . '</td>';
                echo '<td>' . htmlspecialchars($row['task_description']) . '</td>';
                echo '<td>' . htmlspecialchars($row['skills_learned']) . '</td>';
                echo '<td>' . htmlspecialchars($row['verified_by']) . '</td>';
                echo '</tr>';
            }
            
            echo '</table>';
            exit();
            
        } else {
            echo json_encode(['success' => false, 'message' => 'Unsupported export format']);
        }
        
    } catch (Exception $e) {
        error_log("Error in exportAttendance: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}
?>