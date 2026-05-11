<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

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

echo json_encode([
    'success' => true,
    'month' => $month,
    'events' => $stmt->fetchAll(),
], JSON_UNESCAPED_UNICODE);
