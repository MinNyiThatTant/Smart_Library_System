<?php
/**
 * API Entry Point
 */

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

// Helper functions for API
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function errorResponse($message, $statusCode = 400) {
    jsonResponse(['success' => false, 'message' => $message], $statusCode);
}

function successResponse($data = null, $message = 'Success') {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}


require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

// Parse request
$requestUri = str_replace('/api/', '', $_SERVER['REQUEST_URI']);
$requestMethod = $_SERVER['REQUEST_METHOD'];
$pathParts = explode('/', trim($requestUri, '/'));
$endpoint = $pathParts[0] ?? '';
$id = $pathParts[1] ?? null;

// Load API controllers
require_once __DIR__ . '/../controllers/API/BookAPI.php';
require_once __DIR__ . '/../controllers/API/BorrowAPI.php';
require_once __DIR__ . '/../controllers/API/AuthAPI.php';
require_once __DIR__ . '/../controllers/API/RecommendationAPI.php';
require_once __DIR__ . '/../controllers/API/NotificationAPI.php';

// Route requests
try {
    switch ($endpoint) {
        case 'auth':
            $controller = new AuthAPI();
            switch ($requestMethod) {
                case 'POST':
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
                        default:
                            jsonResponse(['error' => 'Invalid action'], 404);
                    }
                    break;
                default:
                    jsonResponse(['error' => 'Method not allowed'], 405);
            }
            break;

        case 'books':
            $controller = new BookAPI();
            switch ($requestMethod) {
                case 'GET':
                    if ($id) {
                        $controller->getBook($id);
                    } else {
                        $controller->getBooks();
                    }
                    break;
                case 'POST':
                    $controller->createBook();
                    break;
                case 'PUT':
                    if ($id) {
                        $controller->updateBook($id);
                    } else {
                        jsonResponse(['error' => 'Book ID required'], 400);
                    }
                    break;
                case 'DELETE':
                    if ($id) {
                        $controller->deleteBook($id);
                    } else {
                        jsonResponse(['error' => 'Book ID required'], 400);
                    }
                    break;
                default:
                    jsonResponse(['error' => 'Method not allowed'], 405);
            }
            break;

        case 'borrow':
            $controller = new BorrowAPI();
            switch ($requestMethod) {
                case 'GET':
                    if ($id) {
                        $controller->getBorrow($id);
                    } else {
                        $controller->getBorrowings();
                    }
                    break;
                case 'POST':
                    $controller->createBorrow();
                    break;
                case 'PUT':
                    if ($id) {
                        $controller->returnBook($id);
                    } else {
                        jsonResponse(['error' => 'Borrow ID required'], 400);
                    }
                    break;
                default:
                    jsonResponse(['error' => 'Method not allowed'], 405);
            }
            break;

        case 'recommendations':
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
                    jsonResponse(['error' => 'Method not allowed'], 405);
            }
            break;

        case 'notifications':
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
                        jsonResponse(['error' => 'Notification ID required'], 400);
                    }
                    break;
                case 'DELETE':
                    if ($id) {
                        $controller->deleteNotification($id);
                    } else {
                        jsonResponse(['error' => 'Notification ID required'], 400);
                    }
                    break;
                default:
                    jsonResponse(['error' => 'Method not allowed'], 405);
            }
            break;

        default:
            jsonResponse(['error' => 'Endpoint not found'], 404);
    }
} catch (Exception $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}