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
$pageTitle = "Reports";
$breadcrumb = [
    '<a href="index.php">Dashboard</a>',
    'Reports'
];

// Get all students for this supervisor
$stmt = $pdo->prepare("
    SELECT s.student_id, u.first_name, u.last_name, s.student_number
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    WHERE s.supervisor_id = ?
    ORDER BY u.first_name
");
$stmt->execute([$supervisorInfo['supervisor_id']]);
$students = $stmt->fetchAll();

// Handle report generation
$reportType = isset($_GET['type']) ? $_GET['type'] : 'overview';
$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-t');
$format = isset($_GET['format']) ? $_GET['format'] : 'html';

// Generate report data based on type
$reportData = [];
$reportTitle = '';

switch ($reportType) {
    case 'overview':
        $reportTitle = 'Student Overview Report';
        // Get all students with summary
        foreach ($students as $student) {
            $progress = getAttachmentProgress($pdo, $student['student_id']);
            
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(DISTINCT a.date) as attendance_days,
                    SUM(a.hours_worked) as total_hours,
                    COUNT(DISTINCT e.evaluation_id) as evaluations_count,
                    COUNT(DISTINCT d.document_id) as documents_count
                FROM students s
                LEFT JOIN attendance a ON s.student_id = a.student_id
                LEFT JOIN evaluations e ON s.student_id = e.student_id
                LEFT JOIN documents d ON s.student_id = d.student_id
                WHERE s.student_id = ?
            ");
            $stmt->execute([$student['student_id']]);
            $stats = $stmt->fetch();
            
            $reportData[] = [
                'name' => $student['first_name'] . ' ' . $student['last_name'],
                'student_number' => $student['student_number'],
                'attendance_days' => $stats['attendance_days'] ?? 0,
                'total_hours' => round($stats['total_hours'] ?? 0, 1),
                'evaluations' => $stats['evaluations_count'] ?? 0,
                'documents' => $stats['documents_count'] ?? 0,
                'progress' => $progress['completion']
            ];
        }
        break;
        
    case 'attendance':
        $reportTitle = 'Attendance Report';
        $reportData = [];
        
        $sql = "
            SELECT 
                a.*,
                u.first_name,
                u.last_name,
                s.student_number
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
        ";
        $params = [$supervisorInfo['supervisor_id']];
        
        if ($studentId > 0) {
            $sql .= " AND a.student_id = ?";
            $params[] = $studentId;
        }
        
        $sql .= " AND a.date BETWEEN ? AND ?";
        $params[] = $dateFrom;
        $params[] = $dateTo;
        
        $sql .= " ORDER BY a.date DESC, u.first_name";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reportData = $stmt->fetchAll();
        break;
        
    case 'evaluation':
        $reportTitle = 'Evaluation Report';
        $reportData = [];
        
        $sql = "
            SELECT 
                e.*,
                u.first_name,
                u.last_name,
                s.student_number
            FROM evaluations e
            JOIN students s ON e.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE e.supervisor_id = ?
        ";
        $params = [$supervisorInfo['supervisor_id']];
        
        if ($studentId > 0) {
            $sql .= " AND e.student_id = ?";
            $params[] = $studentId;
        }
        
        if ($dateFrom && $dateTo) {
            $sql .= " AND e.evaluation_date BETWEEN ? AND ?";
            $params[] = $dateFrom;
            $params[] = $dateTo;
        }
        
        $sql .= " ORDER BY e.evaluation_date DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reportData = $stmt->fetchAll();
        break;
        
    case 'document':
        $reportTitle = 'Document Status Report';
        $reportData = [];
        
        $sql = "
            SELECT 
                d.*,
                u.first_name,
                u.last_name,
                s.student_number
            FROM documents d
            JOIN students s ON d.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
        ";
        $params = [$supervisorInfo['supervisor_id']];
        
        if ($studentId > 0) {
            $sql .= " AND d.student_id = ?";
            $params[] = $studentId;
        }
        
        $sql .= " ORDER BY d.uploaded_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reportData = $stmt->fetchAll();
        break;
        
    case 'progress':
        $reportTitle = 'Student Progress Report';
        $reportData = [];
        
        foreach ($students as $student) {
            $progress = getAttachmentProgress($pdo, $student['student_id']);
            
            $stmt = $pdo->prepare("
                SELECT 
                    s.attachment_status,
                    s.start_date,
                    s.end_date,
                    (SELECT AVG(total_score) FROM evaluations WHERE student_id = s.student_id) as avg_score
                FROM students s
                WHERE s.student_id = ?
            ");
            $stmt->execute([$student['student_id']]);
            $studentInfo = $stmt->fetch();
            
            $reportData[] = [
                'name' => $student['first_name'] . ' ' . $student['last_name'],
                'student_number' => $student['student_number'],
                'status' => $studentInfo['attachment_status'],
                'start_date' => $studentInfo['start_date'],
                'end_date' => $studentInfo['end_date'],
                'progress' => $progress,
                'avg_score' => round($studentInfo['avg_score'] ?? 0, 1)
            ];
        }
        break;
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-chart-bar me-2 text-success"></i>
            Reports
        </h1>
        <div>
            <?php if ($reportType != 'overview'): ?>
                <button class="btn btn-primary" onclick="exportReport('pdf')">
                    <i class="fas fa-file-pdf me-1"></i> Export PDF
                </button>
                <button class="btn btn-success" onclick="exportReport('excel')">
                    <i class="fas fa-file-excel me-1"></i> Export Excel
                </button>
            <?php endif; ?>
            <button class="btn btn-secondary" onclick="window.print()">
                <i class="fas fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <!-- Report Filters -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Report Filters</h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Report Type</label>
                    <select name="type" class="form-select">
                        <option value="overview" <?php echo $reportType == 'overview' ? 'selected' : ''; ?>>Overview Report</option>
                        <option value="attendance" <?php echo $reportType == 'attendance' ? 'selected' : ''; ?>>Attendance Report</option>
                        <option value="evaluation" <?php echo $reportType == 'evaluation' ? 'selected' : ''; ?>>Evaluation Report</option>
                        <option value="document" <?php echo $reportType == 'document' ? 'selected' : ''; ?>>Document Status Report</option>
                        <option value="progress" <?php echo $reportType == 'progress' ? 'selected' : ''; ?>>Progress Report</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Student</label>
                    <select name="student_id" class="form-select">
                        <option value="0">All Students</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['student_id']; ?>" <?php echo $studentId == $student['student_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo $dateFrom; ?>">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo $dateTo; ?>">
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-sync-alt me-1"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Content -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary"><?php echo $reportTitle; ?></h6>
            <span class="text-muted">Generated: <?php echo date('F j, Y g:i A'); ?></span>
        </div>
        <div class="card-body">
            <?php if ($reportType == 'overview'): ?>
                <!-- Overview Report -->
                <?php if (empty($reportData)): ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No data available for this report.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Student ID</th>
                                    <th>Attendance Days</th>
                                    <th>Total Hours</th>
                                    <th>Evaluations</th>
                                    <th>Documents</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['student_number']); ?></td>
                                        <td><?php echo $row['attendance_days']; ?></td>
                                        <td><?php echo $row['total_hours']; ?></td>
                                        <td><?php echo $row['evaluations']; ?></td>
                                        <td><?php echo $row['documents']; ?></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-success" style="width: <?php echo $row['progress']; ?>%">
                                                    <?php echo $row['progress']; ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-info">
                                    <th colspan="2">Totals</th>
                                    <th><?php echo array_sum(array_column($reportData, 'attendance_days')); ?></th>
                                    <th><?php echo array_sum(array_column($reportData, 'total_hours')); ?></th>
                                    <th><?php echo array_sum(array_column($reportData, 'evaluations')); ?></th>
                                    <th><?php echo array_sum(array_column($reportData, 'documents')); ?></th>
                                    <th>
                                        <?php 
                                        $avgProgress = array_sum(array_column($reportData, 'progress')) / count($reportData);
                                        echo round($avgProgress, 1) . '%';
                                        ?>
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>

            <?php elseif ($reportType == 'attendance'): ?>
                <!-- Attendance Report -->
                <?php if (empty($reportData)): ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No attendance records found for the selected criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Student</th>
                                    <th>Student ID</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Hours</th>
                                    <th>Status</th>
                                    <th>Task</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y', strtotime($row['date'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['student_number']); ?></td>
                                        <td><?php echo date('g:i A', strtotime($row['check_in'])); ?></td>
                                        <td><?php echo $row['check_out'] ? date('g:i A', strtotime($row['check_out'])) : '-'; ?></td>
                                        <td><?php echo $row['hours_worked']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $row['supervisor_verification'] == 'verified' ? 'success' : 
                                                    ($row['supervisor_verification'] == 'pending' ? 'warning' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($row['supervisor_verification']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars(substr($row['task_description'], 0, 50)) . '...'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            <?php elseif ($reportType == 'evaluation'): ?>
                <!-- Evaluation Report -->
                <?php if (empty($reportData)): ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No evaluation records found for the selected criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Student</th>
                                    <th>Student ID</th>
                                    <th>Type</th>
                                    <th>Score</th>
                                    <th>Grade</th>
                                    <th>Comments</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y', strtotime($row['evaluation_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['student_number']); ?></td>
                                        <td><?php echo ucfirst($row['evaluation_type']); ?></td>
                                        <td><?php echo $row['total_score']; ?>%</td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $row['grade'] == 'A' ? 'success' : 
                                                    ($row['grade'] == 'B' ? 'info' : 
                                                    ($row['grade'] == 'C' ? 'warning' : 'danger')); 
                                            ?>">
                                                <?php echo $row['grade']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars(substr($row['comments'] ?? '', 0, 50)) . '...'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            <?php elseif ($reportType == 'document'): ?>
                <!-- Document Report -->
                <?php if (empty($reportData)): ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No documents found for the selected criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Uploaded</th>
                                    <th>Student</th>
                                    <th>Student ID</th>
                                    <th>Document Type</th>
                                    <th>Document Name</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y', strtotime($row['uploaded_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['student_number']); ?></td>
                                        <td><?php echo ucfirst($row['document_type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['document_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $row['status'] == 'approved' ? 'success' : 
                                                    ($row['status'] == 'pending' ? 'warning' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            <?php elseif ($reportType == 'progress'): ?>
                <!-- Progress Report -->
                <?php if (empty($reportData)): ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No progress data available.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reportData as $student): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="m-0">
                                    <?php echo htmlspecialchars($student['name']); ?> 
                                    <small class="text-muted">(<?php echo htmlspecialchars($student['student_number']); ?>)</small>
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Status:</strong> 
                                            <span class="badge bg-<?php 
                                                echo $student['status'] == 'ongoing' ? 'success' : 
                                                    ($student['status'] == 'approved' ? 'primary' : 
                                                    ($student['status'] == 'completed' ? 'secondary' : 'warning')); 
                                            ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $student['status'])); ?>
                                            </span>
                                        </p>
                                        <p><strong>Start Date:</strong> <?php echo $student['start_date'] ? date('M j, Y', strtotime($student['start_date'])) : 'Not started'; ?></p>
                                        <p><strong>End Date:</strong> <?php echo $student['end_date'] ? date('M j, Y', strtotime($student['end_date'])) : 'Not set'; ?></p>
                                        <p><strong>Average Score:</strong> <?php echo $student['avg_score']; ?>%</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Progress Breakdown:</h6>
                                        <div class="mb-2">
                                            <small>Application: <?php echo $student['progress']['application']; ?>%</small>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar bg-primary" style="width: <?php echo $student['progress']['application']; ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <small>Documents: <?php echo $student['progress']['documents']; ?>%</small>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar bg-info" style="width: <?php echo $student['progress']['documents']; ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <small>Attendance: <?php echo $student['progress']['attendance']; ?>%</small>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar bg-warning" style="width: <?php echo $student['progress']['attendance']; ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <small>Evaluations: <?php echo $student['progress']['evaluations']; ?>%</small>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar bg-danger" style="width: <?php echo $student['progress']['evaluations']; ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function exportReport(format) {
    const type = document.querySelector('select[name="type"]').value;
    const studentId = document.querySelector('select[name="student_id"]').value;
    const dateFrom = document.querySelector('input[name="date_from"]').value;
    const dateTo = document.querySelector('input[name="date_to"]').value;
    
    const params = new URLSearchParams({
        type: type,
        student_id: studentId,
        date_from: dateFrom,
        date_to: dateTo,
        format: format
    });
    
    window.location.href = '../api/export.php?action=report&' + params;
}
</script>

<?php include '../includes/footer.php'; ?>