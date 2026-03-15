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
$pageTitle = "Document Management";
$breadcrumb = ['Dashboard', 'Documents'];

// Handle form submissions
$message = '';
$messageType = '';

// Upload Document
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_document'])) {
    $documentType = sanitize($_POST['document_type']);
    $documentName = sanitize($_POST['document_name']);
    $description = sanitize($_POST['description']);
    
    // Check if file was uploaded
    if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['document_file'];
        
        // Validate file
        $allowedTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'image/jpeg',
            'image/png',
            'image/gif'
        ];
        
        $validation = validateFileUpload($file, $allowedTypes, 10 * 1024 * 1024); // 10MB max
        
        if ($validation === true) {
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'doc_' . $studentId . '_' . time() . '_' . uniqid() . '.' . $extension;
            $destination = DOCUMENTS_PATH . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // Insert into database
                $sql = "INSERT INTO documents (student_id, document_type, document_name, file_path, file_size, file_type, status, uploaded_at) 
                        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
                $stmt = $pdo->prepare($sql);
                
                $fileSize = $file['size'];
                $fileType = $file['type'];
                
                if ($stmt->execute([$studentId, $documentType, $documentName, $filename, $fileSize, $fileType])) {
                    $documentId = $pdo->lastInsertId();
                    $message = "Document uploaded successfully!";
                    $messageType = 'success';
                    
                    // Send notification to supervisor if assigned
                    if ($studentInfo['supervisor_id']) {
                        $stmt = $pdo->prepare("SELECT user_id FROM supervisors WHERE supervisor_id = ?");
                        $stmt->execute([$studentInfo['supervisor_id']]);
                        $supervisor = $stmt->fetch();
                        
                        if ($supervisor) {
                            sendNotification(
                                $pdo,
                                $supervisor['user_id'],
                                'New Document Uploaded',
                                "{$currentUser['first_name']} {$currentUser['last_name']} uploaded a new {$documentType} document: {$documentName}",
                                'info',
                                $documentId,
                                'document'
                            );
                        }
                    }
                    
                    // Send notification to all admins
                    $stmt = $pdo->query("SELECT user_id FROM users WHERE user_type = 'admin' AND status = 'active'");
                    $admins = $stmt->fetchAll();
                    
                    foreach ($admins as $admin) {
                        sendNotification(
                            $pdo,
                            $admin['user_id'],
                            'Student Document Upload',
                            "{$currentUser['first_name']} {$currentUser['last_name']} uploaded a {$documentType} document for review.",
                            'info',
                            $documentId,
                            'document'
                        );
                    }
                    
                    // Clear form
                    $_POST = [];
                    
                    // Log activity
                    logActivity($pdo, 'document_upload', "Uploaded document: $documentName", $currentUser['user_id']);
                    
                } else {
                    $message = "Error saving document information to database.";
                    $messageType = 'error';
                    // Delete uploaded file
                    unlink($destination);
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
        $message = "Please select a file to upload.";
        $messageType = 'error';
    }
}

// Delete Document
if (isset($_GET['delete'])) {
    $documentId = (int)$_GET['delete'];
    
    // Verify ownership and status
    $stmt = $pdo->prepare("SELECT student_id, file_path, status FROM documents WHERE document_id = ?");
    $stmt->execute([$documentId]);
    $document = $stmt->fetch();
    
    if ($document && $document['student_id'] == $studentId) {
        // Check if document can be deleted (only if pending)
        if ($document['status'] == 'pending') {
            // Delete file
            $filePath = DOCUMENTS_PATH . $document['file_path'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            // Delete database record
            $stmt = $pdo->prepare("DELETE FROM documents WHERE document_id = ?");
            if ($stmt->execute([$documentId])) {
                $message = "Document deleted successfully.";
                $messageType = 'success';
                
                // Log activity
                logActivity($pdo, 'document_delete', "Deleted document ID: $documentId", $currentUser['user_id']);
            }
        } else {
            $message = "Only pending documents can be deleted. Contact your supervisor or admin.";
            $messageType = 'error';
        }
    }
}

// Update Document (Edit metadata only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_document'])) {
    $documentId = (int)$_POST['document_id'];
    $documentName = sanitize($_POST['document_name']);
    $documentType = sanitize($_POST['document_type']);
    $description = sanitize($_POST['description']);
    
    // Verify ownership
    $stmt = $pdo->prepare("SELECT student_id FROM documents WHERE document_id = ?");
    $stmt->execute([$documentId]);
    $doc = $stmt->fetch();
    
    if ($doc && $doc['student_id'] == $studentId) {
        $stmt = $pdo->prepare("UPDATE documents SET document_name = ?, document_type = ?, description = ? WHERE document_id = ?");
        if ($stmt->execute([$documentName, $documentType, $description, $documentId])) {
            $message = "Document updated successfully.";
            $messageType = 'success';
            
            // Log activity
            logActivity($pdo, 'document_update', "Updated document ID: $documentId", $currentUser['user_id']);
        }
    }
}

// Get documents with filters
$filter_type = isset($_GET['type']) ? sanitize($_GET['type']) : 'all';
$filter_status = isset($_GET['status']) ? sanitize($_GET['status']) : 'all';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query
$query = "SELECT d.*, 
          u.first_name as reviewer_first, u.last_name as reviewer_last,
          s.student_number
          FROM documents d
          LEFT JOIN users u ON d.reviewed_by = u.user_id
          JOIN students s ON d.student_id = s.student_id
          WHERE d.student_id = ?";
$params = [$studentId];

// Apply filters
if ($filter_type != 'all') {
    $query .= " AND d.document_type = ?";
    $params[] = $filter_type;
}

if ($filter_status != 'all') {
    $query .= " AND d.status = ?";
    $params[] = $filter_status;
}

if (!empty($search)) {
    $query .= " AND (d.document_name LIKE ? OR d.document_type LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Order by status priority (pending first) then by date
$query .= " ORDER BY 
            CASE d.status 
                WHEN 'pending' THEN 1 
                WHEN 'approved' THEN 2 
                WHEN 'rejected' THEN 3 
            END,
            d.uploaded_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$documents = $stmt->fetchAll();

// Get document statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(file_size) as total_size
    FROM documents 
    WHERE student_id = ?
");
$stmt->execute([$studentId]);
$stats = $stmt->fetch();

// Get required documents
$requiredDocs = [
    'logbook' => 'Daily/Weekly Logbook',
    'report' => 'Final Attachment Report',
    'certificate' => 'Completion Certificate',
    'application_letter' => 'Application Letter',
    'cv' => 'Curriculum Vitae',
    'insurance' => 'Insurance Coverage'
];

// Check which required documents are uploaded and their status
$uploadedDocs = [];
foreach ($documents as $doc) {
    if (!isset($uploadedDocs[$doc['document_type']]) || 
        ($doc['status'] == 'approved' && $uploadedDocs[$doc['document_type']] != 'approved')) {
        $uploadedDocs[$doc['document_type']] = $doc['status'];
    }
}

// Include header
include '../includes/header.php';
?>

<div class="dashboard-content">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-file-alt me-2"></i>Document Management</h2>
            <p class="text-muted mb-0">Upload and manage your attachment documents</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocumentModal">
            <i class="fas fa-upload me-2"></i>Upload Document
        </button>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Document Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary">
                            <i class="fas fa-file"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number"><?php echo $stats['total'] ?? 0; ?></h5>
                            <p class="stat-label">Total Documents</p>
                        </div>
                    </div>
                    <small class="text-muted"><?php echo formatFileSize($stats['total_size'] ?? 0); ?> total size</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number"><?php echo $stats['approved'] ?? 0; ?></h5>
                            <p class="stat-label">Approved</p>
                        </div>
                    </div>
                    <small class="text-muted">Ready for submission</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number"><?php echo $stats['pending'] ?? 0; ?></h5>
                            <p class="stat-label">Pending Review</p>
                        </div>
                    </div>
                    <small class="text-muted">Awaiting approval</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-danger">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number"><?php echo $stats['rejected'] ?? 0; ?></h5>
                            <p class="stat-label">Rejected</p>
                        </div>
                    </div>
                    <small class="text-muted">Needs revision</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Required Documents Checklist -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-clipboard-check me-2"></i>Required Documents Checklist
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($requiredDocs as $type => $name): ?>
                    <div class="col-md-4 mb-3">
                        <div class="d-flex align-items-center">
                            <?php if (isset($uploadedDocs[$type])): ?>
                                <?php if ($uploadedDocs[$type] == 'approved'): ?>
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <span class="text-success"><?php echo $name; ?></span>
                                    <span class="badge bg-success ms-2">Approved</span>
                                <?php elseif ($uploadedDocs[$type] == 'pending'): ?>
                                    <i class="fas fa-clock text-warning me-2"></i>
                                    <span><?php echo $name; ?></span>
                                    <span class="badge bg-warning ms-2">Pending</span>
                                <?php else: ?>
                                    <i class="fas fa-times-circle text-danger me-2"></i>
                                    <span><?php echo $name; ?></span>
                                    <span class="badge bg-danger ms-2">Rejected</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <i class="far fa-circle text-muted me-2"></i>
                                <span class="text-muted"><?php echo $name; ?></span>
                                <span class="badge bg-secondary ms-2">Not Uploaded</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="progress mt-3" style="height: 10px;">
                <?php
                $approvedCount = count(array_filter($uploadedDocs, function($status) { return $status == 'approved'; }));
                $totalRequired = count($requiredDocs);
                $percentage = $totalRequired > 0 ? ($approvedCount / $totalRequired) * 100 : 0;
                ?>
                <div class="progress-bar bg-success" style="width: <?php echo $percentage; ?>%"></div>
            </div>
            <small class="text-muted"><?php echo $approvedCount; ?> of <?php echo $totalRequired; ?> required documents approved</small>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Document Type</label>
                    <select class="form-select" name="type">
                        <option value="all" <?php echo $filter_type == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="logbook" <?php echo $filter_type == 'logbook' ? 'selected' : ''; ?>>Logbook</option>
                        <option value="report" <?php echo $filter_type == 'report' ? 'selected' : ''; ?>>Report</option>
                        <option value="certificate" <?php echo $filter_type == 'certificate' ? 'selected' : ''; ?>>Certificate</option>
                        <option value="application_letter" <?php echo $filter_type == 'application_letter' ? 'selected' : ''; ?>>Application Letter</option>
                        <option value="cv" <?php echo $filter_type == 'cv' ? 'selected' : ''; ?>>CV</option>
                        <option value="insurance" <?php echo $filter_type == 'insurance' ? 'selected' : ''; ?>>Insurance</option>
                        <option value="other" <?php echo $filter_type == 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $filter_status == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $filter_status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Search Documents</label>
                    <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by document name...">
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter me-2"></i>Filter
                    </button>
                    <a href="documents.php" class="btn btn-secondary">
                        <i class="fas fa-redo me-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Documents Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">My Documents</h5>
            <span class="badge bg-primary"><?php echo count($documents); ?> documents</span>
        </div>
        <div class="card-body">
            <?php if (empty($documents)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-file-upload fa-3x text-muted mb-3"></i>
                    <h5>No documents found</h5>
                    <p class="text-muted">Upload your first document to get started.</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocumentModal">
                        <i class="fas fa-upload me-2"></i>Upload First Document
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Type</th>
                                <th>Size</th>
                                <th>Uploaded</th>
                                <th>Status</th>
                                <th>Reviewer</th>
                                <th>Comments</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                                <tr class="<?php echo $doc['status']; ?>-row">
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($doc['document_name']); ?></strong>
                                            <?php if (!empty($doc['description'])): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($doc['description'], 0, 50)) . (strlen($doc['description']) > 50 ? '...' : ''); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo formatFileSize($doc['file_size']); ?></small>
                                        <br><small class="text-muted"><?php echo strtoupper(pathinfo($doc['file_path'], PATHINFO_EXTENSION)); ?></small>
                                    </td>
                                    <td>
                                        <small><?php echo date('M d, Y', strtotime($doc['uploaded_at'])); ?></small>
                                        <br><small class="text-muted"><?php echo date('H:i', strtotime($doc['uploaded_at'])); ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        $statusColors = [
                                            'pending' => 'warning',
                                            'approved' => 'success',
                                            'rejected' => 'danger'
                                        ];
                                        $statusIcons = [
                                            'pending' => 'clock',
                                            'approved' => 'check-circle',
                                            'rejected' => 'times-circle'
                                        ];
                                        ?>
                                        <span class="badge bg-<?php echo $statusColors[$doc['status']]; ?>">
                                            <i class="fas fa-<?php echo $statusIcons[$doc['status']]; ?> me-1"></i>
                                            <?php echo ucfirst($doc['status']); ?>
                                        </span>
                                        <?php if ($doc['reviewed_at']): ?>
                                            <br><small class="text-muted"><?php echo date('M d, Y', strtotime($doc['reviewed_at'])); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($doc['reviewer_first']): ?>
                                            <?php echo htmlspecialchars($doc['reviewer_first'] . ' ' . $doc['reviewer_last']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not reviewed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($doc['comments'])): ?>
                                            <button class="btn btn-sm btn-link view-comments" 
                                                    data-comments="<?php echo htmlspecialchars($doc['comments']); ?>"
                                                    title="View comments">
                                                <i class="fas fa-comment"></i>
                                                <span class="badge bg-info">!</span>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="../assets/uploads/documents/<?php echo $doc['file_path']; ?>" 
                                               class="btn btn-outline-primary" target="_blank" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="../assets/uploads/documents/<?php echo $doc['file_path']; ?>" 
                                               class="btn btn-outline-success" download title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <?php if ($doc['status'] == 'pending'): ?>
                                                <button class="btn btn-outline-warning edit-document" 
                                                        data-id="<?php echo $doc['document_id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($doc['document_name']); ?>"
                                                        data-type="<?php echo $doc['document_type']; ?>"
                                                        data-description="<?php echo htmlspecialchars($doc['description'] ?? ''); ?>"
                                                        title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $doc['document_id']; ?>" 
                                                   class="btn btn-outline-danger"
                                                   onclick="return confirm('Are you sure you want to delete this document?');"
                                                   title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Upload Document Modal -->
<div class="modal fade" id="uploadDocumentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Upload New Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Document Type *</label>
                            <select class="form-select" name="document_type" id="upload_document_type" required>
                                <option value="">Select Type</option>
                                <option value="logbook">Logbook</option>
                                <option value="report">Report</option>
                                <option value="certificate">Certificate</option>
                                <option value="application_letter">Application Letter</option>
                                <option value="cv">Curriculum Vitae (CV)</option>
                                <option value="insurance">Insurance Coverage</option>
                                <option value="other">Other Document</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Document Name *</label>
                            <input type="text" class="form-control" name="document_name" id="upload_document_name" required 
                                   placeholder="e.g., Final Attachment Report">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description (Optional)</label>
                        <textarea class="form-control" name="description" rows="2" 
                                  placeholder="Brief description of the document..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Select File *</label>
                        <input type="file" class="form-control" name="document_file" id="document_file" required 
                               accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif">
                        <div class="form-text">
                            <small class="text-muted">Max file size: 10MB. Allowed formats: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG, GIF</small>
                        </div>
                    </div>
                    
                    <div class="file-preview mb-3" id="filePreview" style="display: none;">
                        <div class="card">
                            <div class="card-body">
                                <h6>File Preview</h6>
                                <div id="previewContent"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Note:</strong> Documents will be reviewed by your supervisor or administrator. 
                        You will be notified when your document is approved or if changes are required.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="upload_document" class="btn btn-primary">
                        <i class="fas fa-upload me-2"></i>Upload Document
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Document Modal -->
<div class="modal fade" id="editDocumentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="document_id" id="edit_document_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Document Name</label>
                        <input type="text" class="form-control" name="document_name" id="edit_document_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Document Type</label>
                        <select class="form-select" name="document_type" id="edit_document_type" required>
                            <option value="logbook">Logbook</option>
                            <option value="report">Report</option>
                            <option value="certificate">Certificate</option>
                            <option value="application_letter">Application Letter</option>
                            <option value="cv">Curriculum Vitae (CV)</option>
                            <option value="insurance">Insurance Coverage</option>
                            <option value="other">Other Document</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_document_description" rows="3"></textarea>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Note:</strong> You cannot change the file itself. To upload a new version, 
                        please delete this document and upload a new one.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_document" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Comments Modal -->
<div class="modal fade" id="viewCommentsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reviewer Comments</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="commentsContent" class="bg-light p-3 rounded" style="white-space: pre-wrap;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
    .stat-card {
        border-radius: 10px;
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }
    
    .stat-number {
        font-size: 1.8rem;
        font-weight: bold;
        margin: 0;
        color: var(--primary-color);
    }
    
    .stat-label {
        margin: 0;
        color: #666;
        font-size: 0.9rem;
    }
    
    .table-hover tbody tr:hover {
        background-color: rgba(52, 152, 219, 0.05);
    }
    
    .pending-row {
        background-color: rgba(243, 156, 18, 0.05);
    }
    
    .approved-row {
        background-color: rgba(39, 174, 96, 0.05);
    }
    
    .rejected-row {
        background-color: rgba(231, 76, 60, 0.05);
    }
    
    .badge {
        font-size: 0.8em;
        padding: 0.5em 0.8em;
    }
    
    .file-preview .card {
        border: 2px dashed #dee2e6;
    }
    
    .file-preview img {
        max-width: 100%;
        max-height: 200px;
    }
    
    .btn-group {
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .btn-group .btn {
        padding: 0.25rem 0.5rem;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // File preview
    const fileInput = document.getElementById('document_file');
    const filePreview = document.getElementById('filePreview');
    const previewContent = document.getElementById('previewContent');
    
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                filePreview.style.display = 'block';
                
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewContent.innerHTML = `
                            <img src="${e.target.result}" alt="Preview" class="img-fluid mb-2">
                            <p><strong>${file.name}</strong> (${formatFileSize(file.size)})</p>
                        `;
                    };
                    reader.readAsDataURL(file);
                } else {
                    const icon = getFileIcon(file.type);
                    previewContent.innerHTML = `
                        <div class="text-center">
                            <i class="${icon} fa-4x mb-2"></i>
                            <p><strong>${file.name}</strong></p>
                            <p>${formatFileSize(file.size)} • ${file.type}</p>
                        </div>
                    `;
                }
            } else {
                filePreview.style.display = 'none';
            }
        });
    }
    
    // Format file size
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Get file icon
    function getFileIcon(fileType) {
        if (fileType.includes('pdf')) return 'fas fa-file-pdf text-danger';
        if (fileType.includes('word')) return 'fas fa-file-word text-primary';
        if (fileType.includes('excel')) return 'fas fa-file-excel text-success';
        if (fileType.includes('image')) return 'fas fa-file-image text-info';
        return 'fas fa-file text-secondary';
    }
    
    // Edit document
    const editButtons = document.querySelectorAll('.edit-document');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('edit_document_id').value = this.dataset.id;
            document.getElementById('edit_document_name').value = this.dataset.name;
            document.getElementById('edit_document_type').value = this.dataset.type;
            document.getElementById('edit_document_description').value = this.dataset.description;
            
            new bootstrap.Modal(document.getElementById('editDocumentModal')).show();
        });
    });
    
    // View comments
    const viewCommentsButtons = document.querySelectorAll('.view-comments');
    viewCommentsButtons.forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('commentsContent').textContent = this.dataset.comments;
            new bootstrap.Modal(document.getElementById('viewCommentsModal')).show();
        });
    });
    
    // Auto-fill document name based on type
    const documentTypeSelect = document.getElementById('upload_document_type');
    const documentNameInput = document.getElementById('upload_document_name');
    
    if (documentTypeSelect && documentNameInput) {
        documentTypeSelect.addEventListener('change', function() {
            if (!documentNameInput.value) {
                const typeNames = {
                    'logbook': 'Industrial Attachment Logbook',
                    'report': 'Final Attachment Report',
                    'certificate': 'Completion Certificate',
                    'application_letter': 'Application Letter',
                    'cv': 'Curriculum Vitae',
                    'insurance': 'Insurance Coverage Document',
                    'other': 'Attachment Document'
                };
                
                if (typeNames[this.value]) {
                    documentNameInput.value = typeNames[this.value];
                }
            }
        });
    }
    
    // Show file size validation
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            const maxSize = 10 * 1024 * 1024; // 10MB
            
            if (file && file.size > maxSize) {
                alert('File size exceeds 10MB limit. Please choose a smaller file.');
                this.value = '';
                filePreview.style.display = 'none';
            }
        });
    }
});

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.remove();
        }, 500);
    });
}, 5000);
</script>

<?php
include '../includes/footer.php';
?>