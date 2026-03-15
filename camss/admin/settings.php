<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || $_SESSION['user_type'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$currentUser = getCurrentUser($pdo);

// Handle form submissions
$message = '';
$error = '';

// Save general settings
if (isset($_POST['save_general'])) {
    try {
        $settings = [
            'site_name' => sanitize($_POST['site_name']),
            'site_email' => sanitize($_POST['site_email']),
            'contact_phone' => sanitize($_POST['contact_phone']),
            'address' => sanitize($_POST['address']),
            'timezone' => sanitize($_POST['timezone']),
            'date_format' => sanitize($_POST['date_format']),
            'time_format' => sanitize($_POST['time_format']),
            'week_start' => sanitize($_POST['week_start'])
        ];
        
        foreach ($settings as $key => $value) {
            setSetting($pdo, $key, $value, 'string', 'general');
        }
        
        logActivity($pdo, 'settings_update', 'Updated general settings', $currentUser['user_id']);
        $message = "General settings saved successfully!";
    } catch (Exception $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Save attachment settings
if (isset($_POST['save_attachment'])) {
    try {
        $settings = [
            'attachment_duration' => (int)$_POST['attachment_duration'],
            'min_attendance_hours' => (int)$_POST['min_attendance_hours'],
            'max_extension_days' => (int)$_POST['max_extension_days'],
            'allow_multiple_applications' => isset($_POST['allow_multiple_applications']) ? 1 : 0,
            'require_approval' => isset($_POST['require_approval']) ? 1 : 0,
            'auto_assign_supervisors' => isset($_POST['auto_assign_supervisors']) ? 1 : 0,
            'supervisor_max_students' => (int)$_POST['supervisor_max_students']
        ];
        
        foreach ($settings as $key => $value) {
            $type = is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'string');
            setSetting($pdo, $key, $value, $type, 'attachment');
        }
        
        logActivity($pdo, 'settings_update', 'Updated attachment settings', $currentUser['user_id']);
        $message = "Attachment settings saved successfully!";
    } catch (Exception $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Save evaluation settings
if (isset($_POST['save_evaluation'])) {
    try {
        // Get evaluation criteria as array
        $evaluation_criteria = [
            'technical_skills' => (int)$_POST['tech_skills_weight'],
            'communication_skills' => (int)$_POST['comm_skills_weight'],
            'professionalism' => (int)$_POST['professionalism_weight'],
            'initiative' => (int)$_POST['initiative_weight'],
            'teamwork' => (int)$_POST['teamwork_weight'],
            'problem_solving' => (int)$_POST['problem_solving_weight'],
            'punctuality' => (int)$_POST['punctuality_weight']
        ];
        
        $grade_scale = [
            'A' => (int)$_POST['grade_a'],
            'B' => (int)$_POST['grade_b'],
            'C' => (int)$_POST['grade_c'],
            'D' => (int)$_POST['grade_d'],
            'F' => (int)$_POST['grade_f']
        ];
        
        $settings = [
            'evaluation_criteria' => json_encode($evaluation_criteria),
            'grade_scale' => json_encode($grade_scale),
            'require_midterm_eval' => isset($_POST['require_midterm_eval']) ? 1 : 0,
            'require_final_eval' => isset($_POST['require_final_eval']) ? 1 : 0,
            'auto_calculate_grade' => isset($_POST['auto_calculate_grade']) ? 1 : 0
        ];
        
        foreach ($settings as $key => $value) {
            $type = ($key == 'evaluation_criteria' || $key == 'grade_scale') ? 'json' : (is_bool($value) ? 'boolean' : 'string');
            setSetting($pdo, $key, $value, $type, 'evaluation');
        }
        
        logActivity($pdo, 'settings_update', 'Updated evaluation settings', $currentUser['user_id']);
        $message = "Evaluation settings saved successfully!";
    } catch (Exception $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Save document settings
if (isset($_POST['save_documents'])) {
    try {
        $required_docs = isset($_POST['required_documents']) ? $_POST['required_documents'] : [];
        $allowed_types = array_map('trim', explode(',', $_POST['allowed_file_types']));
        
        $settings = [
            'max_upload_size' => (int)$_POST['max_upload_size'],
            'allowed_file_types' => json_encode($allowed_types),
            'required_documents' => json_encode($required_docs),
            'auto_approve_documents' => isset($_POST['auto_approve_documents']) ? 1 : 0,
            'notify_on_upload' => isset($_POST['notify_on_upload']) ? 1 : 0
        ];
        
        foreach ($settings as $key => $value) {
            $type = ($key == 'allowed_file_types' || $key == 'required_documents') ? 'json' : (is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'string'));
            setSetting($pdo, $key, $value, $type, 'documents');
        }
        
        logActivity($pdo, 'settings_update', 'Updated document settings', $currentUser['user_id']);
        $message = "Document settings saved successfully!";
    } catch (Exception $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Save notification settings
if (isset($_POST['save_notifications'])) {
    try {
        $settings = [
            'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0,
            'sms_notifications' => isset($_POST['sms_notifications']) ? 1 : 0,
            'push_notifications' => isset($_POST['push_notifications']) ? 1 : 0,
            'notify_on_application' => isset($_POST['notify_on_application']) ? 1 : 0,
            'notify_on_approval' => isset($_POST['notify_on_approval']) ? 1 : 0,
            'notify_on_evaluation' => isset($_POST['notify_on_evaluation']) ? 1 : 0,
            'reminder_days_before' => (int)$_POST['reminder_days_before'],
            'digest_frequency' => sanitize($_POST['digest_frequency'])
        ];
        
        foreach ($settings as $key => $value) {
            $type = is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'string');
            setSetting($pdo, $key, $value, $type, 'notifications');
        }
        
        logActivity($pdo, 'settings_update', 'Updated notification settings', $currentUser['user_id']);
        $message = "Notification settings saved successfully!";
    } catch (Exception $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Save security settings
if (isset($_POST['save_security'])) {
    try {
        $settings = [
            'session_timeout' => (int)$_POST['session_timeout'],
            'password_min_length' => (int)$_POST['password_min_length'],
            'require_strong_password' => isset($_POST['require_strong_password']) ? 1 : 0,
            'max_login_attempts' => (int)$_POST['max_login_attempts'],
            'lockout_duration' => (int)$_POST['lockout_duration'],
            'two_factor_auth' => isset($_POST['two_factor_auth']) ? 1 : 0,
            'recaptcha_enabled' => isset($_POST['recaptcha_enabled']) ? 1 : 0,
            'recaptcha_site_key' => sanitize($_POST['recaptcha_site_key']),
            'recaptcha_secret_key' => sanitize($_POST['recaptcha_secret_key'])
        ];
        
        foreach ($settings as $key => $value) {
            $type = is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'string');
            setSetting($pdo, $key, $value, $type, 'security');
        }
        
        logActivity($pdo, 'settings_update', 'Updated security settings', $currentUser['user_id']);
        $message = "Security settings saved successfully!";
    } catch (Exception $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Save email settings
if (isset($_POST['save_email'])) {
    try {
        $settings = [
            'mail_protocol' => sanitize($_POST['mail_protocol']),
            'smtp_host' => sanitize($_POST['smtp_host']),
            'smtp_port' => (int)$_POST['smtp_port'],
            'smtp_user' => sanitize($_POST['smtp_user']),
            'smtp_pass' => sanitize($_POST['smtp_pass']),
            'smtp_encryption' => sanitize($_POST['smtp_encryption']),
            'from_email' => sanitize($_POST['from_email']),
            'from_name' => sanitize($_POST['from_name'])
        ];
        
        foreach ($settings as $key => $value) {
            $type = is_int($value) ? 'integer' : 'string';
            setSetting($pdo, $key, $value, $type, 'email');
        }
        
        logActivity($pdo, 'settings_update', 'Updated email settings', $currentUser['user_id']);
        $message = "Email settings saved successfully!";
    } catch (Exception $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Save backup settings
if (isset($_POST['save_backup'])) {
    try {
        $settings = [
            'auto_backup' => isset($_POST['auto_backup']) ? 1 : 0,
            'backup_frequency' => sanitize($_POST['backup_frequency']),
            'backup_time' => sanitize($_POST['backup_time']),
            'backup_retention' => (int)$_POST['backup_retention'],
            'backup_location' => sanitize($_POST['backup_location']),
            'backup_email' => sanitize($_POST['backup_email'])
        ];
        
        foreach ($settings as $key => $value) {
            $type = is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'string');
            setSetting($pdo, $key, $value, $type, 'backup');
        }
        
        logActivity($pdo, 'settings_update', 'Updated backup settings', $currentUser['user_id']);
        $message = "Backup settings saved successfully!";
    } catch (Exception $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}

// Handle system actions
if (isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'clear_cache':
            clearSystemCache();
            $message = "System cache cleared successfully!";
            logActivity($pdo, 'system_action', 'Cleared system cache', $currentUser['user_id']);
            break;
            
        case 'run_backup':
            if (runSystemBackup($pdo)) {
                $message = "System backup completed successfully!";
                logActivity($pdo, 'system_action', 'Ran system backup', $currentUser['user_id']);
            } else {
                $error = "Backup failed. Check error logs for details.";
            }
            break;
            
        case 'optimize_db':
            if (optimizeDatabase($pdo)) {
                $message = "Database optimization completed successfully!";
                logActivity($pdo, 'system_action', 'Optimized database', $currentUser['user_id']);
            } else {
                $error = "Database optimization failed.";
            }
            break;
            
        case 'test_email':
            if (testEmailConfiguration($pdo)) {
                $message = "Test email sent successfully!";
            } else {
                $error = "Failed to send test email. Check your email settings.";
            }
            break;
    }
}

// Get all current settings
$settings = [];
$stmt = $pdo->query("SELECT * FROM system_settings ORDER BY category, setting_key");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row;
}

// Parse JSON settings correctly
$evaluation_criteria_raw = getSetting($pdo, 'evaluation_criteria', '{}');
$evaluation_criteria = is_array($evaluation_criteria_raw) ? $evaluation_criteria_raw : json_decode($evaluation_criteria_raw, true);
if (!is_array($evaluation_criteria)) {
    $evaluation_criteria = [
        'technical_skills' => 20,
        'communication_skills' => 15,
        'professionalism' => 15,
        'initiative' => 10,
        'teamwork' => 15,
        'problem_solving' => 15,
        'punctuality' => 10
    ];
}

$grade_scale_raw = getSetting($pdo, 'grade_scale', '{}');
$grade_scale = is_array($grade_scale_raw) ? $grade_scale_raw : json_decode($grade_scale_raw, true);
if (!is_array($grade_scale)) {
    $grade_scale = [
        'A' => 85,
        'B' => 70,
        'C' => 55,
        'D' => 40,
        'F' => 0
    ];
}

$required_documents_raw = getSetting($pdo, 'required_documents', '[]');
$required_documents = is_array($required_documents_raw) ? $required_documents_raw : json_decode($required_documents_raw, true);
if (!is_array($required_documents)) {
    $required_documents = ['application_letter', 'cv', 'insurance'];
}

$allowed_file_types_raw = getSetting($pdo, 'allowed_file_types', '["pdf","doc","docx","jpg","png"]');
$allowed_file_types = is_array($allowed_file_types_raw) ? $allowed_file_types_raw : json_decode($allowed_file_types_raw, true);
if (!is_array($allowed_file_types)) {
    $allowed_file_types = ['pdf', 'doc', 'docx', 'jpg', 'png'];
}

// Set page title
$pageTitle = "System Settings";
$breadcrumb = ['Settings'];

include '../includes/header.php';
?>

<div class="settings-container">
    <div class="row">
        <div class="col-md-3">
            <!-- Settings Navigation -->
            <div class="card settings-nav">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cog me-2"></i>Settings
                    </h5>
                </div>
                <div class="list-group list-group-flush" id="settings-tabs" role="tablist">
                    <a class="list-group-item list-group-item-action active" data-bs-toggle="list" href="#general" role="tab">
                        <i class="fas fa-globe me-2"></i>General
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#attachment" role="tab">
                        <i class="fas fa-briefcase me-2"></i>Attachment
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#evaluation" role="tab">
                        <i class="fas fa-star me-2"></i>Evaluation
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#documents" role="tab">
                        <i class="fas fa-file-alt me-2"></i>Documents
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#notifications" role="tab">
                        <i class="fas fa-bell me-2"></i>Notifications
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#security" role="tab">
                        <i class="fas fa-shield-alt me-2"></i>Security
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#email" role="tab">
                        <i class="fas fa-envelope me-2"></i>Email
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#backup" role="tab">
                        <i class="fas fa-database me-2"></i>Backup
                    </a>
                    <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#system" role="tab">
                        <i class="fas fa-server me-2"></i>System
                    </a>
                </div>
            </div>

            <!-- System Info -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">
                        <i class="fas fa-info-circle me-2"></i>System Information
                    </h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <small class="text-muted d-block">PHP Version</small>
                            <strong><?php echo phpversion(); ?></strong>
                        </li>
                        <li class="mb-2">
                            <small class="text-muted d-block">MySQL Version</small>
                            <strong><?php echo $pdo->query("SELECT VERSION()")->fetchColumn(); ?></strong>
                        </li>
                        <li class="mb-2">
                            <small class="text-muted d-block">Server Software</small>
                            <strong><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></strong>
                        </li>
                        <li class="mb-2">
                            <small class="text-muted d-block">Upload Max Size</small>
                            <strong><?php echo ini_get('upload_max_filesize'); ?></strong>
                        </li>
                        <li class="mb-2">
                            <small class="text-muted d-block">Memory Limit</small>
                            <strong><?php echo ini_get('memory_limit'); ?></strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Settings Content -->
            <div class="tab-content">
                <!-- General Settings -->
                <div class="tab-pane fade show active" id="general" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-globe me-2"></i>General Settings
                            </h5>
                        </div>
                        <form method="POST" class="settings-form">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Site Name</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="site_name" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'site_name', 'CAMS')); ?>">
                                        <small class="text-muted">The name of your CAMS installation</small>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Site Email</label>
                                    <div class="col-sm-9">
                                        <input type="email" name="site_email" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'site_email', 'cams@kca.ac.ke')); ?>">
                                        <small class="text-muted">Primary system email address</small>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Contact Phone</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="contact_phone" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'contact_phone', '+254 20 1234567')); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Address</label>
                                    <div class="col-sm-9">
                                        <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars(getSetting($pdo, 'address', 'KCA University, Thika Road, Nairobi')); ?></textarea>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Timezone</label>
                                    <div class="col-sm-9">
                                        <select name="timezone" class="form-select">
                                            <?php
                                            $timezones = timezone_identifiers_list();
                                            $current_tz = getSetting($pdo, 'timezone', 'Africa/Nairobi');
                                            foreach ($timezones as $tz) {
                                                $selected = ($tz == $current_tz) ? 'selected' : '';
                                                echo "<option value=\"$tz\" $selected>$tz</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Date Format</label>
                                    <div class="col-sm-9">
                                        <select name="date_format" class="form-select">
                                            <?php
                                            $formats = [
                                                'Y-m-d' => '2025-02-15',
                                                'd/m/Y' => '15/02/2025',
                                                'm/d/Y' => '02/15/2025',
                                                'd M Y' => '15 Feb 2025',
                                                'M d, Y' => 'Feb 15, 2025'
                                            ];
                                            $current_format = getSetting($pdo, 'date_format', 'Y-m-d');
                                            foreach ($formats as $format => $example) {
                                                $selected = ($format == $current_format) ? 'selected' : '';
                                                echo "<option value=\"$format\" $selected>$example</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Time Format</label>
                                    <div class="col-sm-9">
                                        <select name="time_format" class="form-select">
                                            <?php
                                            $time_formats = [
                                                'H:i' => '14:30 (24-hour)',
                                                'h:i A' => '02:30 PM (12-hour)'
                                            ];
                                            $current_time_format = getSetting($pdo, 'time_format', 'H:i');
                                            foreach ($time_formats as $format => $example) {
                                                $selected = ($format == $current_time_format) ? 'selected' : '';
                                                echo "<option value=\"$format\" $selected>$example</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Week Start</label>
                                    <div class="col-sm-9">
                                        <select name="week_start" class="form-select">
                                            <?php
                                            $week_days = [
                                                '0' => 'Sunday',
                                                '1' => 'Monday'
                                            ];
                                            $current_week_start = getSetting($pdo, 'week_start', '1');
                                            foreach ($week_days as $value => $label) {
                                                $selected = ($value == $current_week_start) ? 'selected' : '';
                                                echo "<option value=\"$value\" $selected>$label</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button type="submit" name="save_general" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Attachment Settings -->
                <div class="tab-pane fade" id="attachment" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-briefcase me-2"></i>Attachment Settings
                            </h5>
                        </div>
                        <form method="POST" class="settings-form">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Attachment Duration (months)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="attachment_duration" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'attachment_duration', 3); ?>" min="1" max="12">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Minimum Attendance Hours</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="min_attendance_hours" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'min_attendance_hours', 160); ?>" min="1">
                                        <small class="text-muted">Total hours required for completion</small>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Maximum Extension Days</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="max_extension_days" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'max_extension_days', 30); ?>" min="0" max="90">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Supervisor Max Students</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="supervisor_max_students" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'supervisor_max_students', 5); ?>" min="1" max="20">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="allow_multiple_applications" 
                                                   <?php echo getSetting($pdo, 'allow_multiple_applications', 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Allow multiple applications per student
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="require_approval" 
                                                   <?php echo getSetting($pdo, 'require_approval', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Require admin approval for attachments
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="auto_assign_supervisors" 
                                                   <?php echo getSetting($pdo, 'auto_assign_supervisors', 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Auto-assign supervisors based on workload
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button type="submit" name="save_attachment" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Evaluation Settings -->
                <div class="tab-pane fade" id="evaluation" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-star me-2"></i>Evaluation Settings
                            </h5>
                        </div>
                        <form method="POST" class="settings-form">
                            <div class="card-body">
                                <h6 class="mb-3">Evaluation Criteria Weights (%)</h6>
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Technical Skills</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="tech_skills_weight" class="form-control" 
                                               value="<?php echo $evaluation_criteria['technical_skills'] ?? 20; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Communication Skills</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="comm_skills_weight" class="form-control" 
                                               value="<?php echo $evaluation_criteria['communication_skills'] ?? 15; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Professionalism</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="professionalism_weight" class="form-control" 
                                               value="<?php echo $evaluation_criteria['professionalism'] ?? 15; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Initiative</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="initiative_weight" class="form-control" 
                                               value="<?php echo $evaluation_criteria['initiative'] ?? 10; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Teamwork</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="teamwork_weight" class="form-control" 
                                               value="<?php echo $evaluation_criteria['teamwork'] ?? 15; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Problem Solving</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="problem_solving_weight" class="form-control" 
                                               value="<?php echo $evaluation_criteria['problem_solving'] ?? 15; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Punctuality</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="punctuality_weight" class="form-control" 
                                               value="<?php echo $evaluation_criteria['punctuality'] ?? 10; ?>" min="0" max="100">
                                        <small class="text-muted">Total should equal 100%</small>
                                    </div>
                                </div>

                                <hr>
                                <h6 class="mb-3">Grade Scale</h6>
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Grade A (≥)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="grade_a" class="form-control" 
                                               value="<?php echo $grade_scale['A'] ?? 85; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Grade B (≥)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="grade_b" class="form-control" 
                                               value="<?php echo $grade_scale['B'] ?? 70; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Grade C (≥)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="grade_c" class="form-control" 
                                               value="<?php echo $grade_scale['C'] ?? 55; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Grade D (≥)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="grade_d" class="form-control" 
                                               value="<?php echo $grade_scale['D'] ?? 40; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Grade F (&lt;)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="grade_f" class="form-control" 
                                               value="<?php echo $grade_scale['F'] ?? 40; ?>" min="0" max="100">
                                    </div>
                                </div>

                                <hr>
                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="require_midterm_eval" 
                                                   <?php echo getSetting($pdo, 'require_midterm_eval', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Require mid-term evaluation
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="require_final_eval" 
                                                   <?php echo getSetting($pdo, 'require_final_eval', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Require final evaluation
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="auto_calculate_grade" 
                                                   <?php echo getSetting($pdo, 'auto_calculate_grade', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Auto-calculate final grade
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button type="submit" name="save_evaluation" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Document Settings -->
                <div class="tab-pane fade" id="documents" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-file-alt me-2"></i>Document Settings
                            </h5>
                        </div>
                        <form method="POST" class="settings-form">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Max Upload Size (MB)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="max_upload_size" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'max_upload_size', 10); ?>" min="1" max="100">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Allowed File Types</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="allowed_file_types" class="form-control" 
                                               value="<?php echo htmlspecialchars(implode(',', $allowed_file_types ?: ['pdf', 'doc', 'docx', 'jpg', 'png'])); ?>">
                                        <small class="text-muted">Comma-separated list of file extensions</small>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Required Documents</label>
                                    <div class="col-sm-9">
                                        <?php
                                        $doc_types = [
                                            'application_letter' => 'Application Letter',
                                            'cv' => 'Curriculum Vitae',
                                            'insurance' => 'Insurance Cover',
                                            'logbook' => 'Logbook',
                                            'report' => 'Report',
                                            'certificate' => 'Completion Certificate'
                                        ];
                                        foreach ($doc_types as $value => $label):
                                        ?>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="required_documents[]" 
                                                   value="<?php echo $value; ?>" 
                                                   <?php echo in_array($value, $required_documents) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                <?php echo $label; ?>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <hr>
                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="auto_approve_documents" 
                                                   <?php echo getSetting($pdo, 'auto_approve_documents', 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Auto-approve documents (skip supervisor review)
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="notify_on_upload" 
                                                   <?php echo getSetting($pdo, 'notify_on_upload', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Notify supervisor on document upload
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button type="submit" name="save_documents" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Notification Settings -->
                <div class="tab-pane fade" id="notifications" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-bell me-2"></i>Notification Settings
                            </h5>
                        </div>
                        <form method="POST" class="settings-form">
                            <div class="card-body">
                                <h6 class="mb-3">Notification Channels</h6>
                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="email_notifications" 
                                                   <?php echo getSetting($pdo, 'email_notifications', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Email Notifications
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="sms_notifications" 
                                                   <?php echo getSetting($pdo, 'sms_notifications', 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                SMS Notifications
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="push_notifications" 
                                                   <?php echo getSetting($pdo, 'push_notifications', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Push Notifications (in-app)
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <hr>
                                <h6 class="mb-3">Events to Notify</h6>
                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="notify_on_application" 
                                                   <?php echo getSetting($pdo, 'notify_on_application', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                New applications
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="notify_on_approval" 
                                                   <?php echo getSetting($pdo, 'notify_on_approval', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Application approval/rejection
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="notify_on_evaluation" 
                                                   <?php echo getSetting($pdo, 'notify_on_evaluation', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Evaluation submissions
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <hr>
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Reminder Days Before</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="reminder_days_before" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'reminder_days_before', 7); ?>" min="1" max="30">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Digest Frequency</label>
                                    <div class="col-sm-9">
                                        <select name="digest_frequency" class="form-select">
                                            <?php
                                            $frequencies = [
                                                'realtime' => 'Real-time',
                                                'hourly' => 'Hourly Digest',
                                                'daily' => 'Daily Digest',
                                                'weekly' => 'Weekly Digest'
                                            ];
                                            $current_freq = getSetting($pdo, 'digest_frequency', 'realtime');
                                            foreach ($frequencies as $value => $label) {
                                                $selected = ($value == $current_freq) ? 'selected' : '';
                                                echo "<option value=\"$value\" $selected>$label</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button type="submit" name="save_notifications" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Security Settings -->
                <div class="tab-pane fade" id="security" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-shield-alt me-2"></i>Security Settings
                            </h5>
                        </div>
                        <form method="POST" class="settings-form">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Session Timeout (minutes)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="session_timeout" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'session_timeout', 30); ?>" min="5" max="480">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Password Minimum Length</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="password_min_length" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'password_min_length', 8); ?>" min="6" max="20">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Max Login Attempts</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="max_login_attempts" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'max_login_attempts', 5); ?>" min="3" max="10">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Lockout Duration (minutes)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="lockout_duration" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'lockout_duration', 30); ?>" min="5" max="1440">
                                    </div>
                                </div>

                                <hr>
                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="require_strong_password" 
                                                   <?php echo getSetting($pdo, 'require_strong_password', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Require strong passwords (uppercase, lowercase, numbers, special chars)
                                            </label>
                                        </div>
                                        
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="two_factor_auth" 
                                                   <?php echo getSetting($pdo, 'two_factor_auth', 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Enable Two-Factor Authentication
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <hr>
                                <h6 class="mb-3">reCAPTCHA Settings</h6>
                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" name="recaptcha_enabled" 
                                                   <?php echo getSetting($pdo, 'recaptcha_enabled', 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Enable reCAPTCHA on login/registration
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Site Key</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="recaptcha_site_key" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'recaptcha_site_key', '')); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Secret Key</label>
                                    <div class="col-sm-9">
                                        <input type="password" name="recaptcha_secret_key" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'recaptcha_secret_key', '')); ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button type="submit" name="save_security" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Email Settings -->
                <div class="tab-pane fade" id="email" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-envelope me-2"></i>Email Settings
                            </h5>
                        </div>
                        <form method="POST" class="settings-form">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Mail Protocol</label>
                                    <div class="col-sm-9">
                                        <select name="mail_protocol" class="form-select">
                                            <?php
                                            $protocols = [
                                                'mail' => 'PHP Mail',
                                                'smtp' => 'SMTP'
                                            ];
                                            $current_protocol = getSetting($pdo, 'mail_protocol', 'smtp');
                                            foreach ($protocols as $value => $label) {
                                                $selected = ($value == $current_protocol) ? 'selected' : '';
                                                echo "<option value=\"$value\" $selected>$label</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">From Email</label>
                                    <div class="col-sm-9">
                                        <input type="email" name="from_email" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'from_email', 'noreply@kca.ac.ke')); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">From Name</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="from_name" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'from_name', 'CAMS System')); ?>">
                                    </div>
                                </div>

                                <hr>
                                <h6 class="mb-3">SMTP Configuration</h6>
                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">SMTP Host</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="smtp_host" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'smtp_host', 'smtp.gmail.com')); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">SMTP Port</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="smtp_port" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'smtp_port', 587); ?>" min="1" max="65535">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">SMTP User</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="smtp_user" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'smtp_user', '')); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">SMTP Password</label>
                                    <div class="col-sm-9">
                                        <input type="password" name="smtp_pass" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'smtp_pass', '')); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Encryption</label>
                                    <div class="col-sm-9">
                                        <select name="smtp_encryption" class="form-select">
                                            <?php
                                            $encryptions = [
                                                '' => 'None',
                                                'tls' => 'TLS',
                                                'ssl' => 'SSL'
                                            ];
                                            $current_encryption = getSetting($pdo, 'smtp_encryption', 'tls');
                                            foreach ($encryptions as $value => $label) {
                                                $selected = ($value == $current_encryption) ? 'selected' : '';
                                                echo "<option value=\"$value\" $selected>$label</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <button type="button" class="btn btn-info" onclick="testEmail()">
                                            <i class="fas fa-paper-plane me-2"></i>Send Test Email
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button type="submit" name="save_email" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Backup Settings -->
                <div class="tab-pane fade" id="backup" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-database me-2"></i>Backup Settings
                            </h5>
                        </div>
                        <form method="POST" class="settings-form">
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" name="auto_backup" 
                                                   <?php echo getSetting($pdo, 'auto_backup', 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                Enable automatic backups
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Backup Frequency</label>
                                    <div class="col-sm-9">
                                        <select name="backup_frequency" class="form-select">
                                            <?php
                                            $frequencies = [
                                                'daily' => 'Daily',
                                                'weekly' => 'Weekly',
                                                'monthly' => 'Monthly'
                                            ];
                                            $current_freq = getSetting($pdo, 'backup_frequency', 'daily');
                                            foreach ($frequencies as $value => $label) {
                                                $selected = ($value == $current_freq) ? 'selected' : '';
                                                echo "<option value=\"$value\" $selected>$label</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Backup Time (24h)</label>
                                    <div class="col-sm-9">
                                        <input type="time" name="backup_time" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'backup_time', '02:00')); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Backup Retention (days)</label>
                                    <div class="col-sm-9">
                                        <input type="number" name="backup_retention" class="form-control" 
                                               value="<?php echo getSetting($pdo, 'backup_retention', 30); ?>" min="1" max="365">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Backup Location</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="backup_location" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'backup_location', '../backups/')); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label class="col-sm-3 col-form-label">Notification Email</label>
                                    <div class="col-sm-9">
                                        <input type="email" name="backup_email" class="form-control" 
                                               value="<?php echo htmlspecialchars(getSetting($pdo, 'backup_email', '')); ?>">
                                        <small class="text-muted">Email to notify on backup completion</small>
                                    </div>
                                </div>

                                <hr>
                                <div class="row mb-3">
                                    <div class="col-sm-9 offset-sm-3">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Run backup now?');">
                                            <input type="hidden" name="action" value="run_backup">
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-database me-2"></i>Run Backup Now
                                            </button>
                                        </form>
                                        <a href="backups.php" class="btn btn-info">
                                            <i class="fas fa-list me-2"></i>View Backups
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-end">
                                <button type="submit" name="save_backup" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- System Actions -->
                <div class="tab-pane fade" id="system" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-server me-2"></i>System Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-4">
                                <div class="col-sm-9">
                                    <h6>Clear System Cache</h6>
                                    <p class="text-muted">Clear all cached data including temporary files and compiled templates.</p>
                                </div>
                                <div class="col-sm-3 text-end">
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to clear the system cache?');">
                                        <input type="hidden" name="action" value="clear_cache">
                                        <button type="submit" class="btn btn-warning">
                                            <i class="fas fa-trash-alt me-2"></i>Clear Cache
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <hr>

                            <div class="row mb-4">
                                <div class="col-sm-9">
                                    <h6>Optimize Database</h6>
                                    <p class="text-muted">Optimize database tables for better performance.</p>
                                </div>
                                <div class="col-sm-3 text-end">
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to optimize the database?');">
                                        <input type="hidden" name="action" value="optimize_db">
                                        <button type="submit" class="btn btn-info">
                                            <i class="fas fa-database me-2"></i>Optimize DB
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <hr>

                            <div class="row mb-4">
                                <div class="col-sm-9">
                                    <h6>System Logs</h6>
                                    <p class="text-muted">View and download system activity logs.</p>
                                </div>
                                <div class="col-sm-3 text-end">
                                    <a href="logs.php" class="btn btn-primary">
                                        <i class="fas fa-list me-2"></i>View Logs
                                    </a>
                                </div>
                            </div>

                            <hr>

                            <div class="row mb-4">
                                <div class="col-sm-9">
                                    <h6>System Information</h6>
                                    <p class="text-muted">View detailed system information and diagnostics.</p>
                                </div>
                                <div class="col-sm-3 text-end">
                                    <a href="system-info.php" class="btn btn-secondary">
                                        <i class="fas fa-info-circle me-2"></i>View Info
                                    </a>
                                </div>
                            </div>

                            <hr>

                            <div class="row mb-4">
                                <div class="col-sm-9">
                                    <h6>Reset System</h6>
                                    <p class="text-muted text-danger">Reset the system to default settings. This action cannot be undone!</p>
                                </div>
                                <div class="col-sm-3 text-end">
                                    <button class="btn btn-danger" onclick="resetSystem()">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Reset System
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

<style>
.settings-nav {
    position: sticky;
    top: 20px;
}

.settings-nav .list-group-item {
    border-left: none;
    border-right: none;
    padding: 12px 20px;
    color: var(--primary-color);
    transition: all 0.3s ease;
}

.settings-nav .list-group-item:hover {
    background-color: #f8f9fa;
    color: var(--secondary-color);
    transform: translateX(5px);
}

.settings-nav .list-group-item.active {
    background: linear-gradient(135deg, var(--secondary-color), #2980b9);
    border-color: var(--secondary-color);
    color: white;
}

.settings-form .card-header {
    background-color: #f8f9fa;
    border-bottom: 2px solid var(--secondary-color);
}

.settings-form .form-label {
    font-weight: 500;
    color: var(--primary-color);
}

.settings-form .form-check-label {
    color: #666;
}

.settings-form hr {
    margin: 30px 0;
    border-top: 2px dashed #dee2e6;
}

.settings-form h6 {
    color: var(--primary-color);
    font-weight: 600;
    padding-left: 0;
}

/* Responsive */
@media (max-width: 768px) {
    .settings-nav {
        position: relative;
        margin-bottom: 20px;
    }
    
    .settings-nav .list-group-item {
        padding: 10px 15px;
    }
    
    .settings-form .row {
        margin-bottom: 15px;
    }
    
    .settings-form .col-sm-3 {
        margin-bottom: 5px;
    }
}

/* Tabs styling */
.tab-content {
    min-height: 500px;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header .card-title {
    margin: 0;
}

/* Form elements */
.form-control:focus,
.form-select:focus {
    border-color: var(--secondary-color);
    box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
}

/* Action buttons */
.btn-group-sm > .btn,
.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}

/* Success/Error messages */
.alert {
    margin-bottom: 20px;
}

.alert .btn-close {
    padding: 0.75rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Activate tab based on hash
    if (window.location.hash) {
        const tab = document.querySelector(`a[href="${window.location.hash}"]`);
        if (tab) {
            tab.click();
        }
    }
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Add active class to nav items
    const currentPath = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(link => {
        if (link.getAttribute('href') === currentPath) {
            link.classList.add('active');
        }
    });
});

// Test email configuration
function testEmail() {
    Swal.fire({
        title: 'Send Test Email',
        input: 'email',
        inputLabel: 'Recipient Email',
        inputPlaceholder: 'Enter email address',
        showCancelButton: true,
        confirmButtonText: 'Send',
        cancelButtonText: 'Cancel',
        inputValidator: (value) => {
            if (!value) {
                return 'Please enter an email address';
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                return 'Please enter a valid email address';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api/test-email.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    email: result.value
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Test Email Sent',
                        text: 'Check your inbox for the test email.',
                        timer: 3000
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Failed',
                        text: data.message || 'Failed to send test email.'
                    });
                }
            });
        }
    });
}

// Run backup
function runBackup() {
    Swal.fire({
        title: 'Run Backup',
        text: 'Are you sure you want to run a system backup?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: 'Yes, run backup',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('settings.php?action=run_backup', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Backup Complete',
                        text: 'System backup completed successfully!',
                        timer: 3000
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Backup Failed',
                        text: data.message || 'Backup failed. Check error logs.'
                    });
                }
            });
        }
    });
}

// List backups
function listBackups() {
    window.location.href = 'backups.php';
}

// Reset system
function resetSystem() {
    Swal.fire({
        title: 'Reset System',
        text: 'WARNING: This will reset all system settings to default. This action cannot be undone!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Yes, reset everything',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Enter Admin Password',
                input: 'password',
                inputLabel: 'Confirm your password to proceed',
                inputPlaceholder: 'Enter your password',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Reset System',
                cancelButtonText: 'Cancel',
                inputValidator: (value) => {
                    if (!value) {
                        return 'Password is required';
                    }
                }
            }).then((confirmResult) => {
                if (confirmResult.isConfirmed) {
                    fetch('api/reset-system.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            password: confirmResult.value
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'System Reset',
                                text: 'System has been reset to default settings.',
                                timer: 3000
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Reset Failed',
                                text: data.message || 'Failed to reset system.'
                            });
                        }
                    });
                }
            });
        }
    });
}
</script>

<?php
// Helper functions for backup and maintenance

function clearSystemCache() {
    $cache_dirs = [
        '../temp/cache/',
        '../temp/views/',
        '../temp/sessions/'
    ];
    
    foreach ($cache_dirs as $dir) {
        if (is_dir($dir)) {
            $files = glob($dir . '*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }
    
    return true;
}

function runSystemBackup($pdo) {
    $backup_dir = getSetting($pdo, 'backup_location', '../backups/');
    
    // Create backup directory if it doesn't exist
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d_H-i-s');
    $backup_file = $backup_dir . "backup_$timestamp.sql";
    
    // Database backup
    $command = sprintf(
        'mysqldump --user=%s --password=%s --host=%s %s > %s',
        DB_USER,
        DB_PASS,
        DB_HOST,
        DB_NAME,
        $backup_file
    );
    
    system($command, $return_code);
    
    if ($return_code === 0) {
        // Log backup
        logActivity($pdo, 'system_backup', "Backup created: $backup_file");
        
        // Clean old backups
        cleanOldBackups($pdo, $backup_dir);
        
        return true;
    }
    
    return false;
}

function cleanOldBackups($pdo, $backup_dir) {
    $retention_days = getSetting($pdo, 'backup_retention', 30);
    $files = glob($backup_dir . 'backup_*.sql');
    
    foreach ($files as $file) {
        if (is_file($file)) {
            $file_time = filemtime($file);
            if (time() - $file_time > $retention_days * 86400) {
                unlink($file);
            }
        }
    }
}

function optimizeDatabase($pdo) {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        $pdo->exec("OPTIMIZE TABLE $table");
    }
    
    return true;
}

function testEmailConfiguration($pdo) {
    $to = getSetting($pdo, 'site_email', 'admin@localhost');
    $subject = "Test Email from CAMS";
    $message = "This is a test email to verify your email configuration.\n\n";
    $message .= "If you received this, your email settings are working correctly.\n";
    $message .= "Time: " . date('Y-m-d H:i:s');
    
    $headers = "From: " . getSetting($pdo, 'from_name', 'CAMS System') . " <" . getSetting($pdo, 'from_email', 'noreply@kca.ac.ke') . ">\r\n";
    $headers .= "Reply-To: " . getSetting($pdo, 'from_email', 'noreply@kca.ac.ke') . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    return mail($to, $subject, $message, $headers);
}

include '../includes/footer.php';
?>