<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM borrow_requests WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$request = $stmt->fetch();

if (!$request) {
    http_response_code(404);
    exit('Request not found');
}

$itemStmt = $pdo->prepare(
    "SELECT bi.*, e.equipment_name, e.unit
     FROM borrow_items bi
     INNER JOIN equipment e ON e.id = bi.equipment_id
     WHERE bi.borrow_request_id = ?
     ORDER BY bi.id ASC"
);
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();

$sigStmt = $pdo->prepare('SELECT * FROM request_signatures WHERE borrow_request_id = ?');
$sigStmt->execute([$id]);
$signatures = [];
foreach ($sigStmt->fetchAll() as $signature) {
    $signatures[$signature['signature_type']] = $signature;
}

$pageTitle = 'เอกสาร ' . $request['request_no'];
$activeMenu = 'documents';
$checkUrl = base_url('check_request.php?request_no=' . urlencode($request['request_no']) . '&phone=' . urlencode($request['borrower_phone']));

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="document-layout">
    <div class="admin-panel document-panel">
        <div class="section-title no-print">
            <h2>ใบส่งมอบอุปกรณ์</h2>
            <div class="actions inline-actions">
                <a class="btn secondary small" href="<?= e(base_url('admin/documents.php')) ?>">กลับรายการ</a>
                <button class="btn small" type="button" onclick="window.print()">พิมพ์ใบส่งมอบ</button>
            </div>
        </div>

        <article class="print-slip">
            <header class="slip-header">
                <div>
                    <h2>ระบบยืม-คืนอุปกรณ์ IT โรงเรียนสาธิต</h2>
                    <p>ใบส่งมอบและรับคืนอุปกรณ์</p>
                </div>
                <div class="qr-box">
                    <div id="requestQr" data-url="<?= e($checkUrl) ?>"></div>
                    <small>สแกนเพื่อตรวจสถานะ</small>
                </div>
            </header>

            <div class="slip-meta">
                <div><span>เลขคำขอ</span><strong><?= e($request['request_no']) ?></strong></div>
                <div><span>สถานะ</span><strong><?= e(request_status_label($request['status'])) ?></strong></div>
                <div><span>วันที่ยืม</span><strong><?= e($request['borrow_date']) ?></strong></div>
                <div><span>กำหนดคืน</span><strong><?= e($request['due_date']) ?></strong></div>
                <div><span>ผู้ยืม</span><strong><?= e($request['borrower_name']) ?></strong></div>
                <div><span>เบอร์โทร</span><strong><?= e($request['borrower_phone']) ?></strong></div>
                <div><span>หน่วยงาน</span><strong><?= e($request['borrower_department'] ?: '-') ?></strong></div>
                <div><span>สถานที่ใช้งาน</span><strong><?= e($request['use_location'] ?: '-') ?></strong></div>
            </div>

            <div class="admin-note">
                <span>วัตถุประสงค์</span>
                <p><?= e($request['purpose']) ?></p>
            </div>

            <table class="admin-table slip-table">
                <thead>
                <tr>
                    <th>รายการ</th>
                    <th>จำนวน</th>
                    <th>หมายเหตุ</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['equipment_name']) ?></td>
                        <td><?= (int) $item['qty'] ?> <?= e($item['unit']) ?></td>
                        <td><?= e($item['note'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div class="signature-grid">
                <div class="signature-preview">
                    <span>ลายเซ็นผู้รับอุปกรณ์</span>
                    <?php if (!empty($signatures['issue']['signature_data'])): ?>
                        <img src="<?= e($signatures['issue']['signature_data']) ?>" alt="Issue signature">
                    <?php endif; ?>
                    <strong><?= e($signatures['issue']['signed_by_name'] ?? $request['borrower_name']) ?></strong>
                </div>
                <div class="signature-preview">
                    <span>ลายเซ็นผู้คืนอุปกรณ์</span>
                    <?php if (!empty($signatures['return']['signature_data'])): ?>
                        <img src="<?= e($signatures['return']['signature_data']) ?>" alt="Return signature">
                    <?php endif; ?>
                    <strong><?= e($signatures['return']['signed_by_name'] ?? $request['borrower_name']) ?></strong>
                </div>
            </div>
        </article>
    </div>

    <aside class="admin-panel action-panel no-print">
        <h2>บันทึกลายเซ็น</h2>
        <form class="signature-form grid" method="post" action="<?= e(base_url('admin/signature_save.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="borrow_request_id" value="<?= (int) $request['id'] ?>">
            <div class="field">
                <label for="signature_type">ประเภทลายเซ็น</label>
                <select id="signature_type" name="signature_type">
                    <option value="issue">ลายเซ็นผู้รับอุปกรณ์</option>
                    <option value="return">ลายเซ็นผู้คืนอุปกรณ์</option>
                </select>
            </div>
            <div class="field">
                <label for="signed_by_name">ชื่อผู้ลงนาม</label>
                <input id="signed_by_name" name="signed_by_name" value="<?= e($request['borrower_name']) ?>" required>
            </div>
            <canvas id="signatureCanvas" class="signature-canvas" width="680" height="240"></canvas>
            <input type="hidden" id="signature_data" name="signature_data">
            <div class="actions">
                <button class="btn" type="submit">บันทึกลายเซ็น</button>
                <button class="btn secondary" type="button" id="clearSignature">ล้าง</button>
            </div>
        </form>
        <div class="stock-summary">
            <strong>QR Tracking</strong>
            <span><?= e($checkUrl) ?></span>
        </div>
    </aside>
</section>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>
<script src="<?= e(base_url('assets/js/signature.js')) ?>" defer></script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
