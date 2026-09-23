<?php
/**
 * Application Configuration
 */

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Timezone
date_default_timezone_set('Asia/Yangon');

// Session Configuration - Only set if session not active
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.gc_maxlifetime', 3600);
}

// =============================================
// ✅ SIMPLE DYNAMIC APP_URL
// =============================================

// Get the base URL from server
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];

// ✅ Hardcode the project path
$projectPath = '/smart-library-system';

define('APP_URL', $protocol . '://' . $host . $projectPath);
define('API_URL', APP_URL . '/api');


// Application Constants
define('APP_NAME', 'Digital Library Management System');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('LOG_PATH', BASE_PATH . '/logs/');

// Security Constants
define('SALT', 'secret-salt-here-change-in-production');

// Load constants
if (file_exists(__DIR__ . '/constants.php')) {
    require_once __DIR__ . '/constants.php';
}