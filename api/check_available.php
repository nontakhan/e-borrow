<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

$equipmentId = (int) ($_GET['equipment_id'] ?? 0);

if ($equipmentId <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'ไม่พบอุปกรณ์ที่ต้องการตรวจสอบ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id, equipment_name, available_qty, unit
     FROM equipment
     WHERE id = ? AND status = 'active'"
);
$stmt->execute([$equipmentId]);
$equipment = $stmt->fetch();

if (!$equipment) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'ไม่พบอุปกรณ์'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'success' => true,
    'data' => $equipment,
], JSON_UNESCAPED_UNICODE);
