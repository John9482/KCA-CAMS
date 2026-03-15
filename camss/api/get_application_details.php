<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['user_type'] != 'admin') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit();
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid security token'
    ]);
    exit();
}

// Check if application ID is provided
if (!isset($_POST['application_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Application ID is required'
    ]);
    exit();
}

$applicationId = (int)$_POST['application_id'];

try {
    // Get application details
    $sql = "SELECT a.*, 
            u.first_name, u.last_name, u.email, u.phone, u.department, u.course, u.registration_number,
            s.student_number, s.year_of_study, s.semester, s.attachment_status,
            ur.username as reviewed_by_name, ur.first_name as reviewer_first, ur.last_name as reviewer_last,
            sup.first_name as supervisor_first, sup.last_name as supervisor_last, sup.email as supervisor_email
            FROM applications a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN users ur ON a.reviewed_by = ur.user_id
            LEFT JOIN supervisors sp ON s.supervisor_id = sp.supervisor_id
            LEFT JOIN users sup ON sp.user_id = sup.user_id
            WHERE a.application_id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$applicationId]);
    $application = $stmt->fetch();
    
    if (!$application) {
        echo json_encode([
            'success' => false,
            'message' => 'Application not found'
        ]);
        exit();
    }
    
    // Get uploaded documents for this student
    $docStmt = $pdo->prepare("
        SELECT document_id, document_type, document_name, file_path, status, uploaded_at
        FROM documents
        WHERE student_id = ?
        ORDER BY uploaded_at DESC
    ");
    $docStmt->execute([$application['student_id']]);
    $documents = $docStmt->fetchAll();
    
    // Format dates
    $application['created_at_formatted'] = date('F j, Y g:i A', strtotime($application['created_at']));
    $application['start_date_formatted'] = date('F j, Y', strtotime($application['start_date']));
    $application['end_date_formatted'] = date('F j, Y', strtotime($application['end_date']));
    
    if ($application['reviewed_at']) {
        $application['reviewed_at_formatted'] = date('F j, Y g:i A', strtotime($application['reviewed_at']));
    }
    
    echo json_encode([
        'success' => true,
        'application' => $application,
        'documents' => $documents
    ]);
    
} catch (PDOException $e) {
    error_log("Error in get_application.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>