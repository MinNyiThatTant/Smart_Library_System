<?php
/**
 * Borrow Controller
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../models/Borrow.php';
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Notification.php';

class BorrowController {
    private $borrowModel;
    private $bookModel;
    private $memberModel;
    private $notificationModel;

    public function __construct() {
        $this->borrowModel = new Borrow();
        $this->bookModel = new Book();
        $this->memberModel = new Member();
        $this->notificationModel = new Notification();
    }

    public function index() {
        require_login();

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $filters = [
            'status' => $_GET['status'] ?? '',
            'member_id' => $_GET['member_id'] ?? '',
            'book_id' => $_GET['book_id'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];

        $borrowings = $this->borrowModel->getAll($limit, $offset, $filters);
        $total = $this->borrowModel->getCount($filters);
        $pagination = paginate($total, $page, $limit);

        $this->render('borrow/index', [
            'borrowings' => $borrowings,
            'pagination' => $pagination,
            'filters' => $filters
        ]);
    }

    public function issue() {
        require_login();
        require_role('librarian');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $memberId = $_POST['member_id'] ?? '';
            $bookId = $_POST['book_id'] ?? '';
            $copyId = $_POST['copy_id'] ?? '';

            // Validate
            if (empty($memberId) || empty($bookId) || empty($copyId)) {
                jsonResponse(['success' => false, 'message' => 'All fields are required'], 400);
            }

            // Check if member can borrow
            if (!$this->memberModel->canBorrow($memberId)) {
                jsonResponse(['success' => false, 'message' => 'Member cannot borrow books. Check membership status, borrow limit, or fines.'], 400);
            }

            // Check if book copy is available
            $copy = $this->bookModel->getBookCopyById($copyId);
            if (!$copy || $copy['status'] !== 'available') {
                jsonResponse(['success' => false, 'message' => 'Book copy is not available'], 400);
            }

            // Calculate due date
            $settings = new Setting();
            $borrowDays = $settings->getMaxBorrowDays();
            $dueDate = date('Y-m-d', strtotime("+$borrowDays days"));

            // Create borrowing
            $borrowData = [
                'member_id' => $memberId,
                'book_id' => $bookId,
                'book_copy_id' => $copyId,
                'due_date' => $dueDate,
                'issued_by' => get_user_id(),
                'notes' => $_POST['notes'] ?? null
            ];

            try {
                $result = $this->borrowModel->create($borrowData);
                
                // Send notification
                $member = $this->memberModel->getById($memberId);
                $book = $this->bookModel->getById($bookId);
                $this->notificationModel->create([
                    'user_id' => $member['user_id'],
                    'member_id' => $memberId,
                    'title' => 'Book Issued',
                    'message' => "You have borrowed '{$book['title']}'. Please return by {$dueDate}.",
                    'type' => 'success',
                    'priority' => 'medium',
                    'link' => '/borrow/index.php'
                ]);

                log_activity(get_user_id(), 'issue_book', "Issued book '{$book['title']}' to member ID: $memberId");
                jsonResponse(['success' => true, 'message' => 'Book issued successfully', 'data' => ['borrow_id' => $result]]);
            } catch (Exception $e) {
                jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
            }
        }

        // Get members and books for dropdown
        $members = $this->memberModel->getAll();
        $books = $this->bookModel->getAll(null, null, ['status' => 'available']);

        $this->render('borrow/issue', [
            'members' => $members,
            'books' => $books
        ]);
    }

    public function return($id = null) {
        require_login();
        require_role('librarian');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $borrowId = $_POST['borrow_id'] ?? '';
            $condition = $_POST['condition'] ?? 'good';
            $notes = $_POST['notes'] ?? '';

            if (empty($borrowId)) {
                jsonResponse(['success' => false, 'message' => 'Borrowing ID is required'], 400);
            }

            $returnData = [
                'returned_by' => get_user_id(),
                'return_date' => date('Y-m-d'),
                'condition' => $condition,
                'notes' => $notes
            ];

            try {
                $result = $this->borrowModel->returnBook($borrowId, $returnData);
                
                // Send notification
                $borrowing = $this->borrowModel->getById($borrowId);
                $member = $this->memberModel->getById($borrowing['member_id']);
                $book = $this->bookModel->getById($borrowing['book_id']);
                
                $message = "You have returned '{$book['title']}'.";
                if ($result['fine_amount'] > 0) {
                    $message .= " A fine of {$result['fine_amount']} has been applied.";
                }
                
                $this->notificationModel->create([
                    'user_id' => $member['user_id'],
                    'member_id' => $borrowing['member_id'],
                    'title' => 'Book Returned',
                    'message' => $message,
                    'type' => $result['fine_amount'] > 0 ? 'warning' : 'info',
                    'priority' => 'medium',
                    'link' => '/borrow/index.php'
                ]);

                log_activity(get_user_id(), 'return_book', "Returned book '{$book['title']}'");
                jsonResponse(['success' => true, 'message' => 'Book returned successfully', 'data' => $result]);
            } catch (Exception $e) {
                jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
            }
        }

        // Get borrowing record if ID provided
        $borrowing = null;
        if ($id) {
            $borrowing = $this->borrowModel->getById($id);
            if (!$borrowing || $borrowing['status'] === 'returned') {
                $_SESSION['flash_error'] = 'Invalid borrowing record';
                header('Location: ' . APP_URL . '/borrow/index.php');
                exit;
            }
        }

        // Get active borrowings for dropdown
        $activeBorrowings = $this->borrowModel->getAll(null, null, ['status' => 'borrowed']);

        $this->render('borrow/return', [
            'borrowing' => $borrowing,
            'activeBorrowings' => $activeBorrowings
        ]);
    }

    public function renew($id) {
        require_login();
        require_role('librarian');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                jsonResponse(['success' => false, 'message' => 'CSRF token validation failed'], 403);
            }

            $borrowId = $_POST['borrow_id'] ?? '';
            if (empty($borrowId)) {
                jsonResponse(['success' => false, 'message' => 'Borrowing ID is required'], 400);
            }

            $renewData = [
                'renewed_by' => get_user_id()
            ];

            try {
                $result = $this->borrowModel->renew($borrowId, $renewData);
                
                // Send notification
                $borrowing = $this->borrowModel->getById($borrowId);
                $member = $this->memberModel->getById($borrowing['member_id']);
                $book = $this->bookModel->getById($borrowing['book_id']);
                
                $this->notificationModel->create([
                    'user_id' => $member['user_id'],
                    'member_id' => $borrowing['member_id'],
                    'title' => 'Book Renewed',
                    'message' => "You have renewed '{$book['title']}'. New due date: {$result['new_due_date']}.",
                    'type' => 'success',
                    'priority' => 'medium',
                    'link' => '/borrow/index.php'
                ]);

                log_activity(get_user_id(), 'renew_book', "Renewed book '{$book['title']}'");
                jsonResponse(['success' => true, 'message' => 'Book renewed successfully', 'data' => $result]);
            } catch (Exception $e) {
                jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
            }
        }

        $borrowing = $this->borrowModel->getById($id);
        if (!$borrowing || $borrowing['status'] === 'returned') {
            jsonResponse(['success' => false, 'message' => 'Invalid borrowing record'], 404);
        }

        $this->render('borrow/renew', ['borrowing' => $borrowing]);
    }

    public function getAvailableCopies() {
        require_login();

        $bookId = $_GET['book_id'] ?? '';
        if (empty($bookId)) {
            jsonResponse(['success' => false, 'message' => 'Book ID is required'], 400);
        }

        $copies = $this->bookModel->getBookCopies($bookId);
        $availableCopies = array_filter($copies, function($copy) {
            return $copy['status'] === 'available';
        });

        jsonResponse([
            'success' => true,
            'data' => array_values($availableCopies)
        ]);
    }

    public function getMemberInfo() {
        require_login();

        $rfid = $_GET['rfid'] ?? '';
        $memberId = $_GET['member_id'] ?? '';

        if (empty($rfid) && empty($memberId)) {
            jsonResponse(['success' => false, 'message' => 'RFID or Member ID required'], 400);
        }

        $member = null;
        if (!empty($rfid)) {
            $member = $this->memberModel->getByRFID($rfid);
        } else {
            $member = $this->memberModel->getById($memberId);
        }

        if (!$member) {
            jsonResponse(['success' => false, 'message' => 'Member not found'], 404);
        }

        $canBorrow = $this->memberModel->canBorrow($member['id']);
        $currentBorrowings = $this->memberModel->getCurrentBorrowings($member['id']);

        jsonResponse([
            'success' => true,
            'data' => [
                'member' => $member,
                'can_borrow' => $canBorrow,
                'current_borrowings' => $currentBorrowings,
                'outstanding_fines' => $member['outstanding_fines']
            ]
        ]);
    }

    public function getBookInfo() {
        require_login();

        $barcode = $_GET['barcode'] ?? '';
        $bookId = $_GET['book_id'] ?? '';

        if (empty($barcode) && empty($bookId)) {
            jsonResponse(['success' => false, 'message' => 'Barcode or Book ID required'], 400);
        }

        $book = null;
        if (!empty($barcode)) {
            $book = $this->bookModel->getByBarcode($barcode);
            if (!$book) {
                $book = $this->bookModel->getBookCopyByBarcode($barcode);
            }
        } else {
            $book = $this->bookModel->getById($bookId);
        }

        if (!$book) {
            jsonResponse(['success' => false, 'message' => 'Book not found'], 404);
        }

        $copies = $this->bookModel->getBookCopies($book['id']);
        $availableCopies = array_filter($copies, function($copy) {
            return $copy['status'] === 'available';
        });

        jsonResponse([
            'success' => true,
            'data' => [
                'book' => $book,
                'available_copies' => array_values($availableCopies),
                'total_copies' => count($copies)
            ]
        ]);
    }

    private function render($view, $data = []) {
        extract($data);
        require_once __DIR__ . '/../views/' . $view . '.php';
    }
}