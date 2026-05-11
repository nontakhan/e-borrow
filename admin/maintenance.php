<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/maintenance.php';

require_role('admin');

$pageTitle = 'ศูนย์ดูแลระบบ';
$activeMenu = 'maintenance';
$checks = maintenance_checks($pdo);
$okCount = count(array_filter($checks, static fn (array $check): bool => $check['status'] === 'ok'));
$warningCount = count(array_filter($checks, static fn (array $check): bool => $check['status'] === 'warning'));
$dangerCount = count(array_filter($checks, static fn (array $check): bool => $check['status'] === 'danger'));

$lastBackup = 'ยังไม่มีข้อมูล';
$backupDir = __DIR__ . '/../storage/backups';
if (is_dir($backupDir)) {
    $files = glob($backupDir . '/*.sql') ?: [];
    if ($files) {
        rsort($files);
        $lastBackup = date('Y-m-d H:i:s', filemtime($files[0]));
    }
}

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="metric-grid">
    <div class="metric-card"><span>Health OK</span><strong><?= $okCount ?></strong></div>
    <div class="metric-card"><span>Warning</span><strong><?= $warningCount ?></strong></div>
    <div class="metric-card danger"><span>Critical</span><strong><?= $dangerCount ?></strong></div>
    <div class="metric-card"><span>Backup ล่าสุด</span><strong class="metric-small"><?= e($lastBackup) ?></strong></div>
</section>

<?php if (isset($_GET['cleanup'])): ?>
    <section class="admin-note"><p>ดำเนินการ cleanup แล้ว</p></section>
<?php endif; ?>

<section class="maintenance-grid">
    <div class="admin-panel">
        <div class="section-title">
            <div>
                <h2>System Health</h2>
                <p>ตรวจความพร้อมก่อนใช้งานจริงและก่อนส่งมอบ</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>รายการตรวจ</th><th>สถานะ</th><th>รายละเอียด</th></tr></thead>
                <tbody>
                <?php foreach ($checks as $check): ?>
                    <tr>
                        <td><?= e($check['label']) ?></td>
                        <td><span class="badge <?= e(health_status_class($check['status'])) ?>"><?= e($check['status']) ?></span></td>
                        <td><?= e($check['detail']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="admin-panel action-panel">
        <h2>Backup & Export</h2>
        <a class="btn full" href="<?= e(base_url('admin/backup_download.php?type=data')) ?>">ดาวน์โหลด SQL</a>
        <a class="btn secondary full" href="<?= e(base_url('admin/backup_download.php?type=schema')) ?>">ดาวน์โหลด Schema</a>
        <a class="btn secondary full" href="<?= e(base_url('admin/backup_download.php?type=master')) ?>">Export ข้อมูลหลัก</a>
        <p>ไฟล์ SQL จะสร้างจากข้อมูลปัจจุบันที่ PHP อ่านได้ เหมาะสำหรับสำรองเบื้องต้นก่อนย้ายเครื่องหรืออัปเดตระบบ</p>
    </aside>
</section>

<section class="maintenance-grid">
    <div class="admin-panel">
        <div class="section-title"><h2>Maintenance Checklist</h2></div>
        <div class="checklist-box">
            <label class="check-row"><input type="checkbox" checked disabled><span>Import `database/schema.sql` หลัง deploy หรืออัปเดต phase ใหม่</span></label>
            <label class="check-row"><input type="checkbox" checked disabled><span>เปลี่ยนรหัสผ่าน admin เริ่มต้น `admin123` ก่อนใช้งานจริง</span></label>
            <label class="check-row"><input type="checkbox" checked disabled><span>ตรวจ `config/database.php` ให้ตรงกับเครื่อง production</span></label>
            <label class="check-row"><input type="checkbox" checked disabled><span>เปิด PHP cURL ถ้าต้องใช้ Telegram notification</span></label>
            <label class="check-row"><input type="checkbox" checked disabled><span>สำรองฐานข้อมูลก่อนลบ log หรือย้ายเครื่อง</span></label>
        </div>
    </div>

    <div class="admin-panel">
        <div class="section-title"><h2>Data Cleanup</h2></div>
        <form class="grid" method="post" action="<?= e(base_url('admin/maintenance_action.php')) ?>">
            <?= csrf_field() ?>
            <label class="check-row"><input type="checkbox" name="clear_skipped_notifications"><span>ลบ notification log ที่เป็น skipped และเก่ากว่า 30 วัน</span></label>
            <label class="check-row"><input type="checkbox" name="clear_old_audit_logs"><span>ลบ audit log ที่เก่ากว่า 180 วัน</span></label>
            <label class="check-row"><input type="checkbox" name="clear_old_success_notifications"><span>ลบ notification success ที่เก่ากว่า 90 วัน</span></label>
            <button class="btn danger" type="submit">ดำเนินการ Cleanup</button>
        </form>
    </div>
</section>

<section class="admin-panel">
    <div class="section-title"><h2>คู่มือติดตั้งแบบย่อ</h2></div>
    <div class="setup-steps">
        <div><strong>1</strong><span>เปิด Apache และ MySQL ใน XAMPP</span></div>
        <div><strong>2</strong><span>Import [database/schema.sql](C:/xampp/htdocs/e-Borrow/database/schema.sql) เข้า MySQL</span></div>
        <div><strong>3</strong><span>ตรวจค่า DB ใน [config/database.php](C:/xampp/htdocs/e-Borrow/config/database.php)</span></div>
        <div><strong>4</strong><span>เข้า admin ด้วย `admin / admin123` แล้วเปลี่ยนรหัสผ่าน</span></div>
        <div><strong>5</strong><span>ตั้งค่า Telegram และลองส่งทดสอบในศูนย์แจ้งเตือน</span></div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
