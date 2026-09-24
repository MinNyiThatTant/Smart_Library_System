<?php
/**
 * API: Publishers (CRUD)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Publisher.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$publisherModel = new Publisher();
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
    if (preg_match('#/api/publishers/(\d+)#', $requestUri, $matches)) {
        $id = (int)$matches[1];
    }
}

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
    // ✅ GET
    if ($method === 'GET') {
        if ($id) {
            $publisher = $publisherModel->getById($id);
            if ($publisher) {
                echo json_encode(['success' => true, 'data' => $publisher]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Publisher not found']);
            }
        } else {
            $publishers = $publisherModel->getAll();
            echo json_encode(['success' => true, 'data' => $publishers]);
        }
        exit;
    }
    
    // ✅ CSRF Verify
    $input = getRequestInput();
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // ✅ POST — Create
    if ($method === 'POST') {
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Publisher name is required']);
            exit;
        }
        
        $existing = $publisherModel->getByName($name);
        if ($existing) {
            echo json_encode([
                'success' => true,
                'message' => 'Publisher already exists',
                'data' => ['id' => (int)$existing['id'], 'name' => $existing['name']]
            ]);
            exit;
        }
        
        $newId = $publisherModel->create([
    'name' => $name,
    'address' => trim($input['address'] ?? ''),
    'phone' => trim($input['phone'] ?? ''),
    'email' => trim($input['email'] ?? ''),
    'website' => trim($input['website'] ?? '')
]);
        
        if ($newId) {
            echo json_encode([
                'success' => true,
                'message' => 'Publisher created successfully',
                'data' => ['id' => (int)$newId, 'name' => $name]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create publisher']);
        }
        exit;
    }
    
    // ✅ PUT — Update
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Publisher ID required']);
            exit;
        }
        
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Publisher name is required']);
            exit;
        }
        
        $result = $publisherModel->update($id, [
            'name' => $name,
            'address' => trim($input['address'] ?? ''),
            'phone' => trim($input['phone'] ?? ''),
            'email' => trim($input['email'] ?? ''),
            'website' => trim($input['website'] ?? ''),
            'contact_person' => trim($input['contact_person'] ?? '')
        ]);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Publisher updated successfully' : 'Failed to update publisher'
        ]);
        exit;
    }
    
    // ✅ DELETE
    if ($method === 'DELETE') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Publisher ID required']);
            exit;
        }
        
        $publisher = $publisherModel->getById($id);
        if (!$publisher) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Publisher not found']);
            exit;
        }
        
        $result = $publisherModel->delete($id);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Publisher deleted successfully' : 'Failed to delete publisher'
        ]);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    error_log("Publishers API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}