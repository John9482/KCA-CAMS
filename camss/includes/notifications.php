<?php
/**
 * CAMS - Notifications API
 * Handles all notification-related operations
 */

session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/constants.php';

// Set header to return JSON for API calls
if (isset($_GET['action']) || isset($_POST['action'])) {
    header('Content-Type: application/json');
}

// Check if user is logged in for API calls
if ((isset($_GET['action']) || isset($_POST['action'])) && !isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$user = isset($_SESSION['user_id']) ? getCurrentUser($pdo) : null;
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

if (!empty($action)) {
    // Handle API requests
    switch ($action) {
        case 'get_all':
            getAllNotifications($pdo, $user);
            break;
            
        case 'get_unread_count':
            getUnreadCount($pdo, $user);
            break;
            
        case 'get_latest':
            getLatestNotifications($pdo, $user);
            break;
            
        case 'mark_as_read':
            markAsRead($pdo, $user);
            break;
            
        case 'mark_all_read':
            markAllAsRead($pdo, $user);
            break;
            
        case 'delete':
            deleteNotification($pdo, $user);
            break;
            
        case 'clear_all':
            clearAllNotifications($pdo, $user);
            break;
            
        case 'get_settings':
            getNotificationSettings($pdo, $user);
            break;
            
        case 'save_settings':
            saveNotificationSettings($pdo, $user);
            break;
            
        case 'stream':
            streamNotifications($pdo, $user);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
    exit();
}

/**
 * Display notifications popup (for regular page inclusion)
 */
function displayNotificationPopup($pdo, $userId) {
    $notifications = getUserNotifications($pdo, $userId, 10);
    $unreadCount = getUnreadNotificationsCount($pdo, $userId);
    $basePath = getUserBasePath();
    
    ob_start();
    ?>
    <div class="notification-popup" id="notificationPopup">
        <div class="notification-header">
            <h5>
                <i class="fas fa-bell me-2"></i>Notifications
            </h5>
            <?php if ($unreadCount > 0): ?>
                <button class="btn btn-sm btn-primary mark-all-read">
                    <i class="fas fa-check-double me-1"></i>Mark all as read
                </button>
            <?php endif; ?>
        </div>
        
        <div class="notification-list">
            <?php if (empty($notifications)): ?>
                <div class="empty-notifications">
                    <i class="fas fa-bell-slash fa-3x mb-3"></i>
                    <p class="text-muted">No notifications</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>" 
                         data-id="<?php echo $notification['notification_id']; ?>"
                         onclick="handleNotificationClick(this, <?php echo $notification['notification_id']; ?>)">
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
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i><?php echo timeAgo($notification['created_at']); ?>
                            </small>
                        </div>
                        <?php if (!$notification['is_read']): ?>
                            <span class="unread-dot"></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="notification-footer">
            <a href="<?php echo $basePath; ?>notifications.php" class="view-all">
                <i class="fas fa-arrow-right me-1"></i>View all notifications
            </a>
        </div>
    </div>
    
    <style>
        .notification-popup {
            position: fixed;
            top: 70px;
            right: 20px;
            width: 380px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            z-index: 9999;
            display: none;
            border: 1px solid #e9ecef;
            overflow: hidden;
        }
        
        .notification-popup.show {
            display: block;
            animation: slideInNotification 0.3s ease;
        }
        
        @keyframes slideInNotification {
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
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8f9fa;
        }
        
        .notification-header h5 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .notification-header .btn-sm {
            padding: 4px 10px;
            font-size: 0.8rem;
        }
        
        .notification-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .notification-item {
            display: flex;
            padding: 15px 20px;
            border-bottom: 1px solid #f1f1f1;
            cursor: pointer;
            transition: background-color 0.2s;
            position: relative;
        }
        
        .notification-item:hover {
            background-color: #f8f9fa;
        }
        
        .notification-item.unread {
            background-color: #f0f7ff;
        }
        
        .notification-item.unread:hover {
            background-color: #e8f0fe;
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
            color: #2c3e50;
            font-size: 0.95rem;
            font-weight: 600;
        }
        
        .notification-content p {
            margin: 0 0 5px 0;
            color: #6c757d;
            font-size: 0.85rem;
            line-height: 1.4;
        }
        
        .notification-content small {
            color: #95a5a6;
            font-size: 0.75rem;
        }
        
        .unread-dot {
            position: absolute;
            top: 15px;
            right: 15px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #3498db;
        }
        
        .empty-notifications {
            padding: 40px 20px;
            text-align: center;
            color: #95a5a6;
        }
        
        .empty-notifications i {
            color: #dee2e6;
        }
        
        .notification-footer {
            padding: 15px 20px;
            text-align: center;
            border-top: 1px solid #e9ecef;
            background: #f8f9fa;
        }
        
        .notification-footer .view-all {
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s;
        }
        
        .notification-footer .view-all:hover {
            color: #2c3e50;
            text-decoration: underline;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            border: 2px solid white;
        }
    </style>
    
    <script>
        function handleNotificationClick(element, id) {
            if (element.classList.contains('unread')) {
                markNotificationAsRead(id);
                element.classList.remove('unread');
                element.classList.add('read');
                const dot = element.querySelector('.unread-dot');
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
            
            // Navigate based on notification type (if needed)
            // You can add custom navigation logic here
        }
        
        function markNotificationAsRead(id) {
            fetch('../api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'mark_as_read',
                    notification_id: id
                })
            }).catch(error => console.error('Error:', error));
        }
    </script>
    <?php
    return ob_get_clean();
}

// API Functions

function getAllNotifications($pdo, $user) {
    try {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = ($page - 1) * $limit;
        
        $type = isset($_GET['type']) ? $_GET['type'] : null;
        $read = isset($_GET['read']) ? (int)$_GET['read'] : null;
        
        // Build query
        $sql = "SELECT * FROM notifications WHERE user_id = ?";
        $params = [$user['user_id']];
        
        if ($type) {
            $sql .= " AND type = ?";
            $params[] = $type;
        }
        
        if ($read !== null) {
            $sql .= " AND is_read = ?";
            $params[] = $read;
        }
        
        // Get total count
        $countSql = str_replace("SELECT *", "SELECT COUNT(*) as count", $sql);
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalCount = $stmt->fetch()['count'];
        
        // Get paginated results
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $notifications = $stmt->fetchAll();
        
        // Format timestamps
        foreach ($notifications as &$notification) {
            $notification['time_ago'] = timeAgo($notification['created_at']);
            $notification['formatted_date'] = date('Y-m-d H:i:s', strtotime($notification['created_at']));
        }
        
        echo json_encode([
            'success' => true,
            'data' => $notifications,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $totalCount,
                'total_pages' => ceil($totalCount / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getAllNotifications: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

function getUnreadCount($pdo, $user) {
    try {
        $count = getUnreadNotificationsCount($pdo, $user['user_id']);
        
        echo json_encode([
            'success' => true,
            'unread_count' => $count
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getUnreadCount: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

function getLatestNotifications($pdo, $user) {
    try {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        
        $stmt = $pdo->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$user['user_id'], $limit]);
        $notifications = $stmt->fetchAll();
        
        // Format timestamps
        foreach ($notifications as &$notification) {
            $notification['time_ago'] = timeAgo($notification['created_at']);
            $notification['formatted_date'] = date('Y-m-d H:i:s', strtotime($notification['created_at']));
        }
        
        // Get unread count
        $unreadCount = getUnreadNotificationsCount($pdo, $user['user_id']);
        
        echo json_encode([
            'success' => true,
            'unread_count' => $unreadCount,
            'notifications' => $notifications
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getLatestNotifications: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

function markAsRead($pdo, $user) {
    try {
        // Verify CSRF token for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $notificationId = isset($input['notification_id']) ? (int)$input['notification_id'] : 0;
            
            if (!$notificationId) {
                $notificationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            }
        } else {
            $notificationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        }
        
        if (!$notificationId) {
            echo json_encode(['success' => false, 'message' => 'Notification ID is required']);
            return;
        }
        
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE notification_id = ? AND user_id = ?
        ");
        $stmt->execute([$notificationId, $user['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            logActivity($pdo, 'notification_read', "Marked notification $notificationId as read", $user['user_id']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Notification not found']);
        }
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in markAsRead: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

function markAllAsRead($pdo, $user) {
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$user['user_id']]);
        
        $count = $stmt->rowCount();
        
        if ($count > 0) {
            logActivity($pdo, 'notifications_all_read', "Marked all notifications as read", $user['user_id']);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'All notifications marked as read',
            'count' => $count
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in markAllAsRead: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

function deleteNotification($pdo, $user) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $notificationId = isset($input['notification_id']) ? (int)$input['notification_id'] : 0;
        
        if (!$notificationId) {
            echo json_encode(['success' => false, 'message' => 'Notification ID is required']);
            return;
        }
        
        $stmt = $pdo->prepare("
            DELETE FROM notifications 
            WHERE notification_id = ? AND user_id = ?
        ");
        $stmt->execute([$notificationId, $user['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            logActivity($pdo, 'notification_deleted', "Deleted notification $notificationId", $user['user_id']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Notification deleted'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Notification not found']);
        }
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in deleteNotification: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

function clearAllNotifications($pdo, $user) {
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        
        $count = $stmt->rowCount();
        
        logActivity($pdo, 'notifications_cleared', "Cleared all notifications", $user['user_id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'All notifications cleared',
            'count' => $count
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in clearAllNotifications: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

function streamNotifications($pdo, $user) {
    // Set headers for SSE
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('X-Accel-Buffering: no');
    
    // Disable time limit
    set_time_limit(0);
    
    // Get last event ID from client
    $lastEventId = isset($_SERVER['HTTP_LAST_EVENT_ID']) ? intval($_SERVER['HTTP_LAST_EVENT_ID']) : 0;
    
    // Initial ping
    echo "event: ping\n";
    echo "data: " . json_encode(['time' => time()]) . "\n\n";
    ob_flush();
    flush();
    
    $lastCheck = time();
    $lastNotificationId = $lastEventId;
    
    while (true) {
        // Check for new notifications every 5 seconds
        if (time() - $lastCheck >= 5) {
            try {
                // Get notifications newer than last seen
                $stmt = $pdo->prepare("
                    SELECT * FROM notifications 
                    WHERE user_id = ? AND notification_id > ?
                    ORDER BY created_at ASC
                ");
                $stmt->execute([$user['user_id'], $lastNotificationId]);
                $notifications = $stmt->fetchAll();
                
                foreach ($notifications as $notification) {
                    $notification['time_ago'] = timeAgo($notification['created_at']);
                    
                    echo "id: {$notification['notification_id']}\n";
                    echo "event: notification\n";
                    echo "data: " . json_encode($notification) . "\n\n";
                    
                    $lastNotificationId = $notification['notification_id'];
                }
                
                ob_flush();
                flush();
                
            } catch (Exception $e) {
                error_log("SSE Error: " . $e->getMessage());
            }
            
            $lastCheck = time();
        }
        
        // Sleep to prevent CPU overload
        sleep(1);
        
        // Check if connection is aborted
        if (connection_aborted()) {
            break;
        }
    }
}

// Helper function to get user's base path
function getUserBasePath() {
    $scriptPath = $_SERVER['PHP_SELF'];
    if (strpos($scriptPath, '/student/') !== false) {
        return 'student';
    } elseif (strpos($scriptPath, '/supervisor/') !== false) {
        return 'supervisor';
    } elseif (strpos($scriptPath, '/admin/') !== false) {
        return 'admin';
    }
    return '';
}

// Helper function for time ago
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins == 1 ? '' : 's') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours == 1 ? '' : 's') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days == 1 ? '' : 's') . ' ago';
    } else {
        return date('M j, Y', $time);
    }
}
?>