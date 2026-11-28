<?php
/**
 * Application Configuration
 */

// Development mode
define('DEBUG_MODE', true);
error_reporting(E_ALL);
ini_set('display_errors', 1);


// =============================================
// ✅ Error Reporting — Environment Based
// =============================================
$isProduction = false; // ✅ Change to true in production

if ($isProduction) {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
}
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// =============================================
// ✅ Timezone
// =============================================
date_default_timezone_set('Asia/Yangon');

// =============================================
// ✅ Session Configuration
// =============================================
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // ✅ 1 if HTTPS
    ini_set('session.gc_maxlifetime', 3600);
}

// =============================================
// ✅ Dynamic APP_URL
// =============================================
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// ✅ Auto-detect project path
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$projectPath = '';

if (strpos($scriptDir, '/smart-library-system') !== false) {
    $projectPath = '/smart-library-system';
} else {
    // Fallback — manual
    $projectPath = '/smart-library-system';
}

define('APP_URL', $protocol . '://' . $host . $projectPath);
define('API_URL', APP_URL . '/api');

// =============================================
// ✅ Application Constants
// =============================================
define('APP_NAME', 'Digital Library Management System');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('LOG_PATH', BASE_PATH . '/logs/');

// ✅ Security
define('SALT', 'secret-salt-here-change-in-production');
define('HASH_COST', 10); // ✅ bcrypt cost

// =============================================
// ✅ Load constants.php
// =============================================
require_once __DIR__ . '/constants.php';


// =============================================
// ✅ Maintenance Mode Check
// =============================================
// Skip check for admin pages, login, logout, and API
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$skipPaths = [
    '/views/auth/login.php',
    '/views/auth/logout.php',
    '/views/maintenance.php',
    '/api/',
    '/views/dashboard/'
];

$skipCheck = false;
foreach ($skipPaths as $path) {
    if (strpos($currentUri, $path) !== false) {
        $skipCheck = true;
        break;
    }
}

if (!$skipCheck && file_exists(__DIR__ . '/../includes/maintenance.php')) {
    require_once __DIR__ . '/../includes/maintenance.php';
    
    // ✅ Only check if logged in
    if (function_exists('is_logged_in') && is_logged_in()) {
        if (is_maintenance_mode() && !has_role('super_admin') && !has_role('admin')) {
            header('Location: ' . APP_URL . '/views/maintenance.php');
            exit;
        }
    }
}