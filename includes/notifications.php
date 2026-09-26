<?php
/**
 * Notification Helper Functions
 */

/**
 * ✅ Send notification to user
 */
function notify_user($userId, $title, $message, $type = 'info', $link = null, $icon = 'bell') {
    try {
        $db = Database::getInstance()->getConnection();
        
        // ✅ Map type
        if ($type === 'danger') $type = 'error';
        if (!in_array($type, ['info', 'warning', 'success', 'error'])) {
            $type = 'info';
        }
        
        // ✅ Insert in-app notification
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type, link) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([$userId, $title, $message, $type, $link]);
        
        // ✅ Send email (optional — if enabled)
        if ($result && defined('MAIL_ENABLED') && MAIL_ENABLED) {
            try {
                require_once __DIR__ . '/mailer.php';
                require_once __DIR__ . '/email-templates.php';
                
                $userStmt = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
                $userStmt->execute([$userId]);
                $user = $userStmt->fetch();
                
                if ($user && !empty($user['email'])) {
                    $emailBody = email_template($title, "<p>{$message}</p>", 
                        $type === 'error' ? '#e74a3b' : '#4e73df');
                    
                    send_email(
                        $user['email'],
                        $title . ' - ' . APP_NAME,
                        $emailBody,
                        $user['full_name']
                    );
                }
            } catch (Exception $e) {
                error_log("Notification email error: " . $e->getMessage());
            }
        }
        
        return $result;
    } catch (Exception $e) {
        error_log("Notify error: " . $e->getMessage());
        return false;
    }
}

/**
 * ✅ Notify all admins
 */
function notify_admins($title, $message, $type = 'info', $link = null) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("
            SELECT id FROM users 
            WHERE role IN ('super_admin', 'admin', 'librarian') 
              AND is_active = 1
        ");
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $count = 0;
        foreach ($userIds as $userId) {
            if (notify_user($userId, $title, $message, $type, $link)) {
                $count++;
            }
        }
        return $count;
    } catch (Exception $e) {
        error_log("Notify admins error: " . $e->getMessage());
        return 0;
    }
}

/**
 * ✅ Notify all members
 */
function notify_members($title, $message, $type = 'info', $link = null) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("
            SELECT id FROM users 
            WHERE role IN ('teacher', 'student') 
              AND is_active = 1
        ");
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $count = 0;
        foreach ($userIds as $userId) {
            if (notify_user($userId, $title, $message, $type, $link)) {
                $count++;
            }
        }
        return $count;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * ✅ Get unread count for current user
 */
function get_unread_notification_count($userId = null) {
    if ($userId === null) {
        $userId = get_user_id();
    }
    
    if (!$userId) return 0;
    
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM notifications 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * ✅ Get recent notifications
 */
function get_recent_notifications($userId = null, $limit = 10) {
    if ($userId === null) {
        $userId = get_user_id();
    }
    
    if (!$userId) return [];
    
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * ✅ Auto notification for overdue books
 */
function check_overdue_notifications() {
    try {
        $db = Database::getInstance()->getConnection();
        
        // ✅ Get overdue borrowings (not notified recently)
        $stmt = $db->query("
            SELECT br.id, br.member_id, br.due_date,
                   DATEDIFF(CURDATE(), br.due_date) as days_overdue,
                   m.user_id, bk.title
            FROM borrowings br
            INNER JOIN members m ON br.member_id = m.id
            INNER JOIN books bk ON br.book_id = bk.id
            WHERE br.due_date < CURDATE()
              AND br.status IN ('borrowed', 'overdue')
              AND br.actual_return_date IS NULL
              AND NOT EXISTS (
                  SELECT 1 FROM notifications n
                  WHERE n.user_id = m.user_id
                    AND n.title LIKE CONCAT('%', bk.title, '%')
                    AND n.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
              )
        ");
        
        $overdue = $stmt->fetchAll();
        $count = 0;
        
        foreach ($overdue as $o) {
            $title = "Overdue Book";
            $message = "Your book \"{$o['title']}\" is {$o['days_overdue']} days overdue. Please return it soon.";
            
            if (notify_user($o['user_id'], $title, $message, 'danger', '/views/borrow/my_borrowings.php', 'exclamation-triangle')) {
                $count++;
            }
        }
        
        return $count;
    } catch (Exception $e) {
        error_log("Overdue notify error: " . $e->getMessage());
        return 0;
    }
}

/**
 * ✅ Auto notification for due soon
 */
function check_due_soon_notifications() {
    try {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->query("
            SELECT br.id, m.user_id, br.due_date,
                   DATEDIFF(br.due_date, CURDATE()) as days_left,
                   bk.title
            FROM borrowings br
            INNER JOIN members m ON br.member_id = m.id
            INNER JOIN books bk ON br.book_id = bk.id
            WHERE br.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
              AND br.status = 'borrowed'
              AND br.actual_return_date IS NULL
              AND NOT EXISTS (
                  SELECT 1 FROM notifications n
                  WHERE n.user_id = m.user_id
                    AND n.title LIKE CONCAT('%', bk.title, '%')
                    AND n.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
              )
        ");
        
        $dueSoon = $stmt->fetchAll();
        $count = 0;
        
        foreach ($dueSoon as $d) {
            $title = "Book Due Soon";
            $message = "Your book \"{$d['title']}\" is due in {$d['days_left']} days.";
            
            if (notify_user($d['user_id'], $title, $message, 'warning', '/views/borrow/my_borrowings.php', 'clock')) {
                $count++;
            }
        }
        
        return $count;
    } catch (Exception $e) {
        return 0;
    }
}