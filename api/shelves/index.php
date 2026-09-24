<?php
/**
 * API: Shelves (CRUD)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Shelf.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$shelfModel = new Shelf();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

$id = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
} else {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#/api/shelves/(\d+)#', $requestUri, $matches)) {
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
    if ($method === 'GET') {
        if ($id) {
            $shelf = $shelfModel->getById($id);
            if ($shelf) {
                echo json_encode(['success' => true, 'data' => $shelf]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Shelf not found']);
            }
        } else {
            $shelves = $shelfModel->getAll();
            echo json_encode(['success' => true, 'data' => $shelves]);
        }
        exit;
    }
    
    $input = getRequestInput();
    if (!verify_csrf_token()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    if ($method === 'POST') {
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Shelf name is required']);
            exit;
        }
        
        $existing = $shelfModel->getByName($name);
        if ($existing) {
            echo json_encode([
                'success' => true,
                'message' => 'Shelf already exists',
                'data' => ['id' => (int)$existing['id'], 'name' => $existing['name']]
            ]);
            exit;
        }
        
        $newId = $shelfModel->create([
            'name' => $name,
            'location' => trim($input['location'] ?? ''),
            'description' => trim($input['description'] ?? ''),
            'capacity' => (int)($input['capacity'] ?? 0)
        ]);
        
        if ($newId) {
            echo json_encode([
                'success' => true,
                'message' => 'Shelf created successfully',
                'data' => ['id' => (int)$newId, 'name' => $name]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create shelf']);
        }
        exit;
    }
    
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Shelf ID required']);
            exit;
        }
        
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Shelf name is required']);
            exit;
        }
        
        $result = $shelfModel->update($id, [
            'name' => $name,
            'location' => trim($input['location'] ?? ''),
            'description' => trim($input['description'] ?? ''),
            'capacity' => (int)($input['capacity'] ?? 0)
        ]);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Shelf updated successfully' : 'Failed to update shelf'
        ]);
        exit;
    }
    
    if ($method === 'DELETE') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Shelf ID required']);
            exit;
        }
        
        $shelf = $shelfModel->getById($id);
        if (!$shelf) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Shelf not found']);
            exit;
        }
        
        $result = $shelfModel->delete($id);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Shelf deleted successfully' : 'Failed to delete shelf'
        ]);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    error_log("Shelves API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}