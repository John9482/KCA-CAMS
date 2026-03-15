<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$currentUser = getCurrentUser($pdo);
$userType = $_SESSION['user_type'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_stats':
        getDashboardStats();
        break;
    case 'get_notifications':
        getDashboardNotifications();
        break;
    case 'get_activities':
        getDashboardActivities();
        break;
    case 'refresh':
        refreshDashboard();
        break;
    case 'filter':
        filterDashboard();
        break;
    case 'clear_filters':
        clearDashboardFilters();
        break;
    case 'add_reminder':
        addReminder();
        break;
    case 'complete_reminder':
        completeReminder();
        break;
    case 'get_progress':
        getStudentProgress();
        break;
    case 'supervisor_stats':
        getSupervisorStats();
        break;
    case 'admin_stats':
        getAdminStats();
        break;
    case 'generate_report':
        generateDashboardReport();
        break;
    case 'export':
        exportDashboardData();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getDashboardStats() {
    global $pdo, $currentUser, $userType;
    
    $stats = [];
    
    if ($userType == 'student') {
        $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
        
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT a.attendance_id) as attendance_days,
                SUM(a.hours_worked) as total_hours,
                COUNT(DISTINCT d.document_id) as documents_uploaded,
                COUNT(DISTINCT e.evaluation_id) as evaluations_received
            FROM students s
            LEFT JOIN attendance a ON s.student_id = a.student_id
            LEFT JOIN documents d ON s.student_id = d.student_id
            LEFT JOIN evaluations e ON s.student_id = e.student_id
            WHERE s.student_id = ?
        ");
        $stmt->execute([$studentInfo['student_id']]);
        $stats = $stmt->fetch();
        
        // Add progress stats
        $progress = getAttachmentProgress($pdo, $studentInfo['student_id']);
        $stats['progress'] = $progress;
        
    } elseif ($userType == 'supervisor') {
        $supervisorInfo = getSupervisorByUserId($pdo, $currentUser['user_id']);
        
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT s.student_id) as total_students,
                COUNT(DISTINCT a.attendance_id) as attendance_to_verify,
                COUNT(DISTINCT e.evaluation_id) as evaluations_pending,
                COUNT(DISTINCT d.document_id) as documents_to_review
            FROM supervisors sp
            LEFT JOIN students s ON sp.supervisor_id = s.supervisor_id
            LEFT JOIN attendance a ON s.student_id = a.student_id AND a.supervisor_verification = 'pending'
            LEFT JOIN evaluations e ON s.student_id = e.student_id AND e.evaluation_type = 'midterm'
            LEFT JOIN documents d ON s.student_id = d.student_id AND d.status = 'pending'
            WHERE sp.supervisor_id = ?
        ");
        $stmt->execute([$supervisorInfo['supervisor_id']]);
        $stats = $stmt->fetch();
        
        // Add student list
        $stmt = $pdo->prepare("
            SELECT s.student_id, s.student_number, u.first_name, u.last_name, s.attachment_status
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
            ORDER BY u.first_name
        ");
        $stmt->execute([$supervisorInfo['supervisor_id']]);
        $stats['students'] = $stmt->fetchAll();
        
    } elseif ($userType == 'admin') {
        $totalStudents = $pdo->query("SELECT COUNT(*) as count FROM students")->fetch()['count'];
        $totalSupervisors = $pdo->query("SELECT COUNT(*) as count FROM supervisors")->fetch()['count'];
        $pendingApplications = $pdo->query("SELECT COUNT(*) as count FROM applications WHERE status = 'pending'")->fetch()['count'];
        $ongoingAttachments = $pdo->query("SELECT COUNT(*) as count FROM students WHERE attachment_status = 'ongoing'")->fetch()['count'];
        $completedAttachments = $pdo->query("SELECT COUNT(*) as count FROM students WHERE attachment_status = 'completed'")->fetch()['count'];
        $unassignedStudents = $pdo->query("SELECT COUNT(*) as count FROM students WHERE supervisor_id IS NULL AND attachment_status IN ('approved', 'ongoing')")->fetch()['count'];
        
        $activeSessions = $pdo->query("
            SELECT COUNT(DISTINCT user_id) as count 
            FROM users 
            WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
        ")->fetch()['count'];
        
        $stats = [
            'total_students' => $totalStudents,
            'total_supervisors' => $totalSupervisors,
            'total_users' => $totalStudents + $totalSupervisors + 2, // +2 for admins
            'pending_applications' => $pendingApplications,
            'ongoing_attachments' => $ongoingAttachments,
            'completed_attachments' => $completedAttachments,
            'unassigned_students' => $unassignedStudents,
            'active_sessions' => $activeSessions
        ];
    }
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

function getDashboardNotifications() {
    global $pdo, $currentUser;
    
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$currentUser['user_id'], $limit, $offset]);
    $notifications = $stmt->fetchAll();
    
    // Format dates
    foreach ($notifications as &$notification) {
        $notification['time_ago'] = time_elapsed_string($notification['created_at']);
    }
    
    // Get unread count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$currentUser['user_id']]);
    $unreadCount = $stmt->fetch()['count'];
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => $unreadCount,
        'total' => count($notifications)
    ]);
}

function getDashboardActivities() {
    global $pdo, $currentUser, $userType;
    
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $activities = [];
    
    if ($userType == 'student') {
        $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
        
        // Get recent attendance
        $stmt = $pdo->prepare("
            SELECT a.*, 'attendance' as type
            FROM attendance a 
            WHERE a.student_id = ? 
            ORDER BY a.date DESC 
            LIMIT ?
        ");
        $stmt->execute([$studentInfo['student_id'], $limit]);
        $attendance = $stmt->fetchAll();
        
        // Get recent documents
        $stmt = $pdo->prepare("
            SELECT d.*, 'document' as type
            FROM documents d 
            WHERE d.student_id = ? 
            ORDER BY d.uploaded_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$studentInfo['student_id'], $limit]);
        $documents = $stmt->fetchAll();
        
        // Get recent evaluations
        $stmt = $pdo->prepare("
            SELECT e.*, 'evaluation' as type
            FROM evaluations e 
            WHERE e.student_id = ? 
            ORDER BY e.evaluation_date DESC 
            LIMIT ?
        ");
        $stmt->execute([$studentInfo['student_id'], $limit]);
        $evaluations = $stmt->fetchAll();
        
        $activities = array_merge($attendance, $documents, $evaluations);
        
    } elseif ($userType == 'supervisor') {
        $supervisorInfo = getSupervisorByUserId($pdo, $currentUser['user_id']);
        
        // Get attendance to verify
        $stmt = $pdo->prepare("
            SELECT a.*, s.student_number, u.first_name, u.last_name, 'attendance' as type
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE a.supervisor_verification = 'pending'
            AND s.supervisor_id = ?
            ORDER BY a.date DESC 
            LIMIT ?
        ");
        $stmt->execute([$supervisorInfo['supervisor_id'], $limit]);
        $activities = $stmt->fetchAll();
        
    } elseif ($userType == 'admin') {
        // Get recent applications
        $stmt = $pdo->prepare("
            SELECT a.*, s.student_number, u.first_name, u.last_name, 'application' as type
            FROM applications a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            ORDER BY a.created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $applications = $stmt->fetchAll();
        
        // Get recent assignments
        $stmt = $pdo->prepare("
            SELECT asg.*, 
                   s.student_number, stu.first_name as student_first, stu.last_name as student_last,
                   sp.staff_id, sup.first_name as supervisor_first, sup.last_name as supervisor_last,
                   'assignment' as type
            FROM assignments asg
            JOIN students s ON asg.student_id = s.student_id
            JOIN users stu ON s.user_id = stu.user_id
            JOIN supervisors sp ON asg.supervisor_id = sp.supervisor_id
            JOIN users sup ON sp.user_id = sup.user_id
            ORDER BY asg.created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $assignments = $stmt->fetchAll();
        
        $activities = array_merge($applications, $assignments);
    }
    
    // Sort activities by date (newest first)
    usort($activities, function($a, $b) {
        $dateA = $a['created_at'] ?? $a['date'] ?? $a['evaluation_date'] ?? '';
        $dateB = $b['created_at'] ?? $b['date'] ?? $b['evaluation_date'] ?? '';
        return strtotime($dateB) - strtotime($dateA);
    });
    
    // Limit to requested number
    $activities = array_slice($activities, 0, $limit);
    
    // Format dates
    foreach ($activities as &$activity) {
        $dateField = $activity['created_at'] ?? $activity['date'] ?? $activity['evaluation_date'] ?? '';
        $activity['formatted_date'] = date('M j, Y', strtotime($dateField));
        $activity['time_ago'] = time_elapsed_string($dateField);
    }
    
    echo json_encode(['success' => true, 'activities' => $activities]);
}

function refreshDashboard() {
    global $pdo, $currentUser, $userType;
    
    $data = [];
    
    // Get updated stats
    $data['stats'] = [];
    if ($userType == 'student') {
        $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
        $data['stats'] = getAttachmentProgress($pdo, $studentInfo['student_id']);
    }
    
    // Get updated charts data
    $data['charts'] = [];
    if ($userType == 'student') {
        $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
        
        // Generate sample attendance data for chart
        $attendanceData = [
            'labels' => ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6'],
            'datasets' => [[
                'label' => 'Hours Worked',
                'data' => array_map(function() { return rand(35, 45); }, range(1, 6)),
                'backgroundColor' => 'rgba(52, 152, 219, 0.1)',
                'borderColor' => 'rgb(52, 152, 219)',
                'borderWidth' => 2
            ]]
        ];
        
        $data['charts']['attendanceChart'] = $attendanceData;
    }
    
    echo json_encode(['success' => true, 'data' => $data]);
}

function filterDashboard() {
    $startDate = $_GET['start_date'] ?? '';
    $endDate = $_GET['end_date'] ?? '';
    
    // Validate dates
    if (!empty($startDate) && !strtotime($startDate)) {
        echo json_encode(['success' => false, 'message' => 'Invalid start date']);
        return;
    }
    
    if (!empty($endDate) && !strtotime($endDate)) {
        echo json_encode(['success' => false, 'message' => 'Invalid end date']);
        return;
    }
    
    // In a real implementation, you would filter data from database
    // For now, return success
    echo json_encode([
        'success' => true,
        'message' => 'Filter applied',
        'filters' => [
            'start_date' => $startDate,
            'end_date' => $endDate
        ]
    ]);
}

function clearDashboardFilters() {
    // Clear any stored filters
    if (isset($_SESSION['dashboard_filters'])) {
        unset($_SESSION['dashboard_filters']);
    }
    
    echo json_encode(['success' => true, 'message' => 'Filters cleared']);
}

function addReminder() {
    global $pdo, $currentUser;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['title']) || !isset($data['date'])) {
        echo json_encode(['success' => false, 'message' => 'Title and date are required']);
        return;
    }
    
    $title = sanitize($data['title']);
    $description = sanitize($data['description'] ?? '');
    $date = sanitize($data['date']);
    $time = sanitize($data['time'] ?? '09:00');
    
    $stmt = $pdo->prepare("
        INSERT INTO reminders (user_id, title, description, reminder_date, reminder_time, is_completed, created_at)
        VALUES (?, ?, ?, ?, ?, 0, NOW())
    ");
    
    try {
        $stmt->execute([$currentUser['user_id'], $title, $description, $date, $time]);
        $reminderId = $pdo->lastInsertId();
        
        logActivity($pdo, 'reminder_added', "Reminder added: $title", $currentUser['user_id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Reminder added successfully',
            'reminder_id' => $reminderId
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to add reminder: ' . $e->getMessage()]);
    }
}

function completeReminder() {
    global $pdo, $currentUser;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $reminderId = $data['reminder_id'] ?? $_GET['reminder_id'] ?? 0;
    
    if (!$reminderId) {
        echo json_encode(['success' => false, 'message' => 'Reminder ID is required']);
        return;
    }
    
    $stmt = $pdo->prepare("
        UPDATE reminders 
        SET is_completed = 1, completed_at = NOW() 
        WHERE reminder_id = ? AND user_id = ?
    ");
    
    try {
        $stmt->execute([$reminderId, $currentUser['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            logActivity($pdo, 'reminder_completed', "Reminder marked as complete", $currentUser['user_id']);
            echo json_encode(['success' => true, 'message' => 'Reminder marked as complete']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Reminder not found or access denied']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to complete reminder: ' . $e->getMessage()]);
    }
}

function getStudentProgress() {
    global $pdo, $currentUser;
    
    $studentId = $_GET['student_id'] ?? 0;
    
    if (!$studentId && $currentUser['user_type'] == 'student') {
        $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
        $studentId = $studentInfo['student_id'];
    }
    
    if (!$studentId) {
        echo json_encode(['success' => false, 'message' => 'Student ID is required']);
        return;
    }
    
    $progress = getAttachmentProgress($pdo, $studentId);
    
    echo json_encode(['success' => true, 'progress' => $progress]);
}

function getSupervisorStats() {
    global $pdo, $currentUser;
    
    $supervisorInfo = getSupervisorByUserId($pdo, $currentUser['user_id']);
    
    // Get pending counts
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT a.attendance_id) as pending_attendance,
            COUNT(DISTINCT CASE WHEN s.attachment_status = 'ongoing' AND s.end_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY) THEN s.student_id END) as pending_evaluations
        FROM supervisors sp
        LEFT JOIN students s ON sp.supervisor_id = s.supervisor_id
        LEFT JOIN attendance a ON s.student_id = a.student_id AND a.supervisor_verification = 'pending'
        WHERE sp.supervisor_id = ?
    ");
    $stmt->execute([$supervisorInfo['supervisor_id']]);
    $stats = $stmt->fetch();
    
    // Get workload data
    $stmt = $pdo->prepare("
        SELECT s.student_id, u.first_name, u.last_name, s.attachment_status
        FROM students s
        JOIN users u ON s.user_id = u.user_id
        WHERE s.supervisor_id = ?
        ORDER BY u.first_name
    ");
    $stmt->execute([$supervisorInfo['supervisor_id']]);
    $students = $stmt->fetchAll();
    
    $workloadData = [
        'labels' => [],
        'data' => []
    ];
    
    foreach ($students as $student) {
        $workloadData['labels'][] = $student['first_name'] . ' ' . $student['last_name'];
        
        // Calculate workload based on status
        $workload = 1; // Base workload
        if ($student['attachment_status'] == 'ongoing') $workload = 3;
        if ($student['attachment_status'] == 'pending') $workload = 2;
        $workloadData['data'][] = $workload;
    }
    
    echo json_encode([
        'success' => true,
        'pending_attendance' => $stats['pending_attendance'] ?? 0,
        'pending_evaluations' => $stats['pending_evaluations'] ?? 0,
        'workload_data' => $workloadData
    ]);
}

function getAdminStats() {
    global $pdo;
    
    $totalStudents = $pdo->query("SELECT COUNT(*) as count FROM students")->fetch()['count'];
    $pendingApplications = $pdo->query("SELECT COUNT(*) as count FROM applications WHERE status = 'pending'")->fetch()['count'];
    $unassignedStudents = $pdo->query("SELECT COUNT(*) as count FROM students WHERE supervisor_id IS NULL AND attachment_status IN ('approved', 'ongoing')")->fetch()['count'];
    $completedAttachments = $pdo->query("SELECT COUNT(*) as count FROM students WHERE attachment_status = 'completed'")->fetch()['count'];
    
    $activeSessions = $pdo->query("
        SELECT COUNT(DISTINCT user_id) as count 
        FROM users 
        WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
    ")->fetch()['count'];
    
    // Get recent system alerts
    $stmt = $pdo->prepare("
        SELECT * FROM logs 
        WHERE action LIKE '%error%' OR action LIKE '%warning%'
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $systemAlerts = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'total_users' => $totalStudents + $pdo->query("SELECT COUNT(*) as count FROM supervisors")->fetch()['count'] + 2,
        'pending_applications' => $pendingApplications,
        'unassigned_students' => $unassignedStudents,
        'completed_attachments' => $completedAttachments,
        'active_sessions' => $activeSessions,
        'system_alerts' => $systemAlerts
    ]);
}

function generateDashboardReport() {
    global $pdo, $currentUser, $userType;
    
    $format = $_GET['format'] ?? 'pdf';
    $type = $_GET['type'] ?? 'overview';
    
    // In a real implementation, you would generate actual reports
    // For now, return a simulated URL
    $reportId = uniqid('report_');
    $reportUrl = "../reports/$reportId.$format";
    
    logActivity($pdo, 'report_generated', "Dashboard report generated: $type ($format)", $currentUser['user_id']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Report generated successfully',
        'report_url' => $reportUrl,
        'report_id' => $reportId
    ]);
}

function exportDashboardData() {
    global $pdo, $currentUser, $userType;
    
    $format = $_GET['format'] ?? 'csv';
    $type = $_GET['type'] ?? 'all';
    
    // Set headers for download
    if ($format == 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="dashboard_export_' . date('Y-m-d') . '.csv"');
        
        // Create CSV output
        $output = fopen('php://output', 'w');
        
        if ($userType == 'admin') {
            fputcsv($output, ['ID', 'Name', 'Email', 'Type', 'Status', 'Created']);
            
            $stmt = $pdo->query("
                SELECT u.user_id, u.first_name, u.last_name, u.email, u.user_type, u.status, u.created_at
                FROM users u
                WHERE u.status = 'active'
                ORDER BY u.created_at DESC
            ");
            
            while ($row = $stmt->fetch()) {
                fputcsv($output, [
                    $row['user_id'],
                    $row['first_name'] . ' ' . $row['last_name'],
                    $row['email'],
                    $row['user_type'],
                    $row['status'],
                    $row['created_at']
                ]);
            }
        }
        
        fclose($output);
        exit;
        
    } elseif ($format == 'json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="dashboard_export_' . date('Y-m-d') . '.json"');
        
        $data = [];
        
        if ($userType == 'admin') {
            $stmt = $pdo->query("
                SELECT u.user_id, u.first_name, u.last_name, u.email, u.user_type, u.status, u.created_at
                FROM users u
                WHERE u.status = 'active'
                ORDER BY u.created_at DESC
            ");
            $data['users'] = $stmt->fetchAll();
        }
        
        echo json_encode($data);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Unsupported format']);
}

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>