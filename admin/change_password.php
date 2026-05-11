<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();
$pageTitle = 'เปลี่ยนรหัสผ่าน';
$activeMenu = '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $admin['id']]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
        $error = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
    } elseif (strlen($newPassword) < 8) {
        $error = 'รหัสผ่านใหม่ควรมีอย่างน้อย 8 ตัวอักษร';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'ยืนยันรหัสผ่านไม่ตรงกัน';
    } else {
        $update = $pdo->prepare('UPDATE admins SET password_hash = ?, updated_at = NOW() WHERE id = ?');
        $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $admin['id']]);
        log_audit($pdo, 'change_password', (int) $admin['id'], null, null, 'self');
        $success = 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว';
    }
}

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="admin-panel narrow-panel">
    <h2>เปลี่ยนรหัสผ่าน</h2>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($success): ?><div class="admin-note"><p><?= e($success) ?></p></div><?php endif; ?>
    <form class="grid" method="post">
        <?= csrf_field() ?>
        <div class="field">
            <label for="current_password">รหัสผ่านปัจจุบัน</label>
            <input id="current_password" name="current_password" type="password" required>
        </div>
        <div class="field">
            <label for="new_password">รหัสผ่านใหม่</label>
            <input id="new_password" name="new_password" type="password" minlength="8" required>
        </div>
        <div class="field">
            <label for="confirm_password">ยืนยันรหัสผ่านใหม่</label>
            <input id="confirm_password" name="confirm_password" type="password" minlength="8" required>
        </div>
        <button class="btn" type="submit">บันทึกรหัสผ่านใหม่</button>
    </form>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
