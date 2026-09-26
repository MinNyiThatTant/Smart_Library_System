<?php
/**
 * Maintenance Mode — Check & Helpers
 */

/**
 * ✅ Check if maintenance mode is enabled
 */
function is_maintenance_mode() {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'maintenance_mode'");
        $stmt->execute();
        $result = $stmt->fetch();
        
        return $result && $result['setting_value'] === 'true';
    } catch (Exception $e) {
        error_log("Maintenance check error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Get maintenance message
 */
function get_maintenance_message() {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'maintenance_message'");
        $stmt->execute();
        $result = $stmt->fetch();
        
        return $result['setting_value'] ?? 'System is under maintenance. Please try again later.';
    } catch (Exception $e) {
        return 'System is under maintenance. Please try again later.';
    }
}

/**
 * ✅ Check maintenance — Redirect if enabled
 * 
 * Usage: Call this after require_login() in protected pages
 */
function check_maintenance() {
    if (!is_maintenance_mode()) {
        return; // ✅ Not in maintenance
    }
    
    // ✅ Super Admin can bypass
    if (has_role('super_admin')) {
        return;
    }
    
    // ✅ Admin can bypass (optional)
    if (has_role('admin')) {
        return;
    }
    
    // ✅ Allow access to specific pages
    $currentUri = $_SERVER['REQUEST_URI'] ?? '';
    $allowedPaths = [
        '/views/auth/login.php',
        '/views/auth/logout.php',
        '/views/maintenance.php',
    ];
    
    foreach ($allowedPaths as $path) {
        if (strpos($currentUri, $path) !== false) {
            return;
        }
    }
    
    // ✅ Redirect to maintenance page
    header('Location: ' . APP_URL . '/views/maintenance.php');
    exit;
}

/**
 * ✅ Enable maintenance mode
 */
function enable_maintenance_mode($message = null) {
    try {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("
            UPDATE settings SET setting_value = 'true' 
            WHERE setting_key = 'maintenance_mode'
        ");
        $stmt->execute();
        
        if ($message !== null) {
            $stmt = $db->prepare("
                UPDATE settings SET setting_value = ? 
                WHERE setting_key = 'maintenance_message'
            ");
            $stmt->execute([$message]);
        }
        
        log_activity(get_user_id(), 'maintenance_on', 'Enabled maintenance mode');
        
        return true;
    } catch (Exception $e) {
        error_log("Enable maintenance error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Disable maintenance mode
 */
function disable_maintenance_mode() {
    try {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("
            UPDATE settings SET setting_value = 'false' 
            WHERE setting_key = 'maintenance_mode'
        ");
        $stmt->execute();
        
        log_activity(get_user_id(), 'maintenance_off', 'Disabled maintenance mode');
        
        return true;
    } catch (Exception $e) {
        error_log("Disable maintenance error: " . $e->getMessage());
        return false;
    }
}