<?php
/**
 * Application Constants
 * 
 * ⚠️ config.php က ဒီဖိုင်ကို require လုပ်တယ်
 * ဒါကြောင့် config.php ကို ပြန် require မလုပ်ပါနဲ့
 */

// =============================================
// CSRF Settings
// =============================================
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LENGTH', 32);

// =============================================
// User Roles
// =============================================
define('ROLE_SUPER_ADMIN', 'super_admin');
define('ROLE_ADMIN', 'admin');
define('ROLE_LIBRARIAN', 'librarian');
define('ROLE_TEACHER', 'teacher');
define('ROLE_STUDENT', 'student');
define('ROLE_GUEST', 'guest');

// =============================================
// Permission Levels (higher = more access)
// =============================================
define('PERMISSION_LEVEL', [
    ROLE_SUPER_ADMIN => 100,
    ROLE_ADMIN => 80,
    ROLE_LIBRARIAN => 60,
    ROLE_TEACHER => 30,
    ROLE_STUDENT => 20,
    ROLE_GUEST => 10,
]);

// =============================================
// ✅ ROLE_PERMISSIONS
// ✅ Super Admin — '*' = ALL permissions
// =============================================
define('ROLE_PERMISSIONS', [
    ROLE_SUPER_ADMIN => ['*'],   // ✅ All permissions (hasPermission() မှာ check)
    
    ROLE_ADMIN => [
        'view_all_books', 'add_book', 'edit_book', 'delete_book',
        'view_all_members', 'add_member', 'edit_member', 'delete_member',
        'view_all_borrowings', 'issue_book', 'return_book', 'renew_book',
        'view_reports', 'manage_settings'
    ],
    
    ROLE_LIBRARIAN => [
        'view_all_books', 'add_book', 'edit_book',
        'view_all_members', 'add_member', 'edit_member',
        'view_all_borrowings', 'issue_book', 'return_book', 'renew_book',
        'view_reports'
    ],
    
    ROLE_TEACHER => [
        'view_books',
        'view_my_borrowings',
        'view_my_profile',
        'edit_my_profile'
    ],
    
    ROLE_STUDENT => [
        'view_books',
        'view_my_borrowings',
        'view_my_profile',
        'edit_my_profile'
    ],
    
    ROLE_GUEST => [
        'view_books'
    ]
]);

// =============================================
// Book Status
// =============================================
define('BOOK_STATUS_AVAILABLE', 'available');
define('BOOK_STATUS_BORROWED', 'borrowed');
define('BOOK_STATUS_RESERVED', 'reserved');
define('BOOK_STATUS_MAINTENANCE', 'maintenance');
define('BOOK_STATUS_LOST', 'lost');
define('BOOK_STATUS_DAMAGED', 'damaged');

// =============================================
// Borrowing Status
// =============================================
define('BORROW_STATUS_BORROWED', 'borrowed');
define('BORROW_STATUS_RETURNED', 'returned');
define('BORROW_STATUS_OVERDUE', 'overdue');
define('BORROW_STATUS_LOST', 'lost');
define('BORROW_STATUS_DAMAGED', 'damaged');
define('BORROW_STATUS_RENEWED', 'renewed');

// =============================================
// Fine Status
// =============================================
define('FINE_STATUS_PENDING', 'pending');
define('FINE_STATUS_PAID', 'paid');
define('FINE_STATUS_WAIVED', 'waived');

// =============================================
// Notification Types
// =============================================
define('NOTIFICATION_TYPE_INFO', 'info');
define('NOTIFICATION_TYPE_WARNING', 'warning');
define('NOTIFICATION_TYPE_SUCCESS', 'success');
define('NOTIFICATION_TYPE_ERROR', 'error');

// =============================================
// Upload Settings
// =============================================
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'csv']);

// =============================================
// Pagination
// =============================================
define('ITEMS_PER_PAGE', 20);

// =============================================
// Currency Settings
// =============================================
define('CURRENCY_SYMBOL', 'ကျပ်');
define('CURRENCY_CODE', 'MMK');
define('CURRENCY_NAME', 'Myanmar Kyat');

// =============================================
// Default Passwords
// =============================================
define('DEFAULT_MEMBER_PASSWORD', '12345');
define('DEFAULT_STUDENT_PASSWORD', '12345');
define('DEFAULT_TEACHER_PASSWORD', '12345');