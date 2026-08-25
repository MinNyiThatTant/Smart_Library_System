<?php
// test_api_direct.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

echo "<h1>Direct API Test</h1>";

// Check login
if (!is_logged_in()) {
    echo "❌ Not logged in. <a href='views/auth/login.php'>Login</a>";
    exit;
}

$userId = get_user_id();
echo "✅ Logged in as: " . get_user_name() . " (ID: $userId)<br>";
echo "Role: " . get_user_role() . "<br><br>";

// Get CSRF token
$csrfToken = csrf_token();
echo "CSRF Token: " . $csrfToken . "<br><br>";

// Test the actual API endpoint
echo "<h2>Testing API Endpoint: /api/profile/update</h2>";

$apiUrl = APP_URL . '/api/profile/update';
echo "API URL: " . $apiUrl . "<br><br>";

// Prepare POST data
$postData = [
    'full_name' => 'Test User ' . date('His'),
    'phone' => '0912345678',
    'address' => 'Test Address ' . date('Y-m-d'),
    'csrf_token' => $csrfToken
];

echo "POST Data: <pre>";
print_r($postData);
echo "</pre>";

// Initialize cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, ''); // Use session cookies
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());

// Execute cURL
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

curl_close($ch);

echo "<h3>Response:</h3>";
echo "HTTP Status Code: " . $httpCode . "<br><br>";

if ($httpCode == 200) {
    $body = substr($response, $headerSize);
    echo "Response Body: <pre>" . htmlspecialchars($body) . "</pre>";
    
    $data = json_decode($body, true);
    if ($data) {
        echo "<br>Decoded Response: <pre>";
        print_r($data);
        echo "</pre>";
        
        if (isset($data['success']) && $data['success']) {
            echo "<h3 style='color:green'>✅ API Test PASSED!</h3>";
        } else {
            echo "<h3 style='color:red'>❌ API returned error: " . ($data['message'] ?? 'Unknown error') . "</h3>";
        }
    }
} else {
    echo "Response Headers: <pre>" . htmlspecialchars(substr($response, 0, $headerSize)) . "</pre>";
    echo "Response Body: <pre>" . htmlspecialchars(substr($response, $headerSize)) . "</pre>";
    echo "<h3 style='color:red'>❌ API Test FAILED! HTTP Status: " . $httpCode . "</h3>";
}