<?php
/**
 * API: Search Borrowing by Book Copy Barcode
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
    $barcode = trim($_GET['barcode'] ?? '');
    
    if (!$barcode) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Barcode is required']);
        exit;
    }
    
    $db = Database::getInstance()->getConnection();
    
    // ✅ Find active borrowing by copy barcode
    $stmt = $db->prepare("
        SELECT b.*, 
               u.full_name as member_name, 
               m.membership_number,
               bk.title as book_title, bk.isbn,
               bc.copy_number, bc.barcode as copy_barcode
        FROM borrowings b
        INNER JOIN members m ON b.member_id = m.id
        INNER JOIN users u ON m.user_id = u.id
        INNER JOIN books bk ON b.book_id = bk.id
        INNER JOIN book_copies bc ON b.book_copy_id = bc.id
        WHERE (bc.barcode = ? OR bk.barcode = ? OR bk.isbn = ?)
          AND b.status IN ('borrowed', 'overdue')
          AND b.actual_return_date IS NULL
        LIMIT 1
    ");
    $stmt->execute([$barcode, $barcode, $barcode]);
    $borrowing = $stmt->fetch();
    
    if (!$borrowing) {
        echo json_encode([
            'success' => false,
            'message' => 'No active borrowing found for this barcode'
        ]);
        exit;
    }
    
    echo json_encode(['success' => true, 'data' => $borrowing]);
    
} catch (Exception $e) {
    error_log("Search by barcode error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}