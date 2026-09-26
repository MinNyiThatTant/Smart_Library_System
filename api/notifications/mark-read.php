<?php
/**
 * API: Mark Notification as Read
 * POST /api/notifications/mark-read.php
 * Body: { id: 1 } or { all: 1 }
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Notification.php';

require_login();

try {
    // ✅ CSRF — both ways
    $csrfToken = $_POST['csrf_token'] 
              ?? $_SERVER['HTTP_X_CSRF_TOKEN'] 
              ?? '';
    
    if (!verify_csrf_token($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    $userId = get_user_id();
    $notifModel = new Notification();
    
    // ✅ Mark all
    if (isset($_POST['all']) && $_POST['all'] == '1') {
        $count = $notifModel->markAllAsRead($userId);
        echo json_encode([
            'success' => true,
            'message' => "Marked $count notifications as read",
            'count' => $count
        ]);
        exit;
    }
    
    // ✅ Mark one
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Notification ID required']);
        exit;
    }
    
    $result = $notifModel->markAsRead($id, $userId);
    
    echo json_encode([
        'success' => (bool)$result,
        'message' => $result ? 'Marked as read' : 'Failed to mark'
    ]);
    
} catch (Exception $e) {
    error_log("Mark read error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}