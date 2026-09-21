# 📚 Smart AI Library Management System

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Raspberry Pi](https://img.shields.io/badge/Raspberry%20Pi-Ready-A22846?logo=raspberry-pi&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green.svg)

A complete, production-ready **Library Management System** built with **Pure PHP 8+** and **MySQL/MariaDB**. Designed to run on **XAMPP (Windows)** for development and deploy to **Raspberry Pi** for production with **RFID card** and **Barcode scanner** integration.

---

## 📖 Table of Contents

- [Features](#-features)
- [Technology Stack](#-technology-stack)
- [System Architecture](#-system-architecture)
- [Installation](#-installation)
  - [Prerequisites](#prerequisites)
  - [XAMPP Setup (Windows)](#xampp-setup-windows)
  - [Database Setup](#database-setup)
  - [Configuration](#configuration)
  - [Raspberry Pi Deployment](#raspberry-pi-deployment)
- [Default Credentials](#-default-credentials)
- [Screenshots](#-screenshots)
  - [Admin / Librarian Views](#-admin--librarian-views)
  - [Student / Teacher Views](#-student--teacher-views)
- [RFID & Barcode Integration](#-rfid--barcode-integration)
- [API Documentation](#-api-documentation)
- [Folder Structure](#-folder-structure)
- [Troubleshooting](#-troubleshooting)
- [Testing](#-testing)
- [Contributing](#-contributing)
- [License](#-license)
- [Author](#-author)
- [Acknowledgments](#-acknowledgments)
- [Support](#-support)
- [Roadmap](#-roadmap)

---

## ✨ Features

### 👥 User Management
- Multi-role system: **Super Admin**, **Admin**, **Librarian**, **Teacher**, **Student**, **Guest**
- Role-based access control (RBAC)
- Session-based authentication with "Remember Me"
- Password reset via email
- Profile management with photo upload
- RFID card assignment per member

### 📚 Book Management
- Full CRUD operations
- **ISBN**, **Barcode**, **Call Number**, **Accession Number** support
- Cover image upload
- Multi-copy management (`book_copies` table)
- Category, Author, Publisher, Shelf organization
- CSV **Import/Export**
- Advanced search with FULLTEXT index
- Real-time copy availability tracking

### 🔄 Borrowing System
- Issue, Return, Renew operations
- **Auto fine calculation** (grace period support)
- Daily cron job for overdue tracking
- **Barcode scanner** support (USB HID)
- **RFID card** support (member identification)
- Overdue alerts & notifications
- Borrow history per member/book

### 🤖 AI Features (Planned/Extensible)
- Book recommendations (`ai_recommendations` table)
- Overdue risk prediction (`ai_predictions` table)
- Popular book analytics
- Member activity insights

### 📊 Dashboard & Reports
- Real-time statistics with Chart.js
- Daily/Weekly/Monthly activity reports
- Export to **CSV**, **PDF**, **Excel**
- Activity logs with severity levels
- Backup logs tracking

### 🔒 Security
- PDO prepared statements (SQL injection prevention)
- CSRF token validation
- XSS prevention via `htmlspecialchars()`
- Password hashing with `password_hash()` (bcrypt)
- Login attempt tracking & account lockout
- Session hijacking prevention

### 🌐 API
- RESTful API endpoints
- JSON responses
- CORS support
- Device authentication for Raspberry Pi (`X-API-Key`)

---

## 🛠 Technology Stack

| Layer | Technology |
|-------|-----------|
| **Backend** | PHP 8.0+ (Pure PHP, No Framework) |
| **Database** | MySQL 8.0+ / MariaDB 10.5+ |
| **Frontend** | HTML5, CSS3, Bootstrap 5.3 |
| **JavaScript** | Vanilla JS, jQuery 3.7, AJAX |
| **Libraries** | Chart.js, DataTables, SweetAlert2, FontAwesome |
| **Server (Dev)** | XAMPP (Apache + MySQL + PHP) |
| **Server (Prod)** | Raspberry Pi 4 + Apache/Nginx + MariaDB |
| **Hardware** | MFRC522 RFID Reader, USB Barcode Scanner |
| **Architecture** | MVC-like (Model-View-Controller) |

---

## 🏗 System Architecture



---

## 🚀 Installation

### Prerequisites

| Software | Version | Purpose |
|----------|---------|---------|
| XAMPP | 8.2+ | Local development (Apache + MySQL + PHP) |
| PHP | 8.0+ | Backend runtime |
| MySQL/MariaDB | 8.0+ / 10.5+ | Database |
| Composer | (Optional) | PHP dependency management |
| Git | Latest | Version control |

---

### XAMPP Setup (Windows)

#### 1. Install XAMPP

Download from [https://www.apachefriends.org/](https://www.apachefriends.org/) and install to `C:\xampp\`.

#### 2. Clone the Project

```bash
cd C:\xampp\htdocs
git clone https://github.com/yourusername/smart-library-system.git
cd smart-library-system


Or download ZIP and extract to C:\xampp\htdocs\smart-library-system\.

3. Start XAMPP Services
Open XAMPP Control Panel and start:

✅ Apache

✅ MySQL

Note: If port 3306 is busy, MySQL may run on 3307. Update config/database.php accordingly.

4. Create Upload Directories


mkdir uploads\books
mkdir uploads\profiles
mkdir logs


5. Set Folder Permissions (Linux/Raspberry Pi only)


sudo chown -R www-data:www-data /var/www/smart-library-system
sudo chmod -R 755 /var/www/smart-library-system
sudo chmod -R 775 /var/www/smart-library-system/uploads
sudo chmod -R 775 /var/www/smart-library-system/logs

Database Setup
1. Open MySQL Shell


# Windows
cd C:\xampp\mysql\bin
mysql -u root -p

# Linux / Raspberry Pi
sudo mysql -u root -p

2. Create Database


CREATE DATABASE IF NOT EXISTS smart_library 
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE smart_library;


3. Import Schema


# Windows
cd C:\xampp\htdocs\smart-library-system
C:\xampp\mysql\bin\mysql -u root -p smart_library < database\schema.sql
C:\xampp\mysql\bin\mysql -u root -p smart_library < database\sample_data.sql
C:\xampp\mysql\bin\mysql -u root -p smart_library < database\schema1.sql

# Linux / Raspberry Pi
mysql -u root -p smart_library < database/schema.sql
mysql -u root -p smart_library < database/sample_data.sql
mysql -u root -p smart_library < database/schema1.sql


4. Verify Installation


USE smart_library;

SELECT 'Categories:' AS '', COUNT(*) AS total FROM categories;
SELECT 'Authors:' AS '', COUNT(*) AS total FROM authors;
SELECT 'Publishers:' AS '', COUNT(*) AS total FROM publishers;
SELECT 'Shelves:' AS '', COUNT(*) AS total FROM shelves;
SELECT 'Books:' AS '', COUNT(*) AS total FROM books;
SELECT 'Book Copies:' AS '', COUNT(*) AS total FROM book_copies;
SELECT 'Users:' AS '', COUNT(*) AS total FROM users;
SELECT 'Members:' AS '', COUNT(*) AS total FROM members;


Expected output:


+----------------+-------+
| Categories:    |     6 |
| Authors:       |     5 |
| Publishers:    |     5 |
| Shelves:       |     5 |
| Books:         |     6 |
| Book Copies:   |    23 |
| Users:         |     4 |
| Members:       |     4 |
+----------------+-------+


5. Reset Passwords (Optional)
All sample users use password Password123 (hash below):


UPDATE smart_library.users 
SET password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE role IN ('admin', 'librarian', 'student', 'teacher');


Configuration
1. Database Configuration
Edit config/database.php:


$this->config = [
    'host' => 'localhost:3307',      // Change port if needed (3306 or 3307)
    'database' => 'smart_library',
    'username' => 'root',
    'password' => '',                 // Add password if set
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];


2. Application Configuration
Edit config/config.php:


// Change project path if not using default
$projectPath = '/smart-library-system';

// Change timezone
date_default_timezone_set('Asia/Yangon');


3. Create Required Directories


mkdir logs
touch logs/error.log

Raspberry Pi Deployment
1. Install LAMP Stack


sudo apt update
sudo apt install apache2 mariadb-server php php-mysql php-mbstring php-curl php-gd php-xml php-zip git -y
sudo systemctl enable --now apache2 mariadb

2. Configure PHP


upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 300
memory_limit = 256M
date.timezone = Asia/Yangon


3. Clone Project
cd /var/www/html
sudo git clone https://github.com/yourusername/smart-library-system.git
sudo chown -R www-data:www-data smart-library-system
sudo chmod -R 755 smart-library-system

4. Setup Database

sudo mysql -u root -p

CREATE DATABASE smart_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'library'@'localhost' IDENTIFIED BY 'StrongPassword123!';
GRANT ALL PRIVILEGES ON smart_library.* TO 'library'@'localhost';
FLUSH PRIVILEGES;
EXIT;


sudo mysql -u library -p smart_library < /var/www/html/smart-library-system/database/schema.sql
sudo mysql -u library -p smart_library < /var/www/html/smart-library-system/database/sample_data.sql


5. Setup Cron Job for Fine Calculation


sudo crontab -e

Add:
0 1 * * * /usr/bin/php /var/www/html/smart-library-system/cron/calculate_fines.php >> /var/log/library-fines.log 2>&1

Or use systemd timer (recommended):
sudo nano /etc/systemd/system/library-fines.service

[Unit]
Description=Smart Library Fine Calculator
After=network.target mariadb.service

[Service]
Type=oneshot
ExecStart=/usr/bin/php /var/www/html/smart-library-system/cron/calculate_fines.php
User=www-data
StandardOutput=append:/var/log/library-fines.log
StandardError=append:/var/log/library-fines.log


sudo nano /etc/systemd/system/library-fines.timer


[Unit]
Description=Run library fine calculator daily

[Timer]
OnCalendar=*-*-* 01:00:00
Persistent=true

[Install]
WantedBy=timers.target


sudo systemctl daemon-reload
sudo systemctl enable --now library-fines.timer
sudo systemctl list-timers --all | grep library


6. Setup RFID Reader Service


sudo apt install python3-pip python3-dev -y
pip3 install mfrc522 requests RPi.GPIO

sudo mkdir -p /opt/rfid-reader
sudo cp /var/www/html/smart-library-system/rfid-reader/reader.py /opt/rfid-reader/reader.py
sudo chmod +x /opt/rfid-reader/reader.py


Create service:


sudo nano /etc/systemd/system/rfid-reader.service


[Unit]
Description=Smart Library RFID Reader
After=network.target

[Service]
Type=simple
User=pi
WorkingDirectory=/opt/rfid-reader
ExecStart=/usr/bin/python3 /opt/rfid-reader/reader.py
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target


sudo systemctl daemon-reload
sudo systemctl enable --now rfid-reader.service
sudo systemctl status rfid-reader.service


7. Enable SPI for RFID


sudo raspi-config
# Interface Options → SPI → Enable
sudo reboot


8. Configure Firewall
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 22/tcp
sudo ufw enable


9. Access from Network
hostname -I
# Example output: 192.168.1.100


Access from any device on Wi-Fi:
http://192.168.1.100/smart-library-system/

```

#🎓 Student / Teacher Views

🔐 Admin / Librarian Views
1. Login Page
https://docs/screenshots/01-admin_login.png
Multi-role login with "Remember Me" option

2. Dashboard
https://docs/screenshots/02-admin-dashboard.png
Real-time statistics: total books, members, active borrowings, overdue count

3. Book Management
https://docs/screenshots/03-book-management.png
Book list with ISBN, barcode, category, availability. CRUD operations.

3.1 Add / Edit Book
https://docs/screenshots/03a-add-book.png
Book form with cover upload, ISBN, copies, author/publisher/shelf selection

4. Borrowing Management
https://docs/screenshots/04-borrowing-management.png
All borrowings with filters, status badges, overdue highlighting

4.1 Issue Book (Barcode + RFID)
https://docs/screenshots/04a-issue-book.png
Scan RFID for member, scan barcode for book, select copy, auto-calculate due date

4.2 Return Book (Barcode Scanner)
https://docs/screenshots/04b-return-book.png
Barcode scanner auto-fills return record, calculates fine automatically

5. Member List
https://docs/screenshots/05-member-list.png
Members with membership type, RFID card, borrow status, fines

6. Register New Member
https://docs/screenshots/06-register-member.png
Register form with role-specific fields (student vs teacher), RFID card assignment

7. Reports
https://docs/screenshots/07-reports.png
Charts, statistics, export to CSV/PDF/Excel

8. Settings
https://docs/screenshots/08-settings.png
Library name, email, phone, fine per day, borrow limits, SMTP, RFID API key

9. Wi-Fi Login (Mobile)
https://docs/screenshots/09-student-login-wifi.png
Access via Wi-Fi: http://192.168.1.100/smart-library-system/views/auth/login.php

10. My Profile
https://docs/screenshots/10-my-profile.png
View/edit profile, upload photo, change password (RFID locked to librarian only)

11. My Borrowings
https://docs/screenshots/11-my-borrowings.png
Currently borrowed books with due dates, days left, overdue warnings

12. Book Search
https://docs/screenshots/12-book-search.png
Search by title, ISBN, author, category. Real-time availability.

13. Book Details
https://docs/screenshots/13-book-details.png
Full book info: cover, description, availability, similar books



MIT License

Copyright (c) 2026 Smart Library System

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.