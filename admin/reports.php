<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/report_data.php';

$pageTitle = 'รายงาน';
$activeMenu = 'reports';
$type = trim((string) ($_GET['type'] ?? 'borrow_return'));
$startDate = trim((string) ($_GET['start_date'] ?? ''));
$endDate = trim((string) ($_GET['end_date'] ?? ''));
$keyword = trim((string) ($_GET['keyword'] ?? ''));
$report = fetch_report($pdo, $type, $startDate, $endDate, $keyword);
$rows = $report['rows'];
$columns = $rows ? array_keys($rows[0]) : [];

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="admin-panel">
    <div class="section-title">
        <div>
            <h2><?= e($report['title']) ?></h2>
            <p>กรองข้อมูลตามช่วงวันที่ สถานะ ผู้ยืม หรือหน่วยงาน แล้ว export เป็น CSV ได้</p>
        </div>
        <div class="actions inline-actions">
            <a class="btn secondary small" href="<?= e(base_url('admin/export_report.php?' . http_build_query(array_merge($_GET, ['format' => 'csv'])))) ?>">CSV</a>
            <a class="btn small" href="<?= e(base_url('admin/export_report.php?' . http_build_query(array_merge($_GET, ['format' => 'xls'])))) ?>">Excel</a>
            <button class="btn secondary small" type="button" onclick="window.print()">Print</button>
        </div>
    </div>

    <form class="filter-bar" method="get">
        <select name="type">
            <?php foreach (report_types() as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="start_date" value="<?= e($startDate) ?>">
        <input type="date" name="end_date" value="<?= e($endDate) ?>">
        <input name="keyword" value="<?= e($keyword) ?>" placeholder="ค้นหาผู้ยืมหรือหน่วยงาน">
        <button class="btn secondary small" type="submit">แสดงรายงาน</button>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
            <tr>
                <?php foreach ($columns as $column): ?>
                    <th><?= e($column) ?></th>
                <?php endforeach; ?>
                <?php if (!$columns): ?>
                    <th>ผลลัพธ์</th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($row as $value): ?>
                        <td><?= e((string) $value) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= max(count($columns), 1) ?>">ไม่พบข้อมูลรายงาน</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
