<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$pageTitle = 'Audit Log';
$activeMenu = 'audit_logs';
$action = trim((string) ($_GET['action'] ?? ''));

$where = '';
$params = [];
if ($action !== '') {
    $where = 'WHERE al.action = ?';
    $params[] = $action;
}

$actions = $pdo->query('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC')->fetchAll();
$stmt = $pdo->prepare(
    "SELECT al.*, a.fullname, br.request_no, e.equipment_name
     FROM audit_logs al
     LEFT JOIN admins a ON a.id = al.admin_id
     LEFT JOIN borrow_requests br ON br.id = al.borrow_request_id
     LEFT JOIN equipment e ON e.id = al.equipment_id
     {$where}
     ORDER BY al.created_at DESC
     LIMIT 200"
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="admin-panel">
    <div class="section-title">
        <div>
            <h2>Audit Log</h2>
            <p>บันทึก action สำคัญสำหรับตรวจสอบย้อนหลัง</p>
        </div>
    </div>
    <form class="filter-bar" method="get">
        <select name="action">
            <option value="">ทุก Action</option>
            <?php foreach ($actions as $item): ?>
                <option value="<?= e($item['action']) ?>" <?= $action === $item['action'] ? 'selected' : '' ?>><?= e($item['action']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn secondary small" type="submit">กรอง</button>
    </form>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
            <tr>
                <th>วันที่</th>
                <th>Action</th>
                <th>เจ้าหน้าที่</th>
                <th>คำขอ</th>
                <th>อุปกรณ์</th>
                <th>IP</th>
                <th>รายละเอียด</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= e($log['created_at']) ?></td>
                    <td><span class="badge badge-info"><?= e($log['action']) ?></span></td>
                    <td><?= e($log['fullname'] ?: '-') ?></td>
                    <td><?= e($log['request_no'] ?: '-') ?></td>
                    <td><?= e($log['equipment_name'] ?: '-') ?></td>
                    <td><?= e($log['ip_address'] ?: '-') ?></td>
                    <td><?= e($log['detail'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$logs): ?>
                <tr><td colspan="7">ยังไม่มี Audit Log</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
