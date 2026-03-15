<?php
// Get current user data
$currentUser = getCurrentUser($pdo);
$userType = $_SESSION['user_type'] ?? '';

// Get user-specific data for sidebar
$sidebarData = [];
$currentPage = basename($_SERVER['PHP_SELF']);

if ($userType == 'student') {
    $studentInfo = getStudentByUserId($pdo, $currentUser['user_id']);
    $sidebarData = [
        'student_number' => $studentInfo['student_number'] ?? '',
        'attachment_status' => $studentInfo['attachment_status'] ?? 'not_applied',
        'progress' => getAttachmentProgress($pdo, $studentInfo['student_id'] ?? 0),
        'unread_messages' => getUnreadMessagesCount($pdo, $currentUser['user_id'])
    ];
} elseif ($userType == 'supervisor') {
    $supervisorInfo = getSupervisorByUserId($pdo, $currentUser['user_id']);
    $sidebarData = [
        'staff_id' => $supervisorInfo['staff_id'] ?? '',
        'current_students' => $supervisorInfo['current_students'] ?? 0,
        'max_students' => $supervisorInfo['max_students'] ?? 5,
        'pending_attendance' => getPendingAttendanceCount($pdo, $supervisorInfo['supervisor_id'] ?? 0),
        'pending_evaluations' => getPendingEvaluationsCount($pdo, $supervisorInfo['supervisor_id'] ?? 0),
        'unread_messages' => getSupervisorUnreadCount($pdo, $supervisorInfo['supervisor_id'] ?? 0)
    ];
} elseif ($userType == 'admin') {
    $stmtStudents = $pdo->query("SELECT COUNT(*) as count FROM students");
    $stmtSupervisors = $pdo->query("SELECT COUNT(*) as count FROM supervisors");
    $stmtApplications = $pdo->query("SELECT COUNT(*) as count FROM applications WHERE status = 'pending'");
    
    $sidebarData = [
        'total_students' => $stmtStudents->fetch()['count'] ?? 0,
        'total_supervisors' => $stmtSupervisors->fetch()['count'] ?? 0,
        'pending_applications' => $stmtApplications->fetch()['count'] ?? 0,
        'pending_documents' => $pdo->query("SELECT COUNT(*) as count FROM documents WHERE status = 'pending'")->fetch()['count'] ?? 0
    ];
}

// Helper function to check if current page is active
function isActive($page) {
    global $currentPage;
    return $currentPage == $page ? 'active' : '';
}

// Helper function to get unread messages count for students
function getUnreadMessagesCount($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return $stmt->fetch()['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Helper function to get pending attendance count for supervisor
function getPendingAttendanceCount($pdo, $supervisorId) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM attendance a
            JOIN students s ON a.student_id = s.student_id
            WHERE s.supervisor_id = ? AND a.supervisor_verification = 'pending'
        ");
        $stmt->execute([$supervisorId]);
        return $stmt->fetch()['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Helper function to get pending evaluations count for supervisor
function getPendingEvaluationsCount($pdo, $supervisorId) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM students 
            WHERE supervisor_id = ? AND attachment_status = 'ongoing'
            AND student_id NOT IN (
                SELECT DISTINCT student_id FROM evaluations WHERE evaluation_type = 'final'
            )
        ");
        $stmt->execute([$supervisorId]);
        return $stmt->fetch()['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}
?>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="../assets/images/logo.png" alt="KCA Logo">
            <span class="logo-text">CAMS</span>
        </div>
    </div>
    
    <div class="sidebar-user">
        <div class="user-avatar-wrapper">
            <?php if ($currentUser && !empty($currentUser['profile_image']) && $currentUser['profile_image'] != 'default.png'): ?>
                <img src="../assets/uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_image']); ?>" 
                     alt="<?php echo htmlspecialchars($currentUser['first_name']); ?>" 
                     class="sidebar-avatar">
            <?php else: ?>
                <div class="sidebar-avatar default">
                    <i class="fas fa-user"></i>
                </div>
            <?php endif; ?>
            <span class="online-indicator"></span>
        </div>
        <div class="user-info">
            <h5 class="user-name"><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></h5>
            <p class="user-role">
                <?php 
                switch($userType) {
                    case 'admin': 
                        echo '<span class="badge bg-danger">Administrator</span>'; 
                        break;
                    case 'supervisor': 
                        echo '<span class="badge bg-warning text-dark">Supervisor</span>'; 
                        break;
                    case 'student': 
                        echo '<span class="badge bg-primary">Student</span>'; 
                        break;
                }
                ?>
            </p>
        </div>
    </div>

    <!-- Quick Stats -->
    <?php if ($userType == 'student'): ?>
        <div class="sidebar-stats">
            <div class="stat-item">
                <div class="stat-icon" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $sidebarData['progress']['completion'] ?? 0; ?>%</span>
                    <span class="stat-label">Progress</span>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon" style="background: linear-gradient(135deg, #27ae60, #229954);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo ucfirst(str_replace('_', ' ', $sidebarData['attachment_status'])); ?></span>
                    <span class="stat-label">Status</span>
                </div>
            </div>
        </div>
    <?php elseif ($userType == 'supervisor'): ?>
        <div class="sidebar-stats">
            <div class="stat-item">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $sidebarData['current_students']; ?>/<?php echo $sidebarData['max_students']; ?></span>
                    <span class="stat-label">Students</span>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $sidebarData['pending_attendance']; ?></span>
                    <span class="stat-label">Pending</span>
                </div>
            </div>
        </div>
    <?php elseif ($userType == 'admin'): ?>
        <div class="sidebar-stats">
            <div class="stat-item">
                <div class="stat-icon" style="background: linear-gradient(135deg, #2c3e50, #34495e);">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $sidebarData['total_students']; ?></span>
                    <span class="stat-label">Students</span>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $sidebarData['total_supervisors']; ?></span>
                    <span class="stat-label">Supervisors</span>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <ul class="nav-menu">
            <!-- Dashboard -->
            <li class="nav-item">
                <a href="<?php echo $userType; ?>/index.php" class="nav-link <?php echo isActive('index.php'); ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="link-text">Dashboard</span>
                </a>
            </li>
            
            <!-- Student Menu -->
            <?php if ($userType == 'student'): ?>
                <li class="nav-item">
                    <a href="apply.php" class="nav-link <?php echo isActive('apply.php'); ?>">
                        <i class="fas fa-file-signature"></i>
                        <span class="link-text">Apply for Attachment</span>
                        <?php if ($sidebarData['attachment_status'] == 'not_applied'): ?>
                            <span class="badge bg-warning">New</span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="documents.php" class="nav-link <?php echo isActive('documents.php'); ?>">
                        <i class="fas fa-file-upload"></i>
                        <span class="link-text">My Documents</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="attendance.php" class="nav-link <?php echo isActive('attendance.php'); ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span class="link-text">Attendance</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="reports.php" class="nav-link <?php echo isActive('reports.php'); ?>">
                        <i class="fas fa-chart-bar"></i>
                        <span class="link-text">Reports</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="communication.php" class="nav-link <?php echo isActive('communication.php'); ?>">
                        <i class="fas fa-comments"></i>
                        <span class="link-text">Messages</span>
                        <?php if ($sidebarData['unread_messages'] > 0): ?>
                            <span class="badge bg-danger"><?php echo $sidebarData['unread_messages']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            
            <!-- Supervisor Menu -->
            <?php elseif ($userType == 'supervisor'): ?>
                <li class="nav-item">
                    <a href="students.php" class="nav-link <?php echo isActive('students.php'); ?>">
                        <i class="fas fa-users"></i>
                        <span class="link-text">My Students</span>
                        <?php if ($sidebarData['current_students'] > 0): ?>
                            <span class="badge bg-primary"><?php echo $sidebarData['current_students']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="attendance.php" class="nav-link <?php echo isActive('attendance.php'); ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span class="link-text">Attendance</span>
                        <?php if ($sidebarData['pending_attendance'] > 0): ?>
                            <span class="badge bg-warning"><?php echo $sidebarData['pending_attendance']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="evaluations.php" class="nav-link <?php echo isActive('evaluations.php'); ?>">
                        <i class="fas fa-star"></i>
                        <span class="link-text">Evaluations</span>
                        <?php if ($sidebarData['pending_evaluations'] > 0): ?>
                            <span class="badge bg-danger"><?php echo $sidebarData['pending_evaluations']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="reports.php" class="nav-link <?php echo isActive('reports.php'); ?>">
                        <i class="fas fa-chart-bar"></i>
                        <span class="link-text">Reports</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="communication.php" class="nav-link <?php echo isActive('communication.php'); ?>">
                        <i class="fas fa-comments"></i>
                        <span class="link-text">Messages</span>
                        <?php if ($sidebarData['unread_messages'] > 0): ?>
                            <span class="badge bg-danger"><?php echo $sidebarData['unread_messages']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            
            <!-- Admin Menu -->
            <?php elseif ($userType == 'admin'): ?>
                <li class="nav-item">
                    <a href="applications.php" class="nav-link <?php echo isActive('applications.php'); ?>">
                        <i class="fas fa-file-alt"></i>
                        <span class="link-text">Applications</span>
                        <?php if ($sidebarData['pending_applications'] > 0): ?>
                            <span class="badge bg-danger"><?php echo $sidebarData['pending_applications']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="assignments.php" class="nav-link <?php echo isActive('assignments.php'); ?>">
                        <i class="fas fa-user-check"></i>
                        <span class="link-text">Assignments</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="students.php" class="nav-link <?php echo isActive('students.php'); ?>">
                        <i class="fas fa-user-graduate"></i>
                        <span class="link-text">Students</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="supervisors.php" class="nav-link <?php echo isActive('supervisors.php'); ?>">
                        <i class="fas fa-user-tie"></i>
                        <span class="link-text">Supervisors</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="users.php" class="nav-link <?php echo isActive('users.php'); ?>">
                        <i class="fas fa-users-cog"></i>
                        <span class="link-text">User Management</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="reports.php" class="nav-link <?php echo isActive('reports.php'); ?>">
                        <i class="fas fa-chart-bar"></i>
                        <span class="link-text">Reports</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="analytics.php" class="nav-link <?php echo isActive('analytics.php'); ?>">
                        <i class="fas fa-chart-line"></i>
                        <span class="link-text">Analytics</span>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="settings.php" class="nav-link <?php echo isActive('settings.php'); ?>">
                        <i class="fas fa-cogs"></i>
                        <span class="link-text">Settings</span>
                    </a>
                </li>
            <?php endif; ?>
            
            <!-- Common Links -->
            <li class="nav-divider"></li>
            
            <li class="nav-item">
                <a href="<?php echo $userType; ?>/profile.php" class="nav-link <?php echo isActive('profile.php'); ?>">
                    <i class="fas fa-user-circle"></i>
                    <span class="link-text">My Profile</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="<?php echo $userType; ?>/settings.php" class="nav-link <?php echo isActive('settings.php'); ?>">
                    <i class="fas fa-cog"></i>
                    <span class="link-text">Settings</span>
                </a>
            </li>
            
            <li class="nav-divider"></li>
            
            <li class="nav-item">
                <a href="../logout.php" class="nav-link text-danger">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="link-text">Logout</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <!-- Quick Actions -->
    <?php if ($userType == 'student'): ?>
        <div class="quick-actions">
            <h6>Quick Actions</h6>
            <div class="action-buttons">
                <a href="apply.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Apply Now
                </a>
                <a href="attendance.php" class="btn btn-sm btn-success">
                    <i class="fas fa-clock"></i> Log Attendance
                </a>
            </div>
        </div>
    <?php elseif ($userType == 'supervisor'): ?>
        <div class="quick-actions">
            <h6>Quick Actions</h6>
            <div class="action-buttons">
                <a href="attendance.php?filter=pending" class="btn btn-sm btn-warning">
                    <i class="fas fa-check-circle"></i> Verify Attendance
                </a>
                <a href="evaluations.php?action=new" class="btn btn-sm btn-danger">
                    <i class="fas fa-star"></i> New Evaluation
                </a>
            </div>
        </div>
    <?php elseif ($userType == 'admin'): ?>
        <div class="quick-actions">
            <h6>Quick Actions</h6>
            <div class="action-buttons">
                <a href="applications.php?status=pending" class="btn btn-sm btn-warning">
                    <i class="fas fa-file-alt"></i> Review Applications
                </a>
                <a href="users.php?action=add" class="btn btn-sm btn-success">
                    <i class="fas fa-user-plus"></i> Add User
                </a>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- System Status -->
    <div class="system-status">
        <h6>System Status</h6>
        <div class="status-indicator">
            <span class="status-dot online"></span>
            <span class="status-text">All Systems Operational</span>
        </div>
        <div class="server-time">
            <i class="fas fa-clock"></i>
            <span><?php echo date('H:i'); ?></span>
        </div>
    </div>
</div>

<style>
.sidebar {
    width: var(--sidebar-width);
    background: linear-gradient(180deg, var(--primary-color) 0%, #1a2530 100%);
    color: white;
    transition: all 0.3s ease;
    position: fixed;
    height: 100vh;
    z-index: 1000;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    overflow-x: hidden;
}

.sidebar.collapsed {
    width: var(--sidebar-collapsed-width);
}

.sidebar.collapsed .logo-text,
.sidebar.collapsed .link-text,
.sidebar.collapsed .user-info,
.sidebar.collapsed .sidebar-stats,
.sidebar.collapsed .quick-actions,
.sidebar.collapsed .system-status {
    display: none;
}

.sidebar.collapsed .nav-link {
    justify-content: center;
    padding: 12px 0;
}

.sidebar.collapsed .nav-link i {
    margin: 0;
    font-size: 1.2rem;
}

.sidebar.collapsed .sidebar-user {
    justify-content: center;
    padding: 15px 0;
}

.sidebar.collapsed .user-avatar-wrapper {
    margin: 0;
}

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255,255,255,0.1);
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,0.2);
    border-radius: 5px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255,255,255,0.3);
}

.sidebar-header {
    padding: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 10px;
}

.sidebar-logo img {
    height: 40px;
    width: auto;
}

.logo-text {
    font-size: 1.5rem;
    font-weight: bold;
    color: white;
    letter-spacing: 1px;
}

.sidebar-user {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.user-avatar-wrapper {
    position: relative;
}

.sidebar-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--accent-color);
}

.sidebar-avatar.default {
    background: rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
}

.online-indicator {
    position: absolute;
    bottom: 2px;
    right: 2px;
    width: 10px;
    height: 10px;
    background-color: #2ecc71;
    border-radius: 50%;
    border: 2px solid var(--primary-color);
}

.user-info {
    flex: 1;
}

.user-name {
    margin: 0 0 3px 0;
    font-size: 0.95rem;
    font-weight: 600;
    color: white;
}

.user-role .badge {
    font-size: 0.7rem;
    padding: 4px 8px;
    border-radius: 4px;
}

/* Sidebar Stats */
.sidebar-stats {
    padding: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 15px;
}

.stat-item:last-child {
    margin-bottom: 0;
}

.stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
    flex-shrink: 0;
}

.stat-info {
    flex: 1;
}

.stat-value {
    display: block;
    font-size: 1.1rem;
    font-weight: bold;
    color: white;
    line-height: 1.2;
}

.stat-label {
    font-size: 0.75rem;
    color: rgba(255,255,255,0.7);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Navigation Menu */
.sidebar-nav {
    flex: 1;
    padding: 20px 0;
}

.nav-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin-bottom: 2px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
    border-left: 3px solid transparent;
}

.nav-link:hover {
    background: rgba(255,255,255,0.1);
    color: white;
    border-left-color: var(--accent-color);
}

.nav-link.active {
    background: rgba(52, 152, 219, 0.2);
    color: white;
    border-left-color: var(--accent-color);
}

.nav-link i {
    font-size: 1.1rem;
    width: 20px;
    text-align: center;
}

.link-text {
    flex: 1;
    font-size: 0.95rem;
}

.nav-link .badge {
    font-size: 0.7rem;
    padding: 3px 6px;
    border-radius: 4px;
}

.nav-divider {
    height: 1px;
    background: rgba(255,255,255,0.1);
    margin: 15px 20px;
}

/* Quick Actions */
.quick-actions {
    padding: 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.quick-actions h6 {
    color: white;
    margin-bottom: 12px;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    opacity: 0.8;
}

.action-buttons {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.action-buttons .btn {
    width: 100%;
    text-align: left;
    padding: 8px 12px;
    font-size: 0.85rem;
    background: rgba(255,255,255,0.1);
    border: none;
    color: white;
    transition: all 0.3s ease;
}

.action-buttons .btn:hover {
    background: rgba(255,255,255,0.2);
    transform: translateX(5px);
}

.action-buttons .btn i {
    margin-right: 8px;
    font-size: 0.9rem;
}

/* System Status */
.system-status {
    padding: 20px;
}

.system-status h6 {
    color: white;
    margin-bottom: 12px;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    opacity: 0.8;
}

.status-indicator {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.status-dot.online {
    background-color: #2ecc71;
    box-shadow: 0 0 10px #2ecc71;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

.status-text {
    color: white;
    font-size: 0.85rem;
}

.server-time {
    display: flex;
    align-items: center;
    gap: 8px;
    color: rgba(255,255,255,0.6);
    font-size: 0.8rem;
    margin-top: 5px;
}

.server-time i {
    font-size: 0.75rem;
}

/* Badge Colors */
.badge.bg-warning {
    background-color: #f39c12 !important;
    color: #2c3e50 !important;
}

.badge.bg-danger {
    background-color: #e74c3c !important;
    color: white !important;
}

.badge.bg-primary {
    background-color: #3498db !important;
    color: white !important;
}

/* Responsive */
@media (max-width: 992px) {
    .sidebar {
        transform: translateX(0);
    }
    
    .sidebar.collapsed {
        transform: translateX(-100%);
    }
}

@media (max-width: 768px) {
    .sidebar {
        width: 240px;
    }
}
</style>