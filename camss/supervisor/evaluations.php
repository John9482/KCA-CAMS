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
$pageTitle = "Student Evaluations";
$breadcrumb = ['Evaluations'];

// Get action from request
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$evaluationId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['view']) ? (int)$_GET['view'] : 0);

// Handle evaluation deletion
if (isset($_POST['delete_evaluation'])) {
    $evalId = (int)$_POST['evaluation_id'];
    
    // Verify the evaluation belongs to this supervisor
    $stmt = $pdo->prepare("SELECT * FROM evaluations WHERE evaluation_id = ? AND supervisor_id = ?");
    $stmt->execute([$evalId, $supervisorInfo['supervisor_id']]);
    $evaluation = $stmt->fetch();
    
    if ($evaluation) {
        // Get student user_id for notification
        $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
        $stmt->execute([$evaluation['student_id']]);
        $student = $stmt->fetch();
        
        // Delete the evaluation
        $stmt = $pdo->prepare("DELETE FROM evaluations WHERE evaluation_id = ?");
        if ($stmt->execute([$evalId])) {
            // Send notification to student
            if ($student) {
                sendNotification(
                    $pdo,
                    $student['user_id'],
                    'Evaluation Deleted',
                    'Your ' . $evaluation['evaluation_type'] . ' evaluation has been deleted by your supervisor.',
                    'warning',
                    $evalId,
                    'evaluation'
                );
            }
            $_SESSION['success'] = "Evaluation deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete evaluation.";
        }
    } else {
        $_SESSION['error'] = "You don't have permission to delete this evaluation.";
    }
    
    header('Location: evaluations.php');
    exit();
}

// Handle evaluation update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_evaluation'])) {
    $evalId = (int)$_POST['evaluation_id'];
    $errors = [];
    
    // Verify ownership
    $stmt = $pdo->prepare("SELECT * FROM evaluations WHERE evaluation_id = ? AND supervisor_id = ?");
    $stmt->execute([$evalId, $supervisorInfo['supervisor_id']]);
    $oldEvaluation = $stmt->fetch();
    
    if (!$oldEvaluation) {
        $_SESSION['error'] = "You don't have permission to edit this evaluation.";
        header('Location: evaluations.php');
        exit();
    }
    
    // Validate required fields
    $required = ['evaluation_type', 'evaluation_date', 'technical_skills', 'communication_skills', 
                 'professionalism', 'initiative', 'teamwork', 'problem_solving', 'punctuality'];
    
    foreach ($required as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Calculate total score
            $scores = [
                (int)$_POST['technical_skills'],
                (int)$_POST['communication_skills'],
                (int)$_POST['professionalism'],
                (int)$_POST['initiative'],
                (int)$_POST['teamwork'],
                (int)$_POST['problem_solving'],
                (int)$_POST['punctuality']
            ];
            
            $totalScore = array_sum($scores);
            $grade = calculateGrade($totalScore);
            
            // Update evaluation
            $sql = "UPDATE evaluations SET
                        evaluation_type = ?,
                        evaluation_date = ?,
                        technical_skills = ?,
                        communication_skills = ?,
                        professionalism = ?,
                        initiative = ?,
                        teamwork = ?,
                        problem_solving = ?,
                        punctuality = ?,
                        total_score = ?,
                        grade = ?,
                        strengths = ?,
                        areas_for_improvement = ?,
                        comments = ?,
                        recommendations = ?
                    WHERE evaluation_id = ? AND supervisor_id = ?";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([
                $_POST['evaluation_type'],
                $_POST['evaluation_date'],
                $_POST['technical_skills'],
                $_POST['communication_skills'],
                $_POST['professionalism'],
                $_POST['initiative'],
                $_POST['teamwork'],
                $_POST['problem_solving'],
                $_POST['punctuality'],
                $totalScore,
                $grade,
                $_POST['strengths'] ?? null,
                $_POST['areas_for_improvement'] ?? null,
                $_POST['comments'] ?? null,
                $_POST['recommendations'] ?? null,
                $evalId,
                $supervisorInfo['supervisor_id']
            ]);
            
            if ($result) {
                // Get student user_id for notification
                $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
                $stmt->execute([$oldEvaluation['student_id']]);
                $student = $stmt->fetch();
                
                // Send notification to student about update
                if ($student) {
                    sendNotification(
                        $pdo,
                        $student['user_id'],
                        'Evaluation Updated',
                        'Your ' . $_POST['evaluation_type'] . ' evaluation has been updated by your supervisor.',
                        'info',
                        $evalId,
                        'evaluation'
                    );
                }
                
                $pdo->commit();
                $_SESSION['success'] = 'Evaluation updated successfully!';
                header('Location: evaluations.php?view=' . $evalId);
                exit();
            } else {
                $errors[] = 'Failed to update evaluation.';
                $pdo->rollBack();
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle new evaluation submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_evaluation'])) {
    $errors = [];
    
    // Validate required fields
    $required = ['student_id', 'evaluation_type', 'evaluation_date', 'technical_skills', 'communication_skills', 
                 'professionalism', 'initiative', 'teamwork', 'problem_solving', 'punctuality'];
    
    foreach ($required as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Calculate total score
            $scores = [
                (int)$_POST['technical_skills'],
                (int)$_POST['communication_skills'],
                (int)$_POST['professionalism'],
                (int)$_POST['initiative'],
                (int)$_POST['teamwork'],
                (int)$_POST['problem_solving'],
                (int)$_POST['punctuality']
            ];
            
            $totalScore = array_sum($scores);
            $grade = calculateGrade($totalScore);
            
            // Insert evaluation
            $sql = "INSERT INTO evaluations (
                        student_id, supervisor_id, evaluation_type, evaluation_date,
                        technical_skills, communication_skills, professionalism,
                        initiative, teamwork, problem_solving, punctuality,
                        total_score, grade, strengths, areas_for_improvement,
                        comments, recommendations
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([
                $_POST['student_id'],
                $supervisorInfo['supervisor_id'],
                $_POST['evaluation_type'],
                $_POST['evaluation_date'],
                $_POST['technical_skills'],
                $_POST['communication_skills'],
                $_POST['professionalism'],
                $_POST['initiative'],
                $_POST['teamwork'],
                $_POST['problem_solving'],
                $_POST['punctuality'],
                $totalScore,
                $grade,
                $_POST['strengths'] ?? null,
                $_POST['areas_for_improvement'] ?? null,
                $_POST['comments'] ?? null,
                $_POST['recommendations'] ?? null
            ]);
            
            if ($result) {
                $newEvaluationId = $pdo->lastInsertId();
                
                // Send notification to student
                $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id = ?");
                $stmt->execute([$_POST['student_id']]);
                $student = $stmt->fetch();
                
                if ($student) {
                    sendNotification(
                        $pdo,
                        $student['user_id'],
                        'New Evaluation Submitted',
                        'Your supervisor has submitted a new ' . $_POST['evaluation_type'] . ' evaluation for you.',
                        'success',
                        $newEvaluationId,
                        'evaluation'
                    );
                }
                
                $pdo->commit();
                $_SESSION['success'] = 'Evaluation submitted successfully!';
                header('Location: evaluations.php?view=' . $newEvaluationId);
                exit();
            } else {
                $errors[] = 'Failed to submit evaluation.';
                $pdo->rollBack();
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get all students for this supervisor
$stmt = $pdo->prepare("
    SELECT s.student_id, u.first_name, u.last_name, s.student_number,
           s.attachment_status, s.start_date, s.end_date
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    WHERE s.supervisor_id = ?
    ORDER BY u.first_name
");
$stmt->execute([$supervisorInfo['supervisor_id']]);
$students = $stmt->fetchAll();

// Get filter parameters
$filterStudent = isset($_GET['student']) ? (int)$_GET['student'] : 0;
$filterType = isset($_GET['type']) ? $_GET['type'] : 'all';
$filterGrade = isset($_GET['grade']) ? $_GET['grade'] : 'all';

// Build evaluations query
$sql = "
    SELECT 
        e.*,
        s.student_number,
        u.first_name,
        u.last_name,
        u.email,
        u.profile_image,
        s.attachment_status,
        s.start_date,
        s.end_date
    FROM evaluations e
    JOIN students s ON e.student_id = s.student_id
    JOIN users u ON s.user_id = u.user_id
    WHERE e.supervisor_id = ?
";

$params = [$supervisorInfo['supervisor_id']];

if ($filterStudent > 0) {
    $sql .= " AND e.student_id = ?";
    $params[] = $filterStudent;
}

if ($filterType != 'all') {
    $sql .= " AND e.evaluation_type = ?";
    $params[] = $filterType;
}

if ($filterGrade != 'all') {
    $sql .= " AND e.grade = ?";
    $params[] = $filterGrade;
}

$sql .= " ORDER BY e.evaluation_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$evaluations = $stmt->fetchAll();

// Get evaluation statistics
$stats = [
    'total' => count($evaluations),
    'midterm' => 0,
    'final' => 0,
    'weekly' => 0,
    'monthly' => 0,
    'avg_score' => 0,
    'a_grade' => 0,
    'b_grade' => 0,
    'c_grade' => 0,
    'd_grade' => 0,
    'f_grade' => 0
];

$totalScore = 0;
foreach ($evaluations as $eval) {
    $stats[$eval['evaluation_type']]++;
    $totalScore += $eval['total_score'];
    
    switch($eval['grade']) {
        case 'A': $stats['a_grade']++; break;
        case 'B': $stats['b_grade']++; break;
        case 'C': $stats['c_grade']++; break;
        case 'D': $stats['d_grade']++; break;
        default: $stats['f_grade']++; break;
    }
}

$stats['avg_score'] = $stats['total'] > 0 ? round($totalScore / $stats['total'], 1) : 0;

include '../includes/header.php';
?>

<div class="container-fluid px-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1" style="color: var(--primary-color);">
                <i class="fas fa-star me-2" style="color: var(--accent-color);"></i>
                Student Evaluations
            </h2>
            <p class="text-muted mb-0">Manage and track student performance evaluations</p>
        </div>
        <div class="btn-group">
            <button class="btn btn-primary" onclick="location.href='evaluations.php?action=new'">
                <i class="fas fa-plus me-1"></i> New Evaluation
            </button>
            <button class="btn btn-success" onclick="exportEvaluations()">
                <i class="fas fa-download me-1"></i> Export
            </button>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($action == 'new' || ($action == 'edit' && $evaluationId > 0)): ?>
        <!-- Evaluation Form -->
        <?php
        $evaluation = null;
        if ($action == 'edit' && $evaluationId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM evaluations WHERE evaluation_id = ? AND supervisor_id = ?");
            $stmt->execute([$evaluationId, $supervisorInfo['supervisor_id']]);
            $evaluation = $stmt->fetch();
            
            if (!$evaluation) {
                $_SESSION['error'] = "Evaluation not found or you don't have permission to edit it.";
                header('Location: evaluations.php');
                exit();
            }
        }
        ?>
        
        <div class="card">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0">
                    <i class="fas fa-<?php echo $action == 'new' ? 'plus' : 'edit'; ?> me-2" style="color: var(--accent-color);"></i>
                    <?php echo $action == 'new' ? 'New Evaluation' : 'Edit Evaluation'; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="evaluations.php" id="evaluationForm">
                    <?php if ($action == 'edit'): ?>
                        <input type="hidden" name="update_evaluation" value="1">
                        <input type="hidden" name="evaluation_id" value="<?php echo $evaluation['evaluation_id']; ?>">
                    <?php else: ?>
                        <input type="hidden" name="submit_evaluation" value="1">
                    <?php endif; ?>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="mb-3">Student Information</h6>
                            <div class="mb-3">
                                <label class="form-label">Student <span class="text-danger">*</span></label>
                                <?php if ($action == 'edit'): ?>
                                    <input type="hidden" name="student_id" value="<?php echo $evaluation['student_id']; ?>">
                                    <?php
                                    $stmt = $pdo->prepare("SELECT u.first_name, u.last_name, s.student_number FROM students s JOIN users u ON s.user_id = u.user_id WHERE s.student_id = ?");
                                    $stmt->execute([$evaluation['student_id']]);
                                    $student = $stmt->fetch();
                                    ?>
                                    <div class="form-control-static bg-light p-2 rounded">
                                        <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $student['student_number']; ?></small>
                                    </div>
                                <?php else: ?>
                                    <select name="student_id" class="form-select select2" required>
                                        <option value="">Select Student</option>
                                        <?php foreach ($students as $student): ?>
                                            <option value="<?php echo $student['student_id']; ?>" 
                                                    <?php echo ($studentId == $student['student_id'] || (isset($_POST['student_id']) && $_POST['student_id'] == $student['student_id'])) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['student_number'] . ')'); ?>
                                                <?php echo $student['attachment_status'] == 'ongoing' ? ' - Ongoing' : ''; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Evaluation Type <span class="text-danger">*</span></label>
                                <select name="evaluation_type" class="form-select" required>
                                    <option value="">Select Type</option>
                                    <option value="midterm" <?php echo ($evaluation && $evaluation['evaluation_type'] == 'midterm') ? 'selected' : ''; ?>>Mid-term Evaluation</option>
                                    <option value="final" <?php echo ($evaluation && $evaluation['evaluation_type'] == 'final') ? 'selected' : ''; ?>>Final Evaluation</option>
                                    <option value="weekly" <?php echo ($evaluation && $evaluation['evaluation_type'] == 'weekly') ? 'selected' : ''; ?>>Weekly Evaluation</option>
                                    <option value="monthly" <?php echo ($evaluation && $evaluation['evaluation_type'] == 'monthly') ? 'selected' : ''; ?>>Monthly Evaluation</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Evaluation Date <span class="text-danger">*</span></label>
                                <input type="date" name="evaluation_date" class="form-control" 
                                       value="<?php echo $evaluation ? $evaluation['evaluation_date'] : (isset($_POST['evaluation_date']) ? $_POST['evaluation_date'] : date('Y-m-d')); ?>" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="mb-3">Performance Criteria</h6>
                            <p class="text-muted small mb-3">Rate each criterion on a scale of 0-100</p>
                            
                            <?php
                            $criteria = [
                                'technical_skills' => 'Technical Skills',
                                'communication_skills' => 'Communication Skills',
                                'professionalism' => 'Professionalism',
                                'initiative' => 'Initiative',
                                'teamwork' => 'Teamwork',
                                'problem_solving' => 'Problem Solving',
                                'punctuality' => 'Punctuality'
                            ];
                            
                            foreach ($criteria as $field => $label):
                                $value = $evaluation ? $evaluation[$field] : (isset($_POST[$field]) ? $_POST[$field] : 0);
                            ?>
                                <div class="mb-3">
                                    <label class="form-label d-flex justify-content-between">
                                        <span><?php echo $label; ?></span>
                                        <span id="<?php echo $field; ?>_value" class="fw-bold text-primary"><?php echo $value; ?></span>
                                    </label>
                                    <input type="range" name="<?php echo $field; ?>" class="form-range" min="0" max="100" step="1"
                                           value="<?php echo $value; ?>"
                                           oninput="updateRangeValue(this, '<?php echo $field; ?>_value')">
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="mt-4 p-3 bg-light rounded">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0">Total Score:</h6>
                                    <h4 class="mb-0 text-primary" id="total_score">
                                        <?php echo $evaluation ? $evaluation['total_score'] : 0; ?>
                                    </h4>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">Grade:</h6>
                                    <h4 class="mb-0" id="grade">
                                        <?php echo $evaluation ? $evaluation['grade'] : 'F'; ?>
                                    </h4>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <h6 class="mb-3">Qualitative Feedback</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Strengths</label>
                                <textarea name="strengths" class="form-control" rows="3"><?php echo $evaluation ? htmlspecialchars($evaluation['strengths']) : (isset($_POST['strengths']) ? htmlspecialchars($_POST['strengths']) : ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Areas for Improvement</label>
                                <textarea name="areas_for_improvement" class="form-control" rows="3"><?php echo $evaluation ? htmlspecialchars($evaluation['areas_for_improvement']) : (isset($_POST['areas_for_improvement']) ? htmlspecialchars($_POST['areas_for_improvement']) : ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Additional Comments</label>
                                <textarea name="comments" class="form-control" rows="3"><?php echo $evaluation ? htmlspecialchars($evaluation['comments']) : (isset($_POST['comments']) ? htmlspecialchars($_POST['comments']) : ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Recommendations</label>
                                <textarea name="recommendations" class="form-control" rows="3"><?php echo $evaluation ? htmlspecialchars($evaluation['recommendations']) : (isset($_POST['recommendations']) ? htmlspecialchars($_POST['recommendations']) : ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 d-flex justify-content-between">
                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> <?php echo $action == 'new' ? 'Submit Evaluation' : 'Update Evaluation'; ?>
                            </button>
                            <a href="evaluations.php" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i> Cancel
                            </a>
                        </div>
                        <?php if ($action == 'edit'): ?>
                            <button type="button" class="btn btn-danger" onclick="deleteEvaluation(<?php echo $evaluation['evaluation_id']; ?>)">
                                <i class="fas fa-trash me-1"></i> Delete
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

    <?php elseif ($action == 'view' && $evaluationId > 0): ?>
        <!-- View Single Evaluation -->
        <?php
        $stmt = $pdo->prepare("
            SELECT e.*, s.student_number, u.first_name, u.last_name, u.email, u.profile_image,
                   s.attachment_status, s.start_date, s.end_date
            FROM evaluations e
            JOIN students s ON e.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE e.evaluation_id = ? AND e.supervisor_id = ?
        ");
        $stmt->execute([$evaluationId, $supervisorInfo['supervisor_id']]);
        $evaluation = $stmt->fetch();
        
        if (!$evaluation):
        ?>
            <div class="alert alert-danger">
                Evaluation not found or you don't have permission to view it.
            </div>
            <a href="evaluations.php" class="btn btn-primary">Back to Evaluations</a>
        <?php else: ?>
            <div class="card">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-alt me-2" style="color: var(--accent-color);"></i>
                        Evaluation Details
                    </h5>
                    <span class="grade-badge grade-<?php echo strtolower($evaluation['grade']); ?>">
                        Grade: <?php echo $evaluation['grade']; ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th style="width: 40%">Student:</th>
                                    <td>
                                        <strong><?php echo htmlspecialchars($evaluation['first_name'] . ' ' . $evaluation['last_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $evaluation['student_number']; ?></small>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Evaluation Type:</th>
                                    <td>
                                        <span class="badge bg-primary">
                                            <?php echo ucfirst($evaluation['evaluation_type']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Evaluation Date:</th>
                                    <td><?php echo date('F j, Y', strtotime($evaluation['evaluation_date'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Submitted On:</th>
                                    <td><?php echo date('F j, Y g:i A', strtotime($evaluation['submitted_at'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Total Score:</th>
                                    <td>
                                        <h3 class="mb-0"><?php echo $evaluation['total_score']; ?>%</h3>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="mb-3">Performance Scores</h6>
                            <?php
                            $criteria = [
                                'technical_skills' => 'Technical Skills',
                                'communication_skills' => 'Communication',
                                'professionalism' => 'Professionalism',
                                'initiative' => 'Initiative',
                                'teamwork' => 'Teamwork',
                                'problem_solving' => 'Problem Solving',
                                'punctuality' => 'Punctuality'
                            ];
                            
                            foreach ($criteria as $field => $label):
                                $score = $evaluation[$field] ?? 0;
                            ?>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between">
                                        <small><?php echo $label; ?></small>
                                        <small class="fw-bold"><?php echo $score; ?>%</small>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-info" style="width: <?php echo $score; ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($evaluation['strengths'])): ?>
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6>Strengths:</h6>
                                <div class="p-3 bg-light rounded mb-3">
                                    <?php echo nl2br(htmlspecialchars($evaluation['strengths'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($evaluation['areas_for_improvement'])): ?>
                        <div class="row">
                            <div class="col-12">
                                <h6>Areas for Improvement:</h6>
                                <div class="p-3 bg-light rounded mb-3">
                                    <?php echo nl2br(htmlspecialchars($evaluation['areas_for_improvement'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($evaluation['comments'])): ?>
                        <div class="row">
                            <div class="col-12">
                                <h6>Additional Comments:</h6>
                                <div class="p-3 bg-light rounded mb-3">
                                    <?php echo nl2br(htmlspecialchars($evaluation['comments'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($evaluation['recommendations'])): ?>
                        <div class="row">
                            <div class="col-12">
                                <h6>Recommendations:</h6>
                                <div class="p-3 bg-light rounded mb-3">
                                    <?php echo nl2br(htmlspecialchars($evaluation['recommendations'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-4 d-flex justify-content-between">
                        <div>
                            <a href="evaluations.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Back to List
                            </a>
                            <a href="evaluations.php?action=edit&id=<?php echo $evaluation['evaluation_id']; ?>" class="btn btn-warning">
                                <i class="fas fa-edit me-1"></i> Edit
                            </a>
                        </div>
                        <button class="btn btn-danger" onclick="deleteEvaluation(<?php echo $evaluation['evaluation_id']; ?>)">
                            <i class="fas fa-trash me-1"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #2c3e50, #34495e);">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="ms-3">
                                <h5 class="stat-number mb-0"><?php echo $stats['total']; ?></h5>
                                <p class="stat-label mb-0">Total Evaluations</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="ms-3">
                                <h5 class="stat-number mb-0"><?php echo $stats['avg_score']; ?>%</h5>
                                <p class="stat-label mb-0">Average Score</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #27ae60, #2ecc71);">
                                <i class="fas fa-award"></i>
                            </div>
                            <div class="ms-3">
                                <h5 class="stat-number mb-0"><?php echo $stats['a_grade']; ?></h5>
                                <p class="stat-label mb-0">A Grades</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="ms-3">
                                <h5 class="stat-number mb-0"><?php echo $stats['midterm'] + $stats['final']; ?></h5>
                                <p class="stat-label mb-0">Mid/Final Evals</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0">
                    <i class="fas fa-filter me-2" style="color: var(--accent-color);"></i>
                    Filter Evaluations
                </h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Student</label>
                        <select name="student" class="form-select select2">
                            <option value="0">All Students</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['student_id']; ?>" <?php echo $filterStudent == $student['student_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Evaluation Type</label>
                        <select name="type" class="form-select">
                            <option value="all">All Types</option>
                            <option value="midterm" <?php echo $filterType == 'midterm' ? 'selected' : ''; ?>>Mid-term</option>
                            <option value="final" <?php echo $filterType == 'final' ? 'selected' : ''; ?>>Final</option>
                            <option value="weekly" <?php echo $filterType == 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                            <option value="monthly" <?php echo $filterType == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Grade</label>
                        <select name="grade" class="form-select">
                            <option value="all">All Grades</option>
                            <option value="A" <?php echo $filterGrade == 'A' ? 'selected' : ''; ?>>A (85-100%)</option>
                            <option value="B" <?php echo $filterGrade == 'B' ? 'selected' : ''; ?>>B (70-84%)</option>
                            <option value="C" <?php echo $filterGrade == 'C' ? 'selected' : ''; ?>>C (55-69%)</option>
                            <option value="D" <?php echo $filterGrade == 'D' ? 'selected' : ''; ?>>D (40-54%)</option>
                            <option value="F" <?php echo $filterGrade == 'F' ? 'selected' : ''; ?>>F (0-39%)</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Evaluations Table -->
        <div class="card">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list me-2" style="color: var(--accent-color);"></i>
                    Evaluation Records
                </h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($evaluations)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
                        <h5 class="text-muted">No Evaluations Found</h5>
                        <p class="text-muted">Start by creating a new evaluation for your students.</p>
                        <a href="evaluations.php?action=new" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> New Evaluation
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="evaluationsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Student</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Score</th>
                                    <th>Grade</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($evaluations as $eval): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle me-2" 
                                                     style="background: linear-gradient(135deg, <?php echo '#' . substr(md5($eval['student_number']), 0, 6); ?>); color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                                    <?php echo strtoupper(substr($eval['first_name'], 0, 1) . substr($eval['last_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($eval['first_name'] . ' ' . $eval['last_name']); ?></h6>
                                                    <small class="text-muted"><?php echo $eval['student_number']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo ucfirst($eval['evaluation_type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($eval['evaluation_date'])); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="progress flex-grow-1 me-2" style="height: 5px; width: 100px;">
                                                    <div class="progress-bar bg-<?php 
                                                        echo $eval['grade'] == 'A' ? 'success' : 
                                                            ($eval['grade'] == 'B' ? 'info' : 
                                                            ($eval['grade'] == 'C' ? 'warning' : 'danger')); 
                                                    ?>" style="width: <?php echo $eval['total_score']; ?>%"></div>
                                                </div>
                                                <span><?php echo $eval['total_score']; ?>%</span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $eval['grade'] == 'A' ? 'success' : 
                                                    ($eval['grade'] == 'B' ? 'info' : 
                                                    ($eval['grade'] == 'C' ? 'warning' : 'danger')); 
                                            ?>" style="font-size: 0.9rem;">
                                                <?php echo $eval['grade']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="evaluations.php?view=<?php echo $eval['evaluation_id']; ?>" 
                                                   class="btn btn-outline-primary" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="evaluations.php?action=edit&id=<?php echo $eval['evaluation_id']; ?>" 
                                                   class="btn btn-outline-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button class="btn btn-outline-danger" 
                                                        onclick="deleteEvaluation(<?php echo $eval['evaluation_id']; ?>)"
                                                        title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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
    <?php endif; ?>
</div>

<style>
:root {
    --primary-color: #2c3e50;
    --secondary-color: #34495e;
    --accent-color: #3498db;
    --success-color: #27ae60;
    --warning-color: #f39c12;
    --danger-color: #e74c3c;
    --info-color: #3498db;
    --light-bg: #f8f9fa;
    --border-color: #e9ecef;
    --text-primary: #2c3e50;
    --text-secondary: #6c757d;
    --text-muted: #95a5a6;
    --card-shadow: 0 4px 6px rgba(44, 62, 80, 0.05);
    --hover-shadow: 0 10px 15px rgba(44, 62, 80, 0.1);
}

.stat-card {
    border: none;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--hover-shadow);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-color);
    line-height: 1.2;
}

.stat-label {
    color: var(--text-secondary);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.grade-badge {
    padding: 8px 16px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
}

.grade-a {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: white;
}

.grade-b {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
}

.grade-c {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    color: white;
}

.grade-d {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
}

.grade-f {
    background: linear-gradient(135deg, #7f8c8d, #95a5a6);
    color: white;
}

.card {
    border: none;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
}

.card-header {
    border-bottom: 1px solid var(--border-color);
    background-color: white;
}

.progress {
    background-color: #e9ecef;
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
}

.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
}

.table td {
    vertical-align: middle;
}

.avatar-circle {
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    border: none;
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
    transform: translateY(-2px);
    box-shadow: 0 5px 10px rgba(44, 62, 80, 0.3);
}

.btn-warning {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    border: none;
    color: white;
}

.btn-warning:hover {
    background: linear-gradient(135deg, #e67e22, #f39c12);
    color: white;
    transform: translateY(-2px);
}

.btn-danger {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    border: none;
}

.btn-danger:hover {
    background: linear-gradient(135deg, #c0392b, #e74c3c);
    transform: translateY(-2px);
}

.btn-success {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    border: none;
}

.btn-success:hover {
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    transform: translateY(-2px);
}

.form-range {
    width: 100%;
}

.form-range::-webkit-slider-thumb {
    background: var(--accent-color);
}

.form-range::-moz-range-thumb {
    background: var(--accent-color);
}

.form-range::-ms-thumb {
    background: var(--accent-color);
}
</style>

<!-- Include DataTables CSS and JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<!-- Include Select2 CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    <?php if ($action == 'list'): ?>
    // Initialize DataTable
    if ($('#evaluationsTable').length) {
        $('#evaluationsTable').DataTable({
            pageLength: 25,
            order: [[2, 'desc']],
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    }
    <?php endif; ?>
    
    // Initialize Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });
    
    // Initialize range inputs
    updateAllRangeValues();
});

function updateRangeValue(input, targetId) {
    document.getElementById(targetId).textContent = input.value;
    calculateTotalScore();
}

function updateAllRangeValues() {
    document.querySelectorAll('input[type=range]').forEach(input => {
        // Get the target ID from the oninput attribute
        const match = input.getAttribute('oninput')?.match(/'([^']+)'/);
        if (match && match[1]) {
            document.getElementById(match[1]).textContent = input.value;
        }
    });
    calculateTotalScore();
}

function calculateTotalScore() {
    const scores = [
        parseInt(document.querySelector('[name="technical_skills"]')?.value) || 0,
        parseInt(document.querySelector('[name="communication_skills"]')?.value) || 0,
        parseInt(document.querySelector('[name="professionalism"]')?.value) || 0,
        parseInt(document.querySelector('[name="initiative"]')?.value) || 0,
        parseInt(document.querySelector('[name="teamwork"]')?.value) || 0,
        parseInt(document.querySelector('[name="problem_solving"]')?.value) || 0,
        parseInt(document.querySelector('[name="punctuality"]')?.value) || 0
    ];
    
    const total = scores.reduce((a, b) => a + b, 0);
    const totalElement = document.getElementById('total_score');
    if (totalElement) totalElement.textContent = total;
    
    // Calculate grade
    let grade = 'F';
    if (total >= 85) grade = 'A';
    else if (total >= 70) grade = 'B';
    else if (total >= 55) grade = 'C';
    else if (total >= 40) grade = 'D';
    
    const gradeElement = document.getElementById('grade');
    if (gradeElement) {
        gradeElement.textContent = grade;
        
        // Update grade color
        gradeElement.className = 'mb-0';
        if (grade === 'A') gradeElement.classList.add('text-success');
        else if (grade === 'B') gradeElement.classList.add('text-info');
        else if (grade === 'C') gradeElement.classList.add('text-warning');
        else gradeElement.classList.add('text-danger');
    }
}

function deleteEvaluation(evaluationId) {
    Swal.fire({
        title: 'Delete Evaluation',
        text: 'Are you sure you want to delete this evaluation? This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Create form and submit
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="delete_evaluation" value="1">
                <input type="hidden" name="evaluation_id" value="${evaluationId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function exportEvaluations() {
    const params = new URLSearchParams({
        student: '<?php echo $filterStudent; ?>',
        type: '<?php echo $filterType; ?>',
        grade: '<?php echo $filterGrade; ?>'
    });
    
    window.location.href = '../api/evaluation.php?action=export&' + params;
}

// Form validation
document.getElementById('evaluationForm')?.addEventListener('submit', function(e) {
    const totalScore = parseInt(document.getElementById('total_score')?.textContent || '0');
    
    if (totalScore === 0) {
        e.preventDefault();
        Swal.fire({
            title: 'Invalid Score',
            text: 'Please adjust the scores before submitting.',
            icon: 'warning'
        });
    }
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 's') {
        e.preventDefault();
        document.getElementById('evaluationForm')?.submit();
    }
});

// Auto-dismiss alerts after 5 seconds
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

<?php include '../includes/footer.php'; ?>