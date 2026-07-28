<?php
/**
 * Book Controller
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Author.php';
require_once __DIR__ . '/../models/Publisher.php';
require_once __DIR__ . '/../models/Shelf.php';

class BookController {
    private $bookModel;
    private $categoryModel;
    private $authorModel;
    private $publisherModel;
    private $shelfModel;

    public function __construct() {
        $this->bookModel = new Book();
        $this->categoryModel = new Category();
        $this->authorModel = new Author();
        $this->publisherModel = new Publisher();
        $this->shelfModel = new Shelf();
    }

    public function index() {
        require_login();
        
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = ITEMS_PER_PAGE;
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

        $books = $this->bookModel->getAll($limit, $offset, $filters);
        $total = $this->bookModel->getCount($filters);

        $pagination = paginate($total, $page, $limit);
        $categories = $this->categoryModel->getAll();
        $authors = $this->authorModel->getAll();
        $publishers = $this->publisherModel->getAll();

        $this->render('books/index', [
            'books' => $books,
            'pagination' => $pagination,
            'filters' => $filters,
            'categories' => $categories,
            'authors' => $authors,
            'publishers' => $publishers
        ]);
    }

    public function add() {
        require_login();
        require_role('librarian');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $bookData = [
                'title' => $_POST['title'],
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
                jsonResponse(['success' => false, 'message' => 'Failed to add book'], 500);
            }
        }

        $categories = $this->categoryModel->getAll();
        $authors = $this->authorModel->getAll();
        $publishers = $this->publisherModel->getAll();
        $shelves = $this->shelfModel->getAll();

        $this->render('books/add', [
            'categories' => $categories,
            'authors' => $authors,
            'publishers' => $publishers,
            'shelves' => $shelves
        ]);
    }

    public function edit($id) {
        require_login();
        require_role('librarian');

        $book = $this->bookModel->getById($id);
        if (!$book) {
            $_SESSION['flash_error'] = 'Book not found';
            header('Location: ' . APP_URL . '/books/index.php');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $bookData = [
                'title' => $_POST['title'],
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
                    // Delete old cover image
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
                jsonResponse(['success' => false, 'message' => 'Failed to update book'], 500);
            }
        }

        $categories = $this->categoryModel->getAll();
        $authors = $this->authorModel->getAll();
        $publishers = $this->publisherModel->getAll();
        $shelves = $this->shelfModel->getAll();

        $this->render('books/edit', [
            'book' => $book,
            'categories' => $categories,
            'authors' => $authors,
            'publishers' => $publishers,
            'shelves' => $shelves
        ]);
    }

    public function delete($id) {
        require_login();
        require_role('librarian');

        if (!verify_csrf()) {
            jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
        }

        $book = $this->bookModel->getById($id);
        if (!$book) {
            jsonResponse(['success' => false, 'message' => 'Book not found'], 404);
        }

        // Delete cover image
        if ($book['cover_image'] && file_exists(BASE_PATH . '/' . $book['cover_image'])) {
            deleteFile(BASE_PATH . '/' . $book['cover_image']);
        }

        if ($this->bookModel->delete($id)) {
            log_activity(get_user_id(), 'delete_book', "Deleted book: {$book['title']}");
            jsonResponse(['success' => true, 'message' => 'Book deleted successfully']);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to delete book'], 500);
        }
    }

    public function view($id) {
        require_login();

        $book = $this->bookModel->getById($id);
        if (!$book) {
            $_SESSION['flash_error'] = 'Book not found';
            header('Location: ' . APP_URL . '/books/index.php');
            exit;
        }

        // Increment view count
        $this->bookModel->incrementViews($id);

        $copies = $this->bookModel->getBookCopies($id);
        $borrowHistory = $this->getBorrowHistory($id);

        $this->render('books/view', [
            'book' => $book,
            'copies' => $copies,
            'borrowHistory' => $borrowHistory
        ]);
    }

    private function getBorrowHistory($bookId) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT b.*, u.full_name as member_name, m.membership_number
            FROM borrowings b
            INNER JOIN members m ON b.member_id = m.id
            INNER JOIN users u ON m.user_id = u.id
            WHERE b.book_id = ?
            ORDER BY b.created_at DESC
            LIMIT 20
        ");
        $stmt->execute([$bookId]);
        return $stmt->fetchAll();
    }

    public function import() {
        require_login();
        require_role('librarian');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
                jsonResponse(['success' => false, 'message' => 'Please upload a valid CSV file'], 400);
            }

            // Parse CSV
            $csvData = array_map('str_getcsv', file($_FILES['csv_file']['tmp_name']));
            $headers = array_shift($csvData);
            
            $books = [];
            foreach ($csvData as $row) {
                $bookData = array_combine($headers, $row);
                
                // Create or get author
                if (!empty($bookData['author'])) {
                    $author = $this->authorModel->getByName($bookData['author']);
                    if (!$author) {
                        $this->authorModel->create(['name' => $bookData['author']]);
                        $authorId = $this->db->lastInsertId();
                    } else {
                        $authorId = $author['id'];
                    }
                    $bookData['author_id'] = $authorId;
                }

                // Create or get category
                if (!empty($bookData['category'])) {
                    $category = $this->categoryModel->getByName($bookData['category']);
                    if (!$category) {
                        $this->categoryModel->create(['name' => $bookData['category']]);
                        $categoryId = $this->db->lastInsertId();
                    } else {
                        $categoryId = $category['id'];
                    }
                    $bookData['category_id'] = $categoryId;
                }

                $books[] = $bookData;
            }

            try {
                $result = $this->bookModel->importBooks($books);
                if ($result) {
                    log_activity(get_user_id(), 'import_books', "Imported " . count($books) . " books");
                    jsonResponse(['success' => true, 'message' => 'Books imported successfully']);
                }
            } catch (Exception $e) {
                jsonResponse(['success' => false, 'message' => 'Import failed: ' . $e->getMessage()], 500);
            }
        }

        $this->render('books/import');
    }

    public function export() {
        require_login();
        require_role('librarian');

        $filters = [
            'category_id' => $_GET['category_id'] ?? '',
            'author_id' => $_GET['author_id'] ?? '',
            'publisher_id' => $_GET['publisher_id'] ?? '',
            'status' => $_GET['status'] ?? ''
        ];

        $books = $this->bookModel->exportBooks($filters);

        // Set CSV headers
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="books_export_' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Title', 'ISBN', 'Barcode', 'Category', 'Author', 'Publisher', 'Copies', 'Available', 'Status']);

        foreach ($books as $book) {
            fputcsv($output, [
                $book['id'],
                $book['title'],
                $book['isbn'],
                $book['barcode'],
                $book['category_name'],
                $book['author_name'],
                $book['publisher_name'],
                $book['total_copies'],
                $book['available_copies'],
                $book['status']
            ]);
        }

        fclose($output);
        exit;
    }

    private function render($view, $data = []) {
        extract($data);
        require_once __DIR__ . '/../views/' . $view . '.php';
    }
}