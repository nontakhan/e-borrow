<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$pageTitle = 'ตั้งค่าแจ้งเตือน';
$activeMenu = 'settings';
$rows = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
$settings = [];
foreach ($rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="detail-layout master-layout">
    <div class="admin-panel">
        <div class="section-title">
            <div>
                <h2>ตั้งค่าแจ้งเตือน</h2>
                <p>เตรียมค่าพื้นฐานสำหรับ Telegram Bot ใน Version 2</p>
            </div>
        </div>
        <?php if (isset($_GET['saved'])): ?>
            <div class="admin-note"><p>บันทึกการตั้งค่าแล้ว</p></div>
        <?php endif; ?>
        <form class="grid" method="post" action="<?= e(base_url('admin/settings_action.php')) ?>">
            <?= csrf_field() ?>
            <label class="check-row">
                <input type="checkbox" name="telegram_enabled" <?= ($settings['telegram_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                <span>เปิดใช้ Telegram notification</span>
            </label>
            <div class="field">
                <label for="telegram_bot_token">Telegram Bot Token</label>
                <input id="telegram_bot_token" name="telegram_bot_token" value="<?= e($settings['telegram_bot_token'] ?? '') ?>" autocomplete="off">
            </div>
            <div class="field">
                <label for="telegram_chat_id">Telegram Chat ID</label>
                <input id="telegram_chat_id" name="telegram_chat_id" value="<?= e($settings['telegram_chat_id'] ?? '') ?>">
            </div>
            <label class="check-row">
                <input type="checkbox" name="notify_new_request" <?= ($settings['notify_new_request'] ?? '1') === '1' ? 'checked' : '' ?>>
                <span>แจ้งเตือนเมื่อมีคำขอยืมใหม่</span>
            </label>
            <label class="check-row">
                <input type="checkbox" name="notify_overdue" <?= ($settings['notify_overdue'] ?? '1') === '1' ? 'checked' : '' ?>>
                <span>แจ้งเตือนรายการเกินกำหนดคืน</span>
            </label>
            <button class="btn" type="submit">บันทึกการตั้งค่า</button>
        </form>
    </div>
    <aside class="admin-panel action-panel">
        <h2>สถานะการเชื่อมต่อ</h2>
        <p>Phase นี้บันทึกค่าการตั้งค่าไว้ก่อน ยังไม่ยิงข้อความออก Telegram จริง เพื่อหลีกเลี่ยงการใช้ network/token ผิดพลาดในเครื่องพัฒนา</p>
        <div class="stock-summary">
            <strong><?= ($settings['telegram_enabled'] ?? '0') === '1' ? 'พร้อมเปิดใช้งาน' : 'ยังไม่เปิดใช้งาน' ?></strong>
            <span>Token: <?= !empty($settings['telegram_bot_token']) ? 'ตั้งค่าแล้ว' : 'ยังไม่ตั้งค่า' ?></span>
            <span>Chat ID: <?= !empty($settings['telegram_chat_id']) ? 'ตั้งค่าแล้ว' : 'ยังไม่ตั้งค่า' ?></span>
        </div>
    </aside>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
