<?php
/**
 * API: Get Book by ISBN
 * GET /api/books/isbn.php?isbn={isbn}
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Book.php';

require_login();

try {
    $isbn = trim($_GET['isbn'] ?? '');
    
    if (!$isbn) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ISBN required']);
        exit;
    }
    
    $bookModel = new Book();
    $book = $bookModel->getByISBN($isbn);
    
    if (!$book) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Book not found']);
        exit;
    }
    
    // ✅ Get full book info with author, category
    $fullBook = $bookModel->getById($book['id']);
    
    echo json_encode(['success' => true, 'data' => $fullBook]);
    
} catch (Exception $e) {
    error_log("Book ISBN error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}