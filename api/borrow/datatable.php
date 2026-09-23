<?php
/**
 * API: Borrowings DataTable (Server-side)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Borrow.php';

require_login();

if (!has_role('librarian') && !has_role('admin') && !has_role('super_admin')) {
    echo json_encode(['error' => 'Permission denied']);
    exit;
}

try {
    $borrowModel = new Borrow();
    
    $params = [
        'draw' => $_GET['draw'] ?? 0,
        'start' => $_GET['start'] ?? 0,
        'length' => $_GET['length'] ?? 25,
        'search' => $_GET['search'] ?? ['value' => ''],
        'order' => $_GET['order'] ?? [['column' => 4, 'dir' => 'desc']],
        'filters' => [
            'search' => $_GET['search_filter'] ?? '',
            'status' => $_GET['status'] ?? '',
            'member_id' => $_GET['member_id'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? '',
        ]
    ];
    
    $result = $borrowModel->getForDataTable($params);
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Borrow DataTable error: " . $e->getMessage());
    echo json_encode([
        'draw' => intval($_GET['draw'] ?? 0),
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}