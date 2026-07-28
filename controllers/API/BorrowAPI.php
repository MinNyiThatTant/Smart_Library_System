<?php
/**
 * Borrow API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Borrow.php';
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/Notification.php';

class BorrowAPI {
    private $borrowModel;
    private $bookModel;
    private $memberModel;
    private $notificationModel;
    
    public function __construct() {
        $this->borrowModel = new Borrow();
        $this->bookModel = new Book();
        $this->memberModel = new Member();
        $this->notificationModel = new Notification();
        
        require_login();
    }
    
    /**
     * Get all borrowings
     */
    public function getBorrowings() {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;
        
        $filters = [
            'status' => $_GET['status'] ?? '',
            'member_id' => $_GET['member_id'] ?? '',
            'book_id' => $_GET['book_id'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];
        
        try {
            $borrowings = $this->borrowModel->getAll($limit, $offset, $filters);
            $total = $this->borrowModel->getCount($filters);
            
            jsonResponse([
                'success' => true,
                'data' => $borrowings,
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
     * Get single borrowing
     */
    public function getBorrow($id) {
        try {
            $borrowing = $this->borrowModel->getById($id);
            if (!$borrowing) {
                errorResponse('Borrowing record not found', 404);
            }
            
            jsonResponse([
                'success' => true,
                'data' => $borrowing
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Create new borrowing
     */
    public function createBorrow() {
        require_role('librarian');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            $memberId = $_POST['member_id'] ?? '';
            $bookId = $_POST['book_id'] ?? '';
            $copyId = $_POST['copy_id'] ?? '';
            
            // Validate
            if (empty($memberId) || empty($bookId) || empty($copyId)) {
                errorResponse('All fields are required', 400);
            }
            
            // Check if member can borrow
            if (!$this->memberModel->canBorrow($memberId)) {
                errorResponse('Member cannot borrow books. Check membership status, borrow limit, or fines.', 400);
            }
            
            // Check if book copy is available
            $copy = $this->bookModel->getBookCopyById($copyId);
            if (!$copy || $copy['status'] !== 'available') {
                errorResponse('Book copy is not available', 400);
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
            
            jsonResponse([
                'success' => true,
                'message' => 'Book issued successfully',
                'data' => ['borrow_id' => $result]
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Return book
     */
    public function returnBook($id) {
        require_role('librarian');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            parse_str(file_get_contents('php://input'), $putData);
            
            $returnData = [
                'returned_by' => get_user_id(),
                'return_date' => $putData['return_date'] ?? date('Y-m-d'),
                'condition' => $putData['condition'] ?? 'good',
                'notes' => $putData['notes'] ?? ''
            ];
            
            $result = $this->borrowModel->returnBook($id, $returnData);
            
            // Send notification
            $borrowing = $this->borrowModel->getById($id);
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
            
            jsonResponse([
                'success' => true,
                'message' => 'Book returned successfully',
                'data' => $result
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Renew book
     */
    public function renewBook($id) {
        require_role('librarian');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            parse_str(file_get_contents('php://input'), $putData);
            
            $renewData = [
                'renewed_by' => get_user_id()
            ];
            
            $result = $this->borrowModel->renew($id, $renewData);
            
            // Send notification
            $borrowing = $this->borrowModel->getById($id);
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
            
            jsonResponse([
                'success' => true,
                'message' => 'Book renewed successfully',
                'data' => $result
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get overdue borrowings
     */
    public function getOverdue() {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
        
        try {
            $overdue = $this->borrowModel->getOverdueList($limit);
            jsonResponse([
                'success' => true,
                'data' => $overdue
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get due soon borrowings
     */
    public function getDueSoon() {
        $days = isset($_GET['days']) ? (int)$_GET['days'] : 3;
        
        try {
            $dueSoon = $this->borrowModel->getDueSoon($days);
            jsonResponse([
                'success' => true,
                'data' => $dueSoon
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get borrowing statistics
     */
    public function getStatistics() {
        $period = $_GET['period'] ?? 'monthly';
        
        try {
            $stats = $this->borrowModel->getStatistics($period);
            jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
}