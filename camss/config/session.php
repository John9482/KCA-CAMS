<?php
// ============================================
// CAMS - SESSION MANAGEMENT
// ============================================

// IMPORTANT: This file should be included AFTER constants.php 
// but BEFORE any output is sent to the browser

// We DON'T start session here. Session is started in individual files
// This file only contains session-related functions

// Regenerate session ID periodically
function regenerateSessionId() {
    if (!isset($_SESSION['last_regeneration'])) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

// Check session timeout
function checkSessionTimeout() {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        // Session expired
        session_unset();
        session_destroy();
        
        // Start new session for error message
        startSecureSession();
        $_SESSION['error'] = "Your session has expired. Please login again.";
        
        // Redirect to login if not already there
        if (basename($_SERVER['PHP_SELF']) !== 'login.php') {
            header('Location: login.php');
            exit();
        }
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
}

// Start secure session with proper configuration
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // Set session configuration BEFORE starting
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
        ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
        
        session_start();
        
        // Initialize session security
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        if (!isset($_SESSION['last_activity'])) {
            $_SESSION['last_activity'] = time();
        }
        
        regenerateSessionId();
    }
}

// Check login status and redirect if needed
function checkLoginStatus() {
    $publicPages = ['index.php', 'login.php', 'register.php', 'forgot-password.php'];
    $currentPage = basename($_SERVER['PHP_SELF']);
    
    // If user is logged in and tries to access login/register pages
    if (isset($_SESSION['user_id']) && in_array($currentPage, ['login.php', 'register.php'])) {
        // Redirect to appropriate dashboard
        $userType = $_SESSION['user_type'] ?? 'student';
        
        // Determine the correct path
        $redirectPath = '';
        if (strpos($_SERVER['PHP_SELF'], 'student/') !== false || 
            strpos($_SERVER['PHP_SELF'], 'supervisor/') !== false || 
            strpos($_SERVER['PHP_SELF'], 'admin/') !== false) {
            $redirectPath = '../';
        }
        
        header("Location: {$redirectPath}{$userType}/index.php");
        exit();
    }
    
    // If user is not logged in and tries to access protected pages
    if (!isset($_SESSION['user_id']) && !in_array($currentPage, $publicPages)) {
        $_SESSION['error'] = "Please login to access this page.";
        
        // Determine the correct path
        $redirectPath = '';
        if (strpos($_SERVER['PHP_SELF'], 'student/') !== false || 
            strpos($_SERVER['PHP_SELF'], 'supervisor/') !== false || 
            strpos($_SERVER['PHP_SELF'], 'admin/') !== false) {
            $redirectPath = '../';
        }
        
        header("Location: {$redirectPath}login.php");
        exit();
    }
}

// Check page permissions for the current user
function checkPagePermission($pdo) {
    if (!isset($_SESSION['user_id'])) {
        return;
    }
    
    $currentPage = basename($_SERVER['PHP_SELF']);
    $userType = $_SESSION['user_type'];
    
    // Define allowed pages for each user type
    $allowedPages = [
        'admin' => [
            'index.php', 'applications.php', 'assignments.php', 'students.php',
            'supervisors.php', 'reports.php', 'analytics.php', 'settings.php',
            'users.php', 'profile.php', 'communication.php'
        ],
        'supervisor' => [
            'index.php', 'students.php', 'attendance.php', 'evaluations.php',
            'reports.php', 'profile.php', 'communication.php'
        ],
        'student' => [
            'index.php', 'apply.php', 'documents.php', 'attendance.php',
            'reports.php', 'profile.php', 'settings.php', 'communication.php'
        ]
    ];
    
    // Remove .php extension for comparison
    $currentPage = str_replace('.php', '', $currentPage);
    
    // Check if current page is allowed for this user type
    $allowed = array_map(function($page) {
        return str_replace('.php', '', $page);
    }, $allowedPages[$userType] ?? []);
    
    if (!in_array($currentPage, $allowed)) {
        $_SESSION['error'] = "You don't have permission to access this page.";
        
        // Determine the correct path
        $redirectPath = '';
        if (strpos($_SERVER['PHP_SELF'], 'student/') !== false || 
            strpos($_SERVER['PHP_SELF'], 'supervisor/') !== false || 
            strpos($_SERVER['PHP_SELF'], 'admin/') !== false) {
            $redirectPath = '../';
        }
        
        header("Location: {$redirectPath}{$userType}/index.php");
        exit();
    }
}

// Initialize session security
function initSessionSecurity($pdo) {
    // Start secure session
    startSecureSession();
    
    // Check session timeout
    checkSessionTimeout();
    
    // Check login status
    checkLoginStatus();
    
    // If user is logged in, check permissions
    if (isset($_SESSION['user_id'])) {
        // Log page access
        logActivity($pdo, 'page_access', $_SERVER['REQUEST_URI'], $_SESSION['user_id']);
        
        // Check page permissions
        checkPagePermission($pdo);
    }
}
?>