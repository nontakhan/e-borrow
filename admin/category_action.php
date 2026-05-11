<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/categories.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$action = trim((string) ($_POST['action'] ?? 'save'));
$name = trim((string) ($_POST['category_name'] ?? ''));
$status = trim((string) ($_POST['status'] ?? 'active'));
$status = in_array($status, ['active', 'inactive'], true) ? $status : 'active';

if ($action === 'toggle' && $id > 0) {
    $stmt = $pdo->prepare("UPDATE categories SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
    $stmt->execute([$id]);
    log_audit($pdo, 'toggle_category', (int) $admin['id'], null, null, 'category_id=' . $id);
    redirect('admin/categories.php');
}

if ($action === 'delete' && $id > 0) {
    $usedStmt = $pdo->prepare('SELECT COUNT(*) FROM equipment WHERE category_id = ?');
    $usedStmt->execute([$id]);
    if ((int) $usedStmt->fetchColumn() > 0) {
        redirect('admin/categories.php?error=used');
    }

    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    log_audit($pdo, 'delete_category', (int) $admin['id'], null, null, 'category_id=' . $id);
    redirect('admin/categories.php?deleted=1');
}

if ($name === '') {
    redirect('admin/categories.php');
}

if ($id > 0) {
    $stmt = $pdo->prepare('UPDATE categories SET category_name = ?, status = ? WHERE id = ?');
    $stmt->execute([$name, $status, $id]);
    log_audit($pdo, 'update_category', (int) $admin['id'], null, null, $name);
} else {
    $stmt = $pdo->prepare('INSERT INTO categories (category_name, status) VALUES (?, ?)');
    $stmt->execute([$name, $status]);
    log_audit($pdo, 'create_category', (int) $admin['id'], null, null, $name);
}

redirect('admin/categories.php');
