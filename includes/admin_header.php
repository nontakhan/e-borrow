<?php
require_once __DIR__ . '/auth.php';

$admin = require_admin();
$pageTitle = $pageTitle ?? 'Admin - SATIT IT Borrow';
$activeMenu = $activeMenu ?? '';

$menuGroups = [
    'ภาพรวม' => [
        'dashboard' => ['label' => 'แดชบอร์ด', 'href' => 'admin/dashboard.php'],
        'requests' => ['label' => 'คำขอและการยืม', 'href' => 'admin/requests.php', 'active_when' => ['requests', 'issue', 'return']],
        'calendar' => ['label' => 'ปฏิทินการยืม', 'href' => 'admin/calendar.php'],
    ],
    'คลังอุปกรณ์' => [
        'equipment' => ['label' => 'อุปกรณ์', 'href' => 'admin/equipment.php'],
        'categories' => ['label' => 'หมวดหมู่', 'href' => 'admin/categories.php'],
        'stock_logs' => ['label' => 'ประวัติ Stock', 'href' => 'admin/stock_logs.php'],
    ],
    'เอกสารและรายงาน' => [
        'documents' => ['label' => 'เอกสารและลายเซ็น', 'href' => 'admin/documents.php'],
        'reports' => ['label' => 'รายงาน', 'href' => 'admin/reports.php', 'active_when' => ['reports', 'executive']],
    ],
    'ระบบ' => [
        'users' => ['label' => 'ผู้ใช้ระบบ', 'href' => 'admin/users.php'],
        'borrow_options' => ['label' => 'ตัวเลือกฟอร์ม', 'href' => 'admin/borrow_options.php'],
        'notifications' => ['label' => 'แจ้งเตือนและส่งออก', 'href' => 'admin/notification_center.php', 'active_when' => ['notifications', 'settings']],
        'audit_logs' => ['label' => 'Audit Log', 'href' => 'admin/audit_logs.php'],
    ],
];
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="<?= e(base_url('admin/dashboard.php')) ?>">
            <span class="brand-mark">IT</span>
            <span>SATIT IT Borrow</span>
        </a>
        <nav class="admin-menu">
            <?php foreach ($menuGroups as $groupLabel => $groupItems): ?>
                <div class="admin-menu-group">
                    <span class="admin-menu-label"><?= e($groupLabel) ?></span>
                    <?php foreach ($groupItems as $key => $item): ?>
                        <?php $activeKeys = $item['active_when'] ?? [$key]; ?>
                        <a class="<?= in_array($activeMenu, $activeKeys, true) ? 'active' : '' ?>" href="<?= e(base_url($item['href'])) ?>">
                            <?= e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
        <a class="admin-public-link" href="<?= e(base_url('index.php')) ?>">ไปหน้า Public</a>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="admin-user">
                <span><?= e($admin['fullname']) ?></span>
                <a class="btn secondary small" href="<?= e(base_url('admin/change_password.php')) ?>">เปลี่ยนรหัสผ่าน</a>
                <a class="btn secondary small" href="<?= e(base_url('admin/logout.php')) ?>">ออกจากระบบ</a>
            </div>
        </header>
        <main class="admin-content">
