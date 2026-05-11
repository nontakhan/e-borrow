<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'หมวดหมู่อุปกรณ์';
$activeMenu = 'categories';
$editId = (int) ($_GET['edit'] ?? 0);

$stmt = $pdo->query(
    "SELECT c.*, COUNT(e.id) AS equipment_count
     FROM categories c
     LEFT JOIN equipment e ON e.category_id = c.id
     GROUP BY c.id
     ORDER BY c.status ASC, c.category_name ASC"
);
$categories = $stmt->fetchAll();

$editing = null;
if ($editId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $editStmt->execute([$editId]);
    $editing = $editStmt->fetch() ?: null;
}

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="detail-layout master-layout">
    <div class="admin-panel">
        <div class="section-title">
            <h2>รายการหมวดหมู่</h2>
            <a class="btn secondary small" href="<?= e(base_url('admin/equipment.php')) ?>">ไปจัดการอุปกรณ์</a>
        </div>
        <?php if (($_GET['error'] ?? '') === 'used'): ?>
            <div class="admin-note danger"><p>ลบไม่ได้ เพราะหมวดหมู่นี้มีอุปกรณ์ใช้งานอยู่</p></div>
        <?php elseif (($_GET['deleted'] ?? '') === '1'): ?>
            <div class="admin-note"><p>ลบหมวดหมู่เรียบร้อยแล้ว</p></div>
        <?php endif; ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>หมวดหมู่</th>
                    <th>จำนวนอุปกรณ์</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= e($category['category_name']) ?></td>
                        <td><?= (int) $category['equipment_count'] ?></td>
                        <td><span class="badge <?= $category['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>"><?= $category['status'] === 'active' ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?></span></td>
                        <td class="row-actions">
                            <a class="table-link" href="<?= e(base_url('admin/categories.php?edit=' . (int) $category['id'])) ?>">แก้ไข</a>
                            <form method="post" action="<?= e(base_url('admin/category_action.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button class="link-button" type="submit"><?= $category['status'] === 'active' ? 'ปิด' : 'เปิด' ?></button>
                            </form>
                            <form method="post" action="<?= e(base_url('admin/category_action.php')) ?>" onsubmit="return confirm('ยืนยันการลบหมวดหมู่นี้?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="link-button danger-link" type="submit">ลบ</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$categories): ?>
                    <tr><td colspan="4">ยังไม่มีหมวดหมู่</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="admin-panel action-panel">
        <h2><?= $editing ? 'แก้ไขหมวดหมู่' : 'เพิ่มหมวดหมู่' ?></h2>
        <form class="grid" method="post" action="<?= e(base_url('admin/category_action.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="field">
                <label for="category_name">ชื่อหมวดหมู่</label>
                <input id="category_name" name="category_name" value="<?= e($editing['category_name'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label for="status">สถานะ</label>
                <select id="status" name="status">
                    <option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>เปิดใช้งาน</option>
                    <option value="inactive" <?= ($editing['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>ปิดใช้งาน</option>
                </select>
            </div>
            <button class="btn full" type="submit">บันทึก</button>
            <?php if ($editing): ?>
                <a class="btn secondary full" href="<?= e(base_url('admin/categories.php')) ?>">ยกเลิกแก้ไข</a>
            <?php endif; ?>
        </form>
    </aside>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
