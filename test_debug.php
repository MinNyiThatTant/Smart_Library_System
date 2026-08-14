<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== Debug Test ===\n\n";

// Test 1: Check config
require_once __DIR__ . '/config/config.php';
echo "1. APP_URL: " . APP_URL . "\n";
echo "2. APP_NAME: " . APP_NAME . "\n";

// Test 2: Check session
require_once __DIR__ . '/includes/session.php';
echo "3. Session started: " . (session_status() === PHP_SESSION_ACTIVE ? 'Yes' : 'No') . "\n";

// Test 3: Check functions
require_once __DIR__ . '/includes/functions.php';
echo "4. escape('test'): " . escape('test') . "\n";

// Test 4: Check CSRF
require_once __DIR__ . '/includes/csrf.php';
echo "5. csrf_token(): " . csrf_token() . "\n";

// Test 5: Check auth
require_once __DIR__ . '/includes/auth.php';
echo "6. is_logged_in(): " . (is_logged_in() ? 'true' : 'false') . "\n";

// Test 6: Check database
require_once __DIR__ . '/config/database.php';
try {
    $db = Database::getInstance()->getConnection();
    echo "7. Database: Connected ✅\n";
} catch (Exception $e) {
    echo "7. Database: Error - " . $e->getMessage() . "\n";
}

echo "\n=== Session Data ===\n";
print_r($_SESSION);