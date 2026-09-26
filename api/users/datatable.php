<?php
/**
 * API: Users DataTable (Server-side)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/User.php';

require_login();

if (!has_role('admin') && !has_role('super_admin')) {
    http_response_code(403);
    echo json_encode(['error' => 'Permission denied']);
    exit;
}

try {
    $userModel = new User();
    
    $params = [
        'draw' => $_GET['draw'] ?? 0,
        'start' => $_GET['start'] ?? 0,
        'length' => $_GET['length'] ?? 25,
        'search' => ['value' => $_GET['search']['value'] ?? ''],
        'order' => $_GET['order'] ?? [['column' => 0, 'dir' => 'asc']],
        'filters' => [
            'search' => $_GET['search_filter'] ?? '',
            'role' => $_GET['role'] ?? '',
            'is_active' => $_GET['is_active'] ?? '',
            'department' => $_GET['department'] ?? '',
        ]
    ];
    
    $result = $userModel->getForDataTable($params);
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Users DataTable error: " . $e->getMessage());
    echo json_encode([
        'draw' => intval($_GET['draw'] ?? 0),
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}