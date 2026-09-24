<?php
/**
 * API: Authors (CRUD)
 * 
 * GET    /api/authors           → List all
 * GET    /api/authors/{id}      → Get one
 * POST   /api/authors           → Create
 * PUT    /api/authors/{id}      → Update
 * DELETE /api/authors/{id}      → Delete
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Author.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$authorModel = new Author();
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
    if (preg_match('#/api/authors/(\d+)#', $requestUri, $matches)) {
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
    // ✅ GET
    // ============================================
    if ($method === 'GET') {
        if ($id) {
            $author = $authorModel->getById($id);
            if ($author) {
                echo json_encode(['success' => true, 'data' => $author]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Author not found']);
            }
        } else {
            $authors = $authorModel->getAll();
            echo json_encode(['success' => true, 'data' => $authors]);
        }
        exit;
    }
    
    // ============================================
    // ✅ CSRF Verify
    // ============================================
    $input = getRequestInput();
    $csrfValid = verify_csrf_token();
    
    if (!$csrfValid) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    
    // ============================================
    // ✅ POST — Create
    // ============================================
    if ($method === 'POST') {
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Author name is required']);
            exit;
        }
        
        // Duplicate check
        $existing = $authorModel->getByName($name);
        if ($existing) {
            echo json_encode([
                'success' => true,
                'message' => 'Author already exists',
                'data' => ['id' => (int)$existing['id'], 'name' => $existing['name']]
            ]);
            exit;
        }
        
        $newId = $authorModel->create([
            'name' => $name,
            'biography' => trim($input['biography'] ?? ''),
            'birth_date' => $input['birth_date'] ?? null,
            'death_date' => $input['death_date'] ?? null,
            'nationality' => trim($input['nationality'] ?? ''),
            'website' => trim($input['website'] ?? ''),
            'email' => trim($input['email'] ?? '')
        ]);
        
        if ($newId) {
            echo json_encode([
                'success' => true,
                'message' => 'Author created successfully',
                'data' => ['id' => (int)$newId, 'name' => $name]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create author']);
        }
        exit;
    }
    
    // ============================================
    // ✅ PUT — Update
    // ============================================
    if ($method === 'PUT') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Author ID required']);
            exit;
        }
        
        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Author name is required']);
            exit;
        }
        
        $result = $authorModel->update($id, [
            'name' => $name,
            'biography' => trim($input['biography'] ?? ''),
            'birth_date' => $input['birth_date'] ?? null,
            'death_date' => $input['death_date'] ?? null,
            'nationality' => trim($input['nationality'] ?? ''),
            'website' => trim($input['website'] ?? ''),
            'email' => trim($input['email'] ?? '')
        ]);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Author updated successfully' : 'Failed to update author'
        ]);
        exit;
    }
    
    // ============================================
    // ✅ DELETE
    // ============================================
    if ($method === 'DELETE') {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Author ID required']);
            exit;
        }
        
        $author = $authorModel->getById($id);
        if (!$author) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Author not found']);
            exit;
        }
        
        $result = $authorModel->delete($id);
        
        echo json_encode([
            'success' => (bool)$result,
            'message' => $result ? 'Author deleted successfully' : 'Failed to delete author'
        ]);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    
} catch (Exception $e) {
    error_log("Authors API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}