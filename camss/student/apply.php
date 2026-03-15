<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is logged in and is a student
requirePermission('student', '../login.php');

$currentUser = getCurrentUser($pdo);
if (!$currentUser) {
    redirect('../login.php');
}

$studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);

// If student doesn't exist in students table, create entry
if (!$studentInfo) {
    // Generate student number
    $studentNumber = 'STU' . str_pad($currentUser['user_id'], 6, '0', STR_PAD_LEFT);
    
    $stmt = $pdo->prepare("INSERT INTO students (user_id, student_number, attachment_status) VALUES (?, ?, 'not_applied')");
    $stmt->execute([$currentUser['user_id'], $studentNumber]);
    
    // Get updated student info
    $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
}

$studentId = $studentInfo['student_id'];

// Check if student can apply
if (!canApply($pdo, $studentId)) {
    $latestApp = getLatestApplication($pdo, $studentId);
    if ($latestApp && $latestApp['status'] == 'pending') {
        $_SESSION['error'] = "You already have a pending application. Please wait for it to be processed.";
    } elseif ($latestApp && $latestApp['status'] == 'approved') {
        $_SESSION['error'] = "Your application has already been approved. You cannot submit another application.";
    } elseif ($latestApp && $latestApp['status'] == 'ongoing') {
        $_SESSION['error'] = "You already have an ongoing attachment. You cannot submit another application.";
    } else {
        $_SESSION['error'] = "You cannot submit an application at this time.";
    }
    redirect('index.php');
}

$pageTitle = "Apply for Attachment";
$errors = [];
$formData = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        $formData = $_POST;
        
        // Validate required fields
        $required = [
            'organization_name' => 'Organization Name',
            'organization_address' => 'Organization Address',
            'organization_contact' => 'Contact Person',
            'supervisor_name' => 'Supervisor Name',
            'supervisor_email' => 'Supervisor Email',
            'start_date' => 'Start Date',
            'end_date' => 'End Date',
            'learning_objectives' => 'Learning Objectives'
        ];
        
        foreach ($required as $field => $label) {
            if (empty(trim($formData[$field] ?? ''))) {
                $errors[] = "$label is required.";
            }
        }
        
        // Validate dates
        if (!empty($formData['start_date']) && !empty($formData['end_date'])) {
            $startDate = DateTime::createFromFormat('Y-m-d', $formData['start_date']);
            $endDate = DateTime::createFromFormat('Y-m-d', $formData['end_date']);
            $today = new DateTime();
            $today->setTime(0, 0, 0);
            
            if (!$startDate || !$endDate) {
                $errors[] = "Invalid date format.";
            } else {
                if ($startDate < $today) {
                    $errors[] = "Start date cannot be in the past.";
                }
                if ($startDate >= $endDate) {
                    $errors[] = "End date must be after start date.";
                }
                
                // Calculate duration (max 6 months)
                $diff = $startDate->diff($endDate);
                $months = ($diff->y * 12) + $diff->m;
                if ($months > 6) {
                    $errors[] = "Attachment duration cannot exceed 6 months.";
                }
            }
        }
        
        // Validate email
        if (!empty($formData['supervisor_email']) && !filter_var($formData['supervisor_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid supervisor email address.";
        }
        
        // Validate learning objectives length
        if (!empty($formData['learning_objectives']) && strlen($formData['learning_objectives']) < 100) {
            $errors[] = "Learning objectives must be at least 100 characters.";
        }
        
        // Handle file uploads
        $uploadDir = '../assets/uploads/documents/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $uploadedFiles = [];
        $fileFields = ['application_letter', 'cv', 'insurance'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        foreach ($fileFields as $field) {
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] != UPLOAD_ERR_NO_FILE) {
                if ($_FILES[$field]['error'] == UPLOAD_ERR_OK) {
                    $file = $_FILES[$field];
                    
                    // Validate file
                    $allowedTypes = [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                    ];
                    
                    $validationErrors = validateFileUpload($file, $allowedTypes, $maxSize);
                    if (!empty($validationErrors)) {
                        $errors = array_merge($errors, $validationErrors);
                    } else {
                        // Upload file
                        $prefix = $field . '_' . $studentId . '_';
                        $filename = uploadFile($file, $uploadDir, $prefix);
                        if ($filename) {
                            $uploadedFiles[$field] = $filename;
                        } else {
                            $errors[] = "Failed to upload " . str_replace('_', ' ', $field) . ".";
                        }
                    }
                } else {
                    $errors[] = "Error uploading " . str_replace('_', ' ', $field) . ": " . uploadErrorMessage($_FILES[$field]['error']);
                }
            } elseif ($field == 'insurance' && (!isset($_FILES[$field]) || $_FILES[$field]['error'] == UPLOAD_ERR_NO_FILE)) {
                $errors[] = "Insurance certificate is required.";
            }
        }
        
        // If no errors, submit application
        if (empty($errors)) {
            $result = submitApplication($pdo, $studentId, $formData, $uploadedFiles);
            
            if ($result['success']) {
                // Set success message in session
                $_SESSION['success'] = "Your application has been submitted successfully! It is now under review. You will be notified once it's processed.";
                
                // Redirect to student dashboard
                redirect('index.php');
            } else {
                $errors[] = "Failed to submit application: " . ($result['error'] ?? 'Unknown error');
                
                // Clean up uploaded files if submission failed
                foreach ($uploadedFiles as $file) {
                    $filepath = $uploadDir . $file;
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                }
            }
        }
    }
}

$breadcrumb = ['Apply for Attachment'];
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-signature me-2"></i>Apply for Industrial Attachment
                    </h5>
                    <p class="text-muted mb-0">Complete all required fields to submit your attachment application</p>
                </div>
                
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <h6 class="alert-heading"><i class="fas fa-exclamation-circle me-2"></i>Please fix the following errors:</h6>
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data" id="applicationForm" onsubmit="return validateForm(event)">
                        <?php echo csrfField(); ?>
                        
                        <!-- Student Information (Read Only) -->
                        <div class="card mb-4 bg-light">
                            <div class="card-body">
                                <h6 class="card-title mb-3">Student Information</h6>
                                <div class="row">
                                    <div class="col-md-3">
                                        <p class="mb-1"><strong>Name:</strong></p>
                                        <p><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></p>
                                    </div>
                                    <div class="col-md-3">
                                        <p class="mb-1"><strong>Student Number:</strong></p>
                                        <p><?php echo htmlspecialchars($studentInfo['student_number']); ?></p>
                                    </div>
                                    <div class="col-md-3">
                                        <p class="mb-1"><strong>Email:</strong></p>
                                        <p><?php echo htmlspecialchars($currentUser['email']); ?></p>
                                    </div>
                                    <div class="col-md-3">
                                        <p class="mb-1"><strong>Course:</strong></p>
                                        <p><?php echo htmlspecialchars($currentUser['course'] ?? 'Not specified'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Organization Details -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Organization Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="organization_name" class="form-label required">Organization Name</label>
                                        <input type="text" class="form-control" 
                                               id="organization_name" name="organization_name" 
                                               value="<?php echo htmlspecialchars($formData['organization_name'] ?? ''); ?>" 
                                               required>
                                        <div class="form-text">Full legal name of the organization</div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="organization_contact" class="form-label required">Contact Person</label>
                                        <input type="text" class="form-control" 
                                               id="organization_contact" name="organization_contact" 
                                               value="<?php echo htmlspecialchars($formData['organization_contact'] ?? ''); ?>" 
                                               required>
                                        <div class="form-text">Name of the contact person at the organization</div>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <label for="organization_address" class="form-label required">Organization Address</label>
                                        <textarea class="form-control" 
                                                  id="organization_address" name="organization_address" rows="3" 
                                                  required><?php echo htmlspecialchars($formData['organization_address'] ?? ''); ?></textarea>
                                        <div class="form-text">Complete physical address including postal code</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Supervisor Details -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Industry Supervisor Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="supervisor_name" class="form-label required">Supervisor Name</label>
                                        <input type="text" class="form-control" 
                                               id="supervisor_name" name="supervisor_name" 
                                               value="<?php echo htmlspecialchars($formData['supervisor_name'] ?? ''); ?>" 
                                               required>
                                        <div class="form-text">Full name of your industry supervisor</div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="supervisor_email" class="form-label required">Supervisor Email</label>
                                        <input type="email" class="form-control" 
                                               id="supervisor_email" name="supervisor_email" 
                                               value="<?php echo htmlspecialchars($formData['supervisor_email'] ?? ''); ?>" 
                                               required>
                                        <div class="form-text">Official email address of your supervisor</div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="supervisor_phone" class="form-label">Supervisor Phone</label>
                                        <input type="tel" class="form-control" id="supervisor_phone" name="supervisor_phone" 
                                               value="<?php echo htmlspecialchars($formData['supervisor_phone'] ?? ''); ?>">
                                        <div class="form-text">Contact phone number (optional)</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Attachment Details -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Attachment Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="start_date" class="form-label required">Start Date</label>
                                        <input type="date" class="form-control" 
                                               id="start_date" name="start_date" 
                                               value="<?php echo htmlspecialchars($formData['start_date'] ?? ''); ?>" 
                                               min="<?php echo date('Y-m-d'); ?>" required>
                                        <div class="form-text">When will your attachment begin?</div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="end_date" class="form-label required">End Date</label>
                                        <input type="date" class="form-control" 
                                               id="end_date" name="end_date" 
                                               value="<?php echo htmlspecialchars($formData['end_date'] ?? ''); ?>" 
                                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                        <div class="form-text">When will your attachment end?</div>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <div class="alert alert-info" id="durationDisplay">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <span>Select start and end dates to see duration</span>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <label for="learning_objectives" class="form-label required">Learning Objectives</label>
                                        <textarea class="form-control" 
                                                  id="learning_objectives" name="learning_objectives" rows="5" 
                                                  required><?php echo htmlspecialchars($formData['learning_objectives'] ?? ''); ?></textarea>
                                        <div class="form-text d-flex justify-content-between">
                                            <span>What do you hope to learn during this attachment? (Minimum 100 characters)</span>
                                            <span id="charCount">0 characters</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Required Documents -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Required Documents</h6>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Please upload the following documents in PDF or DOC format (max 5MB each).
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="application_letter" class="form-label">Application Letter</label>
                                        <input type="file" class="form-control" id="application_letter" name="application_letter" 
                                               accept=".pdf,.doc,.docx">
                                        <div class="form-text">Formal letter requesting attachment placement (optional)</div>
                                    </div>
                                    
                                    <div class="col-md-4 mb-3">
                                        <label for="cv" class="form-label">Curriculum Vitae (CV)</label>
                                        <input type="file" class="form-control" id="cv" name="cv" 
                                               accept=".pdf,.doc,.docx">
                                        <div class="form-text">Your updated CV/resume (optional)</div>
                                    </div>
                                    
                                    <div class="col-md-4 mb-3">
                                        <label for="insurance" class="form-label required text-danger">Insurance Certificate *</label>
                                        <input type="file" class="form-control" 
                                               id="insurance" name="insurance" accept=".pdf,.doc,.docx" required>
                                        <div class="form-text">Proof of medical/accident insurance coverage</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Terms and Submit -->
                        <div class="card mb-4">
                            <div class="card-body">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I hereby declare that the information provided in this application is true and correct to the best of my knowledge. 
                                        I understand that providing false information may lead to disciplinary action.
                                    </label>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                        <i class="fas fa-paper-plane me-2"></i>Submit Application
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .form-label.required:after {
        content: " *";
        color: #dc3545;
    }
    
    .card {
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        border-radius: 10px;
        margin-bottom: 20px;
    }
    
    .card-header {
        background: white;
        border-bottom: 1px solid #eee;
        padding: 15px 20px;
    }
    
    .card-header.bg-light {
        background: #f8f9fa !important;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        padding: 12px 30px;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    .btn-secondary {
        padding: 12px 30px;
    }
    
    .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }
    
    .is-invalid {
        border-color: #dc3545;
    }
    
    .is-invalid:focus {
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - initializing form handlers');
    
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    const durationDisplay = document.getElementById('durationDisplay');
    const objectives = document.getElementById('learning_objectives');
    const charCount = document.getElementById('charCount');
    const form = document.getElementById('applicationForm');
    const submitBtn = document.getElementById('submitBtn');
    
    // Calculate and display duration
    function calculateDuration() {
        if (startDate.value && endDate.value) {
            const start = new Date(startDate.value);
            const end = new Date(endDate.value);
            
            if (end > start) {
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                const diffMonths = Math.floor(diffDays / 30);
                const remainingDays = diffDays % 30;
                
                let durationText = `<i class="fas fa-clock me-2"></i>Duration: `;
                if (diffMonths > 0) {
                    durationText += `${diffMonths} month${diffMonths > 1 ? 's' : ''}`;
                    if (remainingDays > 0) {
                        durationText += ` and ${remainingDays} day${remainingDays > 1 ? 's' : ''}`;
                    }
                } else {
                    durationText += `${diffDays} day${diffDays > 1 ? 's' : ''}`;
                }
                
                durationDisplay.innerHTML = `<div class="alert alert-success mb-0">${durationText}</div>`;
            } else {
                durationDisplay.innerHTML = '<div class="alert alert-danger mb-0">End date must be after start date</div>';
            }
        }
    }
    
    startDate.addEventListener('change', calculateDuration);
    endDate.addEventListener('change', calculateDuration);
    
    // Character counter for learning objectives
    function updateCharCount() {
        const count = objectives.value.length;
        charCount.textContent = count + ' characters';
        
        if (count < 100) {
            charCount.style.color = '#dc3545';
        } else {
            charCount.style.color = '#28a745';
        }
    }
    
    objectives.addEventListener('input', updateCharCount);
    updateCharCount(); // Initial count
    
    // File input validation
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const maxSize = 5 * 1024 * 1024; // 5MB
                if (file.size > maxSize) {
                    Swal.fire({
                        title: 'File Too Large',
                        text: 'File size must be less than 5MB',
                        icon: 'warning',
                        confirmButtonColor: '#ffc107'
                    });
                    this.value = '';
                }
                
                // Show file name
                const fileName = document.createElement('small');
                fileName.className = 'form-text text-success d-block mt-1';
                fileName.innerHTML = `<i class="fas fa-check-circle me-1"></i>Selected: ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                
                // Remove previous file name
                const existing = this.parentElement.querySelector('.selected-file');
                if (existing) existing.remove();
                
                fileName.classList.add('selected-file');
                this.parentElement.appendChild(fileName);
            }
        });
    });
    
    // Form validation function
    window.validateForm = function(event) {
        if (event) {
            event.preventDefault();
        }
        
        console.log('Validating form...');
        
        let isValid = true;
        let errorMessage = '';
        
        // Check required fields
        const requiredFields = document.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (field.type === 'file') {
                if (!field.files || field.files.length === 0) {
                    if (field.id === 'insurance') {
                        field.classList.add('is-invalid');
                        isValid = false;
                        errorMessage = 'Insurance certificate is required.';
                    }
                } else {
                    field.classList.remove('is-invalid');
                }
            } else {
                if (!field.value || !field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                    errorMessage = 'Please fill in all required fields.';
                } else {
                    field.classList.remove('is-invalid');
                }
            }
        });
        
        // Check insurance file specifically
        const insurance = document.getElementById('insurance');
        if (!insurance.files || insurance.files.length === 0) {
            insurance.classList.add('is-invalid');
            isValid = false;
            errorMessage = 'Insurance certificate is required.';
        }
        
        // Check learning objectives length
        if (objectives.value.length < 100) {
            objectives.classList.add('is-invalid');
            isValid = false;
            errorMessage = 'Learning objectives must be at least 100 characters.';
        } else {
            objectives.classList.remove('is-invalid');
        }
        
        // Check terms agreement
        const terms = document.getElementById('terms');
        if (!terms.checked) {
            terms.classList.add('is-invalid');
            isValid = false;
            errorMessage = 'You must agree to the terms and conditions.';
        } else {
            terms.classList.remove('is-invalid');
        }
        
        // Validate dates
        if (startDate.value && endDate.value) {
            const start = new Date(startDate.value);
            const end = new Date(endDate.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (start < today) {
                startDate.classList.add('is-invalid');
                isValid = false;
                errorMessage = 'Start date cannot be in the past.';
            }
            
            if (end <= start) {
                endDate.classList.add('is-invalid');
                isValid = false;
                errorMessage = 'End date must be after start date.';
            }
        }
        
        if (!isValid) {
            Swal.fire({
                title: 'Validation Error',
                text: errorMessage || 'Please check all required fields.',
                icon: 'error',
                confirmButtonColor: '#dc3545'
            });
            
            // Scroll to first error
            const firstError = document.querySelector('.is-invalid');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            
            return false;
        } else {
            // Show confirmation dialog
            Swal.fire({
                title: 'Submit Application?',
                text: 'Are you sure you want to submit your attachment application?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, submit it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Submitting...',
                        text: 'Please wait while we process your application',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Submit form
                    console.log('Submitting form...');
                    document.getElementById('applicationForm').submit();
                }
            });
            
            return false; // Prevent default form submission, handle with Swal
        }
    };
    
    // Direct form submission handler
    form.onsubmit = function(event) {
        return validateForm(event);
    };
    
    console.log('Form handler attached successfully');
});
</script>

<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
include '../includes/footer.php';
?>