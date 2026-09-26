<?php
/**
 * Email Templates
 */

/**
 * ✅ Base Template
 */
function email_template($title, $content, $color = '#4e73df') {
    $appName = defined('APP_NAME') ? APP_NAME : 'Library System';
    $appUrl = defined('APP_URL') ? APP_URL : '';
    $year = date('Y');
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background: #f4f4f4; }
            .wrapper { background: #f4f4f4; padding: 20px; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: {$color}; color: white; padding: 30px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px; }
            .content h2 { color: {$color}; margin-top: 0; }
            .btn { display: inline-block; background: {$color}; color: white !important; padding: 12px 30px; text-decoration: none; border-radius: 6px; margin: 15px 0; font-weight: 600; }
            .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; background: #f9f9f9; }
            .info-box { background: #f8f9fc; padding: 15px; border-radius: 6px; margin: 15px 0; border-left: 4px solid {$color}; }
            .info-box strong { color: #333; }
            code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        </style>
    </head>
    <body>
        <div class='wrapper'>
            <div class='container'>
                <div class='header'>
                    <h1>{$appName}</h1>
                </div>
                <div class='content'>
                    <h2>{$title}</h2>
                    {$content}
                </div>
                <div class='footer'>
                    &copy; {$year} {$appName}<br>
                    <a href='{$appUrl}' style='color: #999;'>{$appUrl}</a><br>
                    <small>This is an automated message. Please do not reply.</small>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * ✅ Welcome Email
 */
function email_welcome($name, $username, $password) {
    $loginUrl = APP_URL . '/views/auth/login.php';
    $content = "
        <p>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>Welcome to " . APP_NAME . "! Your account has been created successfully.</p>
        
        <div class='info-box'>
            <strong>Your Login Details:</strong><br>
            Username: <code>" . htmlspecialchars($username) . "</code><br>
            Password: <code>" . htmlspecialchars($password) . "</code>
        </div>
        
        <p><strong>⚠️ Important:</strong> Please change your password after first login.</p>
        
        <a href='{$loginUrl}' class='btn'>Login Now</a>
    ";
    return email_template('Welcome!', $content, '#4e73df');
}

/**
 * ✅ Password Reset
 */
function email_password_reset($name, $resetLink) {
    $content = "
        <p>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>You requested to reset your password. Click the button below:</p>
        
        <a href='{$resetLink}' class='btn'>🔑 Reset Password</a>
        
        <p>This link will expire in <strong>1 hour</strong>.</p>
        <p>If you didn't request this, please ignore this email.</p>
    ";
    return email_template('Password Reset', $content, '#f6c23e');
}

/**
 * ✅ Overdue Reminder
 */
function email_overdue($name, $bookTitle, $daysOverdue, $fine) {
    $link = APP_URL . '/views/borrow/my_borrowings.php';
    $content = "
        <p>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>Your book is <strong class='text-danger'>overdue</strong>:</p>
        
        <div class='info-box'>
            <strong>Book:</strong> " . htmlspecialchars($bookTitle) . "<br>
            <strong>Days Overdue:</strong> {$daysOverdue}<br>
            <strong>Fine:</strong> " . number_format($fine) . " Ks
        </div>
        
        <p>Please return the book as soon as possible to avoid additional fines.</p>
        
        <a href='{$link}' class='btn'>View My Borrowings</a>
    ";
    return email_template('Overdue Book Reminder', $content, '#e74a3b');
}

/**
 * ✅ Due Soon Reminder
 */
function email_due_soon($name, $bookTitle, $daysLeft, $dueDate) {
    $link = APP_URL . '/views/borrow/my_borrowings.php';
    $content = "
        <p>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>Your book is due soon:</p>
        
        <div class='info-box'>
            <strong>Book:</strong> " . htmlspecialchars($bookTitle) . "<br>
            <strong>Due Date:</strong> " . date('M d, Y', strtotime($dueDate)) . "<br>
            <strong>Days Left:</strong> {$daysLeft}
        </div>
        
        <p>Please return or renew before the due date.</p>
        
        <a href='{$link}' class='btn'>View My Borrowings</a>
    ";
    return email_template('Book Due Soon', $content, '#f6c23e');
}

/**
 * ✅ Book Issued
 */
function email_book_issued($name, $bookTitle, $dueDate) {
    $link = APP_URL . '/views/borrow/my_borrowings.php';
    $content = "
        <p>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>✅ You have successfully borrowed:</p>
        
        <div class='info-box'>
            <strong>Book:</strong> " . htmlspecialchars($bookTitle) . "<br>
            <strong>Due Date:</strong> " . date('M d, Y', strtotime($dueDate)) . "
        </div>
        
        <p>Please return it on or before the due date.</p>
        
        <a href='{$link}' class='btn'>View My Borrowings</a>
    ";
    return email_template('Book Issued', $content, '#1cc88a');
}

/**
 * ✅ Book Returned
 */
function email_book_returned($name, $bookTitle, $fine = 0) {
    $content = "
        <p>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>✅ You have successfully returned:</p>
        
        <div class='info-box'>
            <strong>Book:</strong> " . htmlspecialchars($bookTitle) . "
            " . ($fine > 0 ? "<br><strong>Fine:</strong> " . number_format($fine) . " Ks" : "") . "
        </div>
        
        <p>Thank you for returning the book.</p>
    ";
    return email_template('📗 Book Returned', $content, '#1cc88a');
}

/**
 * ✅ Book Renewed
 */
function email_book_renewed($name, $bookTitle, $newDueDate, $renewalCount, $maxRenewals) {
    $link = APP_URL . '/views/borrow/my_borrowings.php';
    $content = "
        <p>Hello <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>🔄 Your book has been renewed:</p>
        
        <div class='info-box'>
            <strong>Book:</strong> " . htmlspecialchars($bookTitle) . "<br>
            <strong>New Due Date:</strong> " . date('M d, Y', strtotime($newDueDate)) . "<br>
            <strong>Renewals:</strong> {$renewalCount} / {$maxRenewals}
        </div>
        
        <a href='{$link}' class='btn'>📚 View My Borrowings</a>
    ";
    return email_template('🔄 Book Renewed', $content, '#4e73df');
}

/**
 * ✅ New Member Welcome (Admin notification)
 */
function email_new_member($adminName, $memberName, $membershipNumber) {
    $link = APP_URL . '/views/members/index.php';
    $content = "
        <p>Hello <strong>" . htmlspecialchars($adminName) . "</strong>,</p>
        <p>A new member has registered:</p>
        
        <div class='info-box'>
            <strong>Name:</strong> " . htmlspecialchars($memberName) . "<br>
            <strong>Membership:</strong> " . htmlspecialchars($membershipNumber) . "
        </div>
        
        <a href='{$link}' class='btn'>👥 View Members</a>
    ";
    return email_template('New Member Registered', $content, '#36b9cc');
}