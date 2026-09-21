# 📚 Smart AI Library Management System

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Raspberry Pi](https://img.shields.io/badge/Raspberry%20Pi-Ready-A22846?logo=raspberry-pi&logoColor=white)

**Library Management System** built with **Pure PHP 8+** and **MySQL/MariaDB**. Designed to run on **XAMPP (Windows)** for development and deploy to **Raspberry Pi** for production with **RFID card** and **Barcode scanner** integration.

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

## Features

### User Management
- Multi-role system: **Super Admin**, **Admin**, **Librarian**, **Teacher**, **Student**, **Guest**
- Role-based access control (RBAC)
- Session-based authentication with "Remember Me"
- Password reset via email
- Profile management with photo upload
- RFID card assignment per member

### Book Management
- Full CRUD operations
- **ISBN**, **Barcode**, **Call Number**, **Accession Number** support
- Cover image upload
- Multi-copy management (`book_copies` table)
- Category, Author, Publisher, Shelf organization
- CSV **Import/Export**
- Advanced search with FULLTEXT index
- Real-time copy availability tracking

### Borrowing System
- Issue, Return, Renew operations
- **Auto fine calculation** (grace period support)
- Daily cron job for overdue tracking
- **Barcode scanner** support (USB HID)
- **RFID card** support (member identification)
- Overdue alerts & notifications
- Borrow history per member/book

### AI Features (Planned/Extensible)
- Book recommendations (`ai_recommendations` table)
- Overdue risk prediction (`ai_predictions` table)
- Popular book analytics
- Member activity insights

### Dashboard & Reports
- Real-time statistics with Chart.js
- Daily/Weekly/Monthly activity reports
- Export to **CSV**, **PDF**, **Excel**
- Activity logs with severity levels
- Backup logs tracking

### Security
- PDO prepared statements (SQL injection prevention)
- CSRF token validation
- XSS prevention via `htmlspecialchars()`
- Password hashing with `password_hash()` (bcrypt)
- Login attempt tracking & account lockout
- Session hijacking prevention

### API
- RESTful API endpoints
- JSON responses
- CORS support
- Device authentication for Raspberry Pi (`X-API-Key`)

---

## Technology Stack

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

## System Architecture
![System Architecture](screenshots/system_architecture.pngpng)


### Setup RFID Reader Service
```bash
sudo apt install python3-pip python3-dev -y
pip3 install mfrc522 requests RPi.GPIO

sudo mkdir -p /opt/rfid-reader
sudo cp /var/www/html/smart-library-system/rfid-reader/reader.py /opt/rfid-reader/reader.py
sudo chmod +x /opt/rfid-reader/reader.py
```

## Create service:
```bash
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
```

## Enable SPI for RFID
```bash
sudo raspi-config
# Interface Options → SPI → Enable
sudo reboot
```

## Configure Firewall
```bash
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 22/tcp
sudo ufw enable
```

## Access from Network
```bash
hostname -I
# Example output: 192.168.1.100
```

### Admin/Librarinan Views

### Admin Login
![Admin Views](screenshots/01-admin_login.PNG)

### Admin Dashboard
![Admin Dashboard](screenshots/02-admin_dashboard.png)

### Book Management
![Book Management](screenshots/03-admin_books.png)

### Add/edit Book
![Add Book](screenshots/04-add_book.png)

### Borrowing Management
![Borrowing Management](screenshots/05-import_books.png)

### Issue Book
![Issue Book](screenshots/07-issue_book.png)

### Return Book
![Return Book](screenshots/08-return_book.png)

### Member Management
![Member Management](screenshots/09-member_management.png)

### Register Member
![Register Member](screenshots/10-register_member.png)

### User Dashboard
![User Dashboard](screenshots/01-teacher_dashboard.png)

### User Borrowing
![User Borrowing](screenshots/02-my_borrowing.png)

### User Profile
![User Profile](screenshots/03-my_profile.png)
---


## License

This project is developed for educational and research purposes only.
All Rights Reserved.

The source code, documentation, design, and related materials များကို လေ့လာရန်အတွက် ကြည့်ရှုခွင့်ရှိသည်။
မည်သည့်အပိုင်းကိုမျှ မိတ္တူကူးခြင်း၊ ပြင်ဆင်ခြင်း၊ ပြန်လည်ဖြန့်ချိခြင်း၊ ထုတ်ဝေခြင်း သို့မဟုတ် စီးပွားဖြစ်အသုံးပြုခြင်း မပြုရ။ ခွင့်ပြုချက်မရှိဘဲ အသုံးပြုပါက တားမြစ်သည်။