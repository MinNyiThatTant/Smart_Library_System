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
    // ✅ barcode သို့မဟုတ် rfid နှစ်မျိုးလုံး လက်ခံ
    $barcode = trim($_GET['barcode'] ?? '');
    $rfid    = trim($_GET['rfid'] ?? '');
    
    if (!$barcode && !$rfid) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Barcode or RFID required']);
        exit;
    }
    
    $bookModel = new Book();
    $book = null;
    
    // ✅ ရှာဖွေခြင်း
    if ($barcode) {
        // ပထမ - စာအုပ်ရဲ့ barcode နဲ့ ရှာ
        $book = $bookModel->getByBarcode($barcode);
        // မရရင် - စာအုပ်ကော်ပီရဲ့ barcode နဲ့ ရှာ
        if (!$book) {
            $book = $bookModel->getBookCopyByBarcode($barcode);
        }
    } elseif ($rfid) {
        // ✅ RFID နဲ့ ရှာ (စာအုပ်ကော်ပီရဲ့ rfid_tag)
        $book = $bookModel->getBookCopyByRFID($rfid);
    }
    
    if (!$book) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Book not found']);
        exit;
    }
    
    // ✅ စာအုပ်အပြည့်အစုံကို ယူ
    $fullBook = $bookModel->getById($book['book_id'] ?? $book['id']);
    
    echo json_encode(['success' => true, 'data' => $fullBook]);
    
} catch (Exception $e) {
    error_log("Book barcode error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}