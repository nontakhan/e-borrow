<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');
$pageTitle = 'ผู้ใช้ระบบ';
$activeMenu = 'users';
$editId = (int) ($_GET['edit'] ?? 0);

$stmt = $pdo->query(
    "SELECT a.*,
            (SELECT al.created_at FROM audit_logs al WHERE al.admin_id = a.id ORDER BY al.created_at DESC LIMIT 1) AS last_action_at,
            (SELECT al.action FROM audit_logs al WHERE al.admin_id = a.id ORDER BY al.created_at DESC LIMIT 1) AS last_action
     FROM admins a
     ORDER BY a.status ASC, a.role ASC, a.fullname ASC"
);
$users = $stmt->fetchAll();

$editing = null;
if ($editId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
    $editStmt->execute([$editId]);
    $editing = $editStmt->fetch() ?: null;
}

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="detail-layout master-layout">
    <div class="admin-panel">
        <div class="section-title">
            <div>
                <h2>บัญชีเจ้าหน้าที่</h2>
                <p>จัดการสิทธิ์ผู้ดูแลระบบและเจ้าหน้าที่ IT</p>
            </div>
            <a class="btn small" href="<?= e(base_url('admin/users.php')) ?>">เพิ่มผู้ใช้</a>
        </div>
        <?php if (($_GET['error'] ?? '') === 'used'): ?>
            <div class="admin-note danger"><p>ลบไม่ได้ เพราะผู้ใช้นี้มีประวัติการทำงานหรือถูกอ้างอิงในคำขอแล้ว</p></div>
        <?php elseif (($_GET['error'] ?? '') === 'self'): ?>
            <div class="admin-note danger"><p>ลบบัญชีที่กำลังใช้งานอยู่ไม่ได้</p></div>
        <?php elseif (($_GET['deleted'] ?? '') === '1'): ?>
            <div class="admin-note"><p>ลบผู้ใช้เรียบร้อยแล้ว</p></div>
        <?php endif; ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>ชื่อ</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>สถานะ</th>
                    <th>Action ล่าสุด</th>
                    <th>จัดการ</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['fullname']) ?></td>
                        <td><?= e($user['username']) ?></td>
                        <td><span class="badge badge-info"><?= e($user['role']) ?></span></td>
                        <td><span class="badge <?= $user['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>"><?= $user['status'] === 'active' ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?></span></td>
                        <td><?= e(($user['last_action'] ?: '-') . ($user['last_action_at'] ? ' / ' . $user['last_action_at'] : '')) ?></td>
                        <td class="row-actions">
                            <a class="table-link" href="<?= e(base_url('admin/users.php?edit=' . (int) $user['id'])) ?>">แก้ไข</a>
                            <?php if ((int) $user['id'] !== (int) $admin['id']): ?>
                                <form method="post" action="<?= e(base_url('admin/user_action.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button class="link-button" type="submit"><?= $user['status'] === 'active' ? 'ปิด' : 'เปิด' ?></button>
                            </form>
                                <form method="post" action="<?= e(base_url('admin/user_action.php')) ?>" onsubmit="return confirm('ยืนยันการลบผู้ใช้นี้?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="link-button danger-link" type="submit">ลบ</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="admin-panel action-panel">
        <h2><?= $editing ? 'แก้ไขผู้ใช้' : 'เพิ่มผู้ใช้' ?></h2>
        <form class="grid" method="post" action="<?= e(base_url('admin/user_action.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="field">
                <label for="fullname">ชื่อ-สกุล</label>
                <input id="fullname" name="fullname" value="<?= e($editing['fullname'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" value="<?= e($editing['username'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label for="password">Password <?= $editing ? '(เว้นว่างถ้าไม่เปลี่ยน)' : '' ?></label>
                <input id="password" name="password" type="password" <?= $editing ? '' : 'required' ?>>
            </div>
            <div class="grid two compact">
                <div class="field">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <option value="staff" <?= ($editing['role'] ?? 'staff') === 'staff' ? 'selected' : '' ?>>staff</option>
                        <option value="admin" <?= ($editing['role'] ?? '') === 'admin' ? 'selected' : '' ?>>admin</option>
                    </select>
                </div>
                <div class="field">
                    <label for="status">สถานะ</label>
                    <select id="status" name="status">
                        <option value="active" <?= ($editing['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>เปิด</option>
                        <option value="inactive" <?= ($editing['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>ปิด</option>
                    </select>
                </div>
            </div>
            <button class="btn full" type="submit">บันทึก</button>
            <?php if ($editing): ?>
                <a class="btn secondary full" href="<?= e(base_url('admin/users.php')) ?>">ยกเลิกแก้ไข</a>
            <?php endif; ?>
        </form>
    </aside>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
