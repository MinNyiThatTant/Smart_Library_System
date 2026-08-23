<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h1>Dashboard Debug</h1>";

// Step 1: Check session
echo "<h3>Step 1: Session Check</h3>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "Session ID: " . session_id() . "<br>";
echo "Session Data: <pre>";
print_r($_SESSION);
echo "</pre>";

// Step 2: Check if logged in
echo "<h3>Step 2: Login Check</h3>";
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    echo "✅ User is logged in!<br>";
    echo "User ID: " . get_user_id() . "<br>";
    echo "User Role: " . get_user_role() . "<br>";
    echo "User Name: " . get_user_name() . "<br>";
} else {
    echo "❌ User is NOT logged in!<br>";
    echo "Redirecting to login...<br>";
    header('Location: ' . APP_URL . '/views/auth/login.php');
    exit;
}

// Step 3: Try to load dashboard
echo "<h3>Step 3: Loading Dashboard</h3>";
try {
    // Load dashboard with error reporting
    ob_start();
    require_once __DIR__ . '/views/dashboard/index.php';
    $output = ob_get_clean();
    echo "✅ Dashboard loaded successfully!<br>";
    echo "<hr>";
    echo $output;
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
} catch (Error $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}