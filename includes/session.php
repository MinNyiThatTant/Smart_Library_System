<?php
/**
 * Session Management
 */

class SessionManager {
    private static $instance = null;
    private $sessionStarted = false;

    private function __construct() {
        $this->start();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
            $this->sessionStarted = true;
        }
        $this->validateSession();
    }

    private function validateSession() {
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
            $this->destroy();
            throw new Exception('Session IP address mismatch');
        }

        if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            $this->destroy();
            throw new Exception('Session user agent mismatch');
        }
    }

    public function set($key, $value) {
        $_SESSION[$key] = $value;
    }

    public function get($key, $default = null) {
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }

    public function has($key) {
        return isset($_SESSION[$key]);
    }

    public function remove($key) {
        unset($_SESSION[$key]);
    }

    public function destroy() {
        $_SESSION = [];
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
        session_destroy();
        $this->sessionStarted = false;
    }

    public function regenerateId() {
        session_regenerate_id(true);
    }

    public function isStarted() {
        return $this->sessionStarted;
    }

    public function setFlash($key, $value) {
        $_SESSION['_flash'][$key] = $value;
    }

    public function getFlash($key, $default = null) {
        $value = isset($_SESSION['_flash'][$key]) ? $_SESSION['_flash'][$key] : $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public function hasFlash($key) {
        return isset($_SESSION['_flash'][$key]);
    }

    public function getUserId() {
        return $this->get('user_id');
    }

    public function getUserRole() {
        return $this->get('user_role');
    }

    public function getUserName() {
        return $this->get('user_name');
    }

    public function isAuthenticated() {
        return $this->has('user_id') && $this->get('logged_in') === true;
    }

    public function hasPermission($requiredRole) {
        if (!$this->isAuthenticated()) {
            return false;
        }
        $userRole = $this->getUserRole();
        $requiredLevel = defined('PERMISSION_LEVEL') && isset(PERMISSION_LEVEL[$requiredRole]) 
            ? PERMISSION_LEVEL[$requiredRole] 
            : 0;
        $userLevel = defined('PERMISSION_LEVEL') && isset(PERMISSION_LEVEL[$userRole]) 
            ? PERMISSION_LEVEL[$userRole] 
            : 0;
        return $userLevel >= $requiredLevel;
    }
}

// Helper functions (add these at the end of session.php)
function session_manager() {
    return SessionManager::getInstance();
}

function is_logged_in() {
    return session_manager()->isAuthenticated();
}

function has_role($role) {
    return session_manager()->hasPermission($role);
}

function get_user_id() {
    return session_manager()->getUserId();
}

function get_user_role() {
    return session_manager()->getUserRole();
}

function get_user_name() {
    return session_manager()->getUserName();
}