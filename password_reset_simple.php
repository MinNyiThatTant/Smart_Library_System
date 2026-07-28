<?php
/**
 * Simple Password Reset - Local Development Only!
 * WARNING: Remove this file after use!
 */

require_once __DIR__ . '/config/database.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($newPassword)) {
        $error = 'Username and password are required';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            
            // Generate new hash
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Update password
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE username = ?");
            $result = $stmt->execute([$hash, $username]);
            
            if ($result && $stmt->rowCount() > 0) {
                $message = "Password for '{$username}' has been reset successfully!";
            } else {
                $error = "User '{$username}' not found";
            }
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Get all users
$db = Database::getInstance()->getConnection();
$users = $db->query("SELECT username, full_name, role FROM users ORDER BY username")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Reset</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
        .card { border: 1px solid #ddd; border-radius: 8px; padding: 20px; }
        .alert { padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .warning { background: #fff3cd; color: #856404; padding: 10px; border-radius: 4px; border: 1px solid #ffeaa7; margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f4f4f4; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 12px; }
        .badge-danger { background: #dc3545; color: white; }
        .badge-primary { background: #007bff; color: white; }
        .badge-secondary { background: #6c757d; color: white; }
    </style>
</head>
<body>
    <div class="card">
        <h2>🔑 Password Reset Tool</h2>
        <p><em>WARNING: Local Development Only - Remove this file after use!</em></p>
        
        <?php if ($message): ?>
            <div class="alert alert-success">✅ <?= $message ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger">❌ <?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Select User:</label>
                <select name="username" required>
                    <option value="">-- Select User --</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= $user['username'] ?>">
                            <?= $user['username'] ?> (<?= $user['full_name'] ?>) - <?= $user['role'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>New Password:</label>
                <input type="password" name="new_password" required minlength="6">
            </div>
            <div class="form-group">
                <label>Confirm Password:</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit">🔄 Reset Password</button>
            <a href="<?= APP_URL ?>/views/auth/login.php" style="margin-left: 10px;">← Back to Login</a>
        </form>
        
        <h3>📋 Users List</h3>
        <table>
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><code><?= $user['username'] ?></code></td>
                        <td><?= $user['full_name'] ?></td>
                        <td>
                            <span class="badge badge-<?= $user['role'] == 'super_admin' ? 'danger' : ($user['role'] == 'admin' ? 'primary' : 'secondary') ?>">
                                <?= $user['role'] ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="warning">
            ⚠️ <strong>Security Notice:</strong> Delete this file (<code>password_reset_simple.php</code>) after use!
        </div>
    </div>
</body>
</html>