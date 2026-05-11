<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'ปฏิทินการยืม';
$activeMenu = 'calendar';
$month = trim((string) ($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));
$stmt = $pdo->prepare(
    "SELECT br.id, br.request_no, br.borrower_name, br.borrow_date, br.due_date, br.status,
            GROUP_CONCAT(CONCAT(e.equipment_name, ' ', bi.qty, ' ', e.unit) ORDER BY bi.id SEPARATOR ', ') AS items
     FROM borrow_requests br
     LEFT JOIN borrow_items bi ON bi.borrow_request_id = br.id
     LEFT JOIN equipment e ON e.id = bi.equipment_id
     WHERE br.borrow_date <= ? AND br.due_date >= ?
     GROUP BY br.id
     ORDER BY br.borrow_date ASC, br.id ASC"
);
$stmt->execute([$end, $start]);
$events = $stmt->fetchAll();
$eventsJson = json_encode($events, JSON_UNESCAPED_UNICODE);

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="calendar-toolbar admin-panel">
    <div>
        <h2><?= e(date('F Y', strtotime($start))) ?></h2>
        <p>ดูช่วงเวลายืม-คืนตามปฏิทิน และเปิดรายละเอียดคำขอได้ทันที</p>
    </div>
    <form class="calendar-controls" method="get">
        <input type="month" name="month" value="<?= e($month) ?>">
        <button class="btn secondary small" type="submit">แสดงเดือน</button>
        <a class="btn secondary small" href="<?= e(base_url('admin/calendar.php')) ?>">เดือนนี้</a>
        <button class="btn secondary small" type="button" onclick="window.print()">Print</button>
        <a class="btn small" href="<?= e(base_url('admin/export_report.php?type=borrow_return&start_date=' . urlencode($start) . '&end_date=' . urlencode($end))) ?>">Export</a>
    </form>
</section>

<section class="calendar-layout">
    <div class="admin-panel">
        <div class="calendar-grid" id="calendarGrid" data-month="<?= e($month) ?>"></div>
    </div>
    <aside class="admin-panel action-panel calendar-detail" id="calendarDetail">
        <h2>รายละเอียดรายการ</h2>
        <p>เลือก event ในปฏิทินเพื่อดูรายละเอียดคำขอ</p>
    </aside>
</section>

<script>
window.calendarEvents = <?= $eventsJson ?: '[]' ?>;
</script>
<script src="<?= e(base_url('assets/js/calendar.js')) ?>" defer></script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
