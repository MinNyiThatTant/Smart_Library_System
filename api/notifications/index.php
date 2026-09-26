<?php
/**
 * API: Notifications List
 * GET /api/notifications/index.php?unread=1&limit=20
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Notification.php';

require_login();

try {
    $userId = get_user_id();
    $limit = (int)($_GET['limit'] ?? 20);
    $unreadOnly = isset($_GET['unread']) && $_GET['unread'] == '1';
    
    $notifModel = new Notification();
    $notifications = $notifModel->getUserNotifications($userId, $limit, $unreadOnly);
    $unreadCount = $notifModel->getUnreadCount($userId);
    
    echo json_encode([
        'success' => true,
        'data' => $notifications,
        'unread_count' => $unreadCount
    ]);
    
} catch (Exception $e) {
    error_log("Notifications API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}