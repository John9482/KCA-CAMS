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
$pageTitle = "Communication";
$breadcrumb = ['Communication'];

// Get assigned students for this supervisor
$assignedStudents = [];
if ($supervisorInfo) {
    $stmt = $pdo->prepare("
        SELECT s.student_id, s.user_id, u.first_name, u.last_name, u.email, 
               s.student_number, s.attachment_status
        FROM students s
        JOIN users u ON s.user_id = u.user_id
        WHERE s.supervisor_id = ?
        ORDER BY u.first_name
    ");
    $stmt->execute([$supervisorInfo['supervisor_id']]);
    $assignedStudents = $stmt->fetchAll();
}

// Handle sending new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $errors = [];
    
    // Validate CSRF token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid security token. Please try again.";
    }
    
    // Validate required fields
    $studentId = (int)($_POST['student_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (empty($studentId)) {
        $errors[] = "Please select a student.";
    }
    
    if (empty($subject)) {
        $errors[] = "Subject is required.";
    }
    
    if (empty($message)) {
        $errors[] = "Message content is required.";
    }
    
    // Verify student is assigned to this supervisor
    $targetStudent = null;
    foreach ($assignedStudents as $student) {
        if ($student['student_id'] == $studentId) {
            $targetStudent = $student;
            break;
        }
    }
    
    if (!$targetStudent) {
        $errors[] = "Selected student is not assigned to you.";
    }
    
    // Handle file upload
    $attachment = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == UPLOAD_ERR_OK) {
        $file = $_FILES['attachment'];
        
        // Check file size (max 5MB)
        $maxSize = 5 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            $errors[] = "File size exceeds maximum allowed size of 5MB.";
        }
        
        // Check file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 
                        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/plain'];
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            $errors[] = "Invalid file type. Allowed types: JPG, PNG, GIF, PDF, DOC, DOCX, XLS, XLSX, TXT";
        }
        
        // Generate unique filename
        if (empty($errors)) {
            // Create messages directory if it doesn't exist
            $uploadDir = '../assets/uploads/messages/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'msg_' . $currentUser['user_id'] . '_' . time() . '_' . uniqid() . '.' . $extension;
            $uploadPath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $attachment = $filename;
            } else {
                $errors[] = "Failed to upload attachment.";
            }
        }
    }
    
    if (empty($errors) && $targetStudent) {
        try {
            // Get student's user_id
            $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
            $stmt->execute([$studentId]);
            $studentUser = $stmt->fetch();
            
            if ($studentUser) {
                // Start transaction
                $pdo->beginTransaction();
                
                // Insert the message
                $sql = "INSERT INTO messages (sender_id, receiver_id, subject, message, attachment, created_at) 
                        VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $currentUser['user_id'],
                    $studentUser['user_id'],
                    $subject,
                    $message,
                    $attachment
                ]);
                
                $messageId = $pdo->lastInsertId();
                
                // Send notification to student
                sendNotification(
                    $pdo,
                    $studentUser['user_id'],
                    'New Message from Supervisor',
                    $subject . ': ' . (strlen($message) > 50 ? substr($message, 0, 50) . '...' : $message),
                    'info',
                    $messageId,
                    'message'
                );
                
                // Log activity
                logActivity($pdo, 'message_sent', "Message sent to student: " . $targetStudent['first_name'] . ' ' . $targetStudent['last_name'], $currentUser['user_id']);
                
                $pdo->commit();
                
                $_SESSION['success'] = "Message sent successfully to " . $targetStudent['first_name'] . " " . $targetStudent['last_name'] . "!";
                header('Location: communication.php?student_id=' . $studentId);
                exit();
                
            } else {
                $errors[] = "Student not found.";
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to send message: " . $e->getMessage();
            error_log("Message send error: " . $e->getMessage());
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
    }
}

// Handle marking message as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_as_read'])) {
    $messageId = (int)($_POST['message_id'] ?? 0);
    if ($messageId > 0) {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE message_id = ? AND receiver_id = ?");
        $stmt->execute([$messageId, $currentUser['user_id']]);
        $_SESSION['success'] = "Message marked as read.";
        header('Location: communication.php');
        exit();
    }
}

// Handle marking all messages as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$currentUser['user_id']]);
    $_SESSION['success'] = "All messages marked as read.";
    header('Location: communication.php');
    exit();
}

// Handle deleting message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    $messageId = (int)($_POST['message_id'] ?? 0);
    if ($messageId > 0) {
        // Check if message belongs to current user
        $stmt = $pdo->prepare("SELECT * FROM messages WHERE message_id = ? AND (sender_id = ? OR receiver_id = ?)");
        $stmt->execute([$messageId, $currentUser['user_id'], $currentUser['user_id']]);
        $message = $stmt->fetch();
        
        if ($message) {
            // Delete attachment if exists
            if (!empty($message['attachment'])) {
                $attachmentPath = '../assets/uploads/messages/' . $message['attachment'];
                if (file_exists($attachmentPath)) {
                    unlink($attachmentPath);
                }
            }
            
            // Delete the message
            $deleteStmt = $pdo->prepare("DELETE FROM messages WHERE message_id = ?");
            $deleteStmt->execute([$messageId]);
            
            logActivity($pdo, 'message_deleted', "Message deleted: ID " . $messageId, $currentUser['user_id']);
            $_SESSION['success'] = "Message deleted.";
        }
        header('Location: communication.php');
        exit();
    }
}

// Get unread message count
$unreadCount = 0;
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
$stmt->execute([$currentUser['user_id']]);
$result = $stmt->fetch();
$unreadCount = $result['count'] ?? 0;

// Get recent conversations with all students
$recentConversations = [];
if (!empty($assignedStudents)) {
    $recentConversations = [];
    foreach ($assignedStudents as $student) {
        // Get last message time for this student
        $stmt = $pdo->prepare("
            SELECT MAX(created_at) as last_message_time
            FROM messages 
            WHERE (sender_id = ? AND receiver_id = ?) 
               OR (sender_id = ? AND receiver_id = ?)
        ");
        $stmt->execute([
            $currentUser['user_id'], 
            $student['user_id'],
            $student['user_id'],
            $currentUser['user_id']
        ]);
        $lastMessage = $stmt->fetch();
        
        // Get unread count from this student
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as unread_count 
            FROM messages 
            WHERE receiver_id = ? AND sender_id = ? AND is_read = 0
        ");
        $stmt->execute([$currentUser['user_id'], $student['user_id']]);
        $unread = $stmt->fetch();
        
        $recentConversations[] = [
            'student_id' => $student['student_id'],
            'student_user_id' => $student['user_id'],
            'first_name' => $student['first_name'],
            'last_name' => $student['last_name'],
            'email' => $student['email'],
            'student_number' => $student['student_number'],
            'last_message_time' => $lastMessage['last_message_time'] ?? null,
            'unread_count' => $unread['unread_count'] ?? 0
        ];
    }
    
    // Sort by last message time (most recent first)
    usort($recentConversations, function($a, $b) {
        if (!$a['last_message_time']) return 1;
        if (!$b['last_message_time']) return -1;
        return strtotime($b['last_message_time']) - strtotime($a['last_message_time']);
    });
}

// Get conversation with specific student (if selected)
$selectedStudentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$selectedStudent = null;
$conversationMessages = [];

if ($selectedStudentId > 0) {
    // Verify student is assigned to this supervisor
    foreach ($assignedStudents as $student) {
        if ($student['student_id'] == $selectedStudentId) {
            $selectedStudent = $student;
            break;
        }
    }
    
    if ($selectedStudent) {
        // Get conversation messages
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   s.first_name as sender_first_name, 
                   s.last_name as sender_last_name,
                   s.user_type as sender_type,
                   r.first_name as receiver_first_name,
                   r.last_name as receiver_last_name,
                   r.user_type as receiver_type
            FROM messages m
            JOIN users s ON m.sender_id = s.user_id
            JOIN users r ON m.receiver_id = r.user_id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) 
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([
            $currentUser['user_id'], 
            $selectedStudent['user_id'],
            $selectedStudent['user_id'],
            $currentUser['user_id']
        ]);
        $conversationMessages = $stmt->fetchAll();
        
        // Mark all messages from this student as read
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $stmt->execute([$selectedStudent['user_id'], $currentUser['user_id']]);
        
        // Update unread count for this conversation
        foreach ($recentConversations as &$conv) {
            if ($conv['student_id'] == $selectedStudentId) {
                $conv['unread_count'] = 0;
            }
        }
    }
}

// Get inbox messages (all messages to supervisor)
$inboxMessages = [];
$stmt = $pdo->prepare("
    SELECT m.*, 
           u.first_name, u.last_name, u.email, u.user_type,
           s.student_number
    FROM messages m
    JOIN users u ON m.sender_id = u.user_id
    LEFT JOIN students s ON u.user_id = s.user_id
    WHERE m.receiver_id = ?
    ORDER BY m.created_at DESC
    LIMIT 50
");
$stmt->execute([$currentUser['user_id']]);
$inboxMessages = $stmt->fetchAll();

// Get sent messages
$sentMessages = [];
$stmt = $pdo->prepare("
    SELECT m.*, 
           u.first_name, u.last_name, u.email, u.user_type,
           s.student_number
    FROM messages m
    JOIN users u ON m.receiver_id = u.user_id
    LEFT JOIN students s ON u.user_id = s.user_id
    WHERE m.sender_id = ?
    ORDER BY m.created_at DESC
    LIMIT 50
");
$stmt->execute([$currentUser['user_id']]);
$sentMessages = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-comments me-2"></i>Communication Center
        </h1>
        <div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                <i class="fas fa-plus-circle"></i> New Message
            </button>
            <form method="POST" class="d-inline">
                <?php echo csrfField(); ?>
                <button type="submit" name="mark_all_read" class="btn btn-outline-primary">
                    <i class="fas fa-check-double"></i> Mark All Read
                </button>
            </form>
        </div>
    </div>

    <!-- Display Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Sidebar for conversation list -->
        <div class="col-md-3">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i> My Students
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge bg-warning text-dark float-end"><?php echo $unreadCount; ?> unread</span>
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if (empty($assignedStudents)): ?>
                            <div class="list-group-item text-center py-4">
                                <i class="fas fa-user-slash fa-2x text-muted mb-2"></i>
                                <p class="mb-0 text-muted">No students assigned yet</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentConversations as $conversation): ?>
                                <?php
                                $isActive = ($selectedStudentId == $conversation['student_id']);
                                $hasUnread = $conversation['unread_count'] > 0;
                                ?>
                                <a href="?student_id=<?php echo $conversation['student_id']; ?>" 
                                   class="list-group-item list-group-item-action <?php echo $isActive ? 'active' : ''; ?>">
                                    <div class="d-flex w-100 justify-content-between">
                                        <div>
                                            <i class="fas fa-user-graduate me-2"></i>
                                            <strong><?php echo htmlspecialchars($conversation['first_name'] . ' ' . $conversation['last_name']); ?></strong>
                                        </div>
                                        <?php if ($hasUnread && !$isActive): ?>
                                            <span class="badge bg-danger"><?php echo $conversation['unread_count']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?php echo htmlspecialchars($conversation['student_number']); ?></small>
                                    <?php if ($conversation['last_message_time']): ?>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i><?php echo time_ago($conversation['last_message_time']); ?>
                                        </small>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Quick stats -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h6 class="card-title mb-0"><i class="fas fa-chart-simple me-2"></i>Statistics</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-users text-primary me-2"></i>
                            <strong>Assigned Students:</strong>
                            <span class="float-end"><?php echo count($assignedStudents); ?></span>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope text-success me-2"></i>
                            <strong>Total Messages:</strong>
                            <span class="float-end"><?php echo count($inboxMessages) + count($sentMessages); ?></span>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope-open text-warning me-2"></i>
                            <strong>Unread:</strong>
                            <span class="float-end"><?php echo $unreadCount; ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Main content area -->
        <div class="col-md-9">
            <?php if ($selectedStudent): ?>
                <!-- Conversation with selected student -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">
                                <i class="fas fa-comments me-2"></i>
                                Conversation with <?php echo htmlspecialchars($selectedStudent['first_name'] . ' ' . $selectedStudent['last_name']); ?>
                            </h5>
                            <small class="text-white-50">
                                Student ID: <?php echo htmlspecialchars($selectedStudent['student_number']); ?> | 
                                Status: <?php echo ucfirst(str_replace('_', ' ', $selectedStudent['attachment_status'])); ?>
                            </small>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark">Student</span>
                        </div>
                    </div>
                    
                    <!-- Messages container -->
                    <div class="card-body message-container" style="max-height: 500px; overflow-y: auto; background-color: #f8f9fa;">
                        <?php if (empty($conversationMessages)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No messages yet</h5>
                                <p class="text-muted">Start a conversation with this student</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                    <i class="fas fa-plus"></i> Send First Message
                                </button>
                            </div>
                        <?php else: ?>
                            <?php foreach ($conversationMessages as $message): ?>
                                <?php 
                                $isSender = $message['sender_id'] == $currentUser['user_id'];
                                $messageClass = $isSender ? 'sent' : 'received';
                                $isUnread = !$message['is_read'] && $message['receiver_id'] == $currentUser['user_id'];
                                ?>
                                <div class="message-bubble <?php echo $messageClass; ?> mb-3">
                                    <div class="message-header">
                                        <strong>
                                            <?php if ($isSender): ?>
                                                You (Supervisor)
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($message['sender_first_name'] . ' ' . $message['sender_last_name']); ?> (Student)
                                            <?php endif; ?>
                                        </strong>
                                        <small class="text-muted ms-2">
                                            <?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?>
                                        </small>
                                        <?php if ($isUnread): ?>
                                            <span class="badge bg-primary ms-2">New</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="message-body">
                                        <h6 class="message-subject"><?php echo htmlspecialchars($message['subject']); ?></h6>
                                        <p class="message-content"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                        
                                        <?php if ($message['attachment']): ?>
                                            <div class="attachment-box">
                                                <i class="fas fa-paperclip me-2"></i>
                                                <a href="../assets/uploads/messages/<?php echo htmlspecialchars($message['attachment']); ?>" 
                                                   target="_blank" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($message['attachment']); ?>
                                                </a>
                                                <small class="text-muted ms-2">
                                                    (<?php 
                                                        $filePath = '../assets/uploads/messages/' . $message['attachment'];
                                                        echo file_exists($filePath) ? formatFileSize(filesize($filePath)) : 'File not found';
                                                    ?>)
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!$isSender && $isUnread): ?>
                                        <div class="message-footer">
                                            <form method="POST" class="d-inline">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="message_id" value="<?php echo $message['message_id']; ?>">
                                                <button type="submit" name="mark_as_read" class="btn btn-sm btn-outline-success">
                                                    <i class="fas fa-check"></i> Mark as Read
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Quick reply form -->
                    <div class="card-footer">
                        <form method="POST" enctype="multipart/form-data" id="quickReplyForm">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="student_id" value="<?php echo $selectedStudentId; ?>">
                            <div class="mb-2">
                                <input type="text" name="subject" class="form-control" placeholder="Subject" required 
                                       value="Re: <?php echo !empty($conversationMessages) ? htmlspecialchars(end($conversationMessages)['subject']) : 'Message from Supervisor'; ?>">
                            </div>
                            <div class="input-group">
                                <textarea name="message" class="form-control" placeholder="Type your reply here..." rows="3" required></textarea>
                                <button type="submit" name="send_message" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Send
                                </button>
                            </div>
                            <div class="mt-2">
                                <input type="file" name="attachment" id="attachment" class="form-control form-control-sm" 
                                       accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt">
                                <small class="text-muted">Max file size: 5MB. Allowed: Images, PDF, DOC, DOCX, XLS, XLSX, TXT</small>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Student Information Card -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h6 class="card-title mb-0"><i class="fas fa-user-graduate me-2"></i>Student Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($selectedStudent['first_name'] . ' ' . $selectedStudent['last_name']); ?></p>
                                <p><strong>Student Number:</strong> <?php echo htmlspecialchars($selectedStudent['student_number']); ?></p>
                                <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($selectedStudent['email']); ?>"><?php echo htmlspecialchars($selectedStudent['email']); ?></a></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Attachment Status:</strong> 
                                    <span class="badge bg-<?php 
                                        switch($selectedStudent['attachment_status']) {
                                            case 'ongoing': echo 'success'; break;
                                            case 'approved': echo 'primary'; break;
                                            case 'pending': echo 'warning'; break;
                                            case 'completed': echo 'secondary'; break;
                                            default: echo 'light';
                                        }
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $selectedStudent['attachment_status'])); ?>
                                    </span>
                                </p>
                                <p><strong>Quick Actions:</strong></p>
                                <div class="btn-group btn-group-sm">
                                    <a href="attendance.php?student_id=<?php echo $selectedStudentId; ?>" class="btn btn-outline-info">
                                        <i class="fas fa-calendar-check"></i> Attendance
                                    </a>
                                    <a href="evaluations.php?student_id=<?php echo $selectedStudentId; ?>" class="btn btn-outline-warning">
                                        <i class="fas fa-star"></i> Evaluate
                                    </a>
                                    <a href="reports.php?student_id=<?php echo $selectedStudentId; ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-chart-bar"></i> Reports
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Tabs for Inbox and Sent -->
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" id="messageTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="inbox-tab" data-bs-toggle="tab" data-bs-target="#inbox" type="button">
                                    <i class="fas fa-inbox me-2"></i>Inbox
                                    <?php if ($unreadCount > 0): ?>
                                        <span class="badge bg-danger ms-2"><?php echo $unreadCount; ?></span>
                                    <?php endif; ?>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="sent-tab" data-bs-toggle="tab" data-bs-target="#sent" type="button">
                                    <i class="fas fa-paper-plane me-2"></i>Sent
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="messageTabsContent">
                            <!-- Inbox Tab -->
                            <div class="tab-pane fade show active" id="inbox" role="tabpanel">
                                <?php if (empty($inboxMessages)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">Your inbox is empty</h5>
                                        <p class="text-muted">When students send you messages, they'll appear here.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>From</th>
                                                    <th>Subject</th>
                                                    <th>Date</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($inboxMessages as $message): ?>
                                                    <?php $isUnread = !$message['is_read']; ?>
                                                    <tr class="<?php echo $isUnread ? 'table-primary' : ''; ?>">
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($message['first_name'] . ' ' . $message['last_name']); ?></strong>
                                                            <br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($message['student_number'] ?? 'Student'); ?></small>
                                                        </td>
                                                        <td>
                                                            <?php echo htmlspecialchars($message['subject']); ?>
                                                            <?php if ($message['attachment']): ?>
                                                                <i class="fas fa-paperclip text-muted ms-1" title="Has attachment"></i>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <small><?php echo time_ago($message['created_at']); ?></small>
                                                            <br>
                                                            <small class="text-muted"><?php echo date('M j, g:i A', strtotime($message['created_at'])); ?></small>
                                                        </td>
                                                        <td>
                                                            <?php if ($isUnread): ?>
                                                                <span class="badge bg-primary">Unread</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary">Read</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group btn-group-sm">
                                                                <?php
                                                                // Get student ID from sender
                                                                $stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id = ?");
                                                                $stmt->execute([$message['sender_id']]);
                                                                $studentMsg = $stmt->fetch();
                                                                $studentMsgId = $studentMsg['student_id'] ?? 0;
                                                                ?>
                                                                <a href="?student_id=<?php echo $studentMsgId; ?>" class="btn btn-outline-primary">
                                                                    <i class="fas fa-reply"></i> Reply
                                                                </a>
                                                                <?php if ($isUnread): ?>
                                                                    <form method="POST" class="d-inline">
                                                                        <?php echo csrfField(); ?>
                                                                        <input type="hidden" name="message_id" value="<?php echo $message['message_id']; ?>">
                                                                        <button type="submit" name="mark_as_read" class="btn btn-outline-success">
                                                                            <i class="fas fa-check"></i>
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
                            
                            <!-- Sent Tab -->
                            <div class="tab-pane fade" id="sent" role="tabpanel">
                                <?php if (empty($sentMessages)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-paper-plane fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No sent messages</h5>
                                        <p class="text-muted">Messages you send to students will appear here.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>To</th>
                                                    <th>Subject</th>
                                                    <th>Date</th>
                                                    <th>Attachment</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($sentMessages as $message): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($message['first_name'] . ' ' . $message['last_name']); ?></strong>
                                                            <br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($message['student_number'] ?? 'Student'); ?></small>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($message['subject']); ?></td>
                                                        <td>
                                                            <small><?php echo time_ago($message['created_at']); ?></small>
                                                            <br>
                                                            <small class="text-muted"><?php echo date('M j, g:i A', strtotime($message['created_at'])); ?></small>
                                                        </td>
                                                        <td>
                                                            <?php if ($message['attachment']): ?>
                                                                <i class="fas fa-paperclip text-success"></i>
                                                                <small>Yes</small>
                                                            <?php else: ?>
                                                                <span class="text-muted">No</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($message['is_read']): ?>
                                                                <span class="badge bg-success">Read</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary">Unread</span>
                                                            <?php endif; ?>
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
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- New Message Modal -->
<div class="modal fade" id="newMessageModal" tabindex="-1" aria-labelledby="newMessageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="newMessageModalLabel">
                        <i class="fas fa-envelope me-2"></i>New Message
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="student_id" class="form-label">Select Student <span class="text-danger">*</span></label>
                        <select class="form-select" id="student_id" name="student_id" required>
                            <option value="">-- Choose a student --</option>
                            <?php foreach ($assignedStudents as $student): ?>
                                <option value="<?php echo $student['student_id']; ?>" 
                                        <?php echo ($selectedStudentId == $student['student_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> 
                                    (<?php echo htmlspecialchars($student['student_number']); ?>) - 
                                    <?php echo ucfirst($student['attachment_status']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($assignedStudents)): ?>
                            <div class="alert alert-warning mt-2">
                                <i class="fas fa-exclamation-triangle"></i>
                                You don't have any assigned students. Please contact administration.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="subject" name="subject" required 
                               placeholder="Enter message subject">
                    </div>
                    
                    <div class="mb-3">
                        <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="message" name="message" rows="8" required 
                                  placeholder="Type your message here..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="modal_attachment" class="form-label">Attachment (Optional)</label>
                        <input type="file" class="form-control" id="modal_attachment" name="attachment" 
                               accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt">
                        <div class="form-text">
                            Maximum file size: 5MB. Allowed: Images, PDF, DOC, DOCX, XLS, XLSX, TXT
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        This message will be sent to the selected student. They will receive a notification.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_message" class="btn btn-primary" <?php echo empty($assignedStudents) ? 'disabled' : ''; ?>>
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.message-container {
    scroll-behavior: smooth;
    background-color: #f8f9fa;
    padding: 15px;
}

.message-bubble {
    position: relative;
    max-width: 80%;
    padding: 12px 15px;
    border-radius: 15px;
    margin-bottom: 15px;
    clear: both;
}

.message-bubble.sent {
    float: right;
    background-color: #007bff;
    color: white;
}

.message-bubble.received {
    float: left;
    background-color: white;
    border: 1px solid #dee2e6;
}

.message-bubble .message-header {
    margin-bottom: 5px;
    font-size: 0.85rem;
}

.message-bubble.sent .message-header,
.message-bubble.sent .message-header small {
    color: rgba(255, 255, 255, 0.9);
}

.message-bubble.sent .message-subject {
    color: white;
    font-weight: bold;
    margin-bottom: 5px;
}

.message-bubble.received .message-subject {
    color: #007bff;
    font-weight: bold;
    margin-bottom: 5px;
}

.message-bubble .message-content {
    margin-bottom: 8px;
    word-wrap: break-word;
}

.message-bubble .attachment-box {
    background-color: rgba(0, 0, 0, 0.05);
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 0.9rem;
}

.message-bubble.sent .attachment-box {
    background-color: rgba(255, 255, 255, 0.1);
}

.message-bubble.sent .attachment-box a {
    color: white;
}

.message-bubble .message-footer {
    margin-top: 8px;
    text-align: right;
}

/* Clear floats after each message */
.message-container::after {
    content: "";
    display: table;
    clear: both;
}

/* Scrollbar styling */
.message-container::-webkit-scrollbar {
    width: 8px;
}

.message-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.message-container::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 10px;
}

.message-container::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Table styling */
.table-primary {
    background-color: rgba(0, 123, 255, 0.1) !important;
}

.table td {
    vertical-align: middle;
}

/* Badge styling */
.badge {
    font-weight: 500;
    padding: 0.35rem 0.65rem;
}

/* Animation for new messages */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.message-bubble {
    animation: fadeIn 0.3s ease-out;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-scroll to bottom of message container
    const messageContainer = document.querySelector('.message-container');
    if (messageContainer) {
        messageContainer.scrollTop = messageContainer.scrollHeight;
    }
    
    // Auto-resize textarea
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    });
    
    // File preview for attachments
    const attachmentInputs = document.querySelectorAll('input[type="file"]');
    attachmentInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                // Check file size
                if (file.size > 5 * 1024 * 1024) {
                    Swal.fire({
                        title: 'File Too Large',
                        text: 'File size exceeds 5MB limit. Please choose a smaller file.',
                        icon: 'error'
                    });
                    this.value = '';
                    return;
                }
                
                // Show filename in tooltip or preview
                const fileInfo = document.createElement('div');
                fileInfo.className = 'alert alert-info mt-2 py-2';
                fileInfo.innerHTML = `
                    <i class="fas fa-paperclip me-2"></i>
                    Selected: ${file.name} (${formatFileSize(file.size)})
                `;
                
                // Remove existing preview
                const existingPreview = this.parentNode.querySelector('.file-preview');
                if (existingPreview) {
                    existingPreview.remove();
                }
                
                fileInfo.classList.add('file-preview');
                this.parentNode.appendChild(fileInfo);
            }
        });
    });
    
    // Format file size
    function formatFileSize(bytes) {
        if (bytes >= 1073741824) {
            return (bytes / 1073741824).toFixed(2) + ' GB';
        } else if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(2) + ' MB';
        } else if (bytes >= 1024) {
            return (bytes / 1024).toFixed(2) + ' KB';
        } else {
            return bytes + ' bytes';
        }
    }
    
    // Quick reply form validation
    const quickReplyForm = document.getElementById('quickReplyForm');
    if (quickReplyForm) {
        quickReplyForm.addEventListener('submit', function(e) {
            const subject = this.querySelector('[name="subject"]').value.trim();
            const message = this.querySelector('[name="message"]').value.trim();
            
            if (!subject || !message) {
                e.preventDefault();
                Swal.fire({
                    title: 'Incomplete Form',
                    text: 'Please fill in both subject and message fields.',
                    icon: 'warning',
                    confirmButtonColor: '#007bff'
                });
            }
        });
    }
    
    // Auto-open new message modal if there's an error
    <?php if (!empty($errors) && isset($_POST['send_message'])): ?>
        const modal = new bootstrap.Modal(document.getElementById('newMessageModal'));
        modal.show();
    <?php endif; ?>
    
    // Real-time check for new messages
    let lastUpdate = Date.now();
    function checkForNewMessages() {
        fetch('check_new_messages.php?last_update=' + lastUpdate)
            .then(response => response.json())
            .then(data => {
                if (data.has_new) {
                    // Show notification
                    if (Notification.permission === 'granted') {
                        new Notification('New Message', {
                            body: 'You have new messages from students',
                            icon: '/favicon.ico'
                        });
                    }
                    
                    // Update badge
                    const badge = document.querySelector('.badge.bg-warning');
                    if (badge) {
                        const currentCount = parseInt(badge.textContent) || 0;
                        badge.textContent = currentCount + 1;
                    }
                }
                lastUpdate = Date.now();
            })
            .catch(error => console.error('Error checking for new messages:', error));
    }
    
    // Check every 30 seconds
    if (window.location.pathname.includes('communication.php')) {
        setInterval(checkForNewMessages, 30000);
    }
    
    // Request notification permission
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
    
    // Tab functionality
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('tab')) {
        const tabId = urlParams.get('tab');
        const tabButton = document.querySelector(`[data-bs-target="#${tabId}"]`);
        if (tabButton) {
            const tab = new bootstrap.Tab(tabButton);
            tab.show();
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>