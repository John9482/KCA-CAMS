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

// Get current user data
$currentUser = getCurrentUser($pdo);

// Set page title
$pageTitle = "Reports & Analytics";
$breadcrumb = ['Reports'];

// Handle report generation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generate_report'])) {
        $reportType = sanitize($_POST['report_type']);
        $format = sanitize($_POST['format']);
        $startDate = sanitize($_POST['start_date']);
        $endDate = sanitize($_POST['end_date']);
        $department = sanitize($_POST['department']);
        
        // Generate report
        $reportData = generateReport($pdo, $reportType, $startDate, $endDate, $department);
        
        if ($format === 'pdf') {
            generatePDFReport($reportData, $reportType);
        } elseif ($format === 'excel') {
            generateExcelReport($reportData, $reportType);
        } else {
            // Display HTML report
            $generatedReport = $reportData;
        }
    }
}

// Get report categories
$reportCategories = getReportCategories($pdo);

// Include header
include '../includes/header.php';
?>

<div class="dashboard-content">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title mb-2">
                    <i class="fas fa-chart-bar me-2"></i><?php echo $pageTitle; ?>
                </h1>
                <p class="text-muted mb-0">Generate and manage system reports</p>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateReportModal">
                    <i class="fas fa-plus me-1"></i> Generate Report
                </button>
                <a href="#saved-reports" class="btn btn-outline-primary">
                    <i class="fas fa-save me-1"></i> Saved Reports
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="stat-number mb-0">24</h3>
                            <p class="stat-label mb-0">Reports Generated</p>
                        </div>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i> 12% this month
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="stat-number mb-0">156</h3>
                            <p class="stat-label mb-0">Active Users</p>
                        </div>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i> 8% this month
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="stat-number mb-0">89</h3>
                            <p class="stat-label mb-0">Active Attachments</p>
                        </div>
                    </div>
                    <div class="stat-trend down">
                        <i class="fas fa-arrow-down"></i> 3% this month
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-danger">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="stat-number mb-0">2,450</h3>
                            <p class="stat-label mb-0">Total Hours</p>
                        </div>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i> 15% this month
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Categories -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-folder me-2"></i>Report Categories
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <?php foreach ($reportCategories as $category): ?>
                            <div class="col-xl-3 col-lg-4 col-md-6">
                                <div class="report-category-card" 
                                     onclick="selectCategory('<?php echo $category['id']; ?>')"
                                     data-bs-toggle="modal" 
                                     data-bs-target="#generateReportModal">
                                    <div class="category-icon" style="background-color: <?php echo $category['color']; ?>">
                                        <i class="fas <?php echo $category['icon']; ?>"></i>
                                    </div>
                                    <div class="category-content">
                                        <h6><?php echo $category['name']; ?></h6>
                                        <p class="text-muted small mb-2"><?php echo $category['description']; ?></p>
                                        <div class="category-stats">
                                            <small>
                                                <i class="fas fa-file me-1"></i>
                                                <?php echo $category['count']; ?> reports available
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Templates -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-contract me-2"></i>Quick Report Templates
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Report Template</th>
                                    <th>Category</th>
                                    <th>Last Generated</th>
                                    <th>Format</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="report-icon bg-primary me-3">
                                                <i class="fas fa-users"></i>
                                            </div>
                                            <div>
                                                <strong>Student Master List</strong>
                                                <div class="text-muted small">Complete list of all students</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-primary">Student Reports</span></td>
                                    <td>Today, 10:30 AM</td>
                                    <td><span class="badge bg-secondary">PDF</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="generateQuickReport('student_master')">
                                            <i class="fas fa-play"></i> Generate
                                        </button>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="report-icon bg-success me-3">
                                                <i class="fas fa-user-tie"></i>
                                            </div>
                                            <div>
                                                <strong>Supervisor Workload</strong>
                                                <div class="text-muted small">Supervisor assignments and capacity</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-success">Supervisor Reports</span></td>
                                    <td>Yesterday, 2:45 PM</td>
                                    <td><span class="badge bg-secondary">Excel</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-success" onclick="generateQuickReport('supervisor_workload')">
                                            <i class="fas fa-play"></i> Generate
                                        </button>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="report-icon bg-warning me-3">
                                                <i class="fas fa-chart-line"></i>
                                            </div>
                                            <div>
                                                <strong>Monthly Performance</strong>
                                                <div class="text-muted small">Monthly system performance metrics</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-warning">Performance Reports</span></td>
                                    <td>Dec 15, 2024</td>
                                    <td><span class="badge bg-secondary">PDF</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-warning" onclick="generateQuickReport('monthly_performance')">
                                            <i class="fas fa-play"></i> Generate
                                        </button>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="report-icon bg-danger me-3">
                                                <i class="fas fa-file-invoice"></i>
                                            </div>
                                            <div>
                                                <strong>Attendance Summary</strong>
                                                <div class="text-muted small">Attendance statistics and trends</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-danger">Attendance Reports</span></td>
                                    <td>Dec 10, 2024</td>
                                    <td><span class="badge bg-secondary">Excel</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-danger" onclick="generateQuickReport('attendance_summary')">
                                            <i class="fas fa-play"></i> Generate
                                        </button>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="report-icon bg-info me-3">
                                                <i class="fas fa-graduation-cap"></i>
                                            </div>
                                            <div>
                                                <strong>Completion Analysis</strong>
                                                <div class="text-muted small">Attachment completion analysis</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-info">Analytical Reports</span></td>
                                    <td>Dec 5, 2024</td>
                                    <td><span class="badge bg-secondary">PDF</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-info" onclick="generateQuickReport('completion_analysis')">
                                            <i class="fas fa-play"></i> Generate
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Recently Generated Reports -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-history me-2"></i>Recent Reports
                    </h5>
                </div>
                <div class="card-body">
                    <div class="recent-reports">
                        <div class="report-item">
                            <div class="report-icon-sm bg-primary">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="report-info">
                                <h6>Student Master List</h6>
                                <small class="text-muted">Generated: Today, 10:30 AM</small>
                            </div>
                            <div class="report-actions">
                                <a href="#" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="report-item">
                            <div class="report-icon-sm bg-success">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <div class="report-info">
                                <h6>Supervisor Workload</h6>
                                <small class="text-muted">Generated: Yesterday, 2:45 PM</small>
                            </div>
                            <div class="report-actions">
                                <a href="#" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="report-item">
                            <div class="report-icon-sm bg-warning">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="report-info">
                                <h6>Monthly Performance</h6>
                                <small class="text-muted">Generated: Dec 15, 2024</small>
                            </div>
                            <div class="report-actions">
                                <a href="#" class="btn btn-sm btn-outline-warning">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="report-item">
                            <div class="report-icon-sm bg-danger">
                                <i class="fas fa-file-invoice"></i>
                            </div>
                            <div class="report-info">
                                <h6>Attendance Summary</h6>
                                <small class="text-muted">Generated: Dec 10, 2024</small>
                            </div>
                            <div class="report-actions">
                                <a href="#" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-3">
                        <a href="#saved-reports" class="btn btn-sm btn-outline-primary">View All Reports</a>
                    </div>
                </div>
            </div>
            
            <!-- Report Statistics -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Report Statistics
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="reportStatsChart" height="200"></canvas>
                    <div class="row mt-3">
                        <div class="col-6">
                            <div class="text-center">
                                <h4 class="mb-0">156</h4>
                                <small class="text-muted">Total Reports</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-center">
                                <h4 class="mb-0">24</h4>
                                <small class="text-muted">This Month</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Saved Reports Section -->
    <div class="row mt-4" id="saved-reports">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-save me-2"></i>Saved Reports
                    </h5>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-secondary active" onclick="filterReports('all')">All</button>
                        <button class="btn btn-outline-secondary" onclick="filterReports('pdf')">PDF</button>
                        <button class="btn btn-outline-secondary" onclick="filterReports('excel')">Excel</button>
                        <button class="btn btn-outline-secondary" onclick="filterReports('recent')">Recent</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="savedReportsTable">
                            <thead>
                                <tr>
                                    <th>Report Name</th>
                                    <th>Type</th>
                                    <th>Generated On</th>
                                    <th>Size</th>
                                    <th>Format</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                    <?php
                                    $reports = [
                                        ['name' => 'Student Master List', 'type' => 'student', 'format' => 'pdf'],
                                        ['name' => 'Supervisor Workload', 'type' => 'supervisor', 'format' => 'excel'],
                                        ['name' => 'Attendance Summary', 'type' => 'attendance', 'format' => 'pdf'],
                                        ['name' => 'Performance Analytics', 'type' => 'analytics', 'format' => 'excel'],
                                        ['name' => 'Department Report', 'type' => 'department', 'format' => 'pdf']
                                    ];
                                    $report = $reports[array_rand($reports)];
                                    $date = date('Y-m-d', strtotime("-{$i} days"));
                                    $size = rand(500, 5000) . ' KB';
                                    ?>
                                    <tr data-format="<?php echo $report['format']; ?>">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="report-icon-sm bg-<?php echo getReportColor($report['type']); ?> me-3">
                                                    <i class="fas <?php echo getReportIcon($report['type']); ?>"></i>
                                                </div>
                                                <div>
                                                    <strong><?php echo $report['name']; ?></strong>
                                                    <div class="text-muted small">Generated by <?php echo $currentUser['first_name']; ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo getReportColor($report['type']); ?>">
                                                <?php echo ucfirst($report['type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($date)); ?></td>
                                        <td><?php echo $size; ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo strtoupper($report['format']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="downloadReport(<?php echo $i; ?>)">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <button class="btn btn-outline-secondary" onclick="previewReport(<?php echo $i; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-outline-danger" onclick="deleteReport(<?php echo $i; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div>
                            <small class="text-muted">Showing 1-10 of 156 reports</small>
                        </div>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Previous</a>
                                </li>
                                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                <li class="page-item"><a class="page-link" href="#">2</a></li>
                                <li class="page-item"><a class="page-link" href="#">3</a></li>
                                <li class="page-item">
                                    <a class="page-link" href="#">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Report Modal -->
<div class="modal fade" id="generateReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="" id="reportForm">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>Generate New Report
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Report Type</label>
                                <select class="form-select" name="report_type" id="reportType" required>
                                    <option value="">-- Select Report Type --</option>
                                    <option value="student_master">Student Master List</option>
                                    <option value="supervisor_workload">Supervisor Workload</option>
                                    <option value="attendance_summary">Attendance Summary</option>
                                    <option value="performance_analytics">Performance Analytics</option>
                                    <option value="completion_analysis">Completion Analysis</option>
                                    <option value="department_report">Department Report</option>
                                    <option value="custom_report">Custom Report</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Output Format</label>
                                <div class="row g-2">
                                    <div class="col-4">
                                        <div class="format-option active" data-format="pdf" onclick="selectFormat('pdf')">
                                            <i class="fas fa-file-pdf fa-2x text-danger"></i>
                                            <span>PDF</span>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="format-option" data-format="excel" onclick="selectFormat('excel')">
                                            <i class="fas fa-file-excel fa-2x text-success"></i>
                                            <span>Excel</span>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="format-option" data-format="html" onclick="selectFormat('html')">
                                            <i class="fas fa-file-code fa-2x text-primary"></i>
                                            <span>HTML</span>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="format" id="reportFormat" value="pdf" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date Range</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="date" class="form-control" name="start_date" 
                                               value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
                                    </div>
                                    <div class="col-6">
                                        <input type="date" class="form-control" name="end_date" 
                                               value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Department (Optional)</label>
                                <select class="form-select" name="department">
                                    <option value="all">All Departments</option>
                                    <option value="Computer Science">Computer Science</option>
                                    <option value="Business Administration">Business Administration</option>
                                    <option value="Engineering">Engineering</option>
                                    <option value="Health Sciences">Health Sciences</option>
                                    <option value="Education">Education</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Report Options</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_charts" id="includeCharts" checked>
                                    <label class="form-check-label" for="includeCharts">
                                        Include charts and graphs
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_summary" id="includeSummary" checked>
                                    <label class="form-check-label" for="includeSummary">
                                        Include executive summary
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="save_report" id="saveReport" checked>
                                    <label class="form-check-label" for="saveReport">
                                        Save report for future use
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Report Description (Optional)</label>
                        <textarea class="form-control" name="description" rows="2" 
                                  placeholder="Add a description for this report..."></textarea>
                    </div>
                    
                    <div id="customFields" style="display: none;">
                        <hr>
                        <h6>Custom Report Options</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Select Data Fields</label>
                                    <select class="form-select" multiple size="5">
                                        <option selected>Student Name</option>
                                        <option selected>Student Number</option>
                                        <option selected>Course</option>
                                        <option>Department</option>
                                        <option>Supervisor</option>
                                        <option>Attachment Status</option>
                                        <option>Evaluation Score</option>
                                        <option>Attendance Hours</option>
                                        <option>Start Date</option>
                                        <option>End Date</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select">
                                        <option>Student Name (A-Z)</option>
                                        <option>Student Name (Z-A)</option>
                                        <option>Evaluation Score (High to Low)</option>
                                        <option>Evaluation Score (Low to High)</option>
                                        <option>Department</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Filters</label>
                                    <input type="text" class="form-control" placeholder="e.g., status=completed, department=Computer Science">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="generate_report" class="btn btn-primary">
                        <i class="fas fa-play me-1"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .stat-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }
    
    .stat-number {
        font-size: 1.8rem;
        font-weight: 700;
        margin: 0;
        color: var(--primary-color);
    }
    
    .stat-label {
        margin: 0;
        color: #666;
        font-size: 0.9rem;
    }
    
    .stat-trend {
        margin-top: 10px;
        font-size: 0.8rem;
        padding: 4px 8px;
        border-radius: 4px;
        display: inline-block;
    }
    
    .stat-trend.up {
        background-color: rgba(40, 167, 69, 0.1);
        color: #28a745;
    }
    
    .stat-trend.down {
        background-color: rgba(220, 53, 69, 0.1);
        color: #dc3545;
    }
    
    .report-category-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        border: 1px solid #e9ecef;
        cursor: pointer;
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    
    .report-category-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        border-color: var(--primary-color);
    }
    
    .category-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.8rem;
        margin-bottom: 15px;
    }
    
    .category-content h6 {
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 5px;
    }
    
    .report-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
    }
    
    .report-icon-sm {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 0.9rem;
    }
    
    .recent-reports {
        max-height: 300px;
        overflow-y: auto;
    }
    
    .report-item {
        display: flex;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .report-item:last-child {
        border-bottom: none;
    }
    
    .report-info {
        flex: 1;
        padding: 0 15px;
    }
    
    .report-info h6 {
        margin: 0 0 2px 0;
        font-size: 0.9rem;
        color: var(--primary-color);
    }
    
    .format-option {
        border: 2px solid #dee2e6;
        border-radius: 8px;
        padding: 15px 5px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .format-option:hover {
        border-color: var(--primary-color);
        background-color: rgba(52, 152, 219, 0.05);
    }
    
    .format-option.active {
        border-color: var(--primary-color);
        background-color: rgba(52, 152, 219, 0.1);
    }
    
    .format-option span {
        display: block;
        margin-top: 5px;
        font-size: 0.85rem;
        font-weight: 500;
    }
    
    .table th {
        font-weight: 600;
        color: #495057;
        background-color: #f8f9fa;
        border-bottom-width: 2px;
    }
    
    .table tbody tr {
        transition: background-color 0.2s ease;
    }
    
    .table tbody tr:hover {
        background-color: rgba(52, 152, 219, 0.05);
    }
    
    .page-header {
        padding: 1.5rem;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 12px;
        margin-bottom: 1.5rem;
    }
    
    .page-title {
        font-weight: 700;
        color: var(--primary-color);
        margin-bottom: 0.5rem;
    }
    
    .modal-header {
        background: linear-gradient(135deg, var(--primary-color), #1a73e8);
        color: white;
        border-radius: 12px 12px 0 0;
        padding: 1.5rem;
    }
    
    .modal-title {
        font-weight: 600;
    }
    
    .btn-close {
        filter: invert(1) brightness(100);
    }
    
    .btn-group-sm .btn {
        border-radius: 6px;
    }
    
    .badge {
        font-weight: 500;
        padding: 0.35em 0.65em;
        border-radius: 6px;
    }
    
    @media (max-width: 768px) {
        .stat-number {
            font-size: 1.5rem;
        }
        
        .page-header {
            padding: 1rem;
        }
        
        .modal-dialog {
            margin: 0.5rem;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize report statistics chart
    initReportStatsChart();
    
    // Report type change event
    document.getElementById('reportType').addEventListener('change', function() {
        if (this.value === 'custom_report') {
            document.getElementById('customFields').style.display = 'block';
        } else {
            document.getElementById('customFields').style.display = 'none';
        }
    });
    
    // Initialize DataTable for saved reports
    $('#savedReportsTable').DataTable({
        pageLength: 10,
        responsive: true,
        language: {
            search: "Search reports:",
            lengthMenu: "Show _MENU_ reports",
            info: "Showing _START_ to _END_ of _TOTAL_ reports"
        }
    });
});

function initReportStatsChart() {
    const ctx = document.getElementById('reportStatsChart').getContext('2d');
    const chart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Student Reports', 'Supervisor Reports', 'Attendance Reports', 'Performance Reports', 'Other'],
            datasets: [{
                data: [35, 25, 20, 15, 5],
                backgroundColor: [
                    'rgba(52, 152, 219, 0.8)',
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(243, 156, 18, 0.8)',
                    'rgba(220, 53, 69, 0.8)',
                    'rgba(153, 102, 255, 0.8)'
                ],
                borderWidth: 2,
                borderColor: 'white'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            return `${label}: ${value}%`;
                        }
                    }
                }
            },
            cutout: '70%'
        }
    });
}

function selectCategory(categoryId) {
    document.getElementById('reportType').value = categoryId;
    
    if (categoryId === 'custom_report') {
        document.getElementById('customFields').style.display = 'block';
    }
}

function selectFormat(format) {
    // Remove active class from all format options
    document.querySelectorAll('.format-option').forEach(option => {
        option.classList.remove('active');
    });
    
    // Add active class to selected format
    document.querySelector(`.format-option[data-format="${format}"]`).classList.add('active');
    
    // Update hidden input value
    document.getElementById('reportFormat').value = format;
}

function generateQuickReport(reportType) {
    showLoading(`Generating ${reportType.replace('_', ' ')} report...`);
    
    // Simulate report generation
    setTimeout(() => {
        hideLoading();
        
        // Show success message
        showToast(`Report generated successfully!`, 'success');
        
        // Simulate download
        setTimeout(() => {
            const link = document.createElement('a');
            link.href = '#';
            link.download = `${reportType}_${new Date().toISOString().split('T')[0]}.pdf`;
            link.click();
        }, 1000);
    }, 2000);
}

function filterReports(filter) {
    const rows = document.querySelectorAll('#savedReportsTable tbody tr');
    
    rows.forEach(row => {
        if (filter === 'all') {
            row.style.display = '';
        } else if (filter === 'pdf') {
            row.style.display = row.dataset.format === 'pdf' ? '' : 'none';
        } else if (filter === 'excel') {
            row.style.display = row.dataset.format === 'excel' ? '' : 'none';
        } else if (filter === 'recent') {
            // Show only recent reports (last 7 days)
            row.style.display = ''; // Simplified for demo
        }
    });
}

function downloadReport(reportId) {
    showLoading('Preparing download...');
    
    setTimeout(() => {
        hideLoading();
        
        // Create download link
        const link = document.createElement('a');
        link.href = '../assets/reports/sample_report.pdf';
        link.download = `report_${reportId}_${new Date().toISOString().split('T')[0]}.pdf`;
        link.click();
        
        showToast('Report downloaded successfully', 'success');
    }, 1000);
}

function previewReport(reportId) {
    // Open report in new tab for preview
    window.open('../assets/reports/sample_report.pdf', '_blank');
}

function deleteReport(reportId) {
    if (confirm('Are you sure you want to delete this report? This action cannot be undone.')) {
        showLoading('Deleting report...');
        
        setTimeout(() => {
            hideLoading();
            showToast('Report deleted successfully', 'success');
            
            // In a real application, you would remove the row from the table
            // document.querySelector(`tr[data-id="${reportId}"]`).remove();
        }, 1000);
    }
}

function showLoading(message) {
    const loading = document.createElement('div');
    loading.id = 'loadingOverlay';
    loading.innerHTML = `
        <div class="loading-content">
            <div class="spinner"></div>
            <p>${message}</p>
        </div>
    `;
    
    loading.style.position = 'fixed';
    loading.style.top = '0';
    loading.style.left = '0';
    loading.style.width = '100%';
    loading.style.height = '100%';
    loading.style.background = 'rgba(255, 255, 255, 0.9)';
    loading.style.display = 'flex';
    loading.style.alignItems = 'center';
    loading.style.justifyContent = 'center';
    loading.style.zIndex = '99999';
    
    const content = loading.querySelector('.loading-content');
    content.style.textAlign = 'center';
    
    const spinner = loading.querySelector('.spinner');
    spinner.style.width = '40px';
    spinner.style.height = '40px';
    spinner.style.border = '4px solid #f3f3f3';
    spinner.style.borderTop = '4px solid var(--primary-color)';
    spinner.style.borderRadius = '50%';
    spinner.style.animation = 'spin 1s linear infinite';
    spinner.style.margin = '0 auto 15px';
    
    document.body.appendChild(loading);
}

function hideLoading() {
    const loading = document.getElementById('loadingOverlay');
    if (loading) {
        loading.remove();
    }
}

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-times-circle' : 'fa-info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.background = type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#17a2b8';
    toast.style.color = 'white';
    toast.style.padding = '12px 20px';
    toast.style.borderRadius = '8px';
    toast.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
    toast.style.zIndex = '9999';
    toast.style.animation = 'slideInRight 0.3s ease';
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(100%);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes slideOutRight {
        from {
            opacity: 1;
            transform: translateX(0);
        }
        to {
            opacity: 0;
            transform: translateX(100%);
        }
    }
`;
document.head.appendChild(style);
</script>

<?php
// Include footer
include '../includes/footer.php';

// Helper functions
function getReportCategories($pdo) {
    return [
        [
            'id' => 'student_master',
            'name' => 'Student Reports',
            'description' => 'Student lists, profiles, and statistics',
            'icon' => 'fa-user-graduate',
            'color' => '#3498db',
            'count' => 12
        ],
        [
            'id' => 'supervisor_workload',
            'name' => 'Supervisor Reports',
            'description' => 'Supervisor assignments and workload',
            'icon' => 'fa-user-tie',
            'color' => '#2ecc71',
            'count' => 8
        ],
        [
            'id' => 'attendance_summary',
            'name' => 'Attendance Reports',
            'description' => 'Attendance tracking and statistics',
            'icon' => 'fa-calendar-check',
            'color' => '#f39c12',
            'count' => 15
        ],
        [
            'id' => 'performance_analytics',
            'name' => 'Performance Reports',
            'description' => 'Evaluation scores and performance metrics',
            'icon' => 'fa-chart-line',
            'color' => '#e74c3c',
            'count' => 10
        ],
        [
            'id' => 'completion_analysis',
            'name' => 'Completion Reports',
            'description' => 'Attachment completion and progress',
            'icon' => 'fa-clipboard-check',
            'color' => '#9b59b6',
            'count' => 7
        ],
        [
            'id' => 'department_report',
            'name' => 'Department Reports',
            'description' => 'Department-wise statistics and analysis',
            'icon' => 'fa-building',
            'color' => '#1abc9c',
            'count' => 9
        ],
        [
            'id' => 'system_audit',
            'name' => 'System Audit Reports',
            'description' => 'System logs and audit trails',
            'icon' => 'fa-shield-alt',
            'color' => '#34495e',
            'count' => 5
        ],
        [
            'id' => 'custom_report',
            'name' => 'Custom Reports',
            'description' => 'Create your own custom reports',
            'icon' => 'fa-cogs',
            'color' => '#7f8c8d',
            'count' => '∞'
        ]
    ];
}

function generateReport($pdo, $reportType, $startDate, $endDate, $department) {
    // This function would generate actual report data
    // For now, return sample data
    
    $reportData = [
        'title' => getReportTitle($reportType),
        'type' => $reportType,
        'period' => "$startDate to $endDate",
        'department' => $department === 'all' ? 'All Departments' : $department,
        'generated_date' => date('Y-m-d H:i:s'),
        'generated_by' => $_SESSION['first_name'] . ' ' . $_SESSION['last_name']
    ];
    
    // Add report-specific data
    switch($reportType) {
        case 'student_master':
            $reportData['data'] = getStudentReportData($pdo, $startDate, $endDate, $department);
            break;
        case 'supervisor_workload':
            $reportData['data'] = getSupervisorWorkloadData($pdo, $startDate, $endDate, $department);
            break;
        case 'attendance_summary':
            $reportData['data'] = getAttendanceReportData($pdo, $startDate, $endDate, $department);
            break;
        default:
            $reportData['data'] = getSampleReportData();
    }
    
    return $reportData;
}

function getReportTitle($reportType) {
    $titles = [
        'student_master' => 'Student Master List Report',
        'supervisor_workload' => 'Supervisor Workload Report',
        'attendance_summary' => 'Attendance Summary Report',
        'performance_analytics' => 'Performance Analytics Report',
        'completion_analysis' => 'Completion Analysis Report',
        'department_report' => 'Department Report',
        'custom_report' => 'Custom Report'
    ];
    
    return $titles[$reportType] ?? 'System Report';
}

function getStudentReportData($pdo, $startDate, $endDate, $department) {
    // Sample data - in real application, fetch from database
    return [
        'total_students' => 156,
        'active_students' => 89,
        'completed_attachments' => 45,
        'ongoing_attachments' => 44,
        'students' => [] // This would contain actual student data
    ];
}

function getSupervisorWorkloadData($pdo, $startDate, $endDate, $department) {
    // Sample data
    return [
        'total_supervisors' => 24,
        'available_supervisors' => 15,
        'at_capacity' => 9,
        'average_workload' => 'Moderate',
        'supervisors' => [] // This would contain actual supervisor data
    ];
}

function getAttendanceReportData($pdo, $startDate, $endDate, $department) {
    // Sample data
    return [
        'total_hours' => 2450,
        'average_daily_hours' => 8.2,
        'attendance_rate' => '92%',
        'punctuality_score' => 8.5,
        'records' => [] // This would contain actual attendance data
    ];
}

function getSampleReportData() {
    return [
        'metric1' => 'Sample Data 1',
        'metric2' => 'Sample Data 2',
        'metric3' => 'Sample Data 3'
    ];
}

function generatePDFReport($reportData, $reportType) {
    // In a real application, you would use a PDF library like TCPDF or Dompdf
    // For now, just show a message
    $_SESSION['success'] = "PDF report generated successfully!";
}

function generateExcelReport($reportData, $reportType) {
    // In a real application, you would use PHPExcel or similar
    // For now, just show a message
    $_SESSION['success'] = "Excel report generated successfully!";
}

function getReportColor($type) {
    switch($type) {
        case 'student': return 'primary';
        case 'supervisor': return 'success';
        case 'attendance': return 'warning';
        case 'analytics': return 'danger';
        case 'department': return 'info';
        default: return 'secondary';
    }
}

function getReportIcon($type) {
    switch($type) {
        case 'student': return 'fa-user-graduate';
        case 'supervisor': return 'fa-user-tie';
        case 'attendance': return 'fa-calendar-check';
        case 'analytics': return 'fa-chart-line';
        case 'department': return 'fa-building';
        default: return 'fa-file';
    }
}
?>