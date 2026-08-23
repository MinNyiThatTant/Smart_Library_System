<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "=== TEST START ===\n";

// Test 1: Check config
require_once __DIR__ . '/config/config.php';
echo "1. Config loaded. APP_NAME: " . APP_NAME . "\n";

// Test 2: Check session
require_once __DIR__ . '/includes/session.php';
echo "2. Session loaded. Session status: " . session_status() . "\n";

// Test 3: Check functions
require_once __DIR__ . '/includes/functions.php';
echo "3. Functions loaded.\n";

// Test 4: Check auth
require_once __DIR__ . '/includes/auth.php';
echo "4. Auth loaded.\n";

// Test 5: Check if user is logged in
if (is_logged_in()) {
    echo "5. User is logged in. User ID: " . get_user_id() . "\n";
    echo "6. User Role: " . get_user_role() . "\n";
    echo "7. User Name: " . get_user_name() . "\n";
} else {
    echo "5. User is NOT logged in!\n";
    echo "Session data: " . print_r($_SESSION, true) . "\n";
}

// Test 6: Try to load dashboard
echo "\n=== LOADING DASHBOARD ===\n";
try {
    require_once __DIR__ . '/views/dashboard/index.php';
    echo "Dashboard loaded successfully!\n";
} catch (Exception $e) {
    echo "ERROR loading dashboard: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
} catch (Error $e) {
    echo "ERROR loading dashboard: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n=== TEST COMPLETE ===\n";