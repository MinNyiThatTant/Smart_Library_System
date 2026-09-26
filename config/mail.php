<?php
/**
 * Email Configuration — From .env
 * 
 * ✅ Use defined() to prevent duplicate constants
 */

require_once __DIR__ . '/env.php';

// ✅ Only define if not already defined
if (!defined('MAIL_ENABLED')) {
    define('MAIL_ENABLED', Env::get('MAIL_ENABLED', false));
}
if (!defined('MAIL_DRIVER')) {
    define('MAIL_DRIVER', Env::get('MAIL_DRIVER', 'smtp'));
}
if (!defined('MAIL_HOST')) {
    define('MAIL_HOST', Env::get('MAIL_HOST', 'smtp.gmail.com'));
}
if (!defined('MAIL_PORT')) {
    define('MAIL_PORT', (int)Env::get('MAIL_PORT', 587));
}
if (!defined('MAIL_USERNAME')) {
    define('MAIL_USERNAME', Env::get('MAIL_USERNAME', ''));
}
if (!defined('MAIL_PASSWORD')) {
    define('MAIL_PASSWORD', Env::get('MAIL_PASSWORD', ''));
}
if (!defined('MAIL_ENCRYPTION')) {
    define('MAIL_ENCRYPTION', Env::get('MAIL_ENCRYPTION', 'tls'));
}
if (!defined('MAIL_FROM_ADDRESS')) {
    define('MAIL_FROM_ADDRESS', Env::get('MAIL_FROM_ADDRESS', Env::get('MAIL_USERNAME', '')));
}
if (!defined('MAIL_FROM_NAME')) {
    define('MAIL_FROM_NAME', Env::get('MAIL_FROM_NAME', defined('APP_NAME') ? APP_NAME : 'Library'));
}
if (!defined('MAIL_DEBUG')) {
    define('MAIL_DEBUG', (int)Env::get('MAIL_DEBUG', 0));
}