<?php
/**
 * Password Reset Script
 * Warning: Delete this file after use!
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/auth.php';  // ဒါကို ထည့်ပါ
require_once __DIR__ . '/includes/functions.php';

// Check if user is logged in and is super admin
if (!is_logged_in()) {
    header('Location: ' . APP_URL . '/views/auth/login.php');
    exit;
}

if (!has_role('super_admin')) {
    die('Access denied. Only super admin can reset passwords.');
}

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
                
                // Log activity
                log_activity(get_user_id(), 'reset_password', "Reset password for user: {$username}");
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
$stmt = $db->query("SELECT id, username, full_name, role FROM users ORDER BY username");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-key me-2"></i>Password Reset Tool</h4>
                        <small class="text-white-50">Super Admin Only</small>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i><?= $message ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Select User</label>
                                <select name="username" class="form-select" required>
                                    <option value="">Select a user...</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?= $user['username'] ?>">
                                            <?= $user['username'] ?> (<?= $user['full_name'] ?>) - 
                                            <span class="badge bg-<?= $user['role'] == 'super_admin' ? 'danger' : ($user['role'] == 'admin' ? 'primary' : 'secondary') ?>">
                                                <?= $user['role'] ?>
                                            </span>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <div class="input-group">
                                    <input type="password" name="new_password" id="newPassword" class="form-control" required minlength="6">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('newPassword')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm Password</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="confirmPassword" class="form-control" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirmPassword')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Reset Password
                                </button>
                                <a href="<?= APP_URL ?>/views/dashboard/index.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                </a>
                            </div>
                        </form>
                        
                        <hr>
                        <h6><i class="fas fa-users me-2"></i>Current Users:</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Role</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $index => $user): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><code><?= $user['username'] ?></code></td>
                                            <td><?= $user['full_name'] ?></td>
                                            <td>
                                                <span class="badge bg-<?= $user['role'] == 'super_admin' ? 'danger' : ($user['role'] == 'admin' ? 'primary' : 'secondary') ?>">
                                                    <?= $user['role'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="alert alert-warning mt-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Security Notice:</strong> Delete this file after use!
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = field.parentElement.querySelector('button i');
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    </script>
</body>
</html>