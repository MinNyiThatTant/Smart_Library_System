<?php
// test_profile_api.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

echo "<h1>Profile API Test</h1>";

// Check login
if (!is_logged_in()) {
    echo "❌ Not logged in. <a href='views/auth/login.php'>Login</a>";
    exit;
}

$userId = get_user_id();
echo "✅ Logged in as: " . get_user_name() . " (ID: $userId)<br>";
echo "Role: " . get_user_role() . "<br><br>";

// Test CSRF token
$csrfToken = csrf_token();
echo "CSRF Token: " . $csrfToken . "<br><br>";

// Test update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2>Testing Profile Update...</h2>";
    
    $fullName = $_POST['full_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';
    
    echo "Full Name: $fullName<br>";
    echo "Phone: $phone<br>";
    echo "Address: $address<br>";
    echo "CSRF: $csrf<br><br>";
    
    // Verify CSRF
    if (!validateCSRFToken($csrf)) {
        echo "❌ CSRF token validation failed!<br>";
        exit;
    }
    echo "✅ CSRF token valid!<br><br>";
    
    // Update user
    require_once __DIR__ . '/models/User.php';
    $userModel = new User();
    
    $data = [
        'full_name' => $fullName,
        'phone' => $phone,
        'address' => $address
    ];
    
    $result = $userModel->update($userId, $data);
    
    if ($result) {
        echo "✅ Profile updated successfully!<br>";
        $_SESSION['user_name'] = $fullName;
    } else {
        echo "❌ Failed to update profile!<br>";
    }
}
?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    
    <div>
        <label>Full Name:</label>
        <input type="text" name="full_name" value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>" required>
    </div>
    <div>
        <label>Phone:</label>
        <input type="text" name="phone" value="<?php echo htmlspecialchars($_SESSION['user_phone'] ?? ''); ?>">
    </div>
    <div>
        <label>Address:</label>
        <textarea name="address"><?php echo htmlspecialchars($_SESSION['user_address'] ?? ''); ?></textarea>
    </div>
    <button type="submit">Update Profile</button>
</form>