<?php
/**
 * API: Categories
 */
header('Content-Type: application/json');

// ✅ Debug log
$logFile = __DIR__ . '/../../debug_categories.log';
file_put_contents($logFile, "\n=== " . date('Y-m-d H:i:s') . " ===\n", FILE_APPEND);
file_put_contents($logFile, "Method: " . ($_SERVER['REQUEST_METHOD'] ?? '') . "\n", FILE_APPEND);
file_put_contents($logFile, "URI: " . ($_SERVER['REQUEST_URI'] ?? '') . "\n", FILE_APPEND);
file_put_contents($logFile, "GET: " . json_encode($_GET) . "\n", FILE_APPEND);
file_put_contents($logFile, "POST: " . json_encode($_POST) . "\n", FILE_APPEND);
file_put_contents($logFile, "Raw: " . file_get_contents('php://input') . "\n", FILE_APPEND);
file_put_contents($logFile, "X-CSRF: " . ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? 'NONE') . "\n", FILE_APPEND);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Category.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$categoryModel = new Category();
$method = $_SERVER['REQUEST_METHOD'];

// ✅ Method Override
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

// ✅ Get ID
$id = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
} else {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#/api/categories/(\d+)#', $requestUri, $matches)) {
        $id = (int)$matches[1];
    }
}

// ✅ Input reader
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
    // GET
    if ($method === 'GET') {
        if ($id) {
            $category = $categoryModel->getById($id);
            if ($category) {
                echo json_encode(['success' => true, 'data' => $category]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Category not found']);
            }
        } else {
            $categories = $categoryModel->getAll();
            echo json_encode(['success' => true, 'data' => $categories]);
        }
        exit;
    }
    
    // ✅ CSRF Token — အားလုံးနည်းလမ်းနဲ့ ရှာ
    $input = getRequestInput();
    $csrfToken = '';
    
    if (!empty($input['csrf_token'])) {
        $csrfToken = $input['csrf_token'];
    } elseif (!empty($_POST['csrf_token'])) {
        $csrfToken = $_POST['csrf_token'];
    } elseif (!empty($_GET['csrf_token'])) {
        $csrfToken = $_GET['csrf_token'];
    } elseif (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'];
    } else {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        foreach ($headers as $name => $value) {
            if (strtolower($name) === 'x-csrf-token') {
                $csrfToken = $value;
                break;
            }
        }
    }
    
    // ✅ Debug
    file_put_contents($logFile, "CSRF Token: " . $csrfToken . "\n", FILE_APPEND);
    
    // ✅ CSRF Verify — function signature check
    $csrfValid = false;
    if (function_exists('verify_csrf_token')) {
        $reflection = new ReflectionFunction('verify_csrf_token');
        if ($reflection->getNumberOfParameters() > 0) {
            $csrfValid = verify_csrf_token($csrfToken);
        } else {
            if (!empty($_SESSION['csrf_token']) && $csrfToken === $_SESSION['csrf_token']) {
                $csrfValid = true;
            }
        }
    }
    
    file_put_contents($logFile, "CSRF Valid: " . ($csrfValid ? 'YES' : 'NO') . "\n", FILE_APPEND);
    
    if (!$csrfValid) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // POST — Create
    if ($method === 'POST') {
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Category name is required']);
            exit;
        }
        
        $existing = $categoryModel->getByName($name);
        if ($existing) {
            echo json_encode([
                'success' => true,
                'message' => 'Category already exists',
                'data' => ['id' => (int)$existing['id'], 'name' => $existing['name']]
            ]);
            exit;
        }
        
        $newId = $categoryModel->create([
            'name' => $name,
            'description' => trim($input['description'] ?? '')
        ]);
        
        if ($newId) {
            echo json_encode([
                'success' => true,
                'message' => 'Category created successfully',
                'data' => ['id' => (int)$newId, 'name' => $name]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create category']);
        }
        exit;
    }
    
    // PUT — Update
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Category ID required']);
            exit;
        }
        
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Category name is required']);
            exit;
        }
        
        $result = $categoryModel->update($id, [
            'name' => $name,
            'description' => trim($input['description'] ?? '')
        ]);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Category updated successfully' : 'Failed to update category'
        ]);
        exit;
    }
    
    // DELETE — Delete
    if ($method === 'DELETE') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Category ID required']);
            exit;
        }
        
        $category = $categoryModel->getById($id);
        if (!$category) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Category not found']);
            exit;
        }
        
        $result = $categoryModel->delete($id);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Category deleted successfully' : 'Failed to delete category'
        ]);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    file_put_contents($logFile, "Exception: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}