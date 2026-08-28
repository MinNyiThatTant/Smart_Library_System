<?php
/**
 * Author API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Author.php';

class AuthorAPI {
    private $authorModel;
    private $db;
    
    public function __construct() {
        $this->authorModel = new Author();
        $this->db = Database::getInstance()->getConnection();
        require_login();
    }
    
    /**
     * Get all authors
     * GET /api/authors
     */
    public function getAll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $authors = $this->authorModel->getAll();
            jsonResponse([
                'success' => true,
                'data' => $authors
            ]);
        } catch (Exception $e) {
            error_log("Get authors error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Create new author
     * POST /api/authors
     */
    public function create() {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied', 403);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed. Use POST.', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            $name = trim($_POST['name'] ?? '');
            if (empty($name)) {
                errorResponse('Author name is required', 400);
            }
            
            // Check if author already exists
            $existing = $this->authorModel->getByName($name);
            if ($existing) {
                errorResponse('Author already exists', 400);
            }
            
            $data = [
                'name' => $name,
                'biography' => $_POST['biography'] ?? null,
                'nationality' => $_POST['nationality'] ?? null
            ];
            
            $result = $this->authorModel->create($data);
            if ($result) {
                $authorId = $this->db->lastInsertId();
                log_activity(get_user_id(), 'add_author', "Added author: $name");
                jsonResponse([
                    'success' => true,
                    'message' => 'Author added successfully',
                    'data' => ['id' => $authorId]
                ]);
            } else {
                errorResponse('Failed to add author', 500);
            }
        } catch (Exception $e) {
            error_log("Create author error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Update author
     * PUT /api/authors/{id}
     */
    public function update($id) {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied', 403);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed. Use PUT or POST.', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            // Parse PUT data
            if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
                parse_str(file_get_contents('php://input'), $putData);
                $_POST = array_merge($_POST, $putData);
            }
            
            $author = $this->authorModel->getById($id);
            if (!$author) {
                errorResponse('Author not found', 404);
            }
            
            $name = trim($_POST['name'] ?? $author['name']);
            if (empty($name)) {
                errorResponse('Author name is required', 400);
            }
            
            $data = [
                'name' => $name,
                'biography' => $_POST['biography'] ?? $author['biography'],
                'nationality' => $_POST['nationality'] ?? $author['nationality']
            ];
            
            $result = $this->authorModel->update($id, $data);
            if ($result) {
                log_activity(get_user_id(), 'edit_author', "Edited author: $name");
                jsonResponse([
                    'success' => true,
                    'message' => 'Author updated successfully'
                ]);
            } else {
                errorResponse('Failed to update author', 500);
            }
        } catch (Exception $e) {
            error_log("Update author error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Delete author
     * DELETE /api/authors/{id}
     */
    public function delete($id) {
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied', 403);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            errorResponse('Method not allowed. Use DELETE.', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            $author = $this->authorModel->getById($id);
            if (!$author) {
                errorResponse('Author not found', 404);
            }
            
            $result = $this->authorModel->delete($id);
            if ($result) {
                log_activity(get_user_id(), 'delete_author', "Deleted author: {$author['name']}");
                jsonResponse([
                    'success' => true,
                    'message' => 'Author deleted successfully'
                ]);
            } else {
                errorResponse('Failed to delete author', 500);
            }
        } catch (Exception $e) {
            error_log("Delete author error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
}