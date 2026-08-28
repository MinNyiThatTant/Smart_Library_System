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

class BookAPI {
    private $bookModel;
    private $categoryModel;
    private $authorModel;
    private $publisherModel;
    private $db;  // ✅ ADD THIS
    
    public function __construct() {
        $this->bookModel = new Book();
        $this->categoryModel = new Category();
        $this->authorModel = new Author();
        $this->publisherModel = new Publisher();
        $this->db = Database::getInstance()->getConnection();  // ✅ ADD THIS
        
        // Require authentication for all book API endpoints
        require_login();
    }
    
    /**
     * Get all books with pagination and filters
     */
    public function getBooks() {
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
    public function getBook($id) {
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
    public function createBook() {
        // ✅ Check permission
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
            // ✅ Get POST data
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
            
            // ✅ Log the data
            error_log("Create book - Title: $title, ISBN: $isbn, Copies: $total_copies");
            
            // ✅ Validate required fields
            if (empty($title)) {
                errorResponse('Book title is required', 400);
            }
            
            // ✅ Check if ISBN already exists
            if (!empty($isbn)) {
                $existing = $this->bookModel->getByISBN($isbn);
                if ($existing) {
                    errorResponse('Book with this ISBN already exists', 400);
                }
            }
            
            // ✅ Prepare book data
            $bookData = [
                'title' => $title,
                'subtitle' => $subtitle ?: null,
                'isbn' => $isbn ?: null,
                'barcode' => $barcode ?: generateBarcode(),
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
            
            // ✅ Handle cover image upload
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadFile($_FILES['cover_image'], UPLOAD_PATH . 'books/', ['jpg', 'jpeg', 'png', 'gif']);
                if ($uploadResult['success']) {
                    $bookData['cover_image'] = 'uploads/books/' . $uploadResult['filename'];
                }
            }
            
            // ✅ Create book
            $result = $this->bookModel->create($bookData);
            
            if (!$result) {
                error_log("Failed to create book");
                errorResponse('Failed to add book', 500);
            }
            
            // ✅ Get the book ID
            $bookId = $this->db->lastInsertId();
            error_log("Book created with ID: $bookId");
            
            // ✅ Add book copies
            for ($i = 1; $i <= $total_copies; $i++) {
                $copyData = [
                    'book_id' => $bookId,
                    'copy_number' => "COPY-" . str_pad($i, 3, '0', STR_PAD_LEFT),
                    'barcode' => generateBarcode(),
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
     */
    public function updateBook($id) {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied. Only librarians can update books.', 403);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed. Use POST or PUT.', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            // Parse PUT data if needed
            if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
                parse_str(file_get_contents('php://input'), $putData);
                $_POST = array_merge($_POST, $putData);
            }
            
            $book = $this->bookModel->getById($id);
            if (!$book) {
                errorResponse('Book not found', 404);
            }
            
            $bookData = [
                'title' => $_POST['title'] ?? $book['title'],
                'subtitle' => $_POST['subtitle'] ?? $book['subtitle'],
                'isbn' => $_POST['isbn'] ?? $book['isbn'],
                'barcode' => $_POST['barcode'] ?? $book['barcode'],
                'call_number' => $_POST['call_number'] ?? $book['call_number'],
                'edition' => $_POST['edition'] ?? $book['edition'],
                'volume' => $_POST['volume'] ?? $book['volume'],
                'language' => $_POST['language'] ?? $book['language'],
                'pages' => $_POST['pages'] ?? $book['pages'],
                'publication_year' => $_POST['publication_year'] ?? $book['publication_year'],
                'description' => $_POST['description'] ?? $book['description'],
                'category_id' => $_POST['category_id'] ?? $book['category_id'],
                'author_id' => $_POST['author_id'] ?? $book['author_id'],
                'publisher_id' => $_POST['publisher_id'] ?? $book['publisher_id'],
                'shelf_id' => $_POST['shelf_id'] ?? $book['shelf_id'],
                'rack_number' => $_POST['rack_number'] ?? $book['rack_number'],
                'total_copies' => $_POST['total_copies'] ?? $book['total_copies'],
                'price' => $_POST['price'] ?? $book['price'],
                'purchase_date' => $_POST['purchase_date'] ?? $book['purchase_date'],
                'keywords' => $_POST['keywords'] ?? $book['keywords'],
                'is_reference' => isset($_POST['is_reference']) ? 1 : $book['is_reference'],
                'is_rare' => isset($_POST['is_rare']) ? 1 : $book['is_rare']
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
            
            if ($this->bookModel->update($id, $bookData)) {
                log_activity(get_user_id(), 'edit_book', "Edited book: {$bookData['title']}");
                jsonResponse(['success' => true, 'message' => 'Book updated successfully']);
            } else {
                errorResponse('Failed to update book', 500);
            }
        } catch (Exception $e) {
            error_log("Update book error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Delete book
     */
    public function deleteBook($id) {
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
    public function searchBooks() {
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
    public function getBookByBarcode() {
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
    public function getBookByISBN() {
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
}