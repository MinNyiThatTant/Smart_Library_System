# Install system on Raspberry Pi

```bash
# 1. Apache2 install
sudo apt update
sudo apt install apache2 php php-mysql php-gd php-curl php-mbstring php-xml php-zip mariadb-server

# 2. Enable modules
sudo a2enmod rewrite
sudo a2enmod headers

# 3. Copy project
sudo cp -r smart-library-system /var/www/html/
sudo chown -R www-data:www-data /var/www/html/smart-library-system/

# 4. Virtual Host
sudo nano /etc/apache2/sites-available/smart-library.conf

# 5. Database
sudo mysql -u root -p < database/schema.sql
sudo mysql -u root -p < database/sample_data.sql

# 6. Restart
sudo systemctl restart apache2
```

# Test bed
1. Login with different roles
2. Add/Edit/Delete books
3. Issue/Return books
4. Check dashboard statistics
5. Test barcode scanning
6. Test RFID (if available)
7. Check reports generation

```bash
CREATE DATABASE IF NOT EXISTS smart_library 
CHARACTER SET utf8 COLLATE utf8_general_ci;
```
