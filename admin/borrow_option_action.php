<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/borrow_options.php');
}
verify_csrf();

ensure_borrow_option_tables($pdo);

$id = (int) ($_POST['id'] ?? 0);
$type = 'department';
$action = trim((string) ($_POST['action'] ?? 'save'));
$name = trim((string) ($_POST['option_name'] ?? ''));
$status = trim((string) ($_POST['status'] ?? 'active'));
$status = in_array($status, ['active', 'inactive'], true) ? $status : 'active';
$table = borrow_option_table($type);

if ($action === 'toggle' && $id > 0) {
    $stmt = $pdo->prepare("UPDATE {$table} SET status = IF(status = 'active', 'inactive', 'active'), updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    log_audit($pdo, 'toggle_borrow_option', (int) $admin['id'], null, null, $type . ':' . $id);
    redirect('admin/borrow_options.php');
}

if ($action === 'delete' && $id > 0) {
    $stmt = $pdo->prepare("SELECT option_name FROM {$table} WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $optionName = (string) ($stmt->fetchColumn() ?: '');

    if ($optionName !== '') {
        $usedStmt = $pdo->prepare('SELECT COUNT(*) FROM borrow_requests WHERE borrower_department = ?');
        $usedStmt->execute([$optionName]);
        if ((int) $usedStmt->fetchColumn() > 0) {
            redirect('admin/borrow_options.php?error=used');
        }
    }

    $deleteStmt = $pdo->prepare("DELETE FROM {$table} WHERE id = ?");
    $deleteStmt->execute([$id]);
    log_audit($pdo, 'delete_borrow_option', (int) $admin['id'], null, null, $type . ':' . $optionName);
    redirect('admin/borrow_options.php?deleted=1');
}

if ($name === '') {
    redirect('admin/borrow_options.php');
}

if ($id > 0) {
    $stmt = $pdo->prepare("UPDATE {$table} SET option_name = ?, status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$name, $status, $id]);
    log_audit($pdo, 'update_borrow_option', (int) $admin['id'], null, null, $type . ':' . $name);
} else {
    $stmt = $pdo->prepare(
        "INSERT INTO {$table} (option_name, status)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = NOW()"
    );
    $stmt->execute([$name, $status]);
    log_audit($pdo, 'create_borrow_option', (int) $admin['id'], null, null, $type . ':' . $name);
}

redirect('admin/borrow_options.php');
