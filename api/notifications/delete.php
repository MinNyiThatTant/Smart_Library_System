<?php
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
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    $userId = get_user_id();
    $notifModel = new Notification();
    
    if (isset($_POST['all_read']) && $_POST['all_read'] == '1') {
        $count = $notifModel->deleteAllRead($userId);
        echo json_encode(['success' => true, 'message' => "Deleted $count notifications"]);
        exit;
    }
    
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID required']);
        exit;
    }
    
    $result = $notifModel->delete($id, $userId);
    echo json_encode(['success' => $result, 'message' => $result ? 'Deleted' : 'Failed']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}