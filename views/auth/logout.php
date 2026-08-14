<?php
/**
 * Logout Handler
 */

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Log the logout activity if user is logged in
if (is_logged_in()) {
    $userId = get_user_id();
    $username = $_SESSION['user_name'] ?? 'Unknown';
    if ($userId) {
        log_activity($userId, 'logout', "User '{$username}' logged out");
    }
}

// Clear all session variables
$_SESSION = array();

// Delete session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy session
session_destroy();

// Clear remember me cookie if exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', false, true);
}

// Clear any other library cookies
foreach ($_COOKIE as $name => $value) {
    if (strpos($name, 'library_') === 0) {
        setcookie($name, '', time() - 3600, '/');
    }
}

// Start new session for flash message
session_start();
$_SESSION['flash_success'] = 'You have been logged out successfully.';

// Redirect to login
header('Location: ' . APP_URL . '/views/auth/login.php');
exit;
?>