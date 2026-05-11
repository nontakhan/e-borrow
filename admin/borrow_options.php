<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'ตัวเลือกฟอร์ม';
$activeMenu = 'borrow_options';
$type = 'department';
$editId = (int) ($_GET['edit'] ?? 0);

function option_value(array|object $row, string $key, int $index, mixed $default = ''): mixed
{
    if (is_object($row)) {
        return $row->{$key} ?? $default;
    }

    return $row[$key] ?? $row[$index] ?? $default;
}

ensure_borrow_option_tables($pdo);

$itemsStmt = $pdo->query(
    "SELECT id, option_name, status
     FROM borrow_departments
     ORDER BY status ASC, option_name ASC"
);
$options = $itemsStmt->fetchAll();

$editing = null;
if ($editId > 0) {
    $editStmt = $pdo->prepare(
        "SELECT id, option_name, status
         FROM borrow_departments
         WHERE id = ?
         LIMIT 1"
    );
    $editStmt->execute([$editId]);
    $editingRaw = $editStmt->fetch() ?: null;
    if ($editingRaw) {
        $editing = [
            'id' => (int) option_value($editingRaw, 'id', 0, 0),
            'option_name' => (string) option_value($editingRaw, 'option_name', 1, ''),
            'status' => option_value($editingRaw, 'status', 2, 'active') === 'active' ? 'active' : 'inactive',
        ];
    }
}

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="detail-layout master-layout">
    <div class="admin-panel">
        <div class="section-title">
            <div>
                <h2>ตัวเลือกในฟอร์มยืม</h2>
                <p>จัดการรายการที่แสดงในช่องหน่วยงาน/กลุ่มสาระบนหน้าแรก</p>
            </div>
        </div>
        <?php if (($_GET['error'] ?? '') === 'used'): ?>
            <div class="admin-note danger"><p>ลบไม่ได้ เพราะรายการนี้เคยถูกใช้ในคำขอยืมแล้ว</p></div>
        <?php elseif (($_GET['deleted'] ?? '') === '1'): ?>
            <div class="admin-note"><p>ลบรายการเรียบร้อยแล้ว</p></div>
        <?php endif; ?>
        <div class="table-wrap" style="margin-top:16px">
            <table class="admin-table">
                <thead>
                <tr>
                    <th><?= e(borrow_option_label($type)) ?></th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($options as $item): ?>
                    <?php $itemId = (int) option_value($item, 'id', 0, 0); ?>
                    <?php $itemName = (string) option_value($item, 'option_name', 1, ''); ?>
                    <?php $itemStatus = option_value($item, 'status', 2, 'active') === 'active' ? 'active' : 'inactive'; ?>
                    <tr>
                        <td><?= e($itemName) ?></td>
                        <td><span class="badge <?= $itemStatus === 'active' ? 'badge-success' : 'badge-muted' ?>"><?= $itemStatus === 'active' ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?></span></td>
                        <td class="row-actions">
                            <a class="table-link" href="<?= e(base_url('admin/borrow_options.php?edit=' . $itemId)) ?>">แก้ไข</a>
                            <form method="post" action="<?= e(base_url('admin/borrow_option_action.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $itemId ?>">
                                <input type="hidden" name="type" value="<?= e($type) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button class="link-button" type="submit"><?= $itemStatus === 'active' ? 'ปิด' : 'เปิด' ?></button>
                            </form>
                            <form method="post" action="<?= e(base_url('admin/borrow_option_action.php')) ?>" onsubmit="return confirm('ยืนยันการลบรายการนี้?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $itemId ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="link-button danger-link" type="submit">ลบ</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$options): ?>
                    <tr><td colspan="3">ยังไม่มีตัวเลือก</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="admin-panel action-panel">
        <h2><?= $editing ? 'แก้ไข' : 'เพิ่ม' ?><?= e(borrow_option_label($type)) ?></h2>
        <form class="grid" method="post" action="<?= e(base_url('admin/borrow_option_action.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <div class="field">
                <label for="option_name">ชื่อรายการ</label>
                <input id="option_name" name="option_name" value="<?= e($editing['option_name'] ?? '') ?>" required>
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
                <a class="btn secondary full" href="<?= e(base_url('admin/borrow_options.php')) ?>">ยกเลิกแก้ไข</a>
            <?php endif; ?>
        </form>
    </aside>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
