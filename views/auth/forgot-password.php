<?php
/**
 * Forgot Password - Instruction Page (Myanmar Language)
 * No menu bar - Standalone page
 */
$page_title = 'စကားဝှက်မေ့နေပါသလား';
$active_page = 'forgot-password';

// Start session for flash messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
}

// ✅ Define APP_EMAIL if not already defined
if (!defined('APP_EMAIL')) {
    define('APP_EMAIL', 'library@example.com');
}

// ✅ Also define APP_PHONE if needed
if (!defined('APP_PHONE')) {
    define('APP_PHONE', '09-XXX-XXX-XXX');
}

ob_start();
?>

<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
    <title><?php echo APP_NAME; ?> - စကားဝှက်မေ့နေပါသလား</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts - Myanmar -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Myanmar:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- ✅ Custom CSS from assets -->
    <link href="<?php echo APP_URL; ?>/assets/css/style.css" rel="stylesheet">
    <?php if (isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === 'enabled'): ?>
        <link href="<?php echo APP_URL; ?>/assets/css/dark-mode.css" rel="stylesheet">
    <?php endif; ?>
    
    <style>
        /* Additional custom styles */
        * {
            font-family: 'Noto Sans Myanmar', 'Segoe UI', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
        }
        
        .forgot-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            transition: transform 0.3s ease;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .forgot-card:hover {
            transform: translateY(-5px);
        }
        
        .forgot-header {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            color: white;
            padding: 35px 30px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .forgot-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }
        
        .forgot-header .icon-wrapper {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 35px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .forgot-header h3 {
            font-weight: 700;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }
        
        .forgot-header small {
            opacity: 0.85;
            font-weight: 400;
        }
        
        .forgot-body {
            padding: 35px 30px;
        }
        
        .step-card {
            background: #f8f9fc;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #4e73df;
            transition: all 0.3s ease;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .step-card:hover {
            background: #eef1f8;
            transform: translateX(5px);
        }
        
        .step-number {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .step-content h6 {
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 3px;
        }
        
        .step-content p {
            color: #6c757d;
            margin-bottom: 0;
            font-size: 14px;
        }
        
        .info-alert {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border: none;
            border-radius: 12px;
            padding: 18px 20px;
            color: #0d47a1;
        }
        
        .info-alert i {
            font-size: 24px;
            margin-right: 15px;
        }
        
        .warning-alert {
            background: linear-gradient(135deg, #fff3e0, #ffe0b2);
            border: none;
            border-radius: 12px;
            padding: 15px 20px;
            color: #e65100;
        }
        
        .warning-alert i {
            font-size: 20px;
            margin-right: 12px;
        }
        
        .btn-gradient {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(78, 115, 223, 0.4);
            color: white;
        }
        
        .btn-outline-gradient {
            background: transparent;
            border: 2px solid #4e73df;
            color: #4e73df;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-outline-gradient:hover {
            background: #4e73df;
            color: white;
            transform: translateY(-2px);
        }
        
        /* Dark mode overrides */
        .dark-mode .forgot-card {
            background: #1a1a2e;
        }
        
        .dark-mode .forgot-body {
            background: #1a1a2e;
        }
        
        .dark-mode .step-card {
            background: #16213e;
            border-left-color: #4e73df;
        }
        
        .dark-mode .step-card:hover {
            background: #1e2a4a;
        }
        
        .dark-mode .step-content h6 {
            color: #e4e6eb;
        }
        
        .dark-mode .step-content p {
            color: #b0b3b8;
        }
        
        .dark-mode .info-alert {
            background: linear-gradient(135deg, #1a2a4a, #0d2137);
            color: #90caf9;
        }
        
        .dark-mode .info-alert p {
            color: #90caf9;
        }
        
        .dark-mode .warning-alert {
            background: linear-gradient(135deg, #3d2a1a, #3d1f0a);
            color: #ffb74d;
        }
        
        .dark-mode .btn-outline-gradient {
            border-color: #4e73df;
            color: #4e73df;
        }
        
        .dark-mode .btn-outline-gradient:hover {
            background: #4e73df;
            color: white;
        }
        
        @media (max-width: 576px) {
            .forgot-body {
                padding: 25px 20px;
            }
            .step-card {
                flex-direction: column;
                align-items: flex-start;
            }
            .step-number {
                width: 32px;
                height: 32px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="forgot-card">
                    <!-- Header -->
                    <div class="forgot-header">
                        <div class="icon-wrapper">
                            <i class="fas fa-key"></i>
                        </div>
                        <h3>စကားဝှက်မေ့နေပါသလား</h3>  
                    </div>
                    
                    <!-- Body -->
                    <div class="forgot-body">
                        <!-- Info Alert -->
                        <div class="info-alert d-flex align-items-center mb-4">
                            <div>
                                <p class="mb-0" style="font-size: 14px;">
                                    လုံခြုံရေးအတွက် စကားဝှက်ပြန်လည်သတ်မှတ်ခြင်းကို 
                                    <strong>စာကြည့်တိုက်မှ စာကြည့်တိုက်မှူးနှင့် တွေ့ဆုံမှသာ</strong> 
                                    ဆောင်ရွက်နိုင်ပါသည်။
                                </p>
                            </div>
                        </div>

                        <h6 class="fw-bold text-primary mb-3">
                            <i class="fas fa-list me-2"></i>အောက်ပါအဆင့်များအတိုင်း လုပ်ဆောင်ပါ။
                        </h6>

                        <!-- Step 1 -->
                        <div class="step-card">
                            <div class="step-number">၁</div>
                            <div class="step-content">
                                <h6>စာကြည့်တိုက်သို့ သွားရောက်ပါ</h6>
                                <p>စာကြည့်တိုက် ဖွင့်ချိန်အတွင်း စာကြည့်တိုက်သို့ ကိုယ်တိုင်သွားရောက်ပါ။
                                    <small class="text-muted">ဖွင့်ချိန်: နံနက် ၉:၀၀ မှ ညနေ ၄:၀၀ အထိ</small>
                                </p>
                                
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div class="step-card">
                            <div class="step-number">၂</div>
                            <div class="step-content">
                                <h6>စာကြည့်တိုက်မှူးနှင့် တွေ့ဆုံပါ</h6>
                                <p>စာကြည့်တိုက်မှူးထံ သွားရောက်ပြီး စကားဝှက်ပြန်လည်သတ်မှတ်လိုကြောင်း ပြောပါ။</p>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="step-card">
                            <div class="step-number">၃</div>
                            <div class="step-content">
                                <h6>ကိုယ်ရေးအထောက်အထား စစ်ဆေးပါ</h6>
                                <p>သင့်၏ စာကြည့်တိုက်ကဒ် (Member ID) ကို ပြသပါ။</p>
                            </div>
                        </div>

                        <!-- Step 4 -->
                        <div class="step-card">
                            <div class="step-number">၄</div>
                            <div class="step-content">
                                <h6>စကားဝှက်အသစ် ရယူပါ</h6>
                                <p>စာကြည့်တိုက်မှူးက သင့်အတွက် စကားဝှက်အသစ် ပြန်လည်သတ်မှတ်ပေးပါမည်။</p>
                            </div>
                        </div>

                        <!-- Step 5 -->
                        <div class="step-card">
                            <div class="step-number">၅</div>
                            <div class="step-content">
                                <h6>စကားဝှက်အသစ်ဖြင့် ဝင်ရောက်အသုံးပြုပါ</h6>
                                <p>စကားဝှက်အသစ်ကို ပြန်လည်ပြောင်းလဲသတ်မှတ်ပြီး အသုံးပြုနိုင်ပါပြီ။</p>
                            </div>
                        </div>

                        <!-- Warning Alert -->
                        <div class="warning-alert d-flex align-items-center mt-3">
                            <div>
                                <span style="font-size: 14px;">
                                    <strong>စာကြည့်တိုက်ကဒ် (Library RFID Card)</strong>
                                    ကို ယူဆောင်သွားရန် မမေ့ပါနှင့်။
                                </span>
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- Buttons -->
                        <div class="d-grid gap-3">
                            <a href="<?php echo APP_URL; ?>/views/auth/login.php" class="btn-gradient" style="text-align: center;">
                                <i class="fas fa-home me-2"></i>မူလစာမျက်နှာသို့ သွားမည်
                            </a>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto dismiss alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
        
        // Dark mode toggle
        $(document).ready(function() {
            if (document.cookie.includes('dark_mode=enabled')) {
                document.body.classList.add('dark-mode');
            }
        });
    </script>
</body>
</html>