<?php
/**
 * API: Members (CRUD)
 * 
 * GET    /api/members/index.php?id={id}    → Get one
 * POST   /api/members/index.php            → Create
 * PUT    /api/members/index.php?id={id}    → Update
 * DELETE /api/members/index.php?id={id}    → Delete
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/User.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$memberModel = new Member();
$userModel = new User();
$method = $_SERVER['REQUEST_METHOD'];

// Method Override
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

// Get ID
$id = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
}

try {
    // ============================================
    // ✅ GET
    // ============================================
    if ($method === 'GET') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Member ID required']);
            exit;
        }
        
        $member = $memberModel->getById($id);
        if (!$member) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Member not found']);
            exit;
        }
        
        echo json_encode(['success' => true, 'data' => $member]);
        exit;
    }
    
    // ============================================
    // ✅ CSRF Verify
    // ============================================
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // ============================================
    // ✅ DELETE
    // ============================================
    if ($method === 'DELETE') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Member ID required']);
            exit;
        }
        
        // ✅ Permission check
        if (!has_permission('delete_member')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'You do not have permission to delete members']);
            exit;
        }
        
        $member = $memberModel->getById($id);
        if (!$member) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Member not found']);
            exit;
        }
        
        // ✅ Cannot delete self
        if ($member['user_id'] == get_user_id()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'You cannot delete your own account']);
            exit;
        }
        
        // ✅ Cannot delete admin/super_admin (unless super_admin)
        if (in_array($member['role'] ?? '', ['admin', 'super_admin'])) {
            if (!has_role('super_admin')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Cannot delete admin/super_admin']);
                exit;
            }
        }
        
        $result = $memberModel->delete($id);
        
        if ($result) {
            log_activity(get_user_id(), 'delete_member', "Deleted member: {$member['full_name']}");
            echo json_encode(['success' => true, 'message' => 'Member deleted successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to delete member']);
        }
        exit;
    }
    
    // ============================================
    // ✅ PUT — Update
    // ============================================
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Member ID required']);
            exit;
        }
        
        // ✅ Update logic (edit.php မှာ handle လုပ်ပြီးသား)
        echo json_encode(['success' => false, 'message' => 'Use edit.php for updates']);
        exit;
    }
    
    // ============================================
    // ✅ POST — Create (register.php handle)
    // ============================================
    if ($method === 'POST') {
        echo json_encode(['success' => false, 'message' => 'Use register.php for new members']);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    error_log("Members API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}