<?php
/**
 * Helper Functions
 */
require_once __DIR__ . '/session.php';
// Database connection helper
function db() {
    return Database::getInstance()->getConnection();
}

// Sanitization functions
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function sanitizeInput($input) {
    return sanitize($input);
}

function escape($input) {
    return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
}

function escapeJs($input) {
    return json_encode($input);
}

// Validation functions
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[0-9+\-\s()]+$/', $phone);
}

function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function validateISBN($isbn) {
    $isbn = preg_replace('/[^0-9xX]/', '', $isbn);
    if (strlen($isbn) == 10) {
        return validateISBN10($isbn);
    } elseif (strlen($isbn) == 13) {
        return validateISBN13($isbn);
    }
    return false;
}

function validateISBN10($isbn) {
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

function validateISBN13($isbn) {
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
function formatDate($date, $format = 'M d, Y') {
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

function formatDateTime($datetime, $format = 'M d, Y h:i A') {
    if (empty($datetime)) return '';
    $timestamp = strtotime($datetime);
    return date($format, $timestamp);
}

function isOverdue($dueDate) {
    if (empty($dueDate)) return false;
    return strtotime($dueDate) < time();
}

function daysBetween($date1, $date2) {
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}

function daysOverdue($dueDate) {
    if (!isOverdue($dueDate)) return 0;
    return daysBetween($dueDate, date('Y-m-d'));
}

// File functions
function uploadFile($file, $targetDir, $allowedTypes = null) {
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

function deleteFile($path) {
    if (file_exists($path) && is_file($path)) {
        return unlink($path);
    }
    return false;
}

// String functions
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length));
}

function generateBarcode($prefix = 'BAR') {
    return $prefix . str_pad(rand(1, 9999999), 7, '0', STR_PAD_LEFT);
}

function generateRFIDTag($prefix = 'RFID') {
    return $prefix . str_pad(rand(1, 9999999999), 10, '0', STR_PAD_LEFT);
}

function generateMembershipNumber() {
    return 'MEM' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
}

function generateAccessionNumber() {
    return 'ACC' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function generateISBN13() {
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
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function url($path = '') {
    return APP_URL . '/' . ltrim($path, '/');
}

function currentUrl() {
    return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . 
        '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

// Array helpers
function arrayGet($array, $key, $default = null) {
    return isset($array[$key]) ? $array[$key] : $default;
}

function arrayOnly($array, $keys) {
    return array_intersect_key($array, array_flip($keys));
}

function arrayExcept($array, $keys) {
    return array_diff_key($array, array_flip($keys));
}

// Logging functions
function log_activity($userId, $action, $description = '', $severity = 'info') {
    $db = db();
    $stmt = $db->prepare("
        INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, request_method, request_url, severity)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $url = $_SERVER['REQUEST_URI'] ?? '';
    
    $stmt->execute([
        $userId,
        $action,
        $description,
        $ip,
        $userAgent,
        $method,
        $url,
        $severity
    ]);
}

function log_error($message, $context = []) {
    $logMessage = date('Y-m-d H:i:s') . ' - ERROR: ' . $message;
    if (!empty($context)) {
        $logMessage .= ' - Context: ' . json_encode($context);
    }
    error_log($logMessage . "\n", 3, LOG_PATH . '/error.log');
}

// Response helpers
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function successResponse($data = null, $message = 'Success') {
    return jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

function errorResponse($message, $statusCode = 400, $errors = null) {
    return jsonResponse([
        'success' => false,
        'message' => $message,
        'errors' => $errors
    ], $statusCode);
}

// CSRF functions
function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function getCSRFToken() {
    return generateCSRFToken();
}

function validateCSRFToken($token) {
    if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// Flash message functions
function setFlash($key, $message) {
    $_SESSION['_flash'][$key] = $message;
}

function getFlash($key) {
    if (isset($_SESSION['_flash'][$key])) {
        $value = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $value;
    }
    return null;
}

function hasFlash($key) {
    return isset($_SESSION['_flash'][$key]);
}

function displayFlash($key, $type = 'info') {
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
function checkPermission($requiredPermission) {
    return auth()->hasPermission($requiredPermission);
}

// Get current user
function getCurrentUser() {
    return auth()->getCurrentUser();
}

// Format currency
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

// Get status badge HTML
function getStatusBadge($status, $type = 'book') {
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
function getRoleBadge($role) {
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
function truncate($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

// Check if AJAX request
function isAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

// Generate pagination
function paginate($totalItems, $currentPage, $itemsPerPage = ITEMS_PER_PAGE) {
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