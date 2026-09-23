<?php
/**
 * API: Get Member Info (for Issue Book)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    $memberId = (int)($_GET['member_id'] ?? 0);
    $rfid = trim($_GET['rfid'] ?? '');
    
    if (!$memberId && !$rfid) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Member ID or RFID is required']);
        exit;
    }
    
    // ✅ Build query
    if ($memberId) {
        $stmt = $db->prepare("
            SELECT m.*, u.full_name, u.email, u.phone, u.department, u.profile_image, u.is_active
            FROM members m
            INNER JOIN users u ON m.user_id = u.id
            WHERE m.id = ?
        ");
        $stmt->execute([$memberId]);
    } else {
        $stmt = $db->prepare("
            SELECT m.*, u.full_name, u.email, u.phone, u.department, u.profile_image, u.is_active
            FROM members m
            INNER JOIN users u ON m.user_id = u.id
            WHERE m.rfid_card_number = ? OR u.rfid_uid = ?
        ");
        $stmt->execute([$rfid, $rfid]);
    }
    
    $member = $stmt->fetch();
    
    if (!$member) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Member not found']);
        exit;
    }
    
    // ✅ Check if member can borrow
    $canBorrow = true;
    $reasons = [];
    
    if (!$member['is_active']) {
        $canBorrow = false;
        $reasons[] = 'Account is inactive';
    }
    if (!$member['is_verified']) {
        $canBorrow = false;
        $reasons[] = 'Account is not verified';
    }
    if ($member['current_borrowed'] >= $member['borrow_limit']) {
        $canBorrow = false;
        $reasons[] = 'Borrow limit reached';
    }
    if ($member['outstanding_fines'] > 0) {
        $canBorrow = false;
        $reasons[] = 'Outstanding fines: ' . formatCurrency($member['outstanding_fines']);
    }
    if (!empty($member['expiry_date']) && strtotime($member['expiry_date']) < time()) {
        $canBorrow = false;
        $reasons[] = 'Membership expired';
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'member' => $member,
            'can_borrow' => $canBorrow,
            'reasons' => $reasons
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Member info error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}