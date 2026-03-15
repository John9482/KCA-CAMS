<?php
// ============================================
// CAMS - LOGIN PAGE (FIXED VERSION)
// ============================================

// Start session FIRST
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.gc_maxlifetime', 1800);
    session_start();
}

// Include configuration files
require_once 'config/database.php';
require_once 'config/constants.php';
require_once 'config/functions.php';
require_once 'config/session.php';

$pageTitle = "Login - CAMS";
$error = '';

// Check if already logged in
if (isset($_SESSION['user_id'])) {
    $user = getCurrentUser($pdo);
    if ($user) {
        switch ($user['user_type']) {
            case 'admin':
                header('Location: admin/index.php');
                exit();
            case 'supervisor':
                header('Location: supervisor/index.php');
                exit();
            case 'student':
                header('Location: student/index.php');
                exit();
        }
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = "Invalid security token. Please try again.";
    } else {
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
                $error = "Your account is pending approval. Please wait for administrator activation.";
            } else {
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
                    setcookie('remember_token', $token, $expiry, '/', '', false, true);
                    
                    // Store token in database
                    $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE user_id = ?");
                    $stmt->execute([$token, $user['user_id']]);
                }
                
                // Log activity
                logActivity($pdo, 'user_login', "User logged in successfully", $user['user_id']);
                
                // Send welcome notification if first login
                if (!$user['last_login']) {
                    sendNotification($pdo, $user['user_id'], 'Welcome to CAMS', 'Welcome to the Comprehensive Attachment Management System!', 'success');
                }
                
                // Redirect based on user type
                switch ($user['user_type']) {
                    case 'admin':
                        header('Location: admin/index.php');
                        exit();
                    case 'supervisor':
                        header('Location: supervisor/index.php');
                        exit();
                    case 'student':
                        header('Location: student/index.php');
                        exit();
                    default:
                        header('Location: index.php');
                        exit();
                }
            }
        } else {
            $error = "Invalid username/email or password.";
            logActivity($pdo, 'failed_login', "Failed login attempt for: $username");
        }
    }
}

// Handle remember me token
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE remember_token = ? AND status = 'active'");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        
        // Update last login
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        
        // Redirect based on user type
        switch ($user['user_type']) {
            case 'admin':
                header('Location: admin/index.php');
                exit();
            case 'supervisor':
                header('Location: supervisor/index.php');
                exit();
            case 'student':
                header('Location: student/index.php');
                exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-left">
            <div class="auth-logo">
                <img src="assets/images/logo.png" alt="KCA University Logo" height="50">
                <h2>Comprehensive Attachment Management System</h2>
            </div>
            <div class="auth-info">
                <h3>Welcome Back!</h3>
                <p>Login to access your dashboard and manage your attachments.</p>
                <div class="auth-features">
                    <div class="feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Track your progress</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Submit documents</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Communicate with supervisors</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-check-circle"></i>
                        <span>View evaluations</span>
                    </div>
                </div>
                
                <div class="email-info mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                    <h4 style="color: white; font-size: 1.1rem;">Email Formats:</h4>
                    <p style="color: rgba(255,255,255,0.9); margin-bottom: 5px;">
                        <i class="fas fa-envelope"></i> <strong>Students:</strong> username@students.kca.ac.ke
                    </p>
                    <p style="color: rgba(255,255,255,0.9); margin-bottom: 5px;">
                        <i class="fas fa-envelope"></i> <strong>Supervisors:</strong> username@kca.ac.ke
                    </p>
                    <p style="color: rgba(255,255,255,0.9); margin-bottom: 0;">
                        <i class="fas fa-envelope"></i> <strong>Admins:</strong> username@kca.ac.ke
                    </p>
                </div>
            </div>
        </div>
        
        <div class="auth-right">
            <div class="auth-form-container">
                <div class="auth-header">
                    <h2>Sign In to CAMS</h2>
                    <p>Enter your credentials to access your account</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="auth-form" id="loginForm">
                    <?php echo csrfField(); ?>
                    
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> Username or Email
                        </label>
                        <input type="text" id="username" name="username" required 
                               placeholder="Enter your username or email"
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                        <div class="email-hint" id="emailHint"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Enter your password">
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    
                    <div class="form-options">
                        <div class="remember-me">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Remember me</label>
                        </div>
                        <div class="forgot-password">
                            <a href="forgot-password.php">Forgot Password?</a>
                        </div>
                    </div>
                    
                    <button type="submit" name="login" class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </button>
                    
                    <div class="auth-divider">
                        <span>or continue with</span>
                    </div>
                    
                    <div class="social-login">
                        <button type="button" class="btn btn-google">
                            <i class="fab fa-google"></i> Google
                        </button>
                        <button type="button" class="btn btn-microsoft">
                            <i class="fab fa-microsoft"></i> Microsoft
                        </button>
                    </div>
                </form>
                
                <div class="auth-footer">
                    <p>Don't have an account? <a href="register.php">Sign up here</a></p>
                    <p>Return to <a href="index.php">homepage</a></p>
                </div>
                
                <div class="user-type-hint">
                    <h4>Test Credentials:</h4>
                    <div class="credentials">
                        <div class="credential-type">
                            <strong>Admin:</strong> admin@kca.ac.ke / password
                        </div>
                        <div class="credential-type">
                            <strong>Supervisor:</strong> john.kamau@kca.ac.ke / password
                        </div>
                        <div class="credential-type">
                            <strong>Student:</strong> owen.oyaro@students.kca.ac.ke / password
                        </div>
                        <div class="credential-type">
                            <strong>New Student:</strong> Register new account (pending approval)
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/auth.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Auto-focus username field
        document.getElementById('username').focus();
        
        // Email format helper
        const usernameInput = document.getElementById('username');
        const emailHint = document.getElementById('emailHint');
        
        usernameInput.addEventListener('input', function() {
            const value = this.value.trim();
            
            // Clear hint if input is empty
            if (!value) {
                emailHint.innerHTML = '';
                emailHint.style.display = 'none';
                return;
            }
            
            // Check if input looks like an email (contains @)
            if (value.includes('@')) {
                // Check if it's a valid KCA email
                if (value.endsWith('@students.kca.ac.ke')) {
                    emailHint.innerHTML = '<i class="fas fa-check-circle" style="color: #27ae60;"></i> Valid student email format';
                    emailHint.style.color = '#27ae60';
                    emailHint.style.display = 'block';
                } else if (value.endsWith('@kca.ac.ke')) {
                    emailHint.innerHTML = '<i class="fas fa-check-circle" style="color: #27ae60;"></i> Valid KCA email format';
                    emailHint.style.color = '#27ae60';
                    emailHint.style.display = 'block';
                } else if (value.includes('@')) {
                    emailHint.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: #f39c12;"></i> Valid KCA emails end with @students.kca.ac.ke or @kca.ac.ke';
                    emailHint.style.color = '#f39c12';
                    emailHint.style.display = 'block';
                }
            } else {
                emailHint.style.display = 'none';
            }
        });
    </script>
</body>
</html>