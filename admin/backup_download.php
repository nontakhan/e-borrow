<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/maintenance.php';

$admin = require_role('admin');
$type = trim((string) ($_GET['type'] ?? 'data'));
$timestamp = date('Ymd-His');

function sql_value(mixed $value): string
{
    if ($value === null) {
        return 'NULL';
    }
    return "'" . str_replace("'", "''", (string) $value) . "'";
}

if ($type === 'schema') {
    $path = __DIR__ . '/../database/schema.sql';
    if (!is_file($path)) {
        http_response_code(404);
        exit('schema.sql not found');
    }
    log_audit($pdo, 'download_schema', (int) $admin['id'], null, null, 'schema.sql');
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="satit-it-borrow-schema-' . $timestamp . '.sql"');
    readfile($path);
    exit;
}

if ($type === 'master') {
    log_audit($pdo, 'export_master_data', (int) $admin['id'], null, null, 'master csv');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="satit-it-borrow-master-' . $timestamp . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, ['type', 'id', 'name', 'category', 'total_qty', 'available_qty', 'borrowed_qty', 'damaged_qty', 'status']);
    $stmt = $pdo->query(
        "SELECT e.*, c.category_name
         FROM equipment e
         LEFT JOIN categories c ON c.id = e.category_id
         ORDER BY e.equipment_name ASC"
    );
    foreach ($stmt->fetchAll() as $row) {
        fputcsv($out, [
            'equipment',
            $row['id'],
            $row['equipment_name'],
            $row['category_name'],
            $row['total_qty'],
            $row['available_qty'],
            $row['borrowed_qty'],
            $row['damaged_qty'],
            $row['status'],
        ]);
    }
    fclose($out);
    exit;
}

$tables = required_tables();
log_audit($pdo, 'download_sql_backup', (int) $admin['id'], null, null, implode(',', $tables));

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="satit-it-borrow-backup-' . $timestamp . '.sql"');

echo "-- SATIT IT Borrow backup\n";
echo "-- Generated at " . date('Y-m-d H:i:s') . "\n\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($tables as $table) {
    try {
        $rows = $pdo->query('SELECT * FROM `' . str_replace('`', '', $table) . '`')->fetchAll();
    } catch (Throwable) {
        continue;
    }
    echo "TRUNCATE TABLE `{$table}`;\n";
    foreach ($rows as $row) {
        $columns = array_map(static fn (string $column): string => '`' . str_replace('`', '', $column) . '`', array_keys($row));
        $values = array_map('sql_value', array_values($row));
        echo 'INSERT INTO `' . $table . '` (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ");\n";
    }
    echo "\n";
}

echo "SET FOREIGN_KEY_CHECKS=1;\n";
