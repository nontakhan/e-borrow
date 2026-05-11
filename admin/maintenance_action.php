<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/maintenance.php');
}
verify_csrf();

$deleted = [];

if (isset($_POST['clear_skipped_notifications'])) {
    $stmt = $pdo->prepare("DELETE FROM notification_logs WHERE status = 'skipped' AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $deleted[] = 'skipped_notifications=' . $stmt->rowCount();
}

if (isset($_POST['clear_old_success_notifications'])) {
    $stmt = $pdo->prepare("DELETE FROM notification_logs WHERE status = 'success' AND created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    $stmt->execute();
    $deleted[] = 'success_notifications=' . $stmt->rowCount();
}

if (isset($_POST['clear_old_audit_logs'])) {
    $stmt = $pdo->prepare("DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 180 DAY)");
    $stmt->execute();
    $deleted[] = 'audit_logs=' . $stmt->rowCount();
}

log_audit($pdo, 'maintenance_cleanup', (int) $admin['id'], null, null, implode(', ', $deleted));
redirect('admin/maintenance.php?cleanup=1');
