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
$pageTitle = "My Profile";
$breadcrumb = [
    '<a href="index.php">Dashboard</a>',
    'My Profile'
];

$errors = [];
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Validate CSRF token
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            $errors[] = "Invalid security token. Please try again.";
        }
        
        // Get form data
        $firstName = sanitize($_POST['first_name'] ?? '');
        $lastName = sanitize($_POST['last_name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $department = sanitize($_POST['department'] ?? '');
        $designation = sanitize($_POST['designation'] ?? '');
        $specialization = sanitize($_POST['specialization'] ?? '');
        
        // Validate required fields
        if (empty($firstName)) {
            $errors[] = "First name is required.";
        }
        if (empty($lastName)) {
            $errors[] = "Last name is required.";
        }
        if (empty($department)) {
            $errors[] = "Department is required.";
        }
        
        // Handle profile image upload
        $profileImage = $currentUser['profile_image']; // Keep existing by default
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == UPLOAD_ERR_OK) {
            $file = $_FILES['profile_image'];
            
            // Check file size (max 2MB)
            $maxSize = 2 * 1024 * 1024;
            if ($file['size'] > $maxSize) {
                $errors[] = "Profile image size exceeds maximum allowed size of 2MB.";
            }
            
            // Check file type
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, $allowedTypes)) {
                $errors[] = "Invalid image type. Allowed types: JPG, PNG, GIF";
            }
            
            // Generate unique filename
            if (empty($errors)) {
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'supervisor_' . $supervisorInfo['supervisor_id'] . '_' . time() . '.' . $extension;
                $uploadPath = '../assets/uploads/profiles/' . $filename;
                
                // Delete old image if exists and not default
                if ($profileImage && $profileImage != 'default.png' && file_exists('../assets/uploads/profiles/' . $profileImage)) {
                    unlink('../assets/uploads/profiles/' . $profileImage);
                }
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    $profileImage = $filename;
                } else {
                    $errors[] = "Failed to upload profile image.";
                }
            }
        }
        
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                // Update users table
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET first_name = ?, last_name = ?, phone = ?, profile_image = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([$firstName, $lastName, $phone, $profileImage, $currentUser['user_id']]);
                
                // Update supervisors table
                $stmt = $pdo->prepare("
                    UPDATE supervisors 
                    SET department = ?, designation = ?, specialization = ?
                    WHERE supervisor_id = ?
                ");
                $stmt->execute([$department, $designation, $specialization, $supervisorInfo['supervisor_id']]);
                
                $pdo->commit();
                
                logActivity($pdo, 'profile_update', 'Updated profile information', $currentUser['user_id']);
                
                $_SESSION['success'] = "Profile updated successfully!";
                redirect('profile.php');
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Failed to update profile: " . $e->getMessage();
            }
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            $errors[] = "Invalid security token. Please try again.";
        }
        
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($currentPassword)) {
            $errors[] = "Current password is required.";
        }
        if (empty($newPassword)) {
            $errors[] = "New password is required.";
        }
        if (strlen($newPassword) < 8) {
            $errors[] = "New password must be at least 8 characters long.";
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = "New passwords do not match.";
        }
        
        // Verify current password
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$currentUser['user_id']]);
            $user = $stmt->fetch();
            
            if (!verifyPassword($currentPassword, $user['password'])) {
                $errors[] = "Current password is incorrect.";
            }
        }
        
        if (empty($errors)) {
            $hashedPassword = hashPassword($newPassword);
            
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            if ($stmt->execute([$hashedPassword, $currentUser['user_id']])) {
                logActivity($pdo, 'password_change', 'Changed password', $currentUser['user_id']);
                $_SESSION['success'] = "Password changed successfully!";
                redirect('profile.php');
            } else {
                $errors[] = "Failed to change password.";
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-user-circle me-2 text-primary"></i>
            My Profile
        </h1>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> Please fix the following issues:
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Profile Information -->
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Profile Picture</h6>
                </div>
                <div class="card-body text-center">
                    <div class="mb-4">
                        <?php if ($currentUser['profile_image'] && $currentUser['profile_image'] != 'default.png'): ?>
                            <img src="../assets/uploads/profiles/<?php echo $currentUser['profile_image']; ?>" 
                                 alt="<?php echo htmlspecialchars($currentUser['first_name']); ?>"
                                 class="rounded-circle img-thumbnail" width="200" height="200">
                        <?php else: ?>
                            <div class="avatar-circle mx-auto" style="width: 200px; height: 200px; font-size: 4rem; background-color: var(--warning-color);">
                                <?php echo strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <h4><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></h4>
                    <p class="text-muted"><?php echo htmlspecialchars($currentUser['email']); ?></p>
                    
                    <div class="mt-3">
                        <span class="badge bg-warning p-2">Supervisor</span>
                        <span class="badge bg-info p-2"><?php echo htmlspecialchars($supervisorInfo['staff_id']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Stats</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 text-center mb-3">
                            <div class="h4 mb-0"><?php echo $supervisorInfo['current_students']; ?></div>
                            <small class="text-muted">Current Students</small>
                        </div>
                        <div class="col-6 text-center mb-3">
                            <div class="h4 mb-0"><?php echo $supervisorInfo['max_students']; ?></div>
                            <small class="text-muted">Max Capacity</small>
                        </div>
                        <div class="col-12">
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-success" style="width: <?php echo ($supervisorInfo['current_students'] / $supervisorInfo['max_students']) * 100; ?>%"></div>
                            </div>
                            <small class="text-muted">Capacity Used: <?php echo round(($supervisorInfo['current_students'] / $supervisorInfo['max_students']) * 100); ?>%</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Profile Edit Form -->
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Edit Profile Information</h6>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <?php echo csrfField(); ?>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($currentUser['first_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($currentUser['last_name']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($currentUser['email']); ?>" readonly disabled>
                            <small class="text-muted">Email cannot be changed. Contact administrator if needed.</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Department *</label>
                            <input type="text" name="department" class="form-control" 
                                   value="<?php echo htmlspecialchars($supervisorInfo['department']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Designation</label>
                            <input type="text" name="designation" class="form-control" 
                                   value="<?php echo htmlspecialchars($supervisorInfo['designation'] ?? ''); ?>"
                                   placeholder="e.g., Senior Lecturer, Professor">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Specialization</label>
                            <textarea name="specialization" class="form-control" rows="3" 
                                      placeholder="Your areas of expertise"><?php echo htmlspecialchars($supervisorInfo['specialization'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Profile Image</label>
                            <input type="file" name="profile_image" class="form-control" accept="image/jpeg,image/png,image/gif">
                            <small class="text-muted">Max size: 2MB. Allowed types: JPG, PNG, GIF</small>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Change Password -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Change Password</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php echo csrfField(); ?>
                        
                        <div class="mb-3">
                            <label class="form-label">Current Password *</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">New Password *</label>
                            <input type="password" name="new_password" class="form-control" required minlength="8">
                            <small class="text-muted">Minimum 8 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password *</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-warning">
                            <i class="fas fa-key me-1"></i> Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 200px;
    height: 200px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 4rem;
}
</style>

<?php include '../includes/footer.php'; ?>