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

// Set page title
$pageTitle = "Supervisor Dashboard";

// Get supervisor statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT s.student_id) as total_students,
        COUNT(DISTINCT CASE WHEN a.supervisor_verification = 'pending' THEN a.attendance_id END) as pending_attendance,
        COUNT(DISTINCT CASE WHEN s.attachment_status = 'ongoing' AND e.evaluation_id IS NULL THEN s.student_id END) as pending_evaluations,
        COUNT(DISTINCT CASE WHEN d.status = 'pending' THEN d.document_id END) as pending_documents,
        (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0) as unread_messages
    FROM supervisors sp
    LEFT JOIN students s ON sp.supervisor_id = s.supervisor_id
    LEFT JOIN attendance a ON s.student_id = a.student_id
    LEFT JOIN evaluations e ON s.student_id = e.student_id AND e.evaluation_type = 'final'
    LEFT JOIN documents d ON s.student_id = d.student_id
    WHERE sp.supervisor_id = ?
");
$stmt->execute([$currentUser['user_id'], $supervisorInfo['supervisor_id']]);
$stats = $stmt->fetch();

// Get assigned students with their latest info
$stmt = $pdo->prepare("
    SELECT 
        s.*, 
        u.first_name, 
        u.last_name, 
        u.email, 
        u.phone,
        u.profile_image,
        a.organization_name,
        a.status as application_status,
        (SELECT COUNT(*) FROM attendance WHERE student_id = s.student_id AND supervisor_verification = 'pending') as pending_attendance_count,
        (SELECT COUNT(*) FROM documents WHERE student_id = s.student_id AND status = 'pending') as pending_docs_count,
        (SELECT MAX(evaluation_date) FROM evaluations WHERE student_id = s.student_id) as last_evaluation_date,
        (SELECT grade FROM evaluations WHERE student_id = s.student_id ORDER BY evaluation_date DESC LIMIT 1) as last_grade
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    LEFT JOIN applications a ON s.student_id = a.student_id
    WHERE s.supervisor_id = ?
    ORDER BY 
        CASE 
            WHEN s.attachment_status = 'ongoing' THEN 1
            WHEN s.attachment_status = 'approved' THEN 2
            ELSE 3
        END,
        u.first_name
");
$stmt->execute([$supervisorInfo['supervisor_id']]);
$assignedStudents = $stmt->fetchAll();

// Get pending attendance for quick verification
$stmt = $pdo->prepare("
    SELECT 
        a.*,
        s.student_id,
        u.first_name,
        u.last_name,
        u.profile_image
    FROM attendance a
    JOIN students s ON a.student_id = s.student_id
    JOIN users u ON s.user_id = u.user_id
    WHERE a.supervisor_verification = 'pending'
    AND s.supervisor_id = ?
    ORDER BY a.date DESC, a.created_at DESC
    LIMIT 10
");
$stmt->execute([$supervisorInfo['supervisor_id']]);
$pendingAttendance = $stmt->fetchAll();

// Get upcoming deadlines
$stmt = $pdo->prepare("
    SELECT 
        s.student_id,
        u.first_name,
        u.last_name,
        s.end_date,
        DATEDIFF(s.end_date, CURDATE()) as days_remaining,
        CASE 
            WHEN DATEDIFF(s.end_date, CURDATE()) <= 7 THEN 'urgent'
            WHEN DATEDIFF(s.end_date, CURDATE()) <= 14 THEN 'warning'
            ELSE 'normal'
        END as priority
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    WHERE s.supervisor_id = ?
    AND s.attachment_status = 'ongoing'
    AND s.end_date IS NOT NULL
    AND s.end_date >= CURDATE()
    ORDER BY s.end_date ASC
    LIMIT 5
");
$stmt->execute([$supervisorInfo['supervisor_id']]);
$upcomingDeadlines = $stmt->fetchAll();

// Get recent evaluations
$stmt = $pdo->prepare("
    SELECT 
        e.*,
        u.first_name,
        u.last_name
    FROM evaluations e
    JOIN students s ON e.student_id = s.student_id
    JOIN users u ON s.user_id = u.user_id
    WHERE e.supervisor_id = ?
    ORDER BY e.evaluation_date DESC
    LIMIT 5
");
$stmt->execute([$supervisorInfo['supervisor_id']]);
$recentEvaluations = $stmt->fetchAll();

// Get evaluation statistics for chart
$stmt = $pdo->prepare("
    SELECT 
        e.grade,
        COUNT(*) as count
    FROM evaluations e
    WHERE e.supervisor_id = ?
    GROUP BY e.grade
    ORDER BY e.grade
");
$stmt->execute([$supervisorInfo['supervisor_id']]);
$gradeStats = $stmt->fetchAll();

$gradeLabels = [];
$gradeData = [];
$gradeColors = [
    'A' => '#27ae60',
    'B' => '#3498db',
    'C' => '#f39c12',
    'D' => '#e67e22',
    'F' => '#e74c3c'
];

foreach ($gradeStats as $stat) {
    $gradeLabels[] = $stat['grade'];
    $gradeData[] = $stat['count'];
}

// Get recent messages
$stmt = $pdo->prepare("
    SELECT 
        m.*,
        sender.first_name as sender_first,
        sender.last_name as sender_last,
        sender.user_type as sender_type,
        receiver.first_name as receiver_first,
        receiver.last_name as receiver_last
    FROM messages m
    JOIN users sender ON m.sender_id = sender.user_id
    JOIN users receiver ON m.receiver_id = receiver.user_id
    WHERE m.sender_id = ? OR m.receiver_id = ?
    ORDER BY m.created_at DESC
    LIMIT 5
");
$stmt->execute([$currentUser['user_id'], $currentUser['user_id']]);
$recentMessages = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid px-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1" style="color: var(--primary-color);">
                <i class="fas fa-chalkboard-teacher me-2" style="color: var(--accent-color);"></i>
                Welcome, <?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?>
            </h2>
            <p class="text-muted mb-0">
                <i class="fas fa-id-card me-1"></i> Staff ID: <?php echo htmlspecialchars($supervisorInfo['staff_id']); ?> | 
                <i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($supervisorInfo['department']); ?>
                <?php if ($supervisorInfo['designation']): ?>
                    | <i class="fas fa-briefcase me-1"></i> <?php echo htmlspecialchars($supervisorInfo['designation']); ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="btn-group">
            <a href="students.php" class="btn btn-outline-primary">
                <i class="fas fa-users me-1"></i> My Students
            </a>
            <a href="attendance.php" class="btn btn-outline-warning">
                <i class="fas fa-calendar-check me-1"></i> Attendance
            </a>
            <a href="evaluations.php" class="btn btn-outline-danger">
                <i class="fas fa-star me-1"></i> Evaluations
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #2c3e50, #34495e);">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number mb-0"><?php echo $stats['total_students'] ?? 0; ?></h5>
                            <p class="stat-label mb-0">Total Students</p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: <?php echo min(($stats['total_students'] / $supervisorInfo['max_students']) * 100, 100); ?>%"></div>
                        </div>
                        <small class="text-muted mt-1 d-block">
                            <?php echo $stats['total_students']; ?>/<?php echo $supervisorInfo['max_students']; ?> capacity
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number mb-0"><?php echo $stats['pending_attendance'] ?? 0; ?></h5>
                            <p class="stat-label mb-0">Pending Attendance</p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="attendance.php?filter=pending" class="text-warning text-decoration-none small">
                            <i class="fas fa-arrow-right me-1"></i> Verify now
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number mb-0"><?php echo $stats['pending_evaluations'] ?? 0; ?></h5>
                            <p class="stat-label mb-0">Pending Evaluations</p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="evaluations.php?filter=pending" class="text-danger text-decoration-none small">
                            <i class="fas fa-arrow-right me-1"></i> Complete now
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number mb-0"><?php echo $stats['unread_messages'] ?? 0; ?></h5>
                            <p class="stat-label mb-0">Unread Messages</p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="communication.php" class="text-info text-decoration-none small">
                            <i class="fas fa-arrow-right me-1"></i> View messages
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Grade Distribution Chart -->
            <div class="card mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2" style="color: var(--accent-color);"></i>
                        Grade Distribution
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="gradeChart" height="300"></canvas>
                </div>
            </div>

            <!-- Assigned Students -->
            <div class="card">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2" style="color: var(--accent-color);"></i>
                        My Students
                    </h5>
                    <a href="students.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($assignedStudents)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users-slash fa-4x text-muted mb-3"></i>
                            <h6 class="text-muted">No students assigned yet</h6>
                            <p class="text-muted small">Students will appear here once assigned by administrator</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student</th>
                                        <th>Status</th>
                                        <th>Progress</th>
                                        <th>Last Active</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($assignedStudents, 0, 5) as $student): ?>
                                        <?php
                                        $progress = getAttachmentProgress($pdo, $student['student_id']);
                                        $progressClass = $progress['completion'] >= 75 ? 'success' : 
                                                       ($progress['completion'] >= 50 ? 'info' : 
                                                       ($progress['completion'] >= 25 ? 'warning' : 'danger'));
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($student['profile_image'] && $student['profile_image'] != 'default.png'): ?>
                                                        <img src="../assets/uploads/profiles/<?php echo $student['profile_image']; ?>" 
                                                             alt="<?php echo htmlspecialchars($student['first_name']); ?>"
                                                             class="rounded-circle me-2" width="40" height="40">
                                                    <?php else: ?>
                                                        <div class="avatar-circle me-2" 
                                                             style="background: linear-gradient(135deg, #2c3e50, #34495e); color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                                            <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h6>
                                                        <small class="text-muted"><?php echo htmlspecialchars($student['email']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $student['attachment_status'] == 'ongoing' ? 'success' : 
                                                        ($student['attachment_status'] == 'approved' ? 'primary' : 
                                                        ($student['attachment_status'] == 'completed' ? 'secondary' : 'warning')); 
                                                ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $student['attachment_status'])); ?>
                                                </span>
                                                <?php if ($student['pending_attendance_count'] > 0): ?>
                                                    <span class="badge bg-warning text-dark ms-1" title="Pending attendance">
                                                        <i class="fas fa-clock"></i> <?php echo $student['pending_attendance_count']; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="progress flex-grow-1 me-2" style="height: 5px;">
                                                        <div class="progress-bar bg-<?php echo $progressClass; ?>" 
                                                             style="width: <?php echo $progress['completion']; ?>%"></div>
                                                    </div>
                                                    <small class="text-<?php echo $progressClass; ?>">
                                                        <?php echo round($progress['completion']); ?>%
                                                    </small>
                                                </div>
                                                <?php if ($student['last_grade']): ?>
                                                    <small class="text-muted">Last Grade: <?php echo $student['last_grade']; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php 
                                                    if ($student['last_evaluation_date']) {
                                                        echo time_ago($student['last_evaluation_date']);
                                                    } else {
                                                        echo 'No activity';
                                                    }
                                                    ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="students.php?action=view&id=<?php echo $student['student_id']; ?>" 
                                                       class="btn btn-outline-primary" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="evaluations.php?student_id=<?php echo $student['student_id']; ?>" 
                                                       class="btn btn-outline-danger" title="Evaluate">
                                                        <i class="fas fa-star"></i>
                                                    </a>
                                                    <a href="communication.php?student_id=<?php echo $student['student_id']; ?>" 
                                                       class="btn btn-outline-info" title="Send Message">
                                                        <i class="fas fa-comment"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($assignedStudents) > 5): ?>
                            <div class="card-footer text-center py-3 bg-white">
                                <a href="students.php" class="text-decoration-none">
                                    View all <?php echo count($assignedStudents); ?> students <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Supervisor Info Card -->
            <div class="card mb-4">
                <div class="card-body text-center">
                    <?php if ($currentUser['profile_image'] && $currentUser['profile_image'] != 'default.png'): ?>
                        <img src="../assets/uploads/profiles/<?php echo $currentUser['profile_image']; ?>" 
                             alt="<?php echo htmlspecialchars($currentUser['first_name']); ?>"
                             class="rounded-circle mb-3" width="100" height="100" style="border: 3px solid var(--border-color);">
                    <?php else: ?>
                        <div class="avatar-circle mx-auto mb-3" 
                             style="width: 100px; height: 100px; background: linear-gradient(135deg, #2c3e50, #34495e); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: bold;">
                            <?php echo strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <h5 class="mb-1"><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></h5>
                    <p class="text-muted mb-2">
                        <i class="fas fa-id-card me-1"></i> <?php echo htmlspecialchars($supervisorInfo['staff_id']); ?><br>
                        <i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($supervisorInfo['department']); ?>
                    </p>
                    
                    <div class="d-grid gap-2">
                        <a href="profile.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-user-edit me-1"></i> Edit Profile
                        </a>
                    </div>
                </div>
            </div>

            <!-- Upcoming Deadlines -->
            <div class="card mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-calendar-alt me-2" style="color: var(--accent-color);"></i>
                        Upcoming Deadlines
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($upcomingDeadlines)): ?>
                        <p class="text-muted text-center mb-0">No upcoming deadlines</p>
                    <?php else: ?>
                        <div class="deadline-list">
                            <?php foreach ($upcomingDeadlines as $deadline): ?>
                                <div class="deadline-item mb-3 p-3 border rounded" style="border-left: 4px solid <?php 
                                    echo $deadline['priority'] == 'urgent' ? '#e74c3c' : 
                                        ($deadline['priority'] == 'warning' ? '#f39c12' : '#3498db'); ?>;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($deadline['first_name'] . ' ' . $deadline['last_name']); ?></h6>
                                            <p class="mb-1 small text-muted">
                                                <i class="fas fa-calendar me-1"></i> 
                                                <?php echo date('M j, Y', strtotime($deadline['end_date'])); ?>
                                            </p>
                                        </div>
                                        <span class="badge bg-<?php 
                                            echo $deadline['priority'] == 'urgent' ? 'danger' : 
                                                ($deadline['priority'] == 'warning' ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo $deadline['days_remaining']; ?> days left
                                        </span>
                                    </div>
                                    <a href="evaluations.php?student_id=<?php echo $deadline['student_id']; ?>" 
                                       class="btn btn-sm btn-outline-danger w-100 mt-2">
                                        <i class="fas fa-star me-1"></i> Submit Evaluation
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Evaluations -->
            <div class="card mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-star me-2" style="color: var(--accent-color);"></i>
                        Recent Evaluations
                    </h5>
                    <a href="evaluations.php" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentEvaluations)): ?>
                        <div class="text-center py-4">
                            <p class="text-muted mb-0">No evaluations yet</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentEvaluations as $eval): ?>
                                <a href="evaluations.php?view=<?php echo $eval['evaluation_id']; ?>" 
                                   class="list-group-item list-group-item-action">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($eval['first_name'] . ' ' . $eval['last_name']); ?></h6>
                                            <p class="mb-1 small">
                                                <i class="fas fa-calendar me-1"></i> <?php echo date('M j, Y', strtotime($eval['evaluation_date'])); ?>
                                                <br>
                                                <span class="badge bg-<?php 
                                                    echo $eval['grade'] == 'A' ? 'success' : 
                                                        ($eval['grade'] == 'B' ? 'info' : 
                                                        ($eval['grade'] == 'C' ? 'warning' : 'danger')); 
                                                ?>">
                                                    Grade: <?php echo $eval['grade']; ?> (<?php echo $eval['total_score']; ?>%)
                                                </span>
                                            </p>
                                        </div>
                                        <i class="fas fa-chevron-right text-muted"></i>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stat-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(44, 62, 80, 0.05);
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(44, 62, 80, 0.1);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-color);
}

.stat-label {
    color: var(--text-secondary);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.avatar-circle {
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(44, 62, 80, 0.05);
}

.card-header {
    border-bottom: 1px solid var(--border-color);
    background-color: white;
}

.progress {
    background-color: #e9ecef;
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
}

.badge {
    font-weight: 500;
    padding: 5px 10px;
}

.list-group-item {
    border-left: none;
    border-right: none;
    border-color: var(--border-color);
}

.list-group-item:first-child {
    border-top: none;
}

.list-group-item:last-child {
    border-bottom: none;
}

.btn-outline-primary {
    color: var(--primary-color);
    border-color: var(--primary-color);
}

.btn-outline-primary:hover {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
}

.btn-outline-danger {
    color: var(--danger-color);
    border-color: var(--danger-color);
}

.btn-outline-danger:hover {
    background-color: var(--danger-color);
    border-color: var(--danger-color);
    color: white;
}

.btn-outline-warning {
    color: var(--warning-color);
    border-color: var(--warning-color);
}

.btn-outline-warning:hover {
    background-color: var(--warning-color);
    border-color: var(--warning-color);
    color: white;
}

.btn-outline-info {
    color: var(--info-color);
    border-color: var(--info-color);
}

.btn-outline-info:hover {
    background-color: var(--info-color);
    border-color: var(--info-color);
    color: white;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize grade distribution chart
    const ctx = document.getElementById('gradeChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($gradeLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($gradeData); ?>,
                backgroundColor: [
                    '#27ae60', // A - Green
                    '#3498db', // B - Blue
                    '#f39c12', // C - Orange
                    '#e67e22', // D - Dark Orange
                    '#e74c3c'  // F - Red
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '60%'
        }
    });
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php include '../includes/footer.php'; ?>