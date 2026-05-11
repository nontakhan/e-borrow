<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/documents.php');
}
verify_csrf();

$requestId = (int) ($_POST['borrow_request_id'] ?? 0);
$type = trim((string) ($_POST['signature_type'] ?? ''));
$signedByName = trim((string) ($_POST['signed_by_name'] ?? ''));
$signatureData = trim((string) ($_POST['signature_data'] ?? ''));

if ($requestId <= 0 || !in_array($type, ['issue', 'return'], true)) {
    redirect('admin/documents.php');
}

if ($signedByName === '' || !preg_match('/^data:image\/png;base64,/', $signatureData)) {
    http_response_code(422);
    echo '<p>กรุณาลงลายเซ็นและระบุชื่อผู้ลงนาม</p>';
    echo '<p><a href="' . e(base_url('admin/document_detail.php?id=' . $requestId)) . '">กลับไปหน้าเอกสาร</a></p>';
    exit;
}

$stmt = $pdo->prepare('SELECT request_no FROM borrow_requests WHERE id = ? LIMIT 1');
$stmt->execute([$requestId]);
$requestNo = $stmt->fetchColumn();
if (!$requestNo) {
    redirect('admin/documents.php');
}

$stmt = $pdo->prepare(
    "INSERT INTO request_signatures
        (borrow_request_id, signature_type, signature_data, signed_by_name, created_by)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        signature_data = VALUES(signature_data),
        signed_by_name = VALUES(signed_by_name),
        created_by = VALUES(created_by),
        created_at = CURRENT_TIMESTAMP"
);
$stmt->execute([$requestId, $type, $signatureData, $signedByName, (int) $admin['id']]);

log_audit($pdo, 'save_signature', (int) $admin['id'], $requestId, null, $requestNo . ':' . $type);
redirect('admin/document_detail.php?id=' . $requestId);
