Backend: PHP 8+ (Pure PHP, No Framework)
Database: MySQL/MariaDB
Frontend: HTML5, CSS3, Bootstrap 5, JavaScript (Vanilla)
AJAX: jQuery (for API calls)
Security: PDO, Prepared Statements, CSRF Tokens, Password Hashing
Architecture: MVC-like (Model-View-Controller pattern)

```bash
mkdir assets config controllers models views includes database api uploads logs vendor
mkdir assets\css assets\js assets\images
mkdir uploads\books uploads\profiles
mkdir views\auth views\dashboard views\books views\members views\borrow views\ai views\reports views\settings
```

Create db in xampp
name => smart_library

# Windows

```bash
cd C:\xampp\mysql\bin
mysql -u root -p

# Windows
cd C:\xampp\mysql\bin
mysql -u root -p
```

# Database create command

```bash
CREATE DATABASE IF NOT EXISTS smart_library 
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE smart_library;
```

```bash
Super Admin: 
  Username: superadmin
  Password: SuperAdmin@2026

Admin:
  Username: admin
  Password: Password123

Librarian:
  Username: librarian
  Password: Password123

Student:
  Username: student1
  Password: Password123
```

# add sample_data

```bash
mysql -u root -p smart_library < /path/to/sample_data.sql
```

# Smart AI Library Management System

A complete production-ready library management system with AI features.

## Features

- **User Management**: Multi-role system (Super Admin, Admin, Librarian, Teacher, Student)
- **Book Management**: Full CRUD with barcode, ISBN, and cover image support
- **Borrowing System**: Issue, return, renew with fine calculation
- **AI Features**: Book recommendations, predictions, and analytics
- **Dashboard**: Real-time statistics with charts
- **API**: RESTful API for external integrations
- **RFID Support**: Student card integration
- **Barcode System**: Generate and print barcodes
- **Reports**: Export to PDF, Excel, CSV
- **Security**: CSRF protection, XSS prevention, SQL injection prevention
- **Dark Mode**: Toggle between light and dark themes

## Technology Stack

- **Backend**: PHP 8+ (Pure PHP)
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, Bootstrap 5
- **JavaScript**: Vanilla JS, jQuery, AJAX
- **Libraries**: Chart.js, DataTables, SweetAlert2

## Installation

### Quick Installation

1. Clone or download the project to your web server
2. Import `database/schema.sql` to your MySQL database
3. Import `database/sample_data.sql` for sample data
4. Update `config/database.php` with your database credentials
5. Update `config/config.php` with your application URL
6. Access the application via browser

### Default Admin Credentials

- **Super Admin**: superadmin / SuperAdmin@2026
- **Admin**: admin / Password123
- **Librarian**: librarian / Password123
- **Student**: student1 / Password123

## Folder Structure
smart-library-system/
├── api/ # REST API endpoints
├── assets/ # CSS, JS, Images
├── config/ # Configuration files
├── controllers/ # Controllers
├── database/ # SQL schema and sample data
├── includes/ # Core includes
├── logs/ # Log files
├── models/ # Database models
├── uploads/ # File uploads
├── vendor/ # Third-party libraries
└── views/ # View templates


## API Documentation

Base URL: `http://localhost/smart-library-system/api/`

### Authentication Endpoints
- `POST /api/auth/login` - User login
- `POST /api/auth/logout` - User logout
- `POST /api/auth/register` - User registration
- `POST /api/auth/forgot-password` - Forgot password
- `POST /api/auth/reset-password` - Reset password

### Book Endpoints
- `GET /api/books` - Get all books
- `GET /api/books/{id}` - Get single book
- `POST /api/books` - Create book
- `PUT /api/books/{id}` - Update book
- `DELETE /api/books/{id}` - Delete book

### Borrowing Endpoints
- `GET /api/borrow` - Get all borrowings
- `GET /api/borrow/{id}` - Get single borrowing
- `POST /api/borrow` - Create borrowing
- `PUT /api/borrow/{id}` - Return book

### Recommendation Endpoints
- `GET /api/recommendations/{member_id}` - Get recommendations
- `POST /api/recommendations` - Generate recommendations

## License

MIT License


# Test URL
# Main application
http://localhost/smart-library-system/

# Login
http://localhost/smart-library-system/views/auth/login.php

# Dashboard (after login)
http://localhost/smart-library-system/views/dashboard/index.php

# Books
http://localhost/smart-library-system/views/books/index.php

# Borrowing
http://localhost/smart-library-system/views/borrow/index.php

# API Test
http://localhost/smart-library-system/api/books




# for all passwords
```bash
-- 1. First, check all users
SELECT id, username, full_name, role FROM smart_library.users;

-- 2. Update admin password to 'admin123'
UPDATE smart_library.users 
SET password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE username = 'admin';

-- 3. Update librarian password
UPDATE smart_library.users 
SET password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE username = 'librarian';

-- 4. Update all student passwords
UPDATE smart_library.users 
SET password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE role = 'student';

-- 5. Verify the update
SELECT username, password_hash FROM smart_library.users;
```


```bash
USE smart_library;

-- ============================================
-- INSERT CATEGORIES (Skip duplicates)
-- ============================================
INSERT IGNORE INTO categories (name, description) VALUES
('Fiction', 'Fictional books including novels, short stories, and poetry'),
('Non-Fiction', 'Factual books including biographies, history, and science'),
('Science', 'Scientific books covering physics, chemistry, biology, and more'),
('Technology', 'Books about computers, programming, and IT'),
('Mathematics', 'Mathematical books covering algebra, calculus, geometry, etc.'),
('History', 'Historical books about past events and civilizations');

-- ============================================
-- INSERT AUTHORS (Skip duplicates)
-- ============================================
INSERT IGNORE INTO authors (name, nationality) VALUES
('J.K. Rowling', 'British'),
('George R.R. Martin', 'American'),
('J.R.R. Tolkien', 'British'),
('Agatha Christie', 'British'),
('Stephen King', 'American');

-- ============================================
-- INSERT PUBLISHERS (Skip duplicates)
-- ============================================
INSERT IGNORE INTO publishers (name) VALUES
('Penguin Random House'),
('HarperCollins'),
('Simon & Schuster'),
('Hachette Livre'),
('Macmillan Publishers');

-- ============================================
-- INSERT SHELVES (Skip duplicates)
-- ============================================
INSERT IGNORE INTO shelves (name, location, rack_number) VALUES
('Fiction A', 'Floor 1, Section A', 'A-001'),
('Fiction B', 'Floor 1, Section B', 'A-002'),
('Non-Fiction A', 'Floor 2, Section A', 'B-001'),
('Science & Tech', 'Floor 3, Section A', 'C-001'),
('Mathematics', 'Floor 3, Section B', 'C-002');

-- ============================================
-- INSERT BOOKS (Skip duplicates)
-- ============================================
INSERT IGNORE INTO books (title, isbn, barcode, call_number, edition, language, pages, publication_year, description, category_id, author_id, publisher_id, shelf_id, total_copies, available_copies, price, status) VALUES
('Harry Potter and the Philosopher\'s Stone', '9780747532699', 'BAR000001', 'FIC-ROW-001', '1st', 'English', 223, 1997, 'The first novel in the Harry Potter series', 1, 1, 1, 1, 5, 5, 19.99, 'available'),
('Harry Potter and the Chamber of Secrets', '9780747538493', 'BAR000002', 'FIC-ROW-002', '1st', 'English', 251, 1998, 'The second novel in the Harry Potter series', 1, 1, 1, 1, 5, 5, 19.99, 'available'),
('A Game of Thrones', '9780553103540', 'BAR000003', 'FIC-MAR-001', '1st', 'English', 694, 1996, 'First novel in the A Song of Ice and Fire series', 1, 2, 2, 1, 3, 3, 29.99, 'available'),
('The Fellowship of the Ring', '9780261102354', 'BAR000004', 'FIC-TOL-001', '1st', 'English', 423, 1954, 'First volume of The Lord of the Rings', 1, 3, 3, 1, 4, 4, 24.99, 'available'),
('Murder on the Orient Express', '9780062693662', 'BAR000005', 'FIC-CHR-001', '1st', 'English', 256, 1934, 'A Hercule Poirot mystery', 1, 4, 2, 1, 3, 3, 15.99, 'available'),
('The Shining', '9780307743657', 'BAR000006', 'FIC-KIN-001', '1st', 'English', 447, 1977, 'Horror novel by Stephen King', 1, 5, 3, 1, 3, 3, 18.99, 'available');

-- ============================================
-- INSERT BOOK COPIES (Skip duplicates)
-- ============================================
INSERT IGNORE INTO book_copies (book_id, copy_number, barcode, rfid_tag, status, condition_rating, purchase_date, price)
SELECT 
    b.id,
    CONCAT('COPY-', LPAD(copy_num, 3, '0')) as copy_number,
    CONCAT('BAR', LPAD((b.id * 100 + copy_num), 7, '0')) as barcode,
    CONCAT('RFID', LPAD((b.id * 100 + copy_num), 10, '0')) as rfid_tag,
    'available' as status,
    5 as condition_rating,
    CURDATE() as purchase_date,
    b.price
FROM books b
CROSS JOIN (
    SELECT 1 as copy_num UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
) copies
WHERE copy_num <= b.total_copies
AND NOT EXISTS (
    SELECT 1 FROM book_copies bc WHERE bc.book_id = b.id AND bc.copy_number = CONCAT('COPY-', LPAD(copy_num, 3, '0'))
);

-- ============================================
-- VERIFY
-- ============================================
SELECT '========================================' as '';
SELECT 'DATA INSERTION COMPLETE' as 'STATUS';
SELECT '========================================' as '';

SELECT 'Categories:' as '';
SELECT COUNT(*) as total FROM categories;

SELECT 'Authors:' as '';
SELECT COUNT(*) as total FROM authors;

SELECT 'Publishers:' as '';
SELECT COUNT(*) as total FROM publishers;

SELECT 'Shelves:' as '';
SELECT COUNT(*) as total FROM shelves;

SELECT 'Books:' as '';
SELECT COUNT(*) as total FROM books;

SELECT 'Book Copies:' as '';
SELECT COUNT(*) as total FROM book_copies;
```




```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/sample_data.sql
mysql -u root -p < database/schema1.sql
```