<?php
// debug.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';

echo "<h1>Debug Information</h1>";
echo "<p><strong>APP_URL:</strong> " . APP_URL . "</p>";
echo "<p><strong>Server Name:</strong> " . $_SERVER['SERVER_NAME'] . "</p>";
echo "<p><strong>HTTP_HOST:</strong> " . $_SERVER['HTTP_HOST'] . "</p>";
echo "<p><strong>SCRIPT_NAME:</strong> " . $_SERVER['SCRIPT_NAME'] . "</p>";
echo "<p><strong>REQUEST_URI:</strong> " . $_SERVER['REQUEST_URI'] . "</p>";
echo "<p><strong>Remote Address:</strong> " . $_SERVER['REMOTE_ADDR'] . "</p>";

// Test links
echo "<h2>Test Links</h2>";
echo "<a href='" . APP_URL . "/views/books/index.php'>Books</a><br>";
echo "<a href='" . APP_URL . "/views/borrow/my_borrowings.php'>My Borrowings</a><br>";
echo "<a href='" . APP_URL . "/views/profile/index.php'>Profile</a><br>";