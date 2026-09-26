<?php
/**
 * Environment Loader
 * 
 * ✅ Load .env into $_ENV and getenv()
 * ⚠️ Does NOT define() constants — to avoid conflicts
 */

class Env {
    private static $loaded = false;
    private static $vars = [];

    public static function load($path = null) {
        if (self::$loaded) return;
        
        if ($path === null) {
            $path = dirname(__DIR__) . '/.env';
        }
        
        if (!file_exists($path)) {
            $examplePath = dirname(__DIR__) . '/.env.example';
            if (file_exists($examplePath)) {
                $path = $examplePath;
            } else {
                self::$loaded = true;
                return;
            }
        }
        
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // ✅ Remove quotes
                if (preg_match('/^"(.*)"$/', $value, $m)) {
                    $value = $m[1];
                } elseif (preg_match("/^'(.*)'$/", $value, $m)) {
                    $value = $m[1];
                }
                
                // ✅ Convert booleans
                if (strtolower($value) === 'true') $value = true;
                elseif (strtolower($value) === 'false') $value = false;
                elseif (strtolower($value) === 'null') $value = null;
                
                // ✅ Store
                self::$vars[$key] = $value;
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
                
                // ⚠️ Do NOT define() — let caller decide
                // if (!defined($key)) define($key, $value);
                
                putenv("$key=$value");
            }
        }
        
        self::$loaded = true;
    }

    public static function get($key, $default = null) {
        if (isset(self::$vars[$key])) return self::$vars[$key];
        if (isset($_ENV[$key])) return $_ENV[$key];
        $val = getenv($key);
        return $val !== false ? $val : $default;
    }
}

Env::load();