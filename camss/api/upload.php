<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$currentUser = getCurrentUser($pdo);
$response = ['success' => false, 'message' => ''];

// Get student info for student users
$studentInfo = null;
if ($_SESSION['user_type'] == 'student') {
    $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
}

// Handle different upload types
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? 'upload_document';
    
    switch ($action) {
        case 'upload_document':
            uploadDocument($pdo, $currentUser, $studentInfo);
            break;
            
        case 'upload_profile_picture':
            uploadProfilePicture($pdo, $currentUser);
            break;
            
        case 'upload_attachment':
            uploadAttachment($pdo, $currentUser);
            break;
            
        case 'delete_file':
            deleteFile($pdo, $currentUser);
            break;
            
        case 'get_uploaded_files':
            getUploadedFiles($pdo, $currentUser, $studentInfo);
            break;
            
        default:
            $response['message'] = 'Invalid action';
            echo json_encode($response);
            exit();
    }
} else {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
}

/**
 * Upload document for student
 */
function uploadDocument($pdo, $currentUser, $studentInfo) {
    global $response;
    
    // Check if user is a student
    if ($_SESSION['user_type'] != 'student') {
        $response['message'] = 'Only students can upload documents';
        echo json_encode($response);
        return;
    }
    
    // Check if student has submitted application
    if (!$studentInfo || $studentInfo['attachment_status'] == 'not_applied') {
        $response['message'] = 'You must submit an application before uploading documents';
        echo json_encode($response);
        return;
    }
    
    // Validate file upload
    if (!isset($_FILES['document']) || $_FILES['document']['error'] != 0) {
        $response['message'] = 'No file uploaded or upload error';
        echo json_encode($response);
        return;
    }
    
    $file = $_FILES['document'];
    $document_type = $_POST['document_type'] ?? 'other';
    $description = $_POST['description'] ?? '';
    
    // Validate document type
    $allowed_types = ['logbook', 'report', 'certificate', 'letter', 'cv', 'insurance', 'other'];
    if (!in_array($document_type, $allowed_types)) {
        $response['message'] = 'Invalid document type';
        echo json_encode($response);
        return;
    }
    
    // Validate file
    $validation = validateStudentDocument($file, $document_type);
    if (is_array($validation) && !empty($validation)) {
        $response['message'] = implode(', ', $validation);
        echo json_encode($response);
        return;
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'doc_' . $studentInfo['student_id'] . '_' . $document_type . '_' . time() . '.' . $extension;
    $upload_path = '../assets/uploads/documents/' . $filename;
    
    // Create uploads directory if it doesn't exist
    if (!file_exists('../assets/uploads/documents/')) {
        mkdir('../assets/uploads/documents/', 0777, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        try {
            // Insert document record
            $stmt = $pdo->prepare("
                INSERT INTO documents (
                    student_id, document_type, document_name, file_path, 
                    file_size, file_type, status, uploaded_at
                ) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            $stmt->execute([
                $studentInfo['student_id'],
                $document_type,
                $file['name'],
                $filename,
                $file['size'],
                $file['type']
            ]);
            
            $document_id = $pdo->lastInsertId();
            
            // Send notification to supervisor if assigned
            if ($studentInfo['supervisor_id']) {
                $supervisor = getSupervisorInfo($pdo, $studentInfo['supervisor_id']);
                if ($supervisor) {
                    sendNotification(
                        $pdo,
                        $supervisor['user_id'],
                        'New Document Uploaded',
                        $currentUser['first_name'] . ' ' . $currentUser['last_name'] . 
                        ' has uploaded a new ' . $document_type . ' document.',
                        'info',
                        $document_id,
                        'document'
                    );
                }
            }
            
            // Send notification to admins
            $admins = $pdo->query("SELECT user_id FROM users WHERE user_type = 'admin' AND status = 'active'")->fetchAll();
            foreach ($admins as $admin) {
                sendNotification(
                    $pdo,
                    $admin['user_id'],
                    'Student Document Uploaded',
                    'Student ' . $currentUser['first_name'] . ' ' . $currentUser['last_name'] . 
                    ' has uploaded a new document (' . $document_type . ').',
                    'info',
                    $document_id,
                    'document'
                );
            }
            
            // Log activity
            logActivity($pdo, 'document_upload', 
                "Uploaded $document_type document: " . $file['name'], 
                $currentUser['user_id']
            );
            
            $response['success'] = true;
            $response['message'] = 'Document uploaded successfully';
            $response['document'] = [
                'id' => $document_id,
                'name' => $file['name'],
                'type' => $document_type,
                'size' => formatFileSize($file['size']),
                'uploaded_at' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            // Delete uploaded file if database insert fails
            if (file_exists($upload_path)) {
                unlink($upload_path);
            }
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
    } else {
        $response['message'] = 'Failed to upload file';
    }
    
    echo json_encode($response);
}

/**
 * Upload profile picture
 */
function uploadProfilePicture($pdo, $currentUser) {
    global $response;
    
    if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] != 0) {
        $response['message'] = 'No file uploaded or upload error';
        echo json_encode($response);
        return;
    }
    
    $file = $_FILES['profile_picture'];
    
    // Validate file
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($file['type'], $allowed_types)) {
        $response['message'] = 'Only JPG, PNG, and GIF images are allowed';
        echo json_encode($response);
        return;
    }
    
    if ($file['size'] > $max_size) {
        $response['message'] = 'File size must be less than 2MB';
        echo json_encode($response);
        return;
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $currentUser['user_id'] . '_' . time() . '.' . $extension;
    $upload_path = '../assets/uploads/profiles/' . $filename;
    
    // Create profiles directory if it doesn't exist
    if (!file_exists('../assets/uploads/profiles/')) {
        mkdir('../assets/uploads/profiles/', 0777, true);
    }
    
    // Delete old profile picture if exists
    if ($currentUser['profile_image'] && $currentUser['profile_image'] != 'default.png') {
        $old_path = '../assets/uploads/profiles/' . $currentUser['profile_image'];
        if (file_exists($old_path)) {
            unlink($old_path);
        }
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        try {
            // Update database
            $stmt = $pdo->prepare("UPDATE users SET profile_image = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$filename, $currentUser['user_id']]);
            
            // Update session
            $_SESSION['profile_image'] = $filename;
            
            // Log activity
            logActivity($pdo, 'profile_picture_upload', 
                "Uploaded new profile picture", 
                $currentUser['user_id']
            );
            
            $response['success'] = true;
            $response['message'] = 'Profile picture updated successfully';
            $response['filename'] = $filename;
            $response['url'] = '../assets/uploads/profiles/' . $filename;
            
        } catch (Exception $e) {
            // Delete uploaded file if database update fails
            if (file_exists($upload_path)) {
                unlink($upload_path);
            }
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
    } else {
        $response['message'] = 'Failed to upload file';
    }
    
    echo json_encode($response);
}

/**
 * Upload message attachment
 */
function uploadAttachment($pdo, $currentUser) {
    global $response;
    
    if (!isset($_FILES['attachment']) || $_FILES['attachment']['error'] != 0) {
        $response['message'] = 'No file uploaded or upload error';
        echo json_encode($response);
        return;
    }
    
    $file = $_FILES['attachment'];
    $message_id = $_POST['message_id'] ?? 0;
    
    // Validate file
    $allowed_types = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'image/jpeg',
        'image/png',
        'text/plain'
    ];
    $max_size = 10 * 1024 * 1024; // 10MB
    
    if (!in_array($file['type'], $allowed_types)) {
        $response['message'] = 'Allowed file types: PDF, Word, JPEG, PNG, TXT';
        echo json_encode($response);
        return;
    }
    
    if ($file['size'] > $max_size) {
        $response['message'] = 'File size must be less than 10MB';
        echo json_encode($response);
        return;
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'attachment_' . $currentUser['user_id'] . '_' . time() . '.' . $extension;
    $upload_path = '../assets/uploads/attachments/' . $filename;
    
    // Create attachments directory if it doesn't exist
    if (!file_exists('../assets/uploads/attachments/')) {
        mkdir('../assets/uploads/attachments/', 0777, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        try {
            // Update message with attachment (if message_id provided)
            if ($message_id) {
                $stmt = $pdo->prepare("UPDATE messages SET attachment = ? WHERE message_id = ? AND sender_id = ?");
                $stmt->execute([$filename, $message_id, $currentUser['user_id']]);
            }
            
            // Log activity
            logActivity($pdo, 'attachment_upload', 
                "Uploaded attachment: " . $file['name'], 
                $currentUser['user_id']
            );
            
            $response['success'] = true;
            $response['message'] = 'Attachment uploaded successfully';
            $response['filename'] = $filename;
            $response['url'] = '../assets/uploads/attachments/' . $filename;
            $response['size'] = formatFileSize($file['size']);
            
        } catch (Exception $e) {
            // Delete uploaded file if database update fails
            if (file_exists($upload_path)) {
                unlink($upload_path);
            }
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
    } else {
        $response['message'] = 'Failed to upload file';
    }
    
    echo json_encode($response);
}

/**
 * Delete uploaded file
 */
function deleteFile($pdo, $currentUser) {
    global $response;
    
    $file_type = $_POST['file_type'] ?? '';
    $file_id = $_POST['file_id'] ?? 0;
    $filename = $_POST['filename'] ?? '';
    
    if (!$file_type || !$filename) {
        $response['message'] = 'Missing parameters';
        echo json_encode($response);
        return;
    }
    
    // Determine file path based on type
    switch ($file_type) {
        case 'document':
            $file_path = '../assets/uploads/documents/' . $filename;
            $table = 'documents';
            $id_field = 'document_id';
            break;
            
        case 'profile_picture':
            $file_path = '../assets/uploads/profiles/' . $filename;
            $table = 'users';
            $id_field = 'user_id';
            break;
            
        case 'attachment':
            $file_path = '../assets/uploads/attachments/' . $filename;
            $table = 'messages';
            $id_field = 'message_id';
            break;
            
        default:
            $response['message'] = 'Invalid file type';
            echo json_encode($response);
            return;
    }
    
    // Check if file exists
    if (!file_exists($file_path)) {
        $response['message'] = 'File not found';
        echo json_encode($response);
        return;
    }
    
    try {
        // Verify ownership and delete from database
        if ($file_type == 'document') {
            // Check if document belongs to student
            $stmt = $pdo->prepare("
                SELECT d.* FROM documents d
                JOIN students s ON d.student_id = s.student_id
                WHERE d.document_id = ? AND s.user_id = ?
            ");
            $stmt->execute([$file_id, $currentUser['user_id']]);
            $document = $stmt->fetch();
            
            if (!$document) {
                $response['message'] = 'You do not have permission to delete this file';
                echo json_encode($response);
                return;
            }
            
            // Delete from database
            $stmt = $pdo->prepare("DELETE FROM documents WHERE document_id = ?");
            $stmt->execute([$file_id]);
            
        } elseif ($file_type == 'profile_picture') {
            // Check if it's the user's own profile picture
            if ($currentUser['profile_image'] != $filename) {
                $response['message'] = 'You can only delete your own profile picture';
                echo json_encode($response);
                return;
            }
            
            // Update database to default
            $stmt = $pdo->prepare("UPDATE users SET profile_image = 'default.png' WHERE user_id = ?");
            $stmt->execute([$currentUser['user_id']]);
            
        } elseif ($file_type == 'attachment') {
            // Check if attachment belongs to user's message
            $stmt = $pdo->prepare("SELECT * FROM messages WHERE message_id = ? AND sender_id = ?");
            $stmt->execute([$file_id, $currentUser['user_id']]);
            $message = $stmt->fetch();
            
            if (!$message) {
                $response['message'] = 'You do not have permission to delete this file';
                echo json_encode($response);
                return;
            }
            
            // Update message to remove attachment
            $stmt = $pdo->prepare("UPDATE messages SET attachment = NULL WHERE message_id = ?");
            $stmt->execute([$file_id]);
        }
        
        // Delete physical file
        if (unlink($file_path)) {
            // Log activity
            logActivity($pdo, 'file_delete', 
                "Deleted $file_type: " . $filename, 
                $currentUser['user_id']
            );
            
            $response['success'] = true;
            $response['message'] = 'File deleted successfully';
        } else {
            $response['message'] = 'Failed to delete file';
        }
        
    } catch (Exception $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
    
    echo json_encode($response);
}

/**
 * Get uploaded files for user
 */
function getUploadedFiles($pdo, $currentUser, $studentInfo) {
    global $response;
    
    $file_type = $_GET['file_type'] ?? 'documents';
    
    switch ($file_type) {
        case 'documents':
            if ($_SESSION['user_type'] != 'student' || !$studentInfo) {
                $response['message'] = 'Only students can view documents';
                echo json_encode($response);
                return;
            }
            
            $stmt = $pdo->prepare("
                SELECT * FROM documents 
                WHERE student_id = ? 
                ORDER BY uploaded_at DESC
            ");
            $stmt->execute([$studentInfo['student_id']]);
            $files = $stmt->fetchAll();
            
            foreach ($files as &$file) {
                $file['formatted_size'] = formatFileSize($file['file_size']);
                $file['uploaded_at_formatted'] = date('M d, Y H:i', strtotime($file['uploaded_at']));
                $file['url'] = '../assets/uploads/documents/' . $file['file_path'];
            }
            
            $response['success'] = true;
            $response['files'] = $files;
            break;
            
        case 'attachments':
            $stmt = $pdo->prepare("
                SELECT message_id, attachment as filename, created_at
                FROM messages 
                WHERE sender_id = ? AND attachment IS NOT NULL
                ORDER BY created_at DESC
            ");
            $stmt->execute([$currentUser['user_id']]);
            $files = $stmt->fetchAll();
            
            foreach ($files as &$file) {
                $file_path = '../assets/uploads/attachments/' . $file['filename'];
                $file['size'] = file_exists($file_path) ? filesize($file_path) : 0;
                $file['formatted_size'] = formatFileSize($file['size']);
                $file['created_at_formatted'] = date('M d, Y H:i', strtotime($file['created_at']));
                $file['url'] = $file_path;
            }
            
            $response['success'] = true;
            $response['files'] = $files;
            break;
            
        default:
            $response['message'] = 'Invalid file type';
    }
    
    echo json_encode($response);
}
?>