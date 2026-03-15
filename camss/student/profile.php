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
$studentId = $studentInfo['student_id'];

// Get student details with joins
$stmt = $pdo->prepare("
    SELECT s.*, u.*,
           sup.first_name as supervisor_first, sup.last_name as supervisor_last,
           sup.email as supervisor_email, sup.phone as supervisor_phone
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    LEFT JOIN supervisors sp ON s.supervisor_id = sp.supervisor_id
    LEFT JOIN users sup ON sp.user_id = sup.user_id
    WHERE s.student_id = ?
");
$stmt->execute([$studentId]);
$studentDetails = $stmt->fetch();

// Get attachment progress
$progress = getAttachmentProgress($pdo, $studentId);

// Get recent evaluations
$stmt = $pdo->prepare("
    SELECT e.*, 
           sup.first_name as supervisor_first, sup.last_name as supervisor_last
    FROM evaluations e
    LEFT JOIN supervisors sp ON e.supervisor_id = sp.supervisor_id
    LEFT JOIN users sup ON sp.user_id = sup.user_id
    WHERE e.student_id = ?
    ORDER BY e.evaluation_date DESC
    LIMIT 3
");
$stmt->execute([$studentId]);
$recentEvaluations = $stmt->fetchAll();

// Get document summary
$stmt = $pdo->prepare("
    SELECT document_type, COUNT(*) as count,
           SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
           SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM documents
    WHERE student_id = ?
    GROUP BY document_type
    ORDER BY document_type
");
$stmt->execute([$studentId]);
$documentSummary = $stmt->fetchAll();

// Get attendance summary
$attendanceSummary = getAttendanceSummary($pdo, $studentId);

// Get attachment timeline
$timeline = getAttachmentTimeline($pdo, $studentId);

// Set page title
$pageTitle = "My Profile";
$breadcrumb = ['Profile'];

// Include header
include '../includes/header.php';
?>

<div class="dashboard-content">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="d-flex align-items-center">
                    <div class="profile-avatar me-4">
                        <?php if ($currentUser['profile_image'] && $currentUser['profile_image'] != 'default.png'): ?>
                            <img src="../assets/uploads/profiles/<?php echo $currentUser['profile_image']; ?>" 
                                 alt="<?php echo htmlspecialchars($currentUser['first_name']); ?>" 
                                 class="rounded-circle">
                        <?php else: ?>
                            <div class="avatar-placeholder rounded-circle">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h2><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></h2>
                        <p class="text-muted mb-1">
                            <i class="fas fa-graduation-cap me-2"></i>
                            <?php echo htmlspecialchars($studentDetails['student_number']); ?>
                            <?php if ($studentDetails['course']): ?>
                                • <?php echo htmlspecialchars($studentDetails['course']); ?>
                            <?php endif; ?>
                        </p>
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge bg-primary">
                                <i class="fas fa-user me-1"></i> Student
                            </span>
                            <span class="badge bg-<?php 
                                switch($studentDetails['attachment_status']) {
                                    case 'approved': echo 'success'; break;
                                    case 'pending': echo 'warning'; break;
                                    case 'rejected': echo 'danger'; break;
                                    case 'ongoing': echo 'info'; break;
                                    case 'completed': echo 'success'; break;
                                    default: echo 'secondary';
                                }
                            ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $studentDetails['attachment_status'])); ?>
                            </span>
                            <?php if ($studentDetails['attachment_status'] == 'ongoing' && $studentDetails['end_date']): 
                                $daysLeft = getRemainingDays($studentDetails['start_date'], $studentDetails['end_date']);
                            ?>
                                <span class="badge bg-info">
                                    <i class="fas fa-clock me-1"></i> <?php echo $daysLeft; ?> days left
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-end">
                <a href="settings.php" class="btn btn-outline-primary">
                    <i class="fas fa-cog me-1"></i> Edit Profile
                </a>
                <button class="btn btn-primary" onclick="printProfile()">
                    <i class="fas fa-print me-1"></i> Print Profile
                </button>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row mt-4">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Personal Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-circle me-2"></i>Personal Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-item mb-3">
                                <label class="text-muted">Full Name</label>
                                <p class="mb-0"><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="text-muted">Email Address</label>
                                <p class="mb-0"><?php echo htmlspecialchars($currentUser['email']); ?></p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="text-muted">Phone Number</label>
                                <p class="mb-0"><?php echo htmlspecialchars($currentUser['phone'] ?? 'Not provided'); ?></p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="text-muted">Registration Number</label>
                                <p class="mb-0"><?php echo htmlspecialchars($studentDetails['student_number']); ?></p>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="info-item mb-3">
                                <label class="text-muted">Department</label>
                                <p class="mb-0"><?php echo htmlspecialchars($currentUser['department'] ?? 'Not specified'); ?></p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="text-muted">Course</label>
                                <p class="mb-0"><?php echo htmlspecialchars($currentUser['course'] ?? 'Not specified'); ?></p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="text-muted">Year of Study</label>
                                <p class="mb-0">Year <?php echo $studentDetails['year_of_study'] ?? 'Not specified'; ?></p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="text-muted">Semester</label>
                                <p class="mb-0">Semester <?php echo $studentDetails['semester'] ?? 'Not specified'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attachment Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-briefcase me-2"></i>Attachment Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-item mb-3">
                                <label class="text-muted">Attachment Status</label>
                                <p class="mb-0">
                                    <span class="badge bg-<?php 
                                        switch($studentDetails['attachment_status']) {
                                            case 'approved': echo 'success'; break;
                                            case 'pending': echo 'warning'; break;
                                            case 'rejected': echo 'danger'; break;
                                            case 'ongoing': echo 'info'; break;
                                            case 'completed': echo 'success'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $studentDetails['attachment_status'])); ?>
                                    </span>
                                </p>
                            </div>
                            
                            <?php if ($studentDetails['start_date']): ?>
                                <div class="info-item mb-3">
                                    <label class="text-muted">Start Date</label>
                                    <p class="mb-0"><?php echo date('F d, Y', strtotime($studentDetails['start_date'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($studentDetails['end_date']): ?>
                                <div class="info-item mb-3">
                                    <label class="text-muted">End Date</label>
                                    <p class="mb-0"><?php echo date('F d, Y', strtotime($studentDetails['end_date'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <?php if ($studentDetails['supervisor_first']): ?>
                                <div class="info-item mb-3">
                                    <label class="text-muted">Supervisor</label>
                                    <p class="mb-0">
                                        <?php echo htmlspecialchars($studentDetails['supervisor_first'] . ' ' . $studentDetails['supervisor_last']); ?>
                                        <?php if ($studentDetails['supervisor_email']): ?>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-envelope me-1"></i>
                                                <?php echo htmlspecialchars($studentDetails['supervisor_email']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="info-item mb-3">
                                <label class="text-muted">Overall Progress</label>
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-info" 
                                         style="width: <?php echo $progress['completion']; ?>%">
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo round($progress['completion'], 1); ?>% complete</small>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="text-muted">Account Created</label>
                                <p class="mb-0"><?php echo date('F d, Y', strtotime($currentUser['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Evaluations -->
            <?php if (!empty($recentEvaluations)): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-clipboard-check me-2"></i>Recent Evaluations
                        </h5>
                        <a href="reports.php?type=evaluations" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Supervisor</th>
                                        <th>Score</th>
                                        <th>Grade</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentEvaluations as $eval): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $eval['evaluation_type'] == 'final' ? 'danger' : 
                                                           ($eval['evaluation_type'] == 'midterm' ? 'warning' : 'info'); 
                                                ?>">
                                                    <?php echo ucfirst($eval['evaluation_type']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($eval['evaluation_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($eval['supervisor_first'] . ' ' . $eval['supervisor_last']); ?></td>
                                            <td>
                                                <div class="progress" style="height: 5px; width: 60px;">
                                                    <div class="progress-bar bg-success" style="width: <?php echo $eval['total_score']; ?>%"></div>
                                                </div>
                                                <small><?php echo $eval['total_score']; ?>%</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    switch($eval['grade']) {
                                                        case 'A': echo 'success'; break;
                                                        case 'B': echo 'primary'; break;
                                                        case 'C': echo 'warning'; break;
                                                        case 'D': echo 'secondary'; break;
                                                        default: echo 'danger';
                                                    }
                                                ?>">
                                                    <?php echo $eval['grade']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-info" 
                                                        onclick="viewEvaluation(<?php echo $eval['evaluation_id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Progress Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Progress Summary
                    </h5>
                </div>
                <div class="card-body">
                    <div class="progress-summary">
                        <div class="progress-item mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Application</span>
                                <span><?php echo $progress['application']; ?>%</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo $progress['application']; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="progress-item mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Documents</span>
                                <span><?php echo $progress['documents']; ?>%</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $progress['documents']; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="progress-item mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Attendance</span>
                                <span><?php echo $progress['attendance']; ?>%</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: <?php echo $progress['attendance']; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="progress-item mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Evaluations</span>
                                <span><?php echo $progress['evaluations']; ?>%</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-danger" style="width: <?php echo $progress['evaluations']; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <h4><?php echo round($progress['completion'], 1); ?>%</h4>
                        <p class="text-muted mb-0">Overall Completion</p>
                    </div>
                </div>
            </div>

            <!-- Documents Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-alt me-2"></i>Documents Summary
                    </h5>
                    <a href="documents.php" class="btn btn-sm btn-outline-primary">Manage</a>
                </div>
                <div class="card-body">
                    <?php if (empty($documentSummary)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-file-upload fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">No documents uploaded yet</p>
                        </div>
                    <?php else: ?>
                        <div class="document-summary">
                            <?php foreach ($documentSummary as $doc): ?>
                                <div class="document-item mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="text-capitalize"><?php echo str_replace('_', ' ', $doc['document_type']); ?></span>
                                        <span class="badge bg-<?php 
                                            if ($doc['approved'] > 0) echo 'success';
                                            elseif ($doc['pending'] > 0) echo 'warning';
                                            else echo 'danger';
                                        ?>">
                                            <?php 
                                            if ($doc['approved'] > 0) echo 'Approved';
                                            elseif ($doc['pending'] > 0) echo 'Pending';
                                            else echo 'Rejected';
                                            ?>
                                        </span>
                                    </div>
                                    <small class="text-muted"><?php echo $doc['count']; ?> file(s) submitted</small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="text-center mt-3">
                        <a href="documents.php" class="btn btn-sm btn-outline-primary w-100">
                            <i class="fas fa-upload me-1"></i> Upload Documents
                        </a>
                    </div>
                </div>
            </div>

            <!-- Attendance Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-calendar-check me-2"></i>Attendance Summary
                    </h5>
                    <a href="attendance.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="attendance-stats">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <h3 class="text-primary"><?php echo $attendanceSummary['total_days']; ?></h3>
                                <small class="text-muted">Days Attended</small>
                            </div>
                            <div class="col-6 mb-3">
                                <h3 class="text-success"><?php echo $attendanceSummary['total_hours']; ?></h3>
                                <small class="text-muted">Total Hours</small>
                            </div>
                            <div class="col-6">
                                <h3 class="text-warning"><?php echo $attendanceSummary['average_hours']; ?></h3>
                                <small class="text-muted">Avg Hours/Day</small>
                            </div>
                            <div class="col-6">
                                <h3 class="text-info"><?php echo $attendanceSummary['verified_days']; ?></h3>
                                <small class="text-muted">Verified Days</small>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($attendanceSummary['last_attendance']): ?>
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                Last attendance: <?php echo date('M d, Y', strtotime($attendanceSummary['last_attendance'])); ?>
                            </small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Account Activity -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-history me-2"></i>Account Activity
                    </h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled activity-list">
                        <li class="activity-item">
                            <i class="fas fa-sign-in-alt text-success"></i>
                            <div class="activity-content">
                                <p class="mb-0">Last Login</p>
                                <small class="text-muted">
                                    <?php 
                                    if ($currentUser['last_login']) {
                                        echo date('M d, Y H:i', strtotime($currentUser['last_login']));
                                    } else {
                                        echo 'Never';
                                    }
                                    ?>
                                </small>
                            </div>
                        </li>
                        
                        <li class="activity-item">
                            <i class="fas fa-user-plus text-primary"></i>
                            <div class="activity-content">
                                <p class="mb-0">Account Created</p>
                                <small class="text-muted">
                                    <?php echo date('M d, Y', strtotime($currentUser['created_at'])); ?>
                                </small>
                            </div>
                        </li>
                        
                        <li class="activity-item">
                            <i class="fas fa-sync-alt text-info"></i>
                            <div class="activity-content">
                                <p class="mb-0">Last Updated</p>
                                <small class="text-muted">
                                    <?php echo date('M d, Y H:i', strtotime($currentUser['updated_at'])); ?>
                                </small>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Attachment Timeline -->
    <?php if (!empty($timeline)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-stream me-2"></i>Attachment Timeline
                    </h5>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <?php foreach ($timeline as $event): ?>
                            <div class="timeline-item">
                                <div class="timeline-icon bg-<?php echo $event['color']; ?>">
                                    <i class="fas <?php echo $event['icon']; ?>"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6><?php echo $event['event']; ?></h6>
                                    <p class="text-muted mb-1"><?php echo $event['description']; ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('F d, Y', strtotime($event['date'])); ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
    .profile-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 10px;
        margin-bottom: 30px;
    }
    
    .profile-avatar {
        width: 100px;
        height: 100px;
    }
    
    .profile-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border: 3px solid white;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    
    .avatar-placeholder {
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        border: 3px solid white;
    }
    
    .info-item label {
        font-size: 0.85rem;
        display: block;
        margin-bottom: 5px;
    }
    
    .info-item p {
        font-weight: 500;
    }
    
    .progress-summary .progress {
        border-radius: 4px;
    }
    
    .document-item {
        padding: 10px;
        border-radius: 8px;
        background-color: #f8f9fa;
        transition: background-color 0.2s;
    }
    
    .document-item:hover {
        background-color: #e9ecef;
    }
    
    .activity-list {
        margin: 0;
        padding: 0;
    }
    
    .activity-item {
        display: flex;
        align-items: flex-start;
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .activity-item:last-child {
        border-bottom: none;
    }
    
    .activity-item i {
        font-size: 1.2rem;
        margin-right: 15px;
        margin-top: 3px;
    }
    
    .activity-content p {
        margin: 0;
        font-weight: 500;
    }
    
    .timeline {
        position: relative;
        padding-left: 40px;
    }
    
    .timeline::before {
        content: '';
        position: absolute;
        left: 20px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
    }
    
    .timeline-item {
        position: relative;
        margin-bottom: 30px;
    }
    
    .timeline-icon {
        position: absolute;
        left: -40px;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    }
    
    .timeline-content {
        background: white;
        padding: 15px;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    
    .timeline-content h6 {
        margin: 0 0 5px 0;
        color: var(--primary-color);
    }
</style>

<script>
function printProfile() {
    const printContent = document.querySelector('.dashboard-content').innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = `
        <!DOCTYPE html>
        <html>
        <head>
            <title><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?> - Profile</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .profile-header { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
                .profile-avatar { width: 80px; height: 80px; float: left; margin-right: 20px; }
                .profile-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }
                .badge { padding: 5px 10px; border-radius: 4px; font-size: 12px; }
                .card { border: 1px solid #dee2e6; border-radius: 8px; margin-bottom: 20px; padding: 15px; }
                .card-header { border-bottom: 1px solid #dee2e6; margin-bottom: 15px; padding-bottom: 10px; }
                .card-title { margin: 0; color: #333; }
                .table { width: 100%; border-collapse: collapse; }
                .table th, .table td { border: 1px solid #dee2e6; padding: 8px; text-align: left; }
                .progress { height: 8px; background-color: #e9ecef; border-radius: 4px; overflow: hidden; }
                .progress-bar { height: 100%; }
                .text-center { text-align: center; }
                .text-muted { color: #6c757d; }
                .mb-0 { margin-bottom: 0; }
                .mb-1 { margin-bottom: 5px; }
                .mb-2 { margin-bottom: 10px; }
                .mb-3 { margin-bottom: 15px; }
                .mt-3 { margin-top: 15px; }
                @media print {
                    .no-print { display: none; }
                    .btn { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="no-print" style="text-align: right; margin-bottom: 20px;">
                <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Print Profile
                </button>
                <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">
                    Close
                </button>
            </div>
            ${printContent}
            <div class="no-print" style="margin-top: 30px; text-align: center; color: #6c757d; font-size: 12px;">
                Printed from KCA University CAMS on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}
            </div>
        </body>
        </html>
    `;
    
    window.print();
    document.body.innerHTML = originalContent;
    window.location.reload();
}

function viewEvaluation(evaluationId) {
    window.location.href = `reports.php?type=evaluation&id=${evaluationId}`;
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php
// Include footer
include '../includes/footer.php';
?>