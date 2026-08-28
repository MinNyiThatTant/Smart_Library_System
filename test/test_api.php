<?php
// test_api.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Book.php';

echo "<h1>API Test</h1>";

$bookModel = new Book();
$bookId = $_GET['book_id'] ?? 11;

echo "<h2>Testing getBookCopies for book ID: $bookId</h2>";

$copies = $bookModel->getBookCopies($bookId);

echo "<pre>";
print_r($copies);
echo "</pre>";

echo "<h2>Available copies:</h2>";
$available = array_filter($copies, function($copy) {
    return $copy['status'] === 'available';
});

echo "<pre>";
print_r(array_values($available));
echo "</pre>";

echo "<h2>Direct API Test:</h2>";
echo "<a href='" . APP_URL . "/api/borrow/available-copies?book_id=$bookId'>" . APP_URL . "/api/borrow/available-copies?book_id=$bookId</a>";