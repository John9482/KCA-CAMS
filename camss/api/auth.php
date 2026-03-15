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

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'register':
        handleRegister();
        break;
    case 'logout':
        handleLogout();
        break;
    case 'check_session':
        checkSession();
        break;
    case 'change_password':
        changePassword();
        break;
    case 'reset_password':
        resetPassword();
        break;
    case 'verify_email':
        verifyEmail();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleLogin() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['username']) || !isset($data['password'])) {
        echo json_encode(['success' => false, 'message' => 'Username and password required']);
        return;
    }
    
    $username = sanitize($data['username']);
    $password = $data['password'];
    $remember = isset($data['remember']) ? (bool)$data['remember'] : false;
    
    // Check if input is email or username
    if (validateEmail($username)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status IN ('active', 'pending')");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status IN ('active', 'pending')");
    }
    
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && verifyPassword($password, $user['password'])) {
        // Check if account is active
        if ($user['status'] !== 'active') {
            echo json_encode([
                'success' => false, 
                'message' => 'Your account is not active. Please contact administrator.'
            ]);
            return;
        }
        
        // Set session variables
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        
        // Update last login
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        
        // Set remember me cookie
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $expiry = time() + (30 * 24 * 60 * 60); // 30 days
            setcookie('remember_token', $token, $expiry, '/');
            
            // Store token in database
            $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE user_id = ?");
            $stmt->execute([$token, $user['user_id']]);
        }
        
        // Get user data based on type
        $userData = $user;
        if ($user['user_type'] == 'student') {
            $stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
            $stmt->execute([$user['user_id']]);
            $userData['student_info'] = $stmt->fetch();
        } elseif ($user['user_type'] == 'supervisor') {
            $stmt = $pdo->prepare("SELECT s.* FROM supervisors s WHERE s.user_id = ?");
            $stmt->execute([$user['user_id']]);
            $userData['supervisor_info'] = $stmt->fetch();
        }
        
        // Remove sensitive data
        unset($userData['password']);
        unset($userData['remember_token']);
        
        // Log activity
        logActivity($pdo, 'user_login', "User logged in via API", $user['user_id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => $userData,
            'redirect' => getDashboardUrl($user['user_type'])
        ]);
    } else {
        logActivity($pdo, 'failed_login', "Failed login attempt via API for: $username");
        echo json_encode(['success' => false, 'message' => 'Invalid username/email or password']);
    }
}

function handleRegister() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Check if registration is allowed
    $allowRegistration = getSetting($pdo, 'allow_registration', 1);
    if (!$allowRegistration) {
        echo json_encode(['success' => false, 'message' => 'Registration is currently disabled']);
        return;
    }
    
    // Validate required fields
    $required = ['username', 'email', 'password', 'confirm_password', 'first_name', 'last_name', 'user_type'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
            return;
        }
    }
    
    $formData = [
        'username' => sanitize($data['username']),
        'email' => sanitize($data['email']),
        'password' => $data['password'],
        'confirm_password' => $data['confirm_password'],
        'first_name' => sanitize($data['first_name']),
        'last_name' => sanitize($data['last_name']),
        'phone' => sanitize($data['phone'] ?? ''),
        'user_type' => sanitize($data['user_type']),
        'department' => sanitize($data['department'] ?? ''),
        'course' => sanitize($data['course'] ?? ''),
        'registration_number' => sanitize($data['registration_number'] ?? ''),
        'year_of_study' => isset($data['year_of_study']) ? (int)$data['year_of_study'] : null,
        'semester' => sanitize($data['semester'] ?? ''),
        'staff_id' => sanitize($data['staff_id'] ?? ''),
        'designation' => sanitize($data['designation'] ?? ''),
        'specialization' => sanitize($data['specialization'] ?? '')
    ];
    
    // Validate user type
    if (!in_array($formData['user_type'], ['student', 'supervisor'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid user type']);
        return;
    }
    
    // Validate email format
    if (!validateEmail($formData['email'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Validate KCA email
    if (!validateKCAEmail($formData['email'], $formData['user_type'])) {
        $emailDomain = $formData['user_type'] == 'student' ? STUDENT_EMAIL_DOMAIN : SUPERVISOR_EMAIL_DOMAIN;
        echo json_encode(['success' => false, 'message' => "Please use a valid KCA University email address ($emailDomain)"]);
        return;
    }
    
    // Check password match
    if ($formData['password'] !== $formData['confirm_password']) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
        return;
    }
    
    // Check password strength
    if (strlen($formData['password']) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long']);
        return;
    }
    
    // Check username availability
    if (usernameExists($pdo, $formData['username'])) {
        echo json_encode(['success' => false, 'message' => 'Username already exists']);
        return;
    }
    
    // Check email availability
    if (emailExists($pdo, $formData['email'])) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Hash password
        $hashedPassword = hashPassword($formData['password']);
        
        // Insert user
        $sql = "INSERT INTO users (username, email, password, user_type, first_name, last_name, phone, 
                department, course, registration_number, status, email_verified, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $formData['username'],
            $formData['email'],
            $hashedPassword,
            $formData['user_type'],
            $formData['first_name'],
            $formData['last_name'],
            $formData['phone'],
            $formData['department'],
            $formData['course'],
            $formData['registration_number']
        ]);
        
        $userId = $pdo->lastInsertId();
        
        // Insert additional data based on user type
        if ($formData['user_type'] == 'student') {
            $studentNumber = $formData['registration_number'] ?: 'STU' . str_pad($userId, 6, '0', STR_PAD_LEFT);
            
            $sql = "INSERT INTO students (user_id, student_number, year_of_study, semester, 
                    attachment_status, application_date) 
                    VALUES (?, ?, ?, ?, 'not_applied', NULL)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $userId,
                $studentNumber,
                $formData['year_of_study'],
                $formData['semester']
            ]);
            
            $studentId = $pdo->lastInsertId();
            
            // Send welcome notification
            sendNotification($pdo, $userId, 'Welcome to CAMS', 
                'Welcome to the Comprehensive Attachment Management System! Please complete your profile and apply for attachment.', 
                'success');
                
            // Send notification to admin about new student registration
            $admins = $pdo->query("SELECT user_id FROM users WHERE user_type = 'admin'")->fetchAll();
            foreach ($admins as $admin) {
                sendNotification($pdo, $admin['user_id'], 'New Student Registration',
                    "New student registered: {$formData['first_name']} {$formData['last_name']}",
                    'info', $userId, 'user');
            }
            
        } elseif ($formData['user_type'] == 'supervisor') {
            $staffId = $formData['staff_id'] ?: 'SUP' . str_pad($userId, 6, '0', STR_PAD_LEFT);
            
            $sql = "INSERT INTO supervisors (user_id, staff_id, department, designation, 
                    specialization, availability) 
                    VALUES (?, ?, ?, ?, ?, 'available')";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $userId,
                $staffId,
                $formData['department'],
                $formData['designation'],
                $formData['specialization']
            ]);
            
            // Set user status to pending for supervisor approval
            $stmt = $pdo->prepare("UPDATE users SET status = 'pending' WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Send notification to admin about new supervisor registration
            $admins = $pdo->query("SELECT user_id FROM users WHERE user_type = 'admin'")->fetchAll();
            foreach ($admins as $admin) {
                sendNotification($pdo, $admin['user_id'], 'New Supervisor Registration',
                    "New supervisor registered: {$formData['first_name']} {$formData['last_name']}. Requires approval.",
                    'warning', $userId, 'user');
            }
        }
        
        $pdo->commit();
        
        // Get created user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        // Remove sensitive data
        unset($user['password']);
        unset($user['remember_token']);
        
        logActivity($pdo, 'user_registration', "New {$formData['user_type']} registered via API: {$formData['username']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful. ' . 
                ($formData['user_type'] == 'supervisor' ? 
                    'Your account is pending admin approval.' : 
                    'You can now login to your account.'),
            'user' => $user
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Registration error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]);
    }
}

function handleLogout() {
    // Log activity before destroying session
    if (isset($_SESSION['user_id'])) {
        global $pdo;
        logActivity($pdo, 'user_logout', "User logged out via API", $_SESSION['user_id']);
    }
    
    // Destroy all session data
    session_unset();
    session_destroy();
    
    // Clear remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    echo json_encode(['success' => true, 'message' => 'Logout successful']);
}

function checkSession() {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'No active session']);
        return;
    }
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        return;
    }
    
    // Remove sensitive data
    unset($user['password']);
    unset($user['remember_token']);
    
    echo json_encode([
        'success' => true,
        'user' => $user,
        'session' => $_SESSION
    ]);
}

function changePassword() {
    global $pdo;
    
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['current_password']) || !isset($data['new_password']) || !isset($data['confirm_password'])) {
        echo json_encode(['success' => false, 'message' => 'All password fields are required']);
        return;
    }
    
    $currentPassword = $data['current_password'];
    $newPassword = $data['new_password'];
    $confirmPassword = $data['confirm_password'];
    
    // Get current user
    $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || !verifyPassword($currentPassword, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
        return;
    }
    
    if ($newPassword !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
        return;
    }
    
    if (strlen($newPassword) < 8) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters long']);
        return;
    }
    
    // Update password
    $hashedPassword = hashPassword($newPassword);
    $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE user_id = ?");
    $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
    
    logActivity($pdo, 'password_change', "Password changed via API", $_SESSION['user_id']);
    
    echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
}

function resetPassword() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['email'])) {
        echo json_encode(['success' => false, 'message' => 'Email is required']);
        return;
    }
    
    $email = sanitize($data['email']);
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT user_id, first_name, email FROM users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // Don't reveal if email exists for security
        echo json_encode(['success' => true, 'message' => 'If the email exists, a reset link will be sent']);
        return;
    }
    
    // Generate reset token
    $token = bin2hex(random_bytes(32));
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Store token in database
    $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$email, $token, $expiry]);
    
    // Send reset email (simulated)
    $resetLink = BASE_URL . "reset-password.php?token=" . urlencode($token);
    
    // In production, send actual email here
    $emailSent = true; // Simulated
    
    if ($emailSent) {
        logActivity($pdo, 'password_reset_request', "Password reset requested for: $email", $user['user_id']);
        echo json_encode(['success' => true, 'message' => 'Password reset instructions sent to your email']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send reset email']);
    }
}

function verifyEmail() {
    global $pdo;
    
    $token = $_GET['token'] ?? '';
    
    if (empty($token)) {
        echo json_encode(['success' => false, 'message' => 'Verification token is required']);
        return;
    }
    
    // Verify token (in real system, you'd have an email_verification table)
    // For now, we'll simulate verification
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE remember_token = ? AND email_verified = 0");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        $stmt = $pdo->prepare("UPDATE users SET email_verified = 1, remember_token = NULL WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        
        logActivity($pdo, 'email_verified', "Email verified via API", $user['user_id']);
        echo json_encode(['success' => true, 'message' => 'Email verified successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired verification token']);
    }
}

function getDashboardUrl($userType) {
    switch ($userType) {
        case 'admin': return '../admin/index.php';
        case 'supervisor': return '../supervisor/index.php';
        case 'student': return '../student/index.php';
        default: return '../index.php';
    }
}
?>