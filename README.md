# Smart AI Library Management System

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Raspberry Pi](https://img.shields.io/badge/Raspberry%20Pi-Ready-A22846?logo=raspberry-pi&logoColor=white)

**Library Management System** built with **Pure PHP 8+** and **MySQL/MariaDB**. Designed to run on **XAMPP (Windows)** for development and deploy to **Raspberry Pi** for production with **RFID card** and **Barcode scanner** integration.


## Features

### User Management
- Multi-role system: **Admin/Librarian**, **Teacher**, **Student**
- Password reset via self
- Profile management with photo upload
- RFID card assignment per member

### Book Management
- Full CRUD operations
- **ISBN**, **Barcode**, **Call Number** support
- Cover image upload
- Multi-copy management (`book_copies` table)
- Category, Author, Publisher
- CSV **Import/Export**
- Search with FULLTEXT index
- Real-time copy availability tracking

### Borrowing System
- Issue, Return, Renew operations
- **Auto fine calculation**
- Overdue tracking
- **Barcode scanner** support (USB HID)
- **RFID card** support (member identification)
- Overdue alerts & notifications
- Borrow history per member/book

### Dashboard & Reports
- Real-time statistics Chart
- Activity reports
- Export to **CSV**
- Activity logs with severity levels

### Security
- CSRF token validation
- XSS prevention via `htmlspecialchars()`
- Password hashing with `password_hash()`
- Login attempt tracking & account lockout
- Session hijacking prevention

### API
- RESTful API endpoints
- JSON responses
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

---

## System Architecture
![System Architecture](screenshots/system_architecture.png)


### Setup RFID Reader Service
```bash
sudo apt install python3-pip python3-dev -y
```

```bash
pip3 install mfrc522 requests RPi.GPIO
```

```bash
sudo mkdir -p /opt/rfid-reader
```

```bash
sudo cp /var/www/html/smart-library-system/rfid-reader/reader.py /opt/rfid-reader/reader.py
```

```bash
sudo chmod +x /opt/rfid-reader/reader.py
```

## Create service:
```bash
sudo nano /etc/systemd/system/rfid-reader.service
```

```bash
[Unit]
Description=Smart Library RFID Reader
After=network.target
```

```bash
[Service]
Type=simple
User=pi
WorkingDirectory=/opt/rfid-reader
ExecStart=/usr/bin/python3 /opt/rfid-reader/reader.py
Restart=always
RestartSec=5
```

```bash
[Install]
WantedBy=multi-user.target
```


```bash
sudo systemctl daemon-reload
```

```bash
sudo systemctl enable --now rfid-reader.service
```

```bash
sudo systemctl status rfid-reader.service
```

## Enable SPI for RFID
```bash
sudo raspi-config
```
# Interface Options → SPI → Enable
```bash
sudo reboot
```

## Access from Network
```bash
hostname -I
# Example output: 192.168.1.100
```

## Admin/Librarinan Views

### Admin Login
![Admin Views](screenshots/01-admin_login.PNG)

### Admin Dashboard
![Admin Dashboard](screenshots/02-admin_dashboard.png)

### Book Management
![Book Management](screenshots/03-admin_books.png)

### Add/Edit Book
![Add Book](screenshots/04-add_book.png)

### Import Book
![Import Book](screenshots/05-import_books.png)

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

## Role permissions
#	Feature	                        SuperAdmin	        Admin	    Librarian
1	User Manage                 	    ✅	            ❌	        ❌
2	Delete Member               	    ✅	            ✅	        ❌
3	Settings Manage                 	✅	            ✅	        ❌
4	Book Adding             	        ✅	            ✅	        ✅
5	Create SuperAdmin	                ✅	            ❌	        ❌
6	Delete Super Admin	                ✅	            ❌	        ❌


## License

This project is developed for educational and research purposes only.
All Rights Reserved.

The source code, documentation, design, and related materials များကို လေ့လာရန်အတွက် ကြည့်ရှုခွင့်ရှိသည်။
မည်သည့်အပိုင်းကိုမျှ မိတ္တူကူးခြင်း၊ ပြင်ဆင်ခြင်း၊ ပြန်လည်ဖြန့်ချိခြင်း၊ ထုတ်ဝေခြင်း သို့မဟုတ် စီးပွားဖြစ်အသုံးပြုခြင်း မပြုရ။ ခွင့်ပြုချက်မရှိဘဲ အသုံးပြုပါက တားမြစ်သည်။