<?php
/**
 * Publisher API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../models/Publisher.php';

class PublisherAPI {
    private $publisherModel;
    private $db;
    
    public function __construct() {
        $this->publisherModel = new Publisher();
        $this->db = Database::getInstance()->getConnection();
        require_login();
    }
    
    /**
     * Get all publishers
     * GET /api/publishers
     */
    public function getAll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $publishers = $this->publisherModel->getAll();
            jsonResponse([
                'success' => true,
                'data' => $publishers
            ]);
        } catch (Exception $e) {
            error_log("Get publishers error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Create new publisher
     * POST /api/publishers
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
                errorResponse('Publisher name is required', 400);
            }
            
            // Check if publisher already exists
            $existing = $this->publisherModel->getByName($name);
            if ($existing) {
                errorResponse('Publisher already exists', 400);
            }
            
            $data = [
                'name' => $name,
                'address' => $_POST['address'] ?? null,
                'phone' => $_POST['phone'] ?? null,
                'email' => $_POST['email'] ?? null,
                'website' => $_POST['website'] ?? null
            ];
            
            $result = $this->publisherModel->create($data);
            if ($result) {
                $publisherId = $this->db->lastInsertId();
                log_activity(get_user_id(), 'add_publisher', "Added publisher: $name");
                jsonResponse([
                    'success' => true,
                    'message' => 'Publisher added successfully',
                    'data' => ['id' => $publisherId]
                ]);
            } else {
                errorResponse('Failed to add publisher', 500);
            }
        } catch (Exception $e) {
            error_log("Create publisher error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Update publisher
     * PUT /api/publishers/{id}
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
            
            $publisher = $this->publisherModel->getById($id);
            if (!$publisher) {
                errorResponse('Publisher not found', 404);
            }
            
            $name = trim($_POST['name'] ?? $publisher['name']);
            if (empty($name)) {
                errorResponse('Publisher name is required', 400);
            }
            
            $data = [
                'name' => $name,
                'address' => $_POST['address'] ?? $publisher['address'],
                'phone' => $_POST['phone'] ?? $publisher['phone'],
                'email' => $_POST['email'] ?? $publisher['email'],
                'website' => $_POST['website'] ?? $publisher['website']
            ];
            
            $result = $this->publisherModel->update($id, $data);
            if ($result) {
                log_activity(get_user_id(), 'edit_publisher', "Edited publisher: $name");
                jsonResponse([
                    'success' => true,
                    'message' => 'Publisher updated successfully'
                ]);
            } else {
                errorResponse('Failed to update publisher', 500);
            }
        } catch (Exception $e) {
            error_log("Update publisher error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Delete publisher
     * DELETE /api/publishers/{id}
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
            $publisher = $this->publisherModel->getById($id);
            if (!$publisher) {
                errorResponse('Publisher not found', 404);
            }
            
            $result = $this->publisherModel->delete($id);
            if ($result) {
                log_activity(get_user_id(), 'delete_publisher', "Deleted publisher: {$publisher['name']}");
                jsonResponse([
                    'success' => true,
                    'message' => 'Publisher deleted successfully'
                ]);
            } else {
                errorResponse('Failed to delete publisher', 500);
            }
        } catch (Exception $e) {
            error_log("Delete publisher error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
}