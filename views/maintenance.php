<?php
/**
 * Maintenance Mode Page
 */
$page_title = 'Maintenance';
$active_page = 'maintenance';

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/maintenance.php';

// ✅ If not in maintenance mode — redirect
if (!is_maintenance_mode()) {
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

// ✅ Get maintenance message
$message = get_maintenance_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Maintenance</title>
    
    <link rel="icon" type="image/png" href="<?php echo APP_URL; ?>/assets/images/favicon-package/apple-touch-icon.png">
    
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/all.min.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/bootstrap.min.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
        }
        
        .maintenance-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 60px 40px;
            max-width: 600px;
            width: 100%;
            text-align: center;
            animation: fadeIn 0.6s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .maintenance-icon {
            font-size: 100px;
            color: #4e73df;
            margin-bottom: 30px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .maintenance-title {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin-bottom: 15px;
        }
        
        .maintenance-message {
            font-size: 18px;
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .maintenance-info {
            background: #f8f9fc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            font-size: 14px;
            color: #858796;
        }
        
        .btn-admin-login {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-admin-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(78, 115, 223, 0.4);
            color: white;
        }
        
        .footer-text {
            margin-top: 20px;
            font-size: 12px;
            color: white;
            text-align: center;
        }
    </style>
</head>
<body>
    <div>
        <div class="maintenance-card">
            <div class="maintenance-icon">
                <i class="fas fa-tools"></i>
            </div>
            
            <h1 class="maintenance-title">
                <!-- <i class="fas fa-exclamation-triangle text-warning me-2"></i> -->
                Under Maintenance
            </h1>
            
            <p class="maintenance-message">
                <?php echo htmlspecialchars($message); ?>
            </p>
            
            <div class="maintenance-info">
                <i class="fas fa-clock me-1"></i>
                <strong>We'll be back soon!</strong><br>
                <small>Thank you for your patience. Our team is working hard to improve the system.</small>
            </div>
            
            <a href="<?php echo APP_URL; ?>/views/auth/login.php" class="btn-admin-login">
                <i class="fas fa-sign-in-alt me-2"></i>Login
            </a>
            
            <div class="footer-text">
                &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>
            </div>
        </div>
    </div>
</body>
</html>