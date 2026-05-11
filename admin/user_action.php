<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$action = trim((string) ($_POST['action'] ?? 'save'));

if ($action === 'toggle' && $id > 0) {
    if ($id === (int) $admin['id']) {
        redirect('admin/users.php');
    }
    $stmt = $pdo->prepare("UPDATE admins SET status = IF(status = 'active', 'inactive', 'active'), updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    log_audit($pdo, 'toggle_admin_user', (int) $admin['id'], null, null, 'admin_id=' . $id);
    redirect('admin/users.php');
}

if ($action === 'delete' && $id > 0) {
    if ($id === (int) $admin['id']) {
        redirect('admin/users.php?error=self');
    }

    $usedStmt = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*) FROM audit_logs WHERE admin_id = ?) +
            (SELECT COUNT(*) FROM borrow_requests WHERE approved_by = ? OR rejected_by = ? OR issued_by = ? OR returned_by = ?) +
            (SELECT COUNT(*) FROM stock_logs WHERE created_by = ?) +
            (SELECT COUNT(*) FROM request_checklists WHERE checked_by = ?) +
            (SELECT COUNT(*) FROM request_signatures WHERE created_by = ?)"
    );
    $usedStmt->execute([$id, $id, $id, $id, $id, $id, $id, $id]);
    if ((int) $usedStmt->fetchColumn() > 0) {
        redirect('admin/users.php?error=used');
    }

    $stmt = $pdo->prepare('DELETE FROM admins WHERE id = ?');
    $stmt->execute([$id]);
    log_audit($pdo, 'delete_admin_user', (int) $admin['id'], null, null, 'admin_id=' . $id);
    redirect('admin/users.php?deleted=1');
}

$fullname = trim((string) ($_POST['fullname'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$role = trim((string) ($_POST['role'] ?? 'staff'));
$status = trim((string) ($_POST['status'] ?? 'active'));

$role = in_array($role, ['admin', 'staff'], true) ? $role : 'staff';
$status = in_array($status, ['active', 'inactive'], true) ? $status : 'active';

if ($fullname === '' || $username === '') {
    redirect('admin/users.php');
}

if ($id > 0) {
    if ($password !== '') {
        $stmt = $pdo->prepare(
            'UPDATE admins SET fullname = ?, username = ?, password_hash = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$fullname, $username, password_hash($password, PASSWORD_DEFAULT), $role, $status, $id]);
    } else {
        $stmt = $pdo->prepare(
            'UPDATE admins SET fullname = ?, username = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$fullname, $username, $role, $status, $id]);
    }
    log_audit($pdo, 'update_admin_user', (int) $admin['id'], null, null, $username);
} else {
    if ($password === '') {
        redirect('admin/users.php');
    }
    $stmt = $pdo->prepare(
        'INSERT INTO admins (fullname, username, password_hash, role, status) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$fullname, $username, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
    log_audit($pdo, 'create_admin_user', (int) $admin['id'], null, null, $username);
}

redirect('admin/users.php');
