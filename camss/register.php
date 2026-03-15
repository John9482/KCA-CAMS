<?php
// ============================================
// CAMS - REGISTER PAGE (FIXED VERSION)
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

$pageTitle = "Register - CAMS";
$error = '';
$success = '';
$formData = [];

// Check if registration is allowed
$allowRegistration = getSetting($pdo, 'allow_registration', 1);
if (!$allowRegistration) {
    $error = "Registration is currently disabled. Please contact the administrator.";
}

// Get user type from URL or default to student
$userType = isset($_GET['type']) ? sanitize($_GET['type']) : 'student';
if (!in_array($userType, ['student', 'supervisor'])) {
    $userType = 'student';
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register']) && $allowRegistration) {
    // Collect form data
    $formData = [
        'username' => sanitize($_POST['username']),
        'email' => sanitize($_POST['email']),
        'password' => $_POST['password'],
        'confirm_password' => $_POST['confirm_password'],
        'first_name' => sanitize($_POST['first_name']),
        'last_name' => sanitize($_POST['last_name']),
        'phone' => sanitize($_POST['phone']),
        'user_type' => sanitize($_POST['user_type']),
        'department' => isset($_POST['department']) ? sanitize($_POST['department']) : '',
        'course' => isset($_POST['course']) ? sanitize($_POST['course']) : '',
        'registration_number' => isset($_POST['registration_number']) ? sanitize($_POST['registration_number']) : '',
        'year_of_study' => isset($_POST['year_of_study']) ? (int)$_POST['year_of_study'] : null,
        'semester' => isset($_POST['semester']) ? sanitize($_POST['semester']) : '',
        'staff_id' => isset($_POST['staff_id']) ? sanitize($_POST['staff_id']) : '',
        'designation' => isset($_POST['designation']) ? sanitize($_POST['designation']) : '',
        'specialization' => isset($_POST['specialization']) ? sanitize($_POST['specialization']) : ''
    ];
    
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = "Invalid security token. Please try again.";
    } else {
        // Validate required fields
        $requiredFields = ['username', 'email', 'password', 'confirm_password', 'first_name', 'last_name'];
        foreach ($requiredFields as $field) {
            if (empty($formData[$field])) {
                $error = "Please fill in all required fields.";
                break;
            }
        }
        
        if (!$error) {
            // Validate email format
            if (!validateEmail($formData['email'])) {
                $error = "Please enter a valid email address.";
            }
            // Validate KCA email based on user type
            elseif (!validateKCAEmail($formData['email'], $formData['user_type'])) {
                if ($formData['user_type'] == 'student') {
                    $error = "Please use a valid student email address ending with <strong>@students.kca.ac.ke</strong> (e.g., your.name@students.kca.ac.ke)";
                } else {
                    $error = "Please use a valid KCA University email address ending with <strong>@kca.ac.ke</strong> (e.g., your.name@kca.ac.ke)";
                }
            }
            // Check password match
            elseif ($formData['password'] !== $formData['confirm_password']) {
                $error = "Passwords do not match.";
            }
            // Check password strength
            elseif (strlen($formData['password']) < 8) {
                $error = "Password must be at least 8 characters long.";
            }
            // Check username availability
            elseif (usernameExists($pdo, $formData['username'])) {
                $error = "Username already exists. Please choose a different one.";
            }
            // Check email availability
            elseif (emailExists($pdo, $formData['email'])) {
                $error = "Email already registered. Please use a different email or login.";
            }
        }
        
        if (!$error) {
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                // Hash password
                $hashedPassword = hashPassword($formData['password']);
                
                // Insert user - students are pending by default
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
                    // Generate student number if not provided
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
                    
                    // Send welcome notification
                    sendNotification($pdo, $userId, 'Welcome to CAMS', 
                        'Welcome to the Comprehensive Attachment Management System! Your account is pending approval. You will be notified once approved.', 
                        'info');
                        
                    // Send notification to admin about new student registration
                    $admins = $pdo->query("SELECT user_id FROM users WHERE user_type = 'admin' AND status = 'active'")->fetchAll();
                    foreach ($admins as $admin) {
                        sendNotification($pdo, $admin['user_id'], 'New Student Registration',
                            "New student registered: {$formData['first_name']} {$formData['last_name']} ({$formData['email']})",
                            'info', $userId, 'user');
                    }
                    
                } elseif ($formData['user_type'] == 'supervisor') {
                    // Generate staff ID if not provided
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
                    
                    // Send notification to admin about new supervisor registration
                    $admins = $pdo->query("SELECT user_id FROM users WHERE user_type = 'admin' AND status = 'active'")->fetchAll();
                    foreach ($admins as $admin) {
                        sendNotification($pdo, $admin['user_id'], 'New Supervisor Registration',
                            "New supervisor registered: {$formData['first_name']} {$formData['last_name']} ({$formData['email']}). Requires approval.",
                            'warning', $userId, 'user');
                    }
                }
                
                // Commit transaction
                $pdo->commit();
                
                // Log activity
                logActivity($pdo, 'user_registration', "New {$formData['user_type']} registered: {$formData['username']}");
                
                // Set success message
                $successMessage = "Registration successful! ";
                if ($formData['user_type'] == 'supervisor') {
                    $successMessage .= "Your account is pending admin approval. You will be notified once approved.";
                } else {
                    $successMessage .= "Your account is pending approval. You will be able to login once your account is activated.";
                }
                
                $_SESSION['success'] = $successMessage;
                header('Location: login.php');
                exit();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Registration failed: " . $e->getMessage();
                logActivity($pdo, 'registration_error', "Registration failed: " . $e->getMessage());
            }
        }
    }
}

// Pre-fill form with GET parameters
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $formData['user_type'] = $userType;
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
                <h2>Join CAMS Today</h2>
            </div>
            <div class="auth-info">
                <h3>Why Register?</h3>
                <p>Create your account to access all features of the Comprehensive Attachment Management System.</p>
                <div class="user-type-info">
                    <div class="user-type-card <?php echo $userType == 'student' ? 'active' : ''; ?>" onclick="setUserType('student')">
                        <i class="fas fa-user-graduate"></i>
                        <h4>Student</h4>
                        <p>Apply for attachments, track progress, submit reports</p>
                    </div>
                    <div class="user-type-card <?php echo $userType == 'supervisor' ? 'active' : ''; ?>" onclick="setUserType('supervisor')">
                        <i class="fas fa-user-tie"></i>
                        <h4>Supervisor</h4>
                        <p>Monitor students, evaluate performance, provide guidance</p>
                    </div>
                </div>
                
                <div class="email-info mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                    <h4 style="color: white; font-size: 1.1rem;">Email Format Examples:</h4>
                    <p style="color: rgba(255,255,255,0.9); margin-bottom: 5px;">
                        <i class="fas fa-envelope"></i> <strong>Student:</strong> john.doe@students.kca.ac.ke
                    </p>
                    <p style="color: rgba(255,255,255,0.9); margin-bottom: 5px;">
                        <i class="fas fa-envelope"></i> <strong>Supervisor:</strong> john.doe@kca.ac.ke
                    </p>
                    <p style="color: rgba(255,255,255,0.9); margin-bottom: 0;">
                        <i class="fas fa-envelope"></i> <strong>Admin:</strong> admin@kca.ac.ke
                    </p>
                </div>
            </div>
        </div>
        
        <div class="auth-right">
            <div class="auth-form-container">
                <div class="auth-header">
                    <h2>Create Account</h2>
                    <p>Register as <?php echo ucfirst($userType); ?></p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!$allowRegistration): ?>
                    <div class="alert alert-warning">
                        <?php echo $error; ?>
                    </div>
                <?php else: ?>
                
                <form method="POST" action="" class="auth-form" id="registrationForm">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="user_type" id="user_type" value="<?php echo $userType; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name"><i class="fas fa-user"></i> First Name *</label>
                            <input type="text" id="first_name" name="first_name" required
                                   value="<?php echo isset($formData['first_name']) ? htmlspecialchars($formData['first_name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name"><i class="fas fa-user"></i> Last Name *</label>
                            <input type="text" id="last_name" name="last_name" required
                                   value="<?php echo isset($formData['last_name']) ? htmlspecialchars($formData['last_name']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="username"><i class="fas fa-at"></i> Username *</label>
                        <input type="text" id="username" name="username" required
                               value="<?php echo isset($formData['username']) ? htmlspecialchars($formData['username']) : ''; ?>"
                               onblur="checkUsername()">
                        <small class="form-text" id="usernameHelp">3-20 characters, letters and numbers only</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email Address *</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo isset($formData['email']) ? htmlspecialchars($formData['email']) : ''; ?>"
                               onblur="checkEmail()">
                        <small class="form-text" id="emailHelp">
                            <?php if ($userType == 'student'): ?>
                                Must end with <strong>@students.kca.ac.ke</strong> (e.g., your.name@students.kca.ac.ke)
                            <?php else: ?>
                                Must end with <strong>@kca.ac.ke</strong> (e.g., your.name@kca.ac.ke)
                            <?php endif; ?>
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="tel" id="phone" name="phone"
                               value="<?php echo isset($formData['phone']) ? htmlspecialchars($formData['phone']) : ''; ?>">
                    </div>
                    
                    <?php if ($userType == 'student'): ?>
                        <div class="form-group">
                            <label for="registration_number"><i class="fas fa-id-card"></i> Registration Number</label>
                            <input type="text" id="registration_number" name="registration_number"
                                   value="<?php echo isset($formData['registration_number']) ? htmlspecialchars($formData['registration_number']) : ''; ?>">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="year_of_study"><i class="fas fa-calendar-alt"></i> Year of Study</label>
                                <select id="year_of_study" name="year_of_study">
                                    <option value="">Select Year</option>
                                    <option value="1" <?php echo (isset($formData['year_of_study']) && $formData['year_of_study'] == 1) ? 'selected' : ''; ?>>Year 1</option>
                                    <option value="2" <?php echo (isset($formData['year_of_study']) && $formData['year_of_study'] == 2) ? 'selected' : ''; ?>>Year 2</option>
                                    <option value="3" <?php echo (isset($formData['year_of_study']) && $formData['year_of_study'] == 3) ? 'selected' : ''; ?>>Year 3</option>
                                    <option value="4" <?php echo (isset($formData['year_of_study']) && $formData['year_of_study'] == 4) ? 'selected' : ''; ?>>Year 4</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="semester"><i class="fas fa-book"></i> Semester</label>
                                <select id="semester" name="semester">
                                    <option value="">Select Semester</option>
                                    <option value="1" <?php echo (isset($formData['semester']) && $formData['semester'] == '1') ? 'selected' : ''; ?>>Semester 1</option>
                                    <option value="2" <?php echo (isset($formData['semester']) && $formData['semester'] == '2') ? 'selected' : ''; ?>>Semester 2</option>
                                    <option value="3" <?php echo (isset($formData['semester']) && $formData['semester'] == '3') ? 'selected' : ''; ?>>Semester 3</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="department"><i class="fas fa-building"></i> Department</label>
                                <input type="text" id="department" name="department"
                                       value="<?php echo isset($formData['department']) ? htmlspecialchars($formData['department']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="course"><i class="fas fa-graduation-cap"></i> Course</label>
                                <input type="text" id="course" name="course"
                                       value="<?php echo isset($formData['course']) ? htmlspecialchars($formData['course']) : ''; ?>">
                            </div>
                        </div>
                        
                    <?php else: // Supervisor registration ?>
                        <div class="form-group">
                            <label for="staff_id"><i class="fas fa-id-badge"></i> Staff ID</label>
                            <input type="text" id="staff_id" name="staff_id"
                                   value="<?php echo isset($formData['staff_id']) ? htmlspecialchars($formData['staff_id']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="department"><i class="fas fa-building"></i> Department *</label>
                            <input type="text" id="department" name="department" required
                                   value="<?php echo isset($formData['department']) ? htmlspecialchars($formData['department']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="designation"><i class="fas fa-briefcase"></i> Designation</label>
                            <input type="text" id="designation" name="designation"
                                   value="<?php echo isset($formData['designation']) ? htmlspecialchars($formData['designation']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="specialization"><i class="fas fa-star"></i> Specialization</label>
                            <textarea id="specialization" name="specialization" rows="3"><?php echo isset($formData['specialization']) ? htmlspecialchars($formData['specialization']) : ''; ?></textarea>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password"><i class="fas fa-lock"></i> Password *</label>
                            <input type="password" id="password" name="password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                            <small class="form-text">Minimum 8 characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password"><i class="fas fa-lock"></i> Confirm Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group terms">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <button type="submit" name="register" class="btn btn-primary btn-block">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>
                
                <?php endif; ?>
                
                <div class="auth-footer">
                    <p>Already have an account? <a href="login.php">Sign in here</a></p>
                    <p>Return to <a href="index.php">homepage</a></p>
                </div>
                
                <div class="user-type-hint">
                    <h4>Email Format Examples:</h4>
                    <div class="credentials">
                        <div class="credential-type">
                            <strong>Student:</strong> your.name@students.kca.ac.ke
                        </div>
                        <div class="credential-type">
                            <strong>Supervisor:</strong> your.name@kca.ac.ke
                        </div>
                        <div class="credential-type">
                            <strong>Admin:</strong> your.name@kca.ac.ke
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/auth.js"></script>
    <script>
        function setUserType(type) {
            document.getElementById('user_type').value = type;
            window.location.href = `register.php?type=${type}`;
        }
        
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        function checkUsername() {
            const username = document.getElementById('username').value;
            const helpText = document.getElementById('usernameHelp');
            
            if (username.length < 3) {
                helpText.style.color = 'red';
                helpText.textContent = 'Username must be at least 3 characters';
                return false;
            }
            
            if (!/^[a-zA-Z0-9_]+$/.test(username)) {
                helpText.style.color = 'red';
                helpText.textContent = 'Only letters, numbers and underscore allowed';
                return false;
            }
            
            // Check availability via AJAX
            fetch('api/check_username.php?username=' + encodeURIComponent(username))
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        helpText.style.color = 'red';
                        helpText.textContent = 'Username already taken';
                        return false;
                    } else {
                        helpText.style.color = 'green';
                        helpText.textContent = 'Username available';
                        return true;
                    }
                })
                .catch(error => {
                    console.error('Error checking username:', error);
                });
            
            helpText.style.color = 'green';
            helpText.textContent = 'Checking availability...';
            return true;
        }
        
        function checkEmail() {
            const email = document.getElementById('email').value;
            const userType = document.getElementById('user_type').value;
            const helpText = document.getElementById('emailHelp');
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                helpText.style.color = 'red';
                helpText.textContent = 'Invalid email format';
                return false;
            }
            
            // Check domain based on user type
            if (userType === 'student') {
                if (!email.endsWith('@students.kca.ac.ke')) {
                    helpText.style.color = 'red';
                    helpText.textContent = 'Student email must end with @students.kca.ac.ke';
                    return false;
                }
            } else {
                if (!email.endsWith('@kca.ac.ke')) {
                    helpText.style.color = 'red';
                    helpText.textContent = 'Supervisor email must end with @kca.ac.ke';
                    return false;
                }
            }
            
            // Check availability via AJAX
            fetch('api/check_email.php?email=' + encodeURIComponent(email))
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        helpText.style.color = 'red';
                        helpText.textContent = 'Email already registered';
                        return false;
                    } else {
                        helpText.style.color = 'green';
                        helpText.textContent = 'Email available';
                        return true;
                    }
                })
                .catch(error => {
                    console.error('Error checking email:', error);
                });
            
            helpText.style.color = 'green';
            helpText.textContent = 'Valid email format';
            return true;
        }
        
        // Validate form on submit
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const userType = document.getElementById('user_type').value;
            
            let isValid = true;
            let errorMessage = '';
            
            // Username validation
            if (username.length < 3) {
                errorMessage += 'Username must be at least 3 characters.\n';
                isValid = false;
            }
            
            if (!/^[a-zA-Z0-9_]+$/.test(username)) {
                errorMessage += 'Username can only contain letters, numbers, and underscores.\n';
                isValid = false;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                errorMessage += 'Please enter a valid email address.\n';
                isValid = false;
            }
            
            if (userType === 'student' && !email.endsWith('@students.kca.ac.ke')) {
                errorMessage += 'Student email must end with @students.kca.ac.ke\n';
                isValid = false;
            } else if (userType === 'supervisor' && !email.endsWith('@kca.ac.ke')) {
                errorMessage += 'Supervisor email must end with @kca.ac.ke\n';
                isValid = false;
            }
            
            // Password validation
            if (password.length < 8) {
                errorMessage += 'Password must be at least 8 characters long.\n';
                isValid = false;
            }
            
            if (password !== confirmPassword) {
                errorMessage += 'Passwords do not match.\n';
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                alert(errorMessage);
            }
        });
    </script>
</body>
</html>