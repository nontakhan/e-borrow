<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/equipment.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$action = trim((string) ($_POST['action'] ?? 'save'));

if ($action === 'toggle' && $id > 0) {
    $stmt = $pdo->prepare("UPDATE equipment SET status = IF(status = 'active', 'inactive', 'active'), updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    log_audit($pdo, 'toggle_equipment', (int) $admin['id'], null, $id, 'equipment_id=' . $id);
    redirect('admin/equipment.php');
}

if ($action === 'delete' && $id > 0) {
    $usedStmt = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*) FROM borrow_items WHERE equipment_id = ?) +
            (SELECT COUNT(*) FROM stock_logs WHERE equipment_id = ?)"
    );
    $usedStmt->execute([$id, $id]);
    if ((int) $usedStmt->fetchColumn() > 0) {
        redirect('admin/equipment.php?error=used');
    }

    $stmt = $pdo->prepare('DELETE FROM equipment WHERE id = ?');
    $stmt->execute([$id]);
    log_audit($pdo, 'delete_equipment', (int) $admin['id'], null, $id, 'equipment_id=' . $id);
    redirect('admin/equipment.php?deleted=1');
}

$name = trim((string) ($_POST['equipment_name'] ?? ''));
$categoryId = (int) ($_POST['category_id'] ?? 0);
$unit = trim((string) ($_POST['unit'] ?? 'ชิ้น'));
$totalQty = max(0, (int) ($_POST['total_qty'] ?? 0));
$availableQty = max(0, (int) ($_POST['available_qty'] ?? 0));
$borrowedQty = max(0, (int) ($_POST['borrowed_qty'] ?? 0));
$damagedQty = max(0, (int) ($_POST['damaged_qty'] ?? 0));
$status = trim((string) ($_POST['status'] ?? 'active'));
$status = in_array($status, ['active', 'inactive'], true) ? $status : 'active';
$note = trim((string) ($_POST['note'] ?? ''));

if ($name === '') {
    redirect('admin/equipment.php');
}

if ($availableQty + $borrowedQty + $damagedQty > $totalQty) {
    $totalQty = $availableQty + $borrowedQty + $damagedQty;
}

$imagePath = null;
if (!empty($_FILES['image']['name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $mime = mime_content_type($_FILES['image']['tmp_name']);
    if (isset($allowedTypes[$mime])) {
        $uploadDir = __DIR__ . '/../assets/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $fileName = 'equipment-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$mime];
        $target = $uploadDir . '/' . $fileName;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $imagePath = 'assets/uploads/' . $fileName;
        }
    }
}

try {
    $pdo->beginTransaction();

    if ($id > 0) {
        $currentStmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ? FOR UPDATE');
        $currentStmt->execute([$id]);
        $current = $currentStmt->fetch();
        if (!$current) {
            throw new RuntimeException('ไม่พบอุปกรณ์');
        }

        $finalImage = $imagePath ?: $current['image_path'];
        $stmt = $pdo->prepare(
            "UPDATE equipment
             SET equipment_name = ?, category_id = ?, total_qty = ?, available_qty = ?, borrowed_qty = ?, damaged_qty = ?,
                 unit = ?, image_path = ?, status = ?, note = ?, updated_at = NOW()
             WHERE id = ?"
        );
        $stmt->execute([
            $name,
            $categoryId > 0 ? $categoryId : null,
            $totalQty,
            $availableQty,
            $borrowedQty,
            $damagedQty,
            $unit,
            $finalImage,
            $status,
            $note !== '' ? $note : null,
            $id,
        ]);

        if ((int) $current['available_qty'] !== $availableQty) {
            $logStmt = $pdo->prepare(
                "INSERT INTO stock_logs
                    (equipment_id, action, qty, before_available_qty, after_available_qty, note, created_by)
                 VALUES (?, 'adjust', ?, ?, ?, ?, ?)"
            );
            $logStmt->execute([
                $id,
                abs($availableQty - (int) $current['available_qty']),
                (int) $current['available_qty'],
                $availableQty,
                'ปรับจำนวนจากหน้าอุปกรณ์',
                (int) $admin['id'],
            ]);
        }
        log_audit($pdo, 'update_equipment', (int) $admin['id'], null, $id, $name);
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO equipment
                (equipment_name, category_id, total_qty, available_qty, borrowed_qty, damaged_qty, unit, image_path, status, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $name,
            $categoryId > 0 ? $categoryId : null,
            $totalQty,
            $availableQty,
            $borrowedQty,
            $damagedQty,
            $unit,
            $imagePath,
            $status,
            $note !== '' ? $note : null,
        ]);
        $id = (int) $pdo->lastInsertId();

        if ($availableQty > 0) {
            $logStmt = $pdo->prepare(
                "INSERT INTO stock_logs
                    (equipment_id, action, qty, before_available_qty, after_available_qty, note, created_by)
                 VALUES (?, 'adjust', ?, 0, ?, ?, ?)"
            );
            $logStmt->execute([$id, $availableQty, $availableQty, 'เพิ่มอุปกรณ์เข้าระบบ', (int) $admin['id']]);
        }
        log_audit($pdo, 'create_equipment', (int) $admin['id'], null, $id, $name);
    }

    $pdo->commit();
    redirect('admin/equipment.php?edit=' . $id);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo '<p>' . e($exception->getMessage()) . '</p>';
    echo '<p><a href="' . e(base_url('admin/equipment.php')) . '">กลับไปจัดการอุปกรณ์</a></p>';
}
