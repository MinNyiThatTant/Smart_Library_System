<?php
/**
 * API: Books DataTable (Server-side)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/Book.php';

require_login();

try {
    $bookModel = new Book();
    
    $params = [
        'draw' => $_GET['draw'] ?? 0,
        'start' => $_GET['start'] ?? 0,
        'length' => $_GET['length'] ?? 25,
        'search' => $_GET['search'] ?? ['value' => ''],
        'order' => $_GET['order'] ?? [['column' => 2, 'dir' => 'asc']],
        'filters' => [
            'search' => $_GET['search_filter'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
            'author_id' => $_GET['author_id'] ?? '',
            'publisher_id' => $_GET['publisher_id'] ?? '',
            'status' => $_GET['status'] ?? '',
            'year_from' => $_GET['year_from'] ?? '',
            'year_to' => $_GET['year_to'] ?? '',
            'language' => $_GET['language'] ?? '',
        ]
    ];
    
    $result = $bookModel->getForDataTable($params);
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Books DataTable error: " . $e->getMessage());
    echo json_encode([
        'draw' => intval($_GET['draw'] ?? 0),
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}