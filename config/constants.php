<?php
/**
 * Application Constants
 */

// User Roles
define('ROLE_SUPER_ADMIN', 'super_admin');
define('ROLE_ADMIN', 'admin');
define('ROLE_LIBRARIAN', 'librarian');
define('ROLE_TEACHER', 'teacher');
define('ROLE_STUDENT', 'student');
define('ROLE_GUEST', 'guest');

// Permission Levels (higher number = more access)
define('PERMISSION_LEVEL', [
    ROLE_SUPER_ADMIN => 100,
    ROLE_ADMIN => 80,
    ROLE_LIBRARIAN => 60,
    ROLE_TEACHER => 40,
    ROLE_STUDENT => 20,
    ROLE_GUEST => 10,
]);

// Book Status
define('BOOK_STATUS_AVAILABLE', 'available');
define('BOOK_STATUS_BORROWED', 'borrowed');
define('BOOK_STATUS_RESERVED', 'reserved');
define('BOOK_STATUS_MAINTENANCE', 'maintenance');
define('BOOK_STATUS_LOST', 'lost');
define('BOOK_STATUS_DAMAGED', 'damaged');

// Borrowing Status
define('BORROW_STATUS_BORROWED', 'borrowed');
define('BORROW_STATUS_RETURNED', 'returned');
define('BORROW_STATUS_OVERDUE', 'overdue');
define('BORROW_STATUS_LOST', 'lost');
define('BORROW_STATUS_DAMAGED', 'damaged');
define('BORROW_STATUS_RENEWED', 'renewed');

// Fine Status
define('FINE_STATUS_PENDING', 'pending');
define('FINE_STATUS_PAID', 'paid');
define('FINE_STATUS_WAIVED', 'waived');

// Notification Types
define('NOTIFICATION_TYPE_INFO', 'info');
define('NOTIFICATION_TYPE_WARNING', 'warning');
define('NOTIFICATION_TYPE_SUCCESS', 'success');
define('NOTIFICATION_TYPE_ERROR', 'error');

// AI Recommendation Types
define('AI_RECOMMENDATION_COLLABORATIVE', 'collaborative');
define('AI_RECOMMENDATION_CONTENT_BASED', 'content_based');
define('AI_RECOMMENDATION_POPULAR', 'popular');
define('AI_RECOMMENDATION_RECENT', 'recent');
define('AI_RECOMMENDATION_FREQUENTLY_TOGETHER', 'frequently_together');
define('AI_RECOMMENDATION_COLD_START', 'cold_start');

// AI Prediction Types
define('AI_PREDICTION_OVERDUE_RISK', 'overdue_risk');
define('AI_PREDICTION_INACTIVE_RISK', 'inactive_risk');
define('AI_PREDICTION_DAMAGED_TREND', 'damaged_trend');
define('AI_PREDICTION_PURCHASE_RECOMMENDATION', 'purchase_recommendation');
define('AI_PREDICTION_INVENTORY_SHORTAGE', 'inventory_shortage');