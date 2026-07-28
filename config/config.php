<?php
/**
 * Smart AI Library Management System
 * Configuration File
 */

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Timezone
date_default_timezone_set('Asia/Manila');

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
ini_set('session.gc_maxlifetime', 3600);

// Application Constants
define('APP_NAME', 'Smart AI Library Management System');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/smart-library-system');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('LOG_PATH', BASE_PATH . '/logs/');

// Security Constants
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LENGTH', 32);
define('SALT', 'secret-salt-here-change-in-production');

// Upload Configuration
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'csv']);

// Pagination
define('ITEMS_PER_PAGE', 20);

// Cache
define('CACHE_ENABLED', false);
define('CACHE_TIME', 3600);

// Maintenance
define('MAINTENANCE_MODE', false);

// API Rate Limiting
define('API_RATE_LIMIT', 100);
define('API_RATE_WINDOW', 3600);

// Load environment variables if .env exists
if (file_exists(__DIR__ . '/.env')) {
    $env = parse_ini_file(__DIR__ . '/.env');
    foreach ($env as $key => $value) {
        putenv("$key=$value");
    }
}