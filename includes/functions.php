<?php

/**
 * Helper Functions
 */
require_once __DIR__ . '/session.php';

// Database connection helper
function db()
{
    return Database::getInstance()->getConnection();
}

// Sanitization functions
function sanitize($input)
{
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function sanitizeInput($input)
{
    return sanitize($input);
}

function escape($input)
{
    return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
}

function escapeJs($input)
{
    return json_encode($input);
}

// Validation functions
function validateEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone)
{
    return preg_match('/^[0-9+\-\s()]+$/', $phone);
}

function validateDate($date, $format = 'Y-m-d')
{
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function validateISBN($isbn)
{
    $isbn = preg_replace('/[^0-9xX]/', '', $isbn);
    if (strlen($isbn) == 10) {
        return validateISBN10($isbn);
    } elseif (strlen($isbn) == 13) {
        return validateISBN13($isbn);
    }
    return false;
}

function validateISBN10($isbn)
{
    $sum = 0;
    for ($i = 0; $i < 9; $i++) {
        $sum += (10 - $i) * intval($isbn[$i]);
    }
    $check = $isbn[9];
    if ($check == 'x' || $check == 'X') {
        $checkDigit = 10;
    } else {
        $checkDigit = intval($check);
    }
    $sum += $checkDigit;
    return $sum % 11 == 0;
}

function validateISBN13($isbn)
{
    $sum = 0;
    for ($i = 0; $i < 12; $i++) {
        if ($i % 2 == 0) {
            $sum += intval($isbn[$i]);
        } else {
            $sum += 3 * intval($isbn[$i]);
        }
    }
    $checkDigit = (10 - ($sum % 10)) % 10;
    return $checkDigit == intval($isbn[12]);
}

// Date functions
function formatDate($date, $format = 'M d, Y')
{
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

function formatDateTime($datetime, $format = 'M d, Y h:i A')
{
    if (empty($datetime)) return '';
    $timestamp = strtotime($datetime);
    return date($format, $timestamp);
}

function isOverdue($dueDate)
{
    if (empty($dueDate)) return false;
    return strtotime($dueDate) < time();
}

function daysBetween($date1, $date2)
{
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}

function daysOverdue($dueDate)
{
    if (!isOverdue($dueDate)) return 0;
    return daysBetween($dueDate, date('Y-m-d'));
}

// File functions
function uploadFile($file, $targetDir, $allowedTypes = null)
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed'];
    }

    if ($allowedTypes === null) {
        $allowedTypes = ALLOWED_EXTENSIONS;
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large'];
    }

    $filename = uniqid() . '.' . $extension;
    $targetPath = $targetDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }

    return ['success' => true, 'filename' => $filename, 'path' => $targetPath];
}

function deleteFile($path)
{
    if (file_exists($path) && is_file($path)) {
        return unlink($path);
    }
    return false;
}

// String functions
function generateRandomString($length = 10)
{
    return bin2hex(random_bytes($length));
}

function generateBarcode($prefix = 'BAR')
{
    return $prefix . str_pad(rand(1, 9999999), 7, '0', STR_PAD_LEFT);
}

function generateRFIDTag($prefix = 'RFID')
{
    return $prefix . str_pad(rand(1, 9999999999), 10, '0', STR_PAD_LEFT);
}

function generateMembershipNumber()
{
    return 'MEM' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
}

function generateAccessionNumber()
{
    return 'ACC' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function generateISBN13()
{
    $isbn = '978';
    for ($i = 0; $i < 9; $i++) {
        $isbn .= rand(0, 9);
    }
    $sum = 0;
    for ($i = 0; $i < 12; $i++) {
        if ($i % 2 == 0) {
            $sum += intval($isbn[$i]);
        } else {
            $sum += 3 * intval($isbn[$i]);
        }
    }
    $checkDigit = (10 - ($sum % 10)) % 10;
    return $isbn . $checkDigit;
}

// URL functions
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function url($path = '')
{
    return APP_URL . '/' . ltrim($path, '/');
}

function currentUrl()
{
    return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') .
        '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

// Array helpers
function arrayGet($array, $key, $default = null)
{
    return isset($array[$key]) ? $array[$key] : $default;
}

function arrayOnly($array, $keys)
{
    return array_intersect_key($array, array_flip($keys));
}

function arrayExcept($array, $keys)
{
    return array_diff_key($array, array_flip($keys));
}

// Logging functions
/**
 * Log activity - FIXED for foreign key constraint
 */
function log_activity($userId, $action, $description = '', $severity = 'info')
{
    // ✅ If userId is 0 or null or invalid, use NULL instead
    if (empty($userId) || $userId == 0) {
        $userId = null;
    }

    // ✅ If userId is not null, verify it exists in users table
    if ($userId !== null) {
        try {
            $db = db();
            $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $exists = $stmt->fetch();
            if (!$exists) {
                $userId = null; // User doesn't exist, use NULL
            }
        } catch (Exception $e) {
            $userId = null; // On error, use NULL
        }
    }

    $db = db();
    $stmt = $db->prepare("
        INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, request_method, request_url, severity)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $url = $_SERVER['REQUEST_URI'] ?? '';

    try {
        $stmt->execute([
            $userId,  // This can be NULL
            $action,
            $description,
            $ip,
            $userAgent,
            $method,
            $url,
            $severity
        ]);
    } catch (Exception $e) {
        // Log error but don't crash the application
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

function log_error($message, $context = [])
{
    $logMessage = date('Y-m-d H:i:s') . ' - ERROR: ' . $message;
    if (!empty($context)) {
        $logMessage .= ' - Context: ' . json_encode($context);
    }
    error_log($logMessage . "\n", 3, LOG_PATH . '/error.log');
}

// =============================================
// Response helpers
// =============================================

function jsonResponse($data, $statusCode = 200)
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function errorResponse($message, $code = 400)
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $message,
        'error' => $message
    ]);
    exit;
}

function successResponse($data = null, $message = 'Success')
{
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

/**
 * Generate unique borrow number
 * Format: BRW + YYYY + 4-digit sequence
 */
function generateBorrowNumber()
{
    $db = db();
    $year = date('Y');
    $prefix = 'BRW' . $year;

    $stmt = $db->prepare("
        SELECT borrow_number 
        FROM borrowings 
        WHERE borrow_number LIKE ? 
        ORDER BY id DESC 
        LIMIT 1
    ");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetch();

    if ($last) {
        $sequence = (int) substr($last['borrow_number'], -4) + 1;
    } else {
        $sequence = 1;
    }

    if ($sequence > 9999) {
        $sequence = 1;
    }

    return $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
}

// CSRF functions
function generateCSRFToken()
{
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function getCSRFToken()
{
    return generateCSRFToken();
}

function validateCSRFToken($token)
{
    if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// Flash message functions
function setFlash($key, $message)
{
    $_SESSION['_flash'][$key] = $message;
}

function getFlash($key)
{
    if (isset($_SESSION['_flash'][$key])) {
        $value = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $value;
    }
    return null;
}

function hasFlash($key)
{
    return isset($_SESSION['_flash'][$key]);
}

function displayFlash($key, $type = 'info')
{
    $message = getFlash($key);
    if ($message) {
        $typeClass = $type === 'danger' ? 'danger' : $type;
        echo '<div class="alert alert-' . $typeClass . ' alert-dismissible fade show" role="alert">
                ' . htmlspecialchars($message) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
    }
}

// Permission checking function
function checkPermission($requiredPermission)
{
    return auth()->hasPermission($requiredPermission);
}

// Get current user
function getCurrentUser()
{
    return auth()->getCurrentUser();
}

// Format currency — Myanmar Kyat
function formatCurrency($amount, $withSymbol = true)
{
    $amount = (float)$amount;
    
    // ✅ Decimal မပါတဲ့ ကိန်းတွေအတွက် decimal မပြ
    if ($amount == floor($amount)) {
        $formatted = number_format($amount, 0);
    } else {
        $formatted = number_format($amount, 2);
    }

    if ($withSymbol) {
        return $formatted . ' ' . CURRENCY_SYMBOL;
    }

    return $formatted;
}

// Format currency — Myanmar style (no decimals for whole numbers)
function formatKyat($amount, $withSymbol = true)
{
    $amount = (float)$amount;

    if ($amount == floor($amount)) {
        $formatted = number_format($amount, 0);
    } else {
        $formatted = number_format($amount, 2);
    }

    if ($withSymbol) {
        return CURRENCY_SYMBOL . ' ' . $formatted;
    }

    return $formatted;
}

// Get status badge HTML
function getStatusBadge($status, $type = 'book')
{
    $classes = [
        'available' => 'success',
        'borrowed' => 'warning',
        'overdue' => 'danger',
        'returned' => 'info',
        'reserved' => 'primary',
        'maintenance' => 'secondary',
        'lost' => 'dark',
        'damaged' => 'danger',
        'active' => 'success',
        'inactive' => 'secondary',
        'pending' => 'warning',
        'paid' => 'success',
        'waived' => 'info',
    ];

    $class = isset($classes[$status]) ? $classes[$status] : 'secondary';
    $label = ucfirst(str_replace('_', ' ', $status));

    return "<span class='badge bg-$class'>$label</span>";
}

// Get user role badge
function getRoleBadge($role)
{
    $colors = [
        'super_admin' => 'danger',
        'admin' => 'primary',
        'librarian' => 'info',
        'teacher' => 'success',
        'student' => 'warning',
        'guest' => 'secondary'
    ];

    $color = isset($colors[$role]) ? $colors[$role] : 'secondary';
    $label = ucfirst(str_replace('_', ' ', $role));

    return "<span class='badge bg-$color'>$label</span>";
}

// Truncate text
function truncate($text, $length = 100, $suffix = '...')
{
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

// Check if AJAX request
function isAjax()
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

// Generate pagination
function paginate($totalItems, $currentPage, $itemsPerPage = ITEMS_PER_PAGE)
{
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;

    return [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'items_per_page' => $itemsPerPage,
        'offset' => $offset,
        'has_previous' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'previous_page' => $currentPage - 1,
        'next_page' => $currentPage + 1,
        'first_page' => 1,
        'last_page' => $totalPages
    ];
}

/**
 * Time ago helper
 */
function timeAgo($datetime)
{
    if (empty($datetime)) return 'Never';

    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;

    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    if ($diff < 31536000) return floor($diff / 2592000) . 'mo ago';
    return floor($diff / 31536000) . 'y ago';
}

/**
 * Convert array to options for select
 */
function arrayToOptions($array, $valueField = 'id', $labelField = 'name', $selected = null)
{
    $html = '';
    foreach ($array as $item) {
        $val = $item[$valueField] ?? '';
        $label = $item[$labelField] ?? '';
        $sel = ($selected == $val) ? 'selected' : '';
        $html .= "<option value=\"$val\" $sel>" . htmlspecialchars($label) . "</option>";
    }
    return $html;
}

/**
 * Get file size human readable
 */
function humanFileSize($bytes)
{
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Generate random password
 */
function generatePassword($length = 12)
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
    return substr(str_shuffle($chars), 0, $length);
}

/**
 * Get user by ID helper
 */
function getUserById($userId)
{
    $db = db();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Get member by user ID
 */
function getMemberByUserId($userId)
{
    $db = db();
    $stmt = $db->prepare("SELECT * FROM members WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Check if user is logged in and has specific role
 */
function requireRole($role)
{
    require_login();
    if (!has_role($role)) {
        header('HTTP/1.1 403 Forbidden');
        die('Access Denied. You do not have permission to access this page.');
    }
}

/**
 * Get setting value from database with caching
 */
function getSetting($key, $default = null)
{
    static $cache = [];

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $db = db();
        $stmt = $db->prepare("SELECT setting_value, setting_type FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if (!$row) {
            $cache[$key] = $default;
            return $default;
        }

        $value = $row['setting_value'];
        switch ($row['setting_type']) {
            case 'integer':
                $value = (int) $value;
                break;
            case 'boolean':
                $value = ($value === 'true' || $value === '1' || $value === 1);
                break;
            case 'json':
                $value = json_decode($value, true);
                break;
            default:
                break;
        }

        $cache[$key] = $value;
        return $value;
    } catch (Exception $e) {
        error_log("getSetting error for '$key': " . $e->getMessage());
        $cache[$key] = $default;
        return $default;
    }
}

// =============================================
// ✅ Password Generation Functions
// =============================================

/**
 * Generate a random password
 */
function generateRandomPassword($length = 10)
{
    $lowercase = 'abcdefghijkmnopqrstuvwxyz';
    $uppercase = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $numbers = '23456789';
    $symbols = '!@#$%&*';

    $all = $lowercase . $uppercase . $numbers . $symbols;

    $password = $lowercase[rand(0, strlen($lowercase) - 1)]
        . $uppercase[rand(0, strlen($uppercase) - 1)]
        . $numbers[rand(0, strlen($numbers) - 1)]
        . $symbols[rand(0, strlen($symbols) - 1)];

    for ($i = 4; $i < $length; $i++) {
        $password .= $all[rand(0, strlen($all) - 1)];
    }

    return str_shuffle($password);
}

/**
 * Generate a readable password
 */
function generateReadablePassword($length = 8)
{
    $words = ['Book', 'Read', 'Page', 'Study', 'Learn', 'Smart', 'Lib', 'Info', 'Data', 'Tech'];
    $numbers = rand(1000, 9999);
    $word = $words[array_rand($words)];
    return $word . '@' . $numbers;
}

/**
 * ✅ Send email using template
 */
function send_template_email($to, $toName, $templateFunction, ...$args) {
    require_once __DIR__ . '/mailer.php';
    require_once __DIR__ . '/email-templates.php';
    
    if (!function_exists($templateFunction)) {
        return ['success' => false, 'message' => 'Template not found'];
    }
    
    $body = call_user_func_array($templateFunction, $args);
    $subject = 'Notification from ' . APP_NAME;
    
    return send_email($to, $subject, $body, $toName);
}

/**
 * ✅ Email notify user
 */
function email_notify_user($userId, $templateFunction, ...$args) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || empty($user['email'])) {
            return ['success' => false, 'message' => 'User email not found'];
        }
        
        return send_template_email(
            $user['email'],
            $user['full_name'],
            $templateFunction,
            ...$args
        );
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
/**
 * ============================================
 * ✅ EMAIL NOTIFICATION HELPERS
 * ============================================
 */

/**
 * ✅ Welcome Email — New user
 */
function send_welcome_email($userId, $username, $password) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || empty($user['email'])) return false;
        
        require_once __DIR__ . '/mailer.php';
        require_once __DIR__ . '/email-templates.php';
        
        $body = email_welcome($user['full_name'], $username, $password);
        return send_email($user['email'], 'Welcome to ' . APP_NAME, $body, $user['full_name']);
    } catch (Exception $e) {
        error_log("Welcome email error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Password Reset Email
 */
function send_password_reset_email($email, $name, $resetLink) {
    try {
        require_once __DIR__ . '/mailer.php';
        require_once __DIR__ . '/email-templates.php';
        
        $body = email_password_reset($name, $resetLink);
        return send_email($email, 'Password Reset - ' . APP_NAME, $body, $name);
    } catch (Exception $e) {
        error_log("Password reset email error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Book Issued Email — အရေးကြီး
 */
function send_book_issued_email($userId, $bookTitle, $dueDate) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || empty($user['email'])) return false;
        
        require_once __DIR__ . '/mailer.php';
        require_once __DIR__ . '/email-templates.php';
        
        $body = email_book_issued($user['full_name'], $bookTitle, $dueDate);
        return send_email($user['email'], '📖 Book Issued - ' . APP_NAME, $body, $user['full_name']);
    } catch (Exception $e) {
        error_log("Book issued email error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Book Returned Email — fine ရှိရင် ပဲ ပို့
 */
function send_book_returned_email($userId, $bookTitle, $fine = 0) {
    try {
        // ✅ Only send if fine > 0
        if ($fine <= 0) return false;
        
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || empty($user['email'])) return false;
        
        require_once __DIR__ . '/mailer.php';
        require_once __DIR__ . '/email-templates.php';
        
        $body = email_book_returned($user['full_name'], $bookTitle, $fine);
        return send_email($user['email'], '📗 Book Returned - ' . APP_NAME, $body, $user['full_name']);
    } catch (Exception $e) {
        error_log("Book returned email error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Book Renewed Email
 */
function send_book_renewed_email($userId, $bookTitle, $newDueDate, $renewalCount, $maxRenewals) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || empty($user['email'])) return false;
        
        require_once __DIR__ . '/mailer.php';
        require_once __DIR__ . '/email-templates.php';
        
        $body = email_book_renewed($user['full_name'], $bookTitle, $newDueDate, $renewalCount, $maxRenewals);
        return send_email($user['email'], '🔄 Book Renewed - ' . APP_NAME, $body, $user['full_name']);
    } catch (Exception $e) {
        error_log("Book renewed email error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Overdue Email — အရေးကြီး
 */
function send_overdue_email($userId, $bookTitle, $daysOverdue, $fine) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || empty($user['email'])) return false;
        
        require_once __DIR__ . '/mailer.php';
        require_once __DIR__ . '/email-templates.php';
        
        $body = email_overdue($user['full_name'], $bookTitle, $daysOverdue, $fine);
        return send_email($user['email'], '⚠️ Overdue Book - ' . APP_NAME, $body, $user['full_name']);
    } catch (Exception $e) {
        error_log("Overdue email error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Due Soon Email
 */
function send_due_soon_email($userId, $bookTitle, $daysLeft, $dueDate) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || empty($user['email'])) return false;
        
        require_once __DIR__ . '/mailer.php';
        require_once __DIR__ . '/email-templates.php';
        
        $body = email_due_soon($user['full_name'], $bookTitle, $daysLeft, $dueDate);
        return send_email($user['email'], '⏰ Book Due Soon - ' . APP_NAME, $body, $user['full_name']);
    } catch (Exception $e) {
        error_log("Due soon email error: " . $e->getMessage());
        return false;
    }
}