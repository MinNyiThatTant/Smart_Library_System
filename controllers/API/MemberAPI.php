<?php
/**
 * Member API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Member.php';

class MemberAPI {
    private $memberModel;
    
    public function __construct() {
        $this->memberModel = new Member();
        require_login();
    }
    
    /**
     * Search members
     * GET /api/members/search?q=query
     */
    public function search() {
        // Debug log
        error_log("=== MEMBER SEARCH API CALLED ===");
        
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        
        $query = $_GET['q'] ?? '';
        error_log("Search query: " . $query);
        
        if (empty($query)) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Search term is required']);
            exit;
        }
        
        try {
            $members = $this->memberModel->search($query);
            error_log("Found " . count($members) . " members");
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'data' => $members
            ]);
            exit;
        } catch (Exception $e) {
            error_log("Search error: " . $e->getMessage());
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit;
        }
    }
}