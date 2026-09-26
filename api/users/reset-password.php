<?php
/**
 * API: Reset User Password (Admin only)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/User.php';

require_login();

if (!has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

try {
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    $userId = (int)($_POST['user_id'] ?? 0);
    $newPassword = trim($_POST['new_password'] ?? '');
    
    if (!$userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        exit;
    }
    
    if (strlen($newPassword) < 5) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Password must be at least 5 characters']);
        exit;
    }
    
    $userModel = new User();
    $user = $userModel->getById($userId);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // ✅ Update password
    $updated = $userModel->update($userId, ['password' => $newPassword]);
    
    if ($updated) {
        log_activity(
            get_user_id(), 
            'reset_user_password', 
            "Reset password for user: {$user['full_name']} ({$user['username']})"
        );
        
        echo json_encode([
            'success' => true,
            'message' => "Password reset successfully for {$user['full_name']}"
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to reset password']);
    }
    
} catch (Exception $e) {
    error_log("Reset password error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}