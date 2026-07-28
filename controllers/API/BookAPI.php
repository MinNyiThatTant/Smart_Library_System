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
    
    public function __construct() {
        $this->bookModel = new Book();
        $this->categoryModel = new Category();
        $this->authorModel = new Author();
        $this->publisherModel = new Publisher();
        
        // Require authentication for all book API endpoints
        require_login();
    }
    
    /**
     * Get all books with pagination and filters
     */
    public function getBooks() {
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
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get single book by ID
     */
    public function getBook($id) {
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
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Create new book
     */
    public function createBook() {
        require_role('librarian');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            $bookData = [
                'title' => $_POST['title'] ?? '',
                'subtitle' => $_POST['subtitle'] ?? null,
                'isbn' => $_POST['isbn'] ?? null,
                'call_number' => $_POST['call_number'] ?? null,
                'edition' => $_POST['edition'] ?? null,
                'volume' => $_POST['volume'] ?? null,
                'language' => $_POST['language'] ?? 'English',
                'pages' => $_POST['pages'] ?? null,
                'publication_year' => $_POST['publication_year'] ?? null,
                'description' => $_POST['description'] ?? null,
                'category_id' => $_POST['category_id'] ?? null,
                'author_id' => $_POST['author_id'] ?? null,
                'publisher_id' => $_POST['publisher_id'] ?? null,
                'shelf_id' => $_POST['shelf_id'] ?? null,
                'rack_number' => $_POST['rack_number'] ?? null,
                'total_copies' => $_POST['total_copies'] ?? 1,
                'price' => $_POST['price'] ?? null,
                'purchase_date' => $_POST['purchase_date'] ?? null,
                'keywords' => $_POST['keywords'] ?? null,
                'is_reference' => isset($_POST['is_reference']) ? 1 : 0,
                'is_rare' => isset($_POST['is_rare']) ? 1 : 0
            ];
            
            // Handle cover image upload
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadFile($_FILES['cover_image'], UPLOAD_PATH . 'books/', ['jpg', 'jpeg', 'png', 'gif']);
                if ($uploadResult['success']) {
                    $bookData['cover_image'] = 'uploads/books/' . $uploadResult['filename'];
                }
            }
            
            // Validate required fields
            if (empty($bookData['title'])) {
                errorResponse('Book title is required', 400);
            }
            
            $result = $this->bookModel->create($bookData);
            if ($result) {
                $bookId = $this->db->lastInsertId();
                
                // Add book copies
                for ($i = 1; $i <= $bookData['total_copies']; $i++) {
                    $copyData = [
                        'book_id' => $bookId,
                        'copy_number' => "COPY-" . str_pad($i, 3, '0', STR_PAD_LEFT),
                        'status' => 'available'
                    ];
                    $this->bookModel->addBookCopy($copyData);
                }
                
                log_activity(get_user_id(), 'add_book', "Added book: {$bookData['title']}");
                jsonResponse(['success' => true, 'message' => 'Book added successfully']);
            } else {
                errorResponse('Failed to add book', 500);
            }
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Update book
     */
    public function updateBook($id) {
        require_role('librarian');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            // Parse PUT data
            parse_str(file_get_contents('php://input'), $putData);
            $data = array_merge($putData, $_POST);
            
            $book = $this->bookModel->getById($id);
            if (!$book) {
                errorResponse('Book not found', 404);
            }
            
            $bookData = [
                'title' => $data['title'] ?? $book['title'],
                'subtitle' => $data['subtitle'] ?? $book['subtitle'],
                'isbn' => $data['isbn'] ?? $book['isbn'],
                'call_number' => $data['call_number'] ?? $book['call_number'],
                'edition' => $data['edition'] ?? $book['edition'],
                'volume' => $data['volume'] ?? $book['volume'],
                'language' => $data['language'] ?? $book['language'],
                'pages' => $data['pages'] ?? $book['pages'],
                'publication_year' => $data['publication_year'] ?? $book['publication_year'],
                'description' => $data['description'] ?? $book['description'],
                'category_id' => $data['category_id'] ?? $book['category_id'],
                'author_id' => $data['author_id'] ?? $book['author_id'],
                'publisher_id' => $data['publisher_id'] ?? $book['publisher_id'],
                'shelf_id' => $data['shelf_id'] ?? $book['shelf_id'],
                'rack_number' => $data['rack_number'] ?? $book['rack_number'],
                'total_copies' => $data['total_copies'] ?? $book['total_copies'],
                'price' => $data['price'] ?? $book['price'],
                'purchase_date' => $data['purchase_date'] ?? $book['purchase_date'],
                'keywords' => $data['keywords'] ?? $book['keywords'],
                'is_reference' => isset($data['is_reference']) ? 1 : $book['is_reference'],
                'is_rare' => isset($data['is_rare']) ? 1 : $book['is_rare']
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
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Delete book
     */
    public function deleteBook($id) {
        require_role('librarian');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            errorResponse('Method not allowed', 405);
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
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Search books
     */
    public function searchBooks() {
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
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get book by barcode
     */
    public function getBookByBarcode() {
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
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get book by ISBN
     */
    public function getBookByISBN() {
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
            errorResponse($e->getMessage(), 500);
        }
    }
}