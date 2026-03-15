<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/session.php';

// Check if user is student
if ($_SESSION['user_type'] != 'student') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = "Reports";
$studentInfo = getStudentByUserId($pdo, $_SESSION['user_id']);
$studentId = $studentInfo['student_id'];

// Get attachment progress
$progress = getAttachmentProgress($pdo, $studentId);

// Get attendance statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_days,
    SUM(hours_worked) as total_hours,
    AVG(hours_worked) as avg_hours,
    MIN(date) as start_date,
    MAX(date) as end_date
    FROM attendance 
    WHERE student_id = ? AND check_out IS NOT NULL");
$stmt->execute([$studentId]);
$attendanceStats = $stmt->fetch();

// Get evaluation statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_evaluations,
    AVG(total_score) as avg_score,
    MAX(total_score) as max_score,
    MIN(total_score) as min_score
    FROM evaluations 
    WHERE student_id = ?");
$stmt->execute([$studentId]);
$evalStats = $stmt->fetch();

// Get latest evaluations
$stmt = $pdo->prepare("SELECT e.*, u.first_name, u.last_name 
    FROM evaluations e
    JOIN supervisors s ON e.supervisor_id = s.supervisor_id
    JOIN users u ON s.user_id = u.user_id
    WHERE e.student_id = ?
    ORDER BY e.evaluation_date DESC
    LIMIT 5");
$stmt->execute([$studentId]);
$evaluations = $stmt->fetchAll();

// Get document statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_documents,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_docs,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_docs
    FROM documents 
    WHERE student_id = ?");
$stmt->execute([$studentId]);
$docStats = $stmt->fetch();

// Get weekly attendance data for chart
$stmt = $pdo->prepare("SELECT 
    DATE_FORMAT(date, '%Y-%u') as week,
    SUM(hours_worked) as total_hours
    FROM attendance 
    WHERE student_id = ? AND check_out IS NOT NULL
    GROUP BY DATE_FORMAT(date, '%Y-%u')
    ORDER BY week DESC
    LIMIT 8");
$stmt->execute([$studentId]);
$weeklyData = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="page-header">
    <h1>Reports & Analytics</h1>
    <p>View your attachment progress and performance reports</p>
</div>

<!-- Progress Overview -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">Attachment Progress Overview</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <?php
            $progressItems = [
                'Application' => $progress['application'],
                'Documents' => $progress['documents'],
                'Attendance' => $progress['attendance'],
                'Evaluations' => $progress['evaluations']
            ];
            
            foreach ($progressItems as $label => $value):
            ?>
                <div class="col-md-3 mb-3">
                    <div class="progress-item">
                        <h6><?php echo $label; ?></h6>
                        <div class="progress mb-2">
                            <div class="progress-bar" role="progressbar" 
                                 style="width: <?php echo $value; ?>%" 
                                 aria-valuenow="<?php echo $value; ?>" 
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span><?php echo round($value); ?>%</span>
                            <?php if ($value == 100): ?>
                                <span class="text-success"><i class="fas fa-check-circle"></i> Complete</span>
                            <?php else: ?>
                                <span class="text-warning"><i class="fas fa-clock"></i> In Progress</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <div class="overall-progress">
                <h4>Overall Completion</h4>
                <div class="progress-circle-lg" data-progress="<?php echo $progress['completion']; ?>">
                    <div class="progress-circle-value"><?php echo round($progress['completion']); ?>%</div>
                </div>
                <p class="mt-3">
                    <?php if ($progress['completion'] == 100): ?>
                        <span class="badge bg-success">Attachment Completed</span>
                    <?php elseif ($progress['completion'] >= 75): ?>
                        <span class="badge bg-primary">Almost Complete</span>
                    <?php elseif ($progress['completion'] >= 50): ?>
                        <span class="badge bg-info">Good Progress</span>
                    <?php elseif ($progress['completion'] >= 25): ?>
                        <span class="badge bg-warning">In Progress</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Just Started</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Statistics Cards -->
    <div class="col-md-3 mb-4">
        <div class="card stat-card">
            <div class="card-body">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-clock"></i>
                </div>
                <h3><?php echo number_format($attendanceStats['total_hours'] ?? 0, 1); ?></h3>
                <p>Total Hours</p>
                <small class="text-muted">
                    <?php echo $attendanceStats['total_days'] ?? 0; ?> days attended
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card stat-card">
            <div class="card-body">
                <div class="stat-icon bg-success">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3><?php echo number_format($evalStats['avg_score'] ?? 0, 1); ?></h3>
                <p>Avg Score</p>
                <small class="text-muted">
                    <?php echo $evalStats['total_evaluations'] ?? 0; ?> evaluations
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card stat-card">
            <div class="card-body">
                <div class="stat-icon bg-info">
                    <i class="fas fa-file-alt"></i>
                </div>
                <h3><?php echo $docStats['approved_docs'] ?? 0; ?>/<?php echo $docStats['total_documents'] ?? 0; ?></h3>
                <p>Documents</p>
                <small class="text-muted">
                    <?php echo $docStats['pending_docs'] ?? 0; ?> pending review
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card stat-card">
            <div class="card-body">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <h3>
                    <?php 
                    if ($attendanceStats['start_date'] && $attendanceStats['end_date']) {
                        $start = new DateTime($attendanceStats['start_date']);
                        $end = new DateTime($attendanceStats['end_date']);
                        echo $start->diff($end)->days + 1;
                    } else {
                        echo '0';
                    }
                    ?>
                </h3>
                <p>Days Tracked</p>
                <small class="text-muted">
                    <?php echo $attendanceStats['start_date'] ? date('M d', strtotime($attendanceStats['start_date'])) : 'Not started'; ?> - 
                    <?php echo $attendanceStats['end_date'] ? date('M d', strtotime($attendanceStats['end_date'])) : 'Present'; ?>
                </small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Weekly Hours Chart -->
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Weekly Hours Trend</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 300px;">
                    <canvas id="weeklyChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Evaluation Scores -->
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Evaluation Performance</h5>
            </div>
            <div class="card-body">
                <?php if (empty($evaluations)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-clipboard-check fa-2x text-muted mb-3"></i>
                        <h6>No evaluations yet</h6>
                        <p class="text-muted">Your supervisor will evaluate your performance</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($evaluations as $eval): ?>
                        <div class="evaluation-item mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo ucfirst($eval['evaluation_type']); ?> Evaluation</h6>
                                    <small class="text-muted">
                                        By <?php echo $eval['first_name'] . ' ' . $eval['last_name']; ?> • 
                                        <?php echo date('M d, Y', strtotime($eval['evaluation_date'])); ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <div class="score-display">
                                        <span class="badge bg-<?php 
                                            echo $eval['total_score'] >= 85 ? 'success' : 
                                                 ($eval['total_score'] >= 70 ? 'primary' : 
                                                 ($eval['total_score'] >= 55 ? 'warning' : 'danger'));
                                        ?>">
                                            <?php echo $eval['total_score']; ?>%
                                        </span>
                                    </div>
                                    <small class="d-block">Grade: <?php echo $eval['grade']; ?></small>
                                </div>
                            </div>
                            <div class="mt-2">
                                <a href="evaluation-view.php?id=<?php echo $eval['evaluation_id']; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                        <hr class="my-2">
                    <?php endforeach; ?>
                    
                    <div class="text-center mt-3">
                        <a href="evaluations.php" class="btn btn-outline-primary btn-sm">
                            View All Evaluations
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Statistics -->
<div class="row">
    <!-- Attendance Details -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Attendance Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="stat-detail">
                            <h6>Average Daily Hours</h6>
                            <h3 class="text-primary"><?php echo number_format($attendanceStats['avg_hours'] ?? 0, 2); ?></h3>
                            <p class="text-muted">Per working day</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stat-detail">
                            <h6>Target Progress</h6>
                            <?php
                            $minHours = getSetting($pdo, 'min_attendance_hours', 160);
                            $currentHours = $attendanceStats['total_hours'] ?? 0;
                            $progress = $minHours > 0 ? min(($currentHours / $minHours) * 100, 100) : 0;
                            ?>
                            <h3 class="text-success"><?php echo round($progress); ?>%</h3>
                            <p class="text-muted">
                                <?php echo number_format($currentHours, 1); ?> / <?php echo $minHours; ?> hours
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <h6>Attendance Pattern</h6>
                    <div class="attendance-pattern">
                        <?php
                        // Get attendance by day of week
                        $stmt = $pdo->prepare("SELECT 
                            DAYNAME(date) as day_name,
                            AVG(hours_worked) as avg_hours
                            FROM attendance 
                            WHERE student_id = ? AND check_out IS NOT NULL
                            GROUP BY DAYOFWEEK(date)
                            ORDER BY DAYOFWEEK(date)");
                        $stmt->execute([$studentId]);
                        $dayStats = $stmt->fetchAll();
                        
                        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                        $dayData = array_fill_keys($days, 0);
                        
                        foreach ($dayStats as $stat) {
                            $dayData[$stat['day_name']] = $stat['avg_hours'];
                        }
                        ?>
                        
                        <?php foreach ($dayData as $day => $hours): ?>
                            <div class="day-stat mb-2">
                                <div class="d-flex justify-content-between">
                                    <span><?php echo $day; ?></span>
                                    <span><?php echo number_format($hours, 2); ?> hrs</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?php echo min($hours * 10, 100); ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Document Status -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Document Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <div class="doc-stat approved">
                            <h3><?php echo $docStats['approved_docs'] ?? 0; ?></h3>
                            <p>Approved</p>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="doc-stat pending">
                            <h3><?php echo $docStats['pending_docs'] ?? 0; ?></h3>
                            <p>Pending</p>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="doc-stat total">
                            <h3><?php echo $docStats['total_documents'] ?? 0; ?></h3>
                            <p>Total</p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <h6>Required Documents Status</h6>
                    <?php
                    $requiredDocs = ['application_letter', 'cv', 'insurance', 'logbook', 'report'];
                    $stmt = $pdo->prepare("SELECT document_type, status FROM documents 
                        WHERE student_id = ? AND document_type IN ('" . implode("','", $requiredDocs) . "')");
                    $stmt->execute([$studentId]);
                    $requiredDocStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                    ?>
                    
                    <div class="required-docs-status">
                        <?php 
                        $docNames = [
                            'application_letter' => 'Application Letter',
                            'cv' => 'Curriculum Vitae',
                            'insurance' => 'Insurance Certificate',
                            'logbook' => 'Logbook',
                            'report' => 'Final Report'
                        ];
                        
                        foreach ($requiredDocs as $doc): 
                        ?>
                            <div class="doc-status-item">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span><?php echo $docNames[$doc]; ?></span>
                                    <?php if (isset($requiredDocStatus[$doc])): ?>
                                        <span class="badge bg-<?php 
                                            echo $requiredDocStatus[$doc] == 'approved' ? 'success' : 
                                                 ($requiredDocStatus[$doc] == 'rejected' ? 'danger' : 'warning');
                                        ?>">
                                            <?php echo ucfirst($requiredDocStatus[$doc]); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Not Submitted</span>
                                    <?php endif; ?>
                                </div>
                                <div class="progress" style="height: 4px;">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?php echo isset($requiredDocStatus[$doc]) && $requiredDocStatus[$doc] == 'approved' ? 100 : 0; ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Report Actions -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Generate Reports</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="report-action-card text-center">
                    <div class="report-icon">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <h5>Attendance Report</h5>
                    <p class="text-muted">Generate detailed attendance report</p>
                    <button class="btn btn-primary" onclick="generateReport('attendance')">
                        <i class="fas fa-download"></i> Generate PDF
                    </button>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="report-action-card text-center">
                    <div class="report-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h5>Performance Report</h5>
                    <p class="text-muted">View evaluation and progress report</p>
                    <a href="performance-report.php" class="btn btn-info">
                        <i class="fas fa-chart-line"></i> View Report
                    </a>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="report-action-card text-center">
                    <div class="report-icon">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <h5>Completion Certificate</h5>
                    <p class="text-muted">Generate completion certificate</p>
                    <button class="btn btn-success" onclick="generateCertificate()">
                        <i class="fas fa-certificate"></i> Generate
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .stat-card {
        text-align: center;
        padding: 20px;
    }
    
    .stat-card .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        color: white;
        font-size: 1.5rem;
    }
    
    .stat-card h3 {
        margin: 0;
        font-size: 2rem;
        font-weight: bold;
    }
    
    .stat-card p {
        margin: 0;
        color: #6c757d;
    }
    
    .progress-item {
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
    }
    
    .overall-progress {
        padding: 20px;
    }
    
    .progress-circle-lg {
        position: relative;
        width: 150px;
        height: 150px;
        margin: 0 auto;
    }
    
    .progress-circle-lg::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: conic-gradient(#28a745 calc(var(--progress) * 1%), #e9ecef 0%);
    }
    
    .progress-circle-value {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 2rem;
        font-weight: bold;
        color: #343a40;
    }
    
    .evaluation-item {
        padding: 10px;
        background: #f8f9fa;
        border-radius: 5px;
    }
    
    .stat-detail {
        text-align: center;
        padding: 15px;
    }
    
    .attendance-pattern {
        max-height: 200px;
        overflow-y: auto;
    }
    
    .doc-stat {
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 10px;
    }
    
    .doc-stat.approved {
        background: #d1e7dd;
        color: #0f5132;
    }
    
    .doc-stat.pending {
        background: #fff3cd;
        color: #856404;
    }
    
    .doc-stat.total {
        background: #cfe2ff;
        color: #084298;
    }
    
    .doc-status-item {
        margin-bottom: 10px;
    }
    
    .report-action-card {
        padding: 30px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        transition: transform 0.3s;
    }
    
    .report-action-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .report-icon {
        font-size: 3rem;
        color: #007bff;
        margin-bottom: 15px;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Set overall progress circle
        const progressCircle = document.querySelector('.progress-circle-lg');
        if (progressCircle) {
            const progress = progressCircle.getAttribute('data-progress');
            progressCircle.style.setProperty('--progress', progress);
        }
        
        // Initialize weekly chart
        const ctx = document.getElementById('weeklyChart').getContext('2d');
        const weeklyData = <?php echo json_encode(array_reverse($weeklyData)); ?>;
        
        const labels = weeklyData.map(item => {
            const [year, week] = item.week.split('-');
            return `Week ${week}, ${year}`;
        });
        
        const data = weeklyData.map(item => item.total_hours);
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Hours Worked',
                    data: data,
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    borderColor: '#007bff',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Hours'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Week'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    });
    
    function generateReport(type) {
        showLoading('Generating report...');
        
        // Simulate report generation
        setTimeout(() => {
            hideLoading();
            showAlert('Success', 'Report generated successfully. Download will start shortly.', 'success');
            
            // In production, this would trigger actual report generation
            // window.location.href = 'generate-report.php?type=' + type;
        }, 2000);
    }
    
    function generateCertificate() {
        if (<?php echo $progress['completion']; ?> < 100) {
            showAlert('Incomplete', 'You need to complete all attachment requirements to generate certificate.', 'warning');
            return;
        }
        
        showLoading('Generating certificate...');
        
        // Simulate certificate generation
        setTimeout(() => {
            hideLoading();
            showAlert('Success', 'Certificate generated successfully.', 'success');
            
            // In production, this would generate the certificate
            // window.location.href = 'generate-certificate.php';
        }, 2000);
    }
</script>

<?php include '../includes/footer.php'; ?>