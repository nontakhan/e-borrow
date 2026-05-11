<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'จัดการอุปกรณ์';
$activeMenu = 'equipment';
$editId = (int) ($_GET['edit'] ?? 0);
$categoryFilter = (int) ($_GET['category_id'] ?? 0);
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$categoryStmt = $pdo->query('SELECT * FROM categories ORDER BY status ASC, category_name ASC');
$categories = $categoryStmt->fetchAll();

$where = [];
$params = [];
if ($categoryFilter > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $categoryFilter;
}
if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $where[] = 'e.status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT e.*, c.category_name
     FROM equipment e
     LEFT JOIN categories c ON c.id = e.category_id
     {$whereSql}
     ORDER BY e.status ASC, e.equipment_name ASC"
);
$stmt->execute($params);
$equipment = $stmt->fetchAll();

$editing = null;
if ($editId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ? LIMIT 1');
    $editStmt->execute([$editId]);
    $editing = $editStmt->fetch() ?: null;
}

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="detail-layout equipment-layout">
    <div class="admin-panel">
        <div class="section-title">
            <div>
                <h2>รายการอุปกรณ์</h2>
                <p>จัดการจำนวนรวม จำนวนพร้อมยืม จำนวนถูกยืม และสถานะการให้ยืม</p>
            </div>
            <a class="btn small" href="<?= e(base_url('admin/equipment.php')) ?>">เพิ่มอุปกรณ์</a>
        </div>
        <?php if (($_GET['error'] ?? '') === 'used'): ?>
            <div class="admin-note danger"><p>ลบไม่ได้ เพราะอุปกรณ์นี้มีประวัติการยืมหรือประวัติ Stock แล้ว</p></div>
        <?php elseif (($_GET['deleted'] ?? '') === '1'): ?>
            <div class="admin-note"><p>ลบอุปกรณ์เรียบร้อยแล้ว</p></div>
        <?php endif; ?>

        <form class="filter-bar" method="get">
            <select name="category_id">
                <option value="0">ทุกหมวดหมู่</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryFilter === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">ทุกสถานะ</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>เปิดใช้งาน</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>ปิดใช้งาน</option>
            </select>
            <button class="btn secondary small" type="submit">กรอง</button>
        </form>

        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>อุปกรณ์</th>
                    <th>หมวดหมู่</th>
                    <th>ทั้งหมด</th>
                    <th>พร้อมยืม</th>
                    <th>ถูกยืม</th>
                    <th>ชำรุด</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($equipment as $item): ?>
                    <tr>
                        <td>
                            <div class="equipment-name-cell">
                                <?php if (!empty($item['image_path'])): ?>
                                    <img src="<?= e(base_url($item['image_path'])) ?>" alt="">
                                <?php else: ?>
                                    <span class="thumb-placeholder">IT</span>
                                <?php endif; ?>
                                <strong><?= e($item['equipment_name']) ?></strong>
                            </div>
                        </td>
                        <td><?= e($item['category_name'] ?: '-') ?></td>
                        <td><?= (int) $item['total_qty'] ?> <?= e($item['unit']) ?></td>
                        <td><?= (int) $item['available_qty'] ?></td>
                        <td><?= (int) $item['borrowed_qty'] ?></td>
                        <td><?= (int) $item['damaged_qty'] ?></td>
                        <td><span class="badge <?= $item['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>"><?= $item['status'] === 'active' ? 'เปิดให้ยืม' : 'ปิดให้ยืม' ?></span></td>
                        <td class="row-actions">
                            <a class="table-link" href="<?= e(base_url('admin/equipment.php?edit=' . (int) $item['id'])) ?>">แก้ไข</a>
                            <form method="post" action="<?= e(base_url('admin/equipment_action.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button class="link-button" type="submit"><?= $item['status'] === 'active' ? 'ปิด' : 'เปิด' ?></button>
                            </form>
                            <form method="post" action="<?= e(base_url('admin/equipment_action.php')) ?>" onsubmit="return confirm('ยืนยันการลบอุปกรณ์นี้?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="link-button danger-link" type="submit">ลบ</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$equipment): ?>
                    <tr><td colspan="8">ไม่พบอุปกรณ์</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="admin-panel action-panel">
        <h2><?= $editing ? 'แก้ไขอุปกรณ์' : 'เพิ่มอุปกรณ์' ?></h2>
        <form class="grid" method="post" enctype="multipart/form-data" action="<?= e(base_url('admin/equipment_action.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="field">
                <label for="equipment_name">ชื่ออุปกรณ์</label>
                <input id="equipment_name" name="equipment_name" value="<?= e($editing['equipment_name'] ?? '') ?>" required>
            </div>
            <div class="grid two compact">
                <div class="field">
                    <label for="category_id">หมวดหมู่</label>
                    <select id="category_id" name="category_id">
                        <option value="0">ไม่ระบุ</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (int) ($editing['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                                <?= e($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="unit">หน่วยนับ</label>
                    <input id="unit" name="unit" value="<?= e($editing['unit'] ?? 'ชิ้น') ?>" required>
                </div>
            </div>
            <div class="grid two compact">
                <div class="field">
                    <label for="total_qty">ทั้งหมด</label>
                    <input id="total_qty" name="total_qty" type="number" min="0" value="<?= (int) ($editing['total_qty'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label for="available_qty">พร้อมยืม</label>
                    <input id="available_qty" name="available_qty" type="number" min="0" value="<?= (int) ($editing['available_qty'] ?? 0) ?>">
                </div>
            </div>
            <div class="grid two compact">
                <div class="field">
                    <label for="borrowed_qty">ถูกยืม</label>
                    <input id="borrowed_qty" name="borrowed_qty" type="number" min="0" value="<?= (int) ($editing['borrowed_qty'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label for="damaged_qty">ชำรุด</label>
                    <input id="damaged_qty" name="damaged_qty" type="number" min="0" value="<?= (int) ($editing['damaged_qty'] ?? 0) ?>">
                </div>
            </div>
            <div class="field">
                <label for="status">สถานะ</label>
                <select id="status" name="status">
                    <option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>เปิดให้ยืม</option>
                    <option value="inactive" <?= ($editing['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>ปิดให้ยืม</option>
                </select>
            </div>
            <div class="field">
                <label for="image">รูปภาพ</label>
                <input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp">
                <?php if (!empty($editing['image_path'])): ?>
                    <span class="help">มีรูปภาพแล้ว: <?= e($editing['image_path']) ?></span>
                <?php endif; ?>
            </div>
            <div class="field">
                <label for="note">หมายเหตุ</label>
                <textarea id="note" name="note"><?= e($editing['note'] ?? '') ?></textarea>
            </div>
            <button class="btn full" type="submit">บันทึก</button>
            <?php if ($editing): ?>
                <a class="btn secondary full" href="<?= e(base_url('admin/equipment.php')) ?>">ยกเลิกแก้ไข</a>
                <a class="btn secondary full" href="<?= e(base_url('admin/stock_logs.php?equipment_id=' . (int) $editing['id'])) ?>">ดูประวัติ Stock</a>
            <?php endif; ?>
        </form>
    </aside>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
