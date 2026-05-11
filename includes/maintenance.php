<?php
declare(strict_types=1);

function required_tables(): array
{
    return [
        'admins',
        'categories',
        'equipment',
        'borrow_requests',
        'borrow_items',
        'stock_logs',
        'audit_logs',
        'request_checklists',
        'settings',
        'request_signatures',
        'notification_logs',
    ];
}

function maintenance_checks(PDO $pdo): array
{
    $checks = [];

    $checks[] = [
        'label' => 'Database connection',
        'status' => 'ok',
        'detail' => 'เชื่อมต่อฐานข้อมูลได้',
    ];

    $existingTables = [];
    try {
        $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);
        foreach ($rows as $row) {
            $existingTables[] = $row[0];
        }
        $missing = array_values(array_diff(required_tables(), $existingTables));
        $checks[] = [
            'label' => 'Required tables',
            'status' => $missing ? 'warning' : 'ok',
            'detail' => $missing ? 'ยังขาดตาราง: ' . implode(', ', $missing) : 'ตารางหลักครบ',
        ];
    } catch (Throwable $exception) {
        $checks[] = [
            'label' => 'Required tables',
            'status' => 'danger',
            'detail' => $exception->getMessage(),
        ];
    }

    $uploadPath = realpath(__DIR__ . '/../assets/uploads') ?: (__DIR__ . '/../assets/uploads');
    $checks[] = [
        'label' => 'Uploads writable',
        'status' => is_dir($uploadPath) && is_writable($uploadPath) ? 'ok' : 'danger',
        'detail' => $uploadPath,
    ];

    $checks[] = [
        'label' => 'cURL extension',
        'status' => function_exists('curl_init') ? 'ok' : 'warning',
        'detail' => function_exists('curl_init') ? 'พร้อมส่ง Telegram' : 'ยังไม่พบ cURL extension',
    ];

    $checks[] = [
        'label' => 'Timezone',
        'status' => date_default_timezone_get() === 'Asia/Bangkok' ? 'ok' : 'warning',
        'detail' => date_default_timezone_get(),
    ];

    try {
        $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admins WHERE role = 'admin' AND status = 'active'")->fetchColumn();
        $checks[] = [
            'label' => 'Active admin account',
            'status' => $adminCount > 0 ? 'ok' : 'danger',
            'detail' => $adminCount . ' active admin',
        ];
    } catch (Throwable $exception) {
        $checks[] = [
            'label' => 'Active admin account',
            'status' => 'danger',
            'detail' => $exception->getMessage(),
        ];
    }

    return $checks;
}

function health_status_class(string $status): string
{
    return [
        'ok' => 'badge-success',
        'warning' => 'badge-warning',
        'danger' => 'badge-danger',
    ][$status] ?? 'badge-muted';
}
