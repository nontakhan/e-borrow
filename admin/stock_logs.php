<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'ประวัติ Stock';
$activeMenu = 'stock_logs';
$equipmentId = (int) ($_GET['equipment_id'] ?? 0);

$equipmentStmt = $pdo->query('SELECT id, equipment_name, available_qty, damaged_qty, unit FROM equipment ORDER BY equipment_name ASC');
$equipmentList = $equipmentStmt->fetchAll();

$selectedEquipment = null;
if ($equipmentId > 0) {
    foreach ($equipmentList as $item) {
        if ((int) $item['id'] === $equipmentId) {
            $selectedEquipment = $item;
            break;
        }
    }
}

$where = '';
$params = [];
if ($equipmentId > 0) {
    $where = 'WHERE sl.equipment_id = ?';
    $params[] = $equipmentId;
}

$stmt = $pdo->prepare(
    "SELECT sl.*, e.equipment_name, e.unit, br.request_no, a.fullname AS created_by_name
     FROM stock_logs sl
     INNER JOIN equipment e ON e.id = sl.equipment_id
     LEFT JOIN borrow_requests br ON br.id = sl.borrow_request_id
     LEFT JOIN admins a ON a.id = sl.created_by
     {$where}
     ORDER BY sl.created_at DESC
     LIMIT 200"
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="detail-layout master-layout">
    <div class="admin-panel">
        <div class="section-title">
            <div>
                <h2>ประวัติ Stock</h2>
                <p>แสดงรายการจ่าย คืน ปรับจำนวน ชำรุด และซ่อมเสร็จย้อนหลัง</p>
            </div>
            <a class="btn secondary small" href="<?= e(base_url('admin/equipment.php')) ?>">จัดการอุปกรณ์</a>
        </div>

        <form class="filter-bar" method="get">
            <select name="equipment_id">
                <option value="0">ทุกอุปกรณ์</option>
                <?php foreach ($equipmentList as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= $equipmentId === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= e($item['equipment_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn secondary small" type="submit">กรอง</button>
        </form>

        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>วันที่</th>
                    <th>อุปกรณ์</th>
                    <th>Action</th>
                    <th>จำนวน</th>
                    <th>ก่อน</th>
                    <th>หลัง</th>
                    <th>คำขอ</th>
                    <th>ผู้บันทึก</th>
                    <th>หมายเหตุ</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= e($log['created_at']) ?></td>
                        <td><?= e($log['equipment_name']) ?></td>
                        <td><span class="badge badge-info"><?= e($log['action']) ?></span></td>
                        <td><?= (int) $log['qty'] ?> <?= e($log['unit']) ?></td>
                        <td><?= (int) $log['before_available_qty'] ?></td>
                        <td><?= (int) $log['after_available_qty'] ?></td>
                        <td><?= e($log['request_no'] ?: '-') ?></td>
                        <td><?= e($log['created_by_name'] ?: '-') ?></td>
                        <td><?= e($log['note'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$logs): ?>
                    <tr><td colspan="9">ยังไม่มีประวัติ Stock</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="admin-panel action-panel">
        <h2>ปรับสต็อก</h2>
        <?php if (!$selectedEquipment): ?>
            <p>เลือกอุปกรณ์จากตัวกรองด้านซ้ายก่อนปรับสต็อก</p>
        <?php else: ?>
            <div class="stock-summary">
                <strong><?= e($selectedEquipment['equipment_name']) ?></strong>
                <span>พร้อมยืม <?= (int) $selectedEquipment['available_qty'] ?> <?= e($selectedEquipment['unit']) ?></span>
                <span>ชำรุด <?= (int) $selectedEquipment['damaged_qty'] ?> <?= e($selectedEquipment['unit']) ?></span>
            </div>
            <form class="grid" method="post" action="<?= e(base_url('admin/stock_adjust.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="equipment_id" value="<?= (int) $selectedEquipment['id'] ?>">
                <div class="field">
                    <label for="action">ประเภท</label>
                    <select id="action" name="action">
                        <option value="adjust">ปรับจำนวนพร้อมยืม</option>
                        <option value="damage">บันทึกชำรุด</option>
                        <option value="repair">ซ่อมเสร็จ</option>
                    </select>
                </div>
                <div class="field">
                    <label for="direction">ทิศทาง</label>
                    <select id="direction" name="direction">
                        <option value="plus">เพิ่ม</option>
                        <option value="minus">ลด</option>
                    </select>
                    <span class="help">ใช้กับประเภทปรับจำนวนพร้อมยืม</span>
                </div>
                <div class="field">
                    <label for="qty">จำนวน</label>
                    <input id="qty" name="qty" type="number" min="1" value="1" required>
                </div>
                <div class="field">
                    <label for="note">หมายเหตุ</label>
                    <textarea id="note" name="note"></textarea>
                </div>
                <button class="btn full" type="submit">บันทึกการปรับสต็อก</button>
            </form>
        <?php endif; ?>
    </aside>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
