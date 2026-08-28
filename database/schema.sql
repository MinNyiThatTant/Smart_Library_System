-- ============================================
-- SMART AI LIBRARY MANAGEMENT SYSTEM
-- Complete Database Schema
-- MySQL 5.7+ / 8.0+ Compatible
-- ============================================

-- Drop database if exists and create fresh
DROP DATABASE IF EXISTS smart_library;
CREATE DATABASE smart_library 
    CHARACTER SET utf8 
    COLLATE utf8_general_ci;

USE smart_library;

-- ============================================
-- 1. USERS TABLE
-- ============================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'admin', 'librarian', 'teacher', 'student', 'guest') NOT NULL DEFAULT 'student',
    department VARCHAR(100),
    major VARCHAR(100),
    course VARCHAR(50),
    year_level INT,
    student_id VARCHAR(20),
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255),
    rfid_uid VARCHAR(50) UNIQUE,
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_username (username),
    INDEX idx_rfid (rfid_uid),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 2. MEMBERS TABLE
-- ============================================
CREATE TABLE members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    membership_number VARCHAR(50) UNIQUE NOT NULL,
    membership_type ENUM('student', 'teacher', 'staff', 'guest') NOT NULL DEFAULT 'student',
    join_date DATE NOT NULL,
    expiry_date DATE,
    borrow_limit INT DEFAULT 5,
    current_borrowed INT DEFAULT 0,
    total_borrowed INT DEFAULT 0,
    total_fines DECIMAL(10,2) DEFAULT 0.00,
    outstanding_fines DECIMAL(10,2) DEFAULT 0.00,
    is_verified BOOLEAN DEFAULT FALSE,
    rfid_card_number VARCHAR(50),
    emergency_contact VARCHAR(100),
    emergency_phone VARCHAR(20),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_membership (membership_number),
    INDEX idx_rfid (rfid_card_number),
    INDEX idx_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 3. CATEGORIES TABLE
-- ============================================
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    parent_id INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 4. AUTHORS TABLE
-- ============================================
CREATE TABLE authors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    biography TEXT,
    birth_date DATE,
    death_date DATE,
    nationality VARCHAR(50),
    website VARCHAR(255),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 5. PUBLISHERS TABLE
-- ============================================
CREATE TABLE publishers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    website VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 6. SHELVES TABLE
-- ============================================
CREATE TABLE shelves (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(255),
    rack_number VARCHAR(50),
    capacity INT DEFAULT 100,
    current_count INT DEFAULT 0,
    status ENUM('active', 'inactive', 'full') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_location (location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 7. BOOKS TABLE
-- ============================================
CREATE TABLE books (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    subtitle VARCHAR(255),
    isbn VARCHAR(20) UNIQUE,
    barcode VARCHAR(50) UNIQUE,
    call_number VARCHAR(50),
    edition VARCHAR(50),
    volume VARCHAR(50),
    language VARCHAR(50) DEFAULT 'English',
    pages INT,
    publication_year YEAR,
    description TEXT,
    cover_image VARCHAR(255),
    category_id INT,
    author_id INT,
    publisher_id INT,
    shelf_id INT,
    rack_number VARCHAR(50),
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    borrowed_copies INT DEFAULT 0,
    reserved_copies INT DEFAULT 0,
    damaged_copies INT DEFAULT 0,
    lost_copies INT DEFAULT 0,
    status ENUM('available', 'borrowed', 'reserved', 'maintenance', 'lost', 'damaged') DEFAULT 'available',
    accession_number VARCHAR(50) UNIQUE,
    price DECIMAL(10,2),
    purchase_date DATE,
    condition_rating INT DEFAULT 5,
    views_count INT DEFAULT 0,
    borrow_count INT DEFAULT 0,
    rating_avg DECIMAL(3,2) DEFAULT 0.00,
    is_reference BOOLEAN DEFAULT FALSE,
    is_rare BOOLEAN DEFAULT FALSE,
    keywords TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE SET NULL,
    FOREIGN KEY (publisher_id) REFERENCES publishers(id) ON DELETE SET NULL,
    FOREIGN KEY (shelf_id) REFERENCES shelves(id) ON DELETE SET NULL,
    INDEX idx_title (title),
    INDEX idx_isbn (isbn),
    INDEX idx_barcode (barcode),
    INDEX idx_status (status),
    INDEX idx_category (category_id),
    INDEX idx_author (author_id),
    FULLTEXT INDEX idx_search (title, subtitle, description, keywords)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 8. BOOK_COPIES TABLE
-- ============================================
CREATE TABLE book_copies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    book_id INT NOT NULL,
    copy_number VARCHAR(20) NOT NULL,
    barcode VARCHAR(50) UNIQUE,
    rfid_tag VARCHAR(50) UNIQUE,
    status ENUM('available', 'borrowed', 'reserved', 'damaged', 'lost', 'in_repair') DEFAULT 'available',
    condition_rating INT DEFAULT 5,
    purchase_date DATE,
    price DECIMAL(10,2),
    location VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_book (book_id),
    INDEX idx_barcode (barcode),
    INDEX idx_rfid (rfid_tag),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 9. BORROWINGS TABLE
-- ============================================
CREATE TABLE borrowings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    book_id INT NOT NULL,
    book_copy_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE,
    actual_return_date DATE,
    status ENUM('borrowed', 'returned', 'overdue', 'lost', 'damaged', 'renewed') DEFAULT 'borrowed',
    renewal_count INT DEFAULT 0,
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    is_paid BOOLEAN DEFAULT FALSE,
    issued_by INT,
    returned_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (book_copy_id) REFERENCES book_copies(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (returned_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_member (member_id),
    INDEX idx_book (book_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date),
    INDEX idx_borrow_date (borrow_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 10. RESERVATIONS TABLE
-- ============================================
CREATE TABLE reservations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    book_id INT NOT NULL,
    reserve_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    status ENUM('active', 'fulfilled', 'expired', 'cancelled') DEFAULT 'active',
    priority INT DEFAULT 0,
    notification_sent BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_member_book (member_id, book_id),
    INDEX idx_status (status),
    INDEX idx_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 11. FINES TABLE
-- ============================================
CREATE TABLE fines (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    borrowing_id INT,
    amount DECIMAL(10,2) NOT NULL,
    reason VARCHAR(255),
    status ENUM('pending', 'paid', 'waived') DEFAULT 'pending',
    paid_date DATE,
    paid_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE SET NULL,
    FOREIGN KEY (paid_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_member (member_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 12. NOTIFICATIONS TABLE
-- ============================================
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    member_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    is_read BOOLEAN DEFAULT FALSE,
    read_at DATETIME,
    sent_email BOOLEAN DEFAULT FALSE,
    sent_sms BOOLEAN DEFAULT FALSE,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 13. AI_RECOMMENDATIONS TABLE
-- ============================================
CREATE TABLE ai_recommendations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    book_id INT NOT NULL,
    score DECIMAL(5,4) NOT NULL,
    recommendation_type ENUM('collaborative', 'content_based', 'popular', 'recent', 'frequently_together', 'cold_start') NOT NULL,
    is_clicked BOOLEAN DEFAULT FALSE,
    is_borrowed BOOLEAN DEFAULT FALSE,
    generated_date DATE NOT NULL,
    expires_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_member (member_id),
    INDEX idx_type (recommendation_type),
    INDEX idx_generated (generated_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 14. AI_PREDICTIONS TABLE
-- ============================================
CREATE TABLE ai_predictions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    book_id INT,
    prediction_type ENUM('overdue_risk', 'inactive_risk', 'damaged_trend', 'purchase_recommendation', 'inventory_shortage') NOT NULL,
    confidence_score DECIMAL(5,4) NOT NULL,
    predicted_date DATE,
    actual_occurred BOOLEAN DEFAULT FALSE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_member (member_id),
    INDEX idx_type (prediction_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 15. ACTIVITY_LOGS TABLE
-- ============================================
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    request_method VARCHAR(10),
    request_url VARCHAR(255),
    status_code INT,
    severity ENUM('info', 'warning', 'error', 'critical') DEFAULT 'info',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at),
    INDEX idx_severity (severity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 16. SETTINGS TABLE
-- ============================================
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json', 'text') DEFAULT 'string',
    category VARCHAR(50) DEFAULT 'general',
    is_editable BOOLEAN DEFAULT TRUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 17. BACKUP_LOGS TABLE
-- ============================================
CREATE TABLE backup_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    backup_type ENUM('database', 'files', 'full') NOT NULL,
    filename VARCHAR(255) NOT NULL,
    filesize BIGINT,
    status ENUM('success', 'failed', 'running') DEFAULT 'running',
    error_message TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_type (backup_type),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 18. RFID_LOGS TABLE
-- ============================================
CREATE TABLE rfid_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    uid VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL,
    status VARCHAR(50),
    member_id INT,
    book_id INT,
    reader_ip VARCHAR(45),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE SET NULL,
    INDEX idx_uid (uid),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 19. LOGIN_ATTEMPTS TABLE (for security)
-- ============================================
CREATE TABLE login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45),
    attempt_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_ip (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 20. PASSWORD_RESETS TABLE
-- ============================================
CREATE TABLE password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- 21. REMEMBER_TOKENS TABLE
-- ============================================
CREATE TABLE remember_tokens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- ============================================
-- DEFAULT SETTINGS DATA
-- ============================================
INSERT INTO settings (setting_key, setting_value, setting_type, category, description) VALUES
('library_name', 'Smart Library System', 'string', 'general', 'Name of the library'),
('library_email', 'library@example.com', 'string', 'general', 'Library email address'),
('library_phone', '+1234567890', 'string', 'general', 'Library phone number'),
('library_address', '123 Library Street', 'text', 'general', 'Library physical address'),
('fine_per_day', '1.00', 'string', 'borrowing', 'Fine amount per day for overdue books'),
('max_borrow_days', '14', 'integer', 'borrowing', 'Maximum days allowed for borrowing'),
('max_borrow_limit', '5', 'integer', 'borrowing', 'Maximum books a member can borrow'),
('grace_period_days', '3', 'integer', 'borrowing', 'Grace period days before fine applies'),
('max_renewal_count', '2', 'integer', 'borrowing', 'Maximum number of times a book can be renewed'),
('smtp_host', 'smtp.gmail.com', 'string', 'email', 'SMTP server host'),
('smtp_port', '587', 'integer', 'email', 'SMTP server port'),
('smtp_username', '', 'string', 'email', 'SMTP username'),
('smtp_password', '', 'string', 'email', 'SMTP password'),
('smtp_encryption', 'tls', 'string', 'email', 'SMTP encryption type'),
('notification_email', 'notifications@example.com', 'string', 'email', 'Notification email address'),
('site_logo', '', 'string', 'appearance', 'Path to site logo'),
('site_favicon', '', 'string', 'appearance', 'Path to site favicon'),
('dark_mode_enabled', 'false', 'boolean', 'appearance', 'Enable dark mode by default'),
('maintenance_mode', 'false', 'boolean', 'system', 'Put system in maintenance mode'),
('debug_mode', 'false', 'boolean', 'system', 'Enable debug mode'),
('session_timeout', '3600', 'integer', 'security', 'Session timeout in seconds'),
('max_login_attempts', '5', 'integer', 'security', 'Maximum login attempts before lockout'),
('block_duration_minutes', '30', 'integer', 'security', 'Block duration after failed attempts');

-- ============================================
-- DEFAULT SUPER ADMIN
-- ============================================
-- Password: SuperAdmin@2026
-- Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO users (username, email, password_hash, full_name, role, is_active) VALUES
('superadmin', 'admin@smartlibrary.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'super_admin', TRUE);

-- Create member record for super admin
INSERT INTO members (user_id, membership_number, membership_type, join_date, borrow_limit, is_verified) VALUES
(1, 'MEM000001', 'staff', CURDATE(), 10, TRUE);

-- ============================================
-- ADDITIONAL INDEXES FOR PERFORMANCE
-- ============================================
CREATE INDEX idx_borrowings_member_status ON borrowings(member_id, status);
CREATE INDEX idx_borrowings_due_status ON borrowings(due_date, status);
CREATE INDEX idx_books_status_available ON books(status, available_copies);
CREATE INDEX idx_books_category_status ON books(category_id, status);
CREATE INDEX idx_members_status ON members(is_verified, membership_type);
CREATE INDEX idx_fines_member_status ON fines(member_id, status);

-- ============================================
-- VIEWS FOR COMMON QUERIES
-- ============================================

-- View: Current borrowed books with member info
CREATE OR REPLACE VIEW v_current_borrowings AS
SELECT 
    b.id AS borrow_id,
    b.borrow_date,
    b.due_date,
    b.status,
    m.membership_number,
    u.full_name AS member_name,
    u.email AS member_email,
    bk.title AS book_title,
    bk.isbn,
    bc.barcode AS copy_barcode,
    b.fine_amount,
    DATEDIFF(CURDATE(), b.due_date) AS days_overdue,
    CASE 
        WHEN b.due_date < CURDATE() AND b.status != 'returned' THEN TRUE 
        ELSE FALSE 
    END AS is_overdue
FROM borrowings b
INNER JOIN members m ON b.member_id = m.id
INNER JOIN users u ON m.user_id = u.id
INNER JOIN books bk ON b.book_id = bk.id
INNER JOIN book_copies bc ON b.book_copy_id = bc.id
WHERE b.status IN ('borrowed', 'overdue');

-- View: Member borrowing summary
CREATE OR REPLACE VIEW v_member_summary AS
SELECT 
    m.id AS member_id,
    u.full_name,
    u.email,
    m.membership_number,
    COUNT(DISTINCT b.id) AS total_borrowings,
    SUM(CASE WHEN b.status IN ('borrowed', 'overdue') THEN 1 ELSE 0 END) AS active_borrowings,
    SUM(CASE WHEN b.status = 'overdue' THEN 1 ELSE 0 END) AS overdue_count,
    SUM(f.amount) AS total_fines,
    SUM(CASE WHEN f.status = 'pending' THEN f.amount ELSE 0 END) AS pending_fines,
    MAX(b.borrow_date) AS last_borrow_date
FROM members m
INNER JOIN users u ON m.user_id = u.id
LEFT JOIN borrowings b ON m.id = b.member_id
LEFT JOIN fines f ON m.id = f.member_id
GROUP BY m.id, u.full_name, u.email, m.membership_number;

-- View: Book popularity
CREATE OR REPLACE VIEW v_book_popularity AS
SELECT 
    bk.id AS book_id,
    bk.title,
    bk.isbn,
    COUNT(b.id) AS total_borrow_count,
    SUM(CASE WHEN b.status IN ('borrowed', 'overdue') THEN 1 ELSE 0 END) AS current_borrow_count,
    bk.total_copies,
    bk.available_copies,
    bk.views_count,
    bk.rating_avg,
    (COUNT(b.id) * 1.0 / NULLIF(bk.total_copies, 0)) AS borrow_rate
FROM books bk
LEFT JOIN borrowings b ON bk.id = b.book_id
GROUP BY bk.id, bk.title, bk.isbn, bk.total_copies, bk.available_copies, bk.views_count, bk.rating_avg
ORDER BY total_borrow_count DESC;

-- View: Daily activity summary
CREATE OR REPLACE VIEW v_daily_activity AS
SELECT 
    DATE(created_at) AS activity_date,
    COUNT(*) AS total_activities,
    SUM(CASE WHEN action LIKE '%borrow%' THEN 1 ELSE 0 END) AS borrow_actions,
    SUM(CASE WHEN action LIKE '%return%' THEN 1 ELSE 0 END) AS return_actions,
    SUM(CASE WHEN action LIKE '%add%' THEN 1 ELSE 0 END) AS add_actions,
    SUM(CASE WHEN action LIKE '%update%' THEN 1 ELSE 0 END) AS update_actions,
    SUM(CASE WHEN action LIKE '%delete%' THEN 1 ELSE 0 END) AS delete_actions
FROM activity_logs
GROUP BY DATE(created_at)
ORDER BY activity_date DESC;

-- ============================================
-- SCHEMA COMPLETED SUCCESSFULLY
-- ============================================
SELECT '========================================' AS '';
SELECT 'DATABASE SCHEMA CREATED SUCCESSFULLY!' AS 'STATUS';
SELECT '========================================' AS '';
SELECT 'Tables created:' AS '';
SELECT table_name FROM information_schema.tables WHERE table_schema = 'smart_library' ORDER BY table_name;
SELECT '========================================' AS '';
SELECT 'Default admin credentials:' AS '';
SELECT 'Super Admin: superadmin / SuperAdmin@2024' AS 'Login';
SELECT '========================================' AS '';




-- check member data to borrow books
SELECT 
    id, 
    full_name, 
    is_active, 
    is_verified, 
    current_borrowed, 
    borrow_limit, 
    outstanding_fines, 
    expiry_date 
FROM users u
INNER JOIN members m ON u.id = m.user_id
WHERE u.id = (SELECT user_id FROM members WHERE membership_number = 'MEM000103');



SELECT * FROM book_copies WHERE book_id = 11 AND status = 'available';




-- ဒီ query ကို run ပြီး borrowings ကိုစစ်ပါ
SELECT 
    b.id,
    b.borrow_number,
    b.member_id,
    b.book_id,
    b.book_copy_id,
    b.status,
    b.borrow_date,
    b.due_date,
    m.membership_number,
    u.full_name as member_name,
    bk.title as book_title
FROM borrowings b
LEFT JOIN members m ON b.member_id = m.id
LEFT JOIN users u ON m.user_id = u.id
LEFT JOIN books bk ON b.book_id = bk.id
ORDER BY b.id DESC
LIMIT 10;


-- ဒီ query ကို run ပါ
SELECT 
    m.id as member_id,
    m.membership_number,
    m.user_id,
    u.id as user_id,
    u.full_name,
    u.username,
    u.email
FROM members m
INNER JOIN users u ON m.user_id = u.id
WHERE u.full_name LIKE '%ဆရာမ%' OR u.full_name LIKE '%teacher%';


-- ပထမဆုံး member_id 21 ရှိမရှိ စစ်ပါ
SELECT * FROM members WHERE id = 21;

-- မရှိရင် ဒီ query ကို run ပါ
INSERT INTO members (
    id, 
    user_id, 
    membership_number, 
    membership_type, 
    join_date, 
    expiry_date, 
    borrow_limit, 
    current_borrowed, 
    total_borrowed, 
    total_fines, 
    outstanding_fines, 
    is_verified, 
    rfid_card_number,
    created_at,
    updated_at
) VALUES (
    21,  -- member_id
    21,  -- user_id (ဒါက sdfsdf ရဲ့ user_id ပါ)
    'MEM000104',  -- membership_number (အသစ်ထုတ်ပါ)
    'student',  -- membership_type
    CURDATE(),  -- join_date
    DATE_ADD(CURDATE(), INTERVAL 1 YEAR),  -- expiry_date
    5,  -- borrow_limit
    5,  -- current_borrowed (အခု borrow 5 အုပ်ရှိတယ်)
    5,  -- total_borrowed
    0,  -- total_fines
    0,  -- outstanding_fines
    1,  -- is_verified
    NULL,  -- rfid_card_number
    NOW(),  -- created_at
    NOW()   -- updated_at
);








-- for setting table
-- Create settings table if not exists
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('string','integer','boolean','json','text') DEFAULT 'string',
  `category` varchar(50) DEFAULT 'general',
  `is_editable` tinyint(1) DEFAULT 1,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_key` (`setting_key`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- Insert default settings
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `category`, `description`) VALUES
('library_name', 'Digital Library System', 'string', 'general', 'Name of the library'),
('library_email', 'librarian@library.com', 'string', 'general', 'Library email address'),
('library_phone', '09123456789', 'string', 'general', 'Library phone number'),
('library_address', 'Library Room, Technological University.', 'text', 'general', 'Library physical address'),
('fine_per_day', '1.00', 'string', 'general', 'Fine amount per day for overdue books'),
('max_borrow_days', '13', 'integer', 'general', 'Maximum days allowed for borrowing'),
('max_borrow_limit', '5', 'integer', 'general', 'Maximum books a member can borrow'),
('grace_period_days', '3', 'integer', 'general', 'Grace period days before fine applies'),
('max_renewal_count', '2', 'integer', 'general', 'Maximum number of times a book can be renewed'),
('smtp_host', 'smtp.gmail.com', 'string', 'general', 'SMTP server host'),
('smtp_port', '587', 'integer', 'general', 'SMTP server port'),
('smtp_username', '', 'string', 'general', 'SMTP username'),
('smtp_password', '', 'string', 'general', 'SMTP password'),
('smtp_encryption', 'tls', 'string', 'general', 'SMTP encryption type'),
('notification_email', 'notifications@library.com', 'string', 'general', 'Notification email address'),
('site_logo', 'DLMS', 'string', 'general', 'Path to site logo'),
('site_favicon', '', 'string', 'general', 'Path to site favicon'),
('dark_mode_enabled', 'false', 'boolean', 'general', 'Enable dark mode by default'),
('maintenance_mode', 'false', 'boolean', 'general', 'Put system in maintenance mode'),
('debug_mode', 'false', 'boolean', 'general', 'Enable debug mode'),
('session_timeout', '3600', 'integer', 'general', 'Session timeout in seconds'),
('max_login_attempts', '10', 'integer', 'general', 'Maximum login attempts before lockout'),
('block_duration_minutes', '30', 'integer', 'general', 'Block duration after failed attempts')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);