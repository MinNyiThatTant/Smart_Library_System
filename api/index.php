<?php

/**
 * API Entry Point
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

// Load models
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Member.php';

// Load API controllers
require_once __DIR__ . '/../controllers/API/BookAPI.php';
require_once __DIR__ . '/../controllers/API/BorrowAPI.php';
require_once __DIR__ . '/../controllers/API/AuthAPI.php';
require_once __DIR__ . '/../controllers/API/RecommendationAPI.php';
require_once __DIR__ . '/../controllers/API/NotificationAPI.php';
require_once __DIR__ . '/../controllers/API/ProfileAPI.php';
require_once __DIR__ . '/../controllers/API/MemberAPI.php';
require_once __DIR__ . '/../controllers/API/AuthorAPI.php';      // ✅ ADD THIS
require_once __DIR__ . '/../controllers/API/PublisherAPI.php';   // ✅ ADD THIS


// Parse request
$requestUri = $_SERVER['REQUEST_URI'];

// Remove query string if any
if (($pos = strpos($requestUri, '?')) !== false) {
    $requestUri = substr($requestUri, 0, $pos);
}

// Get the base path
$basePath = '/smart-library-system/api/';

// Remove the base path from the URI
if (strpos($requestUri, $basePath) === 0) {
    $requestUri = substr($requestUri, strlen($basePath));
}

// Remove any leading/trailing slashes
$requestUri = trim($requestUri, '/');

// Split into parts
$pathParts = empty($requestUri) ? [] : explode('/', $requestUri);
$endpoint = $pathParts[0] ?? '';
$id = $pathParts[1] ?? null;

$requestMethod = $_SERVER['REQUEST_METHOD'];

// Route requests
try {
    switch ($endpoint) {
        // ============================================
        // AUTH ENDPOINTS
        // ============================================
        case 'auth':
            if (!class_exists('AuthAPI')) {
                errorResponse('Auth API not available', 500);
            }
            $controller = new AuthAPI();
            if ($requestMethod !== 'POST') {
                errorResponse('Method not allowed. Use POST', 405);
            }
            $action = $id ?? 'login';
            switch ($action) {
                case 'login':
                    $controller->login();
                    break;
                case 'logout':
                    $controller->logout();
                    break;
                case 'register':
                    $controller->register();
                    break;
                case 'forgot-password':
                    $controller->forgotPassword();
                    break;
                case 'reset-password':
                    $controller->resetPassword();
                    break;
                case 'change-password':
                    $controller->changePassword();
                    break;
                default:
                    errorResponse('Invalid action: ' . $action, 404);
            }
            break;

        // ============================================
        // PROFILE ENDPOINTS
        // ============================================
        case 'profile':
            if (!class_exists('ProfileAPI')) {
                errorResponse('Profile API not available', 500);
            }
            $controller = new ProfileAPI();
            switch ($requestMethod) {
                case 'GET':
                    $controller->getProfile();
                    break;
                case 'POST':
                case 'PUT':
                    $controller->updateProfile();
                    break;
                default:
                    errorResponse('Method not allowed', 405);
            }
            break;

        // ============================================
        // BOOKS ENDPOINTS
        // ============================================
        case 'books':
    if (!class_exists('BookAPI')) {
        errorResponse('Book API not available', 500);
    }
    $controller = new BookAPI();
    switch ($requestMethod) {
        case 'GET':
            if ($id === 'barcode') {
                $controller->getBookByBarcode();
            } elseif ($id === 'isbn') {
                $controller->getBookByISBN();
            } elseif ($id === 'search') {
                $controller->searchBooks();
            } elseif ($id === 'import') {
                $controller->importBooks();
            } elseif ($id === 'export') {
                $controller->exportBooks();
            } elseif ($id === 'import-history') {
                // $controller->getImportHistory();
            } elseif ($id) {
                $controller->getBook($id);
            } else {
                $controller->getBooks();
            }
            break;
        case 'POST':
            // ✅ Check if it's an update (with _method=PUT)
            if ($id && isset($_POST['_method']) && $_POST['_method'] === 'PUT') {
                $controller->updateBook($id);
            } elseif ($id === 'import') {
                $controller->importBooks();
            } else {
                $controller->createBook();
            }
            break;
        case 'PUT':
            if ($id) {
                $controller->updateBook($id);
            } else {
                errorResponse('Book ID required', 400);
            }
            break;
        case 'DELETE':
            if ($id) {
                $controller->deleteBook($id);
            } else {
                errorResponse('Book ID required', 400);
            }
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
    break;

        // ============================================
        // AUTHORS ENDPOINTS - ✅ ADD THIS
        // ============================================
        case 'authors':
            if (!class_exists('AuthorAPI')) {
                require_once __DIR__ . '/../controllers/API/AuthorAPI.php';
            }
            $controller = new AuthorAPI();
            switch ($requestMethod) {
                case 'GET':
                    $controller->getAll();
                    break;
                case 'POST':
                    $controller->create();
                    break;
                case 'PUT':
                    if ($id) {
                        $controller->update($id);
                    } else {
                        errorResponse('Author ID required', 400);
                    }
                    break;
                case 'DELETE':
                    if ($id) {
                        $controller->delete($id);
                    } else {
                        errorResponse('Author ID required', 400);
                    }
                    break;
                default:
                    errorResponse('Method not allowed', 405);
            }
            break;

        // ============================================
        // PUBLISHERS ENDPOINTS - ✅ ADD THIS
        // ============================================
        case 'publishers':
            if (!class_exists('PublisherAPI')) {
                require_once __DIR__ . '/../controllers/API/PublisherAPI.php';
            }
            $controller = new PublisherAPI();
            switch ($requestMethod) {
                case 'GET':
                    $controller->getAll();
                    break;
                case 'POST':
                    $controller->create();
                    break;
                case 'PUT':
                    if ($id) {
                        $controller->update($id);
                    } else {
                        errorResponse('Publisher ID required', 400);
                    }
                    break;
                case 'DELETE':
                    if ($id) {
                        $controller->delete($id);
                    } else {
                        errorResponse('Publisher ID required', 400);
                    }
                    break;
                default:
                    errorResponse('Method not allowed', 405);
            }
            break;

        // ============================================
        // BORROW ENDPOINTS
        // ============================================
        case 'borrow':
            if (!class_exists('BorrowAPI')) {
                errorResponse('Borrow API not available', 500);
            }
            $controller = new BorrowAPI();
            switch ($requestMethod) {
                case 'GET':
                    if ($id) {
                        // Check for special actions
                        if ($id === 'member-info') {
                            $controller->getMemberInfo();
                        } elseif ($id === 'available-copies') {
                            $controller->getAvailableCopies();
                        } elseif ($id === 'search-by-barcode') {        // ✅ ဒါကို ထည့်
                            $controller->searchByBarcode();
                        } elseif ($id === 'overdue') {
                            $controller->getOverdue();
                        } elseif ($id === 'due-soon') {
                            $controller->getDueSoon();
                        } elseif ($id === 'stats') {
                            $controller->getStatistics();
                        } else {
                            $controller->getBorrow($id);
                        }
                    } else {
                        $controller->getBorrowings();
                    }
                    break;
                case 'POST':
                    $controller->createBorrow();
                    break;
                case 'PUT':
                    if ($id) {
                        if (isset($pathParts[2]) && $pathParts[2] === 'renew') {
                            $controller->renewBook($id);
                        } else {
                            $controller->returnBook($id);
                        }
                    } else {
                        errorResponse('Borrow ID required', 400);
                    }
                    break;
                default:
                    errorResponse('Method not allowed', 405);
            }
            break;

        // ============================================
        // RECOMMENDATIONS ENDPOINTS
        // ============================================
        case 'recommendations':
            if (!class_exists('RecommendationAPI')) {
                errorResponse('Recommendation API not available', 500);
            }
            $controller = new RecommendationAPI();
            switch ($requestMethod) {
                case 'GET':
                    if ($id) {
                        $controller->getRecommendations($id);
                    } else {
                        $controller->getAllRecommendations();
                    }
                    break;
                case 'POST':
                    $controller->generateRecommendations();
                    break;
                default:
                    errorResponse('Method not allowed', 405);
            }
            break;

        // ============================================
        // NOTIFICATIONS ENDPOINTS
        // ============================================
        case 'notifications':
            if (!class_exists('NotificationAPI')) {
                errorResponse('Notification API not available', 500);
            }
            $controller = new NotificationAPI();
            switch ($requestMethod) {
                case 'GET':
                    if ($id) {
                        $controller->getNotification($id);
                    } else {
                        $controller->getNotifications();
                    }
                    break;
                case 'POST':
                    $controller->createNotification();
                    break;
                case 'PUT':
                    if ($id) {
                        $controller->markAsRead($id);
                    } else {
                        errorResponse('Notification ID required', 400);
                    }
                    break;
                case 'DELETE':
                    if ($id) {
                        $controller->deleteNotification($id);
                    } else {
                        errorResponse('Notification ID required', 400);
                    }
                    break;
                default:
                    errorResponse('Method not allowed', 405);
            }
            break;

        // ============================================
        // DASHBOARD ENDPOINTS
        // ============================================
        case 'dashboard':
            if ($requestMethod !== 'GET') {
                errorResponse('Method not allowed. Use GET', 405);
            }
            if ($id !== 'stats') {
                errorResponse('Invalid dashboard action', 404);
            }

            require_login();

            $db = Database::getInstance()->getConnection();
            $stats = [];

            $stmt = $db->query("SELECT COUNT(*) as total FROM books");
            $stats['total_books'] = $stmt->fetch()['total'] ?? 0;

            $stmt = $db->query("SELECT COUNT(*) as total FROM books WHERE status = 'available' AND available_copies > 0");
            $stats['available_books'] = $stmt->fetch()['total'] ?? 0;

            $stmt = $db->query("SELECT COUNT(*) as total FROM members WHERE is_verified = 1");
            $stats['total_members'] = $stmt->fetch()['total'] ?? 0;

            $stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE status IN ('borrowed', 'overdue')");
            $stats['active_borrowings'] = $stmt->fetch()['total'] ?? 0;

            $stmt = $db->query("SELECT COUNT(*) as total FROM borrowings WHERE due_date < CURDATE() AND status IN ('borrowed', 'overdue')");
            $stats['overdue_borrowings'] = $stmt->fetch()['total'] ?? 0;

            $stmt = $db->query("SELECT SUM(amount) as total FROM fines WHERE status = 'pending'");
            $stats['pending_fines'] = $stmt->fetch()['total'] ?? 0;

            jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
            break;

        // ============================================
        // CATEGORIES ENDPOINTS - ✅ ADD THIS
        // ============================================
        case 'categories':
            if (!class_exists('CategoryAPI')) {
                require_once __DIR__ . '/../controllers/API/CategoryAPI.php';
            }
            $controller = new CategoryAPI();
            switch ($requestMethod) {
                case 'GET':
                    $controller->getAll();
                    break;
                case 'POST':
                    $controller->create();
                    break;
                default:
                    errorResponse('Method not allowed', 405);
            }
            break;

        // ============================================
        // MEMBERS ENDPOINTS
        // ============================================
        case 'members':
    if (!class_exists('MemberAPI')) {
        errorResponse('Member API not available', 500);
    }
    $controller = new MemberAPI();
    switch ($requestMethod) {
        case 'GET':
            if ($id === 'search') {
                $controller->search();
            } else {
                $controller->getAll();
            }
            break;
        case 'POST':
            $controller->create();
            break;
        case 'PUT':
            if ($id) {
                $controller->update($id);
            } else {
                errorResponse('Member ID required', 400);
            }
            break;
        case 'DELETE':  // ✅ ADD THIS
            if ($id) {
                $controller->delete($id);
            } else {
                errorResponse('Member ID required', 400);
            }
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
    break;

        // ============================================
        // DEFAULT - Endpoint not found
        // ============================================
        default:
            error_log("Endpoint not found: " . $endpoint);
            errorResponse('Endpoint not found: ' . $endpoint, 404);
    }
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    errorResponse($e->getMessage(), 500);
}
