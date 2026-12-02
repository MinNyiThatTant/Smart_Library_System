<?php
/**
 * API: Get Book by Barcode or RFID
 * GET /api/books/barcode.php?barcode={barcode}
 * GET /api/books/barcode.php?rfid={rfid_tag}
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
    // acept both barcode and rfid
    $barcode = trim($_GET['barcode'] ?? '');
    $rfid    = trim($_GET['rfid'] ?? '');
    
    if (!$barcode && !$rfid) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Barcode or RFID required']);
        exit;
    }
    
    $bookModel = new Book();
    $book = null;
    
    // search
    if ($barcode) {
        // search by barcode
        $book = $bookModel->getByBarcode($barcode);
        // if not found, search by book copy barcode
        if (!$book) {
            $book = $bookModel->getBookCopyByBarcode($barcode);
        }
    } elseif ($rfid) {
        // search by RFID
        $book = $bookModel->getBookCopyByRFID($rfid);
    }
    
    if (!$book) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Book not found']);
        exit;
    }
    
    // get full book details
    $fullBook = $bookModel->getById($book['book_id'] ?? $book['id']);
    
    echo json_encode(['success' => true, 'data' => $fullBook]);
    
} catch (Exception $e) {
    error_log("Book barcode error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}