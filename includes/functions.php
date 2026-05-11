<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $base = str_replace('\\', '/', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));
    $lastSegment = basename($base);
    if (in_array($lastSegment, ['api', 'admin'], true)) {
        $base = dirname($base);
    }

    if ($base === '/' || $base === '\\') {
        $base = '';
    }

    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

function normalize_phone(string $phone): string
{
    return preg_replace('/\D+/', '', $phone) ?? '';
}

function is_valid_phone(string $phone): bool
{
    $normalized = normalize_phone($phone);
    return (bool) preg_match('/^\d{9,10}$/', $normalized);
}

function generate_request_no(PDO $pdo): string
{
    $prefix = 'BR-' . date('Ymd') . '-';
    $stmt = $pdo->prepare('SELECT request_no FROM borrow_requests WHERE request_no LIKE ? ORDER BY request_no DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $latest = $stmt->fetchColumn();

    $next = 1;
    if ($latest) {
        $next = ((int) substr((string) $latest, -4)) + 1;
    }

    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

function request_status_label(string $status): string
{
    $labels = [
        'pending' => 'รออนุมัติ',
        'approved' => 'อนุมัติแล้ว',
        'rejected' => 'ไม่อนุมัติ',
        'borrowed' => 'จ่ายอุปกรณ์แล้ว',
        'returned' => 'คืนแล้ว',
        'cancelled' => 'ยกเลิก',
    ];

    return $labels[$status] ?? $status;
}

function request_status_class(string $status): string
{
    $classes = [
        'pending' => 'badge-warning',
        'approved' => 'badge-success',
        'rejected' => 'badge-danger',
        'borrowed' => 'badge-info',
        'returned' => 'badge-muted',
        'cancelled' => 'badge-muted',
    ];

    return $classes[$status] ?? 'badge-muted';
}

function ensure_borrow_option_tables(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS borrow_departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            option_name VARCHAR(150) NOT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_borrow_departments_name (option_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS borrow_locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            option_name VARCHAR(200) NOT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_borrow_locations_name (option_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function borrow_option_table(string $type): string
{
    return $type === 'location' ? 'borrow_locations' : 'borrow_departments';
}

function borrow_option_label(string $type): string
{
    return $type === 'location' ? 'สถานที่ใช้งาน' : 'หน่วยงาน/กลุ่มสาระ';
}

function fetch_borrow_options(PDO $pdo, string $type, bool $activeOnly = true): array
{
    ensure_borrow_option_tables($pdo);

    $table = borrow_option_table($type);
    $where = $activeOnly ? "WHERE status = 'active'" : '';
    $stmt = $pdo->query("SELECT id, option_name, status FROM {$table} {$where} ORDER BY status ASC, option_name ASC");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function request_timeline_steps(string $status): array
{
    $order = ['pending', 'approved', 'borrowed', 'returned'];
    $labels = [
        'pending' => 'ส่งคำขอ',
        'approved' => 'อนุมัติ',
        'borrowed' => 'จ่ายอุปกรณ์',
        'returned' => 'คืนอุปกรณ์',
    ];
    $currentIndex = array_search($status, $order, true);
    if ($status === 'rejected' || $status === 'cancelled') {
        $currentIndex = 0;
    }

    $steps = [];
    foreach ($order as $index => $item) {
        $steps[] = [
            'key' => $item,
            'label' => $labels[$item],
            'state' => $currentIndex !== false && $index <= $currentIndex ? 'done' : 'todo',
        ];
    }

    if ($status === 'rejected') {
        $steps[] = ['key' => 'rejected', 'label' => 'ไม่อนุมัติ', 'state' => 'danger'];
    }

    if ($status === 'cancelled') {
        $steps[] = ['key' => 'cancelled', 'label' => 'ยกเลิก', 'state' => 'danger'];
    }

    return $steps;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function log_audit(PDO $pdo, string $action, ?int $adminId = null, ?int $borrowRequestId = null, ?int $equipmentId = null, string $detail = ''): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (admin_id, borrow_request_id, equipment_id, action, detail, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $adminId,
            $borrowRequestId,
            $equipmentId,
            $action,
            $detail !== '' ? $detail : null,
            client_ip(),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable) {
        // Audit logging must not break the main workflow.
    }
}
