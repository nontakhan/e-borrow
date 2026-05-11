<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$honeypot = trim((string) ($_POST['website'] ?? ''));
if ($honeypot !== '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'ไม่สามารถส่งคำขอได้'], JSON_UNESCAPED_UNICODE);
    exit;
}

$ipAddress = client_ip();
$rateStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM borrow_requests
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
       AND borrower_phone = ?"
);

$borrowerName = trim((string) ($_POST['borrower_name'] ?? ''));
$borrowerPhone = normalize_phone((string) ($_POST['borrower_phone'] ?? ''));
$borrowerDepartment = trim((string) ($_POST['borrower_department'] ?? ''));
$borrowDate = trim((string) ($_POST['borrow_date'] ?? ''));
$dueDate = trim((string) ($_POST['due_date'] ?? ''));
$useLocation = trim((string) ($_POST['use_location'] ?? ''));
$purpose = trim((string) ($_POST['purpose'] ?? ''));
$notes = $_POST['item_note'] ?? [];
$equipmentIds = $_POST['equipment_id'] ?? [];
$quantities = $_POST['qty'] ?? [];

$errors = [];

$rateStmt->execute([$borrowerPhone]);
if ((int) $rateStmt->fetchColumn() >= 3) {
    $errors[] = 'ส่งคำขอถี่เกินไป กรุณารอสักครู่แล้วลองใหม่';
}

if ($borrowerName === '') {
    $errors[] = 'กรุณากรอกชื่อ-สกุล';
}

if (!is_valid_phone($borrowerPhone)) {
    $errors[] = 'กรุณากรอกเบอร์โทรเป็นตัวเลข 9-10 หลัก';
}

if ($borrowDate === '' || $dueDate === '') {
    $errors[] = 'กรุณาเลือกวันที่ยืมและวันที่คืน';
} elseif ($dueDate < $borrowDate) {
    $errors[] = 'วันที่คืนต้องไม่ก่อนวันที่ยืม';
}

if ($purpose === '') {
    $errors[] = 'กรุณากรอกวัตถุประสงค์';
}

if (!is_array($equipmentIds) || !is_array($quantities) || count($equipmentIds) === 0) {
    $errors[] = 'กรุณาเลือกรายการอุปกรณ์อย่างน้อย 1 รายการ';
}

$items = [];
foreach ($equipmentIds as $index => $equipmentId) {
    $id = (int) $equipmentId;
    $qty = (int) ($quantities[$index] ?? 0);
    $note = is_array($notes) ? trim((string) ($notes[$index] ?? '')) : '';

    if ($id <= 0 && $qty <= 0) {
        continue;
    }

    if ($id <= 0 || $qty <= 0) {
        $errors[] = 'กรุณาเลือกอุปกรณ์และจำนวนให้ครบทุกแถว';
        continue;
    }

    if (isset($items[$id])) {
        $items[$id]['qty'] += $qty;
        continue;
    }

    $items[$id] = [
        'equipment_id' => $id,
        'qty' => $qty,
        'note' => $note,
    ];
}

if (!$items) {
    $errors[] = 'กรุณาเลือกรายการอุปกรณ์อย่างน้อย 1 รายการ';
}

if ($errors) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode("\n", $errors)], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    $placeholders = implode(',', array_fill(0, count($items), '?'));
    $stmt = $pdo->prepare(
        "SELECT id, equipment_name, available_qty
         FROM equipment
         WHERE id IN ({$placeholders}) AND status = 'active'
         FOR UPDATE"
    );
    $stmt->execute(array_keys($items));
    $equipmentRows = $stmt->fetchAll();

    $equipmentMap = [];
    foreach ($equipmentRows as $row) {
        $equipmentMap[(int) $row['id']] = $row;
    }

    foreach ($items as $item) {
        $equipment = $equipmentMap[$item['equipment_id']] ?? null;
        if (!$equipment) {
            throw new RuntimeException('พบรายการอุปกรณ์ที่ไม่พร้อมให้ยืม');
        }

        if ($item['qty'] > (int) $equipment['available_qty']) {
            throw new RuntimeException($equipment['equipment_name'] . ' มีจำนวนพร้อมยืมไม่เพียงพอ');
        }
    }

    $requestNo = generate_request_no($pdo);
    $stmt = $pdo->prepare(
        "INSERT INTO borrow_requests
            (request_no, borrower_name, borrower_phone, borrower_department, borrow_date, due_date, use_location, purpose, status)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
    );
    $stmt->execute([
        $requestNo,
        $borrowerName,
        $borrowerPhone,
        $borrowerDepartment !== '' ? $borrowerDepartment : null,
        $borrowDate,
        $dueDate,
        $useLocation !== '' ? $useLocation : null,
        $purpose,
    ]);

    $requestId = (int) $pdo->lastInsertId();
    $itemStmt = $pdo->prepare(
        'INSERT INTO borrow_items (borrow_request_id, equipment_id, qty, note) VALUES (?, ?, ?, ?)'
    );

    foreach ($items as $item) {
        $itemStmt->execute([
            $requestId,
            $item['equipment_id'],
            $item['qty'],
            $item['note'] !== '' ? $item['note'] : null,
        ]);
    }

    log_audit($pdo, 'create_request', null, $requestId, null, 'Public request from ' . $ipAddress);
    send_telegram_notification($pdo, 'new_request', request_notification_message($pdo, $requestId, 'มีคำขอยืมอุปกรณ์ใหม่'), $requestId);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'request_no' => $requestNo,
        'redirect' => base_url('borrow_success.php?request_no=' . urlencode($requestNo)),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
