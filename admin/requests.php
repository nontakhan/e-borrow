<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'จัดการคำขอ';
$activeMenu = 'requests';
$status = trim((string) ($_GET['status'] ?? ''));
$allowedStatuses = ['pending', 'approved', 'rejected', 'borrowed', 'returned', 'cancelled'];

$where = '';
$params = [];
if (in_array($status, $allowedStatuses, true)) {
    $where = 'WHERE br.status = ?';
    $params[] = $status;
}

$stmt = $pdo->prepare(
    "SELECT br.*, GROUP_CONCAT(CONCAT(e.equipment_name, ' ', bi.qty, ' ', e.unit) ORDER BY bi.id SEPARATOR ', ') AS items
     FROM borrow_requests br
     LEFT JOIN borrow_items bi ON bi.borrow_request_id = br.id
     LEFT JOIN equipment e ON e.id = bi.equipment_id
     {$where}
     GROUP BY br.id
     ORDER BY br.created_at DESC"
);
$stmt->execute($params);
$requests = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="admin-panel">
    <div class="section-title">
        <h2>รายการคำขอ<?= $status ? ' - ' . e(request_status_label($status)) : '' ?></h2>
        <div class="filter-row">
            <a class="<?= $status === '' ? 'active' : '' ?>" href="<?= e(base_url('admin/requests.php')) ?>">ทั้งหมด</a>
            <?php foreach ($allowedStatuses as $itemStatus): ?>
                <a class="<?= $status === $itemStatus ? 'active' : '' ?>" href="<?= e(base_url('admin/requests.php?status=' . $itemStatus)) ?>">
                    <?= e(request_status_label($itemStatus)) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
            <tr>
                <th>เลขคำขอ</th>
                <th>ผู้ยืม</th>
                <th>โทร</th>
                <th>รายการ</th>
                <th>ยืม/คืน</th>
                <th>สถานะ</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><?= e($request['request_no']) ?></td>
                    <td><?= e($request['borrower_name']) ?></td>
                    <td><?= e($request['borrower_phone']) ?></td>
                    <td><?= e($request['items'] ?: '-') ?></td>
                    <td><?= e($request['borrow_date']) ?> / <?= e($request['due_date']) ?></td>
                    <td><span class="badge <?= e(request_status_class($request['status'])) ?>"><?= e(request_status_label($request['status'])) ?></span></td>
                    <td><a class="table-link" href="<?= e(base_url('admin/request_detail.php?id=' . (int) $request['id'])) ?>">จัดการ</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$requests): ?>
                <tr><td colspan="7">ไม่พบคำขอ</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
