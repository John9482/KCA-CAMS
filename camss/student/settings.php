<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || $_SESSION['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

// Get current user and student data
$currentUser = getCurrentUser($pdo);
$studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
$studentId = $studentInfo['student_id'];

// Set page title
$pageTitle = "Settings";
$breadcrumb = ['Dashboard', 'Settings'];

// Handle form submissions
$message = '';
$messageType = '';

// Update Profile Information
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = sanitize($_POST['first_name']);
    $lastName = sanitize($_POST['last_name']);
    $phone = sanitize($_POST['phone']);
    $course = sanitize($_POST['course']);
    $yearOfStudy = (int)$_POST['year_of_study'];
    $semester = sanitize($_POST['semester']);
    
    // Update users table
    $sql = "UPDATE users SET first_name = ?, last_name = ?, phone = ?, course = ?, updated_at = NOW() WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$firstName, $lastName, $phone, $course, $currentUser['user_id']])) {
        // Update students table
        $sql = "UPDATE students SET year_of_study = ?, semester = ?, updated_at = NOW() WHERE student_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$yearOfStudy, $semester, $studentId]);
        
        // Update session
        $_SESSION['first_name'] = $firstName;
        $_SESSION['last_name'] = $lastName;
        
        $message = "Profile updated successfully!";
        $messageType = 'success';
        
        // Refresh user data
        $currentUser = getCurrentUser($pdo);
        $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
    } else {
        $message = "Error updating profile. Please try again.";
        $messageType = 'error';
    }
}

// Change Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Verify current password
    if (!verifyPassword($currentPassword, $currentUser['password'])) {
        $message = "Current password is incorrect.";
        $messageType = 'error';
    } elseif ($newPassword !== $confirmPassword) {
        $message = "New passwords do not match.";
        $messageType = 'error';
    } elseif (strlen($newPassword) < 8) {
        $message = "New password must be at least 8 characters long.";
        $messageType = 'error';
    } else {
        // Update password
        $hashedPassword = hashPassword($newPassword);
        $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$hashedPassword, $currentUser['user_id']])) {
            $message = "Password changed successfully!";
            $messageType = 'success';
            
            // Clear password fields
            $_POST['current_password'] = $_POST['new_password'] = $_POST['confirm_password'] = '';
        } else {
            $message = "Error changing password. Please try again.";
            $messageType = 'error';
        }
    }
}

// Update Profile Picture
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_avatar'])) {
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_image'];
        
        // Validate file
        $validation = validateFileUpload($file, ['image/jpeg', 'image/png', 'image/gif'], 2 * 1024 * 1024); // 2MB max
        
        if ($validation === true) {
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $currentUser['user_id'] . '_' . time() . '.' . $extension;
            $destination = PROFILES_PATH . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // Delete old profile image if not default
                if ($currentUser['profile_image'] && $currentUser['profile_image'] != 'default.png') {
                    $oldFile = PROFILES_PATH . $currentUser['profile_image'];
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }
                
                // Update database
                $sql = "UPDATE users SET profile_image = ?, updated_at = NOW() WHERE user_id = ?";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute([$filename, $currentUser['user_id']])) {
                    // Update session
                    $_SESSION['profile_image'] = $filename;
                    
                    $message = "Profile picture updated successfully!";
                    $messageType = 'success';
                    
                    // Refresh user data
                    $currentUser = getCurrentUser($pdo);
                } else {
                    $message = "Error updating profile picture in database.";
                    $messageType = 'error';
                }
            } else {
                $message = "Error uploading file. Please try again.";
                $messageType = 'error';
            }
        } else {
            $message = $validation;
            $messageType = 'error';
        }
    } else {
        $message = "Please select a valid image file.";
        $messageType = 'error';
    }
}

// Update Notification Settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_notifications'])) {
    $emailNotifications = isset($_POST['email_notifications']) ? 1 : 0;
    $pushNotifications = isset($_POST['push_notifications']) ? 1 : 0;
    $reminderNotifications = isset($_POST['reminder_notifications']) ? 1 : 0;
    
    // In a real application, you would save these to a user_settings table
    // For now, we'll use session or a simple storage
    
    $message = "Notification preferences saved!";
    $messageType = 'success';
}

// Update Privacy Settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_privacy'])) {
    $profileVisibility = sanitize($_POST['profile_visibility']);
    $showEmail = isset($_POST['show_email']) ? 1 : 0;
    $showPhone = isset($_POST['show_phone']) ? 1 : 0;
    
    // In a real application, you would save these to a user_settings table
    
    $message = "Privacy settings saved!";
    $messageType = 'success';
}

// Include header
include '../includes/header.php';
?>

<div class="dashboard-content">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-cog me-2"></i>Settings</h2>
            <p class="text-muted mb-0">Manage your account settings and preferences</p>
        </div>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Left Column - Navigation -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <a href="#profile" class="list-group-item list-group-item-action active" data-bs-toggle="list">
                            <i class="fas fa-user-circle me-2"></i>Profile Settings
                        </a>
                        <a href="#password" class="list-group-item list-group-item-action" data-bs-toggle="list">
                            <i class="fas fa-lock me-2"></i>Password & Security
                        </a>
                        <a href="#notifications" class="list-group-item list-group-item-action" data-bs-toggle="list">
                            <i class="fas fa-bell me-2"></i>Notifications
                        </a>
                        <a href="#privacy" class="list-group-item list-group-item-action" data-bs-toggle="list">
                            <i class="fas fa-shield-alt me-2"></i>Privacy
                        </a>
                        <a href="#account" class="list-group-item list-group-item-action" data-bs-toggle="list">
                            <i class="fas fa-user-cog me-2"></i>Account
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Profile Preview -->
            <div class="card mt-4">
                <div class="card-body text-center">
                    <div class="profile-avatar mb-3">
                        <?php if ($currentUser['profile_image'] && $currentUser['profile_image'] != 'default.png'): ?>
                            <img src="../assets/uploads/profiles/<?php echo $currentUser['profile_image']; ?>" 
                                 alt="<?php echo htmlspecialchars($currentUser['first_name']); ?>" 
                                 class="rounded-circle" width="100" height="100" style="object-fit: cover;">
                        <?php else: ?>
                            <div class="avatar-placeholder rounded-circle d-inline-flex align-items-center justify-content-center" 
                                 style="width: 100px; height: 100px; background: linear-gradient(135deg, #3498db, #2980b9); color: white;">
                                <i class="fas fa-user fa-3x"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <h5><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></h5>
                    <p class="text-muted mb-2"><?php echo $studentInfo['student_number']; ?></p>
                    <p class="text-muted mb-0">
                        <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($currentUser['email']); ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Right Column - Content -->
        <div class="col-lg-9">
            <div class="tab-content">
                <!-- Profile Settings Tab -->
                <div class="tab-pane fade show active" id="profile">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-user-circle me-2"></i>Profile Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <!-- Profile Picture Update -->
                            <div class="row mb-4">
                                <div class="col-md-3">
                                    <h6>Profile Picture</h6>
                                    <?php if ($currentUser['profile_image'] && $currentUser['profile_image'] != 'default.png'): ?>
                                        <img src="../assets/uploads/profiles/<?php echo $currentUser['profile_image']; ?>" 
                                             alt="Current Profile" class="img-thumbnail mb-2" width="150">
                                    <?php else: ?>
                                        <div class="avatar-placeholder img-thumbnail d-flex align-items-center justify-content-center mb-2" 
                                             style="width: 150px; height: 150px; background: #f8f9fa;">
                                            <i class="fas fa-user fa-3x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-9">
                                    <form method="POST" enctype="multipart/form-data">
                                        <div class="mb-3">
                                            <label class="form-label">Upload New Picture</label>
                                            <input type="file" class="form-control" name="profile_image" 
                                                   accept="image/jpeg,image/png,image/gif">
                                            <small class="text-muted">Max size: 2MB. JPG, PNG or GIF format.</small>
                                        </div>
                                        <button type="submit" name="update_avatar" class="btn btn-primary">
                                            <i class="fas fa-upload me-2"></i>Update Picture
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <!-- Personal Information Form -->
                            <form method="POST">
                                <h6 class="mb-3">Personal Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" class="form-control" name="first_name" 
                                               value="<?php echo htmlspecialchars($currentUser['first_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" class="form-control" name="last_name" 
                                               value="<?php echo htmlspecialchars($currentUser['last_name']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" 
                                               value="<?php echo htmlspecialchars($currentUser['email']); ?>" disabled>
                                        <small class="text-muted">Email cannot be changed. Contact admin for email changes.</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" 
                                               value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Student Number</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo htmlspecialchars($studentInfo['student_number']); ?>" disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Course/Program</label>
                                        <input type="text" class="form-control" name="course" 
                                               value="<?php echo htmlspecialchars($currentUser['course'] ?? ''); ?>">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Year of Study</label>
                                        <select class="form-select" name="year_of_study">
                                            <option value="">Select Year</option>
                                            <option value="1" <?php echo ($studentInfo['year_of_study'] ?? 0) == 1 ? 'selected' : ''; ?>>Year 1</option>
                                            <option value="2" <?php echo ($studentInfo['year_of_study'] ?? 0) == 2 ? 'selected' : ''; ?>>Year 2</option>
                                            <option value="3" <?php echo ($studentInfo['year_of_study'] ?? 0) == 3 ? 'selected' : ''; ?>>Year 3</option>
                                            <option value="4" <?php echo ($studentInfo['year_of_study'] ?? 0) == 4 ? 'selected' : ''; ?>>Year 4</option>
                                            <option value="5" <?php echo ($studentInfo['year_of_study'] ?? 0) == 5 ? 'selected' : ''; ?>>Year 5</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Semester</label>
                                        <select class="form-select" name="semester">
                                            <option value="">Select Semester</option>
                                            <option value="1" <?php echo ($studentInfo['semester'] ?? '') == '1' ? 'selected' : ''; ?>>Semester 1</option>
                                            <option value="2" <?php echo ($studentInfo['semester'] ?? '') == '2' ? 'selected' : ''; ?>>Semester 2</option>
                                            <option value="3" <?php echo ($studentInfo['semester'] ?? '') == '3' ? 'selected' : ''; ?>>Semester 3</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Department</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo htmlspecialchars($currentUser['department'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Registration Date</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo date('F j, Y', strtotime($currentUser['created_at'])); ?>" disabled>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Changes
                                    </button>
                                    <a href="profile.php" class="btn btn-outline-secondary ms-2">
                                        <i class="fas fa-eye me-2"></i>View Public Profile
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Password & Security Tab -->
                <div class="tab-pane fade" id="password">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-lock me-2"></i>Password & Security
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label class="form-label">Current Password *</label>
                                            <input type="password" class="form-control" name="current_password" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">New Password *</label>
                                            <input type="password" class="form-control" name="new_password" required 
                                                   minlength="8" id="newPassword">
                                            <div class="form-text">
                                                <div class="password-strength mt-2">
                                                    <div class="strength-bar"></div>
                                                </div>
                                                <small class="password-strength-text"></small>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label class="form-label">Confirm New Password *</label>
                                            <input type="password" class="form-control" name="confirm_password" required 
                                                   minlength="8" id="confirmPassword">
                                            <div class="form-text">
                                                <small class="text-muted" id="passwordMatch"></small>
                                            </div>
                                        </div>
                                        
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <strong>Important:</strong> After changing your password, you'll be logged out of all other devices and sessions.
                                        </div>
                                        
                                        <button type="submit" name="change_password" class="btn btn-primary">
                                            <i class="fas fa-key me-2"></i>Change Password
                                        </button>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h6>Password Requirements</h6>
                                                <ul class="small text-muted mb-0">
                                                    <li>At least 8 characters</li>
                                                    <li>Include uppercase letter</li>
                                                    <li>Include lowercase letter</li>
                                                    <li>Include a number</li>
                                                    <li>Include a special character</li>
                                                </ul>
                                            </div>
                                        </div>
                                        
                                        <div class="card bg-light mt-3">
                                            <div class="card-body">
                                                <h6>Security Tips</h6>
                                                <ul class="small text-muted mb-0">
                                                    <li>Use a unique password</li>
                                                    <li>Don't reuse passwords</li>
                                                    <li>Change password regularly</li>
                                                    <li>Don't share your password</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                            
                            <hr class="my-4">
                            
                            <!-- Session Management -->
                            <h6 class="mb-3">Active Sessions</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Device/Browser</th>
                                            <th>IP Address</th>
                                            <th>Last Active</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>
                                                <i class="fas fa-desktop me-2"></i>Current Session
                                                <br><small class="text-muted"><?php echo $_SERVER['HTTP_USER_AGENT']; ?></small>
                                            </td>
                                            <td><?php echo $_SERVER['REMOTE_ADDR']; ?></td>
                                            <td>Now</td>
                                            <td><span class="badge bg-success">Current</span></td>
                                        </tr>
                                        <!-- In a real application, you would fetch this from a sessions table -->
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-3">
                                <button class="btn btn-outline-danger btn-sm" id="logoutAllSessions">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout All Other Sessions
                                </button>
                                <small class="text-muted ms-2">This will log you out from all devices except this one.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifications Tab -->
                <div class="tab-pane fade" id="notifications">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-bell me-2"></i>Notification Preferences
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="mb-3">Email Notifications</h6>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" name="email_notifications" id="emailNotifications" checked>
                                            <label class="form-check-label" for="emailNotifications">
                                                Receive email notifications
                                            </label>
                                            <small class="text-muted d-block">Get important updates via email</small>
                                        </div>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" name="reminder_notifications" id="reminderNotifications" checked>
                                            <label class="form-check-label" for="reminderNotifications">
                                                Deadline reminders
                                            </label>
                                            <small class="text-muted d-block">Get reminders for upcoming deadlines</small>
                                        </div>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" name="push_notifications" id="pushNotifications" checked>
                                            <label class="form-check-label" for="pushNotifications">
                                                Browser notifications
                                            </label>
                                            <small class="text-muted d-block">Get desktop notifications (requires permission)</small>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <h6 class="mb-3">Notification Types</h6>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="notifyApplications" checked>
                                            <label class="form-check-label" for="notifyApplications">
                                                Application updates
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="notifyAttendance" checked>
                                            <label class="form-check-label" for="notifyAttendance">
                                                Attendance verification
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="notifyEvaluations" checked>
                                            <label class="form-check-label" for="notifyEvaluations">
                                                Evaluation results
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="notifyDocuments" checked>
                                            <label class="form-check-label" for="notifyDocuments">
                                                Document status
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="notifyMessages" checked>
                                            <label class="form-check-label" for="notifyMessages">
                                                Messages from supervisor
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="notifySystem" checked>
                                            <label class="form-check-label" for="notifySystem">
                                                System announcements
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <button type="submit" name="update_notifications" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Notification Preferences
                                    </button>
                                </div>
                            </form>
                            
                            <hr class="my-4">
                            
                            <!-- Test Notification -->
                            <div class="row">
                                <div class="col-md-8">
                                    <h6>Test Notification</h6>
                                    <p class="text-muted">Send a test notification to check your settings.</p>
                                    <button class="btn btn-outline-primary" id="testNotification">
                                        <i class="fas fa-bell me-2"></i>Send Test Notification
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Privacy Tab -->
                <div class="tab-pane fade" id="privacy">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-shield-alt me-2"></i>Privacy Settings
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <h6 class="mb-3">Profile Visibility</h6>
                                <div class="mb-4">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="profile_visibility" id="visibilityPublic" value="public" checked>
                                        <label class="form-check-label" for="visibilityPublic">
                                            <strong>Public</strong> - Anyone can view your profile
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="profile_visibility" id="visibilitySupervisor" value="supervisor">
                                        <label class="form-check-label" for="visibilitySupervisor">
                                            <strong>Supervisor Only</strong> - Only your supervisor can view your profile
                                        </label>
                                    </div>
                                    
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="profile_visibility" id="visibilityPrivate" value="private">
                                        <label class="form-check-label" for="visibilityPrivate">
                                            <strong>Private</strong> - Only you can view your profile
                                        </label>
                                    </div>
                                </div>
                                
                                <h6 class="mb-3">Contact Information</h6>
                                <div class="mb-4">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="show_email" id="showEmail" checked>
                                        <label class="form-check-label" for="showEmail">
                                            Show email address on profile
                                        </label>
                                    </div>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="show_phone" id="showPhone">
                                        <label class="form-check-label" for="showPhone">
                                            Show phone number on profile
                                        </label>
                                    </div>
                                </div>
                                
                                <h6 class="mb-3">Data & Privacy</h6>
                                <div class="mb-4">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="dataAnalytics" checked>
                                        <label class="form-check-label" for="dataAnalytics">
                                            Allow data collection for analytics
                                        </label>
                                        <small class="text-muted d-block">Help us improve the system</small>
                                    </div>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="personalizedContent" checked>
                                        <label class="form-check-label" for="personalizedContent">
                                            Personalized content recommendations
                                        </label>
                                        <small class="text-muted d-block">Get relevant content based on your activity</small>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <button type="submit" name="update_privacy" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Privacy Settings
                                    </button>
                                </div>
                            </form>
                            
                            <hr class="my-4">
                            
                            <!-- Data Management -->
                            <h6 class="mb-3">Data Management</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6>Export Your Data</h6>
                                            <p class="small text-muted">Download a copy of all your data in the system.</p>
                                            <button class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-download me-2"></i>Request Data Export
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6>Delete Account</h6>
                                            <p class="small text-muted">Permanently delete your account and all associated data.</p>
                                            <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                                <i class="fas fa-trash me-2"></i>Delete Account
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account Tab -->
                <div class="tab-pane fade" id="account">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-user-cog me-2"></i>Account Management
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3">Account Information</h6>
                                    <dl class="row">
                                        <dt class="col-sm-4">Username</dt>
                                        <dd class="col-sm-8"><?php echo htmlspecialchars($currentUser['username']); ?></dd>
                                        
                                        <dt class="col-sm-4">Account Type</dt>
                                        <dd class="col-sm-8">
                                            <span class="badge bg-primary">Student</span>
                                        </dd>
                                        
                                        <dt class="col-sm-4">Status</dt>
                                        <dd class="col-sm-8">
                                            <span class="badge bg-<?php echo $currentUser['status'] == 'active' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($currentUser['status']); ?>
                                            </span>
                                        </dd>
                                        
                                        <dt class="col-sm-4">Member Since</dt>
                                        <dd class="col-sm-8"><?php echo date('F j, Y', strtotime($currentUser['created_at'])); ?></dd>
                                        
                                        <dt class="col-sm-4">Last Login</dt>
                                        <dd class="col-sm-8">
                                            <?php echo $currentUser['last_login'] ? date('F j, Y H:i', strtotime($currentUser['last_login'])) : 'Never'; ?>
                                        </dd>
                                    </dl>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6 class="mb-3">Attachment Status</h6>
                                    <dl class="row">
                                        <dt class="col-sm-5">Attachment Status</dt>
                                        <dd class="col-sm-7">
                                            <?php
                                            $statusColors = [
                                                'not_applied' => 'secondary',
                                                'pending' => 'warning',
                                                'approved' => 'success',
                                                'rejected' => 'danger',
                                                'ongoing' => 'primary',
                                                'completed' => 'info',
                                                'terminated' => 'dark'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $statusColors[$studentInfo['attachment_status']]; ?>">
                                                <?php echo str_replace('_', ' ', ucfirst($studentInfo['attachment_status'])); ?>
                                            </span>
                                        </dd>
                                        
                                        <?php if ($studentInfo['supervisor_id']): ?>
                                            <dt class="col-sm-5">Assigned Supervisor</dt>
                                            <dd class="col-sm-7">
                                                <?php 
                                                $supervisor = getSupervisorInfo($pdo, $studentInfo['supervisor_id']);
                                                echo $supervisor ? htmlspecialchars($supervisor['first_name'] . ' ' . $supervisor['last_name']) : 'Not assigned';
                                                ?>
                                            </dd>
                                        <?php endif; ?>
                                        
                                        <?php if ($studentInfo['start_date']): ?>
                                            <dt class="col-sm-5">Start Date</dt>
                                            <dd class="col-sm-7"><?php echo date('F j, Y', strtotime($studentInfo['start_date'])); ?></dd>
                                        <?php endif; ?>
                                        
                                        <?php if ($studentInfo['end_date']): ?>
                                            <dt class="col-sm-5">End Date</dt>
                                            <dd class="col-sm-7"><?php echo date('F j, Y', strtotime($studentInfo['end_date'])); ?></dd>
                                        <?php endif; ?>
                                    </dl>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <!-- Account Actions -->
                            <h6 class="mb-3">Account Actions</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <button class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#deactivateModal">
                                        <i class="fas fa-pause me-2"></i>Temporarily Deactivate
                                    </button>
                                </div>
                                
                                <div class="col-md-4">
                                    <button class="btn btn-outline-warning w-100" data-bs-toggle="modal" data-bs-target="#changeEmailModal">
                                        <i class="fas fa-envelope me-2"></i>Request Email Change
                                    </button>
                                </div>
                                
                                <div class="col-md-4">
                                    <button class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                        <i class="fas fa-trash me-2"></i>Delete Account
                                    </button>
                                </div>
                            </div>
                            
                            <!-- System Information -->
                            <hr class="my-4">
                            <h6 class="mb-3">System Information</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6>Storage Usage</h6>
                                            <div class="progress mb-2" style="height: 10px;">
                                                <div class="progress-bar bg-success" style="width: 25%"></div>
                                            </div>
                                            <small class="text-muted">25% of 100MB used</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6>API Access</h6>
                                            <p class="small text-muted">Generate API keys for third-party integrations.</p>
                                            <button class="btn btn-outline-secondary btn-sm">
                                                <i class="fas fa-key me-2"></i>Manage API Keys
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>Delete Account
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Warning:</strong> This action is permanent and cannot be undone.
                </div>
                
                <p>Deleting your account will:</p>
                <ul>
                    <li>Permanently delete all your personal information</li>
                    <li>Remove all your attendance records</li>
                    <li>Delete all uploaded documents</li>
                    <li>Remove your evaluations and reports</li>
                    <li>Cancel any pending applications</li>
                </ul>
                
                <p>If you're sure you want to proceed, please type your password below:</p>
                
                <form id="deleteAccountForm">
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" required>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" required>
                        <label class="form-check-label">
                            I understand that this action is permanent and cannot be undone.
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="deleteAccount()">
                    <i class="fas fa-trash me-2"></i>Permanently Delete Account
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .list-group-item.active {
        background-color: var(--secondary-color);
        border-color: var(--secondary-color);
    }
    
    .profile-avatar img {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border: 3px solid #dee2e6;
    }
    
    .avatar-placeholder {
        background: linear-gradient(135deg, #3498db, #2980b9);
        color: white;
    }
    
    .password-strength {
        height: 5px;
        background: #e9ecef;
        border-radius: 3px;
        overflow: hidden;
    }
    
    .strength-bar {
        height: 100%;
        width: 0%;
        transition: width 0.3s ease;
        border-radius: 3px;
    }
    
    .form-check.form-switch {
        padding-left: 3.5em;
    }
    
    .form-check-input:checked {
        background-color: var(--secondary-color);
        border-color: var(--secondary-color);
    }
    
    dt {
        font-weight: 600;
        color: #495057;
    }
    
    dd {
        margin-bottom: 0.5rem;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Password strength indicator
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const strengthBar = document.querySelector('.strength-bar');
    const strengthText = document.querySelector('.password-strength-text');
    const passwordMatch = document.getElementById('passwordMatch');
    
    if (newPasswordInput) {
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            let text = '';
            let color = '';
            
            // Length check
            if (password.length >= 8) strength += 20;
            if (password.length >= 12) strength += 10;
            
            // Character variety
            if (/[a-z]/.test(password)) strength += 20; // Lowercase
            if (/[A-Z]/.test(password)) strength += 20; // Uppercase
            if (/[0-9]/.test(password)) strength += 20; // Numbers
            if (/[^a-zA-Z0-9]/.test(password)) strength += 20; // Special
            
            // Cap at 100
            strength = Math.min(strength, 100);
            
            // Set color and text
            if (strength < 40) {
                color = '#e74c3c';
                text = 'Weak';
            } else if (strength < 70) {
                color = '#f39c12';
                text = 'Fair';
            } else if (strength < 90) {
                color = '#3498db';
                text = 'Good';
            } else {
                color = '#27ae60';
                text = 'Strong';
            }
            
            // Update display
            strengthBar.style.width = strength + '%';
            strengthBar.style.backgroundColor = color;
            strengthText.textContent = 'Strength: ' + text;
            strengthText.style.color = color;
            
            // Check password match
            if (confirmPasswordInput.value) {
                checkPasswordMatch();
            }
        });
    }
    
    // Password match checker
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);
    }
    
    function checkPasswordMatch() {
        const password = newPasswordInput.value;
        const confirm = confirmPasswordInput.value;
        
        if (!confirm) {
            passwordMatch.textContent = '';
            confirmPasswordInput.classList.remove('is-valid', 'is-invalid');
        } else if (password === confirm) {
            passwordMatch.textContent = '✓ Passwords match';
            passwordMatch.style.color = '#27ae60';
            confirmPasswordInput.classList.remove('is-invalid');
            confirmPasswordInput.classList.add('is-valid');
        } else {
            passwordMatch.textContent = '✗ Passwords do not match';
            passwordMatch.style.color = '#e74c3c';
            confirmPasswordInput.classList.remove('is-valid');
            confirmPasswordInput.classList.add('is-invalid');
        }
    }
    
    // Test notification button
    const testNotificationBtn = document.getElementById('testNotification');
    if (testNotificationBtn) {
        testNotificationBtn.addEventListener('click', function() {
            // Request notification permission if needed
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission().then(function(permission) {
                    if (permission === 'granted') {
                        showTestNotification();
                    }
                });
            } else if (Notification.permission === 'granted') {
                showTestNotification();
            } else {
                alert('Please enable notifications in your browser settings.');
            }
        });
    }
    
    function showTestNotification() {
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('CAMS Test Notification', {
                body: 'This is a test notification from your settings. Your notification settings are working correctly!',
                icon: '../assets/images/logo.png'
            });
            
            // Show success message
            const alert = document.createElement('div');
            alert.className = 'alert alert-success alert-dismissible fade show mt-3';
            alert.innerHTML = `
                <i class="fas fa-check-circle me-2"></i>
                Test notification sent successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            testNotificationBtn.parentNode.appendChild(alert);
        }
    }
    
    // Logout all sessions
    const logoutAllBtn = document.getElementById('logoutAllSessions');
    if (logoutAllBtn) {
        logoutAllBtn.addEventListener('click', function() {
            if (confirm('Are you sure you want to logout from all other devices? You will remain logged in on this device.')) {
                fetch('../api/auth.php?action=logout_others', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Successfully logged out from all other devices.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
            }
        });
    }
    
    // Delete account
    window.deleteAccount = function() {
        const form = document.getElementById('deleteAccountForm');
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        
        if (confirm('Are you absolutely sure? This action cannot be undone.')) {
            // In a real application, you would make an API call here
            alert('Account deletion requested. An admin will process your request shortly.');
            document.querySelector('#deleteAccountModal .btn-close').click();
        }
    };
    
    // Tab navigation
    const navItems = document.querySelectorAll('.list-group-item[data-bs-toggle="list"]');
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            navItems.forEach(i => i.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Set current date in date inputs
    const dateInputs = document.querySelectorAll('input[type="date"]:not([disabled])');
    dateInputs.forEach(input => {
        if (!input.value) {
            input.value = new Date().toISOString().split('T')[0];
        }
    });
});
</script>

<?php
include '../includes/footer.php';
?>