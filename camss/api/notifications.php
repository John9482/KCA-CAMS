<?php
/**
 * CAMS - Notifications API
 * Handles all notification-related operations
 */

session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/constants.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$user = getCurrentUser($pdo);
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'No action specified']);
    exit();
}

// Handle different actions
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
        // Server-Sent Events stream
        streamNotifications($pdo, $user);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Get all notifications for user with pagination
 */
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
            $notification['time_ago'] = time_ago($notification['created_at']);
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

/**
 * Get unread notifications count
 */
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

/**
 * Get latest notifications
 */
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
            $notification['time_ago'] = time_ago($notification['created_at']);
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

/**
 * Mark notification as read
 */
function markAsRead($pdo, $user) {
    try {
        // Verify CSRF token for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                echo json_encode(['success' => false, 'message' => 'Invalid security token']);
                return;
            }
        }
        
        $notificationId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['notification_id']) ? (int)$_POST['notification_id'] : 0);
        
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

/**
 * Mark all notifications as read
 */
function markAllAsRead($pdo, $user) {
    try {
        // Verify CSRF token for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                echo json_encode(['success' => false, 'message' => 'Invalid security token']);
                return;
            }
        }
        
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

/**
 * Delete notification
 */
function deleteNotification($pdo, $user) {
    try {
        // Verify CSRF token for POST requests
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        $notificationId = isset($_POST['notification_id']) ? (int)$_POST['notification_id'] : 0;
        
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

/**
 * Clear all notifications
 */
function clearAllNotifications($pdo, $user) {
    try {
        // Verify CSRF token for POST requests
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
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

/**
 * Get notification settings
 */
function getNotificationSettings($pdo, $user) {
    try {
        // Get settings from database or use defaults
        $stmt = $pdo->prepare("
            SELECT setting_key, setting_value 
            FROM user_settings 
            WHERE user_id = ? AND setting_key LIKE 'notification_%'
        ");
        $stmt->execute([$user['user_id']]);
        $dbSettings = $stmt->fetchAll();
        
        // Default settings
        $defaultSettings = [
            'sound_enabled' => true,
            'desktop_enabled' => true,
            'email_enabled' => false,
            'frequency' => 'realtime',
            'types_system' => true,
            'types_reminder' => true,
            'types_updates' => true,
            'types_messages' => true
        ];
        
        $settings = $defaultSettings;
        
        // Override with database settings
        foreach ($dbSettings as $dbSetting) {
            $key = str_replace('notification_', '', $dbSetting['setting_key']);
            $value = $dbSetting['setting_value'];
            
            // Convert string to appropriate type
            if ($value === 'true' || $value === 'false') {
                $value = $value === 'true';
            }
            
            $settings[$key] = $value;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $settings
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getNotificationSettings: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Save notification settings
 */
function saveNotificationSettings($pdo, $user) {
    try {
        // Verify CSRF token
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        $settings = isset($_POST['settings']) ? json_decode($_POST['settings'], true) : null;
        
        if (!$settings || !is_array($settings)) {
            echo json_encode(['success' => false, 'message' => 'Invalid settings data']);
            return;
        }
        
        // Begin transaction
        $pdo->beginTransaction();
        
        // Delete existing notification settings
        $stmt = $pdo->prepare("
            DELETE FROM user_settings 
            WHERE user_id = ? AND setting_key LIKE 'notification_%'
        ");
        $stmt->execute([$user['user_id']]);
        
        // Insert new settings
        $stmt = $pdo->prepare("
            INSERT INTO user_settings (user_id, setting_key, setting_value) 
            VALUES (?, ?, ?)
        ");
        
        foreach ($settings as $key => $value) {
            $key = 'notification_' . $key;
            $value = is_bool($value) ? ($value ? 'true' : 'false') : (string)$value;
            
            $stmt->execute([$user['user_id'], $key, $value]);
        }
        
        $pdo->commit();
        
        logActivity($pdo, 'notification_settings_saved', "Saved notification settings", $user['user_id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Notification settings saved'
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        logActivity($pdo, 'api_error', 'Error in saveNotificationSettings: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Server-Sent Events stream for real-time notifications
 */
function streamNotifications($pdo, $user) {
    // Set headers for SSE
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('X-Accel-Buffering: no'); // Disable buffering for Nginx
    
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
                    $notification['time_ago'] = time_ago($notification['created_at']);
                    
                    echo "id: {$notification['notification_id']}\n";
                    echo "event: notification\n";
                    echo "data: " . json_encode($notification) . "\n\n";
                    
                    $lastNotificationId = $notification['notification_id'];
                }
                
                ob_flush();
                flush();
                
            } catch (Exception $e) {
                // Log error but continue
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

/**
 * Format time ago string
 */
function time_ago($datetime) {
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