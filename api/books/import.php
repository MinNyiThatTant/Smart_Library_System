<?php
/**
 * API: Import Books from CSV
 * POST /api/books/import
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Category.php';
require_once __DIR__ . '/../../models/Author.php';
require_once __DIR__ . '/../../models/Publisher.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

if (!verify_csrf_token()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please upload a valid CSV file']);
    exit;
}

$db = Database::getInstance()->getConnection();
$bookModel = new Book();
$categoryModel = new Category();
$authorModel = new Author();
$publisherModel = new Publisher();

try {
    $file = $_FILES['csv_file']['tmp_name'];
    $delimiter = $_POST['delimiter'] ?? ',';

    // Read CSV
    $rows = array_map(function ($line) use ($delimiter) {
        return str_getcsv($line, $delimiter);
    }, file($file));

    if (empty($rows)) {
        echo json_encode(['success' => false, 'message' => 'CSV file is empty']);
        exit;
    }

    // Get headers
    $headers = array_shift($rows);
    $headers = array_map('trim', $headers);
    $headers = array_map('strtolower', $headers);

    // ✅ Required fields — barcode ပါ ထည့်
    $requiredFields = ['title', 'category', 'author', 'barcode'];
    foreach ($requiredFields as $field) {
        if (!in_array($field, $headers)) {
            echo json_encode(['success' => false, 'message' => "Missing required column: '$field'"]);
            exit;
        }
    }

    $imported = 0;
    $failed = 0;
    $errors = [];

    $db->beginTransaction();

    try {
        foreach ($rows as $rowIndex => $row) {
            try {
                $data = array_combine($headers, $row);
                $data = array_map('trim', $data);

                // ✅ Barcode ကို မဖြစ်မနေ စစ်ဆေး
                $importBarcode = trim($data['barcode'] ?? '');
                if (empty($importBarcode)) {
                    $failed++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Barcode is required";
                    continue;
                }

                // ✅ Barcode duplicate စစ်ဆေး
                if ($bookModel->barcodeExists($importBarcode)) {
                    $failed++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Barcode '{$importBarcode}' already exists";
                    continue;
                }

                // Category
                $categoryName = $data['category'] ?? '';
                if (empty($categoryName)) {
                    $failed++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Category is required";
                    continue;
                }
                $category = $categoryModel->getByName($categoryName);
                if (!$category) {
                    $categoryModel->create(['name' => $categoryName]);
                    $categoryId = $db->lastInsertId();
                } else {
                    $categoryId = $category['id'];
                }

                // Author
                $authorName = $data['author'] ?? '';
                if (empty($authorName)) {
                    $failed++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Author is required";
                    continue;
                }
                $author = $authorModel->getByName($authorName);
                if (!$author) {
                    $authorModel->create(['name' => $authorName]);
                    $authorId = $db->lastInsertId();
                } else {
                    $authorId = $author['id'];
                }

                // Publisher (optional)
                $publisherId = null;
                if (!empty($data['publisher'])) {
                    $publisher = $publisherModel->getByName($data['publisher']);
                    if (!$publisher) {
                        $publisherModel->create(['name' => $data['publisher']]);
                        $publisherId = $db->lastInsertId();
                    } else {
                        $publisherId = $publisher['id'];
                    }
                }

                // Prepare book data
                $bookData = [
                    'title' => $data['title'] ?? '',
                    'subtitle' => $data['subtitle'] ?? null,
                    'isbn' => $data['isbn'] ?? null,
                    'barcode' => $importBarcode,
                    'call_number' => $data['call_number'] ?? null,
                    'edition' => $data['edition'] ?? null,
                    'volume' => $data['volume'] ?? null,
                    'language' => $data['language'] ?? 'English',
                    'pages' => !empty($data['pages']) ? (int)$data['pages'] : null,
                    'publication_year' => !empty($data['publication_year']) ? (int)$data['publication_year'] : null,
                    'category_id' => $categoryId,
                    'author_id' => $authorId,
                    'publisher_id' => $publisherId,
                    'shelf_id' => null,
                    'rack_number' => $data['rack_number'] ?? null,
                    'total_copies' => !empty($data['total_copies']) ? (int)$data['total_copies'] : 1,
                    'price' => !empty($data['price']) ? (float)$data['price'] : null,
                    'purchase_date' => $data['purchase_date'] ?? null,
                    'keywords' => $data['keywords'] ?? null,
                    'is_reference' => isset($data['is_reference']) && $data['is_reference'] == '1' ? 1 : 0,
                    'is_rare' => isset($data['is_rare']) && $data['is_rare'] == '1' ? 1 : 0,
                    'description' => $data['description'] ?? null,
                    'status' => 'available',
                    'condition_rating' => 5
                ];

                if (empty($bookData['title'])) {
                    $failed++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Title is required";
                    continue;
                }

                $result = $bookModel->create($bookData);
                if (!$result) {
                    $failed++;
                    $errors[] = "Row " . ($rowIndex + 2) . ": Failed to create book";
                    continue;
                }

                $bookId = $db->lastInsertId();

                // ✅ Copy barcode = book barcode + copy number
                $totalCopies = $bookData['total_copies'];
                for ($i = 1; $i <= $totalCopies; $i++) {
                    $copyBarcode = $importBarcode . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
                    
                    if ($bookModel->copyBarcodeExists($copyBarcode)) {
                        $errors[] = "Row " . ($rowIndex + 2) . ": Copy barcode '{$copyBarcode}' already exists";
                        continue;
                    }
                    
                    $copyData = [
                        'book_id' => $bookId,
                        'copy_number' => "COPY-" . str_pad($i, 3, '0', STR_PAD_LEFT),
                        'barcode' => $copyBarcode,
                        'rfid_tag' => generateRFIDTag(),
                        'status' => 'available',
                        'condition_rating' => 5,
                        'purchase_date' => $data['purchase_date'] ?? date('Y-m-d'),
                        'price' => $bookData['price'],
                        'location' => $data['rack_number'] ?? null
                    ];
                    $bookModel->addBookCopy($copyData);
                }

                $imported++;
            } catch (Exception $e) {
                $failed++;
                $errors[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
            }
        }

        $db->commit();

        log_activity(get_user_id(), 'import_books', "Imported $imported books, $failed failed");

        echo json_encode([
            'success' => true,
            'message' => "Successfully imported $imported books" . ($failed > 0 ? ", $failed failed" : ""),
            'data' => [
                'total_imported' => $imported,
                'total_failed' => $failed,
                'errors' => $errors
            ]
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
} catch (Exception $e) {
    error_log("Import books error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}