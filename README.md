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
  Password: SuperAdmin@2024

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

- **Super Admin**: superadmin / SuperAdmin@2024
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
