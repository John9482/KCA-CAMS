<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || $_SESSION['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

// Get current user and student data
$currentUser = getCurrentUser($pdo);
$studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);

// If student doesn't exist in students table, create entry
if (!$studentInfo) {
    $studentNumber = 'STU' . str_pad($currentUser['user_id'], 6, '0', STR_PAD_LEFT);
    $stmt = $pdo->prepare("INSERT INTO students (user_id, student_number, attachment_status) VALUES (?, ?, 'not_applied')");
    $stmt->execute([$currentUser['user_id'], $studentNumber]);
    $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
}

$studentId = $studentInfo['student_id'];

// Get student statistics
$stats = getStudentDashboardStats($pdo, $studentId);

// Get recent activities
$activities = getStudentRecentActivities($pdo, $studentId);

// Get upcoming deadlines
$deadlines = getStudentUpcomingDeadlines($pdo, $studentId);

// Get supervisor info if assigned
$supervisorInfo = null;
if ($studentInfo['supervisor_id']) {
    $supervisorInfo = getSupervisorInfo($pdo, $studentInfo['supervisor_id']);
}

// Get application status
$applicationStatus = getLatestApplicationStatus($pdo, $studentId);

// Get attendance summary
$attendanceSummary = getAttendanceSummary($pdo, $studentId);

// Get document status
$documentStatus = getDocumentStatus($pdo, $studentId);

// Get progress
$progress = getAttachmentProgress($pdo, $studentId);

// Calculate days remaining if attachment is ongoing
$daysRemaining = 0;
$totalDays = 0;
$daysElapsed = 0;
$attachmentProgress = 0;

if ($studentInfo['start_date'] && $studentInfo['end_date'] && $studentInfo['attachment_status'] == 'ongoing') {
    $start = new DateTime($studentInfo['start_date']);
    $end = new DateTime($studentInfo['end_date']);
    $today = new DateTime();
    
    $totalDays = $start->diff($end)->days;
    $daysElapsed = $start->diff($today)->days;
    $daysRemaining = $today->diff($end)->days;
    
    if ($daysElapsed > $totalDays) {
        $daysElapsed = $totalDays;
        $daysRemaining = 0;
    }
    
    $attachmentProgress = $totalDays > 0 ? round(($daysElapsed / $totalDays) * 100) : 0;
}

// Get evaluation scores for mini chart
$evaluations = getStudentEvaluations($pdo, $studentId);
$evalDates = [];
$evalScores = [];

foreach ($evaluations as $eval) {
    $evalDates[] = date('M d', strtotime($eval['evaluation_date']));
    $evalScores[] = $eval['total_score'];
}

// Set page title
$pageTitle = "Student Dashboard";
$breadcrumb = ['Dashboard'];

// Include header
include '../includes/header.php';
?>

<div class="container-fluid px-4">
    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Welcome Section with Status -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="welcome-card p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between">
                    <div class="d-flex align-items-center mb-3 mb-md-0">
                        <div class="welcome-icon me-3">
                            <i class="fas fa-user-graduate fa-3x"></i>
                        </div>
                        <div>
                            <h2 class="mb-1">Welcome back, <?php echo htmlspecialchars($currentUser['first_name']); ?>! 👋</h2>
                            <p class="text-muted mb-0">Student ID: <?php echo htmlspecialchars($studentInfo['student_number']); ?></p>
                        </div>
                    </div>
                    <div class="status-badge">
                        <?php if ($studentInfo['attachment_status'] == 'not_applied'): ?>
                            <a href="apply.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-file-signature me-2"></i>Apply for Attachment
                            </a>
                        <?php elseif ($studentInfo['attachment_status'] == 'pending'): ?>
                            <span class="badge bg-warning p-3" style="font-size: 1.1rem;">
                                <i class="fas fa-clock me-2"></i>Application Under Review
                            </span>
                        <?php elseif ($studentInfo['attachment_status'] == 'approved'): ?>
                            <span class="badge bg-success p-3" style="font-size: 1.1rem;">
                                <i class="fas fa-check-circle me-2"></i>Application Approved
                            </span>
                        <?php elseif ($studentInfo['attachment_status'] == 'ongoing'): ?>
                            <span class="badge bg-primary p-3" style="font-size: 1.1rem;">
                                <i class="fas fa-play-circle me-2"></i>Attachment Ongoing
                            </span>
                        <?php elseif ($studentInfo['attachment_status'] == 'completed'): ?>
                            <span class="badge bg-info p-3" style="font-size: 1.1rem;">
                                <i class="fas fa-flag-checkered me-2"></i>Attachment Completed
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards Row -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-card-inner">
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['total_attendance_days']; ?></h3>
                        <p class="stat-label">Days Attended</p>
                        <div class="stat-progress">
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo min($stats['attendance_percentage'], 100); ?>%"></div>
                            </div>
                            <small class="text-muted"><?php echo $stats['attendance_percentage']; ?>% of target</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-card-inner">
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #27ae60, #229954);">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['documents_submitted']; ?></h3>
                        <p class="stat-label">Documents Uploaded</p>
                        <div class="stat-progress">
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-success" style="width: <?php echo min(($stats['documents_submitted'] / 6) * 100, 100); ?>%"></div>
                            </div>
                            <small class="text-muted"><?php echo $stats['documents_submitted']; ?>/6 documents</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-card-inner">
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo $stats['evaluations_completed']; ?></h3>
                        <p class="stat-label">Evaluations</p>
                        <div class="stat-progress">
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-warning" style="width: <?php echo ($stats['evaluations_completed'] / 2) * 100; ?>%"></div>
                            </div>
                            <small class="text-muted"><?php echo $stats['evaluations_completed']; ?>/2 completed</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-card-inner">
                    <div class="stat-icon-wrapper" style="background: linear-gradient(135deg, #9b59b6, #8e44ad);">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo round($progress['completion'], 1); ?>%</h3>
                        <p class="stat-label">Overall Progress</p>
                        <div class="stat-progress">
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-purple" style="width: <?php echo $progress['completion']; ?>%"></div>
                            </div>
                            <small class="text-muted">Attachment completion</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Row -->
    <div class="row g-4">
        <!-- Left Column - Main Content -->
        <div class="col-lg-8">
            <!-- Progress Overview Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2" style="color: var(--accent-color);"></i>
                        Attachment Progress Overview
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <!-- Circular Progress for Overall -->
                            <div class="circular-progress-container text-center mb-4">
                                <div class="circular-progress" data-progress="<?php echo $progress['completion']; ?>">
                                    <div class="progress-value"><?php echo round($progress['completion']); ?>%</div>
                                </div>
                                <h6 class="mt-3">Overall Completion</h6>
                                <?php if ($studentInfo['end_date']): ?>
                                    <p class="text-muted small">
                                        <?php echo $daysRemaining > 0 ? "$daysRemaining days remaining" : "Attachment completed"; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <!-- Progress Bars for each category -->
                            <div class="progress-categories">
                                <div class="category-item mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="category-label">
                                            <i class="fas fa-file-signature me-1 text-primary"></i> Application
                                        </span>
                                        <span class="category-percentage"><?php echo $progress['application']; ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-primary" style="width: <?php echo $progress['application']; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="category-item mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="category-label">
                                            <i class="fas fa-file-upload me-1 text-success"></i> Documents
                                        </span>
                                        <span class="category-percentage"><?php echo $progress['documents']; ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $progress['documents']; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="category-item mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="category-label">
                                            <i class="fas fa-clock me-1 text-warning"></i> Attendance
                                        </span>
                                        <span class="category-percentage"><?php echo $progress['attendance']; ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-warning" style="width: <?php echo $progress['attendance']; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="category-item mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="category-label">
                                            <i class="fas fa-star me-1 text-danger"></i> Evaluations
                                        </span>
                                        <span class="category-percentage"><?php echo $progress['evaluations']; ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-danger" style="width: <?php echo $progress['evaluations']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($studentInfo['attachment_status'] == 'ongoing' && $studentInfo['start_date'] && $studentInfo['end_date']): ?>
                        <div class="attachment-timeline mt-4 p-3 bg-light rounded">
                            <div class="row align-items-center">
                                <div class="col-md-4">
                                    <small class="text-muted d-block">Start Date</small>
                                    <strong><?php echo date('M d, Y', strtotime($studentInfo['start_date'])); ?></strong>
                                </div>
                                <div class="col-md-4">
                                    <div class="timeline-progress">
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $attachmentProgress; ?>%"></div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-1">
                                            <small><?php echo $daysElapsed; ?> days elapsed</small>
                                            <small><?php echo $daysRemaining; ?> days left</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <small class="text-muted d-block">End Date</small>
                                    <strong><?php echo date('M d, Y', strtotime($studentInfo['end_date'])); ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-history me-2" style="color: var(--accent-color);"></i>
                        Recent Activities
                    </h5>
                    <a href="activity.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($activities)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                            <p class="text-muted">No recent activities</p>
                        </div>
                    <?php else: ?>
                        <div class="activity-feed">
                            <?php foreach (array_slice($activities, 0, 5) as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon" style="background-color: <?php 
                                        echo $activity['type'] == 'notification' ? '#3498db' : 
                                            ($activity['type'] == 'document' ? '#27ae60' : 
                                            ($activity['type'] == 'attendance' ? '#f39c12' : '#e74c3c')); 
                                    ?>;">
                                        <i class="fas <?php echo $activity['icon']; ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <h6><?php echo htmlspecialchars($activity['title']); ?></h6>
                                        <p class="mb-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo time_ago($activity['created_at']); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column - Sidebar Content -->
        <div class="col-lg-4">
            <!-- Application Status Card -->
            <?php if ($applicationStatus): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-file-alt me-2" style="color: var(--accent-color);"></i>
                            Application Status
                        </h5>
                    </div>
                    <div class="card-body text-center">
                        <?php
                        $statusColors = [
                            'pending' => 'warning',
                            'under_review' => 'info',
                            'approved' => 'success',
                            'rejected' => 'danger',
                            'requires_revision' => 'warning'
                        ];
                        $statusIcons = [
                            'pending' => 'fa-clock',
                            'under_review' => 'fa-search',
                            'approved' => 'fa-check-circle',
                            'rejected' => 'fa-times-circle',
                            'requires_revision' => 'fa-edit'
                        ];
                        $statusColor = $statusColors[$applicationStatus['status']] ?? 'secondary';
                        $statusIcon = $statusIcons[$applicationStatus['status']] ?? 'fa-file-alt';
                        ?>
                        <div class="status-icon-large text-<?php echo $statusColor; ?> mb-3">
                            <i class="fas <?php echo $statusIcon; ?> fa-4x"></i>
                        </div>
                        <h5 class="text-<?php echo $statusColor; ?> mb-3">
                            <?php echo ucwords(str_replace('_', ' ', $applicationStatus['status'])); ?>
                        </h5>
                        <?php if ($applicationStatus['organization_name']): ?>
                            <p class="mb-2">
                                <i class="fas fa-building me-1 text-muted"></i>
                                <?php echo htmlspecialchars($applicationStatus['organization_name']); ?>
                            </p>
                        <?php endif; ?>
                        
                        <?php if (!empty($applicationStatus['admin_notes'])): ?>
                            <div class="alert alert-info mt-3">
                                <small><?php echo nl2br(htmlspecialchars($applicationStatus['admin_notes'])); ?></small>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($applicationStatus['status'] == 'approved'): ?>
                            <a href="evaluations.php" class="btn btn-danger w-100 mt-3">
                                <i class="fas fa-star me-1"></i> View My Evaluations
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Supervisor Info Card -->
            <?php if ($supervisorInfo): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-tie me-2" style="color: var(--accent-color);"></i>
                            My Supervisor
                        </h5>
                    </div>
                    <div class="card-body text-center">
                        <?php 
                        // Check if profile_image exists in supervisorInfo array
                        $hasProfileImage = isset($supervisorInfo['profile_image']) && 
                                          !empty($supervisorInfo['profile_image']) && 
                                          $supervisorInfo['profile_image'] != 'default.png';
                        ?>
                        
                        <?php if ($hasProfileImage): ?>
                            <img src="../assets/uploads/profiles/<?php echo htmlspecialchars($supervisorInfo['profile_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($supervisorInfo['first_name']); ?>" 
                                 class="rounded-circle mb-3" width="100" height="100" style="border: 3px solid var(--border-color); object-fit: cover;">
                        <?php else: ?>
                            <div class="supervisor-avatar mx-auto mb-3">
                                <i class="fas fa-user-tie"></i>
                            </div>
                        <?php endif; ?>
                        
                        <h5><?php echo htmlspecialchars($supervisorInfo['first_name'] . ' ' . $supervisorInfo['last_name']); ?></h5>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($supervisorInfo['designation'] ?? 'Supervisor'); ?></p>
                        
                        <div class="supervisor-contact mt-3">
                            <div class="contact-item">
                                <i class="fas fa-envelope text-muted"></i>
                                <span><?php echo htmlspecialchars($supervisorInfo['email']); ?></span>
                            </div>
                            <?php if (!empty($supervisorInfo['phone'])): ?>
                                <div class="contact-item">
                                    <i class="fas fa-phone text-muted"></i>
                                    <span><?php echo htmlspecialchars($supervisorInfo['phone']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <a href="communication.php?to=<?php echo $supervisorInfo['user_id']; ?>" class="btn btn-primary w-100 mt-3">
                            <i class="fas fa-comment me-1"></i> Send Message
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Attendance Summary Card -->
            <?php if ($studentInfo['attachment_status'] == 'ongoing'): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-calendar-check me-2" style="color: var(--accent-color);"></i>
                            Attendance Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="attendance-stats">
                            <div class="stat-row mb-3">
                                <div class="stat-label">Total Hours</div>
                                <div class="stat-value"><?php echo $attendanceSummary['total_hours']; ?> hrs</div>
                            </div>
                            <div class="stat-row mb-3">
                                <div class="stat-label">Average Daily</div>
                                <div class="stat-value"><?php echo $attendanceSummary['average_hours']; ?> hrs</div>
                            </div>
                            <div class="stat-row mb-3">
                                <div class="stat-label">Verified Days</div>
                                <div class="stat-value text-success"><?php echo $attendanceSummary['verified_days']; ?></div>
                            </div>
                            <div class="stat-row">
                                <div class="stat-label">Pending Verification</div>
                                <div class="stat-value text-warning"><?php echo $attendanceSummary['pending_days']; ?></div>
                            </div>
                        </div>
                        
                        <?php if ($attendanceSummary['last_attendance']): ?>
                            <div class="mt-3 text-center text-muted small">
                                <i class="fas fa-clock me-1"></i>
                                Last attendance: <?php echo date('M d, Y', strtotime($attendanceSummary['last_attendance'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Actions Grid -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bolt me-2" style="color: var(--accent-color);"></i>
                        Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <a href="attendance.php" class="quick-action-item">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                                <i class="fas fa-clock"></i>
                            </div>
                            <span>Log Attendance</span>
                        </a>
                        
                        <a href="documents.php" class="quick-action-item">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #27ae60, #229954);">
                                <i class="fas fa-upload"></i>
                            </div>
                            <span>Upload Document</span>
                        </a>
                        
                        <a href="reports.php" class="quick-action-item">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <span>View Reports</span>
                        </a>
                        
                        <a href="communication.php" class="quick-action-item position-relative">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #9b59b6, #8e44ad);">
                                <i class="fas fa-comments"></i>
                            </div>
                            <span>Messages</span>
                            <?php if ($stats['messages_unread'] > 0): ?>
                                <span class="unread-badge"><?php echo $stats['messages_unread']; ?></span>
                            <?php endif; ?>
                        </a>
                        
                        <?php if ($studentInfo['attachment_status'] == 'not_applied'): ?>
                            <a href="apply.php" class="quick-action-item">
                                <div class="quick-action-icon" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                                    <i class="fas fa-file-signature"></i>
                                </div>
                                <span>Apply Now</span>
                            </a>
                        <?php endif; ?>
                        
                        <a href="profile.php" class="quick-action-item">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #7f8c8d, #6c7a7d);">
                                <i class="fas fa-user-cog"></i>
                            </div>
                            <span>Update Profile</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
:root {
    --primary-color: #2c3e50;
    --secondary-color: #34495e;
    --accent-color: #3498db;
    --success-color: #27ae60;
    --warning-color: #f39c12;
    --danger-color: #e74c3c;
    --info-color: #3498db;
    --purple-color: #9b59b6;
    --light-bg: #f8f9fa;
    --border-color: #e9ecef;
    --text-primary: #2c3e50;
    --text-secondary: #6c757d;
    --text-muted: #95a5a6;
}

/* Welcome Card */
.welcome-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border-radius: 16px;
    box-shadow: 0 4px 6px rgba(44, 62, 80, 0.05);
    border: 1px solid var(--border-color);
}

.welcome-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

/* Stat Cards */
.stat-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 6px rgba(44, 62, 80, 0.05);
    transition: all 0.3s ease;
    border: 1px solid var(--border-color);
    overflow: hidden;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(44, 62, 80, 0.1);
}

.stat-card-inner {
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-icon-wrapper {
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

.stat-content {
    flex: 1;
}

.stat-number {
    font-size: 1.8rem;
    font-weight: 700;
    margin: 0;
    color: var(--primary-color);
    line-height: 1.2;
}

.stat-label {
    color: var(--text-secondary);
    font-size: 0.9rem;
    margin: 0 0 8px 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-progress {
    margin-top: 5px;
}

.bg-purple {
    background: linear-gradient(135deg, #9b59b6, #8e44ad) !important;
}

/* Circular Progress */
.circular-progress-container {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.circular-progress {
    position: relative;
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: conic-gradient(var(--accent-color) 0deg, #e9ecef 0deg);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.circular-progress::before {
    content: '';
    position: absolute;
    width: 130px;
    height: 130px;
    border-radius: 50%;
    background: white;
}

.progress-value {
    position: relative;
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-color);
    z-index: 1;
}

/* Progress Categories */
.category-item {
    padding: 8px;
    border-radius: 8px;
    transition: background-color 0.3s ease;
}

.category-item:hover {
    background-color: var(--light-bg);
}

.category-label {
    font-weight: 500;
    color: var(--text-primary);
}

.category-percentage {
    font-weight: 600;
    color: var(--primary-color);
}

/* Activity Feed */
.activity-feed {
    max-height: 400px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    gap: 15px;
    padding: 15px;
    border-bottom: 1px solid var(--border-color);
    transition: background-color 0.3s ease;
}

.activity-item:hover {
    background-color: var(--light-bg);
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
}

.activity-content h6 {
    margin: 0 0 5px 0;
    color: var(--primary-color);
    font-size: 0.95rem;
}

.activity-content p {
    margin: 0 0 5px 0;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

/* Supervisor Avatar */
.supervisor-avatar {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, #f39c12, #e67e22);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 3rem;
    border: 3px solid white;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.supervisor-contact {
    text-align: left;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px dashed var(--border-color);
}

.contact-item:last-child {
    border-bottom: none;
}

.contact-item i {
    width: 20px;
    font-size: 1rem;
}

.contact-item span {
    color: var(--text-secondary);
    font-size: 0.9rem;
    word-break: break-all;
}

/* Quick Actions Grid */
.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.quick-action-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 15px;
    background: var(--light-bg);
    border-radius: 12px;
    text-decoration: none;
    color: var(--text-primary);
    transition: all 0.3s ease;
    position: relative;
    border: 1px solid var(--border-color);
}

.quick-action-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(44, 62, 80, 0.1);
    background: white;
}

.quick-action-icon {
    width: 45px;
    height: 45px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
    margin-bottom: 10px;
}

.quick-action-item span {
    font-size: 0.85rem;
    text-align: center;
    font-weight: 500;
}

.unread-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--danger-color);
    color: white;
    border-radius: 50%;
    width: 22px;
    height: 22px;
    font-size: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    border: 2px solid white;
}

/* Attendance Stats */
.attendance-stats {
    padding: 5px 0;
}

.stat-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px dashed var(--border-color);
}

.stat-row:last-child {
    border-bottom: none;
}

.stat-label {
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.stat-value {
    font-weight: 600;
    color: var(--primary-color);
}

/* Status Icon Large */
.status-icon-large {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

/* Attachment Timeline */
.attachment-timeline {
    border: 1px solid var(--border-color);
}

.timeline-progress {
    padding: 0 10px;
}

/* Card Styles */
.card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 4px 6px rgba(44, 62, 80, 0.05);
    border: 1px solid var(--border-color);
}

.card-header {
    background: white;
    border-bottom: 1px solid var(--border-color);
    padding: 16px 20px;
    border-radius: 16px 16px 0 0 !important;
}

.card-header h5 {
    color: var(--primary-color);
    font-weight: 600;
}

.card-body {
    padding: 20px;
}

/* Progress Bars */
.progress {
    background-color: #e9ecef;
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
    transition: width 0.6s ease;
}

/* Badges */
.badge {
    padding: 10px 15px;
    font-weight: 500;
    border-radius: 8px;
}

/* Buttons */
.btn-primary {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    border: none;
    padding: 10px 20px;
    font-weight: 500;
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
    transform: translateY(-2px);
    box-shadow: 0 5px 10px rgba(44, 62, 80, 0.2);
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

/* Responsive */
@media (max-width: 768px) {
    .quick-actions-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .stat-card-inner {
        flex-direction: column;
        text-align: center;
    }
    
    .stat-icon-wrapper {
        margin-bottom: 10px;
    }
}

@media (max-width: 576px) {
    .quick-actions-grid {
        grid-template-columns: 1fr;
    }
    
    .welcome-card .d-flex {
        flex-direction: column;
        text-align: center;
    }
    
    .welcome-icon {
        margin-right: 0 !important;
        margin-bottom: 15px;
    }
}
</style>

<!-- JavaScript for Circular Progress -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize circular progress
    const circularProgress = document.querySelector('.circular-progress');
    if (circularProgress) {
        const progress = circularProgress.dataset.progress || 0;
        const degrees = (progress / 100) * 360;
        circularProgress.style.background = `conic-gradient(var(--accent-color) ${degrees}deg, #e9ecef 0deg)`;
    }
    
    // Animate stat numbers
    const statNumbers = document.querySelectorAll('.stat-number');
    statNumbers.forEach(stat => {
        const target = parseInt(stat.textContent.replace(/[^0-9]/g, ''));
        if (!isNaN(target) && target > 0) {
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    stat.textContent = stat.textContent.includes('%') ? target + '%' : target;
                    clearInterval(timer);
                } else {
                    stat.textContent = stat.textContent.includes('%') ? Math.floor(current) + '%' : Math.floor(current);
                }
            }, 20);
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>