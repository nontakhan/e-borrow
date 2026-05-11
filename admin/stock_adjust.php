<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/stock_logs.php');
}
verify_csrf();

$equipmentId = (int) ($_POST['equipment_id'] ?? 0);
$action = trim((string) ($_POST['action'] ?? 'adjust'));
$qty = max(1, (int) ($_POST['qty'] ?? 0));
$direction = trim((string) ($_POST['direction'] ?? 'plus'));
$note = trim((string) ($_POST['note'] ?? ''));
$allowedActions = ['adjust', 'damage', 'repair'];

if ($equipmentId <= 0 || !in_array($action, $allowedActions, true)) {
    redirect('admin/stock_logs.php');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ? FOR UPDATE');
    $stmt->execute([$equipmentId]);
    $equipment = $stmt->fetch();
    if (!$equipment) {
        throw new RuntimeException('ไม่พบอุปกรณ์');
    }

    $before = (int) $equipment['available_qty'];
    $after = $before;
    $damagedAfter = (int) $equipment['damaged_qty'];

    if ($action === 'damage') {
        if ($qty > $before) {
            throw new RuntimeException('จำนวนชำรุดมากกว่าจำนวนพร้อมยืม');
        }
        $after = $before - $qty;
        $damagedAfter += $qty;
    } elseif ($action === 'repair') {
        if ($qty > $damagedAfter) {
            throw new RuntimeException('จำนวนซ่อมเสร็จมากกว่าจำนวนชำรุด');
        }
        $after = $before + $qty;
        $damagedAfter -= $qty;
    } else {
        $after = $direction === 'minus' ? max(0, $before - $qty) : $before + $qty;
    }

    $total = max((int) $equipment['total_qty'], $after + (int) $equipment['borrowed_qty'] + $damagedAfter);

    $update = $pdo->prepare(
        'UPDATE equipment SET total_qty = ?, available_qty = ?, damaged_qty = ?, updated_at = NOW() WHERE id = ?'
    );
    $update->execute([$total, $after, $damagedAfter, $equipmentId]);

    $logStmt = $pdo->prepare(
        "INSERT INTO stock_logs
            (equipment_id, action, qty, before_available_qty, after_available_qty, note, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $logStmt->execute([
        $equipmentId,
        $action,
        $qty,
        $before,
        $after,
        $note !== '' ? $note : 'ปรับสต็อก',
        (int) $admin['id'],
    ]);
    log_audit($pdo, 'adjust_stock', (int) $admin['id'], null, $equipmentId, $action . ':' . $qty);

    $pdo->commit();
    redirect('admin/stock_logs.php?equipment_id=' . $equipmentId);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo '<p>' . e($exception->getMessage()) . '</p>';
    echo '<p><a href="' . e(base_url('admin/stock_logs.php?equipment_id=' . $equipmentId)) . '">กลับไปประวัติ Stock</a></p>';
}
