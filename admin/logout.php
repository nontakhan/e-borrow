<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$admin = current_admin();
if ($admin) {
    log_audit($pdo, 'logout', (int) $admin['id'], null, null, 'Admin logout');
}
logout_admin();
redirect('admin/login.php');
