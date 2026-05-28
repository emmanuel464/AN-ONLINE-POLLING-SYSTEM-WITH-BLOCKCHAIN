<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$db = new Database();
$user_id = $_SESSION['user_id'];

header('Content-Type: application/json');

// Handle different actions
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        getNotifications($db, $user_id);
        break;
        
    case 'mark_read':
        markNotificationRead($db, $user_id);
        break;
        
    case 'mark_all_read':
        markAllNotificationsRead($db, $user_id);
        break;
        
    case 'count_unread':
        getUnreadCount($db, $user_id);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}

function getNotifications($db, $user_id) {
    $limit = $_GET['limit'] ?? 10;
    $offset = $_GET['offset'] ?? 0;
    $unread_only = isset($_GET['unread_only']) && $_GET['unread_only'] === 'true';
    
    try {
        $conn = $db->getConnection();
        $where_clause = "WHERE (user_id = ? OR is_global = 1)";
        $params = [$user_id];
        
        if ($unread_only) {
            $where_clause .= " AND is_read = 0";
        }
        
        $where_clause .= " AND (expires_at IS NULL OR expires_at > NOW())";
        
        $stmt = $conn->prepare("
            SELECT id, type, title, message, is_read, is_global, created_at,
                   CASE WHEN user_id IS NULL THEN 1 ELSE 0 END as is_system
            FROM notifications 
            $where_clause 
            ORDER BY is_read ASC, created_at DESC 
            LIMIT ? OFFSET ?
        ");
        
        $params[] = (int)$limit;
        $params[] = (int)$offset;
        $stmt->execute($params);
        
        $notifications = $stmt->fetchAll();
        
        // Format timestamps
        foreach ($notifications as &$notification) {
            $notification['created_at_formatted'] = timeAgo($notification['created_at']);
            $notification['created_at_full'] = date('M d, Y H:i', strtotime($notification['created_at']));
        }
        
        echo json_encode([
            'success' => true,
            'notifications' => $notifications,
            'count' => count($notifications)
        ]);
        
    } catch (Exception $e) {
        error_log("Get notifications error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch notifications']);
    }
}

function markNotificationRead($db, $user_id) {
    $notification_id = $_POST['notification_id'] ?? null;
    
    if (!$notification_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Notification ID required']);
        return;
    }
    
    try {
        $result = $db->markNotificationRead($notification_id, $user_id);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Notification not found or access denied']);
        }
        
    } catch (Exception $e) {
        error_log("Mark notification read error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Failed to mark notification as read']);
    }
}

function markAllNotificationsRead($db, $user_id) {
    try {
        $conn = $db->getConnection();
        $stmt = $conn->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE (user_id = ? OR is_global = 1) AND is_read = 0
        ");
        
        $stmt->execute([$user_id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'All notifications marked as read',
            'affected_rows' => $stmt->rowCount()
        ]);
        
    } catch (Exception $e) {
        error_log("Mark all notifications read error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Failed to mark all notifications as read']);
    }
}

function getUnreadCount($db, $user_id) {
    try {
        $conn = $db->getConnection();
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE (user_id = ? OR is_global = 1) 
            AND is_read = 0 
            AND (expires_at IS NULL OR expires_at > NOW())
        ");
        
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'unread_count' => (int)$result['count']
        ]);
        
    } catch (Exception $e) {
        error_log("Get unread count error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Failed to get unread count']);
    }
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . 'm ago';
    if ($time < 86400) return floor($time/3600) . 'h ago';
    if ($time < 2592000) return floor($time/86400) . 'd ago';
    if ($time < 31536000) return floor($time/2592000) . 'mo ago';
    return floor($time/31536000) . 'y ago';
}
?>
