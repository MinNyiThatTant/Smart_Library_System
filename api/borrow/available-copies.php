<?php
/**
 * API: Get Available Copies for a Book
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
    $bookId = (int)($_GET['book_id'] ?? 0);
    
    if (!$bookId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Book ID is required']);
        exit;
    }
    
    $db = Database::getInstance()->getConnection();
    
    // ✅ Get available copies
    $stmt = $db->prepare("
        SELECT id, copy_number, barcode, status, condition_rating
        FROM book_copies 
        WHERE book_id = ? AND status = 'available'
        ORDER BY copy_number ASC
    ");
    $stmt->execute([$bookId]);
    $copies = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $copies,
        'count' => count($copies)
    ]);
    
} catch (Exception $e) {
    error_log("Available copies error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}