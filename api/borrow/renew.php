<?php
/**
 * API: Renew Book
 * POST /api/borrow/renew.php?id={id}
 * 
 * Permission:
 * - Librarian/Admin/Super Admin: any borrowing
 * - User (Teacher/Student): own borrowing only
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Borrow.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/Setting.php';

require_login();

$borrowModel = new Borrow();
$memberModel = new Member();
$method = $_SERVER['REQUEST_METHOD'];

// ✅ Method Override — POST + _method=PUT
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

// ✅ Get ID — query string OR POST OR URL path
$id = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
} else {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#/api/borrow/(\d+)/renew#', $requestUri, $matches)) {
        $id = (int)$matches[1];
    }
}

try {
    // ✅ CSRF Verify
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Borrow ID required']);
        exit;
    }
    
    // ✅ Get borrowing record
    $borrowing = $borrowModel->getById($id);
    if (!$borrowing) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Borrowing record not found']);
        exit;
    }
    
    // ✅ Permission Check
    $isStaff = has_role('librarian') || has_role('admin') || has_role('super_admin');
    
    if (!$isStaff) {
        // ✅ User — ကိုယ်တိုင် ငှားထားတဲ့ book ပဲ renew လုပ်ခွင့်
        $member = $memberModel->getByUserId(get_user_id());
        
        if (!$member) {
            http_response_code(403);
            echo json_encode([
                'success' => false, 
                'message' => 'Member record not found'
            ]);
            exit;
        }
        
        if ($member['id'] != $borrowing['member_id']) {
            http_response_code(403);
            echo json_encode([
                'success' => false, 
                'message' => 'You can only renew your own books'
            ]);
            exit;
        }
    }
    
    // ✅ Renew
    $result = $borrowModel->renew($id, [
        'renewed_by' => get_user_id()
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Book renewed successfully. New due date: ' . $result['new_due_date'],
        'data' => array_merge($result, [
            'max_renewals' => $borrowModel->getMaxRenewals()
        ])
    ]);
    
} catch (Exception $e) {
    error_log("Renew API error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}