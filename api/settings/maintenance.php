<?php
/**
 * API: Toggle Maintenance Mode
 * POST /api/settings/maintenance.php
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/maintenance.php';

require_login();

if (!has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

try {
    // ✅ CSRF verify
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    $action = $_POST['action'] ?? '';
    $message = trim($_POST['message'] ?? '');
    
    if ($action === 'enable') {
        if (enable_maintenance_mode($message ?: null)) {
            echo json_encode([
                'success' => true,
                'message' => 'Maintenance mode enabled',
                'status' => 'enabled'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to enable']);
        }
        
    } elseif ($action === 'disable') {
        if (disable_maintenance_mode()) {
            echo json_encode([
                'success' => true,
                'message' => 'Maintenance mode disabled',
                'status' => 'disabled'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to disable']);
        }
        
    } elseif ($action === 'status') {
        echo json_encode([
            'success' => true,
            'status' => is_maintenance_mode() ? 'enabled' : 'disabled',
            'message' => get_maintenance_message()
        ]);
        
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    error_log("Maintenance API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}