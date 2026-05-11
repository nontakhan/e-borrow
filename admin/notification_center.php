<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/report_data.php';

require_role('admin');

$pageTitle = 'ศูนย์แจ้งเตือนและส่งออก';
$activeMenu = 'notifications';
$settings = get_settings($pdo);

$summary = [
    'success' => 0,
    'failed' => 0,
    'skipped' => 0,
    'overdue' => 0,
];

try {
    $rows = $pdo->query('SELECT status, COUNT(*) AS total FROM notification_logs GROUP BY status')->fetchAll();
    foreach ($rows as $row) {
        $summary[$row['status']] = (int) $row['total'];
    }
    $summary['overdue'] = (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'borrowed' AND due_date < CURDATE()")->fetchColumn();
    $logRows = $pdo->query(
        "SELECT nl.*, br.request_no
         FROM notification_logs nl
         LEFT JOIN borrow_requests br ON br.id = nl.borrow_request_id
         ORDER BY nl.created_at DESC
         LIMIT 100"
    )->fetchAll();
    $overdueRows = $pdo->query(
        "SELECT request_no, borrower_name, due_date, DATEDIFF(CURDATE(), due_date) AS overdue_days
         FROM borrow_requests
         WHERE status = 'borrowed' AND due_date < CURDATE()
         ORDER BY due_date ASC
         LIMIT 10"
    )->fetchAll();
} catch (Throwable) {
    $logRows = [];
    $overdueRows = [];
}

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="metric-grid">
    <div class="metric-card"><span>แจ้งเตือนสำเร็จ</span><strong><?= $summary['success'] ?></strong></div>
    <div class="metric-card danger"><span>ส่งไม่สำเร็จ</span><strong><?= $summary['failed'] ?></strong></div>
    <div class="metric-card"><span>ข้ามการส่ง</span><strong><?= $summary['skipped'] ?></strong></div>
    <div class="metric-card danger"><span>เกินกำหนดรอแจ้ง</span><strong><?= $summary['overdue'] ?></strong></div>
</section>

<section class="notification-grid">
    <div class="admin-panel">
        <div class="section-title">
            <div>
                <h2>Telegram Settings</h2>
                <p>ตั้งค่าการแจ้งเตือนและส่งข้อความทดสอบ</p>
            </div>
        </div>
        <?php if (isset($_GET['tested'])): ?>
            <div class="admin-note"><p>ส่งข้อความทดสอบแล้ว ตรวจผลลัพธ์ได้ในประวัติการแจ้งเตือน</p></div>
        <?php endif; ?>
        <form class="grid" method="post" action="<?= e(base_url('admin/settings_action.php')) ?>">
            <?= csrf_field() ?>
            <label class="check-row"><input type="checkbox" name="telegram_enabled" <?= ($settings['telegram_enabled'] ?? '0') === '1' ? 'checked' : '' ?>><span>เปิดใช้ Telegram</span></label>
            <div class="grid two compact">
                <div class="field">
                    <label>Bot Token</label>
                    <input name="telegram_bot_token" value="<?= e($settings['telegram_bot_token'] ?? '') ?>" autocomplete="off">
                </div>
                <div class="field">
                    <label>Chat ID</label>
                    <input name="telegram_chat_id" value="<?= e($settings['telegram_chat_id'] ?? '') ?>">
                </div>
            </div>
            <div class="notification-toggles">
                <label class="check-row"><input type="checkbox" name="notify_new_request" <?= ($settings['notify_new_request'] ?? '1') === '1' ? 'checked' : '' ?>><span>คำขอใหม่</span></label>
                <label class="check-row"><input type="checkbox" name="notify_request_approved" <?= ($settings['notify_request_approved'] ?? '1') === '1' ? 'checked' : '' ?>><span>อนุมัติ</span></label>
                <label class="check-row"><input type="checkbox" name="notify_request_rejected" <?= ($settings['notify_request_rejected'] ?? '1') === '1' ? 'checked' : '' ?>><span>ปฏิเสธ</span></label>
                <label class="check-row"><input type="checkbox" name="notify_request_issued" <?= ($settings['notify_request_issued'] ?? '1') === '1' ? 'checked' : '' ?>><span>จ่ายอุปกรณ์</span></label>
                <label class="check-row"><input type="checkbox" name="notify_request_returned" <?= ($settings['notify_request_returned'] ?? '1') === '1' ? 'checked' : '' ?>><span>คืนอุปกรณ์</span></label>
                <label class="check-row"><input type="checkbox" name="notify_overdue" <?= ($settings['notify_overdue'] ?? '1') === '1' ? 'checked' : '' ?>><span>เกินกำหนด</span></label>
            </div>
            <div class="actions inline-actions">
                <button class="btn" type="submit">บันทึก</button>
            </div>
        </form>
        <form method="post" action="<?= e(base_url('admin/notification_test.php')) ?>">
            <?= csrf_field() ?>
            <button class="btn secondary" type="submit">ทดสอบแจ้งเตือน</button>
        </form>
    </div>

    <div class="admin-panel">
        <div class="section-title"><h2>Export Center</h2></div>
        <form class="grid" method="get" action="<?= e(base_url('admin/export_report.php')) ?>">
            <div class="field">
                <label>ประเภทรายงาน</label>
                <select name="type">
                    <?php foreach (report_types() as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid two compact">
                <div class="field"><label>เริ่มวันที่</label><input type="date" name="start_date"></div>
                <div class="field"><label>ถึงวันที่</label><input type="date" name="end_date"></div>
            </div>
            <div class="actions inline-actions">
                <button class="btn secondary" name="format" value="csv" type="submit">CSV</button>
                <button class="btn" name="format" value="xls" type="submit">Excel</button>
                <button class="btn secondary" type="button" onclick="window.print()">Print</button>
            </div>
        </form>
    </div>
</section>

<section class="notification-grid">
    <div class="admin-panel">
        <div class="section-title"><h2>ประวัติการแจ้งเตือน</h2></div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>วันที่</th><th>Event</th><th>เลขคำขอ</th><th>Status</th><th>Response</th></tr></thead>
                <tbody>
                <?php foreach ($logRows as $log): ?>
                    <tr>
                        <td><?= e($log['created_at']) ?></td>
                        <td><?= e($log['event_type']) ?></td>
                        <td><?= e($log['request_no'] ?: '-') ?></td>
                        <td><span class="badge <?= $log['status'] === 'success' ? 'badge-success' : ($log['status'] === 'failed' ? 'badge-danger' : 'badge-muted') ?>"><?= e($log['status']) ?></span></td>
                        <td><?= e(mb_strimwidth((string) $log['response'], 0, 120, '...')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$logRows): ?>
                    <tr><td colspan="5">ยังไม่มีประวัติการแจ้งเตือน</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-panel">
        <div class="section-title"><h2>รายการเกินกำหนดรอแจ้ง</h2></div>
        <div class="grid">
            <?php foreach ($overdueRows as $row): ?>
                <div class="admin-note danger">
                    <span><?= e($row['request_no']) ?></span>
                    <p><?= e($row['borrower_name']) ?> เกิน <?= (int) $row['overdue_days'] ?> วัน</p>
                </div>
            <?php endforeach; ?>
            <?php if (!$overdueRows): ?>
                <p>ไม่มีรายการเกินกำหนด</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
