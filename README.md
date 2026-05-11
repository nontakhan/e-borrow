# SATIT IT Borrow

ระบบยืมคืนอุปกรณ์สำหรับใช้งานบน PHP + MySQL/MariaDB เหมาะกับการรันผ่าน XAMPP บนเครื่องหรือเซิร์ฟเวอร์ภายใน

## ความต้องการของระบบ

- PHP 8.0 ขึ้นไป
- MySQL หรือ MariaDB
- เปิดใช้งาน PHP extensions: `pdo_mysql`, `mbstring`, `fileinfo`
- XAMPP แนะนำสำหรับ Windows

## วิธีติดตั้งบน XAMPP

1. Clone โปรเจกต์ไว้ในโฟลเดอร์ `htdocs`

```powershell
cd C:\xampp\htdocs
git clone https://github.com/nontakhan/e-borrow.git e-Borrow
```

2. เปิด Apache และ MySQL จาก XAMPP Control Panel

3. สร้างฐานข้อมูลและตารางโดย import ไฟล์ `database/schema.sql`

ผ่าน phpMyAdmin:

- เข้า `http://localhost/phpmyadmin`
- เลือกเมนู Import
- เลือกไฟล์ `database/schema.sql`
- กด Import

หรือผ่าน command line:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\e-Borrow\database\schema.sql
```

4. ตรวจสอบค่าฐานข้อมูลใน `config/database.php`

ค่าเริ่มต้นเหมาะกับ XAMPP:

```php
$dbHost = 'localhost';
$dbName = 'satit_it_borrow';
$dbUser = 'root';
$dbPass = '';
```

5. ตรวจสอบสิทธิ์โฟลเดอร์อัปโหลด

โฟลเดอร์ `assets/uploads` ต้องเขียนไฟล์ได้ ถ้ารันบน Windows/XAMPP ปกติจะพร้อมใช้งานอยู่แล้ว

6. เปิดระบบ

- หน้าผู้ยืม: `http://localhost/e-Borrow/`
- หน้า Admin: `http://localhost/e-Borrow/admin/login.php`

บัญชี Admin เริ่มต้น:

- Username: `admin`
- Password: `admin123`

หลังเข้าสู่ระบบครั้งแรก ให้เปลี่ยนรหัสผ่านทันทีที่เมนูเปลี่ยนรหัสผ่าน

## การตั้งค่าหลังติดตั้ง

- เพิ่ม/แก้ไขผู้ดูแลระบบที่เมนู `ผู้ใช้ระบบ`
- เพิ่มหมวดหมู่และอุปกรณ์ที่เมนู `หมวดหมู่` และ `อุปกรณ์`
- เพิ่มหน่วยงาน/กลุ่มสาระสำหรับ dropdown หน้าแบบฟอร์มที่เมนู `ตัวเลือกฟอร์ม`
- ตั้งค่าการแจ้งเตือน Telegram ได้ที่เมนู `แจ้งเตือนและส่งออก`

## หมายเหตุสำหรับข้อมูล runtime

ไฟล์ session และไฟล์อัปโหลดจริงไม่ถูก commit ขึ้น Git เพื่อไม่ให้ข้อมูลใช้งานจริงปะปนกับ source code:

- `tmp_sessions/`
- `assets/uploads/*`

ถ้าต้องย้ายระบบพร้อมข้อมูลจริง ให้สำรองฐานข้อมูลและโฟลเดอร์ `assets/uploads` เพิ่มเติม
