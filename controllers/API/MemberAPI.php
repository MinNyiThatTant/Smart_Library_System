<?php
/**
 * Member API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Member.php';

class MemberAPI {
    private $memberModel;
    private $db;
    
    public function __construct() {
        $this->memberModel = new Member();
        $this->db = Database::getInstance()->getConnection();
        require_login();
    }
    
    /**
     * Get all members
     * GET /api/members
     */
    public function getAll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $filters = [];
        
        if (!empty($_GET['search'])) {
            $filters['search'] = $_GET['search'];
        }
        if (!empty($_GET['membership_type'])) {
            $filters['membership_type'] = $_GET['membership_type'];
        }
        if (isset($_GET['is_verified']) && $_GET['is_verified'] !== '') {
            $filters['is_verified'] = (int)$_GET['is_verified'];
        }
        
        $members = $this->memberModel->getAll($limit, $offset, $filters);
        $total = $this->memberModel->getCount($filters);
        
        jsonResponse([
            'success' => true,
            'data' => $members,
            'total' => $total,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset
            ]
        ]);
    }
    
    /**
     * Search members
     * GET /api/members/search?q=query
     */
    public function search() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        $query = $_GET['q'] ?? '';
        
        if (empty($query)) {
            errorResponse('Search term is required', 400);
        }
        
        try {
            $members = $this->memberModel->search($query);
            jsonResponse([
                'success' => true,
                'data' => $members
            ]);
        } catch (Exception $e) {
            error_log("Member search error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Create new member
     * POST /api/members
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
        
        // ... create logic ...
    }
    
    /**
     * Update member
     * PUT /api/members/{id}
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
        
        // ... update logic ...
    }
    
    /**
     * Delete member
     * DELETE /api/members/{id}
     */
    public function delete($id) {
        // ✅ Check permission
        if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
            errorResponse('Permission denied. Only librarians and admins can delete members.', 403);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            errorResponse('Method not allowed. Use DELETE.', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            // ✅ Check if member exists
            $member = $this->memberModel->getById($id);
            if (!$member) {
                errorResponse('Member not found', 404);
            }
            
            // ✅ Check if member has active borrowings
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count 
                FROM borrowings 
                WHERE member_id = ? AND status IN ('borrowed', 'overdue')
            ");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result && $result['count'] > 0) {
                errorResponse('Cannot delete member with active borrowings. Please return all books first.', 400);
            }
            
            // ✅ Delete member
            if ($this->memberModel->delete($id)) {
                log_activity(get_user_id(), 'delete_member', "Deleted member: {$member['full_name']} (ID: $id)");
                jsonResponse([
                    'success' => true,
                    'message' => 'Member deleted successfully'
                ]);
            } else {
                errorResponse('Failed to delete member', 500);
            }
        } catch (Exception $e) {
            error_log("Delete member error: " . $e->getMessage());
            errorResponse($e->getMessage(), 500);
        }
    }
}