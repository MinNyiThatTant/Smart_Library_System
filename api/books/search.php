<?php
/**
 * API: Search Books
 * GET /api/books/search.php?q={query}
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_login();

try {
    $query = trim($_GET['q'] ?? '');
    
    if (strlen($query) < 1) {
        echo json_encode(['success' => true, 'data' => []]);
        exit;
    }
    
    $db = Database::getInstance()->getConnection();
    $search = '%' . $query . '%';
    
    $stmt = $db->prepare("
        SELECT b.id, b.title, b.isbn, b.barcode, b.available_copies, b.status,
               a.name as author_name, c.name as category_name
        FROM books b
        LEFT JOIN authors a ON b.author_id = a.id
        LEFT JOIN categories c ON b.category_id = c.id
        WHERE (b.title LIKE ? OR b.isbn LIKE ? OR b.barcode LIKE ?)
          AND b.available_copies > 0
        ORDER BY b.title ASC
        LIMIT 20
    ");
    $stmt->execute([$search, $search, $search]);
    $books = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'data' => $books]);
    
} catch (Exception $e) {
    error_log("Book search error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}