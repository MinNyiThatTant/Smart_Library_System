<?php
/**
 * Email Mailer — PHPMailer Wrapper
 */

require_once __DIR__ . '/../config/mail.php';

// ✅ Load PHPMailer — try multiple paths
$phpmailerPaths = [
    __DIR__ . '/../libs/PHPMailer/src/',
    __DIR__ . '/../vendor/phpmailer/phpmailer/src/',
    __DIR__ . '/../libs/PHPMailer/',
];

$loaded = false;
foreach ($phpmailerPaths as $path) {
    if (file_exists($path . 'PHPMailer.php')) {
        require_once $path . 'PHPMailer.php';
        require_once $path . 'SMTP.php';
        require_once $path . 'Exception.php';
        $loaded = true;
        break;
    }
}

if (!$loaded) {
    error_log("PHPMailer not found. Please install it in libs/PHPMailer/src/");
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * ✅ Send Email
 */
function send_email($to, $subject, $body, $toName = '') {
    // ✅ Check enabled
    if (!defined('MAIL_ENABLED') || !MAIL_ENABLED) {
        return ['success' => false, 'message' => 'Email disabled'];
    }
    
    // ✅ Check PHPMailer
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        return ['success' => false, 'message' => 'PHPMailer not loaded'];
    }
    
    $mail = new PHPMailer(true);
    
    try {
        // ✅ SMTP
        if (MAIL_DRIVER === 'smtp') {
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = MAIL_ENCRYPTION;
            $mail->Port       = MAIL_PORT;
            $mail->SMTPDebug  = MAIL_DEBUG;
            
            // ✅ For localhost SSL
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ];
        } else {
            $mail->isMail();
        }
        
        // ✅ Encoding
        $mail->CharSet = 'UTF-8';
        
        // ✅ From
        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        
        // ✅ To
        $mail->addAddress($to, $toName);
        
        // ✅ Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);
        
        // ✅ Send
        $mail->send();
        
        return ['success' => true, 'message' => 'Email sent'];
        
    } catch (Exception $e) {
        error_log("Email error: " . $mail->ErrorInfo);
        return ['success' => false, 'message' => 'Failed: ' . $mail->ErrorInfo];
    }
}

/**
 * ✅ Send to multiple
 */
function send_email_multiple($recipients, $subject, $body) {
    $results = ['sent' => 0, 'failed' => 0];
    
    foreach ($recipients as $recipient) {
        $email = is_array($recipient) ? $recipient['email'] : $recipient;
        $name = is_array($recipient) ? ($recipient['name'] ?? '') : '';
        
        $result = send_email($email, $subject, $body, $name);
        
        if ($result['success']) $results['sent']++;
        else $results['failed']++;
    }
    
    return $results;
}

/**
 * ✅ Test SMTP
 */
function test_email_connection() {
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        return ['success' => false, 'message' => 'PHPMailer not loaded'];
    }
    
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = MAIL_ENCRYPTION;
        $mail->Port       = MAIL_PORT;
        $mail->SMTPDebug  = 0;
        
        $mail->smtpConnect();
        $mail->smtpClose();
        
        return ['success' => true, 'message' => 'SMTP connection OK'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => $mail->ErrorInfo];
    }
}