<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (current_admin()) {
    redirect('admin/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        login_admin($admin);
        log_audit($pdo, 'login', (int) $admin['id'], null, null, 'Admin login');
        redirect('admin/dashboard.php');
    }

    $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
}
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เข้าสู่ระบบ - SATIT IT Borrow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body class="login-body">
<main class="login-shell">
    <section class="login-card">
        <div class="login-heading">
            <span class="brand-mark">IT</span>
            <h1>SATIT IT Borrow</h1>
            <h2>เข้าสู่ระบบ</h2>
            <p>สำหรับเจ้าหน้าที่ IT</p>
        </div>
        <?php if ($error): ?>
            <p class="error login-error"><?= e($error) ?></p>
        <?php endif; ?>
        <form class="grid" method="post">
            <div class="field">
                <label for="username">ชื่อผู้ใช้</label>
                <input id="username" name="username" autocomplete="username" placeholder="กรอกชื่อผู้ใช้" required>
            </div>
            <div class="field">
                <label for="password">รหัสผ่าน</label>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="กรอกรหัสผ่าน" required>
            </div>
            <button class="btn login-submit" type="submit">เข้าสู่ระบบ</button>
        </form>
        <a class="login-back" href="<?= e(base_url('index.php')) ?>">กลับหน้าแรก</a>
    </section>

    <aside class="login-trust-panel">
        <div class="trust-shield">◇</div>
        <h2>ระบบยืมอุปกรณ์ IT</h2>
        <p>ปลอดภัย เชื่อถือได้ สำหรับการจัดการคำขอและติดตามสถานะอุปกรณ์</p>
        <div class="trust-list">
            <div>
                <strong>เฉพาะเจ้าหน้าที่</strong>
                <span>ป้องกันข้อมูลด้วยการเข้าสู่ระบบ</span>
            </div>
            <div>
                <strong>จัดการคำขอ</strong>
                <span>ตรวจสอบ อนุมัติ และติดตามสถานะ</span>
            </div>
            <div>
                <strong>มาตรฐานความปลอดภัย</strong>
                <span>ข้อมูลคำขอถูกดูแลภายในระบบ</span>
            </div>
        </div>
    </aside>
</main>
</body>
</html>
