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

$currentUser = getCurrentUser($pdo);
$studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
$studentId = $studentInfo['student_id'];

// Get all evaluations for this student - FIXED: Added proper joins
$stmt = $pdo->prepare("
    SELECT e.*, 
           u.first_name as supervisor_first, 
           u.last_name as supervisor_last,
           u.email as supervisor_email,
           u.department as supervisor_department,
           sup.designation as supervisor_designation
    FROM evaluations e
    JOIN supervisors sup ON e.supervisor_id = sup.supervisor_id
    JOIN users u ON sup.user_id = u.user_id
    WHERE e.student_id = ?
    ORDER BY e.evaluation_date DESC
");
$stmt->execute([$studentId]);
$evaluations = $stmt->fetchAll();

// Get evaluation statistics
$totalEvals = count($evaluations);
$avgScore = 0;
$gradeCount = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

foreach ($evaluations as $eval) {
    $avgScore += $eval['total_score'];
    $gradeCount[$eval['grade']] = ($gradeCount[$eval['grade']] ?? 0) + 1;
}
$avgScore = $totalEvals > 0 ? round($avgScore / $totalEvals, 1) : 0;

$pageTitle = "My Evaluations";
include '../includes/header.php';
?>

<div class="container-fluid px-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1" style="color: var(--primary-color);">
                <i class="fas fa-star me-2" style="color: var(--accent-color);"></i>
                My Evaluations
            </h2>
            <p class="text-muted mb-0">View your performance evaluations from your supervisor</p>
        </div>
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-4 col-md-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #2c3e50, #34495e);">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number mb-0"><?php echo $totalEvals; ?></h5>
                            <p class="stat-label mb-0">Total Evaluations</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-4 col-md-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number mb-0"><?php echo $avgScore; ?>%</h5>
                            <p class="stat-label mb-0">Average Score</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-4 col-md-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #27ae60, #2ecc71);">
                            <i class="fas fa-award"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number mb-0"><?php echo $gradeCount['A']; ?></h5>
                            <p class="stat-label mb-0">A Grades</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($evaluations)): ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-star fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No Evaluations Yet</h5>
                <p class="text-muted">Your supervisor hasn't submitted any evaluations for you yet.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($evaluations as $eval): ?>
                <div class="col-lg-6 mb-4">
                    <div class="card h-100 evaluation-card">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                <?php echo ucfirst($eval['evaluation_type']); ?> Evaluation
                            </h5>
                            <span class="grade-badge grade-<?php echo strtolower($eval['grade']); ?>">
                                Grade: <?php echo $eval['grade']; ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Evaluation Date:</strong></p>
                                    <p class="text-muted"><?php echo date('F j, Y', strtotime($eval['evaluation_date'])); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Supervisor:</strong></p>
                                    <p class="text-muted">
                                        <?php echo htmlspecialchars($eval['supervisor_first'] . ' ' . $eval['supervisor_last']); ?>
                                        <?php if (!empty($eval['supervisor_designation'])): ?>
                                            <br><small><?php echo htmlspecialchars($eval['supervisor_designation']); ?></small>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-12">
                                    <p class="mb-2"><strong>Overall Score: <?php echo $eval['total_score']; ?>%</strong></p>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar score-bar-<?php echo strtolower($eval['grade']); ?>" 
                                             style="width: <?php echo $eval['total_score']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="criteria-item">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Technical Skills</small>
                                            <small class="fw-bold"><?php echo $eval['technical_skills']; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $eval['technical_skills']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="criteria-item">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Communication</small>
                                            <small class="fw-bold"><?php echo $eval['communication_skills']; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $eval['communication_skills']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="criteria-item">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Professionalism</small>
                                            <small class="fw-bold"><?php echo $eval['professionalism']; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $eval['professionalism']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="criteria-item">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Initiative</small>
                                            <small class="fw-bold"><?php echo $eval['initiative']; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $eval['initiative']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="criteria-item">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Teamwork</small>
                                            <small class="fw-bold"><?php echo $eval['teamwork']; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $eval['teamwork']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="criteria-item">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Problem Solving</small>
                                            <small class="fw-bold"><?php echo $eval['problem_solving']; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $eval['problem_solving']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="criteria-item">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="text-muted">Punctuality</small>
                                            <small class="fw-bold"><?php echo $eval['punctuality']; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $eval['punctuality']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($eval['strengths'])): ?>
                                <div class="feedback-section mt-3">
                                    <p class="mb-1"><strong>Strengths:</strong></p>
                                    <div class="feedback-content">
                                        <?php echo nl2br(htmlspecialchars($eval['strengths'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($eval['areas_for_improvement'])): ?>
                                <div class="feedback-section mt-3">
                                    <p class="mb-1"><strong>Areas for Improvement:</strong></p>
                                    <div class="feedback-content">
                                        <?php echo nl2br(htmlspecialchars($eval['areas_for_improvement'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($eval['comments'])): ?>
                                <div class="feedback-section mt-3">
                                    <p class="mb-1"><strong>Comments:</strong></p>
                                    <div class="feedback-content">
                                        <?php echo nl2br(htmlspecialchars($eval['comments'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($eval['recommendations'])): ?>
                                <div class="feedback-section mt-3">
                                    <p class="mb-1"><strong>Recommendations:</strong></p>
                                    <div class="feedback-content">
                                        <?php echo nl2br(htmlspecialchars($eval['recommendations'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-3 text-end">
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    Submitted: <?php echo date('M j, Y g:i A', strtotime($eval['submitted_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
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
}

.stat-label {
    color: var(--text-secondary);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.evaluation-card {
    border: none;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
    transition: all 0.3s ease;
}

.evaluation-card:hover {
    box-shadow: var(--hover-shadow);
}

.card-header {
    border-bottom: 1px solid var(--border-color);
    background-color: white;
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

.score-bar-a {
    background: linear-gradient(90deg, #27ae60, #2ecc71);
}

.score-bar-b {
    background: linear-gradient(90deg, #3498db, #2980b9);
}

.score-bar-c {
    background: linear-gradient(90deg, #f39c12, #e67e22);
}

.score-bar-d {
    background: linear-gradient(90deg, #e74c3c, #c0392b);
}

.score-bar-f {
    background: linear-gradient(90deg, #7f8c8d, #95a5a6);
}

.progress {
    background-color: #e9ecef;
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
}

.criteria-item {
    padding: 8px;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.criteria-item:hover {
    background-color: var(--light-bg);
}

.feedback-section {
    padding: 12px;
    background-color: var(--light-bg);
    border-radius: 8px;
    border-left: 3px solid var(--accent-color);
}

.feedback-content {
    color: var(--text-secondary);
    font-size: 0.95rem;
    line-height: 1.6;
}

.btn-outline-secondary {
    color: var(--text-secondary);
    border-color: var(--border-color);
}

.btn-outline-secondary:hover {
    background-color: var(--text-secondary);
    border-color: var(--text-secondary);
    color: white;
}
</style>

<?php include '../includes/footer.php'; ?>