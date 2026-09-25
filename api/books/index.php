<?php
/**
 * API: Books (GET + POST + PUT + DELETE)
 * 
 * GET    /api/books/{id}      → Get one book
 * POST   /api/books           → Create book
 * PUT    /api/books/{id}      → Update book
 * DELETE /api/books/{id}      → Delete book
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Book.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$bookModel = new Book();
$method = $_SERVER['REQUEST_METHOD'];

// ✅ Method Override — POST + _method=PUT/DELETE
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

// ✅ Get ID — query string OR URL path OR POST
$id = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
} else {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#/api/books/(\d+)#', $requestUri, $matches)) {
        $id = (int)$matches[1];
    }
}

try {
    // ============================================
    // ✅ GET — Get one book
    // ============================================
    if ($method === 'GET') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Book ID required']);
            exit;
        }
        
        $book = $bookModel->getById($id);
        
        if (!$book) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Book not found']);
            exit;
        }
        
        echo json_encode(['success' => true, 'data' => $book]);
        exit;
    }
    
    // ============================================
    // ✅ CSRF Verify — POST/PUT/DELETE
    // ============================================
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // ============================================
    // ✅ Handle cover image upload (POST + PUT)
    // ============================================
    $coverImage = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadBookCover($_FILES['cover_image']);
        if ($uploadResult['success']) {
            $coverImage = $uploadResult['path'];
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $uploadResult['message']]);
            exit;
        }
    }
    
    // ============================================
    // ✅ POST — Create book
    // ============================================
    if ($method === 'POST') {
        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'subtitle' => trim($_POST['subtitle'] ?? ''),
            'isbn' => trim($_POST['isbn'] ?? ''),
            'barcode' => trim($_POST['barcode'] ?? ''),
            'call_number' => trim($_POST['call_number'] ?? ''),
            'edition' => trim($_POST['edition'] ?? ''),
            'volume' => trim($_POST['volume'] ?? ''),
            'language' => trim($_POST['language'] ?? 'English'),
            'pages' => !empty($_POST['pages']) ? (int)$_POST['pages'] : null,
            'publication_year' => !empty($_POST['publication_year']) ? (int)$_POST['publication_year'] : null,
            'description' => trim($_POST['description'] ?? ''),
            'cover_image' => $coverImage,
            'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
            'author_id' => !empty($_POST['author_id']) ? (int)$_POST['author_id'] : null,
            'publisher_id' => !empty($_POST['publisher_id']) ? (int)$_POST['publisher_id'] : null,
            'shelf_id' => !empty($_POST['shelf_id']) ? (int)$_POST['shelf_id'] : null,
            'rack_number' => trim($_POST['rack_number'] ?? ''),
            'total_copies' => !empty($_POST['total_copies']) ? (int)$_POST['total_copies'] : 1,
            'available_copies' => !empty($_POST['total_copies']) ? (int)$_POST['total_copies'] : 1,
            'status' => $_POST['status'] ?? 'available',
            'price' => !empty($_POST['price']) ? (float)$_POST['price'] : null,
            'purchase_date' => !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null,
            'condition_rating' => !empty($_POST['condition_rating']) ? (int)$_POST['condition_rating'] : 5,
            'is_reference' => isset($_POST['is_reference']) ? 1 : 0,
            'is_rare' => isset($_POST['is_rare']) ? 1 : 0,
            'keywords' => trim($_POST['keywords'] ?? '')
        ];
        
        if (empty($data['title'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Title is required']);
            exit;
        }
        
        // ✅ Duplicate ISBN check
        if (!empty($data['isbn'])) {
            $existing = $bookModel->getByISBN($data['isbn']);
            if ($existing) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'message' => "ISBN '{$data['isbn']}' already exists. Please use a different ISBN."
                ]);
                exit;
            }
        }
        
        // Create book
        $bookId = $bookModel->create($data);
        
        if (!$bookId) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create book']);
            exit;
        }
        
        // ✅ Create book copies
        $totalCopies = $data['total_copies'];
        for ($i = 1; $i <= $totalCopies; $i++) {
            $copyData = [
                'book_id' => $bookId,
                'copy_number' => 'COPY-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'barcode' => generateBarcode(),
                'rfid_tag' => generateRFIDTag(),
                'status' => 'available',
                'condition_rating' => 5,
                'purchase_date' => $data['purchase_date'] ?? date('Y-m-d'),
                'price' => $data['price']
            ];
            $bookModel->addBookCopy($copyData);
        }
        
        log_activity(get_user_id(), 'add_book', "Added new book: {$data['title']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Book created successfully',
            'data' => ['id' => $bookId, 'title' => $data['title']]
        ]);
        exit;
    }
    
    // ============================================
    // ✅ PUT — Update book
    // ============================================
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Book ID required']);
            exit;
        }
        
        // ✅ Check book exists
        $existingBook = $bookModel->getById($id);
        if (!$existingBook) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Book not found']);
            exit;
        }
        
        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'subtitle' => trim($_POST['subtitle'] ?? ''),
            'isbn' => trim($_POST['isbn'] ?? ''),
            'call_number' => trim($_POST['call_number'] ?? ''),
            'edition' => trim($_POST['edition'] ?? ''),
            'volume' => trim($_POST['volume'] ?? ''),
            'language' => trim($_POST['language'] ?? 'English'),
            'pages' => !empty($_POST['pages']) ? (int)$_POST['pages'] : null,
            'publication_year' => !empty($_POST['publication_year']) ? (int)$_POST['publication_year'] : null,
            'description' => trim($_POST['description'] ?? ''),
            'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
            'author_id' => !empty($_POST['author_id']) ? (int)$_POST['author_id'] : null,
            'publisher_id' => !empty($_POST['publisher_id']) ? (int)$_POST['publisher_id'] : null,
            'shelf_id' => !empty($_POST['shelf_id']) ? (int)$_POST['shelf_id'] : null,
            'rack_number' => trim($_POST['rack_number'] ?? ''),
            'total_copies' => !empty($_POST['total_copies']) ? (int)$_POST['total_copies'] : 1,
            'status' => $_POST['status'] ?? 'available',
            'price' => !empty($_POST['price']) ? (float)$_POST['price'] : null,
            'purchase_date' => !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null,
            'condition_rating' => !empty($_POST['condition_rating']) ? (int)$_POST['condition_rating'] : 5,
            'is_reference' => isset($_POST['is_reference']) ? 1 : 0,
            'is_rare' => isset($_POST['is_rare']) ? 1 : 0,
            'keywords' => trim($_POST['keywords'] ?? '')
        ];
        
        if ($coverImage) {
            $data['cover_image'] = $coverImage;
        }
        
        if (empty($data['title'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Title is required']);
            exit;
        }
        
        // ✅ Duplicate ISBN check (တခြား ID နဲ့)
        if (!empty($data['isbn'])) {
            $db = Database::getInstance()->getConnection();
            $checkStmt = $db->prepare("
                SELECT id FROM books 
                WHERE isbn = ? AND id != ?
            ");
            $checkStmt->execute([$data['isbn'], $id]);
            if ($checkStmt->fetch()) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'message' => "ISBN '{$data['isbn']}' already exists. Please use a different ISBN."
                ]);
                exit;
            }
        }
        
        $result = $bookModel->update($id, $data);
        
        log_activity(get_user_id(), 'edit_book', "Updated book: {$data['title']} (ID: $id)");
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Book updated successfully' : 'Failed to update book'
        ]);
        exit;
    }
    
    // ============================================
    // ✅ DELETE — Delete book
    // ============================================
    if ($method === 'DELETE') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Book ID required']);
            exit;
        }
        
        $book = $bookModel->getById($id);
        if (!$book) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Book not found']);
            exit;
        }
        
        $result = $bookModel->delete($id);
        
        log_activity(get_user_id(), 'delete_book', "Deleted book: {$book['title']} (ID: $id)");
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Book deleted successfully' : 'Failed to delete book'
        ]);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    error_log("Book API error: " . $e->getMessage());
    
    // ✅ User-friendly error
    $message = $e->getMessage();
    if (strpos($message, 'Duplicate entry') !== false) {
        if (strpos($message, 'isbn') !== false) {
            $message = 'This ISBN already exists. Please use a different ISBN.';
        } elseif (strpos($message, 'barcode') !== false) {
            $message = 'This barcode already exists. Please use a different barcode.';
        } else {
            $message = 'Duplicate entry. Please check your data.';
        }
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $message]);
}

/**
 * ✅ Upload book cover
 */
function uploadBookCover($file) {
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Image too large (max 5MB)'];
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid image type'];
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'book_' . uniqid() . '.' . $extension;
    $uploadPath = BASE_PATH . '/uploads/books/';
    
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0777, true);
    }
    
    if (!move_uploaded_file($file['tmp_name'], $uploadPath . $filename)) {
        return ['success' => false, 'message' => 'Failed to upload'];
    }
    
    return [
        'success' => true,
        'path' => 'uploads/books/' . $filename,
        'filename' => $filename
    ];
}