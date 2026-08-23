<?php
// clear_session.php - Delete this file after use!
session_start();
session_destroy();

// Clear cookies
if (isset($_SERVER['HTTP_COOKIE'])) {
    $cookies = explode(';', $_SERVER['HTTP_COOKIE']);
    foreach($cookies as $cookie) {
        $parts = explode('=', $cookie);
        $name = trim($parts[0]);
        setcookie($name, '', time() - 1000);
        setcookie($name, '', time() - 1000, '/');
    }
}

echo "Session cleared! <a href='views/auth/login.php'>Go to Login</a>";