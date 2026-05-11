<?php
declare(strict_types=1);

function get_settings(PDO $pdo): array
{
    $rows = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function notification_enabled(PDO $pdo, string $eventType): bool
{
    $settings = get_settings($pdo);
    if (($settings['telegram_enabled'] ?? '0') !== '1') {
        return false;
    }

    $eventMap = [
        'new_request' => 'notify_new_request',
        'approved' => 'notify_request_approved',
        'rejected' => 'notify_request_rejected',
        'issued' => 'notify_request_issued',
        'returned' => 'notify_request_returned',
        'overdue' => 'notify_overdue',
        'test' => 'telegram_enabled',
    ];
    $settingKey = $eventMap[$eventType] ?? 'telegram_enabled';
    return ($settings[$settingKey] ?? '1') === '1';
}

function log_notification(PDO $pdo, string $eventType, ?int $requestId, string $recipient, string $message, string $status, string $response): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notification_logs (channel, event_type, borrow_request_id, recipient, message, status, response)
         VALUES ("telegram", ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$eventType, $requestId, $recipient, $message, $status, $response]);
}

function send_telegram_notification(PDO $pdo, string $eventType, string $message, ?int $requestId = null): bool
{
    $settings = get_settings($pdo);
    $token = trim((string) ($settings['telegram_bot_token'] ?? ''));
    $chatId = trim((string) ($settings['telegram_chat_id'] ?? ''));

    if (!notification_enabled($pdo, $eventType) || $token === '' || $chatId === '') {
        log_notification($pdo, $eventType, $requestId, $chatId, $message, 'skipped', 'Telegram disabled or token/chat id missing');
        return false;
    }

    if (!function_exists('curl_init')) {
        log_notification($pdo, $eventType, $requestId, $chatId, $message, 'failed', 'PHP cURL extension is not available');
        return false;
    }

    $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';
    $payload = [
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = (string) curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $success = $error === '' && $httpCode >= 200 && $httpCode < 300;
    log_notification($pdo, $eventType, $requestId, $chatId, $message, $success ? 'success' : 'failed', $error !== '' ? $error : $response);
    return $success;
}

function request_notification_message(PDO $pdo, int $requestId, string $eventLabel): string
{
    $stmt = $pdo->prepare(
        "SELECT br.*, GROUP_CONCAT(CONCAT(e.equipment_name, ' ', bi.qty, ' ', e.unit) ORDER BY bi.id SEPARATOR ', ') AS items
         FROM borrow_requests br
         LEFT JOIN borrow_items bi ON bi.borrow_request_id = br.id
         LEFT JOIN equipment e ON e.id = bi.equipment_id
         WHERE br.id = ?
         GROUP BY br.id"
    );
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    if (!$request) {
        return $eventLabel;
    }

    return "{$eventLabel}\n"
        . "เลขคำขอ: {$request['request_no']}\n"
        . "ผู้ขอ: {$request['borrower_name']}\n"
        . "เบอร์โทร: {$request['borrower_phone']}\n"
        . "อุปกรณ์: " . ($request['items'] ?: '-') . "\n"
        . "วันที่ยืม: {$request['borrow_date']}\n"
        . "วันที่คืน: {$request['due_date']}\n"
        . "สถานะ: " . request_status_label((string) $request['status']);
}
