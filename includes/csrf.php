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

    /**
     * Generate CSRF token (if not exists)
     */
    public function generateToken() {
        if (empty($_SESSION[$this->tokenName])) {
            $_SESSION[$this->tokenName] = bin2hex(random_bytes($this->tokenLength));
        }
        return $_SESSION[$this->tokenName];
    }

    /**
     * Get current CSRF token
     */
    public function getToken() {
        return $this->generateToken();
    }

    /**
     * Validate a CSRF token
     */
    public function validateToken($token) {
        if (empty($token) || empty($_SESSION[$this->tokenName])) {
            return false;
        }
        return hash_equals($_SESSION[$this->tokenName], $token);
    }

    /**
     * Regenerate CSRF token
     */
    public function regenerateToken() {
        $_SESSION[$this->tokenName] = bin2hex(random_bytes($this->tokenLength));
        return $_SESSION[$this->tokenName];
    }

    /**
     * Get CSRF token as hidden input field
     */
    public function getTokenField() {
        $token = $this->getToken();
        return '<input type="hidden" name="' . $this->tokenName . '" value="' . $token . '">';
    }

    /**
     * Get CSRF token as meta tag
     */
    public function getTokenMeta() {
        $token = $this->getToken();
        return '<meta name="csrf-token" content="' . $token . '">';
    }

    /**
     * Verify CSRF token from request
     */
    public function verifyRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' 
            || $_SERVER['REQUEST_METHOD'] === 'PUT' 
            || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
            
            $token = $this->getTokenFromRequest();

            if (!$this->validateToken($token)) {
                if (function_exists('isAjax') && isAjax()) {
                    if (function_exists('jsonResponse')) {
                        jsonResponse(['error' => 'CSRF token validation failed'], 403);
                    }
                    header('Content-Type: application/json');
                    http_response_code(403);
                    echo json_encode(['error' => 'CSRF token validation failed']);
                    exit;
                }
                die('CSRF token validation failed');
            }
        }
        return true;
    }

    /**
     * ✅ Get CSRF token from request (header, POST, GET)
     */
    public function getTokenFromRequest() {
        $token = '';
        
        // 1. Header — X-CSRF-TOKEN (case-insensitive)
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        foreach ($headers as $name => $value) {
            if (strtolower($name) === 'x-csrf-token') {
                $token = $value;
                break;
            }
        }
        
        // 2. $_SERVER (Apache)
        if (empty($token) && !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
        }
        
        // 3. $_POST
        if (empty($token) && !empty($_POST[$this->tokenName])) {
            $token = $_POST[$this->tokenName];
        }
        
        // 4. $_GET
        if (empty($token) && !empty($_GET[$this->tokenName])) {
            $token = $_GET[$this->tokenName];
        }
        
        // 5. JSON body
        if (empty($token)) {
            $rawInput = file_get_contents('php://input');
            if (!empty($rawInput)) {
                $jsonInput = json_decode($rawInput, true);
                if (is_array($jsonInput) && !empty($jsonInput['csrf_token'])) {
                    $token = $jsonInput['csrf_token'];
                }
            }
        }
        
        return $token;
    }

    /**
     * Get token for JS
     */
    public function getTokenForJS() {
        return $this->getToken();
    }
}

// ============================================
// ✅ Helper Functions
// ============================================

/**
 * Get CSRF token
 */
function csrf_token() {
    return CSRFProtection::getInstance()->getToken();
}

/**
 * Get CSRF hidden field
 */
function csrf_field() {
    return CSRFProtection::getInstance()->getTokenField();
}

/**
 * Get CSRF meta tag
 */
function csrf_meta() {
    return CSRFProtection::getInstance()->getTokenMeta();
}

/**
 * Verify CSRF from request (die on failure)
 */
function verify_csrf() {
    return CSRFProtection::getInstance()->verifyRequest();
}

/**
 * ✅ Verify CSRF token — returns bool (for API use)
 * 
 * @param string|null $token — Optional. If null, read from request.
 * @return bool
 */
/**
 * ✅ Verify CSRF Token — with token argument
 */
function verify_csrf_token($token = null) {
    if ($token === null) {
        $token = $_POST[CSRF_TOKEN_NAME] 
              ?? $_GET[CSRF_TOKEN_NAME] 
              ?? $_SERVER['HTTP_X_CSRF_TOKEN'] 
              ?? '';
    }
    
    if (empty($token)) {
        return false;
    }
    
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}