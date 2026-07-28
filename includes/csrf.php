<?php
/**
 * CSRF Protection
 */

class CSRFProtection {
    private static $instance = null;
    private $tokenName = CSRF_TOKEN_NAME;
    private $tokenLength = CSRF_TOKEN_LENGTH;

    private function __construct() {}

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function generateToken() {
        if (empty($_SESSION[$this->tokenName])) {
            $_SESSION[$this->tokenName] = bin2hex(random_bytes($this->tokenLength));
        }
        return $_SESSION[$this->tokenName];
    }

    public function getToken() {
        return $this->generateToken();
    }

    public function validateToken($token) {
        if (empty($token) || empty($_SESSION[$this->tokenName])) {
            return false;
        }
        return hash_equals($_SESSION[$this->tokenName], $token);
    }

    public function regenerateToken() {
        $_SESSION[$this->tokenName] = bin2hex(random_bytes($this->tokenLength));
        return $_SESSION[$this->tokenName];
    }

    public function getTokenField() {
        $token = $this->getToken();
        return '<input type="hidden" name="' . $this->tokenName . '" value="' . $token . '">';
    }

    public function getTokenMeta() {
        $token = $this->getToken();
        return '<meta name="csrf-token" content="' . $token . '">';
    }

    public function verifyRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
            $token = '';
            
            // Check headers first (for AJAX requests)
            $headers = getallheaders();
            if (isset($headers['X-CSRF-TOKEN'])) {
                $token = $headers['X-CSRF-TOKEN'];
            } elseif (isset($_POST[$this->tokenName])) {
                $token = $_POST[$this->tokenName];
            } elseif (isset($_GET[$this->tokenName])) {
                $token = $_GET[$this->tokenName];
            }

            if (!$this->validateToken($token)) {
                if (isAjax()) {
                    jsonResponse(['error' => 'CSRF token validation failed'], 403);
                }
                die('CSRF token validation failed');
            }
        }
        return true;
    }

    public function getTokenForJS() {
        return $this->getToken();
    }
}

// Helper functions
function csrf_token() {
    return CSRFProtection::getInstance()->getToken();
}

function csrf_field() {
    return CSRFProtection::getInstance()->getTokenField();
}

function csrf_meta() {
    return CSRFProtection::getInstance()->getTokenMeta();
}

function verify_csrf() {
    return CSRFProtection::getInstance()->verifyRequest();
}