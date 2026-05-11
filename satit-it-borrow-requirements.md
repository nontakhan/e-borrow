# SATIT IT Borrow

## Requirement ระบบยืม-คืนอุปกรณ์ IT โรงเรียนสาธิต

ระบบนี้ออกแบบสำหรับให้ผู้ยืมใช้งานได้สะดวกโดยไม่ต้อง Login และให้เจ้าหน้าที่ IT เป็นผู้ Login เพื่อจัดการคำขอ อนุมัติ จ่ายอุปกรณ์ รับคืน และดูรายงาน

---

## 1. ชื่อระบบที่แนะนำ

ชื่อระบบที่แนะนำคือ **SATIT IT Borrow**

ชื่อทางการบนหน้าเว็บสามารถใช้ว่า

**ระบบยืม-คืนอุปกรณ์ IT โรงเรียนสาธิต ม.อ.ปัตตานี**

ชื่อโฟลเดอร์หรือชื่อโปรเจกต์ที่เหมาะสม

```text
it-borrow
satit-it-borrow
asset-loan
```

---

## 2. แนวคิดหลักของระบบ

ผู้ยืมไม่ต้องมีบัญชีผู้ใช้

ผู้ยืมกรอกชื่อ-สกุล เบอร์โทร หน่วยงาน รายการอุปกรณ์ จำนวน วันที่ยืม วันที่คืน และวัตถุประสงค์

เจ้าหน้าที่ IT เป็นผู้ตรวจสอบคำขอ อนุมัติ จ่ายอุปกรณ์ และรับคืน

อุปกรณ์เก็บเป็นรายการพร้อมจำนวนรวม ไม่ต้องเก็บ Serial Number หรือเลขครุภัณฑ์รายชิ้น

ระบบต้องมีประวัติการเปลี่ยนแปลงจำนวนอุปกรณ์ผ่าน Stock Log

---

## 3. กลุ่มผู้ใช้งาน

| กลุ่มผู้ใช้ | ต้อง Login | หน้าที่ |
|---|---:|---|
| ผู้ยืมทั่วไป | ไม่ต้อง | ส่งคำขอยืมและตรวจสอบสถานะ |
| เจ้าหน้าที่ IT | ต้อง | อนุมัติ จ่ายอุปกรณ์ รับคืน และดูรายงาน |
| Admin | ต้อง | จัดการระบบ อุปกรณ์ หมวดหมู่ เจ้าหน้าที่ และรายงานทั้งหมด |

---

## 4. Technology Stack

ระบบพัฒนาด้วยเครื่องมือหลักดังนี้

```text
HTML
CSS
JavaScript
TailwindCSS
SweetAlert2
DataTables
Calendar.js หรือ FullCalendar
PHP
MySQL
```

แนะนำให้ใช้ MySQL แบบ `utf8mb4`

```sql
CREATE DATABASE satit_it_borrow
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

---

## 5. Flow การทำงานของผู้ยืม

```text
เปิดหน้าเว็บ
เลือกอุปกรณ์
กรอกจำนวนที่ต้องการ
เลือกวันที่ยืม
เลือกวันที่คืน
กรอกชื่อ-สกุล
กรอกเบอร์โทร
กรอกหน่วยงาน/กลุ่มสาระ
กรอกวัตถุประสงค์
กดส่งคำขอยืม
ระบบแจ้งเลขที่คำขอ
```

ตัวอย่างเลขที่คำขอ

```text
BR-20260507-0001
```

ผู้ยืมใช้เลขที่คำขอร่วมกับเบอร์โทรเพื่อตรวจสอบสถานะ

---

## 6. Flow การทำงานของเจ้าหน้าที่

```text
Login
ดูคำขอรออนุมัติ
ตรวจจำนวนอุปกรณ์คงเหลือ
อนุมัติหรือไม่อนุมัติ
จ่ายอุปกรณ์
ระบบตัดจำนวนคงเหลือ
รับคืนอุปกรณ์
ระบบคืนจำนวนเข้าคลัง
ดูรายงาน
```

---

## 7. ข้อมูลที่ผู้ยืมต้องกรอก

ฟอร์มยืมควรมีข้อมูลดังนี้

```text
ชื่อ-สกุล
เบอร์โทร
หน่วยงาน/กลุ่มสาระ
อุปกรณ์ที่ต้องการยืม
จำนวน
วันที่ต้องการยืม
วันที่กำหนดคืน
สถานที่ใช้งาน
วัตถุประสงค์
หมายเหตุ
```

ถ้าต้องการให้สั้นที่สุด ใช้เฉพาะข้อมูลนี้

```text
ชื่อ-สกุล
เบอร์โทร
อุปกรณ์
จำนวน
วันที่ยืม
วันที่คืน
วัตถุประสงค์
```

---

## 8. การเก็บข้อมูลอุปกรณ์แบบมีจำนวน

ระบบนี้ไม่ต้องเก็บอุปกรณ์เป็นรายชิ้น

ให้เก็บเป็นรายการอุปกรณ์พร้อมจำนวนรวม

ตัวอย่าง

| อุปกรณ์ | จำนวนทั้งหมด | พร้อมให้ยืม | ถูกยืม | ชำรุด |
|---|---:|---:|---:|---:|
| สาย HDMI | 10 | 7 | 2 | 1 |
| Notebook | 5 | 3 | 2 | 0 |
| Projector | 3 | 2 | 1 | 0 |
| Microphone | 6 | 6 | 0 | 0 |

ข้อมูลอุปกรณ์ที่ควรเก็บ

```text
ชื่ออุปกรณ์
หมวดหมู่
จำนวนทั้งหมด
จำนวนพร้อมให้ยืม
จำนวนถูกยืม
จำนวนชำรุด
หน่วยนับ
รูปภาพ
สถานะ
หมายเหตุ
```

สถานะอุปกรณ์ใช้แค่นี้พอ

```text
active   = เปิดให้ยืม
inactive = ปิดให้ยืม
```

---

## 9. การยืมหลายรายการในคำขอเดียว

ระบบควรรองรับการยืมหลายอุปกรณ์ใน 1 คำขอ

ตัวอย่าง

```text
ผู้ยืม: นาย ก
เบอร์โทร: 08x-xxx-xxxx
วันที่ยืม: 10/05/2026
วันที่คืน: 12/05/2026

รายการที่ยืม:
1. Projector จำนวน 1 เครื่อง
2. สาย HDMI จำนวน 2 เส้น
3. ไมค์ลอย จำนวน 1 ชุด
```

โครงสร้างควรแยกเป็น 2 ตาราง

```text
borrow_requests = หัวคำขอ
borrow_items = รายการอุปกรณ์ในคำขอ
```

---

## 10. การตัดจำนวนอุปกรณ์

แนะนำให้ตัดจำนวนตอนเจ้าหน้าที่กดจ่ายอุปกรณ์

ไม่ควรตัดจำนวนตั้งแต่ตอนผู้ยืมส่งคำขอ

Flow จำนวนที่แนะนำ

```text
ผู้ใช้ส่งคำขอ → ยังไม่ตัดจำนวน
เจ้าหน้าที่อนุมัติ → ยังไม่ตัดจำนวน
เจ้าหน้าที่กดจ่ายอุปกรณ์ → ตัด available_qty และเพิ่ม borrowed_qty
เจ้าหน้าที่กดรับคืน → เพิ่ม available_qty และลด borrowed_qty
```

สำหรับ Version 1 ใช้วิธีนี้

```text
ตัดจำนวนตอนจ่าย
คืนจำนวนตอนรับคืน
```

---

## 11. การตรวจจำนวนก่อนส่งคำขอ

ตอนผู้ใช้เลือกอุปกรณ์ ระบบควรแสดงจำนวนคงเหลือ

```text
Projector พร้อมให้ยืม 2 เครื่อง
สาย HDMI พร้อมให้ยืม 8 เส้น
ไมค์ลอย พร้อมให้ยืม 4 ชุด
```

ถ้ากรอกจำนวนเกิน ระบบควรแจ้งทันที

```text
จำนวนที่ขอยืมมากกว่าจำนวนที่พร้อมให้ยืม
```

ควรตรวจด้วย JavaScript ที่หน้าเว็บ และตรวจซ้ำใน PHP ก่อนบันทึก

---

## 12. สถานะคำขอ

สถานะคำขอที่ควรมี

```text
pending   = รออนุมัติ
approved  = อนุมัติแล้ว
rejected  = ไม่อนุมัติ
borrowed  = จ่ายอุปกรณ์แล้ว
returned  = คืนแล้ว
cancelled = ยกเลิก
```

รายการเกินกำหนดคืนไม่จำเป็นต้องเก็บเป็น status

ให้คำนวณจากเงื่อนไขนี้

```text
due_date < วันที่ปัจจุบัน และ status = borrowed
```

---

## 13. หน้าเว็บที่ควรมี

### ฝั่งผู้ยืม ไม่ต้อง Login

```text
/index.php
/borrow.php
/borrow_success.php
/check_request.php
```

### ฝั่งเจ้าหน้าที่ ต้อง Login

```text
/admin/login.php
/admin/dashboard.php
/admin/equipment.php
/admin/categories.php
/admin/requests.php
/admin/request_detail.php
/admin/issue.php
/admin/return.php
/admin/reports.php
/admin/stock_logs.php
/admin/settings.php
```

---

## 14. รายละเอียดหน้า Public

### /index.php

หน้าแรกของระบบ

ควรมีปุ่มหลัก

```text
ยืมอุปกรณ์
ตรวจสอบสถานะคำขอ
ติดต่อเจ้าหน้าที่ IT
```

### /borrow.php

ใช้สำหรับส่งคำขอยืม

ควรมีส่วนหลัก

```text
ข้อมูลผู้ยืม
เลือกอุปกรณ์
จำนวนที่ต้องการ
วันที่ยืมและวันที่คืน
สถานที่ใช้งาน
วัตถุประสงค์
ปุ่มส่งคำขอ
```

### /borrow_success.php

แสดงผลหลังส่งคำขอสำเร็จ

ควรแสดงข้อมูลนี้

```text
ส่งคำขอสำเร็จ
เลขที่คำขอ
ชื่อผู้ยืม
วันที่ยืม
วันที่คืน
รายการอุปกรณ์
ข้อความให้รอเจ้าหน้าที่อนุมัติ
```

### /check_request.php

ใช้ตรวจสอบสถานะคำขอ

ให้กรอกข้อมูล 2 อย่าง

```text
เลขที่คำขอ
เบอร์โทร
```

ใช้ 2 อย่างร่วมกันเพื่อกันคนอื่นเดาสุ่มดูข้อมูล

---

## 15. รายละเอียดหน้า Admin

### /admin/dashboard.php

Dashboard ควรมี Card สรุป

```text
จำนวนอุปกรณ์ทั้งหมด
จำนวนรายการที่พร้อมให้ยืม
คำขอรออนุมัติ
รายการที่จ่ายแล้ว
รายการครบกำหนดคืนวันนี้
รายการเกินกำหนดคืน
```

### /admin/equipment.php

หน้าจัดการอุปกรณ์ควรมีตาราง

```text
ชื่ออุปกรณ์
หมวดหมู่
จำนวนทั้งหมด
พร้อมให้ยืม
ถูกยืม
ชำรุด
หน่วยนับ
สถานะ
จัดการ
```

Action ที่ควรมี

```text
เพิ่มอุปกรณ์
แก้ไข
ปรับจำนวน
ปิดให้ยืม
ดูประวัติ Stock
```

### /admin/requests.php

หน้าจัดการคำขอควรมีตาราง

```text
เลขที่คำขอ
วันที่ส่ง
ชื่อผู้ยืม
เบอร์โทร
วันที่ยืม
วันที่คืน
รายการอุปกรณ์
สถานะ
จัดการ
```

### /admin/request_detail.php

หน้าแสดงรายละเอียดคำขอ

ควรมีข้อมูลนี้

```text
ข้อมูลผู้ยืม
รายการอุปกรณ์
จำนวนที่ขอ
จำนวนคงเหลือปัจจุบัน
วันที่ยืม
วันที่คืน
วัตถุประสงค์
สถานะคำขอ
ประวัติการดำเนินการ
```

ปุ่มที่ควรมีตามสถานะ

```text
อนุมัติ
ไม่อนุมัติ
จ่ายอุปกรณ์
รับคืน
ยกเลิกคำขอ
```

### /admin/issue.php

ใช้สำหรับจ่ายอุปกรณ์

เมื่อกดจ่าย ระบบต้องตัดจำนวนทันที

### /admin/return.php

ใช้สำหรับรับคืนอุปกรณ์

เมื่อกดรับคืน ระบบต้องคืนจำนวนเข้าคลังทันที

### /admin/stock_logs.php

ใช้ดูประวัติการเปลี่ยนแปลงจำนวนอุปกรณ์

ควรแสดงข้อมูลนี้

```text
วันที่
อุปกรณ์
Action
จำนวน
จำนวนก่อนเปลี่ยน
จำนวนหลังเปลี่ยน
ผู้ดำเนินการ
หมายเหตุ
```

---

## 16. SweetAlert2 ที่ควรใช้

### ตอนผู้ยืมส่งคำขอ

```text
ยืนยันส่งคำขอยืมอุปกรณ์หรือไม่
```

### ส่งคำขอสำเร็จ

```text
ส่งคำขอสำเร็จ

เลขที่คำขอ: BR-20260507-0001
กรุณาจดเลขที่คำขอไว้สำหรับตรวจสอบสถานะ
```

### จำนวนไม่พอ

```text
จำนวนอุปกรณ์ไม่เพียงพอ

Projector พร้อมให้ยืม 2 เครื่อง
แต่คุณขอยืม 3 เครื่อง
```

### เจ้าหน้าที่อนุมัติ

```text
ยืนยันอนุมัติคำขอนี้หรือไม่
```

### เจ้าหน้าที่ไม่อนุมัติ

```text
กรุณาระบุเหตุผลที่ไม่อนุมัติ
```

### เจ้าหน้าที่จ่ายอุปกรณ์

```text
ยืนยันจ่ายอุปกรณ์ให้ผู้ยืมหรือไม่
ระบบจะตัดจำนวนคงเหลือทันที
```

### เจ้าหน้าที่รับคืน

```text
ยืนยันรับคืนอุปกรณ์หรือไม่
ระบบจะคืนจำนวนกลับเข้าคลัง
```

---

## 17. DataTables ที่ควรใช้

DataTables เหมาะกับตารางเหล่านี้

```text
รายการอุปกรณ์
คำขอยืมทั้งหมด
คำขอรออนุมัติ
รายการจ่ายแล้ว
รายการเกินกำหนดคืน
ประวัติ Stock
รายงานยืมคืน
```

ควรเปิดใช้ความสามารถเหล่านี้

```text
Search
Pagination
Sorting
Responsive
Export Excel
Print
```

---

## 18. Calendar.js หรือ FullCalendar

ปฏิทินควรแสดงระดับคำขอก่อน

ตัวอย่าง Event

```text
BR-20260507-0001 | นาย ก | Projector 1, HDMI 2
```

สีตามสถานะ

```text
pending  = เหลือง
approved = เขียว
borrowed = น้ำเงิน
returned = เทา
rejected = แดง
```

เมื่อคลิก Event ควรเปิดรายละเอียดคำขอ

---

## 19. โครงสร้างฐานข้อมูล

### 19.1 ตาราง admins

```sql
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
);
```

### 19.2 ตาราง categories

```sql
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(150) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### 19.3 ตาราง equipment

```sql
CREATE TABLE equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_name VARCHAR(200) NOT NULL,
    category_id INT NULL,
    total_qty INT NOT NULL DEFAULT 0,
    available_qty INT NOT NULL DEFAULT 0,
    borrowed_qty INT NOT NULL DEFAULT 0,
    damaged_qty INT NOT NULL DEFAULT 0,
    unit VARCHAR(50) NOT NULL DEFAULT 'ชิ้น',
    image_path VARCHAR(255) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    note TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
);
```

### 19.4 ตาราง borrow_requests

```sql
CREATE TABLE borrow_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_no VARCHAR(50) NOT NULL UNIQUE,

    borrower_name VARCHAR(150) NOT NULL,
    borrower_phone VARCHAR(50) NOT NULL,
    borrower_department VARCHAR(150) NULL,

    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    use_location VARCHAR(200) NULL,
    purpose TEXT NOT NULL,

    status ENUM('pending','approved','rejected','borrowed','returned','cancelled') NOT NULL DEFAULT 'pending',

    approved_by INT NULL,
    approved_at DATETIME NULL,
    rejected_by INT NULL,
    rejected_at DATETIME NULL,
    reject_reason TEXT NULL,

    issued_by INT NULL,
    issued_at DATETIME NULL,

    returned_by INT NULL,
    returned_at DATETIME NULL,

    return_note TEXT NULL,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
);
```

### 19.5 ตาราง borrow_items

```sql
CREATE TABLE borrow_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrow_request_id INT NOT NULL,
    equipment_id INT NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    returned_qty INT NOT NULL DEFAULT 0,
    note TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### 19.6 ตาราง stock_logs

```sql
CREATE TABLE stock_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    borrow_request_id INT NULL,
    action ENUM('issue','return','adjust','damage','repair') NOT NULL,
    qty INT NOT NULL,
    before_available_qty INT NOT NULL,
    after_available_qty INT NOT NULL,
    note TEXT NULL,
    created_by INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

---

## 20. หมวดหมู่อุปกรณ์ตัวอย่าง

```text
Notebook
Projector
Router
Switch
Access Point
Tablet
Camera
Microphone
Speaker
HDMI Cable
LAN Cable
Printer
Monitor
Adapter
Extension Plug
Other
```

---

## 21. หน่วยนับตัวอย่าง

```text
เครื่อง
เส้น
ชุด
ตัว
อัน
ชิ้น
กล่อง
```

---

## 22. รายงานที่ควรมี

```text
รายงานการยืม-คืนตามช่วงวันที่
รายงานคำขอรออนุมัติ
รายงานรายการที่จ่ายแล้ว
รายงานรายการเกินกำหนดคืน
รายงานอุปกรณ์ที่ถูกยืมบ่อย
รายงานอุปกรณ์คงเหลือ
รายงานประวัติ Stock
รายงานตามชื่อผู้ยืม
รายงานตามหน่วยงาน
```

ควร Export ได้

```text
Excel
CSV
PDF
Print
```

---

## 23. ระบบแจ้งเตือนที่ควรเพิ่มภายหลัง

สามารถต่อ Telegram Bot ได้ใน Version 2

รายการแจ้งเตือนที่เหมาะสม

```text
มีคำขอยืมใหม่
คำขอได้รับอนุมัติ
คำขอถูกปฏิเสธ
เจ้าหน้าที่จ่ายอุปกรณ์แล้ว
ใกล้ถึงกำหนดคืน
เกินกำหนดคืน
คืนอุปกรณ์แล้ว
```

ตัวอย่างข้อความแจ้งเตือน

```text
มีคำขอยืมอุปกรณ์ใหม่

เลขที่คำขอ: BR-20260507-0001
ผู้ขอ: นาย ก
เบอร์โทร: 08x-xxx-xxxx
อุปกรณ์: Projector 1 เครื่อง, HDMI 2 เส้น
วันที่ยืม: 10/05/2026
วันที่คืน: 12/05/2026
สถานะ: รออนุมัติ
```

---

## 24. มาตรการลดปัญหาเมื่อผู้ยืมไม่ต้อง Login

ควรทำอย่างน้อยดังนี้

```text
บังคับกรอกชื่อ-สกุล
บังคับกรอกเบอร์โทร
ตรวจเบอร์โทรเป็นตัวเลข 9-10 หลัก
ใช้เลขที่คำขอร่วมกับเบอร์โทรในการตรวจสอบสถานะ
ใส่ honeypot field กัน bot
จำกัดจำนวนการส่งคำขอจาก IP เดียวกัน
ให้เจ้าหน้าที่อนุมัติก่อนจ่ายจริงเสมอ
```

ถ้าใช้งานเฉพาะภายใน LAN โรงเรียน ความเสี่ยงจะลดลงมาก

---

## 25. Security ขั้นพื้นฐาน

ระบบควรมีมาตรการเหล่านี้ตั้งแต่แรก

```text
ใช้ password_hash() สำหรับรหัสผ่าน admin
ใช้ password_verify() ตอน Login
ใช้ prepared statement ทุก query
ใช้ htmlspecialchars() ตอนแสดงข้อมูลจากผู้ใช้
ตรวจ role ทุกหน้า admin
ป้องกันการเข้าหน้า admin โดยไม่ Login
จำกัดชนิดไฟล์ upload
เปลี่ยนชื่อไฟล์ upload อัตโนมัติ
เก็บ audit log action สำคัญ
```

Action ที่ควรเก็บ Log

```text
Login
Logout
เพิ่มอุปกรณ์
แก้อุปกรณ์
ปรับจำนวน
ส่งคำขอยืม
อนุมัติคำขอ
ไม่อนุมัติคำขอ
จ่ายอุปกรณ์
รับคืนอุปกรณ์
ยกเลิกคำขอ
```

---

## 26. Version 1 ที่ควรทำก่อน

Version 1 ควรเน้นให้ใช้งานจริงได้เร็ว

```text
หน้า public สำหรับส่งคำขอยืม
หน้า public สำหรับตรวจสอบสถานะ
Login เฉพาะเจ้าหน้าที่
จัดการรายการอุปกรณ์แบบมีจำนวน
จัดการหมวดหมู่
อนุมัติคำขอ
จ่ายอุปกรณ์และตัดจำนวน
รับคืนและคืนจำนวน
Dashboard
รายงานยืม-คืนพื้นฐาน
Stock Log
```

ฟีเจอร์ที่ยังไม่ต้องทำใน Version 1

```text
Login ผู้ยืม
Serial Number รายชิ้น
เลขครุภัณฑ์รายชิ้น
QR Code รายอุปกรณ์
รูปก่อนยืม/หลังคืน
ลายเซ็นออนไลน์
Telegram แจ้งเตือน
Export PDF
```

---

## 27. Version 2 ที่ควรเพิ่ม

```text
Calendar แสดงรายการยืม
Telegram แจ้งเตือน
Export Excel และ PDF
แนบรูปอุปกรณ์
Checklist อุปกรณ์ก่อนจ่ายและรับคืน
รายงานอุปกรณ์ยอดนิยม
รายงานเกินกำหนดคืน
```

---

## 28. Version 3 ที่ควรเพิ่ม

```text
QR Code สำหรับตรวจสอบอุปกรณ์
ลายเซ็นผู้ยืม
เชื่อมระบบบุคลากร
เชื่อม LDAP หรือ AD
แจ้งเตือนผ่าน Email
ระบบจองล่วงหน้าขั้นสูง
รายงานสำหรับผู้บริหาร
```

---

## 29. โครงสร้างโปรเจกต์ที่แนะนำ

```text
satit-it-borrow/
├── index.php
├── borrow.php
├── borrow_success.php
├── check_request.php
├── assets/
│   ├── css/
│   ├── js/
│   ├── img/
│   └── uploads/
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── functions.php
│   ├── header.php
│   ├── footer.php
│   └── sidebar.php
├── api/
│   ├── equipment_list.php
│   ├── check_available.php
│   ├── create_request.php
│   ├── approve_request.php
│   ├── reject_request.php
│   ├── issue_equipment.php
│   ├── return_equipment.php
│   └── calendar_events.php
└── admin/
    ├── login.php
    ├── dashboard.php
    ├── equipment.php
    ├── categories.php
    ├── requests.php
    ├── request_detail.php
    ├── issue.php
    ├── return.php
    ├── reports.php
    ├── stock_logs.php
    └── settings.php
```

---

## 30. สรุปแนวทางที่เหมาะสม

ระบบควรออกแบบเป็น **Public Borrow Request + Admin Management**

ผู้ยืมไม่ต้อง Login

เจ้าหน้าที่ IT ต้อง Login

อุปกรณ์เก็บแบบจำนวนรวม

คำขอรองรับหลายอุปกรณ์ในครั้งเดียว

ระบบตัดจำนวนตอนเจ้าหน้าที่กดจ่ายอุปกรณ์

ระบบคืนจำนวนตอนเจ้าหน้าที่กดรับคืน

ระบบต้องมี Stock Log เพื่อไล่ประวัติย้อนหลัง

Version 1 ควรทำให้ยืม อนุมัติ จ่าย คืน และรายงานพื้นฐานใช้งานได้ก่อน
