<?php
/**
 * API: Positions (CRUD)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Position.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$positionModel = new Position();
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
    if (preg_match('#/api/positions/(\d+)#', $requestUri, $matches)) {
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
            $position = $positionModel->getById($id);
            if ($position) {
                echo json_encode(['success' => true, 'data' => $position]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Position not found']);
            }
        } else {
            $positions = $positionModel->getAll();
            echo json_encode(['success' => true, 'data' => $positions]);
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
        echo json_encode(['success' => false, 'message' => 'Position name is required']);
        exit;
    }
    
    // ✅ Duplicate check — case-insensitive
    $existing = $positionModel->getByName($name);
    if ($existing) {
        http_response_code(409);  // ✅ 409 Conflict
        echo json_encode([
            'success' => false,
            'message' => "Position \"{$existing['name']}\" already exists",
            'data' => ['id' => (int)$existing['id'], 'name' => $existing['name']]
        ]);
        exit;
    }
        
        $newId = $positionModel->create([
            'name' => $name,
            'description' => trim($input['description'] ?? ''),
            'for_role' => $input['for_role'] ?? 'both',
            'sort_order' => (int)($input['sort_order'] ?? 0)
        ]);
        
        if ($newId) {
            echo json_encode([
                'success' => true,
                'message' => 'Position created successfully',
                'data' => ['id' => (int)$newId, 'name' => $name]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create position']);
        }
        exit;
    }
    
    // ✅ PUT — Update
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Position ID required']);
            exit;
        }
        
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Position name is required']);
            exit;
        }
        
        $result = $positionModel->update($id, [
            'name' => $name,
            'description' => trim($input['description'] ?? ''),
            'for_role' => $input['for_role'] ?? 'both',
            'sort_order' => (int)($input['sort_order'] ?? 0)
        ]);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Position updated successfully' : 'Failed to update position'
        ]);
        exit;
    }
    
    // ✅ DELETE
    if ($method === 'DELETE') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Position ID required']);
            exit;
        }
        
        $position = $positionModel->getById($id);
        if (!$position) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Position not found']);
            exit;
        }
        
        $result = $positionModel->delete($id);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Position deleted successfully' : 'Failed to delete position'
        ]);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    error_log("Positions API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}