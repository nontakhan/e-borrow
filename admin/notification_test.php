<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/notification_center.php');
}
verify_csrf();

$message = "ทดสอบแจ้งเตือน SATIT IT Borrow\nผู้ทดสอบ: " . $admin['fullname'] . "\nเวลา: " . date('Y-m-d H:i:s');
send_telegram_notification($pdo, 'test', $message, null);
log_audit($pdo, 'test_notification', (int) $admin['id'], null, null, 'telegram');

redirect('admin/notification_center.php?tested=1');
