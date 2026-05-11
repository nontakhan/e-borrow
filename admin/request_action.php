<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/checklist.php';
require_once __DIR__ . '/../includes/notifications.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/requests.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$action = trim((string) ($_POST['action'] ?? ''));

if ($id <= 0) {
    redirect('admin/requests.php');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM borrow_requests WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $request = $stmt->fetch();

    if (!$request) {
        throw new RuntimeException('ไม่พบคำขอ');
    }

    if ($action === 'approve') {
        if ($request['status'] !== 'pending') {
            throw new RuntimeException('คำขอนี้ไม่อยู่ในสถานะรออนุมัติ');
        }

        $stmt = $pdo->prepare("UPDATE borrow_requests SET status = 'approved', approved_by = ?, approved_at = NOW(), updated_at = NOW() WHERE id = ?");
        $stmt->execute([(int) $admin['id'], $id]);
        log_audit($pdo, 'approve_request', (int) $admin['id'], $id, null, $request['request_no']);
        send_telegram_notification($pdo, 'approved', request_notification_message($pdo, $id, 'คำขอได้รับอนุมัติ'), $id);
    } elseif ($action === 'reject') {
        if ($request['status'] !== 'pending') {
            throw new RuntimeException('คำขอนี้ไม่อยู่ในสถานะรออนุมัติ');
        }

        $reason = trim((string) ($_POST['reject_reason'] ?? ''));
        if ($reason === '') {
            throw new RuntimeException('กรุณากรอกเหตุผลที่ไม่อนุมัติ');
        }

        $stmt = $pdo->prepare(
            "UPDATE borrow_requests
             SET status = 'rejected', rejected_by = ?, rejected_at = NOW(), reject_reason = ?, updated_at = NOW()
             WHERE id = ?"
        );
        $stmt->execute([(int) $admin['id'], $reason, $id]);
        log_audit($pdo, 'reject_request', (int) $admin['id'], $id, null, $request['request_no']);
        send_telegram_notification($pdo, 'rejected', request_notification_message($pdo, $id, 'คำขอถูกปฏิเสธ'), $id);
    } elseif ($action === 'issue') {
        if ($request['status'] !== 'approved') {
            throw new RuntimeException('คำขอนี้ยังไม่พร้อมจ่ายอุปกรณ์');
        }

        ensure_checklist($pdo, $id, 'issue');
        $checked = $_POST['checklist_issue'] ?? [];
        $checked = is_array($checked) ? $checked : [];
        $definitions = checklist_definitions()['issue'];
        foreach (array_keys($definitions) as $key) {
            if (!in_array($key, $checked, true)) {
                throw new RuntimeException('กรุณาตรวจสอบ checklist ก่อนจ่ายอุปกรณ์ให้ครบ');
            }
        }
        $checkStmt = $pdo->prepare(
            'UPDATE request_checklists
             SET is_checked = 1, checked_by = ?, checked_at = NOW()
             WHERE borrow_request_id = ? AND checklist_type = ? AND item_key = ?'
        );
        foreach ($checked as $key) {
            $checkStmt->execute([(int) $admin['id'], $id, 'issue', (string) $key]);
        }

        $itemStmt = $pdo->prepare(
            "SELECT bi.*, e.equipment_name, e.available_qty, e.borrowed_qty
             FROM borrow_items bi
             INNER JOIN equipment e ON e.id = bi.equipment_id
             WHERE bi.borrow_request_id = ?
             FOR UPDATE"
        );
        $itemStmt->execute([$id]);
        $items = $itemStmt->fetchAll();

        foreach ($items as $item) {
            if ((int) $item['qty'] > (int) $item['available_qty']) {
                throw new RuntimeException($item['equipment_name'] . ' มีจำนวนพร้อมยืมไม่เพียงพอ');
            }
        }

        $updateEquipment = $pdo->prepare(
            'UPDATE equipment SET available_qty = available_qty - ?, borrowed_qty = borrowed_qty + ?, updated_at = NOW() WHERE id = ?'
        );
        $logStmt = $pdo->prepare(
            "INSERT INTO stock_logs
                (equipment_id, borrow_request_id, action, qty, before_available_qty, after_available_qty, note, created_by)
             VALUES (?, ?, 'issue', ?, ?, ?, ?, ?)"
        );

        foreach ($items as $item) {
            $qty = (int) $item['qty'];
            $before = (int) $item['available_qty'];
            $after = $before - $qty;
            $updateEquipment->execute([$qty, $qty, (int) $item['equipment_id']]);
            $logStmt->execute([(int) $item['equipment_id'], $id, $qty, $before, $after, 'จ่ายอุปกรณ์', (int) $admin['id']]);
        }

        $stmt = $pdo->prepare("UPDATE borrow_requests SET status = 'borrowed', issued_by = ?, issued_at = NOW(), updated_at = NOW() WHERE id = ?");
        $stmt->execute([(int) $admin['id'], $id]);
        log_audit($pdo, 'issue_equipment', (int) $admin['id'], $id, null, $request['request_no']);
        send_telegram_notification($pdo, 'issued', request_notification_message($pdo, $id, 'เจ้าหน้าที่จ่ายอุปกรณ์แล้ว'), $id);
    } elseif ($action === 'return') {
        if ($request['status'] !== 'borrowed') {
            throw new RuntimeException('คำขอนี้ยังไม่พร้อมรับคืน');
        }

        $returnNote = trim((string) ($_POST['return_note'] ?? ''));
        ensure_checklist($pdo, $id, 'return');
        $checked = $_POST['checklist_return'] ?? [];
        $checked = is_array($checked) ? $checked : [];
        $definitions = checklist_definitions()['return'];
        foreach (array_keys($definitions) as $key) {
            if (!in_array($key, $checked, true)) {
                throw new RuntimeException('กรุณาตรวจสอบ checklist ตอนรับคืนให้ครบ');
            }
        }
        $checkStmt = $pdo->prepare(
            'UPDATE request_checklists
             SET is_checked = 1, checked_by = ?, checked_at = NOW()
             WHERE borrow_request_id = ? AND checklist_type = ? AND item_key = ?'
        );
        foreach ($checked as $key) {
            $checkStmt->execute([(int) $admin['id'], $id, 'return', (string) $key]);
        }
        $itemStmt = $pdo->prepare(
            "SELECT bi.*, e.available_qty, e.borrowed_qty
             FROM borrow_items bi
             INNER JOIN equipment e ON e.id = bi.equipment_id
             WHERE bi.borrow_request_id = ?
             FOR UPDATE"
        );
        $itemStmt->execute([$id]);
        $items = $itemStmt->fetchAll();

        $updateEquipment = $pdo->prepare(
            'UPDATE equipment SET available_qty = available_qty + ?, borrowed_qty = GREATEST(borrowed_qty - ?, 0), updated_at = NOW() WHERE id = ?'
        );
        $updateItem = $pdo->prepare('UPDATE borrow_items SET returned_qty = qty WHERE id = ?');
        $logStmt = $pdo->prepare(
            "INSERT INTO stock_logs
                (equipment_id, borrow_request_id, action, qty, before_available_qty, after_available_qty, note, created_by)
             VALUES (?, ?, 'return', ?, ?, ?, ?, ?)"
        );

        foreach ($items as $item) {
            $qty = (int) $item['qty'] - (int) $item['returned_qty'];
            if ($qty <= 0) {
                continue;
            }

            $before = (int) $item['available_qty'];
            $after = $before + $qty;
            $updateEquipment->execute([$qty, $qty, (int) $item['equipment_id']]);
            $updateItem->execute([(int) $item['id']]);
            $logStmt->execute([(int) $item['equipment_id'], $id, $qty, $before, $after, $returnNote !== '' ? $returnNote : 'รับคืนอุปกรณ์', (int) $admin['id']]);
        }

        $stmt = $pdo->prepare("UPDATE borrow_requests SET status = 'returned', returned_by = ?, returned_at = NOW(), return_note = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([(int) $admin['id'], $returnNote !== '' ? $returnNote : null, $id]);
        log_audit($pdo, 'return_equipment', (int) $admin['id'], $id, null, $request['request_no']);
        send_telegram_notification($pdo, 'returned', request_notification_message($pdo, $id, 'คืนอุปกรณ์แล้ว'), $id);
    } else {
        throw new RuntimeException('ไม่พบ action ที่ต้องการ');
    }

    $pdo->commit();
    redirect('admin/request_detail.php?id=' . $id);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(422);
    $message = e($exception->getMessage());
    echo '<!doctype html><html lang="th"><head><meta charset="utf-8"><title>Action failed</title></head><body>';
    echo '<p>' . $message . '</p>';
    echo '<p><a href="' . e(base_url('admin/request_detail.php?id=' . $id)) . '">กลับไปหน้าคำขอ</a></p>';
    echo '</body></html>';
}
