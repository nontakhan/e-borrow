<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/report_data.php';

$admin = require_admin();
$type = trim((string) ($_GET['type'] ?? 'borrow_return'));
$startDate = trim((string) ($_GET['start_date'] ?? ''));
$endDate = trim((string) ($_GET['end_date'] ?? ''));
$keyword = trim((string) ($_GET['keyword'] ?? ''));
$format = trim((string) ($_GET['format'] ?? 'csv'));
$report = fetch_report($pdo, $type, $startDate, $endDate, $keyword);
$rows = $report['rows'];
$extension = $format === 'xls' ? 'xls' : 'csv';
$fileName = 'satit-it-borrow-' . preg_replace('/[^a-z0-9_-]+/i', '-', $type) . '-' . date('Ymd-His') . '.' . $extension;

log_audit($pdo, 'export_report', (int) $admin['id'], null, null, $type . ':' . $extension);

if ($format === 'xls') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    echo "\xEF\xBB\xBF";
    echo '<table border="1">';
    if ($rows) {
        echo '<tr>';
        foreach (array_keys($rows[0]) as $column) {
            echo '<th>' . e((string) $column) . '</th>';
        }
        echo '</tr>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($row as $value) {
                echo '<td>' . e((string) $value) . '</td>';
            }
            echo '</tr>';
        }
    } else {
        echo '<tr><td>ไม่พบข้อมูล</td></tr>';
    }
    echo '</table>';
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fileName . '"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

if ($rows) {
    fputcsv($output, array_keys($rows[0]));
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
} else {
    fputcsv($output, ['ไม่พบข้อมูล']);
}

fclose($output);
