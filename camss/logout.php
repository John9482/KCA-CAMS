<?php
// Start session at the VERY beginning of the file
if (session_status() === PHP_SESSION_NONE) {
    // Set session configuration BEFORE starting session
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.gc_maxlifetime', 1800);
    session_start();
}

// Include required files
require_once 'config/database.php';
require_once 'config/functions.php';

// Store user type for redirection
$userType = $_SESSION['user_type'] ?? '';

// Log activity before destroying session
if (isset($_SESSION['user_id'])) {
    logActivity($pdo, 'user_logout', "User logged out", $_SESSION['user_id']);
}

// Destroy all session data
session_unset();
session_destroy();

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Clear all cookies related to the session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Start new session for logout message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set logout message
$_SESSION['success'] = "You have been successfully logged out.";

// Determine redirect path based on where logout was called from
$redirectPath = 'login.php';

// Check if we're in a subdirectory
if (strpos($_SERVER['PHP_SELF'], '/student/') !== false || 
    strpos($_SERVER['PHP_SELF'], '/supervisor/') !== false || 
    strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
    $redirectPath = '../login.php';
}

// Redirect to login page
header('Location: ' . $redirectPath);
exit();
?>