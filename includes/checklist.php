<?php
declare(strict_types=1);

function checklist_definitions(): array
{
    return [
        'issue' => [
            'verify_items' => 'ตรวจจำนวนและรายการอุปกรณ์ตรงกับคำขอ',
            'check_condition' => 'ตรวจสภาพอุปกรณ์ก่อนจ่าย',
            'explain_return' => 'แจ้งกำหนดคืนและเงื่อนไขการใช้งาน',
        ],
        'return' => [
            'verify_return_qty' => 'ตรวจจำนวนอุปกรณ์ที่รับคืน',
            'check_return_condition' => 'ตรวจสภาพอุปกรณ์หลังใช้งาน',
            'record_damage' => 'บันทึกหมายเหตุหรือความเสียหายถ้ามี',
        ],
    ];
}

function ensure_checklist(PDO $pdo, int $requestId, string $type): void
{
    $definitions = checklist_definitions()[$type] ?? [];
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO request_checklists (borrow_request_id, checklist_type, item_key, item_label)
         VALUES (?, ?, ?, ?)'
    );

    foreach ($definitions as $key => $label) {
        $stmt->execute([$requestId, $type, $key, $label]);
    }
}

function fetch_checklist(PDO $pdo, int $requestId, string $type): array
{
    ensure_checklist($pdo, $requestId, $type);
    $stmt = $pdo->prepare(
        'SELECT * FROM request_checklists
         WHERE borrow_request_id = ? AND checklist_type = ?
         ORDER BY id ASC'
    );
    $stmt->execute([$requestId, $type]);
    return $stmt->fetchAll();
}

function checklist_complete(PDO $pdo, int $requestId, string $type): bool
{
    ensure_checklist($pdo, $requestId, $type);
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM request_checklists
         WHERE borrow_request_id = ? AND checklist_type = ? AND is_checked = 0'
    );
    $stmt->execute([$requestId, $type]);
    return (int) $stmt->fetchColumn() === 0;
}
