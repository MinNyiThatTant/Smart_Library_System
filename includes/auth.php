<?php
/**
 * Authentication System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../includes/maintenance.php';

class Auth {
    private $db;
    private $session;
    private $maxAttempts = 5;
    private $blockDuration = 30; // minutes

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->session = session_manager();
    }

    public function login($username, $password, $remember = false) {
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Username and password are required'];
        }

        if ($this->isAccountLocked($username)) {
            return ['success' => false, 'message' => 'Account is temporarily locked. Please try again later.'];
        }

        $user = $this->getUserByUsername($username);
        if (!$user) {
            $this->logFailedAttempt($username);
            return ['success' => false, 'message' => 'Invalid username or password'];
        }

        if (!$user['is_active']) {
            return ['success' => false, 'message' => 'Account is deactivated. Please contact administrator.'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            $this->logFailedAttempt($username);
            return ['success' => false, 'message' => 'Invalid username or password'];
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->updatePasswordHash($user['id'], $password);
        }

        $this->clearFailedAttempts($username);
        $this->createSession($user, $remember);
        $this->updateLastLogin($user['id']);

        log_activity($user['id'], 'login', 'User logged in successfully');

        return [
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'name' => $user['full_name'],
                'role' => $user['role'],
                'email' => $user['email']
            ]
        ];
    }

    public function logout() {
        $userId = $this->session->getUserId();
        if ($userId) {
            log_activity($userId, 'logout', 'User logged out');
        }
        $this->session->destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    private function getUserByUsername($username) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        return $stmt->fetch();
    }

    private function isAccountLocked($username) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as attempts, MAX(attempt_time) as last_attempt 
            FROM login_attempts 
            WHERE username = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ");
        $stmt->execute([$username, $this->blockDuration]);
        $result = $stmt->fetch();

        if ($result && $result['attempts'] >= $this->maxAttempts) {
            return true;
        }
        return false;
    }

    private function logFailedAttempt($username) {
        $stmt = $this->db->prepare("
            INSERT INTO login_attempts (username, ip_address, attempt_time) 
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$username, $_SERVER['REMOTE_ADDR']]);
    }

    private function clearFailedAttempts($username) {
        $stmt = $this->db->prepare("DELETE FROM login_attempts WHERE username = ?");
        $stmt->execute([$username]);
    }

    private function updatePasswordHash($userId, $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$hash, $userId]);
    }

    private function createSession($user, $remember) {
        $this->session->regenerateId();
        $this->session->set('user_id', $user['id']);
        $this->session->set('user_name', $user['full_name']);
        $this->session->set('user_email', $user['email']);
        $this->session->set('user_role', $user['role']);
        $this->session->set('logged_in', true);
        $this->session->set('ip_address', $_SERVER['REMOTE_ADDR']);
        $this->session->set('user_agent', $_SERVER['HTTP_USER_AGENT'] ?? '');

        if ($remember) {
            $this->createRememberToken($user['id']);
        }
    }

    private function createRememberToken($userId) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        $stmt = $this->db->prepare("
            INSERT INTO remember_tokens (user_id, token, expires_at) 
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE token = ?, expires_at = ?
        ");
        $stmt->execute([$userId, $token, $expires, $token, $expires]);

        setcookie('remember_token', $token, strtotime('+30 days'), '/', '', false, true);
    }

    private function updateLastLogin($userId) {
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
    }

    public function changePassword($userId, $oldPassword, $newPassword) {
        $user = $this->getUserById($userId);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        if (!password_verify($oldPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }

        if (strlen($newPassword) < 5) {
            return ['success' => false, 'message' => 'New password must be at least 5 characters'];
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$hash, $userId]);

        log_activity($userId, 'change_password', 'Password changed successfully');

        return ['success' => true, 'message' => 'Password changed successfully'];
    }

    public function resetPassword($email) {
        $user = $this->getUserByEmail($email);
        if (!$user) {
            return ['success' => false, 'message' => 'Email not found'];
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->db->prepare("
            INSERT INTO password_resets (user_id, token, expires_at) 
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE token = ?, expires_at = ?
        ");
        $stmt->execute([$user['id'], $token, $expires, $token, $expires]);

        $this->sendResetEmail($user['email'], $user['full_name'], $token);

        log_activity($user['id'], 'reset_password', 'Password reset requested');

        return ['success' => true, 'message' => 'Password reset link sent to your email'];
    }

    public function verifyResetToken($token) {
        $stmt = $this->db->prepare("
            SELECT * FROM password_resets 
            WHERE token = ? AND expires_at > NOW() AND used = 0
        ");
        $stmt->execute([$token]);
        return $stmt->fetch();
    }

    public function updatePasswordWithToken($token, $newPassword) {
        $reset = $this->verifyResetToken($token);
        if (!$reset) {
            return ['success' => false, 'message' => 'Invalid or expired token'];
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hash, $reset['user_id']]);

            $stmt = $this->db->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
            $stmt->execute([$token]);

            $this->db->commit();

            log_activity($reset['user_id'], 'reset_password', 'Password reset completed');

            return ['success' => true, 'message' => 'Password updated successfully'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Failed to update password'];
        }
    }

    private function getUserById($userId) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    private function getUserByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    private function sendResetEmail($email, $name, $token) {
        $resetLink = APP_URL . '/reset-password.php?token=' . $token;
        $subject = 'Password Reset - ' . APP_NAME;
        $message = "Hello $name,\n\n";
        $message .= "You requested to reset your password. Click the link below to reset it:\n\n";
        $message .= $resetLink . "\n\n";
        $message .= "This link will expire in 1 hour.\n\n";
        $message .= "If you didn't request this, please ignore this email.\n\n";
        $message .= "Regards,\n" . APP_NAME;

        @mail($email, $subject, $message, "From: " . APP_NAME . " <noreply@" . $_SERVER['HTTP_HOST'] . ">");
    }

    public function getCurrentUser() {
        if (!$this->session->isAuthenticated()) {
            return null;
        }
        return $this->getUserById($this->session->getUserId());
    }

    // =============================================
    // ✅ PERMISSION METHODS
    // =============================================

    /**
     * ✅ Check if user has a specific permission
     */
    public function hasPermission($permission) {
        if (!$this->session->isAuthenticated()) {
            return false;
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            return false;
        }

        $role = $user['role'];
        
        // ✅ Super Admin has ALL permissions
        if ($role === ROLE_SUPER_ADMIN) {
            return true;
        }

        // ✅ Check role permissions
        if (!defined('ROLE_PERMISSIONS') || !isset(ROLE_PERMISSIONS[$role])) {
            return false;
        }
        
        $permissions = ROLE_PERMISSIONS[$role];
        
        // ✅ Wildcard — all permissions
        if (in_array('*', $permissions)) {
            return true;
        }
        
        return in_array($permission, $permissions);
    }

    /**
     * ✅ Check if user is Admin (Super Admin / Admin / Librarian)
     */
    public function isAdmin() {
        if (!$this->session->isAuthenticated()) {
            return false;
        }
        $role = $this->session->getUserRole();
        return in_array($role, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_LIBRARIAN]);
    }

    /**
     * ✅ Check if user is Super Admin
     */
    public function isSuperAdmin() {
        if (!$this->session->isAuthenticated()) {
            return false;
        }
        return $this->session->getUserRole() === ROLE_SUPER_ADMIN;
    }

    /**
     * ✅ Check if user is a normal user (Teacher or Student)
     */
    public function isNormalUser() {
        if (!$this->session->isAuthenticated()) {
            return false;
        }
        $role = $this->session->getUserRole();
        return in_array($role, [ROLE_TEACHER, ROLE_STUDENT]);
    }

    /**
     * Get user role
     */
    public function getRole() {
        if (!$this->session->isAuthenticated()) {
            return null;
        }
        return $this->session->getUserRole();
    }
}

// =============================================
// HELPER FUNCTIONS
// =============================================

function auth() {
    static $instance = null;
    if ($instance === null) {
        $instance = new Auth();
    }
    return $instance;
}

// =============================================
// MIDDLEWARE FUNCTIONS
// =============================================

function require_login() {
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Please login to access this page';
        header('Location: ' . APP_URL . '/views/auth/login.php');
        exit;
    }
}

function require_role($role) {
    require_login();
    if (!has_role($role)) {
        header('HTTP/1.1 403 Forbidden');
        die('Access Denied. You do not have permission to access this page.');
    }
}

function require_super_admin() {
    require_role('super_admin');
}

function require_admin() {
    require_role('admin');
}

function require_librarian() {
    require_role('librarian');
}

function require_permission($permission) {
    require_login();
    if (!auth()->hasPermission($permission)) {
        if (isAjax()) {
            jsonResponse(['success' => false, 'message' => 'Access Denied. You do not have permission to perform this action.'], 403);
        } else {
            $_SESSION['flash_error'] = 'Access Denied. You do not have permission to perform this action.';
            header('Location: ' . APP_URL . '/views/dashboard/index.php');
            exit;
        }
    }
}

// =============================================
// PERMISSION CHECK FUNCTIONS (for views)
// =============================================

function has_permission($permission) {
    return auth()->hasPermission($permission);
}

function is_admin() {
    return auth()->isAdmin();
}

function is_super_admin() {
    return auth()->isSuperAdmin();
}

function is_normal_user() {
    return auth()->isNormalUser();
}

function get_current_role() {
    return auth()->getRole();
}

// ✅ Load maintenance check
if (file_exists(__DIR__ . '/maintenance.php')) {
    require_once __DIR__ . '/maintenance.php';
}

// ✅ Check maintenance mode
if (function_exists('is_logged_in') && is_logged_in() 
    && function_exists('is_maintenance_mode') && is_maintenance_mode() 
    && !has_role('super_admin') && !has_role('admin')) {
    
    $currentUri = $_SERVER['REQUEST_URI'] ?? '';
    $skipPaths = ['/views/auth/login.php', '/views/auth/logout.php', '/views/maintenance.php', '/api/'];
    $skip = false;
    
    foreach ($skipPaths as $path) {
        if (strpos($currentUri, $path) !== false) {
            $skip = true;
            break;
        }
    }
    
    if (!$skip) {
        header('Location: ' . APP_URL . '/views/maintenance.php');
        exit;
    }
}