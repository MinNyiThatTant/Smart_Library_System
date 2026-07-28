<?php
/**
 * Recommendation API Controller
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/AIRecommendation.php';
require_once __DIR__ . '/../../models/Member.php';
require_once __DIR__ . '/../../models/Book.php';

class RecommendationAPI {
    private $aiRecommendation;
    private $memberModel;
    private $bookModel;
    
    public function __construct() {
        $this->aiRecommendation = new AIRecommendation();
        $this->memberModel = new Member();
        $this->bookModel = new Book();
        
        require_login();
    }
    
    /**
     * Get recommendations for a member
     */
    public function getRecommendations($memberId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            // Check if member exists
            $member = $this->memberModel->getById($memberId);
            if (!$member) {
                errorResponse('Member not found', 404);
            }
            
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $types = isset($_GET['types']) ? explode(',', $_GET['types']) : null;
            
            $recommendations = $this->aiRecommendation->getForMember($memberId, $limit, $types);
            
            // If no recommendations, generate new ones
            if (empty($recommendations)) {
                $this->aiRecommendation->generateAllRecommendations($memberId);
                $recommendations = $this->aiRecommendation->getForMember($memberId, $limit, $types);
            }
            
            jsonResponse([
                'success' => true,
                'data' => $recommendations
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Get all recommendations (global)
     */
    public function getAllRecommendations() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
            $type = $_GET['type'] ?? null;
            
            $recommendations = $this->aiRecommendation->getTopRecommendations($limit, $type);
            
            jsonResponse([
                'success' => true,
                'data' => $recommendations
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Generate recommendations for a member
     */
    public function generateRecommendations() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            errorResponse('Method not allowed', 405);
        }
        
        if (!verify_csrf()) {
            errorResponse('CSRF token validation failed', 403);
        }
        
        try {
            $memberId = $_POST['member_id'] ?? '';
            if (empty($memberId)) {
                errorResponse('Member ID is required', 400);
            }
            
            // Check if member exists
            $member = $this->memberModel->getById($memberId);
            if (!$member) {
                errorResponse('Member not found', 404);
            }
            
            $recommendations = $this->aiRecommendation->generateAllRecommendations($memberId);
            
            log_activity(get_user_id(), 'generate_recommendations', "Generated recommendations for member ID: $memberId");
            
            jsonResponse([
                'success' => true,
                'message' => 'Recommendations generated successfully',
                'data' => $recommendations
            ]);
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Mark recommendation as clicked
     */
    public function markClicked($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $result = $this->aiRecommendation->markClicked($id);
            if ($result) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Recommendation marked as clicked'
                ]);
            } else {
                errorResponse('Failed to mark recommendation', 500);
            }
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Mark recommendation as borrowed
     */
    public function markBorrowed($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            errorResponse('Method not allowed', 405);
        }
        
        try {
            $result = $this->aiRecommendation->markBorrowed($id);
            if ($result) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Recommendation marked as borrowed'
                ]);
            } else {
                errorResponse('Failed to mark recommendation', 500);
            }
        } catch (Exception $e) {
            errorResponse($e->getMessage(), 500);
        }
    }
}