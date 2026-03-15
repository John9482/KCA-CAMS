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

// Get system statistics
$stats = getSystemStatistics($pdo);

// Get recent activities
$recentActivities = getRecentSystemActivities($pdo);

// Get pending applications
$pendingApplications = getPendingApplications($pdo);

// Get recent registrations
$recentRegistrations = getRecentRegistrations($pdo);

// Get system alerts
$systemAlerts = getSystemAlerts($pdo);

// Get monthly statistics
$monthlyStats = getMonthlyStatistics($pdo);

// Set page title
$pageTitle = "Admin Dashboard";
$breadcrumb = ['Dashboard'];

// Include header
include '../includes/header.php';
?>

<div class="dashboard-content">
    <!-- Welcome Section -->
    <div class="welcome-section mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2>Welcome back, <?php echo htmlspecialchars($currentUser['first_name']); ?>! 👑</h2>
                <p class="text-muted">System Administration Dashboard</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="btn-group">
                    <button class="btn btn-primary" onclick="refreshDashboard()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                    <button class="btn btn-outline-primary" onclick="exportDashboard()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- System Stats -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number"><?php echo $stats['total_students']; ?></h5>
                            <p class="stat-label">Total Students</p>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-muted">
                            <span class="text-success"><?php echo $stats['active_students']; ?> active</span>
                            <span class="mx-1">•</span>
                            <span class="text-info"><?php echo $stats['ongoing_attachments']; ?> ongoing</span>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number"><?php echo $stats['total_supervisors']; ?></h5>
                            <p class="stat-label">Supervisors</p>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-muted">
                            <span class="text-success"><?php echo $stats['active_supervisors']; ?> active</span>
                            <span class="mx-1">•</span>
                            <span>5 max capacity</span>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-danger">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number"><?php echo $stats['pending_applications']; ?></h5>
                            <p class="stat-label">Pending Applications</p>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-muted">
                            <a href="applications.php" class="text-danger">
                                <i class="fas fa-exclamation-circle"></i> Requires attention
                            </a>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="ms-3">
                            <h5 class="stat-number"><?php echo number_format($stats['total_attendance_hours']); ?></h5>
                            <p class="stat-label">Total Hours</p>
                        </div>
                    </div>
                    <div class="mt-2">
                        <small class="text-muted">
                            <span class="text-success"><?php echo $stats['completed_attachments']; ?> completed</span>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Row -->
    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-pie me-2"></i>Application Status
                            </h5>
                            <select class="form-select form-select-sm w-auto" onchange="updateChart('applicationChart', this.value)">
                                <option value="month">This Month</option>
                                <option value="quarter">This Quarter</option>
                                <option value="year">This Year</option>
                            </select>
                        </div>
                        <div class="card-body">
                            <canvas id="applicationChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-line me-2"></i>Monthly Registrations
                            </h5>
                            <select class="form-select form-select-sm w-auto" onchange="updateChart('registrationChart', this.value)">
                                <option value="6">Last 6 Months</option>
                                <option value="12">Last 12 Months</option>
                                <option value="24">Last 2 Years</option>
                            </select>
                        </div>
                        <div class="card-body">
                            <canvas id="registrationChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Applications -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-exclamation-circle me-2 text-danger"></i>Pending Applications
                    </h5>
                    <a href="applications.php" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($pendingApplications)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <p class="text-muted">No pending applications</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Organization</th>
                                        <th>Submitted</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingApplications as $application): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-2">
                                                        <?php echo substr($application['first_name'], 0, 1) . substr($application['last_name'], 0, 1); ?>
                                                    </div>
                                                    <div>
                                                        <?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?>
                                                        <br>
                                                        <small class="text-muted"><?php echo $application['student_number']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($application['organization_name']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($application['created_at'])); ?></td>
                                            <td><?php echo $application['attachment_duration']; ?> months</td>
                                            <td>
                                                <span class="badge bg-warning">Pending Review</span>
                                            </td>
                                            <td>
                                                <a href="applications.php?action=review&id=<?php echo $application['application_id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> Review
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- System Alerts -->
            <?php if (!empty($systemAlerts)): ?>
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-exclamation-triangle me-2 text-warning"></i>System Alerts
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="alert-list">
                            <?php foreach ($systemAlerts as $alert): ?>
                                <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-<?php echo $alert['icon']; ?> fa-2x me-3"></i>
                                        <div class="flex-grow-1">
                                            <h6 class="alert-heading mb-1"><?php echo $alert['title']; ?></h6>
                                            <p class="mb-0"><?php echo $alert['message']; ?></p>
                                            <?php if ($alert['action']): ?>
                                                <a href="<?php echo $alert['action_url']; ?>" class="btn btn-sm btn-<?php echo $alert['type']; ?> mt-2">
                                                    <?php echo $alert['action']; ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <a href="applications.php" class="action-card">
                            <div class="action-icon bg-danger">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <span>Review Applications</span>
                            <?php if ($stats['pending_applications'] > 0): ?>
                                <span class="action-badge"><?php echo $stats['pending_applications']; ?></span>
                            <?php endif; ?>
                        </a>
                        
                        <a href="assignments.php" class="action-card">
                            <div class="action-icon bg-primary">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <span>Assign Supervisors</span>
                        </a>
                        
                        <a href="students.php" class="action-card">
                            <div class="action-icon bg-success">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <span>Manage Students</span>
                        </a>
                        
                        <a href="supervisors.php" class="action-card">
                            <div class="action-icon bg-warning">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <span>Manage Supervisors</span>
                        </a>
                        
                        <a href="reports.php" class="action-card">
                            <div class="action-icon bg-info">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <span>Generate Reports</span>
                        </a>
                        
                        <a href="settings.php" class="action-card">
                            <div class="action-icon bg-secondary">
                                <i class="fas fa-cogs"></i>
                            </div>
                            <span>System Settings</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Registrations -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-plus me-2"></i>Recent Registrations
                    </h5>
                    <a href="users.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentRegistrations)): ?>
                        <div class="text-center py-3">
                            <p class="text-muted mb-0">No recent registrations</p>
                        </div>
                    <?php else: ?>
                        <div class="user-list">
                            <?php foreach ($recentRegistrations as $user): ?>
                                <div class="user-item">
                                    <div class="user-avatar">
                                        <?php if ($user['profile_image'] && $user['profile_image'] != 'default.png'): ?>
                                            <img src="../assets/uploads/profiles/<?php echo $user['profile_image']; ?>" 
                                                 alt="<?php echo htmlspecialchars($user['first_name']); ?>">
                                        <?php else: ?>
                                            <div class="avatar-placeholder">
                                                <?php echo substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-info">
                                        <h6><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo date('M d', strtotime($user['created_at'])); ?>
                                            <span class="mx-1">•</span>
                                            <span class="badge bg-<?php 
                                                switch($user['user_type']) {
                                                    case 'admin': echo 'danger'; break;
                                                    case 'supervisor': echo 'warning'; break;
                                                    case 'student': echo 'primary'; break;
                                                }
                                            ?>">
                                                <?php echo ucfirst($user['user_type']); ?>
                                            </span>
                                        </small>
                                    </div>
                                    <div class="user-actions">
                                        <a href="users.php?action=view&id=<?php echo $user['user_id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-history me-2"></i>Recent Activities
                    </h5>
                </div>
                <div class="card-body">
                    <div class="activity-timeline">
                        <?php if (empty($recentActivities)): ?>
                            <div class="text-center py-3">
                                <p class="text-muted mb-0">No recent activities</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentActivities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas <?php echo $activity['icon']; ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <h6><?php echo htmlspecialchars($activity['title']); ?></h6>
                                        <p class="mb-1 text-muted"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo time_ago($activity['created_at']); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- System Status -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title mb-3">System Status</h6>
                    <div class="system-status-indicators">
                        <div class="status-item">
                            <span class="status-dot online"></span>
                            <span class="status-label">Database</span>
                            <span class="status-value">Online</span>
                        </div>
                        <div class="status-item">
                            <span class="status-dot online"></span>
                            <span class="status-label">File System</span>
                            <span class="status-value">Normal</span>
                        </div>
                        <div class="status-item">
                            <span class="status-dot online"></span>
                            <span class="status-label">Email Service</span>
                            <span class="status-value">Active</span>
                        </div>
                        <div class="status-item">
                            <span class="status-dot online"></span>
                            <span class="status-label">Backup</span>
                            <span class="status-value">Last: Today</span>
                        </div>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-server me-1"></i>
                            Server: Apache/2.4.54 • PHP 8.1.12 • MySQL 8.0.31
                        </small>
                    </div>
                </div>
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
    
    .quick-actions-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }
    
    .action-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 10px;
        text-decoration: none;
        color: var(--primary-color);
        transition: all 0.3s ease;
        position: relative;
    }
    
    .action-card:hover {
        background: var(--secondary-color);
        color: white;
        transform: translateY(-3px);
    }
    
    .action-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        margin-bottom: 10px;
        font-size: 1.2rem;
    }
    
    .action-card span {
        font-size: 0.85rem;
        text-align: center;
    }
    
    .action-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: var(--danger-color);
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 0.7rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .user-list {
        max-height: 300px;
        overflow-y: auto;
    }
    
    .user-item {
        display: flex;
        align-items: center;
        padding: 10px 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .user-item:last-child {
        border-bottom: none;
    }
    
    .user-avatar {
        margin-right: 15px;
    }
    
    .user-avatar img,
    .avatar-placeholder {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }
    
    .avatar-placeholder {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1rem;
    }
    
    .avatar-sm {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        font-weight: bold;
    }
    
    .user-info {
        flex: 1;
    }
    
    .user-info h6 {
        margin: 0 0 2px 0;
        font-size: 0.9rem;
    }
    
    .activity-timeline {
        position: relative;
        padding-left: 30px;
    }
    
    .activity-timeline::before {
        content: '';
        position: absolute;
        left: 15px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e9ecef;
    }
    
    .activity-item {
        display: flex;
        margin-bottom: 20px;
        position: relative;
    }
    
    .activity-icon {
        position: absolute;
        left: -30px;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: white;
        border: 2px solid var(--secondary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--secondary-color);
        z-index: 1;
    }
    
    .activity-content {
        flex: 1;
        padding-left: 20px;
    }
    
    .activity-content h6 {
        margin: 0 0 5px 0;
        color: var(--primary-color);
        font-size: 0.9rem;
    }
    
    .system-status-indicators {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .status-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .status-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }
    
    .status-dot.online {
        background-color: #28a745;
        box-shadow: 0 0 10px rgba(40, 167, 69, 0.5);
    }
    
    .status-dot.offline {
        background-color: #dc3545;
        box-shadow: 0 0 10px rgba(220, 53, 69, 0.5);
    }
    
    .status-label {
        flex: 1;
        font-size: 0.9rem;
        color: #666;
    }
    
    .status-value {
        font-size: 0.85rem;
        color: #28a745;
        font-weight: 500;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize charts
    initApplicationChart();
    initRegistrationChart();
    
    // Auto-refresh dashboard every 5 minutes
    setInterval(refreshDashboard, 300000);
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

function initApplicationChart() {
    const ctx = document.getElementById('applicationChart').getContext('2d');
    const chart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Approved', 'Pending', 'Rejected', 'Requires Revision'],
            datasets: [{
                data: [65, 15, 10, 10],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(220, 53, 69, 0.8)',
                    'rgba(23, 162, 184, 0.8)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.raw + '%';
                        }
                    }
                }
            },
            cutout: '60%'
        }
    });
    
    window.applicationChart = chart;
}

function initRegistrationChart() {
    const ctx = document.getElementById('registrationChart').getContext('2d');
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const currentMonth = new Date().getMonth();
    const labels = months.slice(Math.max(0, currentMonth - 5), currentMonth + 1);
    
    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Students',
                data: [15, 22, 18, 25, 30, 28],
                borderColor: 'rgba(52, 152, 219, 1)',
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
            }, {
                label: 'Supervisors',
                data: [2, 3, 1, 2, 4, 3],
                borderColor: 'rgba(243, 156, 18, 1)',
                backgroundColor: 'rgba(243, 156, 18, 0.1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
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
                        text: 'Registrations'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Month'
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top'
                }
            }
        }
    });
    
    window.registrationChart = chart;
}

function updateChart(chartId, period) {
    // This would fetch new data from server based on period
    // For now, just update with sample data
    if (chartId === 'applicationChart') {
        const newData = {
            'month': [65, 15, 10, 10],
            'quarter': [70, 12, 8, 10],
            'year': [68, 14, 9, 9]
        };
        
        window.applicationChart.data.datasets[0].data = newData[period];
        window.applicationChart.update();
    } else if (chartId === 'registrationChart') {
        // Update registration chart
        const monthsCount = parseInt(period);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const currentMonth = new Date().getMonth();
        const startMonth = Math.max(0, currentMonth - monthsCount + 1);
        const labels = months.slice(startMonth, currentMonth + 1);
        
        // Generate sample data
        const studentData = labels.map(() => Math.floor(Math.random() * 30) + 10);
        const supervisorData = labels.map(() => Math.floor(Math.random() * 5) + 1);
        
        window.registrationChart.data.labels = labels;
        window.registrationChart.data.datasets[0].data = studentData;
        window.registrationChart.data.datasets[1].data = supervisorData;
        window.registrationChart.update();
    }
}

function refreshDashboard() {
    fetch('?refresh=1', {
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update stats
            document.querySelectorAll('.stat-number').forEach((el, index) => {
                const newValue = data.stats[index];
                animateCounter(el, newValue);
            });
            
            // Update charts if needed
            if (data.charts) {
                // Update charts data
            }
            
            // Show success toast
            showToast('Dashboard refreshed successfully', 'success');
        }
    })
    .catch(error => {
        console.error('Error refreshing dashboard:', error);
        showToast('Failed to refresh dashboard', 'error');
    });
}

function exportDashboard() {
    showLoading('Preparing export...');
    
    fetch('../api/admin.php?action=export_dashboard')
    .then(response => response.blob())
    .then(blob => {
        hideLoading();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `dashboard_export_${new Date().toISOString().split('T')[0]}.pdf`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        
        showToast('Dashboard exported successfully', 'success');
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to export dashboard', 'error');
    });
}

function animateCounter(element, target) {
    const current = parseInt(element.textContent.replace(/[^0-9]/g, ''));
    const duration = 1000;
    const start = performance.now();
    
    const animate = (timestamp) => {
        const elapsed = timestamp - start;
        const progress = Math.min(elapsed / duration, 1);
        
        // Ease out
        const easeProgress = 1 - Math.pow(1 - progress, 3);
        const value = Math.floor(current + (target - current) * easeProgress);
        
        element.textContent = value.toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(animate);
        } else {
            element.textContent = target.toLocaleString();
        }
    };
    
    requestAnimationFrame(animate);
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

function showLoading(message) {
    // Implement loading overlay
    console.log('Loading:', message);
}

function hideLoading() {
    // Hide loading overlay
    console.log('Loading complete');
}
</script>

<?php
// Include footer
include '../includes/footer.php';

// Helper functions for admin dashboard
function getRecentSystemActivities($pdo) {
    $activities = [];
    
    // Get recent logs
    $stmt = $pdo->prepare("
        SELECT l.*, u.first_name, u.last_name, u.user_type
        FROM logs l
        LEFT JOIN users u ON l.user_id = u.user_id
        ORDER BY l.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $logs = $stmt->fetchAll();
    
    foreach ($logs as $log) {
        $icon = 'fa-info-circle';
        switch($log['action']) {
            case 'user_registration': $icon = 'fa-user-plus'; break;
            case 'user_login': $icon = 'fa-sign-in-alt'; break;
            case 'application_submitted': $icon = 'fa-file-signature'; break;
            case 'document_upload': $icon = 'fa-file-upload'; break;
            case 'evaluation_submitted': $icon = 'fa-clipboard-check'; break;
            case 'password_change': $icon = 'fa-key'; break;
            case 'profile_update': $icon = 'fa-user-edit'; break;
        }
        
        $user = $log['first_name'] ? $log['first_name'] . ' ' . $log['last_name'] . ' (' . $log['user_type'] . ')' : 'System';
        
        $activities[] = [
            'title' => ucwords(str_replace('_', ' ', $log['action'])),
            'description' => $user . ': ' . ($log['details'] ?? ''),
            'created_at' => $log['created_at'],
            'icon' => $icon
        ];
    }
    
    return $activities;
}

function getRecentRegistrations($pdo) {
    $stmt = $pdo->prepare("
        SELECT u.* FROM users u
        WHERE u.status = 'active'
        ORDER BY u.created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getSystemAlerts($pdo) {
    $alerts = [];
    
    // Check for pending applications
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM applications WHERE status = 'pending'");
    $pendingApps = $stmt->fetch()['count'];
    
    if ($pendingApps > 0) {
        $alerts[] = [
            'type' => 'warning',
            'icon' => 'exclamation-circle',
            'title' => "$pendingApps Pending Applications",
            'message' => 'Applications require review and approval.',
            'action' => 'Review Now',
            'action_url' => 'applications.php'
        ];
    }
    
    // Check for supervisors at capacity
    $stmt = $pdo->query("
        SELECT COUNT(*) as count FROM supervisors 
        WHERE current_students >= max_students
    ");
    $fullSupervisors = $stmt->fetch()['count'];
    
    if ($fullSupervisors > 0) {
        $alerts[] = [
            'type' => 'info',
            'icon' => 'user-tie',
            'title' => "$fullSupervisors Supervisors at Capacity",
            'message' => 'Some supervisors cannot accept more students.',
            'action' => 'Manage Assignments',
            'action_url' => 'assignments.php'
        ];
    }
    
    // Check for documents pending review
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM documents WHERE status = 'pending'");
    $pendingDocs = $stmt->fetch()['count'];
    
    if ($pendingDocs > 0) {
        $alerts[] = [
            'type' => 'info',
            'icon' => 'file-alt',
            'title' => "$pendingDocs Documents Pending Review",
            'message' => 'Student documents require supervisor review.',
            'action' => 'View Documents',
            'action_url' => 'reports.php?type=documents'
        ];
    }
    
    return $alerts;
}

function getMonthlyStatistics($pdo) {
    $stats = [];
    
    // Get monthly registration stats
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(CASE WHEN user_type = 'student' THEN 1 ELSE 0 END) as students,
            SUM(CASE WHEN user_type = 'supervisor' THEN 1 ELSE 0 END) as supervisors,
            COUNT(*) as total
        FROM users
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month
    ");
    
    $monthlyStats = $stmt->fetchAll();
    
    // Get monthly application stats
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
        FROM applications
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month
    ");
    
    $applicationStats = $stmt->fetchAll();
    
    return [
        'registrations' => $monthlyStats,
        'applications' => $applicationStats
    ];
}
?>
