<?php
$pageTitle = 'ส่งคำขอสำเร็จ - SATIT IT Borrow';
require_once __DIR__ . '/includes/header.php';

$requestNo = trim((string) ($_GET['request_no'] ?? ''));
?>
<section class="panel">
    <h1>ส่งคำขอยืมสำเร็จ</h1>
    <p>กรุณาเก็บเลขคำขอนี้ไว้สำหรับตรวจสอบสถานะคำขอยืมอุปกรณ์</p>
    <div class="card">
        <h2><?= e($requestNo ?: 'ไม่พบเลขคำขอ') ?></h2>
    </div>
    <div class="actions">
        <a class="btn" href="<?= e(base_url('check_request.php')) ?>">ตรวจสอบสถานะ</a>
        <a class="btn secondary" href="<?= e(base_url('borrow.php')) ?>">ส่งคำขอใหม่</a>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
