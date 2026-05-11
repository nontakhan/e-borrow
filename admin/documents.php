<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'เอกสารและลายเซ็น';
$activeMenu = 'documents';
$status = trim((string) ($_GET['status'] ?? ''));
$where = '';
$params = [];
if (in_array($status, ['approved', 'borrowed', 'returned'], true)) {
    $where = 'WHERE br.status = ?';
    $params[] = $status;
}

$stmt = $pdo->prepare(
    "SELECT br.*,
            MAX(CASE WHEN rs.signature_type = 'issue' THEN 1 ELSE 0 END) AS has_issue_signature,
            MAX(CASE WHEN rs.signature_type = 'return' THEN 1 ELSE 0 END) AS has_return_signature,
            GROUP_CONCAT(CONCAT(e.equipment_name, ' ', bi.qty, ' ', e.unit) ORDER BY bi.id SEPARATOR ', ') AS items
     FROM borrow_requests br
     LEFT JOIN borrow_items bi ON bi.borrow_request_id = br.id
     LEFT JOIN equipment e ON e.id = bi.equipment_id
     LEFT JOIN request_signatures rs ON rs.borrow_request_id = br.id
     {$where}
     GROUP BY br.id
     ORDER BY br.created_at DESC
     LIMIT 200"
);
$stmt->execute($params);
$requests = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="admin-panel">
    <div class="section-title">
        <div>
            <h2>เอกสารส่งมอบและลายเซ็น</h2>
            <p>พิมพ์ใบส่งมอบ สร้าง QR สำหรับตรวจสถานะ และเก็บลายเซ็นรับ/คืน</p>
        </div>
        <div class="filter-row">
            <a class="<?= $status === '' ? 'active' : '' ?>" href="<?= e(base_url('admin/documents.php')) ?>">ทั้งหมด</a>
            <a class="<?= $status === 'approved' ? 'active' : '' ?>" href="<?= e(base_url('admin/documents.php?status=approved')) ?>">รอจ่าย</a>
            <a class="<?= $status === 'borrowed' ? 'active' : '' ?>" href="<?= e(base_url('admin/documents.php?status=borrowed')) ?>">กำลังยืม</a>
            <a class="<?= $status === 'returned' ? 'active' : '' ?>" href="<?= e(base_url('admin/documents.php?status=returned')) ?>">คืนแล้ว</a>
        </div>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
            <tr>
                <th>เลขคำขอ</th>
                <th>ผู้ยืม</th>
                <th>รายการ</th>
                <th>สถานะ</th>
                <th>ลายเซ็น</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><?= e($request['request_no']) ?></td>
                    <td><?= e($request['borrower_name']) ?></td>
                    <td><?= e($request['items'] ?: '-') ?></td>
                    <td><span class="badge <?= e(request_status_class($request['status'])) ?>"><?= e(request_status_label($request['status'])) ?></span></td>
                    <td>
                        รับ: <?= (int) $request['has_issue_signature'] === 1 ? 'มีแล้ว' : '-' ?> /
                        คืน: <?= (int) $request['has_return_signature'] === 1 ? 'มีแล้ว' : '-' ?>
                    </td>
                    <td><a class="table-link" href="<?= e(base_url('admin/document_detail.php?id=' . (int) $request['id'])) ?>">เปิดเอกสาร</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$requests): ?>
                <tr><td colspan="6">ไม่พบเอกสาร</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
