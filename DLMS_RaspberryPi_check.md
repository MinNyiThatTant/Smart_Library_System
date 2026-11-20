# Digital Library Management System — Raspberry Pi Initial Audit

## Project reviewed

Archive: `smart-library-system.rar`

Working copy reviewed at:

`/home/ubuntu/work/dlms_review/smart-library-system`

Provided hardware:

- Raspberry Pi 3 Model B v1.2
- USB RFID reader: `R10D/C-USB-2H+4H`, marked `ID, IC, USB, 8`
- RFID cards: card number examples include `000xxxxxxx`, `130,52364`
- USB/wireless barcode scanner: `Omini SC-TBH`, wireless adapter marked `W22-(2.4+LY)`

## Current application structure

The application is a pure PHP application with MySQL/MariaDB support. It already contains:

- Role-based users: super admin, admin, librarian, teacher, student, guest
- Book, author, publisher, category, shelf, and member management
- `books` and `book_copies` tables
- Barcode and ISBN lookup APIs
- RFID fields on users, members, and book copies
- Borrow, return, renew, fine, notification, report, and backup-related pages
- Existing issue-book and return-book scanner inputs
- Existing `assets/js/barcode-scanner.js`
- Existing API endpoints including:
  - `api/borrow/member-info.php`
  - `api/books/barcode.php`
  - `api/borrow/search-by-barcode.php`
  - `api/borrow/index.php`

The project has a useful base for Raspberry Pi deployment, but the hardware integration is not complete yet.

## Important findings before deployment

### 1. `rfid/reader.py` is empty

The file currently contains no working RFID reader code. `rfid/simulator.py` only simulates a keyboard typing a card number. Therefore the current archive does not yet provide a real RFID service.

### 2. The README assumes the wrong RFID architecture for this hardware

The README describes an MFRC522 reader connected through Raspberry Pi SPI and suggests installing `mfrc522`, `RPi.GPIO`, and enabling SPI.

The supplied `R10D/C-USB` reader is a USB desktop reader. Similar R10D USB readers are documented as driver-free HID keyboard readers, while R10C/13.56 MHz USB readers are also documented as outputting card numbers to a text field. See:

- https://www.tp-rfid.com/product/rfid-reader-r10d/
- https://www.sycreader.com/wp-content/uploads/2022/04/R1093-IC-USB-Reader.pdf
- https://www.ocominc.com/products/OCOM-R10-RFID-Card-Reader-USB-Plug-and-Play-for-125KHZ-13.56MHZ.html

For the supplied USB reader, the first implementation should not use SPI, GPIO, `mfrc522`, or a Python daemon. We should first test whether it behaves as a keyboard or as a USB serial device. If it is HID keyboard mode, the browser input fields already used by the system can receive the card UID directly.

### 3. The actual RFID frequency/card type must be confirmed

The product marking includes both `ID` and `IC`, but the exact card compatibility is not certain from the archive alone. R10D commonly refers to 125 kHz ID cards, while R10C commonly refers to 13.56 MHz IC cards. The example card number format suggests the reader is outputting a decimal UID, but this must be confirmed with a live scan.

Do not assign cards to students until the same card produces a stable UID on Raspberry Pi and the UID format is recorded exactly, including leading zeroes.

### 4. Database configuration needs a Raspberry Pi profile

`config/database.php` currently hardcodes:

- database: `smart_library`
- user: `root`
- empty password
- host string: `localhost:3307`

The project also has `.env.example` with `DB_PORT=3306`. Raspberry Pi MariaDB normally uses port 3306 unless deliberately changed. This configuration should be consolidated into `.env`, and production should use a dedicated database user rather than root.

### 5. `database/schema.sql` is destructive

The beginning of `database/schema.sql` contains:

```sql
DROP DATABASE IF EXISTS smart_library;
CREATE DATABASE smart_library;
```

It must not be run against an existing production database. We should create a separate first-install script and a non-destructive migration script before deployment.

### 6. The existing barcode UI is already close to usable

The issue page has a `memberScan` input and a `bookScan` input. The return page has a `barcodeScanner` input and listens for the scanner's Enter key. The project contains `assets/js/barcode-scanner.js`.

A USB HID barcode scanner should work like a keyboard. The main remaining work is to verify the Omini scanner's suffix key, keep the correct input focused, and ensure the scanner uses Enter after each scan. The wireless adapter should be tested separately from the USB cable mode.

### 7. Return page scanner integration needs runtime testing

The return page creates:

```javascript
new BarcodeScanner('#barcodeScanner', ...)
```

The class exists in `assets/js/barcode-scanner.js`, but the final layout must be checked to ensure that file is loaded before the return page script. This is a browser/runtime check, not only a PHP syntax check.

## Recommended deployment architecture

```text
Students / Teachers
        |
     Wi-Fi router
        |
Raspberry Pi 3 B server
Apache + PHP + MariaDB
        |
LAN port for admin/librarian
        |
USB RFID reader + USB/wireless barcode scanner
```

Students and teachers can use the system over Wi-Fi using a browser. Admins and librarians can use Ethernet LAN or Wi-Fi. The database should remain on the Raspberry Pi and should not be exposed to Wi-Fi clients directly; only Apache/PHP should be reachable.

Use a DHCP reservation for the Raspberry Pi, for example:

```text
http://192.168.1.50/smart-library-system/
```

The exact IP will depend on the router.

## Planned implementation phases

### Phase A — Safe code and database preparation

1. Create `.env`-based database configuration for Raspberry Pi.
2. Remove the production dependency on the root database account.
3. Create a non-destructive migration folder.
4. Add database indexes and constraints for RFID and barcode lookup.
5. Confirm `book_copies.rfid_tag`, `members.rfid_card_number`, and `users.rfid_uid` usage.
6. Add a safe RFID assignment API with duplicate-card detection.

### Phase B — USB scanner integration

1. Test the RFID reader in Linux as HID keyboard and serial possibilities.
2. Test the barcode scanner in wired and wireless modes.
3. Add a reusable scanner input controller to issue and return pages.
4. Add a visible scan status and duplicate-scan protection.
5. Keep leading zeroes in RFID values.

### Phase C — Raspberry Pi installation

1. Install Raspberry Pi OS 64-bit if the device/storage supports it; otherwise use a stable 32-bit image.
2. Assign a reserved LAN IP.
3. Install Apache, PHP, required PHP extensions, and MariaDB.
4. Copy the application and set safe permissions.
5. Import the safe schema only after backup and confirmation.
6. Configure Apache rewrite rules and application URL.
7. Test Wi-Fi and LAN access.

### Phase D — Operations and recovery

1. Add daily MariaDB backup to a USB drive.
2. Add log rotation.
3. Add a simple health-check page for database and storage.
4. Document restore commands.
5. Add a UPS or safe shutdown procedure because sudden power loss can corrupt the database or microSD card.

## Current conclusion

The DLMS application is a strong starting point, and the existing barcode/borrow/return flow can be reused. The main hardware correction is that the supplied R10D/C USB reader should be treated as a possible HID/USB reader first, not as an MFRC522 SPI module. The next implementation step should be a small non-destructive Raspberry Pi preparation patch plus a scanner test page, followed by the safe database migration and deployment instructions.
