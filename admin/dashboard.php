<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'แดชบอร์ด';
$activeMenu = 'dashboard';

$counts = [];
foreach (['pending', 'approved', 'borrowed', 'returned'] as $status) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM borrow_requests WHERE status = ?');
    $stmt->execute([$status]);
    $counts[$status] = (int) $stmt->fetchColumn();
}

$overdueStmt = $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'borrowed' AND due_date < CURDATE()");
$counts['overdue'] = (int) $overdueStmt->fetchColumn();

$recentStmt = $pdo->query(
    "SELECT br.*, GROUP_CONCAT(CONCAT(e.equipment_name, ' ', bi.qty, ' ', e.unit) ORDER BY bi.id SEPARATOR ', ') AS items
     FROM borrow_requests br
     LEFT JOIN borrow_items bi ON bi.borrow_request_id = br.id
     LEFT JOIN equipment e ON e.id = bi.equipment_id
     GROUP BY br.id
     ORDER BY br.created_at DESC
     LIMIT 8"
);
$recentRequests = $recentStmt->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="metric-grid">
    <a class="metric-card" href="<?= e(base_url('admin/requests.php?status=pending')) ?>">
        <span>คำขอรออนุมัติ</span>
        <strong><?= $counts['pending'] ?></strong>
    </a>
    <a class="metric-card" href="<?= e(base_url('admin/requests.php?status=approved')) ?>">
        <span>อนุมัติแล้ว</span>
        <strong><?= $counts['approved'] ?></strong>
    </a>
    <a class="metric-card" href="<?= e(base_url('admin/requests.php?status=borrowed')) ?>">
        <span>กำลังยืม</span>
        <strong><?= $counts['borrowed'] ?></strong>
    </a>
    <a class="metric-card danger" href="<?= e(base_url('admin/requests.php?status=borrowed')) ?>">
        <span>เกินกำหนดคืน</span>
        <strong><?= $counts['overdue'] ?></strong>
    </a>
</section>

<section class="admin-panel">
    <div class="section-title">
        <h2>คำขอล่าสุด</h2>
        <a class="btn secondary small" href="<?= e(base_url('admin/requests.php')) ?>">ดูทั้งหมด</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
            <tr>
                <th>เลขคำขอ</th>
                <th>ผู้ยืม</th>
                <th>รายการ</th>
                <th>วันที่ยืม</th>
                <th>สถานะ</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($recentRequests as $request): ?>
                <tr>
                    <td><?= e($request['request_no']) ?></td>
                    <td><?= e($request['borrower_name']) ?></td>
                    <td><?= e($request['items'] ?: '-') ?></td>
                    <td><?= e($request['borrow_date']) ?></td>
                    <td><span class="badge <?= e(request_status_class($request['status'])) ?>"><?= e(request_status_label($request['status'])) ?></span></td>
                    <td><a class="table-link" href="<?= e(base_url('admin/request_detail.php?id=' . (int) $request['id'])) ?>">เปิด</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recentRequests): ?>
                <tr><td colspan="6">ยังไม่มีคำขอ</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
