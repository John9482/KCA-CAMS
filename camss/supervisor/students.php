<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is logged in and is supervisor
if (!isLoggedIn() || $_SESSION['user_type'] != 'supervisor') {
    redirect('../login.php');
}

// Get current user data
$currentUser = getCurrentUser($pdo);
$supervisorInfo = getSupervisorByUserId($pdo, $currentUser['user_id']);

if (!$supervisorInfo) {
    $_SESSION['error'] = "Supervisor information not found.";
    redirect('../dashboard.php');
}

$supervisorId = $supervisorInfo['supervisor_id'];

// Get action from URL
$action = isset($_GET['action']) ? sanitize($_GET['action']) : 'list';
$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle document verification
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
            WHERE d.document_id = ? AND s.supervisor_id = ?
        ");
        $stmt->execute([$documentId, $supervisorId]);
        $document = $stmt->fetch();
        
        if (!$document) {
            throw new Exception('Document not found or you do not have permission to verify it');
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
        $notificationTitle = "Document " . ucfirst($verificationStatus);
        $notificationMessage = "Your " . ucfirst($document['document_type']) . " document '" . 
                               $document['document_name'] . "' has been " . 
                               $verificationStatus . " by your supervisor.";
        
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
        
        // Log activity
        logActivity($pdo, 'document_verification', 
            "Document ID: $documentId - Status: $verificationStatus - Comments: $comments",
            $currentUser['user_id']
        );
        
        $pdo->commit();
        
        $_SESSION['success'] = "Document has been " . $verificationStatus . " successfully.";
        
        // Redirect based on where we came from
        if (isset($_POST['from_documents'])) {
            redirect("students.php?action=documents&id=" . $document['student_id']);
        } else {
            redirect("students.php?action=view&id=" . $document['student_id']);
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
        if ($studentId) {
            redirect("students.php?action=view&id=" . $studentId);
        } else {
            redirect("students.php");
        }
    }
}

// Handle bulk document verification
if (isset($_POST['bulk_verify'])) {
    $selectedDocs = $_POST['selected_docs'] ?? [];
    $verificationStatus = sanitize($_POST['bulk_status']);
    $comments = sanitize($_POST['bulk_comments'] ?? '');
    $studentId = (int)$_POST['student_id'];
    
    if (empty($selectedDocs)) {
        $_SESSION['error'] = "No documents selected";
        redirect("students.php?action=documents&id=" . $studentId);
    }
    
    try {
        $pdo->beginTransaction();
        $successCount = 0;
        
        foreach ($selectedDocs as $documentId) {
            // Get document details for notification
            $stmt = $pdo->prepare("
                SELECT d.*, s.user_id as student_user_id, u.first_name, u.last_name
                FROM documents d
                JOIN students s ON d.student_id = s.student_id
                JOIN users u ON s.user_id = u.user_id
                WHERE d.document_id = ? AND s.supervisor_id = ?
            ");
            $stmt->execute([$documentId, $supervisorId]);
            $document = $stmt->fetch();
            
            if ($document) {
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
                sendNotification(
                    $pdo,
                    $document['student_user_id'],
                    "Document " . ucfirst($verificationStatus),
                    "Your " . ucfirst($document['document_type']) . " document has been " . $verificationStatus . 
                    " in bulk review." . (!empty($comments) ? "\n\nComments: " . $comments : ""),
                    $verificationStatus == 'approved' ? 'success' : 'info',
                    $documentId,
                    'document'
                );
                
                $successCount++;
            }
        }
        
        $pdo->commit();
        $_SESSION['success'] = $successCount . " documents have been " . $verificationStatus;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    redirect("students.php?action=documents&id=" . $studentId);
}

// Handle document request
if (isset($_POST['request_document'])) {
    $studentId = (int)$_POST['student_id'];
    $documentType = sanitize($_POST['document_type']);
    $requestMessage = sanitize($_POST['request_message']);
    
    try {
        // Get student user_id
        $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ? AND supervisor_id = ?");
        $stmt->execute([$studentId, $supervisorId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            throw new Exception('Student not found or not assigned to you');
        }
        
        // Send notification to student
        sendNotification(
            $pdo,
            $student['user_id'],
            "Document Request: " . ucfirst(str_replace('_', ' ', $documentType)),
            "Your supervisor has requested that you upload a " . str_replace('_', ' ', $documentType) . 
            " document.\n\nMessage: " . $requestMessage,
            'warning',
            $studentId,
            'document_request'
        );
        
        // Log activity
        logActivity($pdo, 'document_request', 
            "Requested $documentType from student ID: $studentId - Message: $requestMessage",
            $currentUser['user_id']
        );
        
        $_SESSION['success'] = "Document request sent to student.";
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    redirect("students.php?action=view&id=" . $studentId);
}

// Get all students assigned to this supervisor
$students = getStudentsForSupervisor($pdo, $supervisorId);

// Get unread message count
$unreadCount = getSupervisorUnreadCount($pdo, $supervisorId);

// Set page title
$pageTitle = "My Students - Supervisor Dashboard";

// Include header
include '../includes/header.php';
?>

<div class="students-container">
    
    <?php if ($action == 'list'): ?>
        <!-- Students List View -->
        <div class="page-header">
            <h2><i class="fas fa-users"></i> My Assigned Students</h2>
            <div class="header-actions">
                <div class="search-box">
                    <input type="text" id="studentSearch" placeholder="Search students...">
                    <i class="fas fa-search"></i>
                </div>
                <button class="btn btn-primary" onclick="exportStudentList()">
                    <i class="fas fa-download"></i> Export List
                </button>
            </div>
        </div>
        
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($students); ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <?php
                    $activeCount = 0;
                    foreach ($students as $student) {
                        if ($student['attachment_status'] == 'ongoing') $activeCount++;
                    }
                    ?>
                    <h3><?php echo $activeCount; ?></h3>
                    <p>Active Attachments</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #5ea2dd, #4e4376);">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-content">
                    <?php
                    $pendingDocs = 0;
                    foreach ($students as $student) {
                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM documents WHERE student_id = ? AND status = 'pending'");
                        $stmt->execute([$student['student_id']]);
                        $pendingDocs += $stmt->fetch()['count'];
                    }
                    ?>
                    <h3><?php echo $pendingDocs; ?></h3>
                    <p>Pending Documents</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f46b45, #eea849);">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $unreadCount; ?></h3>
                    <p>Unread Messages</p>
                </div>
            </div>
        </div>
        
        <?php if (empty($students)): ?>
            <div class="empty-state">
                <i class="fas fa-users-slash"></i>
                <h3>No Students Assigned</h3>
                <p>You don't have any students assigned to you yet.</p>
                <p class="text-muted">When students are assigned by the administrator, they will appear here.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table data-table" id="studentsTable">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Registration #</th>
                            <th>Contact</th>
                            <th>Attachment Status</th>
                            <th>Documents</th>
                            <th>Progress</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php
                            // Get document counts
                            $stmt = $pdo->prepare("
                                SELECT 
                                    COUNT(*) as total,
                                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                                FROM documents 
                                WHERE student_id = ?
                            ");
                            $stmt->execute([$student['student_id']]);
                            $docStats = $stmt->fetch();
                            
                            // Get progress
                            $progress = getAttachmentProgress($pdo, $student['student_id']);
                            
                            // Get last activity
                            $stmt = $pdo->prepare("
                                SELECT created_at FROM attendance 
                                WHERE student_id = ? 
                                ORDER BY created_at DESC LIMIT 1
                            ");
                            $stmt->execute([$student['student_id']]);
                            $lastActivity = $stmt->fetch();
                            ?>
                            
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <?php if (!empty($student['profile_image']) && $student['profile_image'] != 'default.png'): ?>
                                            <img src="../assets/uploads/profiles/<?php echo $student['profile_image']; ?>" 
                                                 alt="<?php echo $student['first_name']; ?>" class="student-avatar">
                                        <?php else: ?>
                                            <div class="student-avatar default">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="student-details">
                                            <strong><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></strong>
                                            <small><?php echo $student['email']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo $student['student_number']; ?></td>
                                <td>
                                    <div class="contact-info">
                                        <div><i class="fas fa-phone"></i> <?php echo $student['phone'] ?? 'N/A'; ?></div>
                                        <div><i class="fas fa-envelope"></i> <?php echo $student['email']; ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = '';
                                    switch($student['attachment_status']) {
                                        case 'approved':
                                            $statusClass = 'badge-success';
                                            $statusText = 'Approved';
                                            break;
                                        case 'ongoing':
                                            $statusClass = 'badge-primary';
                                            $statusText = 'Ongoing';
                                            break;
                                        case 'completed':
                                            $statusClass = 'badge-info';
                                            $statusText = 'Completed';
                                            break;
                                        case 'rejected':
                                            $statusClass = 'badge-danger';
                                            $statusText = 'Rejected';
                                            break;
                                        case 'pending':
                                            $statusClass = 'badge-warning';
                                            $statusText = 'Pending';
                                            break;
                                        default:
                                            $statusClass = 'badge-secondary';
                                            $statusText = 'Not Applied';
                                    }
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                    
                                    <?php if ($student['organization_name']): ?>
                                        <div class="mt-1 small">
                                            <i class="fas fa-building"></i> <?php echo $student['organization_name']; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="document-summary">
                                        <div class="doc-count">
                                            <span class="doc-approved" title="Approved">✓ <?php echo $docStats['approved'] ?? 0; ?></span>
                                            <span class="doc-pending" title="Pending">⏳ <?php echo $docStats['pending'] ?? 0; ?></span>
                                            <span class="doc-rejected" title="Rejected">✗ <?php echo $docStats['rejected'] ?? 0; ?></span>
                                        </div>
                                        <small class="text-muted">Total: <?php echo $docStats['total'] ?? 0; ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="progress-container">
                                        <div class="progress">
                                            <div class="progress-bar" style="width: <?php echo $progress['completion']; ?>%">
                                                <?php echo $progress['completion']; ?>%
                                            </div>
                                        </div>
                                        <?php if ($lastActivity): ?>
                                            <small class="text-muted">
                                                Last active: <?php echo time_ago($lastActivity['created_at']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?action=view&id=<?php echo $student['student_id']; ?>" 
                                           class="btn btn-sm btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?action=documents&id=<?php echo $student['student_id']; ?>" 
                                           class="btn btn-sm btn-primary" title="View Documents">
                                            <i class="fas fa-file-alt"></i>
                                            <?php if (($docStats['pending'] ?? 0) > 0): ?>
                                                <span class="badge badge-warning"><?php echo $docStats['pending']; ?></span>
                                            <?php endif; ?>
                                        </a>
                                        <a href="communication.php?student=<?php echo $student['student_id']; ?>" 
                                           class="btn btn-sm btn-success" title="Send Message">
                                            <i class="fas fa-comment"></i>
                                        </a>
                                        <a href="evaluations.php?student=<?php echo $student['student_id']; ?>" 
                                           class="btn btn-sm btn-warning" title="Evaluate">
                                            <i class="fas fa-star"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
    <?php elseif ($action == 'view' && $studentId): ?>
        <!-- Student Details View -->
        <?php
        // Get student details
        $stmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.profile_image,
                   a.organization_name, a.start_date, a.end_date, a.status as application_status
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN applications a ON s.student_id = a.student_id AND a.status = 'approved'
            WHERE s.student_id = ? AND s.supervisor_id = ?
        ");
        $stmt->execute([$studentId, $supervisorId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            $_SESSION['error'] = "Student not found or not assigned to you.";
            redirect('students.php');
        }
        
        // Get student statistics
        $stats = getStudentDashboardStats($pdo, $studentId);
        $progress = getAttachmentProgress($pdo, $studentId);
        $timeline = getAttachmentTimeline($pdo, $studentId);
        $attendanceSummary = getAttendanceSummary($pdo, $studentId);
        $documentStatus = getDocumentStatus($pdo, $studentId);
        $evaluations = getEvaluationScores($pdo, $studentId);
        
        // Get recent activities
        $activities = getStudentRecentActivities($pdo, $studentId);
        ?>
        
        <div class="student-details-view">
            <!-- Back Button -->
            <div class="mb-3">
                <a href="students.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Students List
                </a>
            </div>
            
            <!-- Student Header Card -->
            <div class="student-header-card">
                <div class="student-header-left">
                    <?php if (!empty($student['profile_image']) && $student['profile_image'] != 'default.png'): ?>
                        <img src="../assets/uploads/profiles/<?php echo $student['profile_image']; ?>" 
                             alt="<?php echo $student['first_name']; ?>" class="student-large-avatar">
                    <?php else: ?>
                        <div class="student-large-avatar default">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="student-info">
                        <h2><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></h2>
                        <p class="student-reg"><?php echo $student['student_number']; ?></p>
                        <div class="contact-details">
                            <span><i class="fas fa-envelope"></i> <?php echo $student['email']; ?></span>
                            <span><i class="fas fa-phone"></i> <?php echo $student['phone'] ?? 'Not provided'; ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="student-header-right">
                    <?php
                    $statusClass = '';
                    switch($student['attachment_status']) {
                        case 'ongoing':
                            $statusClass = 'badge-primary';
                            break;
                        case 'completed':
                            $statusClass = 'badge-info';
                            break;
                        case 'approved':
                            $statusClass = 'badge-success';
                            break;
                        default:
                            $statusClass = 'badge-secondary';
                    }
                    ?>
                    <span class="status-badge <?php echo $statusClass; ?>">
                        <?php echo ucfirst($student['attachment_status']); ?>
                    </span>
                    
                    <?php if ($student['organization_name']): ?>
                        <div class="organization-info">
                            <i class="fas fa-building"></i>
                            <span><?php echo $student['organization_name']; ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="date-info">
                        <?php if ($student['start_date'] && $student['end_date']): ?>
                            <div><i class="fas fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($student['start_date'])); ?> - <?php echo date('M d, Y', strtotime($student['end_date'])); ?></div>
                            <div class="days-remaining">
                                <?php
                                $remaining = getRemainingDays($student['start_date'], $student['end_date']);
                                if ($remaining > 0):
                                ?>
                                    <i class="fas fa-hourglass-half"></i> <?php echo $remaining; ?> days remaining
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="student-quick-stats">
                <div class="stat-box">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-details">
                        <span class="stat-value"><?php echo $stats['total_attendance_days']; ?></span>
                        <span class="stat-label">Attendance Days</span>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-details">
                        <span class="stat-value"><?php echo $stats['total_hours']; ?></span>
                        <span class="stat-label">Total Hours</span>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-details">
                        <span class="stat-value"><?php echo $stats['documents_submitted']; ?></span>
                        <span class="stat-label">Documents</span>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-details">
                        <span class="stat-value"><?php echo $stats['evaluations_completed']; ?></span>
                        <span class="stat-label">Evaluations</span>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions-bar">
                <a href="?action=documents&id=<?php echo $studentId; ?>" class="action-btn">
                    <i class="fas fa-file-alt"></i>
                    <span>View Documents</span>
                    <?php if (($documentStatus['pending'] ?? 0) > 0): ?>
                        <span class="badge badge-warning"><?php echo $documentStatus['pending']; ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="attendance.php?student=<?php echo $studentId; ?>" class="action-btn">
                    <i class="fas fa-calendar-check"></i>
                    <span>View Attendance</span>
                </a>
                
                <a href="evaluations.php?student=<?php echo $studentId; ?>" class="action-btn">
                    <i class="fas fa-star"></i>
                    <span>Evaluate</span>
                </a>
                
                <a href="communication.php?student=<?php echo $studentId; ?>" class="action-btn">
                    <i class="fas fa-comments"></i>
                    <span>Message</span>
                </a>
                
                <button class="action-btn" onclick="requestDocument(<?php echo $studentId; ?>)">
                    <i class="fas fa-file-import"></i>
                    <span>Request Document</span>
                </button>
            </div>
            
            <!-- Tabs -->
            <div class="student-tabs">
                <ul class="nav nav-tabs" id="studentTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="progress-tab" data-toggle="tab" href="#progress" role="tab">
                            <i class="fas fa-chart-line"></i> Progress
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="documents-tab" data-toggle="tab" href="#documents" role="tab">
                            <i class="fas fa-file-alt"></i> Documents 
                            <?php if (($documentStatus['pending'] ?? 0) > 0): ?>
                                <span class="badge badge-warning"><?php echo $documentStatus['pending']; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="attendance-tab" data-toggle="tab" href="#attendance" role="tab">
                            <i class="fas fa-calendar-check"></i> Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="evaluations-tab" data-toggle="tab" href="#evaluations" role="tab">
                            <i class="fas fa-star"></i> Evaluations
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="timeline-tab" data-toggle="tab" href="#timeline" role="tab">
                            <i class="fas fa-history"></i> Timeline
                        </a>
                    </li>
                </ul>
                
                <div class="tab-content" id="studentTabContent">
                    <!-- Progress Tab -->
                    <div class="tab-pane fade show active" id="progress" role="tabpanel">
                        <div class="progress-tab-content">
                            <h3>Attachment Progress</h3>
                            
                            <div class="overall-progress">
                                <div class="progress-circle" data-progress="<?php echo $progress['completion']; ?>">
                                    <span><?php echo $progress['completion']; ?>%</span>
                                </div>
                                <div class="progress-details">
                                    <h4>Overall Completion</h4>
                                    <p>Based on application, documents, attendance, and evaluations</p>
                                </div>
                            </div>
                            
                            <div class="progress-breakdown">
                                <div class="progress-item">
                                    <div class="item-label">
                                        <span>Application</span>
                                        <span><?php echo $progress['application']; ?>%</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar" style="width: <?php echo $progress['application']; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="progress-item">
                                    <div class="item-label">
                                        <span>Documents</span>
                                        <span><?php echo $progress['documents']; ?>%</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar" style="width: <?php echo $progress['documents']; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="progress-item">
                                    <div class="item-label">
                                        <span>Attendance</span>
                                        <span><?php echo $progress['attendance']; ?>%</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar" style="width: <?php echo $progress['attendance']; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="progress-item">
                                    <div class="item-label">
                                        <span>Evaluations</span>
                                        <span><?php echo $progress['evaluations']; ?>%</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar" style="width: <?php echo $progress['evaluations']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <h3 class="mt-4">Recent Activities</h3>
                            <div class="recent-activities">
                                <?php foreach ($activities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas <?php echo $activity['icon']; ?>"></i>
                                        </div>
                                        <div class="activity-details">
                                            <h5><?php echo $activity['title']; ?></h5>
                                            <p><?php echo $activity['description']; ?></p>
                                            <small><?php echo time_ago($activity['created_at']); ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Documents Tab -->
                    <div class="tab-pane fade" id="documents" role="tabpanel">
                        <div class="documents-tab-content">
                            <div class="tab-header">
                                <h3>Student Documents</h3>
                                <button class="btn btn-primary" onclick="verifyAllDocuments(<?php echo $studentId; ?>)">
                                    <i class="fas fa-check-double"></i> Verify All Pending
                                </button>
                            </div>
                            
                            <?php
                            // Get all documents for this student
                            $stmt = $pdo->prepare("
                                SELECT * FROM documents 
                                WHERE student_id = ? 
                                ORDER BY 
                                    CASE status 
                                        WHEN 'pending' THEN 1 
                                        WHEN 'approved' THEN 2 
                                        WHEN 'rejected' THEN 3 
                                    END,
                                    uploaded_at DESC
                            ");
                            $stmt->execute([$studentId]);
                            $documents = $stmt->fetchAll();
                            ?>
                            
                            <?php if (empty($documents)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-file-alt"></i>
                                    <h3>No Documents Uploaded</h3>
                                    <p>This student hasn't uploaded any documents yet.</p>
                                    <button class="btn btn-primary" onclick="requestDocument(<?php echo $studentId; ?>)">
                                        <i class="fas fa-file-import"></i> Request Document
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="document-filters mb-3">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <select id="docStatusFilter" class="form-control">
                                                <option value="all">All Documents</option>
                                                <option value="pending">Pending</option>
                                                <option value="approved">Approved</option>
                                                <option value="rejected">Rejected</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <select id="docTypeFilter" class="form-control">
                                                <option value="all">All Types</option>
                                                <option value="logbook">Logbook</option>
                                                <option value="report">Report</option>
                                                <option value="certificate">Certificate</option>
                                                <option value="letter">Application Letter</option>
                                                <option value="cv">CV</option>
                                                <option value="insurance">Insurance</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" id="docSearch" class="form-control" placeholder="Search documents...">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="table-responsive">
                                    <table class="table table-hover" id="documentsTable">
                                        <thead>
                                            <tr>
                                                <th>Document Name</th>
                                                <th>Type</th>
                                                <th>Uploaded</th>
                                                <th>Size</th>
                                                <th>Status</th>
                                                <th>Comments</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($documents as $doc): ?>
                                                <tr class="document-row <?php echo $doc['status']; ?>" 
                                                    data-status="<?php echo $doc['status']; ?>" 
                                                    data-type="<?php echo $doc['document_type']; ?>"
                                                    data-name="<?php echo strtolower($doc['document_name']); ?>">
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($doc['document_name']); ?></strong>
                                                        <?php if (!empty($doc['description'])): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($doc['description'], 0, 50)); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-info">
                                                            <?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php echo date('M d, Y', strtotime($doc['uploaded_at'])); ?>
                                                        <br><small class="text-muted"><?php echo date('H:i', strtotime($doc['uploaded_at'])); ?></small>
                                                    </td>
                                                    <td><?php echo formatFileSize($doc['file_size']); ?></td>
                                                    <td>
                                                        <?php
                                                        $statusClass = '';
                                                        switch($doc['status']) {
                                                            case 'approved':
                                                                $statusClass = 'badge-success';
                                                                break;
                                                            case 'pending':
                                                                $statusClass = 'badge-warning';
                                                                break;
                                                            case 'rejected':
                                                                $statusClass = 'badge-danger';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $statusClass; ?>">
                                                            <?php echo ucfirst($doc['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($doc['comments'])): ?>
                                                            <button class="btn btn-sm btn-link view-comments" 
                                                                    data-comments="<?php echo htmlspecialchars($doc['comments']); ?>">
                                                                <i class="fas fa-comment"></i> View
                                                            </button>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="../assets/uploads/documents/<?php echo $doc['file_path']; ?>" 
                                                               class="btn btn-outline-primary" target="_blank">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="../assets/uploads/documents/<?php echo $doc['file_path']; ?>" 
                                                               class="btn btn-outline-success" download>
                                                                <i class="fas fa-download"></i>
                                                            </a>
                                                            <?php if ($doc['status'] == 'pending'): ?>
                                                                <form method="POST" style="display: inline;" class="verify-doc-form">
                                                                    <input type="hidden" name="document_id" value="<?php echo $doc['document_id']; ?>">
                                                                    <input type="hidden" name="from_documents" value="1">
                                                                    <button type="button" class="btn btn-outline-info" 
                                                                            onclick="verifyDocument(<?php echo $doc['document_id']; ?>, '<?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?>')">
                                                                        <i class="fas fa-check-circle"></i>
                                                                    </button>
                                                                </form>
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
                    
                    <!-- Attendance Tab -->
                    <div class="tab-pane fade" id="attendance" role="tabpanel">
                        <div class="attendance-tab-content">
                            <h3>Attendance Summary</h3>
                            
                            <div class="attendance-stats">
                                <div class="stat-box small">
                                    <div class="stat-icon">
                                        <i class="fas fa-calendar-check"></i>
                                    </div>
                                    <div class="stat-details">
                                        <span class="stat-value"><?php echo $attendanceSummary['total_days']; ?></span>
                                        <span class="stat-label">Total Days</span>
                                    </div>
                                </div>
                                
                                <div class="stat-box small">
                                    <div class="stat-icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="stat-details">
                                        <span class="stat-value"><?php echo $attendanceSummary['total_hours']; ?></span>
                                        <span class="stat-label">Total Hours</span>
                                    </div>
                                </div>
                                
                                <div class="stat-box small">
                                    <div class="stat-icon">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div class="stat-details">
                                        <span class="stat-value"><?php echo $attendanceSummary['average_hours']; ?></span>
                                        <span class="stat-label">Avg Hours/Day</span>
                                    </div>
                                </div>
                                
                                <div class="stat-box small">
                                    <div class="stat-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="stat-details">
                                        <span class="stat-value"><?php echo $attendanceSummary['verified_days']; ?></span>
                                        <span class="stat-label">Verified Days</span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php
                            // Get recent attendance records
                            $stmt = $pdo->prepare("
                                SELECT * FROM attendance 
                                WHERE student_id = ? 
                                ORDER BY date DESC 
                                LIMIT 20
                            ");
                            $stmt->execute([$studentId]);
                            $attendanceRecords = $stmt->fetchAll();
                            ?>
                            
                            <?php if (empty($attendanceRecords)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-calendar-times"></i>
                                    <h3>No Attendance Records</h3>
                                    <p>This student hasn't logged any attendance yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="attendance-table-container">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Check In</th>
                                                <th>Check Out</th>
                                                <th>Hours</th>
                                                <th>Task Description</th>
                                                <th>Verification Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($attendanceRecords as $record): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                                    <td><?php echo date('H:i', strtotime($record['check_in'])); ?></td>
                                                    <td><?php echo $record['check_out'] ? date('H:i', strtotime($record['check_out'])) : '-'; ?></td>
                                                    <td><?php echo $record['hours_worked']; ?></td>
                                                    <td class="task-cell">
                                                        <?php echo $record['task_description'] ? substr($record['task_description'], 0, 50) . '...' : '-'; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $verifClass = '';
                                                        $verifText = '';
                                                        switch($record['supervisor_verification']) {
                                                            case 'verified':
                                                                $verifClass = 'badge-success';
                                                                $verifText = 'Verified';
                                                                break;
                                                            case 'pending':
                                                                $verifClass = 'badge-warning';
                                                                $verifText = 'Pending';
                                                                break;
                                                            case 'disputed':
                                                                $verifClass = 'badge-danger';
                                                                $verifText = 'Disputed';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $verifClass; ?>">
                                                            <?php echo $verifText; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="attendance.php?action=verify&id=<?php echo $record['attendance_id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-check-circle"></i> Verify
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Evaluations Tab -->
                    <div class="tab-pane fade" id="evaluations" role="tabpanel">
                        <div class="evaluations-tab-content">
                            <div class="tab-header">
                                <h3>Student Evaluations</h3>
                                <a href="evaluations.php?student=<?php echo $studentId; ?>&action=new" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> New Evaluation
                                </a>
                            </div>
                            
                            <?php if (empty($evaluations)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-star"></i>
                                    <h3>No Evaluations Yet</h3>
                                    <p>You haven't submitted any evaluations for this student.</p>
                                    <a href="evaluations.php?student=<?php echo $studentId; ?>&action=new" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Create First Evaluation
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="evaluations-list">
                                    <?php foreach ($evaluations as $eval): ?>
                                        <div class="evaluation-card">
                                            <div class="eval-header">
                                                <h4><?php echo ucfirst($eval['evaluation_type']); ?> Evaluation</h4>
                                                <span class="eval-date"><?php echo date('M d, Y', strtotime($eval['evaluation_date'])); ?></span>
                                            </div>
                                            
                                            <div class="eval-score">
                                                <div class="score-circle">
                                                    <span><?php echo $eval['total_score']; ?>%</span>
                                                </div>
                                                <div class="grade">Grade: <?php echo $eval['grade']; ?></div>
                                            </div>
                                            
                                            <div class="eval-criteria">
                                                <div class="criterion">
                                                    <span class="criterion-name">Technical Skills</span>
                                                    <span class="criterion-value"><?php echo $eval['technical_skills']; ?>/100</span>
                                                </div>
                                                <div class="criterion">
                                                    <span class="criterion-name">Communication</span>
                                                    <span class="criterion-value"><?php echo $eval['communication_skills']; ?>/100</span>
                                                </div>
                                                <div class="criterion">
                                                    <span class="criterion-name">Professionalism</span>
                                                    <span class="criterion-value"><?php echo $eval['professionalism']; ?>/100</span>
                                                </div>
                                                <div class="criterion">
                                                    <span class="criterion-name">Initiative</span>
                                                    <span class="criterion-value"><?php echo $eval['initiative']; ?>/100</span>
                                                </div>
                                                <div class="criterion">
                                                    <span class="criterion-name">Teamwork</span>
                                                    <span class="criterion-value"><?php echo $eval['teamwork']; ?>/100</span>
                                                </div>
                                                <div class="criterion">
                                                    <span class="criterion-name">Problem Solving</span>
                                                    <span class="criterion-value"><?php echo $eval['problem_solving']; ?>/100</span>
                                                </div>
                                                <div class="criterion">
                                                    <span class="criterion-name">Punctuality</span>
                                                    <span class="criterion-value"><?php echo $eval['punctuality']; ?>/100</span>
                                                </div>
                                            </div>
                                            
                                            <?php if ($eval['comments']): ?>
                                                <div class="eval-comments">
                                                    <strong>Comments:</strong>
                                                    <p><?php echo $eval['comments']; ?></p>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="eval-footer">
                                                <a href="evaluations.php?action=view&id=<?php echo $eval['evaluation_id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                                <a href="evaluations.php?action=edit&id=<?php echo $eval['evaluation_id']; ?>" 
                                                   class="btn btn-outline-secondary btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Timeline Tab -->
                    <div class="tab-pane fade" id="timeline" role="tabpanel">
                        <div class="timeline-tab-content">
                            <h3>Attachment Timeline</h3>
                            
                            <div class="timeline-container">
                                <?php foreach ($timeline as $event): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-icon" style="background-color: <?php echo $event['color']; ?>">
                                            <i class="fas <?php echo $event['icon']; ?>"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <div class="timeline-date"><?php echo date('M d, Y', strtotime($event['date'])); ?></div>
                                            <h5><?php echo $event['event']; ?></h5>
                                            <p><?php echo $event['description']; ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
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
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="document_id" id="verify_doc_id">
                            <input type="hidden" name="from_documents" id="from_documents" value="0">
                            
                            <div class="form-group">
                                <label>Document Type</label>
                                <p id="verify_doc_type" class="form-control-static"></p>
                            </div>
                            
                            <div class="form-group">
                                <label>Verification Status</label>
                                <select name="verification_status" class="form-control" required>
                                    <option value="">Select Status</option>
                                    <option value="approved">Approve</option>
                                    <option value="rejected">Reject</option>
                                    <option value="pending">Mark as Pending</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Comments (Optional)</label>
                                <textarea name="verification_comments" class="form-control" rows="4"></textarea>
                                <small class="text-muted">
                                    Provide detailed feedback about the document, especially if rejecting
                                </small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" name="verify_document" class="btn btn-primary">Submit Verification</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Request Document Modal -->
        <div class="modal fade" id="requestDocumentModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="">
                        <div class="modal-header">
                            <h5 class="modal-title">Request Document from Student</h5>
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="student_id" id="request_student_id" value="<?php echo $studentId; ?>">
                            
                            <div class="form-group">
                                <label>Document Type</label>
                                <select name="document_type" class="form-control" required>
                                    <option value="">Select Document Type</option>
                                    <option value="logbook">Logbook</option>
                                    <option value="report">Report</option>
                                    <option value="certificate">Certificate</option>
                                    <option value="letter">Application Letter</option>
                                    <option value="cv">CV</option>
                                    <option value="insurance">Insurance</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Message to Student</label>
                                <textarea name="request_message" class="form-control" rows="4" 
                                          placeholder="Explain what document you need and any specific requirements..." required></textarea>
                                <small class="text-muted">
                                    Be specific about what document you need and any formatting requirements
                                </small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" name="request_document" class="btn btn-primary">Send Request</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
    <?php elseif ($action == 'documents' && $studentId): ?>
        <!-- Documents Overview Page -->
        <?php
        // Get student details
        $stmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.email
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ? AND s.supervisor_id = ?
        ");
        $stmt->execute([$studentId, $supervisorId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            $_SESSION['error'] = "Student not found or not assigned to you.";
            redirect('students.php');
        }
        
        // Get all documents with pagination
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        
        // Get documents with LIMIT and OFFSET using direct values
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
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute([$studentId]);
        $documents = $stmt->fetchAll();
        
        // Get total count for pagination
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM documents WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $totalDocs = $stmt->fetch()['count'];
        $totalPages = ceil($totalDocs / $perPage);
        ?>
        
        <div class="documents-page">
            <div class="page-header">
                <h2>
                    <i class="fas fa-file-alt"></i> 
                    Documents - <?php echo $student['first_name'] . ' ' . $student['last_name']; ?>
                </h2>
                <div class="header-actions">
                    <a href="?action=view&id=<?php echo $studentId; ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Student
                    </a>
                    <button class="btn btn-primary" onclick="verifyAllDocuments(<?php echo $studentId; ?>)">
                        <i class="fas fa-check-double"></i> Verify All Pending
                    </button>
                    <button class="btn btn-info" onclick="exportDocumentList(<?php echo $studentId; ?>)">
                        <i class="fas fa-download"></i> Export List
                    </button>
                </div>
            </div>
            
            <!-- Document Statistics -->
            <div class="document-stats">
                <?php
                $docStats = getDocumentStatus($pdo, $studentId);
                ?>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #3498db;">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $docStats['total']; ?></h3>
                        <p>Total Documents</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #27ae60;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $docStats['approved']; ?></h3>
                        <p>Approved</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #f39c12;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $docStats['pending']; ?></h3>
                        <p>Pending Review</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #e74c3c;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $docStats['rejected']; ?></h3>
                        <p>Rejected</p>
                    </div>
                </div>
            </div>
            
            <!-- Required Documents Checklist -->
            <div class="required-documents">
                <h4>Required Documents Checklist</h4>
                <div class="checklist">
                    <?php 
                    $requiredDocs = ['logbook', 'report', 'certificate', 'letter', 'cv', 'insurance'];
                    foreach ($requiredDocs as $type): 
                    ?>
                        <div class="checklist-item <?php echo isset($docStats['submitted'][$type]) && $docStats['submitted'][$type] ? 'completed' : 'pending'; ?>">
                            <div class="check-icon">
                                <?php if (isset($docStats['submitted'][$type]) && $docStats['submitted'][$type]): ?>
                                    <i class="fas fa-check-circle text-success"></i>
                                <?php else: ?>
                                    <i class="fas fa-circle text-warning"></i>
                                <?php endif; ?>
                            </div>
                            <div class="check-details">
                                <span class="doc-type"><?php echo ucfirst(str_replace('_', ' ', $type)); ?></span>
                                <?php if (isset($docStats['submitted'][$type]) && $docStats['submitted'][$type]): ?>
                                    <span class="doc-status text-success">Submitted</span>
                                <?php else: ?>
                                    <span class="doc-status text-warning">Not Submitted</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!isset($docStats['submitted'][$type]) || !$docStats['submitted'][$type]): ?>
                                <button class="btn btn-sm btn-outline-primary" onclick="requestDocument(<?php echo $studentId; ?>, '<?php echo $type; ?>')">
                                    <i class="fas fa-bell"></i> Remind
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Bulk Verification Form -->
            <form method="POST" action="" id="bulkVerifyForm">
                <input type="hidden" name="student_id" value="<?php echo $studentId; ?>">
                
                <div class="bulk-actions-bar">
                    <div class="bulk-select">
                        <input type="checkbox" id="selectAllDocs" class="select-all">
                        <label for="selectAllDocs">Select All</label>
                    </div>
                    
                    <div class="bulk-options">
                        <select name="bulk_status" class="form-control" required>
                            <option value="">Bulk Action</option>
                            <option value="approved">Approve Selected</option>
                            <option value="rejected">Reject Selected</option>
                        </select>
                        
                        <input type="text" name="bulk_comments" class="form-control" placeholder="Bulk comments (optional)">
                        
                        <button type="submit" name="bulk_verify" class="btn btn-primary">
                            Apply to Selected
                        </button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table documents-table">
                        <thead>
                            <tr>
                                <th width="40">
                                    <input type="checkbox" id="selectAll" class="select-all">
                                </th>
                                <th>Document</th>
                                <th>Type</th>
                                <th>Uploaded</th>
                                <th>Size</th>
                                <th>Status</th>
                                <th>Current Comments</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                                <tr class="document-row <?php echo $doc['status']; ?>">
                                    <td>
                                        <input type="checkbox" name="selected_docs[]" value="<?php echo $doc['document_id']; ?>" 
                                               class="doc-checkbox" <?php echo $doc['status'] == 'pending' ? '' : 'disabled'; ?>>
                                    </td>
                                    <td>
                                        <div class="document-info">
                                            <?php
                                            $ext = strtolower(pathinfo($doc['document_name'], PATHINFO_EXTENSION));
                                            $icon = 'fa-file';
                                            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                                                $icon = 'fa-file-image';
                                            } elseif ($ext == 'pdf') {
                                                $icon = 'fa-file-pdf';
                                            } elseif (in_array($ext, ['doc', 'docx'])) {
                                                $icon = 'fa-file-word';
                                            } elseif (in_array($ext, ['xls', 'xlsx'])) {
                                                $icon = 'fa-file-excel';
                                            }
                                            ?>
                                            <i class="fas <?php echo $icon; ?> file-icon"></i>
                                            <div class="doc-name">
                                                <strong><?php echo htmlspecialchars($doc['document_name']); ?></strong>
                                                <?php if (!empty($doc['description'])): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($doc['description'], 0, 50)); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($doc['uploaded_at'])); ?></td>
                                    <td><?php echo formatFileSize($doc['file_size']); ?></td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        switch($doc['status']) {
                                            case 'approved':
                                                $statusClass = 'badge-success';
                                                break;
                                            case 'pending':
                                                $statusClass = 'badge-warning';
                                                break;
                                            case 'rejected':
                                                $statusClass = 'badge-danger';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>">
                                            <?php echo ucfirst($doc['status']); ?>
                                        </span>
                                        <?php if ($doc['reviewer_first']): ?>
                                            <br><small>by <?php echo $doc['reviewer_first'] . ' ' . $doc['reviewer_last']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="comments-cell">
                                            <?php if (!empty($doc['comments'])): ?>
                                                <span class="comment-text" title="<?php echo htmlspecialchars($doc['comments']); ?>">
                                                    <?php echo substr(htmlspecialchars($doc['comments']), 0, 30) . (strlen($doc['comments']) > 30 ? '...' : ''); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="../assets/uploads/documents/<?php echo $doc['file_path']; ?>" 
                                               class="btn btn-sm btn-outline-info" target="_blank">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="../assets/uploads/documents/<?php echo $doc['file_path']; ?>" 
                                               class="btn btn-sm btn-outline-success" download>
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <?php if ($doc['status'] == 'pending'): ?>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="verifyDocument(<?php echo $doc['document_id']; ?>, '<?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?>', true)">
                                                    <i class="fas fa-check-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($documents)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <div class="empty-state small">
                                            <i class="fas fa-file-alt"></i>
                                            <p>No documents found</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination-container">
                    <nav>
                        <ul class="pagination">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?action=documents&id=<?php echo $studentId; ?>&page=<?php echo $i; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- View Comments Modal -->
<div class="modal fade" id="viewCommentsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reviewer Comments</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="commentsContent" class="bg-light p-3 rounded" style="white-space: pre-wrap;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden CSRF token for AJAX -->
<input type="hidden" id="csrfToken" value="<?php echo generateCsrfToken(); ?>">

<style>
/* Students Page Styles */
.students-container {
    padding: 20px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

.page-header h2 {
    margin: 0;
    color: var(--primary-color);
}

.header-actions {
    display: flex;
    gap: 10px;
}

.search-box {
    position: relative;
}

.search-box input {
    padding: 10px 15px 10px 40px;
    border: 1px solid #ddd;
    border-radius: 8px;
    width: 300px;
}

.search-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
}

/* Stats Cards */
.stats-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
}

.stat-content h3 {
    margin: 0;
    font-size: 28px;
    font-weight: bold;
    color: var(--primary-color);
}

.stat-content p {
    margin: 5px 0 0;
    color: #666;
    font-size: 14px;
}

/* Table Styles */
.table-responsive {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.student-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.student-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

.student-avatar.default {
    background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.student-details {
    display: flex;
    flex-direction: column;
}

.student-details small {
    color: #666;
}

.contact-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
    font-size: 0.9rem;
}

.contact-info i {
    width: 20px;
    color: var(--secondary-color);
}

/* Badges */
.badge {
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 0.8rem;
    font-weight: 500;
    color: white;
}

.badge-success {
    background-color: #28a745;
}

.badge-warning {
    background-color: #ffc107;
    color: #333;
}

.badge-danger {
    background-color: #dc3545;
}

.badge-info {
    background-color: #17a2b8;
}

.badge-primary {
    background-color: #007bff;
}

.badge-secondary {
    background-color: #6c757d;
}

/* Document Summary */
.document-summary {
    text-align: center;
}

.doc-count {
    display: flex;
    gap: 5px;
    justify-content: center;
    margin-bottom: 5px;
}

.doc-approved {
    color: #28a745;
}

.doc-pending {
    color: #ffc107;
}

.doc-rejected {
    color: #dc3545;
}

/* Progress Container */
.progress-container {
    min-width: 150px;
}

.progress {
    height: 8px;
    background-color: #f0f0f0;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 5px;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #007bff, #28a745);
    transition: width 0.3s ease;
    color: white;
    font-size: 0.7rem;
    line-height: 8px;
    text-align: center;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 5px;
    justify-content: center;
    flex-wrap: wrap;
}

.action-buttons .btn {
    padding: 5px 10px;
    font-size: 0.8rem;
    position: relative;
}

.action-buttons .btn .badge {
    position: absolute;
    top: -5px;
    right: -5px;
    font-size: 0.6rem;
    padding: 2px 5px;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.empty-state i {
    font-size: 80px;
    color: #ddd;
    margin-bottom: 20px;
}

.empty-state h3 {
    color: var(--primary-color);
    margin-bottom: 10px;
}

.empty-state p {
    color: #666;
    margin-bottom: 20px;
}

.empty-state.small {
    padding: 30px 20px;
}

.empty-state.small i {
    font-size: 40px;
}

/* Student Details View */
.student-header-card {
    background: linear-gradient(135deg, #2c3e50, #1a2530);
    color: white;
    padding: 30px;
    border-radius: 10px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.student-header-left {
    display: flex;
    align-items: center;
    gap: 20px;
}

.student-large-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid rgba(255,255,255,0.3);
}

.student-large-avatar.default {
    background: rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
}

.student-info h2 {
    color: white;
    margin: 0 0 5px;
}

.student-reg {
    color: rgba(255,255,255,0.8);
    margin: 0 0 10px;
}

.contact-details {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.contact-details span {
    display: flex;
    align-items: center;
    gap: 5px;
    color: rgba(255,255,255,0.8);
}

.student-header-right {
    text-align: right;
}

.status-badge {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 20px;
    font-weight: bold;
    margin-bottom: 10px;
}

.status-badge.badge-primary {
    background: rgba(0, 123, 255, 0.3);
    color: white;
    border: 2px solid #007bff;
}

.status-badge.badge-success {
    background: rgba(40, 167, 69, 0.3);
    border: 2px solid #28a745;
}

.status-badge.badge-info {
    background: rgba(23, 162, 184, 0.3);
    border: 2px solid #17a2b8;
}

.status-badge.badge-secondary {
    background: rgba(108, 117, 125, 0.3);
    border: 2px solid #6c757d;
}

.organization-info {
    font-size: 1.1rem;
    margin-bottom: 10px;
}

.date-info {
    color: rgba(255,255,255,0.8);
}

.days-remaining {
    color: #ffc107;
    font-weight: bold;
    margin-top: 5px;
}

/* Student Quick Stats */
.student-quick-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.stat-box {
    background: white;
    border-radius: 10px;
    padding: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.stat-box.small .stat-icon {
    width: 40px;
    height: 40px;
    font-size: 18px;
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #007bff, #2c3e50);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 20px;
}

.stat-details {
    display: flex;
    flex-direction: column;
}

.stat-value {
    font-size: 20px;
    font-weight: bold;
    color: var(--primary-color);
}

.stat-label {
    font-size: 12px;
    color: #666;
}

/* Quick Actions Bar */
.quick-actions-bar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.action-btn {
    background: white;
    border: 1px solid #eee;
    border-radius: 8px;
    padding: 10px 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--primary-color);
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
    cursor: pointer;
}

.action-btn:hover {
    background: #007bff;
    color: white;
    border-color: #007bff;
    transform: translateY(-2px);
}

.action-btn .badge {
    position: absolute;
    top: -5px;
    right: -5px;
}

/* Tabs */
.student-tabs {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.nav-tabs {
    border-bottom: 2px solid #f0f0f0;
    margin-bottom: 20px;
}

.nav-tabs .nav-link {
    border: none;
    color: #666;
    padding: 10px 20px;
    font-weight: 500;
    position: relative;
}

.nav-tabs .nav-link.active {
    color: #007bff;
    background: none;
}

.nav-tabs .nav-link.active:after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    right: 0;
    height: 2px;
    background: #007bff;
}

.nav-tabs .nav-link i {
    margin-right: 5px;
}

/* Tab Content */
.tab-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

/* Documents Table */
.document-row.pending {
    background-color: rgba(255, 193, 7, 0.05);
}

.document-row.approved {
    background-color: rgba(40, 167, 69, 0.05);
}

.document-row.rejected {
    background-color: rgba(220, 53, 69, 0.05);
}

.document-row:hover {
    background-color: rgba(0, 123, 255, 0.05) !important;
}

.btn-group {
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.btn-group .btn {
    padding: 0.25rem 0.5rem;
}

.btn-group .btn:hover {
    transform: translateY(-2px);
}

/* Comments */
.comment-text {
    cursor: help;
    display: inline-block;
    max-width: 150px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Progress Circle */
.progress-circle {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: conic-gradient(#28a745 0%, #007bff 50%, #f0f0f0 0);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.progress-circle:before {
    content: '';
    position: absolute;
    width: 90px;
    height: 90px;
    background: white;
    border-radius: 50%;
}

.progress-circle span {
    position: relative;
    z-index: 1;
    font-size: 24px;
    font-weight: bold;
    color: var(--primary-color);
}

/* Document Stats */
.document-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 30px;
}

.required-documents {
    background: white;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.required-documents h4 {
    color: var(--primary-color);
    margin-bottom: 15px;
}

.checklist {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 10px;
}

.checklist-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 5px;
    transition: all 0.3s ease;
}

.checklist-item.completed {
    background: #e8f5e9;
}

.checklist-item.pending {
    background: #fff3e0;
}

.check-icon {
    font-size: 1.2rem;
}

.check-details {
    flex: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.doc-type {
    font-weight: 500;
    color: var(--primary-color);
}

.doc-status {
    font-size: 0.8rem;
}

/* Bulk Actions */
.bulk-actions-bar {
    background: white;
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 20px;
    display: flex;
    gap: 20px;
    align-items: center;
    flex-wrap: wrap;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.bulk-select {
    display: flex;
    align-items: center;
    gap: 5px;
}

.bulk-options {
    display: flex;
    gap: 10px;
    flex: 1;
}

.bulk-options select,
.bulk-options input {
    flex: 1;
}

/* Pagination */
.pagination-container {
    margin-top: 20px;
    display: flex;
    justify-content: center;
}

.pagination {
    display: flex;
    gap: 5px;
}

.page-item.active .page-link {
    background-color: #007bff;
    border-color: #007bff;
    color: white;
}

.page-link {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    color: #007bff;
    text-decoration: none;
    transition: all 0.3s ease;
}

.page-link:hover {
    background-color: #f8f9fa;
    border-color: #007bff;
}

/* Responsive */
@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .header-actions {
        flex-wrap: wrap;
    }
    
    .search-box input {
        width: 100%;
    }
    
    .student-header-card {
        flex-direction: column;
        text-align: center;
    }
    
    .student-header-left {
        flex-direction: column;
        text-align: center;
    }
    
    .contact-details {
        justify-content: center;
    }
    
    .student-header-right {
        text-align: center;
    }
    
    .quick-actions-bar {
        justify-content: center;
    }
    
    .bulk-actions-bar {
        flex-direction: column;
    }
    
    .bulk-options {
        flex-direction: column;
    }
    
    .documents-table {
        display: block;
        overflow-x: auto;
    }
    
    .evaluations-list {
        grid-template-columns: 1fr;
    }
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Document verification functions
function verifyDocument(documentId, documentType, fromDocuments = false) {
    $('#verify_doc_id').val(documentId);
    $('#verify_doc_type').text(documentType);
    $('#from_documents').val(fromDocuments ? '1' : '0');
    $('#verifyDocumentModal').modal('show');
}

function requestDocument(studentId, documentType = '') {
    $('#request_student_id').val(studentId);
    if (documentType) {
        $('select[name="document_type"]').val(documentType);
    }
    $('#requestDocumentModal').modal('show');
}

function verifyAllDocuments(studentId) {
    if (confirm('Are you sure you want to verify all pending documents for this student?')) {
        $('#bulkVerifyForm').submit();
    }
}

function exportStudentList() {
    window.location.href = 'export.php?type=students';
}

function exportDocumentList(studentId) {
    window.location.href = 'export.php?type=documents&student=' + studentId;
}

// View comments
function viewComments(comments) {
    $('#commentsContent').text(comments);
    $('#viewCommentsModal').modal('show');
}

$(document).ready(function() {
    // View comments button handler
    $('.view-comments').click(function() {
        viewComments($(this).data('comments'));
    });
    
    // Filter documents
    $('#docStatusFilter, #docTypeFilter, #docSearch').on('change keyup', function() {
        filterDocuments();
    });
    
    // Student search
    $('#studentSearch').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('#studentsTable tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });
    
    // Select all checkboxes
    $('#selectAll, #selectAllDocs').on('change', function() {
        var isChecked = $(this).prop('checked');
        var checkboxes = $(this).closest('form').find('.doc-checkbox:enabled');
        checkboxes.prop('checked', isChecked);
    });
    
    // Update select all when individual checkboxes change
    $('.doc-checkbox').on('change', function() {
        var total = $('.doc-checkbox:enabled').length;
        var checked = $('.doc-checkbox:checked').length;
        $('#selectAll').prop('checked', total === checked && total > 0);
    });
});

function filterDocuments() {
    var status = $('#docStatusFilter').val();
    var type = $('#docTypeFilter').val();
    var search = $('#docSearch').val().toLowerCase();
    
    $('#documentsTable tbody tr').each(function() {
        var show = true;
        
        if (status !== 'all') {
            if ($(this).data('status') !== status) {
                show = false;
            }
        }
        
        if (type !== 'all') {
            if ($(this).data('type') !== type) {
                show = false;
            }
        }
        
        if (search) {
            var name = $(this).data('name');
            if (name && name.indexOf(search) === -1) {
                show = false;
            }
        }
        
        $(this).toggle(show);
    });
}

// Initialize tooltips
$(function() {
    $('[title]').tooltip();
});

// Real-time notifications for document updates
function checkDocumentUpdates() {
    $.ajax({
        url: '../api/notifications.php',
        method: 'GET',
        data: { type: 'document_updates' },
        success: function(response) {
            if (response.has_updates) {
                // Show notification
                if (response.count > 0) {
                    $('#notificationBadge').text(response.count).show();
                }
            }
        }
    });
}

// Check for updates every 30 seconds
setInterval(checkDocumentUpdates, 30000);

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut('slow');
}, 5000);
</script>

<?php include '../includes/footer.php'; ?>