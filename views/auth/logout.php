<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';

// Logout
$result = auth()->logout();

// Clear session
session_destroy();

// Redirect to login
header('Location: ' . APP_URL . '/views/auth/login.php');
exit;
?>