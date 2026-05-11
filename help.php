<?php
$pageTitle = 'ช่วยเหลือ - SATIT IT Borrow';
require_once __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>ศูนย์ช่วยเหลือผู้ยืม</h1>
    <p>คำแนะนำสั้น ๆ สำหรับการส่งคำขอยืม ตรวจสถานะ และคืนอุปกรณ์</p>

    <div class="help-grid">
        <article class="help-card">
            <h2>ส่งคำขอยืมอย่างไร</h2>
            <p>เปิดหน้า “ยืมอุปกรณ์” เลือกรายการอุปกรณ์ จำนวน วันที่ยืม วันที่คืน และกรอกข้อมูลติดต่อให้ครบถ้วน</p>
        </article>
        <article class="help-card">
            <h2>ใช้เลขคำขออย่างไร</h2>
            <p>หลังส่งคำขอ ระบบจะแสดงเลขคำขอ เช่น BR-20260510-0001 ใช้คู่กับเบอร์โทรเพื่อตรวจสอบสถานะ</p>
        </article>
        <article class="help-card">
            <h2>รับอุปกรณ์ได้เมื่อไหร่</h2>
            <p>เมื่อสถานะเป็น “อนุมัติแล้ว” หรือเจ้าหน้าที่ติดต่อกลับ สามารถเข้ารับอุปกรณ์ตามเวลาที่กำหนดได้</p>
        </article>
        <article class="help-card">
            <h2>คืนอุปกรณ์ที่ไหน</h2>
            <p>คืนอุปกรณ์ที่ฝ่าย IT หรือจุดรับคืนที่โรงเรียนกำหนด พร้อมแจ้งเลขคำขอให้เจ้าหน้าที่ตรวจรับ</p>
        </article>
        <article class="help-card">
            <h2>ขอจำนวนเกินคงเหลือได้ไหม</h2>
            <p>ระบบจะไม่ให้ส่งคำขอเกินจำนวนพร้อมยืมในปัจจุบัน หากจำเป็นให้ติดต่อเจ้าหน้าที่ IT โดยตรง</p>
        </article>
        <article class="help-card">
            <h2>ติดต่อเจ้าหน้าที่ IT</h2>
            <p>หากข้อมูลคำขอไม่ถูกต้อง หรือมีเหตุจำเป็นเร่งด่วน ให้ติดต่อฝ่าย IT ของโรงเรียนสาธิต</p>
        </article>
    </div>

    <div class="actions">
        <a class="btn" href="<?= e(base_url('borrow.php')) ?>">ยืมอุปกรณ์</a>
        <a class="btn secondary" href="<?= e(base_url('check_request.php')) ?>">ตรวจสอบสถานะ</a>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
