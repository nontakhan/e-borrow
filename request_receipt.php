<?php
$pageTitle = 'ใบคำขอยืม - SATIT IT Borrow';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$requestNo = trim((string) ($_GET['request_no'] ?? ''));
$phone = normalize_phone((string) ($_GET['phone'] ?? ''));
$request = null;
$items = [];

if ($requestNo !== '' && is_valid_phone($phone)) {
    $stmt = $pdo->prepare('SELECT * FROM borrow_requests WHERE request_no = ? AND borrower_phone = ? LIMIT 1');
    $stmt->execute([$requestNo, $phone]);
    $request = $stmt->fetch();
    if ($request) {
        $itemStmt = $pdo->prepare(
            "SELECT bi.qty, bi.returned_qty, e.equipment_name, e.unit
             FROM borrow_items bi
             INNER JOIN equipment e ON e.id = bi.equipment_id
             WHERE bi.borrow_request_id = ?
             ORDER BY bi.id ASC"
        );
        $itemStmt->execute([(int) $request['id']]);
        $items = $itemStmt->fetchAll();
    }
}
?>
<section class="panel receipt-page">
    <?php if (!$request): ?>
        <h1>ไม่พบใบคำขอ</h1>
        <p>กรุณาตรวจสอบเลขคำขอและเบอร์โทรอีกครั้ง</p>
    <?php else: ?>
        <div class="section-title no-print">
            <h1>ใบคำขอยืมอุปกรณ์</h1>
            <button class="btn" type="button" onclick="window.print()">พิมพ์</button>
        </div>
        <article class="print-slip public-slip">
            <header class="slip-header">
                <div>
                    <h2>ระบบยืม-คืนอุปกรณ์ IT โรงเรียนสาธิต</h2>
                    <p>ใบคำขอยืมอุปกรณ์</p>
                </div>
                <div>
                    <strong><?= e($request['request_no']) ?></strong><br>
                    <span class="badge <?= e(request_status_class($request['status'])) ?>"><?= e(request_status_label($request['status'])) ?></span>
                </div>
            </header>
            <div class="slip-meta">
                <div><span>ผู้ยืม</span><strong><?= e($request['borrower_name']) ?></strong></div>
                <div><span>เบอร์โทร</span><strong><?= e($request['borrower_phone']) ?></strong></div>
                <div><span>หน่วยงาน</span><strong><?= e($request['borrower_department'] ?: '-') ?></strong></div>
                <div><span>สถานที่ใช้งาน</span><strong><?= e($request['use_location'] ?: '-') ?></strong></div>
                <div><span>วันที่ยืม</span><strong><?= e($request['borrow_date']) ?></strong></div>
                <div><span>กำหนดคืน</span><strong><?= e($request['due_date']) ?></strong></div>
            </div>
            <div class="admin-note">
                <span>วัตถุประสงค์</span>
                <p><?= e($request['purpose']) ?></p>
            </div>
            <table class="admin-table slip-table">
                <thead><tr><th>อุปกรณ์</th><th>จำนวน</th><th>คืนแล้ว</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['equipment_name']) ?></td>
                        <td><?= (int) $item['qty'] ?> <?= e($item['unit']) ?></td>
                        <td><?= (int) $item['returned_qty'] ?> <?= e($item['unit']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p>โปรดนำเลขคำขอนี้ติดต่อเจ้าหน้าที่ IT เมื่อรับหรือคืนอุปกรณ์</p>
        </article>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
