<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/settings.php');
}
verify_csrf();

$settings = [
    'telegram_enabled' => isset($_POST['telegram_enabled']) ? '1' : '0',
    'telegram_bot_token' => trim((string) ($_POST['telegram_bot_token'] ?? '')),
    'telegram_chat_id' => trim((string) ($_POST['telegram_chat_id'] ?? '')),
    'notify_new_request' => isset($_POST['notify_new_request']) ? '1' : '0',
    'notify_request_approved' => isset($_POST['notify_request_approved']) ? '1' : '0',
    'notify_request_rejected' => isset($_POST['notify_request_rejected']) ? '1' : '0',
    'notify_request_issued' => isset($_POST['notify_request_issued']) ? '1' : '0',
    'notify_request_returned' => isset($_POST['notify_request_returned']) ? '1' : '0',
    'notify_overdue' => isset($_POST['notify_overdue']) ? '1' : '0',
];

$stmt = $pdo->prepare(
    'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
);

foreach ($settings as $key => $value) {
    $stmt->execute([$key, $value]);
}

log_audit($pdo, 'update_settings', (int) $admin['id'], null, null, 'notification settings');
redirect('admin/settings.php?saved=1');
