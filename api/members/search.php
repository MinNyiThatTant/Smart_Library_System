<?php
/**
 * API: Search Members
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Member.php';

require_login();

try {
    $query = trim($_GET['q'] ?? '');
    
    if (strlen($query) < 1) {
        echo json_encode(['success' => true, 'data' => []]);
        exit;
    }
    
    $memberModel = new Member();
    $members = $memberModel->search($query);
    
    echo json_encode(['success' => true, 'data' => $members]);
    
} catch (Exception $e) {
    error_log("Member search error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}