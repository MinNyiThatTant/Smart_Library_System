<?php
// test_update.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$memberId = 12; // ခင်ဗျားရဲ့ member ID

$db = Database::getInstance()->getConnection();

// Get current data
$stmt = $db->prepare("SELECT m.*, u.* FROM members m INNER JOIN users u ON m.user_id = u.id WHERE m.id = ?");
$stmt->execute([$memberId]);
$member = $stmt->fetch();

echo "<h1>Current Member Data</h1>";
echo "<pre>";
print_r($member);
echo "</pre>";

// Update test
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newName = $_POST['full_name'] ?? '';
    
    $stmt = $db->prepare("UPDATE users SET full_name = ? WHERE id = ?");
    $result = $stmt->execute([$newName, $member['user_id']]);
    
    if ($result) {
        echo "<h2 style='color:green'>✅ Update successful!</h2>";
        
        // Refresh data
        $stmt = $db->prepare("SELECT m.*, u.* FROM members m INNER JOIN users u ON m.user_id = u.id WHERE m.id = ?");
        $stmt->execute([$memberId]);
        $member = $stmt->fetch();
        
        echo "<h3>Updated Data:</h3>";
        echo "<pre>";
        print_r($member);
        echo "</pre>";
    } else {
        echo "<h2 style='color:red'>❌ Update failed!</h2>";
    }
}
?>

<form method="POST">
    <input type="text" name="full_name" value="<?php echo htmlspecialchars($member['full_name'] ?? ''); ?>">
    <button type="submit">Update</button>
</form>