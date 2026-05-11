<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

$stmt = $pdo->query(
    "SELECT id, equipment_name, available_qty, unit
     FROM equipment
     WHERE status = 'active' AND available_qty > 0
     ORDER BY equipment_name ASC"
);

echo json_encode([
    'success' => true,
    'data' => $stmt->fetchAll(),
], JSON_UNESCAPED_UNICODE);
