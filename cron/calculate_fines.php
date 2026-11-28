<?php
/**
 * ============================================
 * CRON JOB: Auto Calculate Overdue Fines
 * ============================================
 * 
 * Run daily at 1:00 AM:
 * Crontab: 0 1 * * * /usr/bin/php /path/to/cron/calculate_fines.php
 * 
 * Or via systemd timer (recommended for Raspberry Pi)
 * 
 * What it does:
 * 1. Find all overdue borrowings (due_date < today)
 * 2. Calculate fine (days_overdue - grace_period) * fine_per_day
 * 3. Update borrowings.status = 'overdue'
 * 4. Update/create fines records
 * 5. Update member outstanding_fines
 * 6. Send notifications
 * 
 * @author Smart Library System
 */

// Prevent direct web access
if (php_sapi_name() !== 'cli' && !defined('CRON_RUNNING')) {
    http_response_code(403);
    die('This script can only be run from CLI');
}

// Set timezone
date_default_timezone_set('Asia/Yangon');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Base path
define('BASE_PATH', dirname(__DIR__));

// Load configuration
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/session.php';

// Log file
$logFile = BASE_PATH . '/logs/cron.log';
if (!is_dir(dirname($logFile))) {
    mkdir(dirname($logFile), 0755, true);
}

/**
 * Log message to file and console
 */
function logMessage($message, $type = 'INFO') {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logLine = "[$timestamp] [$type] $message";
    
    echo $logLine . "\n";
    file_put_contents($logFile, $logLine . "\n", FILE_APPEND);
}

// ============================================
// START
// ============================================
logMessage("========================================");
logMessage("Fine Calculation Started");
logMessage("========================================");

$db = db();

// ✅ Get settings (MMK)
$finePerDay = (float) getSetting('fine_per_day', 1000);   // ✅ 1000 MMK
$graceDays = (int) getSetting('grace_period_days', 3);
$maxFineAmount = (float) getSetting('max_fine_amount', 50000);  // ✅ Max 50,000 MMK

logMessage("Settings: fine_per_day={$finePerDay} MMK, grace_period_days={$graceDays}, max_fine={$maxFineAmount} MMK");

// ============================================
// STEP 1: Get all overdue borrowings
// ============================================
$sql = "SELECT 
            b.id AS borrow_id,
            b.member_id,
            b.book_id,
            b.book_copy_id,
            b.due_date,
            b.borrow_number,
            DATEDIFF(CURDATE(), b.due_date) AS days_overdue,
            m.user_id,
            u.full_name AS member_name,
            bk.title AS book_title
        FROM borrowings b
        INNER JOIN members m ON b.member_id = m.id
        INNER JOIN users u ON m.user_id = u.id
        INNER JOIN books bk ON b.book_id = bk.id
        WHERE b.status IN ('borrowed', 'renewed')
          AND b.due_date < CURDATE()
          AND b.actual_return_date IS NULL";

$stmt = $db->query($sql);
$overdueList = $stmt->fetchAll();

logMessage("Found " . count($overdueList) . " overdue borrowings");

// ============================================
// STEP 2: Process each overdue borrowing
// ============================================
$updated = 0;
$newFines = 0;
$notified = 0;
$errors = 0;

foreach ($overdueList as $row) {
    try {
        $borrowId = $row['borrow_id'];
        $memberId = $row['member_id'];
        $daysOverdue = (int) $row['days_overdue'];
        
        // Calculate chargeable days (after grace period)
$chargeableDays = max(0, $daysOverdue - $graceDays);
$fineAmount = $chargeableDays * $finePerDay;

// ✅ Max fine ကို မကျော်စေရန်
if ($fineAmount > $maxFineAmount) {
    $fineAmount = $maxFineAmount;
    logMessage("  → Fine capped at max: {$maxFineAmount} MMK");
}
        
        logMessage("Processing borrow #$borrowId: {$row['member_name']} - {$row['book_title']} - $daysOverdue days overdue (chargeable: $chargeableDays)");
        
        // Skip if no fine (within grace period)
        if ($fineAmount <= 0) {
            logMessage("  → Within grace period, skipping fine");
            
            // Still update status to overdue
            $db->prepare("UPDATE borrowings SET status = 'overdue' WHERE id = ? AND status != 'overdue'")
               ->execute([$borrowId]);
            continue;
        }
        
        // Begin transaction for this record
        $db->beginTransaction();
        
        try {
            // ✅ STEP 2.1: Update borrowing status to overdue
            $stmt = $db->prepare("
                UPDATE borrowings 
                SET status = 'overdue',
                    fine_amount = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$fineAmount, $borrowId]);
            
            // ✅ STEP 2.2: Check if fine record exists
            $stmt = $db->prepare("
                SELECT id, amount FROM fines 
                WHERE borrowing_id = ? AND status = 'pending'
            ");
            $stmt->execute([$borrowId]);
            $existingFine = $stmt->fetch();
            
            if ($existingFine) {
                // Update existing fine
                $db->prepare("UPDATE fines SET amount = ? WHERE id = ?")
                   ->execute([$fineAmount, $existingFine['id']]);
                logMessage("  → Updated fine #{$existingFine['id']}: " . number_format($fineAmount) . " ကျပ်");
            } else {
                // Create new fine
                $db->prepare("
                    INSERT INTO fines (member_id, borrowing_id, amount, reason, status)
                    VALUES (?, ?, ?, 'Overdue book', 'pending')
                ")->execute([$memberId, $borrowId, $fineAmount]);
                $newFines++;
                logMessage("  → Created new fine: " . number_format($fineAmount) . " ကျပ်");
            }
            
            // ✅ STEP 2.3: Update member outstanding_fines
            $db->prepare("
                UPDATE members 
                SET outstanding_fines = (
                    SELECT COALESCE(SUM(amount), 0) 
                    FROM fines 
                    WHERE member_id = ? AND status = 'pending'
                )
                WHERE id = ?
            ")->execute([$memberId, $memberId]);
            
            $db->commit();
            $updated++;
            
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
        
    } catch (Exception $e) {
        $errors++;
        logMessage("  ❌ Error processing borrow #{$row['borrow_id']}: " . $e->getMessage(), 'ERROR');
    }
}

logMessage("Updated: $updated, New fines: $newFines, Errors: $errors");

// ============================================
// STEP 3: Send notifications to members with overdue books
// ============================================
logMessage("Sending notifications...");

$sql = "SELECT DISTINCT 
            b.member_id,
            m.user_id,
            u.full_name,
            COUNT(b.id) AS overdue_count,
            COALESCE(SUM(b.fine_amount), 0) AS total_fine
        FROM borrowings b
        INNER JOIN members m ON b.member_id = m.id
        INNER JOIN users u ON m.user_id = u.id
        WHERE b.status = 'overdue' 
          AND b.actual_return_date IS NULL
        GROUP BY b.member_id, m.user_id, u.full_name";

$stmt = $db->query($sql);
$members = $stmt->fetchAll();

foreach ($members as $member) {
    try {
        // Check if notification already sent today
        $stmt = $db->prepare("
            SELECT id FROM notifications 
            WHERE user_id = ? 
              AND title LIKE '%Overdue%' 
              AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute([$member['user_id']]);
        
        if ($stmt->fetch()) {
            logMessage("  → Notification already sent today for user #{$member['user_id']}");
            continue;
        }
        
        $message = "You have {$member['overdue_count']} overdue book(s). ";
$message .= "Total fine: " . number_format($member['total_fine']) . " ကျပ်. ";
$message .= "Please return them as soon as possible to avoid additional fines.";
        
        $db->prepare("
            INSERT INTO notifications 
            (user_id, member_id, title, message, type, priority, link)
            VALUES (?, ?, 'Overdue Book Alert', ?, 'warning', 'high', ?)
        ")->execute([
            $member['user_id'],
            $member['member_id'],
            $message,
            '/views/borrow/my_borrowings.php'
        ]);
        
        $notified++;
        logMessage("  → Notified {$member['full_name']}: {$member['overdue_count']} overdue");
        
    } catch (Exception $e) {
        logMessage("  ❌ Notification error for user #{$member['user_id']}: " . $e->getMessage(), 'ERROR');
    }
}

logMessage("Notifications sent: $notified");

// ============================================
// STEP 4: Summary
// ============================================
logMessage("========================================");
logMessage("Fine Calculation Completed");
logMessage("Total processed: " . count($overdueList));
logMessage("Updated: $updated");
logMessage("New fines: $newFines");
logMessage("Notifications: $notified");
logMessage("Errors: $errors");
logMessage("========================================");

exit(0);