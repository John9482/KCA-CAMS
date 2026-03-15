<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.gc_maxlifetime', 1800);
    session_start();
}

// Set base path for includes
$basePath = '';
$scriptPath = $_SERVER['PHP_SELF'];

// Determine base path based on directory structure
if (strpos($scriptPath, '/student/') !== false ||
    strpos($scriptPath, '/supervisor/') !== false ||
    strpos($scriptPath, '/admin/') !== false) {
    $basePath = '../';
}

// Include required files
require_once $basePath . 'config/database.php';
require_once $basePath . 'config/functions.php';
require_once $basePath . 'config/session.php';

// Get user data
$currentUser = null;
$userType = '';
$pageTitle = isset($pageTitle) ? $pageTitle : 'Dashboard';

if (isset($_SESSION['user_id'])) {
    $currentUser = getCurrentUser($pdo);
    $userType = $_SESSION['user_type'] ?? '';
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);

// Get notification count
$notificationCount = 0;
$notifications = [];

if ($isLoggedIn && $currentUser) {
    $notificationCount = getUnreadNotificationsCount($pdo, $currentUser['user_id']);
    $notifications = getUserNotifications($pdo, $currentUser['user_id'], 5);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - KCA University CAMS</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo $basePath; ?>assets/images/favicon.ico">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo $basePath; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>assets/css/dashboard.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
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
            
            --sidebar-width: 260px;
            --sidebar-collapsed-width: 70px;
            --header-height: 70px;
        }
        
        /* Header Styles */
        .top-header {
            background: white;
            padding: 0 25px;
            height: var(--header-height);
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(44, 62, 80, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--primary-color);
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .sidebar-toggle:hover {
            background-color: var(--light-bg);
            color: var(--accent-color);
        }
        
        .page-title {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
            letter-spacing: -0.5px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        /* Search Box */
        .search-box {
            position: relative;
        }
        
        .search-input {
            padding: 10px 15px 10px 40px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            width: 280px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: var(--light-bg);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            width: 320px;
            background: white;
        }
        
        .search-btn {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
        }
        
        /* Notification Bell */
        .notification-dropdown {
            position: relative;
        }
        
        .notification-btn {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--primary-color);
            cursor: pointer;
            padding: 8px;
            position: relative;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .notification-btn:hover {
            background-color: var(--light-bg);
            color: var(--accent-color);
        }
        
        .notification-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid white;
        }
        
        .notification-menu {
            position: absolute;
            top: 100%;
            right: 0;
            width: 380px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(44, 62, 80, 0.15);
            display: none;
            z-index: 1001;
            border: 1px solid var(--border-color);
            overflow: hidden;
            margin-top: 10px;
        }
        
        .notification-menu.show {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .notification-header {
            padding: 15px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--light-bg);
        }
        
        .notification-header h4 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .mark-all-read {
            font-size: 0.85rem;
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
            cursor: pointer;
            background: none;
            border: none;
        }
        
        .mark-all-read:hover {
            text-decoration: underline;
        }
        
        .notification-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .notification-item {
            display: flex;
            padding: 15px 20px;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            transition: background-color 0.2s;
            position: relative;
        }
        
        .notification-item:hover {
            background-color: var(--light-bg);
        }
        
        .notification-item.unread {
            background-color: #f0f7ff;
            border-left: 3px solid var(--accent-color);
        }
        
        .notification-item.unread:hover {
            background-color: #e8f0fe;
        }
        
        .notification-item.empty {
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            color: var(--text-muted);
            cursor: default;
        }
        
        .notification-item.empty i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--border-color);
        }
        
        .notification-icon {
            margin-right: 15px;
            font-size: 1.1rem;
            display: flex;
            align-items: flex-start;
            padding-top: 2px;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-content h6 {
            margin: 0 0 5px 0;
            color: var(--primary-color);
            font-size: 0.95rem;
            font-weight: 600;
        }
        
        .notification-content p {
            margin: 0 0 5px 0;
            color: var(--text-secondary);
            font-size: 0.85rem;
            line-height: 1.4;
        }
        
        .notification-content small {
            color: var(--text-muted);
            font-size: 0.75rem;
        }
        
        .notification-dot {
            position: absolute;
            top: 15px;
            right: 15px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--accent-color);
        }
        
        .notification-footer {
            padding: 15px 20px;
            text-align: center;
            border-top: 1px solid var(--border-color);
            background: var(--light-bg);
        }
        
        .notification-footer .view-all {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            background: none;
            border: none;
        }
        
        .notification-footer .view-all:hover {
            text-decoration: underline;
        }
        
        /* User Dropdown */
        .user-dropdown {
            position: relative;
        }
        
        .user-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            background: none;
            border: none;
            padding: 5px 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .user-btn:hover {
            background-color: var(--light-bg);
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            overflow: hidden;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-name {
            font-weight: 500;
            color: var(--primary-color);
            font-size: 0.95rem;
        }
        
        .user-btn i {
            color: var(--text-muted);
            font-size: 0.8rem;
            transition: transform 0.3s ease;
        }
        
        .user-btn.active i {
            transform: rotate(180deg);
        }
        
        .user-menu {
            position: absolute;
            top: 100%;
            right: 0;
            width: 300px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(44, 62, 80, 0.15);
            display: none;
            z-index: 1001;
            border: 1px solid var(--border-color);
            overflow: hidden;
            margin-top: 10px;
        }
        
        .user-menu.show {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        .user-info {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 15px;
            background: var(--light-bg);
        }
        
        .user-avatar-large {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .user-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-details {
            flex: 1;
        }
        
        .user-details h5 {
            margin: 0 0 5px 0;
            font-size: 1rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .user-role .badge {
            font-size: 0.7rem;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .user-email {
            margin: 5px 0 0 0;
            color: var(--text-secondary);
            font-size: 0.85rem;
            word-break: break-all;
        }
        
        .user-links {
            padding: 10px 0;
        }
        
        .user-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: var(--text-primary);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.95rem;
        }
        
        .user-link:hover {
            background-color: var(--light-bg);
            color: var(--accent-color);
        }
        
        .user-link i {
            width: 20px;
            text-align: center;
            color: var(--text-muted);
            font-size: 1rem;
        }
        
        .user-link:hover i {
            color: var(--accent-color);
        }
        
        .user-link.text-danger {
            color: var(--danger-color);
        }
        
        .user-link.text-danger:hover {
            background-color: #fee;
        }
        
        .user-link.text-danger i {
            color: var(--danger-color);
        }
        
        .dropdown-divider {
            height: 1px;
            background: var(--border-color);
            margin: 10px 0;
        }
        
        /* Content Area */
        .content-area {
            padding: 25px;
            background-color: #f0f2f5;
            min-height: calc(100vh - var(--header-height));
        }
        
        /* Breadcrumb */
        .breadcrumb-nav {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 5px rgba(44, 62, 80, 0.05);
            border: 1px solid var(--border-color);
        }
        
        .breadcrumb-nav ol {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
        }
        
        .breadcrumb-nav li {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--text-secondary);
        }
        
        .breadcrumb-nav li:not(:last-child):after {
            content: '/';
            margin-left: 10px;
            color: var(--text-muted);
        }
        
        .breadcrumb-nav li a {
            color: var(--accent-color);
            text-decoration: none;
        }
        
        .breadcrumb-nav li a:hover {
            text-decoration: underline;
        }
        
        .breadcrumb-nav li.active {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        /* Page Content */
        .page-content {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(44, 62, 80, 0.05);
            border: 1px solid var(--border-color);
        }
        
        /* Alerts */
        .alert {
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            color: #0f5132;
            background-color: #d1e7dd;
            border-color: #badbcc;
        }
        
        .alert-danger {
            color: #842029;
            background-color: #f8d7da;
            border-color: #f5c2c7;
        }
        
        .alert-warning {
            color: #664d03;
            background-color: #fff3cd;
            border-color: #ffecb5;
        }
        
        .alert-info {
            color: #055160;
            background-color: #cff4fc;
            border-color: #b6effb;
        }
        
        .alert i {
            font-size: 1.1rem;
        }
        
        .btn-close {
            margin-left: auto;
        }
        
        /* Dashboard Container */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
            background: #f0f2f5;
        }
        
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            margin-left: var(--sidebar-width);
            transition: margin-left 0.3s ease;
        }
        
        .main-content.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }
        
        /* Public Navigation */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(44, 62, 80, 0.1);
            padding: 15px 0;
        }
        
        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .logo img {
            height: 40px;
        }
        
        .nav-links {
            display: flex;
            list-style: none;
            gap: 20px;
            align-items: center;
            margin: 0;
            padding: 0;
        }
        
        .nav-links a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .nav-links a:hover {
            color: var(--accent-color);
        }
        
        .btn-login, .btn-register {
            padding: 8px 20px;
            border-radius: 5px;
            font-weight: 500;
        }
        
        .btn-login {
            border: 2px solid var(--accent-color);
            color: var(--accent-color);
            background: transparent;
        }
        
        .btn-login:hover {
            background: var(--accent-color);
            color: white;
        }
        
        .btn-register {
            background: var(--accent-color);
            color: white;
            border: 2px solid var(--accent-color);
        }
        
        .btn-register:hover {
            background: #2980b9;
            border-color: #2980b9;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
            }
            
            .sidebar.collapsed {
                transform: translateX(-100%);
            }
            
            .search-input {
                width: 200px;
            }
            
            .search-input:focus {
                width: 250px;
            }
        }
        
        @media (max-width: 768px) {
            .header-right {
                gap: 10px;
            }
            
            .search-box {
                display: none;
            }
            
            .notification-menu {
                width: 320px;
                right: -80px;
            }
            
            .user-menu {
                width: 280px;
            }
            
            .page-title {
                font-size: 1.2rem;
            }
            
            .user-name {
                display: none;
            }
        }
        
        @media (max-width: 576px) {
            .notification-menu {
                width: 300px;
                right: -100px;
            }
            
            .content-area {
                padding: 15px;
            }
        }
    </style>
</head>
<body class="<?php echo $isLoggedIn ? 'dashboard-body' : 'public-body'; ?>">
    <?php if ($isLoggedIn): ?>
    <!-- DASHBOARD LAYOUT (LOGGED IN) -->
    <div class="dashboard-container">
        <!-- Sidebar will be included here -->
        <?php 
        // Determine correct path for sidebar
        $sidebarPath = '';
        if (strpos($_SERVER['PHP_SELF'], '/student/') !== false) {
            $sidebarPath = '../includes/sidebar.php';
        } elseif (strpos($_SERVER['PHP_SELF'], '/supervisor/') !== false) {
            $sidebarPath = '../includes/sidebar.php';
        } elseif (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
            $sidebarPath = '../includes/sidebar.php';
        } else {
            $sidebarPath = 'includes/sidebar.php';
        }
        
        if (file_exists($sidebarPath)) {
            include $sidebarPath;
        }
        ?>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title"><?php echo htmlspecialchars($pageTitle); ?></h1>
                </div>
                
                <div class="header-right">
                    <!-- Search Box -->
                    <div class="search-box">
                        <input type="text" placeholder="Search..." class="search-input" id="globalSearch">
                        <button class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    
                    <!-- Notifications -->
                    <div class="notification-dropdown">
                        <button class="notification-btn" id="notificationBtn">
                            <i class="fas fa-bell"></i>
                            <?php if ($notificationCount > 0): ?>
                                <span class="notification-badge"><?php echo $notificationCount; ?></span>
                            <?php endif; ?>
                        </button>
                        
                        <div class="notification-menu" id="notificationMenu">
                            <div class="notification-header">
                                <h4>Notifications (<?php echo $notificationCount; ?> unread)</h4>
                                <?php if ($notificationCount > 0): ?>
                                    <button class="mark-all-read" id="markAllRead">Mark all as read</button>
                                <?php endif; ?>
                            </div>
                            
                            <div class="notification-list" id="notificationList">
                                <?php if (empty($notifications)): ?>
                                    <div class="notification-item empty">
                                        <i class="fas fa-bell-slash"></i>
                                        <p>No notifications</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notification): ?>
                                        <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>" 
                                             data-id="<?php echo $notification['notification_id']; ?>">
                                            <div class="notification-icon">
                                                <?php
                                                $icon = 'fa-info-circle';
                                                $color = '#3498db';
                                                switch($notification['type']) {
                                                    case 'success': 
                                                        $icon = 'fa-check-circle'; 
                                                        $color = '#27ae60'; 
                                                        break;
                                                    case 'warning': 
                                                        $icon = 'fa-exclamation-triangle'; 
                                                        $color = '#f39c12'; 
                                                        break;
                                                    case 'error': 
                                                        $icon = 'fa-times-circle'; 
                                                        $color = '#e74c3c'; 
                                                        break;
                                                    case 'system': 
                                                        $icon = 'fa-cog'; 
                                                        $color = '#2c3e50'; 
                                                        break;
                                                    case 'reminder': 
                                                        $icon = 'fa-clock'; 
                                                        $color = '#9b59b6'; 
                                                        break;
                                                }
                                                ?>
                                                <i class="fas <?php echo $icon; ?>" style="color: <?php echo $color; ?>;"></i>
                                            </div>
                                            <div class="notification-content">
                                                <h6><?php echo htmlspecialchars($notification['title']); ?></h6>
                                                <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                                <small><?php echo time_ago($notification['created_at']); ?></small>
                                            </div>
                                            <?php if (!$notification['is_read']): ?>
                                                <span class="notification-dot"></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="notification-footer">
                                <a href="<?php echo $userType; ?>/notifications.php" class="view-all">View All Notifications</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- User Dropdown -->
                    <div class="user-dropdown">
                        <button class="user-btn" id="userMenuButton">
                            <div class="user-avatar">
                                <?php if ($currentUser && !empty($currentUser['profile_image']) && $currentUser['profile_image'] != 'default.png'): ?>
                                    <img src="<?php echo $basePath; ?>assets/uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($currentUser['first_name']); ?>">
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <span class="user-name">
                                <?php echo $currentUser ? htmlspecialchars($currentUser['first_name']) : 'User'; ?>
                            </span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        
                        <div class="user-menu" id="userMenu">
                            <div class="user-info">
                                <div class="user-avatar-large">
                                    <?php if ($currentUser && !empty($currentUser['profile_image']) && $currentUser['profile_image'] != 'default.png'): ?>
                                        <img src="<?php echo $basePath; ?>assets/uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($currentUser['first_name']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="user-details">
                                    <h5><?php echo $currentUser ? htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) : 'User'; ?></h5>
                                    <p class="user-role">
                                        <?php 
                                        $roleBadge = '';
                                        switch($userType) {
                                            case 'admin': 
                                                $roleBadge = '<span class="badge bg-danger">Administrator</span>'; 
                                                break;
                                            case 'supervisor': 
                                                $roleBadge = '<span class="badge bg-warning text-dark">Supervisor</span>'; 
                                                break;
                                            case 'student': 
                                                $roleBadge = '<span class="badge bg-primary">Student</span>'; 
                                                break;
                                        }
                                        echo $roleBadge;
                                        ?>
                                    </p>
                                    <p class="user-email"><?php echo $currentUser ? htmlspecialchars($currentUser['email']) : ''; ?></p>
                                </div>
                            </div>
                            
                            <div class="user-links">
                                <a href="<?php echo $userType; ?>/profile.php" class="user-link">
                                    <i class="fas fa-user-circle"></i> My Profile
                                </a>
                                <a href="<?php echo $userType; ?>/settings.php" class="user-link">
                                    <i class="fas fa-cog"></i> Account Settings
                                </a>
                                
                                <?php if ($userType == 'student'): ?>
                                    <a href="<?php echo $basePath; ?>student/documents.php" class="user-link">
                                        <i class="fas fa-file-alt"></i> My Documents
                                    </a>
                                    <a href="<?php echo $basePath; ?>student/attendance.php" class="user-link">
                                        <i class="fas fa-calendar-check"></i> Attendance
                                    </a>
                                <?php elseif ($userType == 'supervisor'): ?>
                                    <a href="<?php echo $basePath; ?>supervisor/students.php" class="user-link">
                                        <i class="fas fa-users"></i> My Students
                                    </a>
                                    <a href="<?php echo $basePath; ?>supervisor/evaluations.php" class="user-link">
                                        <i class="fas fa-clipboard-check"></i> Evaluations
                                    </a>
                                <?php elseif ($userType == 'admin'): ?>
                                    <a href="<?php echo $basePath; ?>admin/users.php" class="user-link">
                                        <i class="fas fa-users-cog"></i> User Management
                                    </a>
                                    <a href="<?php echo $basePath; ?>admin/reports.php" class="user-link">
                                        <i class="fas fa-chart-bar"></i> Reports
                                    </a>
                                <?php endif; ?>
                                
                                <div class="dropdown-divider"></div>
                                
                                <a href="<?php echo $basePath; ?>logout.php" class="user-link text-danger">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Main Content Area -->
            <main class="content-area">
                <!-- Flash Messages -->
                <?php 
                if (function_exists('displayFlash')) {
                    displayFlash(); 
                }
                ?>
                
                <!-- Breadcrumb -->
                <?php if (isset($breadcrumb) && !empty($breadcrumb)): ?>
                    <nav class="breadcrumb-nav">
                        <ol>
                            <li><a href="<?php echo $userType; ?>/index.php"><i class="fas fa-home"></i> Dashboard</a></li>
                            <?php foreach ($breadcrumb as $item): ?>
                                <li><?php echo htmlspecialchars($item); ?></li>
                            <?php endforeach; ?>
                            <li class="active"><?php echo htmlspecialchars($pageTitle); ?></li>
                        </ol>
                    </nav>
                <?php endif; ?>
                
                <!-- Page Content -->
                <div class="page-content">
    
    <?php else: ?>
    <!-- PUBLIC LAYOUT (NOT LOGGED IN) -->
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <img src="<?php echo $basePath; ?>assets/images/logo.png" alt="KCA University Logo">
                <span>CAMS</span>
            </div>
            <ul class="nav-links">
                <li><a href="<?php echo $basePath; ?>index.php">Home</a></li>
                <li><a href="<?php echo $basePath; ?>index.php#about">About</a></li>
                <li><a href="<?php echo $basePath; ?>index.php#features">Features</a></li>
                <li><a href="<?php echo $basePath; ?>login.php" class="btn-login">Login</a></li>
                <li><a href="<?php echo $basePath; ?>register.php" class="btn-register">Register</a></li>
            </ul>
        </div>
    </nav>
    
    <main>
        <!-- Flash Messages -->
        <?php 
        if (function_exists('displayFlash')) {
            displayFlash(); 
        }
        ?>
        
        <!-- Public page content will go here -->
        
    <?php endif; ?>
    
    <!-- JavaScript for dropdown functionality -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // User dropdown toggle
            const userMenuButton = document.getElementById('userMenuButton');
            const userMenu = document.getElementById('userMenu');
            
            if (userMenuButton && userMenu) {
                userMenuButton.addEventListener('click', function(e) {
                    e.stopPropagation();
                    userMenu.classList.toggle('show');
                    this.classList.toggle('active');
                });
            }
            
            // Notification dropdown toggle
            const notificationBtn = document.getElementById('notificationBtn');
            const notificationMenu = document.getElementById('notificationMenu');
            
            if (notificationBtn && notificationMenu) {
                notificationBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    notificationMenu.classList.toggle('show');
                });
            }
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function(e) {
                if (userMenu && !userMenu.contains(e.target) && !userMenuButton.contains(e.target)) {
                    userMenu.classList.remove('show');
                    if (userMenuButton) userMenuButton.classList.remove('active');
                }
                
                if (notificationMenu && !notificationMenu.contains(e.target) && !notificationBtn.contains(e.target)) {
                    notificationMenu.classList.remove('show');
                }
            });
            
            // Sidebar toggle
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (sidebarToggle && sidebar && mainContent) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('collapsed');
                    mainContent.classList.toggle('expanded');
                    
                    // Save state to localStorage
                    const isCollapsed = sidebar.classList.contains('collapsed');
                    localStorage.setItem('sidebarCollapsed', isCollapsed);
                });
                
                // Load saved sidebar state
                const savedState = localStorage.getItem('sidebarCollapsed');
                if (savedState === 'true') {
                    sidebar.classList.add('collapsed');
                    mainContent.classList.add('expanded');
                }
            }
            
            // Mark notification as read when clicked
            document.querySelectorAll('.notification-item').forEach(item => {
                item.addEventListener('click', function() {
                    const notificationId = this.dataset.id;
                    if (notificationId && this.classList.contains('unread')) {
                        markNotificationAsRead(notificationId);
                        this.classList.remove('unread');
                        this.classList.add('read');
                        const dot = this.querySelector('.notification-dot');
                        if (dot) dot.remove();
                        
                        // Update badge count
                        const badge = document.querySelector('.notification-badge');
                        if (badge) {
                            const count = parseInt(badge.textContent);
                            if (count > 1) {
                                badge.textContent = count - 1;
                            } else {
                                badge.remove();
                            }
                        }
                    }
                });
            });
            
            // Mark all as read
            const markAllBtn = document.getElementById('markAllRead');
            if (markAllBtn) {
                markAllBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    fetch('<?php echo $basePath; ?>api/notifications.php?action=mark_all_read', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.querySelectorAll('.notification-item.unread').forEach(item => {
                                item.classList.remove('unread');
                                item.classList.add('read');
                                const dot = item.querySelector('.notification-dot');
                                if (dot) dot.remove();
                            });
                            
                            const badge = document.querySelector('.notification-badge');
                            if (badge) badge.remove();
                            
                            markAllBtn.style.display = 'none';
                        }
                    });
                });
            }
            
            // Global search functionality
            const searchInput = document.getElementById('globalSearch');
            if (searchInput) {
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        const query = this.value.trim();
                        if (query) {
                            window.location.href = '<?php echo $userType; ?>/search.php?q=' + encodeURIComponent(query);
                        }
                    }
                });
            }
        });
        
        function markNotificationAsRead(notificationId) {
            fetch('<?php echo $basePath; ?>api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'mark_as_read',
                    notification_id: notificationId
                })
            }).catch(error => console.error('Error:', error));
        }
        
        function timeAgo(datetime) {
            const date = new Date(datetime);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);
            
            if (diff < 60) return 'Just now';
            if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
            if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
            if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
            return date.toLocaleDateString();
        }
    </script>