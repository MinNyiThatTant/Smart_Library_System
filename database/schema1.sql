-- ============================================
-- COMPLETE USER DATA - RUN AFTER SCHEMA
-- ============================================

USE smart_library;

-- Disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- Clear existing users (if any) - Comment this out if you want to keep super admin
-- DELETE FROM members;
-- DELETE FROM users WHERE role != 'super_admin';

-- Insert Admin
INSERT IGNORE INTO users (username, email, password_hash, full_name, role, department, is_active) 
VALUES ('admin', 'admin@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'admin', 'Administration', 1);

-- Insert Librarian
INSERT IGNORE INTO users (username, email, password_hash, full_name, role, department, is_active) 
VALUES ('librarian', 'librarian@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Librarian User', 'librarian', 'Library', 1);

-- Insert Teachers
INSERT IGNORE INTO users (username, email, password_hash, full_name, role, department, is_active) 
VALUES 
('teacher1', 'teacher1@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Smith', 'teacher', 'Science', 1),
('teacher2', 'teacher2@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mary Johnson', 'teacher', 'Mathematics', 1),
('teacher3', 'teacher3@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David Williams', 'teacher', 'English', 1);

-- Insert Students
INSERT IGNORE INTO users (username, email, password_hash, full_name, role, department, major, student_id, is_active) 
VALUES 
('student1', 'student1@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice Wonderland', 'student', 'Science', 'Computer Science', 'STU001', 1),
('student2', 'student2@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bob Builder', 'student', 'Science', 'Engineering', 'STU002', 1),
('student3', 'student3@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Charlie Brown', 'student', 'Arts', 'Literature', 'STU003', 1),
('student4', 'student4@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Diana Prince', 'student', 'Science', 'Biology', 'STU004', 1),
('student5', 'student5@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Edward Norton', 'student', 'Business', 'Economics', 'STU005', 1);

-- Insert Members for all users
INSERT IGNORE INTO members (user_id, membership_number, membership_type, join_date, expiry_date, borrow_limit, is_verified)
SELECT 
    u.id,
    CONCAT('MEM', LPAD(@rownum := @rownum + 1, 6, '0')) as membership_number,
    CASE 
        WHEN u.role = 'teacher' THEN 'teacher'
        WHEN u.role = 'student' THEN 'student'
        WHEN u.role IN ('librarian', 'admin') THEN 'staff'
        ELSE 'student'
    END as membership_type,
    CURDATE() as join_date,
    DATE_ADD(CURDATE(), INTERVAL 1 YEAR) as expiry_date,
    CASE 
        WHEN u.role = 'teacher' THEN 10
        WHEN u.role = 'student' THEN 5
        WHEN u.role IN ('librarian', 'admin') THEN 10
        ELSE 5
    END as borrow_limit,
    1 as is_verified
FROM users u
CROSS JOIN (SELECT @rownum := (SELECT COALESCE(MAX(id), 0) FROM members)) r
LEFT JOIN members m ON u.id = m.user_id
WHERE m.id IS NULL AND u.role IN ('admin', 'librarian', 'teacher', 'student');

-- Enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- SHOW RESULTS
-- ============================================

SELECT '========================================' AS '';
SELECT 'USERS LIST' AS '';
SELECT '========================================' AS '';
SELECT id, username, full_name, role, department, major, student_id FROM users ORDER BY role, username;

SELECT '========================================' AS '';
SELECT 'MEMBERS LIST' AS '';
SELECT '========================================' AS '';
SELECT u.username, u.full_name, u.role, m.membership_number, m.membership_type, m.borrow_limit 
FROM users u
INNER JOIN members m ON u.id = m.user_id
ORDER BY u.role, u.username;

SELECT '========================================' AS '';
SELECT 'LOGIN CREDENTIALS' AS '';
SELECT '========================================' AS '';
SELECT 'Super Admin: superadmin / SuperAdmin@2024' AS 'Login Credential';
SELECT 'Admin: admin / admin123' AS 'Login Credential';
SELECT 'Librarian: librarian / admin123' AS 'Login Credential';
SELECT 'Teachers: teacher1, teacher2, teacher3 / admin123' AS 'Login Credential';
SELECT 'Students: student1 - student5 / admin123' AS 'Login Credential';
SELECT '========================================' AS '';



-- Add borrow_number column if missing
ALTER TABLE borrowings ADD COLUMN IF NOT EXISTS borrow_number VARCHAR(20) UNIQUE;

-- Add condition_rating to book_copies if missing
ALTER TABLE book_copies ADD COLUMN IF NOT EXISTS condition_rating INT DEFAULT 5;

-- Add emergency contact fields to members
ALTER TABLE members ADD COLUMN IF NOT EXISTS emergency_contact VARCHAR(100);
ALTER TABLE members ADD COLUMN IF NOT EXISTS emergency_phone VARCHAR(20);

-- Add academic_year, class_year, roll_number to users for students
ALTER TABLE users ADD COLUMN IF NOT EXISTS academic_year VARCHAR(20);
ALTER TABLE users ADD COLUMN IF NOT EXISTS class_year VARCHAR(50);
ALTER TABLE users ADD COLUMN IF NOT EXISTS roll_number VARCHAR(50);
ALTER TABLE users ADD COLUMN IF NOT EXISTS position VARCHAR(50);
ALTER TABLE users ADD COLUMN IF NOT EXISTS staff_id VARCHAR(20);
ALTER TABLE users ADD COLUMN IF NOT EXISTS started_date DATE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS gender VARCHAR(10);
ALTER TABLE users ADD COLUMN IF NOT EXISTS dob DATE;


-- Add missing columns to users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS academic_year VARCHAR(20);
ALTER TABLE users ADD COLUMN IF NOT EXISTS class_year VARCHAR(50);
ALTER TABLE users ADD COLUMN IF NOT EXISTS roll_number VARCHAR(50);
ALTER TABLE users ADD COLUMN IF NOT EXISTS position VARCHAR(50);
ALTER TABLE users ADD COLUMN IF NOT EXISTS staff_id VARCHAR(20);
ALTER TABLE users ADD COLUMN IF NOT EXISTS started_date DATE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS gender VARCHAR(10);
ALTER TABLE users ADD COLUMN IF NOT EXISTS dob DATE;

-- Add borrow_number to borrowings
ALTER TABLE borrowings ADD COLUMN IF NOT EXISTS borrow_number VARCHAR(20) UNIQUE;

-- Add emergency contact to members
ALTER TABLE members ADD COLUMN IF NOT EXISTS emergency_contact VARCHAR(100);
ALTER TABLE members ADD COLUMN IF NOT EXISTS emergency_phone VARCHAR(20);

-- Add condition_rating to book_copies
ALTER TABLE book_copies ADD COLUMN IF NOT EXISTS condition_rating INT DEFAULT 5;




-- Insert Teacher Accounts
INSERT INTO users (username, email, password_hash, full_name, role, department, is_active) 
VALUES 
('teacher1', 'teacher1@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. John Smith', 'teacher', 'Science', 1),
('teacher2', 'teacher2@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Prof. Mary Johnson', 'teacher', 'Mathematics', 1),
('teacher3', 'teacher3@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. David Williams', 'teacher', 'English', 1);

-- Insert Student Accounts
INSERT INTO users (username, email, password_hash, full_name, role, department, major, student_id, is_active) 
VALUES 
('student1', 'student1@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice Wonderland', 'student', 'Science', 'Computer Science', 'STU001', 1),
('student2', 'student2@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bob Builder', 'student', 'Science', 'Engineering', 'STU002', 1),
('student3', 'student3@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Charlie Brown', 'student', 'Arts', 'Literature', 'STU003', 1);

-- Insert Members for Teachers
INSERT INTO members (user_id, membership_number, membership_type, join_date, expiry_date, borrow_limit, is_verified)
SELECT 
    u.id,
    CONCAT('MEM', LPAD(ROW_NUMBER() OVER (ORDER BY u.id) + 100, 6, '0')) as membership_number,
    'teacher' as membership_type,
    CURDATE() as join_date,
    DATE_ADD(CURDATE(), INTERVAL 1 YEAR) as expiry_date,
    10 as borrow_limit,
    1 as is_verified
FROM users u
WHERE u.role = 'teacher' AND NOT EXISTS (SELECT 1 FROM members m WHERE m.user_id = u.id);

-- Insert Members for Students
INSERT INTO members (user_id, membership_number, membership_type, join_date, expiry_date, borrow_limit, is_verified)
SELECT 
    u.id,
    CONCAT('MEM', LPAD(ROW_NUMBER() OVER (ORDER BY u.id) + 200, 6, '0')) as membership_number,
    'student' as membership_type,
    CURDATE() as join_date,
    DATE_ADD(CURDATE(), INTERVAL 1 YEAR) as expiry_date,
    5 as borrow_limit,
    1 as is_verified
FROM users u
WHERE u.role = 'student' AND NOT EXISTS (SELECT 1 FROM members m WHERE m.user_id = u.id);