<?php
/**
 * Email Test Page
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/email-templates.php';

require_login();

if (!has_role('super_admin') && !has_role('admin')) {
    die('Access denied — Admin only');
}

$result = null;
$testEmail = $_POST['email'] ?? MAIL_USERNAME;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = email_welcome('Test User', 'testuser', '12345');
    $result = send_email($testEmail, 'Test Email from ' . APP_NAME, $body);
}

$smtpTest = test_email_connection();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Email Test</title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/all.min.css">
    <style>
        body { background: #f4f4f4; padding: 40px 0; }
        .card { max-width: 700px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-envelope me-2"></i>Email Configuration Test</h4>
            </div>
            <div class="card-body">
                
                <!-- ✅ Config Info -->
                <h6 class="text-primary">Configuration</h6>
                <table class="table table-sm">
                    <tr><th width="200">Driver</th><td><code><?php echo MAIL_DRIVER; ?></code></td></tr>
                    <tr><th>Host</th><td><code><?php echo MAIL_HOST; ?></code></td></tr>
                    <tr><th>Port</th><td><code><?php echo MAIL_PORT; ?></code></td></tr>
                    <tr><th>Encryption</th><td><code><?php echo MAIL_ENCRYPTION; ?></code></td></tr>
                    <tr><th>Username</th><td><code><?php echo MAIL_USERNAME; ?></code></td></tr>
                    <tr><th>From</th><td><code><?php echo MAIL_FROM_ADDRESS; ?></code></td></tr>
                    <tr><th>Enabled</th><td>
                        <?php echo MAIL_ENABLED ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-danger">No</span>'; ?>
                    </td></tr>
                </table>
                
                <hr>
                
                <!-- ✅ SMTP Test -->
                <h6 class="text-primary">🔌 SMTP Connection</h6>
                <div class="alert alert-<?php echo $smtpTest['success'] ? 'success' : 'danger'; ?>">
                    <?php if ($smtpTest['success']): ?>
                        <i class="fas fa-check-circle me-2"></i><?php echo $smtpTest['message']; ?>
                    <?php else: ?>
                        <i class="fas fa-times-circle me-2"></i><strong>Failed:</strong> <?php echo htmlspecialchars($smtpTest['message']); ?>
                    <?php endif; ?>
                </div>
                
                <hr>
                
                <!-- ✅ Test Send -->
                <h6 class="text-primary">Send Test Email</h6>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Recipient Email</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($testEmail); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Send Test Email
                    </button>
                </form>
                
                <?php if ($result): ?>
                    <div class="alert alert-<?php echo $result['success'] ? 'success' : 'danger'; ?> mt-3">
                        <?php if ($result['success']): ?>
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Success!</strong> Email sent to <code><?php echo htmlspecialchars($testEmail); ?></code>
                        <?php else: ?>
                            <i class="fas fa-times-circle me-2"></i>
                            <strong>Failed:</strong> <?php echo htmlspecialchars($result['message']); ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <hr>
                
                <!-- ✅ Preview -->
                <h6 class="text-primary">Email Preview</h6>
                <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto;">
                    <?php echo email_welcome('Test User', 'testuser', '12345'); ?>
                </div>
                
            </div>
        </div>
    </div>
</body>
</html>