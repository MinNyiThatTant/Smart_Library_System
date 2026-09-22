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
require_once __DIR__ . '/../../models/Setting.php';

class BorrowAPI
{
    private $borrowModel;
    private $bookModel;
    private $memberModel;
    private $notificationModel;
    private $db;

    public function __construct()
    {
        $this->borrowModel = new Borrow();
        $this->bookModel = new Book();
        $this->memberModel = new Member();
        $this->notificationModel = new Notification();
        $this->db = Database::getInstance()->getConnection();

        require_login();
    }

    /**
     * Get all borrowings
     * GET /api/borrow
     */
    public function getBorrowings()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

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
            error_log("Get borrowings error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get single borrowing
     * GET /api/borrow/{id}
     */
    public function getBorrow($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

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
            error_log("Get borrow error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Create new borrowing
     * POST /api/borrow
     */
    public function createBorrow()
{
    error_log("=== CREATE BORROW REQUEST ===");
    error_log("POST: " . print_r($_POST, true));

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    if (!is_logged_in()) {
        errorResponse('You must be logged in', 401);
    }

    if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
        errorResponse('Permission denied. Only librarians can issue books.', 403);
    }

    if (!verify_csrf()) {
        errorResponse('CSRF token validation failed', 403);
    }

    try {
        // ✅ Data အားလုံး ကို သတ်မှတ်
        $memberId = $_POST['member_id'] ?? '';
        $bookId = $_POST['book_id'] ?? '';
        $copyId = $_POST['copy_id'] ?? '';
        $notes = $_POST['notes'] ?? '';   // ✅ ဒါကို ထည့်ပါ

        // ✅ အရင် member_id နဲ့ ရှာ
        $member = $this->memberModel->getById($memberId);
        if (!$member) {
            // မရရင် user_id နဲ့ ရှာ
            $member = $this->memberModel->getByUserId($memberId);
        }

        if (!$member) {
            errorResponse('Member not found. Please check member ID.', 404);
        }

        // ✅ member_id ကို သုံး
        $actualMemberId = $member['id'];
        error_log("✅ Found member: member_id=$actualMemberId, user_id={$member['user_id']}");

        // ... ကျန်တာ အတိုင်း ...

            // Check if member can borrow
            if (!$this->memberModel->canBorrow($actualMemberId)) {
                errorResponse('Member cannot borrow books. Check membership status, borrow limit, or fines.', 400);
            }

            // Check if book copy is available
            $stmt = $this->db->prepare("
                SELECT * FROM book_copies 
                WHERE id = ? AND status = 'available'
            ");
            $stmt->execute([$copyId]);
            $copy = $stmt->fetch();

            if (!$copy) {
                errorResponse('Book copy is not available', 400);
            }

            if ($copy['book_id'] != $bookId) {
                errorResponse('Selected copy does not belong to the selected book', 400);
            }

            // Calculate due date
            $settings = new Setting();
            $borrowDays = $settings->getMaxBorrowDays();
            $dueDate = date('Y-m-d', strtotime("+$borrowDays days"));

            // ✅ Create borrowing with actual member ID
            $borrowData = [
                'member_id' => $actualMemberId,  // ✅ This is 31 (valid)
                'book_id' => $bookId,
                'book_copy_id' => $copyId,
                'due_date' => $dueDate,
                'borrow_date' => date('Y-m-d'),
                'issued_by' => get_user_id(),
                'notes' => $notes
            ];

            error_log("Borrow data: " . print_r($borrowData, true));

            $result = $this->borrowModel->create($borrowData);

            if (!$result) {
                errorResponse('Failed to create borrowing record', 500);
            }

            error_log("✅ Borrow created successfully: $result");

            jsonResponse([
                'success' => true,
                'message' => 'Book issued successfully',
                'data' => ['borrow_id' => $result]
            ]);

        } catch (Exception $e) {
            error_log("Create borrow error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Return book
     * PUT /api/borrow/{id}
     */
    public function returnBook($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed. Use PUT or POST.', 405);
        }

        require_role('librarian');

        if (!verify_csrf()) {
            error_log("⚠️ CSRF validation failed but continuing");
        }

        try {
            // Get data from PUT or POST
            if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
                parse_str(file_get_contents('php://input'), $putData);
                $data = $putData;
            } else {
                $data = $_POST;
            }

            $returnData = [
                'returned_by' => get_user_id(),
                'return_date' => $data['return_date'] ?? date('Y-m-d'),
                'condition' => $data['condition'] ?? 'good',
                'notes' => $data['notes'] ?? ''
            ];

            error_log("Returning book ID: $id, Data: " . print_r($returnData, true));

            $result = $this->borrowModel->returnBook($id, $returnData);

            // Send notification
            $borrowing = $this->borrowModel->getById($id);
            if ($borrowing) {
                $member = $this->memberModel->getById($borrowing['member_id']);
                $book = $this->bookModel->getById($borrowing['book_id']);

                if ($member && $book) {
                    $message = "You have returned '{$book['title']}'.";
                    if ($result['fine_amount'] > 0) {
                        $message .= " A fine of $" . number_format($result['fine_amount'], 2) . " has been applied.";
                    }

                    $this->notificationModel->create([
                        'user_id' => $member['user_id'],
                        'member_id' => $borrowing['member_id'],
                        'title' => 'Book Returned',
                        'message' => $message,
                        'type' => $result['fine_amount'] > 0 ? 'warning' : 'info',
                        'priority' => 'medium',
                        'link' => '/views/borrow/index.php'
                    ]);
                }
            }

            log_activity(get_user_id(), 'return_book', "Returned book ID: $id");

            jsonResponse([
                'success' => true,
                'message' => 'Book returned successfully',
                'data' => $result
            ]);
        } catch (Exception $e) {
            error_log("Return book error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Renew book
     * PUT /api/borrow/{id}/renew
     */
        /**
     * Renew book
     * PUT /api/borrow/{id}/renew
     * 
     * ✅ Permission:
     *   - Librarian/Admin → any borrowing
     *   - User (student/teacher) → own borrowing only
     */
    public function renewBook($id)
    {
        // ✅ Allow both PUT and POST
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed. Use PUT or POST.', 405);
        }

        // ✅ Any logged-in user (not just librarian)
        require_login();

        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }

        try {
            // Parse PUT data
            if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
                parse_str(file_get_contents('php://input'), $putData);
            } else {
                $putData = $_POST;
            }

            // ✅ Get borrowing record
            $borrowing = $this->borrowModel->getById($id);
            if (!$borrowing) {
                errorResponse('Borrowing record not found', 404);
            }

            // ✅ Permission check
            $isStaff = has_role('librarian') || has_role('admin') || has_role('super_admin');
            
            if (!$isStaff) {
                // User can only renew their own borrowing
                $currentMember = $this->memberModel->getByUserId(get_user_id());
                
                if (!$currentMember) {
                    errorResponse('Member record not found for your account', 404);
                }
                
                if ((int)$currentMember['id'] !== (int)$borrowing['member_id']) {
                    errorResponse('You can only renew your own borrowings', 403);
                }
            }

            // ✅ Check borrowing status
            if ($borrowing['status'] === 'returned') {
                errorResponse('This book has already been returned', 400);
            }
            
            if ($borrowing['status'] === 'overdue') {
                errorResponse('Cannot renew overdue book. Please return it first.', 400);
            }
            
            if (in_array($borrowing['status'], ['lost', 'damaged'])) {
                errorResponse('Cannot renew this book (status: ' . $borrowing['status'] . ')', 400);
            }

            // ✅ Check max renewals
            $maxRenewals = $this->borrowModel->getMaxRenewals();
            if ((int)$borrowing['renewal_count'] >= $maxRenewals) {
                errorResponse(
                    "Maximum renewals reached ({$maxRenewals}). Please return the book.",
                    400
                );
            }

            // ✅ Check if book has pending reservations (optional)
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count 
                FROM reservations 
                WHERE book_id = ? AND status = 'active'
            ");
            $stmt->execute([$borrowing['book_id']]);
            $reservation = $stmt->fetch();
            
            if ($reservation && $reservation['count'] > 0) {
                errorResponse(
                    'Cannot renew - another member has reserved this book. Please return it.',
                    400
                );
            }

            // ✅ Renew the book
            $renewData = [
                'renewed_by' => get_user_id()
            ];

            $result = $this->borrowModel->renew($id, $renewData);

            // ✅ Create notification
            $member = $this->memberModel->getById($borrowing['member_id']);
            $book = $this->bookModel->getById($borrowing['book_id']);

            if ($member && $book) {
                $this->notificationModel->create([
                    'user_id' => $member['user_id'],
                    'member_id' => $borrowing['member_id'],
                    'title' => 'Book Renewed',
                    'message' => "You have renewed '{$book['title']}'. New due date: {$result['new_due_date']}. Renewal: {$result['renewal_count']}/{$maxRenewals}.",
                    'type' => 'success',
                    'priority' => 'medium',
                    'link' => '/views/borrow/my_borrowings.php'
                ]);
            }

            // ✅ Log activity
            log_activity(
                get_user_id(),
                'renew_book',
                "Renewed book: {$borrowing['book_title']} (Borrow #{$id})"
            );

            jsonResponse([
                'success' => true,
                'message' => 'Book renewed successfully',
                'data' => [
                    'new_due_date' => $result['new_due_date'],
                    'renewal_count' => $result['renewal_count'],
                    'max_renewals' => $maxRenewals,
                    'borrow_id' => $id,
                    'book_title' => $book['title'] ?? $borrowing['book_title']
                ]
            ]);

        } catch (Exception $e) {
            error_log("Renew book error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get overdue borrowings
     * GET /api/borrow/overdue
     */
    public function getOverdue()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;

        try {
            $overdue = $this->borrowModel->getOverdueList($limit);
            jsonResponse([
                'success' => true,
                'data' => $overdue
            ]);
        } catch (Exception $e) {
            error_log("Get overdue error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get due soon borrowings
     * GET /api/borrow/due-soon
     */
    public function getDueSoon()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $days = isset($_GET['days']) ? (int)$_GET['days'] : 3;

        try {
            $dueSoon = $this->borrowModel->getDueSoon($days);
            jsonResponse([
                'success' => true,
                'data' => $dueSoon
            ]);
        } catch (Exception $e) {
            error_log("Get due soon error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get borrowing statistics
     * GET /api/borrow/stats
     */
    public function getStatistics()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $period = $_GET['period'] ?? 'monthly';

        try {
            $stats = $this->borrowModel->getStatistics($period);
            jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
        } catch (Exception $e) {
            error_log("Get statistics error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    // ============================================
    // ✅ GET MEMBER INFO - FIXED
    // ============================================
    /**
     * Get member info by RFID or member ID
     * GET /api/borrow/member-info?rfid=X  or ?member_id=X
     */
    public function getMemberInfo()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    $rfid = $_GET['rfid'] ?? '';
    $memberId = $_GET['member_id'] ?? '';

    if (empty($rfid) && empty($memberId)) {
        errorResponse('RFID or Member ID required', 400);
    }

    try {
        $member = null;
        if (!empty($rfid)) {
            $member = $this->memberModel->getByRFID($rfid);
        } else {
            // ✅ အရင် member_id နဲ့ ရှာ
            $member = $this->memberModel->getById($memberId);
            if (!$member) {
                // မရရင် user_id နဲ့ ရှာ (fallback)
                $member = $this->memberModel->getByUserId($memberId);
            }
        }

        if (!$member) {
            error_log("❌ Member not found for ID: " . $memberId);
            errorResponse('Member not found', 404);
        }

        $canBorrow = $this->memberModel->canBorrow($member['id']);
        $currentBorrowings = $this->memberModel->getCurrentBorrowings($member['id']);

        // ✅ ရှင်းရှင်းလင်းလင်း member_id နဲ့ user_id ကို ပြ
        jsonResponse([
            'success' => true,
            'data' => [
                'member' => [
                    'id' => (int)$member['id'],              // ✅ member_id (31)
                    'user_id' => (int)$member['user_id'],    // ✅ user_id (44)
                    'full_name' => $member['full_name'],
                    'membership_number' => $member['membership_number'],
                    'membership_type' => $member['membership_type'],
                    'borrow_limit' => (int)$member['borrow_limit'],
                    'current_borrowed' => (int)$member['current_borrowed'],
                    'outstanding_fines' => (float)$member['outstanding_fines'],
                    'is_verified' => (int)$member['is_verified'],
                    'is_active' => (int)$member['is_active'],
                    'expiry_date' => $member['expiry_date']
                ],
                'can_borrow' => $canBorrow,
                'current_borrowings' => $currentBorrowings,
                'outstanding_fines' => (float)($member['outstanding_fines'] ?? 0)
            ]
        ]);
    } catch (Exception $e) {
        error_log("Get member info error: " . $e->getMessage());
        errorResponse($e->getMessage(), 500);
    }
}

    // ============================================
    // ✅ GET AVAILABLE COPIES
    // ============================================
    /**
     * Get available copies for a book
     * GET /api/borrow/available-copies?book_id=X
     */
    public function getAvailableCopies()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $bookId = $_GET['book_id'] ?? '';

        error_log("getAvailableCopies - book_id: " . $bookId);

        if (empty($bookId)) {
            errorResponse('Book ID is required', 400);
        }

        try {
            $stmt = $this->db->prepare("
                SELECT * FROM book_copies 
                WHERE book_id = ? AND status = 'available'
                ORDER BY copy_number ASC
            ");
            $stmt->execute([$bookId]);
            $copies = $stmt->fetchAll();

            error_log("Available copies found: " . count($copies));

            jsonResponse([
                'success' => true,
                'data' => $copies
            ]);
        } catch (Exception $e) {
            error_log("getAvailableCopies error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }

    // ============================================
    // ✅ SEARCH BY BARCODE
    // ============================================
    /**
     * Search borrowing by barcode
     * GET /api/borrow/search-by-barcode?barcode=X
     */
    public function searchByBarcode()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }

        $barcode = $_GET['barcode'] ?? '';

        if (empty($barcode)) {
            errorResponse('Barcode is required', 400);
        }

        try {
            $stmt = $this->db->prepare("
                SELECT 
                    b.id,
                    b.borrow_number,
                    b.book_id,
                    b.member_id,
                    b.due_date,
                    b.status,
                    bk.title as book_title,
                    bk.isbn,
                    bc.copy_number,
                    bc.barcode as copy_barcode,
                    u.full_name as member_name,
                    u.email as member_email
                FROM borrowings b
                INNER JOIN book_copies bc ON b.book_copy_id = bc.id
                INNER JOIN books bk ON b.book_id = bk.id
                INNER JOIN members m ON b.member_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE (bc.barcode = ? OR bk.barcode = ? OR bc.rfid_tag = ?)
                AND b.status IN ('borrowed', 'overdue')
                ORDER BY b.id DESC
                LIMIT 1
            ");
            $stmt->execute([$barcode, $barcode, $barcode]);
            $result = $stmt->fetch();

            if ($result) {
                jsonResponse([
                    'success' => true,
                    'data' => $result
                ]);
            } else {
                jsonResponse([
                    'success' => false,
                    'message' => 'No active borrowing found for this barcode'
                ]);
            }
        } catch (Exception $e) {
            error_log("Search by barcode error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
}