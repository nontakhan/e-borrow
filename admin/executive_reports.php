<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$pageTitle = 'รายงานผู้บริหาร';
$activeMenu = 'executive';

$kpis = [
    'total_requests' => (int) $pdo->query('SELECT COUNT(*) FROM borrow_requests')->fetchColumn(),
    'borrowed' => (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'borrowed'")->fetchColumn(),
    'overdue' => (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'borrowed' AND due_date < CURDATE()")->fetchColumn(),
    'available' => (int) $pdo->query('SELECT COALESCE(SUM(available_qty), 0) FROM equipment WHERE status = "active"')->fetchColumn(),
];

$trendStmt = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS total
     FROM borrow_requests
     WHERE created_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
     ORDER BY month_key ASC"
);
$trendRows = $trendStmt->fetchAll();
$maxTrend = max(array_column($trendRows ?: [['total' => 1]], 'total'));

$popularStmt = $pdo->query(
    "SELECT e.equipment_name, SUM(bi.qty) AS total_qty, COUNT(DISTINCT br.id) AS request_count
     FROM borrow_items bi
     INNER JOIN equipment e ON e.id = bi.equipment_id
     INNER JOIN borrow_requests br ON br.id = bi.borrow_request_id
     GROUP BY e.id
     ORDER BY total_qty DESC, request_count DESC
     LIMIT 8"
);
$popularRows = $popularStmt->fetchAll();

$overdueStmt = $pdo->query(
    "SELECT br.request_no, br.borrower_name, br.borrower_department, br.due_date,
            DATEDIFF(CURDATE(), br.due_date) AS overdue_days
     FROM borrow_requests br
     WHERE br.status = 'borrowed' AND br.due_date < CURDATE()
     ORDER BY br.due_date ASC
     LIMIT 10"
);
$overdueRows = $overdueStmt->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="metric-grid">
    <div class="metric-card"><span>คำขอทั้งหมด</span><strong><?= $kpis['total_requests'] ?></strong></div>
    <div class="metric-card"><span>กำลังยืม</span><strong><?= $kpis['borrowed'] ?></strong></div>
    <div class="metric-card danger"><span>เกินกำหนด</span><strong><?= $kpis['overdue'] ?></strong></div>
    <div class="metric-card"><span>อุปกรณ์พร้อมยืม</span><strong><?= $kpis['available'] ?></strong></div>
</section>

<section class="analytics-grid">
    <div class="admin-panel">
        <div class="section-title">
            <h2>แนวโน้มคำขอ 6 เดือน</h2>
            <button class="btn secondary small" type="button" onclick="window.print()">Print</button>
        </div>
        <div class="trend-list">
            <?php foreach ($trendRows as $row): ?>
                <div class="trend-row">
                    <span><?= e($row['month_key']) ?></span>
                    <div class="trend-bar"><i style="width: <?= max(5, ((int) $row['total'] / max($maxTrend, 1)) * 100) ?>%"></i></div>
                    <strong><?= (int) $row['total'] ?></strong>
                </div>
            <?php endforeach; ?>
            <?php if (!$trendRows): ?>
                <p>ยังไม่มีข้อมูลคำขอ</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="admin-panel">
        <div class="section-title"><h2>อุปกรณ์ที่ถูกยืมบ่อย</h2></div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>อุปกรณ์</th><th>จำนวน</th><th>คำขอ</th></tr></thead>
                <tbody>
                <?php foreach ($popularRows as $row): ?>
                    <tr>
                        <td><?= e($row['equipment_name']) ?></td>
                        <td><?= (int) $row['total_qty'] ?></td>
                        <td><?= (int) $row['request_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$popularRows): ?>
                    <tr><td colspan="3">ยังไม่มีข้อมูล</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="admin-panel">
    <div class="section-title"><h2>ความเสี่ยงเกินกำหนดคืน</h2></div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
            <tr>
                <th>เลขคำขอ</th>
                <th>ผู้ยืม</th>
                <th>หน่วยงาน</th>
                <th>กำหนดคืน</th>
                <th>เกินกำหนด</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($overdueRows as $row): ?>
                <tr>
                    <td><?= e($row['request_no']) ?></td>
                    <td><?= e($row['borrower_name']) ?></td>
                    <td><?= e($row['borrower_department'] ?: '-') ?></td>
                    <td><?= e($row['due_date']) ?></td>
                    <td><span class="badge badge-danger"><?= (int) $row['overdue_days'] ?> วัน</span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$overdueRows): ?>
                <tr><td colspan="5">ไม่มีรายการเกินกำหนด</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
