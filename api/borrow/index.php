<?php
/**
 * API: Borrow (GET, POST, PUT)
 * 
 * GET  /api/borrow/{id}    → Get borrowing info
 * POST /api/borrow         → Issue book
 * PUT  /api/borrow/{id}    → Return book
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Borrow.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/Book.php';
require_once __DIR__ . '/../../models/Setting.php';
require_once __DIR__ . '/../../models/Fine.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$borrowModel = new Borrow();
$memberModel = new Member();
$method = $_SERVER['REQUEST_METHOD'];

// ✅ Method Override — $_POST ဒါမှမဟုတ် php://input
if ($method === 'POST') {
    $overrideMethod = $_POST['_method'] 
                   ?? $_GET['_method'] 
                   ?? null;
    
    // php://input ကနေလည်း စစ်
    if (!$overrideMethod) {
        $method = strtoupper($overrideMethod);
        $rawInput = file_get_contents('php://input');
        if (!empty($rawInput)) {
            parse_str($rawInput, $parsed);
            $overrideMethod = $parsed['_method'] ?? null;
        }
    }
    
    if ($overrideMethod) {
        $method = strtoupper($overrideMethod);
    }
}

// ✅ Get ID
$id = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
} else {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#/api/borrow/(\d+)#', $requestUri, $matches)) {
        $id = (int)$matches[1];
    }
}

/**
 * ✅ Input reader
 */
function getRequestInput() {
    $input = [];
    if (!empty($_POST)) $input = $_POST;
    if (!empty($_GET)) $input = array_merge($input, $_GET);
    
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $jsonInput = json_decode($rawInput, true);
        if (is_array($jsonInput)) {
            $input = array_merge($input, $jsonInput);
        } else {
            parse_str($rawInput, $urlEncoded);
            if (!empty($urlEncoded)) {
                $input = array_merge($input, $urlEncoded);
            }
        }
    }
    return $input;
}

try {
    // ============================================
    // ✅ GET — Get borrowing info
    // ============================================
    if ($method === 'GET') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Borrow ID required']);
            exit;
        }
        
        $borrowing = $borrowModel->getById($id);
        
        if (!$borrowing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Borrowing record not found']);
            exit;
        }
        
        echo json_encode(['success' => true, 'data' => $borrowing]);
        exit;
    }
    
    // ============================================
    // ✅ CSRF Verify — POST/PUT
    // ============================================
    $input = getRequestInput();
    $csrfValid = false;
    
    if (!empty($input['csrf_token'])) {
        $csrfValid = verify_csrf_token($input['csrf_token']);
    }
    if (!$csrfValid) {
        $csrfValid = verify_csrf_token();
    }
    
    if (!$csrfValid) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // ============================================
    // ✅ POST — Issue Book
    // ============================================
    if ($method === 'POST') {
        $memberId = (int)($input['member_id'] ?? 0);
        $bookId   = (int)($input['book_id'] ?? 0);
        $copyId   = (int)($input['copy_id'] ?? 0);
        $notes    = trim($input['notes'] ?? '');
        
        if (!$memberId || !$bookId || !$copyId) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'message' => 'Member, Book, and Copy are required'
            ]);
            exit;
        }
        
        $member = $memberModel->getById($memberId);
        if (!$member) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Member not found']);
            exit;
        }
        
        if (!$memberModel->canBorrow($memberId)) {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'message' => 'Member cannot borrow at this time'
            ]);
            exit;
        }
        
        // Check copy available
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM book_copies WHERE id = ? AND book_id = ? AND status = 'available'");
        $stmt->execute([$copyId, $bookId]);
        $copy = $stmt->fetch();
        
        if (!$copy) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Selected copy is not available']);
            exit;
        }
        
        $borrowDays = $borrowModel->getBorrowDays();
        
        $borrowId = $borrowModel->create([
            'member_id'    => $memberId,
            'book_id'      => $bookId,
            'book_copy_id' => $copyId,
            'borrow_date'  => date('Y-m-d'),
            'due_date'     => date('Y-m-d', strtotime("+$borrowDays days")),
            'issued_by'    => get_user_id(),
            'notes'        => $notes
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Book issued successfully',
            'data' => [
                'borrow_id' => $borrowId,
                'due_date' => date('Y-m-d', strtotime("+$borrowDays days"))
            ]
        ]);
        exit;
    }
    
    // ============================================
    // ✅ PUT — Return Book
    // ============================================
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Borrow ID required']);
            exit;
        }
        
        $returnData = [
            'return_date' => $input['return_date'] ?? date('Y-m-d'),
            'condition'   => $input['condition'] ?? 'good',
            'notes'       => trim($input['notes'] ?? ''),
            'returned_by' => get_user_id()
        ];
        
        $result = $borrowModel->returnBook($id, $returnData);
        
        echo json_encode([
            'success' => true,
            'message' => 'Book returned successfully',
            'data' => $result
        ]);
        exit;
    }
    
    // ============================================
    // ❌ Method not allowed
    // ============================================
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    error_log("Borrow API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}