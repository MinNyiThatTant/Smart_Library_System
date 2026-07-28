<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

echo "=== Direct Login Test ===\n\n";

$username = 'admin';
$password = 'admin123';

echo "Testing login for: $username / $password\n\n";

$auth = auth();
$result = $auth->login($username, $password);

if ($result['success']) {
    echo "✅ LOGIN SUCCESSFUL!\n";
    echo "User: " . $result['user']['name'] . "\n";
    echo "Role: " . $result['user']['role'] . "\n";
} else {
    echo "❌ LOGIN FAILED!\n";
    echo "Error: " . $result['message'] . "\n";
}

echo "\n=== Check Database Users ===\n";
$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT id, username, role, LEFT(password_hash, 20) as hash_preview FROM users");
$users = $stmt->fetchAll();

foreach ($users as $user) {
    echo "ID: {$user['id']} | Username: {$user['username']} | Role: {$user['role']} | Hash: {$user['hash_preview']}...\n";
}
?>