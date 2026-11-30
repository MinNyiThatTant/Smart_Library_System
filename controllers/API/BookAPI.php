<?php

/**
 * Book API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Category.php';
require_once __DIR__ . '/../../models/Author.php';
require_once __DIR__ . '/../../models/Publisher.php';

class BookAPI
{
    private $bookModel;
    private $categoryModel;
    private $authorModel;
    private $publisherModel;
    private $db;

    public function __construct()
    {
        $this->bookModel = new Book();
        $this->categoryModel = new Category();
        $this->authorModel = new Author();
        $this->publisherModel = new Publisher();
        $this->db = Database::getInstance()->getConnection();

        // Require authentication for all book API endpoints
        require_login();
    }

    /**
     * Get all books with pagination and filters
     */
    public function getBooks()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $filters = [
            'search' => $_GET['search'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
            'author_id' => $_GET['author_id'] ?? '',
            'publisher_id' => $_GET['publisher_id'] ?? '',
            'status' => $_GET['status'] ?? '',
            'year_from' => $_GET['year_from'] ?? '',
            'year_to' => $_GET['year_to'] ?? '',
            'language' => $_GET['language'] ?? ''
        ];

        try {
            $books = $this->bookModel->getAll($limit, $offset, $filters);
            $total = $this->bookModel->getCount($filters);

            jsonResponse([
                'success' => true,
                'data' => $books,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
        } catch (Exception $e) {
            error_log("Get books error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get single book by ID
     */
    public function getBook($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        try {
            $book = $this->bookModel->getById($id);
            if (!$book) {
                errorResponse('Book not found', 404);
            }

            // Get book copies
            $copies = $this->bookModel->getBookCopies($id);
            $book['copies'] = $copies;

            jsonResponse([
                'success' => true,
                'data' => $book
            ]);
        } catch (Exception $e) {
            error_log("Get book error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Create new book
     */
    public function createBook()
    {
        // Check permission
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied. Only librarians can add books.', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed. Use POST.', 405);
        }

        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }

        try {
            // Get POST data
            $title = trim($_POST['title'] ?? '');
            $subtitle = trim($_POST['subtitle'] ?? '');
            $isbn = trim($_POST['isbn'] ?? '');
            $barcode = trim($_POST['barcode'] ?? '');
            $call_number = trim($_POST['call_number'] ?? '');
            $edition = trim($_POST['edition'] ?? '');
            $volume = trim($_POST['volume'] ?? '');
            $language = trim($_POST['language'] ?? 'English');
            $pages = !empty($_POST['pages']) ? (int)$_POST['pages'] : null;
            $publication_year = !empty($_POST['publication_year']) ? (int)$_POST['publication_year'] : null;
            $description = trim($_POST['description'] ?? '');
            $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            $author_id = !empty($_POST['author_id']) ? (int)$_POST['author_id'] : null;
            $publisher_id = !empty($_POST['publisher_id']) ? (int)$_POST['publisher_id'] : null;
            $shelf_id = !empty($_POST['shelf_id']) ? (int)$_POST['shelf_id'] : null;
            $rack_number = trim($_POST['rack_number'] ?? '');
            $total_copies = !empty($_POST['total_copies']) ? (int)$_POST['total_copies'] : 1;
            $price = !empty($_POST['price']) ? (float)$_POST['price'] : null;
            $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null;
            $keywords = trim($_POST['keywords'] ?? '');
            $is_reference = isset($_POST['is_reference']) ? 1 : 0;
            $is_rare = isset($_POST['is_rare']) ? 1 : 0;

            // Log the data
            error_log("Create book - Title: $title, ISBN: $isbn, Copies: $total_copies");

            // Validate required fields
            if (empty($title)) {
                errorResponse('Book title is required', 400);
            }

            // Barcode is REQUIRED to scan
            if (empty($barcode)) {
                errorResponse('Barcode is required. Please scan with USB barcode scanner.', 400);
            }

            // Check if barcode already exists
            if ($this->bookModel->barcodeExists($barcode)) {
                errorResponse("Barcode '{$barcode}' already exists. Please scan a different barcode.", 400);
            }

            // Check if ISBN already exists
            if (!empty($isbn)) {
                $existing = $this->bookModel->getByISBN($isbn);
                if ($existing) {
                    errorResponse('Book with this ISBN already exists', 400);
                }
            }

            // Prepare book data
            $bookData = [
                'title' => $title,
                'subtitle' => $subtitle ?: null,
                'isbn' => $isbn ?: null,
                'barcode' => $barcode,
                'call_number' => $call_number ?: null,
                'edition' => $edition ?: null,
                'volume' => $volume ?: null,
                'language' => $language,
                'pages' => $pages,
                'publication_year' => $publication_year,
                'description' => $description ?: null,
                'cover_image' => null,
                'category_id' => $category_id,
                'author_id' => $author_id,
                'publisher_id' => $publisher_id,
                'shelf_id' => $shelf_id,
                'rack_number' => $rack_number ?: null,
                'total_copies' => $total_copies,
                'available_copies' => $total_copies,
                'borrowed_copies' => 0,
                'reserved_copies' => 0,
                'damaged_copies' => 0,
                'lost_copies' => 0,
                'status' => 'available',
                'accession_number' => generateAccessionNumber(),
                'price' => $price,
                'purchase_date' => $purchase_date,
                'condition_rating' => 5,
                'is_reference' => $is_reference,
                'is_rare' => $is_rare,
                'keywords' => $keywords ?: null
            ];

            // Handle cover image upload
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadFile($_FILES['cover_image'], UPLOAD_PATH . 'books/', ['jpg', 'jpeg', 'png', 'gif']);
                if ($uploadResult['success']) {
                    $bookData['cover_image'] = 'uploads/books/' . $uploadResult['filename'];
                }
            }

            // Create book
            $result = $this->bookModel->create($bookData);

            if (!$result) {
                error_log("Failed to create book");
                errorResponse('Failed to add book', 500);
            }

            // Get the book ID
            $bookId = $this->db->lastInsertId();
            error_log("Book created with ID: $bookId");

            // Add book copies
            // Book copy barcode = book barcode + copy number
            // eg: book barcode = 9781234567890
            //        copy barcodes = 9781234567890-001, 9781234567890-002, ...
            for ($i = 1; $i <= $total_copies; $i++) {
                $copyBarcode = $barcode . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);

                // Copy barcode (check duplicate)
                if ($this->bookModel->copyBarcodeExists($copyBarcode)) {
                    error_log("Copy barcode already exists: $copyBarcode");
                    // Skip or generate unique
                    continue;
                }
                // copy data

                $copyData = [
                    'book_id' => $bookId,
                    'copy_number' => "COPY-" . str_pad($i, 3, '0', STR_PAD_LEFT),
                    'barcode' => $copyBarcode,
                    'rfid_tag' => generateRFIDTag(),
                    'status' => 'available',
                    'condition_rating' => 5,
                    'purchase_date' => $purchase_date ?? date('Y-m-d'),
                    'price' => $price,
                    'location' => $rack_number ?: null,
                    'notes' => null
                ];
                $this->bookModel->addBookCopy($copyData);
            }

            log_activity(get_user_id(), 'add_book', "Added book: $title");

            jsonResponse([
                'success' => true,
                'message' => 'Book added successfully',
                'data' => ['book_id' => $bookId]
            ]);
        } catch (Exception $e) {
            error_log("Create book error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Update book
     * POST /api/books/{id} (with _method=PUT) or PUT /api/books/{id}
     */
    public function updateBook($id)
    {
        // Check permission
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied. Only librarians can update books.', 403);
        }

        // Check CSRF
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }

        try {
            // Check if book exists
            $book = $this->bookModel->getById($id);
            if (!$book) {
                errorResponse('Book not found', 404);
            }

            error_log("Updating book ID: $id");
            error_log("POST data: " . print_r($_POST, true));

            // Get data from POST
            $bookData = [
                'title' => trim($_POST['title'] ?? $book['title']),
                'subtitle' => trim($_POST['subtitle'] ?? $book['subtitle']),
                'isbn' => trim($_POST['isbn'] ?? $book['isbn']),
                'barcode' => trim($_POST['barcode'] ?? $book['barcode']),
                'call_number' => trim($_POST['call_number'] ?? $book['call_number']),
                'edition' => trim($_POST['edition'] ?? $book['edition']),
                'volume' => trim($_POST['volume'] ?? $book['volume']),
                'language' => trim($_POST['language'] ?? $book['language']),
                'pages' => !empty($_POST['pages']) ? (int)$_POST['pages'] : $book['pages'],
                'publication_year' => !empty($_POST['publication_year']) ? (int)$_POST['publication_year'] : $book['publication_year'],
                'description' => trim($_POST['description'] ?? $book['description']),
                'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : $book['category_id'],
                'author_id' => !empty($_POST['author_id']) ? (int)$_POST['author_id'] : $book['author_id'],
                'publisher_id' => !empty($_POST['publisher_id']) ? (int)$_POST['publisher_id'] : $book['publisher_id'],
                'shelf_id' => !empty($_POST['shelf_id']) ? (int)$_POST['shelf_id'] : $book['shelf_id'],
                'rack_number' => trim($_POST['rack_number'] ?? $book['rack_number']),
                'total_copies' => !empty($_POST['total_copies']) ? (int)$_POST['total_copies'] : $book['total_copies'],
                'price' => !empty($_POST['price']) ? (float)$_POST['price'] : $book['price'],
                'purchase_date' => $_POST['purchase_date'] ?? $book['purchase_date'],
                'keywords' => trim($_POST['keywords'] ?? $book['keywords']),
                'status' => $_POST['status'] ?? $book['status'],
                'condition_rating' => !empty($_POST['condition_rating']) ? (int)$_POST['condition_rating'] : $book['condition_rating'],
                'is_reference' => isset($_POST['is_reference']) ? 1 : 0,
                'is_rare' => isset($_POST['is_rare']) ? 1 : 0,
                'notes' => trim($_POST['notes'] ?? $book['notes'])
            ];

            // Handle cover image upload
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadFile($_FILES['cover_image'], UPLOAD_PATH . 'books/', ['jpg', 'jpeg', 'png', 'gif']);
                if ($uploadResult['success']) {
                    if ($book['cover_image'] && file_exists(BASE_PATH . '/' . $book['cover_image'])) {
                        deleteFile(BASE_PATH . '/' . $book['cover_image']);
                    }
                    $bookData['cover_image'] = 'uploads/books/' . $uploadResult['filename'];
                }
            }

            // Validate
            if (empty($bookData['title'])) {
                errorResponse('Book title is required', 400);
            }

            // check duplicate if changed barcode
            if (!empty($bookData['barcode']) && $bookData['barcode'] !== $book['barcode']) {
                if ($this->bookModel->barcodeExists($bookData['barcode'], $id)) {
                    errorResponse("Barcode '{$bookData['barcode']}' already exists.", 400);
                }
            }

            // Update the book
            $result = $this->bookModel->update($id, $bookData);

            error_log("📝 Update result: " . ($result ? 'true' : 'false'));

            if ($result) {
                // Update available_copies if total_copies changed
                if (isset($_POST['total_copies']) && $_POST['total_copies'] != $book['total_copies']) {
                    $diff = (int)$_POST['total_copies'] - $book['total_copies'];
                    $newAvailable = $book['available_copies'] + $diff;
                    if ($newAvailable < 0) {
                        $newAvailable = 0;
                    }
                    $this->db->prepare("UPDATE books SET available_copies = ? WHERE id = ?")
                        ->execute([$newAvailable, $id]);
                }

                log_activity(get_user_id(), 'edit_book', "Edited book: {$bookData['title']}");
                jsonResponse(['success' => true, 'message' => 'Book updated successfully']);
            } else {
                errorResponse('Failed to update book', 500);
            }
        } catch (Exception $e) {
            error_log("❌ Update book error: " . $e->getMessage());
            error_log("❌ Stack trace: " . $e->getTraceAsString());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Delete book
     */
    public function deleteBook($id)
    {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied. Only librarians can delete books.', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            errorResponse('Method not allowed. Use DELETE.', 405);
        }

        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }

        try {
            $book = $this->bookModel->getById($id);
            if (!$book) {
                errorResponse('Book not found', 404);
            }

            // Delete cover image
            if ($book['cover_image'] && file_exists(BASE_PATH . '/' . $book['cover_image'])) {
                deleteFile(BASE_PATH . '/' . $book['cover_image']);
            }

            if ($this->bookModel->delete($id)) {
                log_activity(get_user_id(), 'delete_book', "Deleted book: {$book['title']}");
                jsonResponse(['success' => true, 'message' => 'Book deleted successfully']);
            } else {
                errorResponse('Failed to delete book', 500);
            }
        } catch (Exception $e) {
            error_log("Delete book error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Search books
     */
    public function searchBooks()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $query = $_GET['q'] ?? '';
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;

        if (empty($query)) {
            errorResponse('Search query is required', 400);
        }

        try {
            $results = $this->bookModel->searchBooks($query, $limit);
            jsonResponse([
                'success' => true,
                'data' => $results
            ]);
        } catch (Exception $e) {
            error_log("Search books error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get book by barcode
     */
    public function getBookByBarcode()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $barcode = $_GET['barcode'] ?? '';

        if (empty($barcode)) {
            errorResponse('Barcode is required', 400);
        }

        try {
            $book = $this->bookModel->getByBarcode($barcode);
            if (!$book) {
                $book = $this->bookModel->getBookCopyByBarcode($barcode);
            }

            if ($book) {
                jsonResponse([
                    'success' => true,
                    'data' => $book
                ]);
            } else {
                errorResponse('Book not found', 404);
            }
        } catch (Exception $e) {
            error_log("Get book by barcode error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get book by ISBN
     */
    public function getBookByISBN()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $isbn = $_GET['isbn'] ?? '';

        if (empty($isbn)) {
            errorResponse('ISBN is required', 400);
        }

        try {
            $book = $this->bookModel->getByISBN($isbn);
            if ($book) {
                jsonResponse([
                    'success' => true,
                    'data' => $book
                ]);
            } else {
                errorResponse('Book not found', 404);
            }
        } catch (Exception $e) {
            error_log("Get book by ISBN error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Import books from CSV
     * POST /api/books/import
     */
    public function importBooks()
    {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed. Use POST.', 405);
        }

        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }

        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            errorResponse('Please upload a valid CSV file', 400);
        }

        try {
            $file = $_FILES['csv_file']['tmp_name'];
            $delimiter = $_POST['delimiter'] ?? ',';
            $skipFirstRow = isset($_POST['skip_first_row']);

            // Read CSV
            $rows = array_map(function ($line) use ($delimiter) {
                return str_getcsv($line, $delimiter);
            }, file($file));

            if (empty($rows)) {
                errorResponse('CSV file is empty', 400);
            }

            // Get headers
            $headers = array_shift($rows);
            $headers = array_map('trim', $headers);
            $headers = array_map('strtolower', $headers);

            // Required fields
            $requiredFields = ['title', 'category', 'author', 'barcode'];

            // Check required headers
            foreach ($requiredFields as $field) {
                if (!in_array($field, $headers)) {
                    errorResponse("Missing required column: '$field'", 400);
                }
            }

            $imported = 0;
            $failed = 0;
            $errors = [];

            // Get or create helpers
            $categoryModel = new Category();
            $authorModel = new Author();
            $publisherModel = new Publisher();
            $bookModel = new Book();

            $this->db->beginTransaction();

            try {
                foreach ($rows as $rowIndex => $row) {
                    try {
                        // Map row to associative array
                        $data = array_combine($headers, $row);
                        $data = array_map('trim', $data);

                        // Get or create category
                        $categoryName = $data['category'] ?? '';
                        if (empty($categoryName)) {
                            $failed++;
                            $errors[] = "Row " . ($rowIndex + 2) . ": Category is required";
                            continue;
                        }

                        $category = $categoryModel->getByName($categoryName);
                        if (!$category) {
                            $categoryData = ['name' => $categoryName];
                            if (!empty($data['category_description'])) {
                                $categoryData['description'] = $data['category_description'];
                            }
                            $categoryModel->create($categoryData);
                            $categoryId = $this->db->lastInsertId();
                        } else {
                            $categoryId = $category['id'];
                        }

                        // Get or create author
                        $authorName = $data['author'] ?? '';
                        if (empty($authorName)) {
                            $failed++;
                            $errors[] = "Row " . ($rowIndex + 2) . ": Author is required";
                            continue;
                        }

                        $author = $authorModel->getByName($authorName);
                        if (!$author) {
                            $authorData = ['name' => $authorName];
                            if (!empty($data['author_biography'])) {
                                $authorData['biography'] = $data['author_biography'];
                            }
                            $authorModel->create($authorData);
                            $authorId = $this->db->lastInsertId();
                        } else {
                            $authorId = $author['id'];
                        }

                        // Get or create publisher
                        $publisherId = null;
                        if (!empty($data['publisher'])) {
                            $publisher = $publisherModel->getByName($data['publisher']);
                            if (!$publisher) {
                                $publisherData = ['name' => $data['publisher']];
                                if (!empty($data['publisher_address'])) {
                                    $publisherData['address'] = $data['publisher_address'];
                                }
                                $publisherModel->create($publisherData);
                                $publisherId = $this->db->lastInsertId();
                            } else {
                                $publisherId = $publisher['id'];
                            }
                        }


                        $importBarcode = trim($data['barcode'] ?? '');
                        if (empty($importBarcode)) {
                            $failed++;
                            $errors[] = "Row " . ($rowIndex + 2) . ": Barcode is required (CSV must contain 'barcode' column)";
                            continue;
                        }

                        // check Barcode duplicate 
                        if ($bookModel->barcodeExists($importBarcode)) {
                            $failed++;
                            $errors[] = "Row " . ($rowIndex + 2) . ": Barcode '{$importBarcode}' already exists";
                            continue;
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

                        // Validate
                        if (empty($bookData['title'])) {
                            $failed++;
                            $errors[] = "Row " . ($rowIndex + 2) . ": Title is required";
                            continue;
                        }

                        // Create book
                        $result = $bookModel->create($bookData);
                        if (!$result) {
                            $failed++;
                            $errors[] = "Row " . ($rowIndex + 2) . ": Failed to create book";
                            continue;
                        }

                        $bookId = $this->db->lastInsertId();

                        // Add copies
                        // Copy barcode = book barcode + copy number (same add.php)
                        $totalCopies = $bookData['total_copies'];
                        for ($i = 1; $i <= $totalCopies; $i++) {
                            $copyBarcode = $importBarcode . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);

                            // check Copy barcode duplicate 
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

                $this->db->commit();

                log_activity(get_user_id(), 'import_books', "Imported $imported books, $failed failed");

                jsonResponse([
                    'success' => true,
                    'message' => "Successfully imported $imported books" . ($failed > 0 ? ", $failed failed" : ""),
                    'data' => [
                        'total_imported' => $imported,
                        'total_failed' => $failed,
                        'errors' => $errors
                    ]
                ]);
            } catch (Exception $e) {
                $this->db->rollBack();
                throw $e;
            }
        } catch (Exception $e) {
            error_log("Import books error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }


    /**
     * Export books to CSV
     * GET /api/books/export
     */
    public function exportBooks()
    {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed. Use GET.', 405);
        }

        try {
            // Get filters
            $filters = [
                'search' => $_GET['search'] ?? '',
                'category_id' => $_GET['category_id'] ?? '',
                'status' => $_GET['status'] ?? ''
            ];

            // Get books
            $books = $this->bookModel->getAll(null, null, $filters);

            // Set CSV headers
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="books_export_' . date('Y-m-d') . '.csv"');
            header('Cache-Control: max-age=0');

            $output = fopen('php://output', 'w');

            // Add UTF-8 BOM for Excel compatibility
            fwrite($output, "\xEF\xBB\xBF");

            // Headers
            fputcsv($output, [
                'ID',
                'Title',
                'Subtitle',
                'ISBN',
                'Barcode',
                'Call Number',
                'Edition',
                'Volume',
                'Language',
                'Pages',
                'Publication Year',
                'Category',
                'Author',
                'Publisher',
                'Shelf',
                'Rack Number',
                'Total Copies',
                'Available Copies',
                'Borrowed Copies',
                'Status',
                'Price',
                'Purchase Date',
                'Accession Number',
                'Reference Book',
                'Rare Book',
                'Views',
                'Borrow Count',
                'Rating',
                'Created At',
                'Updated At'
            ]);

            // Data rows
            foreach ($books as $book) {
                fputcsv($output, [
                    $book['id'],
                    $book['title'],
                    $book['subtitle'] ?? '',
                    $book['isbn'] ?? '',
                    $book['barcode'] ?? '',
                    $book['call_number'] ?? '',
                    $book['edition'] ?? '',
                    $book['volume'] ?? '',
                    $book['language'] ?? 'English',
                    $book['pages'] ?? '',
                    $book['publication_year'] ?? '',
                    $book['category_name'] ?? '',
                    $book['author_name'] ?? '',
                    $book['publisher_name'] ?? '',
                    $book['shelf_name'] ?? '',
                    $book['rack_number'] ?? '',
                    $book['total_copies'] ?? 0,
                    $book['available_copies'] ?? 0,
                    $book['borrowed_copies'] ?? 0,
                    $book['status'] ?? '',
                    $book['price'] ?? '',
                    $book['purchase_date'] ?? '',
                    $book['accession_number'] ?? '',
                    $book['is_reference'] ? 'Yes' : 'No',
                    $book['is_rare'] ? 'Yes' : 'No',
                    $book['views_count'] ?? 0,
                    $book['borrow_count'] ?? 0,
                    $book['rating_avg'] ?? 0,
                    $book['created_at'] ?? '',
                    $book['updated_at'] ?? ''
                ]);
            }

            fclose($output);
            exit;
        } catch (Exception $e) {
            error_log("Export books error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
}
