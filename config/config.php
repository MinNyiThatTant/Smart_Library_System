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

// Application Constants
define('APP_NAME', 'Smart AI Library Management System');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/smart-library-system');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('LOG_PATH', BASE_PATH . '/logs/');

// Security Constants
define('SALT', 'your-secret-salt-here-change-in-production');

// Load constants
if (file_exists(__DIR__ . '/constants.php')) {
    require_once __DIR__ . '/constants.php';
}