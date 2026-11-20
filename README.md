# Smart AI Library Management System

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Raspberry Pi](https://img.shields.io/badge/Raspberry%20Pi-Ready-A22846?logo=raspberry-pi&logoColor=white)

**Digital Library Management System** built with **Pure PHP 8+** and **MySQL/MariaDB**. Designed to run on **XAMPP (Windows)** for development and deploy to **Raspberry Pi** for production with **RFID card** and **Barcode scanner** integration.


## Features

### User Management
- Multi-role system: **SuperAdmin**, **Admin**, **Librarian**, **Teacher**, **Student**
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

## Role Permissions
|   | Feature | Super Admin | Admin | Librarian |
|---|---------|:-----------:|:-----:|:---------:|
| 1 |  **User Management** | Access | Access | Not-Access |
| 2 |  **Delete Member** | Access | Access | Not-Access |
| 3 |  **Settings Management** | Access | Access | Not-Access |
| 4 |  **Book Adding** | Access | Access | Access |
| 5 |  **Create Super Admin** | Access | Not-Access | Not-Access |
| 6 |  **Delete Super Admin** | Access | Not-Access | Not-Access |


## Raspberry Pi (Hardware) Setup
# Update
sudo apt update && sudo apt upgrade -y

# Install LAMP Stack
sudo apt install apache2 mariadb-server php php-mysql php-mbstring php-curl php-gd php-xml php-zip -y

# Install phpMyAdmin
sudo apt install phpmyadmin -y

# Install PHP Extensions
sudo apt install php-intl php-bcmath php-json -y

## Directory Structure
# Web root
sudo mkdir -p /var/www/html/smart-library-system
sudo chown -R pi:www-data /var/www/html/smart-library-system
sudo chmod -R 755 /var/www/html/smart-library-system

# Uploads
mkdir -p /var/www/html/smart-library-system/uploads/{books,profiles}
mkdir -p /var/www/html/smart-library-system/logs
mkdir -p /var/www/html/smart-library-system/backups
chmod -R 775 /var/www/html/smart-library-system/uploads
chmod -R 775 /var/www/html/smart-library-system/logs
chmod -R 775 /var/www/html/smart-library-system/backups


## Pi WIFI Hotspot Setup

# Install NetworkManager
sudo apt install network-manager -y

# Create Hotspot
### method -1
sudo nmcli device wifi hotspot \
    ssid "LibraryWiFi" \
    password "library1234" \
    ifname wlan0

# Auto-start on boot
sudo nmcli connection modify Hotspot connection.autoconnect yes

### method - 2
# Install
sudo apt install hostapd dnsmasq -y

# Configure /etc/hostapd/hostapd.conf
interface=wlan0
driver=nl80211
ssid=LibraryWiFi
hw_mode=g
channel=7
wmm_enabled=0
macaddr_acl=0
auth_algs=1
ignore_broadcast_ssid=0
wpa=2
wpa_passphrase=library1234
wpa_key_mgmt=WPA-PSK
wpa_pairwise=TKIP
rsn_pairwise=CCMP

# Enable
sudo systemctl unmask hostapd
sudo systemctl enable hostapd
sudo systemctl start hostapd


# /etc/dhcpcd.conf
interface wlan0
static ip_address=192.168.4.1/24
static routers=192.168.4.1
static domain_name_servers=8.8.8.8 1.1.1.1


## Auto open page
# Install
sudo apt install nodogsplash -y

# Configure /etc/nodogsplash/nodogsplash.conf
GatewayInterface wlan0
GatewayName LibraryWiFi
RedirectURL http://192.168.4.1/views/auth/login.php


## RFID Reader Setup
# From development machine
https://www.tp-rfid.com/product/rfid-reader-r10d/
https://www.sycreader.com/wp-content/uploads/2022/04/R1093-IC-USB-Reader.pdf
scp -r smart-library-system/* pi@192.168.4.1:/var/www/html/smart-library-system/

# Or Git
cd /var/www/html/smart-library-system
git clone https://github.com/your-username/smart-library-system.git .


## Apache config
# Enable modules
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2enmod deflate
sudo a2enmod expires

# Restart
sudo systemctl restart apache2


## Database Setup
# MySQL login
sudo mysql -u root

# Create DB
CREATE DATABASE smart_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'library'@'localhost' IDENTIFIED BY 'strong-password';
GRANT ALL ON smart_library.* TO 'library'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import
mysql -u library -p smart_library < /path/to/database/schema.sql

# MySQL Tuning
/etc/mysql/mariadb.conf.d/50-server.cnf
[mysqld]
innodb_buffer_pool_size = 256M
innodb_log_file_size = 64M
max_connections = 50
query_cache_size = 16M
query_cache_type = 1
tmp_table_size = 32M
max_heap_table_size = 32M

# PHP Tuning
/etc/php/8.2/apache2/php.ini
memory_limit = 256M
max_execution_time = 60
upload_max_filesize = 10M
post_max_size = 12M
opcache.enable = 1
opcache.memory_consumption = 64


## Apache Tuning
/etc/apache2/mods-available/mpm_prefork.conf
<IfModule mpm_prefork_module>
    StartServers             2
    MinSpareServers          2
    MaxSpareServers          5
    MaxRequestWorkers        20
    MaxConnectionsPerChild   500
</IfModule>





## License

This project is developed for educational and research purposes only.
All Rights Reserved.

The source code, documentation, design, and related materials များကို လေ့လာရန်အတွက် ကြည့်ရှုခွင့်ရှိသည်။
မည်သည့်အပိုင်းကိုမျှ မိတ္တူကူးခြင်း၊ ပြင်ဆင်ခြင်း၊ ပြန်လည်ဖြန့်ချိခြင်း၊ ထုတ်ဝေခြင်း သို့မဟုတ် စီးပွားဖြစ်အသုံးပြုခြင်း မပြုရ။ ခွင့်ပြုချက်မရှိဘဲ အသုံးပြုပါက တားမြစ်သည်။