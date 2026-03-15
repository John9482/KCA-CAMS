<?php
/**
 * CAMS - Comprehensive Attachment Management System
 * Complete Core Functions Library
 */

// ============================================
// SECURITY & SANITIZATION FUNCTIONS
// ============================================

/**
 * Sanitize input data to prevent XSS attacks
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Generate a random string for tokens, passwords, etc.
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Hash password securely
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password against hash
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token field for forms
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

// ============================================
// SESSION & AUTHENTICATION FUNCTIONS
// ============================================

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user data with all related information
 */
function getCurrentUser($pdo) {
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND status IN ('active', 'pending')");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Get additional info based on user type
            if ($user['user_type'] == 'student') {
                $stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
                $stmt->execute([$user['user_id']]);
                $user['student_info'] = $stmt->fetch();
                
                // Get supervisor info if assigned
                if ($user['student_info'] && $user['student_info']['supervisor_id']) {
                    $stmt = $pdo->prepare("
                        SELECT u.first_name, u.last_name, u.email, u.phone, s.designation, s.department
                        FROM supervisors s
                        JOIN users u ON s.user_id = u.user_id
                        WHERE s.supervisor_id = ?
                    ");
                    $stmt->execute([$user['student_info']['supervisor_id']]);
                    $user['supervisor'] = $stmt->fetch();
                }
                
                // Get latest application
                if ($user['student_info']) {
                    $stmt = $pdo->prepare("
                        SELECT * FROM applications 
                        WHERE student_id = ? 
                        ORDER BY created_at DESC LIMIT 1
                    ");
                    $stmt->execute([$user['student_info']['student_id']]);
                    $user['latest_application'] = $stmt->fetch();
                }
                
            } elseif ($user['user_type'] == 'supervisor') {
                $stmt = $pdo->prepare("SELECT s.* FROM supervisors s WHERE s.user_id = ?");
                $stmt->execute([$user['user_id']]);
                $user['supervisor_info'] = $stmt->fetch();
                
                // Get assigned students count
                if ($user['supervisor_info']) {
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as count FROM students 
                        WHERE supervisor_id = ? AND attachment_status IN ('ongoing', 'approved')
                    ");
                    $stmt->execute([$user['supervisor_info']['supervisor_id']]);
                    $user['assigned_students_count'] = $stmt->fetch()['count'];
                }
            }
        }
        
        return $user;
        
    } catch (PDOException $e) {
        error_log("Error in getCurrentUser: " . $e->getMessage());
        return null;
    }
}

/**
 * Redirect user to specified URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Check if user has required permission
 */
function hasPermission($requiredType) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userType = $_SESSION['user_type'] ?? '';
    
    // Admin has all permissions
    if ($userType == 'admin') {
        return true;
    }
    
    // Check specific permission
    if (is_array($requiredType)) {
        return in_array($userType, $requiredType);
    }
    
    return $userType == $requiredType;
}

/**
 * Require specific permission or redirect
 */
function requirePermission($requiredType, $redirectUrl = '../login.php') {
    if (!hasPermission($requiredType)) {
        $_SESSION['error'] = "You don't have permission to access this page.";
        redirect($redirectUrl);
    }
}

// ============================================
// USER MANAGEMENT FUNCTIONS
// ============================================

/**
 * Get user by ID
 */
function getUserById($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in getUserById: " . $e->getMessage());
        return null;
    }
}

/**
 * Get student by user ID
 */
function getStudentByUserId($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in getStudentByUserId: " . $e->getMessage());
        return null;
    }
}

/**
 * Get student by student ID
 */
function getStudentById($pdo, $studentId) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.department, u.course 
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ?
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in getStudentById: " . $e->getMessage());
        return null;
    }
}

/**
 * Get supervisor by user ID
 */
function getSupervisorByUserId($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT s.* FROM supervisors s WHERE s.user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in getSupervisorByUserId: " . $e->getMessage());
        return null;
    }
}

/**
 * Get supervisor by supervisor ID
 */
function getSupervisorById($pdo, $supervisorId) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.email, u.phone 
            FROM supervisors s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
        ");
        $stmt->execute([$supervisorId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in getSupervisorById: " . $e->getMessage());
        return null;
    }
}

/**
 * Get supervisor information (alias for getSupervisorById)
 */
function getSupervisorInfo($pdo, $supervisorId) {
    return getSupervisorById($pdo, $supervisorId);
}

/**
 * Check if username exists
 */
function usernameExists($pdo, $username) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    } catch (PDOException $e) {
        error_log("Error in usernameExists: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if email exists
 */
function emailExists($pdo, $email) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    } catch (PDOException $e) {
        error_log("Error in emailExists: " . $e->getMessage());
        return false;
    }
}

/**
 * Validate email format
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate KCA email based on user type - CORRECTED VERSION
 * This is the only declaration of this function
 */
function validateKCAEmail($email, $userType = 'student') {
    if (!validateEmail($email)) {
        return false;
    }
    
    // Define domains for each user type
    $domains = [
        'student' => '@students.kca.ac.ke',
        'supervisor' => '@kca.ac.ke',
        'admin' => '@kca.ac.ke'
    ];
    
    // Check if email ends with appropriate domain
    if (isset($domains[$userType])) {
        return substr($email, -strlen($domains[$userType])) === $domains[$userType];
    }
    
    return false;
}

/**
 * Generate KCA email based on username and user type
 */
function generateKCAEmail($username, $userType = 'student') {
    $domains = [
        'student' => '@students.kca.ac.ke',
        'supervisor' => '@kca.ac.ke',
        'admin' => '@kca.ac.ke'
    ];
    
    return $username . $domains[$userType];
}

/**
 * Get student by student number
 */
function getStudentByNumber($pdo, $studentNumber) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_number = ?");
        $stmt->execute([$studentNumber]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in getStudentByNumber: " . $e->getMessage());
        return null;
    }
}

/**
 * Get supervisor by staff ID
 */
function getSupervisorByStaffId($pdo, $staffId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM supervisors WHERE staff_id = ?");
        $stmt->execute([$staffId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in getSupervisorByStaffId: " . $e->getMessage());
        return null;
    }
}

// ============================================
// APPLICATION MANAGEMENT FUNCTIONS
// ============================================

/**
 * Get all applications with filters for admin
 */
function getApplications($pdo, $statusFilter = 'all', $searchQuery = '', $limit = 10, $offset = 0) {
    try {
        $params = [];
        
        $sql = "SELECT a.*, 
                u.first_name, u.last_name, u.email, u.phone, u.department, u.course,
                s.student_number, s.year_of_study, s.semester,
                s.attachment_status,
                ur.username as reviewed_by_name, ur.first_name as reviewer_first, ur.last_name as reviewer_last
                FROM applications a
                JOIN students s ON a.student_id = s.student_id
                JOIN users u ON s.user_id = u.user_id
                LEFT JOIN users ur ON a.reviewed_by = ur.user_id
                WHERE 1=1";
        
        // Apply status filter
        if ($statusFilter != 'all') {
            $sql .= " AND a.status = ?";
            $params[] = $statusFilter;
        }
        
        // Apply search filter
        if (!empty($searchQuery)) {
            $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? 
                    OR a.organization_name LIKE ? OR s.student_number LIKE ?)";
            $searchTerm = "%$searchQuery%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        // Add ordering
        $sql .= " ORDER BY a.created_at DESC";
        
        // Add limit and offset for pagination
        if ($limit > 0) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Error in getApplications: " . $e->getMessage());
        return [];
    }
}

/**
 * Get total applications count for pagination
 */
function getTotalApplications($pdo, $statusFilter = 'all', $searchQuery = '') {
    try {
        $params = [];
        
        $sql = "SELECT COUNT(*) as total FROM applications a
                JOIN students s ON a.student_id = s.student_id
                JOIN users u ON s.user_id = u.user_id
                WHERE 1=1";
        
        if ($statusFilter != 'all') {
            $sql .= " AND a.status = ?";
            $params[] = $statusFilter;
        }
        
        if (!empty($searchQuery)) {
            $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? 
                    OR a.organization_name LIKE ? OR s.student_number LIKE ?)";
            $searchTerm = "%$searchQuery%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
        
    } catch (PDOException $e) {
        error_log("Error in getTotalApplications: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get application by ID
 */
function getApplicationById($pdo, $applicationId) {
    try {
        $sql = "SELECT a.*, 
                u.first_name, u.last_name, u.email, u.phone, u.department, u.course, u.registration_number,
                s.student_number, s.year_of_study, s.semester, s.attachment_status,
                ur.username as reviewed_by_name, ur.email as reviewed_by_email,
                sp.first_name as supervisor_first, sp.last_name as supervisor_last,
                sp.email as supervisor_email, sp.phone as supervisor_phone
                FROM applications a
                JOIN students s ON a.student_id = s.student_id
                JOIN users u ON s.user_id = u.user_id
                LEFT JOIN users ur ON a.reviewed_by = ur.user_id
                LEFT JOIN supervisors sup ON s.supervisor_id = sup.supervisor_id
                LEFT JOIN users sp ON sup.user_id = sp.user_id
                WHERE a.application_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$applicationId]);
        return $stmt->fetch();
        
    } catch (PDOException $e) {
        error_log("Error in getApplicationById: " . $e->getMessage());
        return null;
    }
}

/**
 * Get application statistics for dashboard
 */
function getApplicationStats($pdo) {
    try {
        $stats = [
            'total' => 0,
            'pending' => 0,
            'under_review' => 0,
            'approved' => 0,
            'rejected' => 0,
            'requires_revision' => 0
        ];
        
        $sql = "SELECT status, COUNT(*) as count FROM applications GROUP BY status";
        $stmt = $pdo->query($sql);
        $results = $stmt->fetchAll();
        
        foreach ($results as $row) {
            $stats[$row['status']] = $row['count'];
            $stats['total'] += $row['count'];
        }
        
        return $stats;
        
    } catch (PDOException $e) {
        error_log("Error in getApplicationStats: " . $e->getMessage());
        return $stats;
    }
}

/**
 * Get pending applications count
 */
function getPendingApplicationsCount($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM applications WHERE status IN ('pending', 'under_review')");
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error in getPendingApplicationsCount: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get pending applications for dashboard
 */
function getPendingApplications($pdo, $limit = 5) {
    try {
        $stmt = $pdo->prepare("
            SELECT a.*, u.first_name, u.last_name, u.email, s.student_number
            FROM applications a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE a.status IN ('pending', 'under_review')
            ORDER BY a.created_at ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error in getPendingApplications: " . $e->getMessage());
        return [];
    }
}

/**
 * Get student's applications
 */
function getStudentApplications($pdo, $studentId) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM applications 
            WHERE student_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error in getStudentApplications: " . $e->getMessage());
        return [];
    }
}

/**
 * Get latest application for a student
 */
function getLatestApplication($pdo, $studentId) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM applications 
            WHERE student_id = ? 
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error in getLatestApplication: " . $e->getMessage());
        return null;
    }
}

/**
 * Get latest application status (alias for getLatestApplication)
 */
function getLatestApplicationStatus($pdo, $studentId) {
    return getLatestApplication($pdo, $studentId);
}

/**
 * Check if student has already applied
 */
function hasApplied($pdo, $studentId) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM applications 
            WHERE student_id = ? AND status IN ('pending', 'under_review', 'approved')
        ");
        $stmt->execute([$studentId]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    } catch (PDOException $e) {
        error_log("Error in hasApplied: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if student can apply
 */
function canApply($pdo, $studentId) {
    try {
        $stmt = $pdo->prepare("SELECT attachment_status FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$student) return false;
        
        // Can apply if not applied, rejected, or completed
        return in_array($student['attachment_status'], ['not_applied', 'rejected', 'completed']);
        
    } catch (PDOException $e) {
        error_log("Error in canApply: " . $e->getMessage());
        return false;
    }
}

/**
 * Submit new application
 */
function submitApplication($pdo, $studentId, $data, $files = []) {
    try {
        $pdo->beginTransaction();
        
        // Calculate duration
        $start = new DateTime($data['start_date']);
        $end = new DateTime($data['end_date']);
        $duration = $start->diff($end)->days;
        
        // Insert application
        $sql = "INSERT INTO applications (
            student_id, organization_name, organization_address, organization_contact,
            supervisor_name, supervisor_email, supervisor_phone,
            start_date, end_date, attachment_duration, learning_objectives,
            application_letter, cv, insurance, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $studentId,
            $data['organization_name'],
            $data['organization_address'],
            $data['organization_contact'],
            $data['supervisor_name'],
            $data['supervisor_email'],
            $data['supervisor_phone'] ?? null,
            $data['start_date'],
            $data['end_date'],
            $duration,
            $data['learning_objectives'],
            $files['application_letter'] ?? null,
            $files['cv'] ?? null,
            $files['insurance'] ?? null
        ]);
        
        $applicationId = $pdo->lastInsertId();
        
        // Update student status
        $stmt = $pdo->prepare("
            UPDATE students 
            SET attachment_status = 'pending', application_date = NOW() 
            WHERE student_id = ?
        ");
        $stmt->execute([$studentId]);
        
        // Create document records for uploaded files
        $documentTypes = [
            'application_letter' => 'letter',
            'cv' => 'cv',
            'insurance' => 'insurance'
        ];
        
        foreach ($documentTypes as $field => $type) {
            if (isset($files[$field]) && !empty($files[$field])) {
                $docStmt = $pdo->prepare("
                    INSERT INTO documents (student_id, document_type, document_name, file_path, status, uploaded_at)
                    VALUES (?, ?, ?, ?, 'pending', NOW())
                ");
                $docStmt->execute([
                    $studentId,
                    $type,
                    ucfirst(str_replace('_', ' ', $field)),
                    $files[$field]
                ]);
            }
        }
        
        // Notify all admins
        $adminStmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND status = 'active'");
        $adminStmt->execute();
        $admins = $adminStmt->fetchAll();
        
        $studentInfo = getStudentById($pdo, $studentId);
        
        foreach ($admins as $admin) {
            sendNotification(
                $pdo,
                $admin['user_id'],
                'New Application Submitted',
                "Student {$studentInfo['first_name']} {$studentInfo['last_name']} ({$studentInfo['student_number']}) has submitted a new attachment application.",
                'info',
                $applicationId,
                'application'
            );
        }
        
        // Notify student
        sendNotification(
            $pdo,
            $studentInfo['user_id'],
            'Application Submitted Successfully',
            'Your attachment application has been submitted and is pending review. You will be notified once it is processed.',
            'success',
            $applicationId,
            'application'
        );
        
        $pdo->commit();
        
        logActivity($pdo, 'application_submitted', "Application #$applicationId submitted", $studentInfo['user_id']);
        
        return ['success' => true, 'application_id' => $applicationId];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in submitApplication: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Approve application
 */
function approveApplication($pdo, $applicationId, $adminId, $notes = '') {
    try {
        $pdo->beginTransaction();
        
        // Get application details
        $appStmt = $pdo->prepare("SELECT * FROM applications WHERE application_id = ?");
        $appStmt->execute([$applicationId]);
        $application = $appStmt->fetch();
        
        if (!$application) {
            throw new Exception("Application not found");
        }
        
        // Update application status
        $stmt = $pdo->prepare("
            UPDATE applications 
            SET status = 'approved', reviewed_by = ?, reviewed_at = NOW(), admin_notes = ?
            WHERE application_id = ?
        ");
        $stmt->execute([$adminId, $notes, $applicationId]);
        
        // Update student status
        $stmt = $pdo->prepare("
            UPDATE students 
            SET attachment_status = 'approved', 
                approval_date = NOW(),
                start_date = ?,
                end_date = ?
            WHERE student_id = ?
        ");
        $stmt->execute([
            $application['start_date'],
            $application['end_date'],
            $application['student_id']
        ]);
        
        // Get student user ID for notification
        $studentStmt = $pdo->prepare("
            SELECT s.user_id, u.first_name, u.last_name, u.email 
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ?
        ");
        $studentStmt->execute([$application['student_id']]);
        $student = $studentStmt->fetch();
        
        if ($student) {
            // Notify student
            sendNotification(
                $pdo,
                $student['user_id'],
                'Application Approved',
                "Your attachment application has been approved! An administrator will assign a supervisor to you shortly.",
                'success',
                $applicationId,
                'application'
            );
            
            // Log activity
            logActivity($pdo, 'application_approved', 
                "Application #$applicationId approved for student {$student['first_name']} {$student['last_name']}", 
                $adminId
            );
        }
        
        // Notify all available supervisors that a student needs assignment
        $supStmt = $pdo->prepare("
            SELECT s.supervisor_id, u.user_id 
            FROM supervisors s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.availability IN ('available', 'limited')
            AND u.status = 'active'
        ");
        $supStmt->execute();
        $supervisors = $supStmt->fetchAll();
        
        foreach ($supervisors as $supervisor) {
            sendNotification(
                $pdo,
                $supervisor['user_id'],
                'Student Ready for Supervisor Assignment',
                "Student {$student['first_name']} {$student['last_name']} has been approved and needs a supervisor.",
                'info',
                $application['student_id'],
                'student'
            );
        }
        
        $pdo->commit();
        
        return ['success' => true, 'message' => 'Application approved successfully'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in approveApplication: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Reject application
 */
function rejectApplication($pdo, $applicationId, $adminId, $notes = '') {
    try {
        $pdo->beginTransaction();
        
        // Get application details
        $appStmt = $pdo->prepare("SELECT * FROM applications WHERE application_id = ?");
        $appStmt->execute([$applicationId]);
        $application = $appStmt->fetch();
        
        if (!$application) {
            throw new Exception("Application not found");
        }
        
        // Update application status
        $stmt = $pdo->prepare("
            UPDATE applications 
            SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), admin_notes = ?
            WHERE application_id = ?
        ");
        $stmt->execute([$adminId, $notes, $applicationId]);
        
        // Update student status
        $stmt = $pdo->prepare("
            UPDATE students 
            SET attachment_status = 'rejected'
            WHERE student_id = ?
        ");
        $stmt->execute([$application['student_id']]);
        
        // Get student user ID
        $studentStmt = $pdo->prepare("
            SELECT s.user_id, u.first_name, u.last_name 
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ?
        ");
        $studentStmt->execute([$application['student_id']]);
        $student = $studentStmt->fetch();
        
        // Notify student
        $message = "Your attachment application has been rejected.";
        if (!empty($notes)) {
            $message .= "\n\nReason: " . $notes;
        }
        
        sendNotification(
            $pdo,
            $student['user_id'],
            'Application Rejected',
            $message,
            'error',
            $applicationId,
            'application'
        );
        
        $pdo->commit();
        
        logActivity($pdo, 'application_rejected', "Application #$applicationId rejected by admin #$adminId", $adminId);
        
        return ['success' => true, 'message' => 'Application rejected successfully'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in rejectApplication: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Mark application as under review
 */
function markUnderReview($pdo, $applicationId, $adminId) {
    try {
        $stmt = $pdo->prepare("
            UPDATE applications 
            SET status = 'under_review', reviewed_by = ?, reviewed_at = NOW()
            WHERE application_id = ?
        ");
        $stmt->execute([$adminId, $applicationId]);
        
        logActivity($pdo, 'application_under_review', "Application #$applicationId marked as under review", $adminId);
        
        return ['success' => true];
        
    } catch (Exception $e) {
        error_log("Error in markUnderReview: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Request revision for application
 */
function requestRevision($pdo, $applicationId, $adminId, $notes = '') {
    try {
        $pdo->beginTransaction();
        
        // Get application details
        $appStmt = $pdo->prepare("SELECT * FROM applications WHERE application_id = ?");
        $appStmt->execute([$applicationId]);
        $application = $appStmt->fetch();
        
        if (!$application) {
            throw new Exception("Application not found");
        }
        
        // Update application status
        $stmt = $pdo->prepare("
            UPDATE applications 
            SET status = 'requires_revision', reviewed_by = ?, reviewed_at = NOW(), admin_notes = ?
            WHERE application_id = ?
        ");
        $stmt->execute([$adminId, $notes, $applicationId]);
        
        // Get student user ID
        $studentStmt = $pdo->prepare("
            SELECT s.user_id, u.first_name, u.last_name 
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ?
        ");
        $studentStmt->execute([$application['student_id']]);
        $student = $studentStmt->fetch();
        
        // Notify student
        $message = "Your application requires revision.";
        if (!empty($notes)) {
            $message .= "\n\nComments: " . $notes;
        }
        $message .= "\n\nPlease make the necessary changes and resubmit.";
        
        sendNotification(
            $pdo,
            $student['user_id'],
            'Application Requires Revision',
            $message,
            'warning',
            $applicationId,
            'application'
        );
        
        $pdo->commit();
        
        logActivity($pdo, 'application_revision_requested', "Application #$applicationId requires revision", $adminId);
        
        return ['success' => true, 'message' => 'Revision requested successfully'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in requestRevision: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Assign supervisor to student
 */
function assignSupervisor($pdo, $applicationId, $supervisorId, $adminId) {
    try {
        $pdo->beginTransaction();
        
        // Get application details
        $appStmt = $pdo->prepare("SELECT * FROM applications WHERE application_id = ?");
        $appStmt->execute([$applicationId]);
        $application = $appStmt->fetch();
        
        if (!$application) {
            throw new Exception("Application not found");
        }
        
        // Check if application is approved
        if ($application['status'] != 'approved') {
            throw new Exception("Application must be approved before assigning supervisor");
        }
        
        // Check supervisor capacity
        $supStmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.email, u.user_id
            FROM supervisors s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
        ");
        $supStmt->execute([$supervisorId]);
        $supervisor = $supStmt->fetch();
        
        if (!$supervisor) {
            throw new Exception("Supervisor not found");
        }
        
        if ($supervisor['current_students'] >= $supervisor['max_students']) {
            throw new Exception("Supervisor has reached maximum capacity");
        }
        
        // Check if student already has supervisor
        $checkStmt = $pdo->prepare("
            SELECT supervisor_id FROM students 
            WHERE student_id = ? AND supervisor_id IS NOT NULL
        ");
        $checkStmt->execute([$application['student_id']]);
        
        if ($checkStmt->fetch()) {
            throw new Exception("Student already has a supervisor assigned");
        }
        
        // Update student with supervisor
        $updateStmt = $pdo->prepare("
            UPDATE students 
            SET supervisor_id = ?, attachment_status = 'ongoing', start_date = ?
            WHERE student_id = ?
        ");
        $updateStmt->execute([
            $supervisorId,
            $application['start_date'],
            $application['student_id']
        ]);
        
        // Create assignment record
        $assignStmt = $pdo->prepare("
            INSERT INTO assignments (student_id, supervisor_id, assigned_by, assignment_date, status)
            VALUES (?, ?, ?, CURDATE(), 'active')
        ");
        $assignStmt->execute([
            $application['student_id'],
            $supervisorId,
            $adminId
        ]);
        
        // Update supervisor student count
        $countStmt = $pdo->prepare("
            UPDATE supervisors SET current_students = current_students + 1 
            WHERE supervisor_id = ?
        ");
        $countStmt->execute([$supervisorId]);
        
        // Get student info for notifications
        $studentInfo = getStudentById($pdo, $application['student_id']);
        
        // Notify student
        sendNotification(
            $pdo,
            $studentInfo['user_id'],
            'Supervisor Assigned',
            "Supervisor {$supervisor['first_name']} {$supervisor['last_name']} has been assigned to you. You can now communicate with them.",
            'success',
            $supervisorId,
            'supervisor'
        );
        
        // Notify supervisor
        sendNotification(
            $pdo,
            $supervisor['user_id'],
            'New Student Assigned',
            "Student {$studentInfo['first_name']} {$studentInfo['last_name']} ({$studentInfo['student_number']}) has been assigned to you.",
            'info',
            $application['student_id'],
            'student'
        );
        
        $pdo->commit();
        
        logActivity($pdo, 'supervisor_assigned', 
            "Supervisor #$supervisorId assigned to student #{$application['student_id']} for application #$applicationId", 
            $adminId
        );
        
        return ['success' => true, 'message' => 'Supervisor assigned successfully'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in assignSupervisor: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Get available supervisors for assignment
 */
function getAvailableSupervisors($pdo) {
    try {
        $sql = "SELECT s.supervisor_id, u.first_name, u.last_name, u.email, u.user_id,
                s.department, s.designation, s.current_students, s.max_students,
                s.specialization, s.availability
                FROM supervisors s
                JOIN users u ON s.user_id = u.user_id
                WHERE s.availability IN ('available', 'limited')
                AND u.status = 'active'
                AND s.current_students < s.max_students
                ORDER BY u.first_name, u.last_name";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Error in getAvailableSupervisors: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all supervisors
 */
function getAllSupervisors($pdo) {
    try {
        $sql = "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.status as user_status
                FROM supervisors s
                JOIN users u ON s.user_id = u.user_id
                ORDER BY u.first_name, u.last_name";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Error in getAllSupervisors: " . $e->getMessage());
        return [];
    }
}

// ============================================
// DOCUMENT MANAGEMENT FUNCTIONS
// ============================================

/**
 * Get documents for a student
 */
function getStudentDocuments($pdo, $studentId) {
    try {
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
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Error in getStudentDocuments: " . $e->getMessage());
        return [];
    }
}

/**
 * Get document status summary
 */
function getDocumentStatus($pdo, $studentId) {
    try {
        $status = [
            'total' => 0,
            'approved' => 0,
            'pending' => 0,
            'rejected' => 0,
            'types' => [],
            'submitted' => []
        ];
        
        $stmt = $pdo->prepare("
            SELECT document_type, status, COUNT(*) as count
            FROM documents
            WHERE student_id = ?
            GROUP BY document_type, status
        ");
        $stmt->execute([$studentId]);
        $results = $stmt->fetchAll();
        
        foreach ($results as $row) {
            $status['total'] += $row['count'];
            $status[$row['status']] += $row['count'];
            
            if (!isset($status['types'][$row['document_type']])) {
                $status['types'][$row['document_type']] = [
                    'total' => 0,
                    'approved' => 0,
                    'pending' => 0,
                    'rejected' => 0
                ];
            }
            
            $status['types'][$row['document_type']]['total'] += $row['count'];
            $status['types'][$row['document_type']][$row['status']] += $row['count'];
            $status['submitted'][$row['document_type']] = true;
        }
        
        return $status;
        
    } catch (PDOException $e) {
        error_log("Error in getDocumentStatus: " . $e->getMessage());
        return $status;
    }
}

// ============================================
// ATTENDANCE MANAGEMENT FUNCTIONS
// ============================================

/**
 * Get attendance summary for a student
 */
function getAttendanceSummary($pdo, $studentId) {
    try {
        $summary = [
            'total_days' => 0,
            'total_hours' => 0,
            'average_hours' => 0,
            'last_attendance' => null,
            'verified_days' => 0,
            'pending_days' => 0
        ];
        
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT date) as total_days,
                SUM(hours_worked) as total_hours,
                AVG(hours_worked) as average_hours,
                MAX(date) as last_date,
                COUNT(CASE WHEN supervisor_verification = 'verified' THEN 1 END) as verified_days,
                COUNT(CASE WHEN supervisor_verification = 'pending' THEN 1 END) as pending_days
            FROM attendance 
            WHERE student_id = ?
        ");
        $stmt->execute([$studentId]);
        $result = $stmt->fetch();
        
        if ($result) {
            $summary['total_days'] = $result['total_days'] ?? 0;
            $summary['total_hours'] = $result['total_hours'] ?? 0;
            $summary['average_hours'] = round($result['average_hours'] ?? 0, 1);
            $summary['last_attendance'] = $result['last_date'];
            $summary['verified_days'] = $result['verified_days'] ?? 0;
            $summary['pending_days'] = $result['pending_days'] ?? 0;
        }
        
        return $summary;
        
    } catch (PDOException $e) {
        error_log("Error in getAttendanceSummary: " . $e->getMessage());
        return $summary;
    }
}

/**
 * Get weekly attendance for chart
 */
function getWeeklyAttendance($pdo, $studentId, $weeks = 4) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                DATE_FORMAT(date, '%Y-%m-%d') as date,
                DAYNAME(date) as day_name,
                hours_worked,
                supervisor_verification
            FROM attendance 
            WHERE student_id = ? 
            AND date >= DATE_SUB(CURDATE(), INTERVAL ? WEEK)
            ORDER BY date DESC
        ");
        $stmt->execute([$studentId, $weeks]);
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Error in getWeeklyAttendance: " . $e->getMessage());
        return [];
    }
}

// ============================================
// EVALUATION MANAGEMENT FUNCTIONS
// ============================================

/**
 * Get evaluations for a student
 */
function getStudentEvaluations($pdo, $studentId) {
    try {
        $stmt = $pdo->prepare("
            SELECT e.*, u.first_name as supervisor_first, u.last_name as supervisor_last
            FROM evaluations e
            JOIN supervisors s ON e.supervisor_id = s.supervisor_id
            JOIN users u ON s.user_id = u.user_id
            WHERE e.student_id = ?
            ORDER BY e.evaluation_date DESC
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Error in getStudentEvaluations: " . $e->getMessage());
        return [];
    }
}

/**
 * Get evaluation scores for a student (alias for getStudentEvaluations)
 */
function getEvaluationScores($pdo, $studentId) {
    return getStudentEvaluations($pdo, $studentId);
}

/**
 * Get average evaluation score
 */
function getAverageEvaluationScore($pdo, $studentId) {
    try {
        $stmt = $pdo->prepare("
            SELECT AVG(total_score) as average_score 
            FROM evaluations 
            WHERE student_id = ?
        ");
        $stmt->execute([$studentId]);
        $result = $stmt->fetch();
        return round($result['average_score'] ?? 0, 2);
        
    } catch (PDOException $e) {
        error_log("Error in getAverageEvaluationScore: " . $e->getMessage());
        return 0;
    }
}

// ============================================
// ATTACHMENT PROGRESS FUNCTIONS
// ============================================

/**
 * Get attachment progress for a student
 */
function getAttachmentProgress($pdo, $studentId) {
    try {
        $progress = [
            'application' => 0,
            'documents' => 0,
            'attendance' => 0,
            'evaluations' => 0,
            'completion' => 0
        ];
        
        // Get student info
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            return $progress;
        }
        
        // Application progress (25%)
        if ($student['attachment_status'] == 'approved' || $student['attachment_status'] == 'ongoing' || $student['attachment_status'] == 'completed') {
            $progress['application'] = 100;
        } elseif ($student['attachment_status'] == 'pending') {
            $progress['application'] = 50;
        } elseif ($student['attachment_status'] == 'not_applied') {
            $progress['application'] = 0;
        }
        
        // Documents progress (25%)
        $docStmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved
            FROM documents 
            WHERE student_id = ?
        ");
        $docStmt->execute([$studentId]);
        $docResult = $docStmt->fetch();
        
        if ($docResult && $docResult['total'] > 0) {
            $progress['documents'] = round(($docResult['approved'] / $docResult['total']) * 100);
        }
        
        // Attendance progress (25%) - assume target 100 hours
        $attStmt = $pdo->prepare("SELECT SUM(hours_worked) as total_hours FROM attendance WHERE student_id = ?");
        $attStmt->execute([$studentId]);
        $attResult = $attStmt->fetch();
        
        if ($attResult && $attResult['total_hours'] > 0) {
            $targetHours = 100; // Default target
            $progress['attendance'] = min(100, round(($attResult['total_hours'] / $targetHours) * 100));
        }
        
        // Evaluations progress (25%) - assume 2 evaluations needed
        $evalStmt = $pdo->prepare("SELECT COUNT(*) as total FROM evaluations WHERE student_id = ?");
        $evalStmt->execute([$studentId]);
        $evalResult = $evalStmt->fetch();
        
        if ($evalResult && $evalResult['total'] > 0) {
            $targetEvals = 2; // Mid-term and final
            $progress['evaluations'] = min(100, round(($evalResult['total'] / $targetEvals) * 100));
        }
        
        // Calculate overall completion
        $totalProgress = $progress['application'] + $progress['documents'] + $progress['attendance'] + $progress['evaluations'];
        $progress['completion'] = $totalProgress > 0 ? round($totalProgress / 4) : 0;
        
        return $progress;
        
    } catch (PDOException $e) {
        error_log("Error in getAttachmentProgress: " . $e->getMessage());
        return $progress;
    }
}

/**
 * Calculate remaining days in attachment
 */
function getRemainingDays($startDate, $endDate) {
    if (!$startDate || !$endDate) {
        return 0;
    }
    
    $today = new DateTime();
    $end = new DateTime($endDate);
    
    if ($today > $end) {
        return 0;
    }
    
    $interval = $today->diff($end);
    return $interval->days;
}

// ============================================
// NOTIFICATION FUNCTIONS
// ============================================

/**
 * Send notification to user
 */
function sendNotification($pdo, $userId, $title, $message, $type = 'info', $relatedId = null, $relatedType = null) {
    try {
        $sql = "INSERT INTO notifications (user_id, title, message, type, related_id, related_type, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$userId, $title, $message, $type, $relatedId, $relatedType]);
        
        if ($result) {
            logActivity($pdo, 'notification_sent', "Notification sent to user $userId: $title", $userId);
        }
        
        return $result;
        
    } catch (PDOException $e) {
        error_log("Error in sendNotification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notifications count
 */
function getUnreadNotificationsCount($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error in getUnreadNotificationsCount: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get user notifications
 */
function getUserNotifications($pdo, $userId, $limit = 10) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error in getUserNotifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($pdo, $notificationId, $userId) {
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE notification_id = ? AND user_id = ?
        ");
        return $stmt->execute([$notificationId, $userId]);
    } catch (PDOException $e) {
        error_log("Error in markNotificationAsRead: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark all notifications as read
 */
function markAllNotificationsAsRead($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE user_id = ? AND is_read = 0
        ");
        return $stmt->execute([$userId]);
    } catch (PDOException $e) {
        error_log("Error in markAllNotificationsAsRead: " . $e->getMessage());
        return false;
    }
}

// ============================================
// STUDENT DASHBOARD FUNCTIONS
// ============================================

/**
 * Get student dashboard statistics
 */
function getStudentDashboardStats($pdo, $studentId) {
    try {
        $stats = [
            'total_attendance_days' => 0,
            'attendance_percentage' => 0,
            'documents_submitted' => 0,
            'evaluations_completed' => 0,
            'messages_unread' => 0,
            'total_hours' => 0
        ];
        
        // Get student info
        $studentStmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
        $studentStmt->execute([$studentId]);
        $student = $studentStmt->fetch();
        
        if (!$student) {
            return $stats;
        }
        
        // Attendance stats
        $attStmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT date) as days,
                SUM(hours_worked) as total_hours
            FROM attendance 
            WHERE student_id = ?
        ");
        $attStmt->execute([$studentId]);
        $attResult = $attStmt->fetch();
        
        $stats['total_attendance_days'] = $attResult['days'] ?? 0;
        $stats['total_hours'] = $attResult['total_hours'] ?? 0;
        
        // Attendance percentage (assuming 5 days per week for 3 months = 60 days target)
        $targetDays = 60;
        $stats['attendance_percentage'] = $targetDays > 0 ? round(($stats['total_attendance_days'] / $targetDays) * 100, 1) : 0;
        
        // Documents count
        $docStmt = $pdo->prepare("SELECT COUNT(*) as count FROM documents WHERE student_id = ?");
        $docStmt->execute([$studentId]);
        $stats['documents_submitted'] = $docStmt->fetch()['count'] ?? 0;
        
        // Evaluations count
        $evalStmt = $pdo->prepare("SELECT COUNT(*) as count FROM evaluations WHERE student_id = ?");
        $evalStmt->execute([$studentId]);
        $stats['evaluations_completed'] = $evalStmt->fetch()['count'] ?? 0;
        
        // Unread messages
        $msgStmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM messages 
            WHERE receiver_id = ? AND is_read = 0
        ");
        $msgStmt->execute([$student['user_id']]);
        $stats['messages_unread'] = $msgStmt->fetch()['count'] ?? 0;
        
        return $stats;
        
    } catch (PDOException $e) {
        error_log("Error in getStudentDashboardStats: " . $e->getMessage());
        return $stats;
    }
}

/**
 * Get student recent activities
 */
function getStudentRecentActivities($pdo, $studentId) {
    try {
        $activities = [];
        
        // Get user_id from student_id
        $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$student) return $activities;
        
        $userId = $student['user_id'];
        
        // Get recent notifications (last 10)
        $stmt = $pdo->prepare("
            SELECT title, message as description, created_at, 
                   CASE 
                       WHEN type = 'success' THEN 'fa-check-circle'
                       WHEN type = 'warning' THEN 'fa-exclamation-triangle'
                       WHEN type = 'error' THEN 'fa-times-circle'
                       WHEN type = 'system' THEN 'fa-cog'
                       WHEN type = 'reminder' THEN 'fa-clock'
                       ELSE 'fa-info-circle'
                   END as icon
            FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$userId]);
        $notifications = $stmt->fetchAll();
        
        foreach ($notifications as $notification) {
            $activities[] = [
                'title' => $notification['title'],
                'description' => $notification['description'],
                'created_at' => $notification['created_at'],
                'icon' => $notification['icon'],
                'type' => 'notification'
            ];
        }
        
        // Get recent document uploads
        $stmt = $pdo->prepare("
            SELECT CONCAT('Document: ', document_name) as title, 
                   CONCAT('Uploaded ', document_type, ' document') as description,
                   uploaded_at as created_at,
                   'fa-file-upload' as icon
            FROM documents 
            WHERE student_id = ? 
            ORDER BY uploaded_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$studentId]);
        $documents = $stmt->fetchAll();
        
        foreach ($documents as $document) {
            $activities[] = [
                'title' => $document['title'],
                'description' => $document['description'],
                'created_at' => $document['created_at'],
                'icon' => $document['icon'],
                'type' => 'document'
            ];
        }
        
        // Get recent attendance entries
        $stmt = $pdo->prepare("
            SELECT CONCAT('Attendance: ', DATE_FORMAT(date, '%M %d')) as title,
                   CONCAT('Logged ', hours_worked, ' hours') as description,
                   created_at,
                   'fa-clock' as icon
            FROM attendance 
            WHERE student_id = ? 
            ORDER BY date DESC 
            LIMIT 5
        ");
        $stmt->execute([$studentId]);
        $attendance = $stmt->fetchAll();
        
        foreach ($attendance as $entry) {
            $activities[] = [
                'title' => $entry['title'],
                'description' => $entry['description'],
                'created_at' => $entry['created_at'],
                'icon' => $entry['icon'],
                'type' => 'attendance'
            ];
        }
        
        // Get recent application status changes
        $stmt = $pdo->prepare("
            SELECT CONCAT('Application ', status) as title,
                   CONCAT('Your application is now ', REPLACE(status, '_', ' ')) as description,
                   updated_at as created_at,
                   CASE 
                       WHEN status = 'approved' THEN 'fa-check-circle'
                       WHEN status = 'rejected' THEN 'fa-times-circle'
                       WHEN status = 'pending' THEN 'fa-clock'
                       ELSE 'fa-file-alt'
                   END as icon
            FROM applications 
            WHERE student_id = ? 
            ORDER BY updated_at DESC 
            LIMIT 3
        ");
        $stmt->execute([$studentId]);
        $applications = $stmt->fetchAll();
        
        foreach ($applications as $application) {
            $activities[] = [
                'title' => $application['title'],
                'description' => $application['description'],
                'created_at' => $application['created_at'],
                'icon' => $application['icon'],
                'type' => 'application'
            ];
        }
        
        // Sort all activities by date (newest first) and return top 10
        usort($activities, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        return array_slice($activities, 0, 10);
        
    } catch (PDOException $e) {
        error_log("Error in getStudentRecentActivities: " . $e->getMessage());
        return [];
    }
}

/**
 * Get student upcoming deadlines
 */
function getStudentUpcomingDeadlines($pdo, $studentId) {
    try {
        $deadlines = [];
        $today = new DateTime();
        
        // Get student info
        $stmt = $pdo->prepare("SELECT start_date, end_date, attachment_status FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$student) return $deadlines;
        
        // If attachment is approved and has end date
        if ($student['attachment_status'] == 'approved' && $student['end_date']) {
            $endDate = new DateTime($student['end_date']);
            
            // Add final submission deadline (2 weeks before end date)
            $finalDeadline = clone $endDate;
            $finalDeadline->modify('-2 weeks');
            
            if ($finalDeadline > $today) {
                $deadlines[] = [
                    'title' => 'Final Report Submission',
                    'description' => 'Submit final attachment report to supervisor',
                    'deadline_date' => $finalDeadline->format('Y-m-d'),
                    'priority' => 'high'
                ];
            }
            
            // Add mid-term evaluation deadline (middle of attachment)
            if ($student['start_date']) {
                $startDate = new DateTime($student['start_date']);
                $midPoint = clone $startDate;
                $interval = $startDate->diff($endDate);
                $days = $interval->days;
                $midPoint->modify('+' . floor($days / 2) . ' days');
                
                if ($midPoint > $today) {
                    $deadlines[] = [
                        'title' => 'Mid-term Evaluation',
                        'description' => 'Complete mid-term evaluation with supervisor',
                        'deadline_date' => $midPoint->format('Y-m-d'),
                        'priority' => 'medium'
                    ];
                }
            }
        }
        
        // Check for pending documents that need approval
        $docStmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM documents 
            WHERE student_id = ? AND status = 'pending'
        ");
        $docStmt->execute([$studentId]);
        $pendingDocs = $docStmt->fetch()['count'] ?? 0;
        
        if ($pendingDocs > 0) {
            $deadlines[] = [
                'title' => 'Document Review Pending',
                'description' => "$pendingDocs document(s) awaiting supervisor review",
                'deadline_date' => date('Y-m-d', strtotime('+3 days')),
                'priority' => 'medium'
            ];
        }
        
        // Check for pending attendance verification
        $attStmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM attendance 
            WHERE student_id = ? AND supervisor_verification = 'pending'
        ");
        $attStmt->execute([$studentId]);
        $pendingAttendance = $attStmt->fetch()['count'] ?? 0;
        
        if ($pendingAttendance > 0) {
            $deadlines[] = [
                'title' => 'Attendance Verification',
                'description' => "$pendingAttendance attendance record(s) pending verification",
                'deadline_date' => date('Y-m-d', strtotime('+2 days')),
                'priority' => 'medium'
            ];
        }
        
        // Sort by date (soonest first)
        usort($deadlines, function($a, $b) {
            return strtotime($a['deadline_date']) - strtotime($b['deadline_date']);
        });
        
        return array_slice($deadlines, 0, 5);
        
    } catch (PDOException $e) {
        error_log("Error in getStudentUpcomingDeadlines: " . $e->getMessage());
        return [];
    }
}

// ============================================
// SUPERVISOR DASHBOARD FUNCTIONS
// ============================================

/**
 * Get supervisor dashboard statistics
 */
function getSupervisorDashboardStats($pdo, $supervisorId) {
    try {
        $stats = [
            'total_students' => 0,
            'pending_attendance' => 0,
            'pending_evaluations' => 0,
            'pending_documents' => 0,
            'unread_messages' => 0
        ];
        
        // Get supervisor info
        $supStmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
        $supStmt->execute([$supervisorId]);
        $supervisor = $supStmt->fetch();
        
        if (!$supervisor) {
            return $stats;
        }
        
        // Total students
        $studentStmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM students 
            WHERE supervisor_id = ? AND attachment_status IN ('ongoing', 'approved')
        ");
        $studentStmt->execute([$supervisorId]);
        $stats['total_students'] = $studentStmt->fetch()['count'] ?? 0;
        
        // Pending attendance
        $attStmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            WHERE s.supervisor_id = ? AND a.supervisor_verification = 'pending'
        ");
        $attStmt->execute([$supervisorId]);
        $stats['pending_attendance'] = $attStmt->fetch()['count'] ?? 0;
        
        // Pending evaluations
        $evalStmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM students 
            WHERE supervisor_id = ? AND attachment_status = 'ongoing'
            AND student_id NOT IN (
                SELECT DISTINCT student_id FROM evaluations 
                WHERE evaluation_type = 'final'
            )
        ");
        $evalStmt->execute([$supervisorId]);
        $stats['pending_evaluations'] = $evalStmt->fetch()['count'] ?? 0;
        
        // Pending documents
        $docStmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM documents d
            JOIN students s ON d.student_id = s.student_id
            WHERE s.supervisor_id = ? AND d.status = 'pending'
        ");
        $docStmt->execute([$supervisorId]);
        $stats['pending_documents'] = $docStmt->fetch()['count'] ?? 0;
        
        // Unread messages
        $msgStmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM messages 
            WHERE receiver_id = ? AND is_read = 0
        ");
        $msgStmt->execute([$supervisor['user_id']]);
        $stats['unread_messages'] = $msgStmt->fetch()['count'] ?? 0;
        
        return $stats;
        
    } catch (PDOException $e) {
        error_log("Error in getSupervisorDashboardStats: " . $e->getMessage());
        return $stats;
    }
}

// ============================================
// SUPERVISOR STUDENTS FUNCTIONS
// ============================================

/**
 * Get all students assigned to a specific supervisor
 */
function getStudentsForSupervisor($pdo, $supervisorId) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.*, 
                   u.first_name, u.last_name, u.email, u.phone, u.profile_image,
                   a.organization_name, a.status as application_status
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN (
                SELECT student_id, organization_name, status
                FROM applications
                WHERE (student_id, created_at) IN (
                    SELECT student_id, MAX(created_at)
                    FROM applications
                    GROUP BY student_id
                )
            ) a ON s.student_id = a.student_id
            WHERE s.supervisor_id = ?
            ORDER BY u.first_name, u.last_name
        ");
        $stmt->execute([$supervisorId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error in getStudentsForSupervisor: " . $e->getMessage());
        return [];
    }
}

/**
 * Get unread message count for supervisor
 */
function getSupervisorUnreadCount($pdo, $supervisorId) {
    try {
        // Get supervisor's user_id
        $stmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
        $stmt->execute([$supervisorId]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            return 0;
        }
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM messages 
            WHERE receiver_id = ? AND is_read = 0
        ");
        $stmt->execute([$supervisor['user_id']]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error in getSupervisorUnreadCount: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get attachment timeline for a student
 */
function getAttachmentTimeline($pdo, $studentId) {
    try {
        $timeline = [];
        
        // Get student info
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$student) return $timeline;
        
        // Application submitted
        $appStmt = $pdo->prepare("SELECT created_at, status FROM applications WHERE student_id = ? ORDER BY created_at LIMIT 1");
        $appStmt->execute([$studentId]);
        $application = $appStmt->fetch();
        
        if ($application) {
            $timeline[] = [
                'date' => $application['created_at'],
                'event' => 'Application Submitted',
                'description' => 'Industrial attachment application submitted',
                'icon' => 'fa-file-signature',
                'color' => '#3498db'
            ];
        }
        
        // Application approved
        if ($student['attachment_status'] == 'approved' && $student['approval_date']) {
            $timeline[] = [
                'date' => $student['approval_date'],
                'event' => 'Application Approved',
                'description' => 'Attachment application approved by administrator',
                'icon' => 'fa-check-circle',
                'color' => '#27ae60'
            ];
        }
        
        // Supervisor assigned
        if ($student['supervisor_id'] && $student['approval_date']) {
            $assignDate = $student['approval_date'];
            $timeline[] = [
                'date' => $assignDate,
                'event' => 'Supervisor Assigned',
                'description' => 'Academic supervisor assigned for guidance',
                'icon' => 'fa-user-tie',
                'color' => '#9b59b6'
            ];
        }
        
        // Attachment started
        if ($student['start_date']) {
            $timeline[] = [
                'date' => $student['start_date'],
                'event' => 'Attachment Started',
                'description' => 'Industrial attachment period began',
                'icon' => 'fa-play-circle',
                'color' => '#f39c12'
            ];
        }
        
        // Mid-term evaluation
        $evalStmt = $pdo->prepare("SELECT evaluation_date FROM evaluations WHERE student_id = ? AND evaluation_type = 'midterm'");
        $evalStmt->execute([$studentId]);
        $midterm = $evalStmt->fetch();
        
        if ($midterm) {
            $timeline[] = [
                'date' => $midterm['evaluation_date'],
                'event' => 'Mid-term Evaluation',
                'description' => 'Mid-term performance evaluation completed',
                'icon' => 'fa-clipboard-check',
                'color' => '#1abc9c'
            ];
        }
        
        // Final evaluation
        $evalStmt = $pdo->prepare("SELECT evaluation_date FROM evaluations WHERE student_id = ? AND evaluation_type = 'final'");
        $evalStmt->execute([$studentId]);
        $final = $evalStmt->fetch();
        
        if ($final) {
            $timeline[] = [
                'date' => $final['evaluation_date'],
                'event' => 'Final Evaluation',
                'description' => 'Final performance evaluation completed',
                'icon' => 'fa-graduation-cap',
                'color' => '#e74c3c'
            ];
        }
        
        // Attachment ended
        if ($student['end_date']) {
            $timeline[] = [
                'date' => $student['end_date'],
                'event' => 'Attachment Completed',
                'description' => 'Industrial attachment period completed',
                'icon' => 'fa-flag-checkered',
                'color' => '#34495e'
            ];
        }
        
        // Sort timeline by date
        usort($timeline, function($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });
        
        return $timeline;
        
    } catch (PDOException $e) {
        error_log("Error in getAttachmentTimeline: " . $e->getMessage());
        return [];
    }
}

/**
 * Get supervisor's conversation list with students
 */
function getSupervisorConversations($pdo, $supervisorId) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT s.student_id, u.user_id as student_user_id, 
                   u.first_name, u.last_name, u.email,
                   s.student_number, s.attachment_status,
                   (SELECT MAX(created_at) FROM messages m 
                    WHERE (m.sender_id = (SELECT user_id FROM supervisors WHERE supervisor_id = ?) 
                       AND m.receiver_id = s.user_id) 
                    OR (m.sender_id = s.user_id 
                       AND m.receiver_id = (SELECT user_id FROM supervisors WHERE supervisor_id = ?))) as last_message_time,
                   (SELECT COUNT(*) FROM messages m 
                    WHERE m.receiver_id = (SELECT user_id FROM supervisors WHERE supervisor_id = ?) 
                    AND m.sender_id = s.user_id AND m.is_read = 0) as unread_count
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
            ORDER BY last_message_time DESC
        ");
        $stmt->execute([$supervisorId, $supervisorId, $supervisorId, $supervisorId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error in getSupervisorConversations: " . $e->getMessage());
        return [];
    }
}

/**
 * Get supervisor's recent messages
 */
function getSupervisorRecentMessages($pdo, $supervisorId, $limit = 20) {
    try {
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   u.first_name, u.last_name, u.email,
                   s.student_number, s.student_id,
                   CASE 
                       WHEN m.sender_id = (SELECT user_id FROM supervisors WHERE supervisor_id = ?) THEN 'sent'
                       ELSE 'received'
                   END as message_type
            FROM messages m
            JOIN users u ON (m.sender_id = u.user_id OR m.receiver_id = u.user_id)
            JOIN students st ON (st.user_id = u.user_id AND u.user_type = 'student')
            WHERE (m.sender_id = (SELECT user_id FROM supervisors WHERE supervisor_id = ?) 
                   OR m.receiver_id = (SELECT user_id FROM supervisors WHERE supervisor_id = ?))
            AND u.user_id != (SELECT user_id FROM supervisors WHERE supervisor_id = ?)
            ORDER BY m.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$supervisorId, $supervisorId, $supervisorId, $supervisorId, $limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error in getSupervisorRecentMessages: " . $e->getMessage());
        return [];
    }
}

/**
 * Send message from supervisor to student
 */
function sendMessageToStudent($pdo, $supervisorId, $studentId, $subject, $message, $attachment = null) {
    try {
        // Get supervisor user_id
        $stmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
        $stmt->execute([$supervisorId]);
        $supervisor = $stmt->fetch();
        
        // Get student user_id
        $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$supervisor || !$student) {
            return false;
        }
        
        $pdo->beginTransaction();
        
        // Insert the message
        $sql = "INSERT INTO messages (sender_id, receiver_id, subject, message, attachment, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $supervisor['user_id'],
            $student['user_id'],
            $subject,
            $message,
            $attachment
        ]);
        
        if ($result) {
            $messageId = $pdo->lastInsertId();
            
            // Send notification to student
            sendNotification(
                $pdo,
                $student['user_id'],
                'New Message from Supervisor',
                $subject . ': ' . (strlen($message) > 50 ? substr($message, 0, 50) . '...' : $message),
                'info',
                $messageId,
                'message'
            );
            
            $pdo->commit();
            return $messageId;
        }
        
        $pdo->rollBack();
        return false;
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Error in sendMessageToStudent: " . $e->getMessage());
        return false;
    }
}

// ============================================
// SYSTEM STATISTICS FUNCTIONS
// ============================================

/**
 * Get system statistics for admin dashboard
 */
function getSystemStatistics($pdo) {
    try {
        $stats = [
            'total_students' => 0,
            'active_students' => 0,
            'pending_students' => 0,
            'total_supervisors' => 0,
            'active_supervisors' => 0,
            'pending_applications' => 0,
            'ongoing_attachments' => 0,
            'completed_attachments' => 0,
            'total_attendance_hours' => 0
        ];
        
        // Total students
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
        $stats['total_students'] = $stmt->fetch()['count'] ?? 0;
        
        // Active students
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'student' AND status = 'active'");
        $stats['active_students'] = $stmt->fetch()['count'] ?? 0;
        
        // Pending students
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'student' AND status = 'pending'");
        $stats['pending_students'] = $stmt->fetch()['count'] ?? 0;
        
        // Total supervisors
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM supervisors");
        $stats['total_supervisors'] = $stmt->fetch()['count'] ?? 0;
        
        // Active supervisors
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'supervisor' AND status = 'active'");
        $stats['active_supervisors'] = $stmt->fetch()['count'] ?? 0;
        
        // Pending applications
        $stats['pending_applications'] = getPendingApplicationsCount($pdo);
        
        // Ongoing attachments
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM students WHERE attachment_status = 'ongoing'");
        $stats['ongoing_attachments'] = $stmt->fetch()['count'] ?? 0;
        
        // Completed attachments
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM students WHERE attachment_status = 'completed'");
        $stats['completed_attachments'] = $stmt->fetch()['count'] ?? 0;
        
        // Total attendance hours
        $stmt = $pdo->query("SELECT SUM(hours_worked) as total FROM attendance");
        $stats['total_attendance_hours'] = $stmt->fetch()['total'] ?? 0;
        
        return $stats;
        
    } catch (PDOException $e) {
        error_log("Error in getSystemStatistics: " . $e->getMessage());
        return $stats;
    }
}

// ============================================
// LOGGING FUNCTIONS
// ============================================

/**
 * Log activity
 */
function logActivity($pdo, $action, $details = null, $userId = null) {
    try {
        $sql = "INSERT INTO logs (user_id, action, details, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        return $stmt->execute([$userId, $action, $details, $ipAddress, $userAgent]);
    } catch (PDOException $e) {
        error_log("Error in logActivity: " . $e->getMessage());
        return false;
    }
}

/**
 * Get recent activities
 */
function getRecentActivities($pdo, $limit = 10) {
    try {
        $stmt = $pdo->prepare("
            SELECT l.*, u.first_name, u.last_name, u.user_type
            FROM logs l
            LEFT JOIN users u ON l.user_id = u.user_id
            ORDER BY l.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error in getRecentActivities: " . $e->getMessage());
        return [];
    }
}

// ============================================
// FILE UPLOAD FUNCTIONS
// ============================================

/**
 * Validate file upload
 */
function validateFileUpload($file, $allowedTypes = [], $maxSize = 5242880) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File upload error: " . uploadErrorMessage($file['error']);
        return $errors;
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        $errors[] = "File size exceeds maximum allowed size of " . formatFileSize($maxSize);
    }
    
    // Default allowed types if not specified
    if (empty($allowedTypes)) {
        $allowedTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/jpeg',
            'image/png'
        ];
    }
    
    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        $errors[] = "Invalid file type. Allowed types: " . implode(', ', $allowedTypes);
    }
    
    return $errors;
}

/**
 * Upload file
 */
function uploadFile($file, $destination, $prefix = '') {
    try {
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $prefix . uniqid() . '_' . time() . '.' . $extension;
        $filepath = $destination . '/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return $filename;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Error in uploadFile: " . $e->getMessage());
        return false;
    }
}

/**
 * Get upload error message
 */
function uploadErrorMessage($errorCode) {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
            return "The uploaded file exceeds the upload_max_filesize directive in php.ini";
        case UPLOAD_ERR_FORM_SIZE:
            return "The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form";
        case UPLOAD_ERR_PARTIAL:
            return "The uploaded file was only partially uploaded";
        case UPLOAD_ERR_NO_FILE:
            return "No file was uploaded";
        case UPLOAD_ERR_NO_TMP_DIR:
            return "Missing a temporary folder";
        case UPLOAD_ERR_CANT_WRITE:
            return "Failed to write file to disk";
        case UPLOAD_ERR_EXTENSION:
            return "A PHP extension stopped the file upload";
        default:
            return "Unknown upload error";
    }
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}

// ============================================
// DATE & TIME FUNCTIONS
// ============================================

/**
 * Format date
 */
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) {
        return '';
    }
    $dateObj = new DateTime($date);
    return $dateObj->format($format);
}

/**
 * Get time ago string
 */
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins == 1 ? '' : 's') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours == 1 ? '' : 's') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days == 1 ? '' : 's') . ' ago';
    } else {
        return date('M j, Y', $time);
    }
}

/**
 * Calculate date difference in days
 */
function dateDifference($date1, $date2) {
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}

/**
 * Get month name
 */
function getMonthName($month) {
    $months = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December'
    ];
    return $months[$month] ?? '';
}

// ============================================
// FLASH MESSAGE FUNCTIONS
// ============================================

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Display flash message
 */
function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'];
        $message = $flash['message'];
        echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
                $message
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
    }
}

// ============================================
// SYSTEM SETTINGS FUNCTIONS
// ============================================

/**
 * Get system setting
 */
function getSetting($pdo, $key, $default = null) {
    try {
        $stmt = $pdo->prepare("SELECT setting_value, setting_type FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        if (!$result) {
            return $default;
        }
        
        switch ($result['setting_type']) {
            case 'integer':
                return (int)$result['setting_value'];
            case 'boolean':
                return (bool)$result['setting_value'];
            case 'json':
                return json_decode($result['setting_value'], true);
            default:
                return $result['setting_value'];
        }
    } catch (PDOException $e) {
        error_log("Error in getSetting: " . $e->getMessage());
        return $default;
    }
}

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning">Pending</span>',
        'under_review' => '<span class="badge bg-info">Under Review</span>',
        'approved' => '<span class="badge bg-success">Approved</span>',
        'rejected' => '<span class="badge bg-danger">Rejected</span>',
        'requires_revision' => '<span class="badge bg-warning">Requires Revision</span>',
        'active' => '<span class="badge bg-success">Active</span>',
        'inactive' => '<span class="badge bg-secondary">Inactive</span>',
        'suspended' => '<span class="badge bg-danger">Suspended</span>',
        'not_applied' => '<span class="badge bg-secondary">Not Applied</span>',
        'ongoing' => '<span class="badge bg-primary">Ongoing</span>',
        'completed' => '<span class="badge bg-success">Completed</span>',
        'terminated' => '<span class="badge bg-danger">Terminated</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Get document type badge
 */
function getDocumentTypeBadge($type) {
    $badges = [
        'logbook' => '<span class="badge bg-info">Logbook</span>',
        'report' => '<span class="badge bg-primary">Report</span>',
        'certificate' => '<span class="badge bg-success">Certificate</span>',
        'letter' => '<span class="badge bg-warning">Application Letter</span>',
        'cv' => '<span class="badge bg-secondary">CV</span>',
        'insurance' => '<span class="badge bg-danger">Insurance</span>',
        'other' => '<span class="badge bg-dark">Other</span>'
    ];
    
    return $badges[$type] ?? '<span class="badge bg-dark">' . ucfirst($type) . '</span>';
}

/**
 * Generate random color
 */
function randomColor($seed) {
    $colors = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];
    $index = abs(crc32($seed)) % count($colors);
    return $colors[$index];
}

/**
 * Truncate text
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Calculate grade from score
 */
function calculateGrade($score) {
    if ($score >= 85) return 'A';
    if ($score >= 70) return 'B';
    if ($score >= 55) return 'C';
    if ($score >= 40) return 'D';
    return 'F';
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * Send JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

/**
 * Debug function
 */
function debug($data, $die = true) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
    if ($die) die();
}
?>