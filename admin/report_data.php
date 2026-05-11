<?php
declare(strict_types=1);

function report_types(): array
{
    return [
        'borrow_return' => 'รายงานยืม-คืน',
        'pending' => 'คำขอรออนุมัติ',
        'issued' => 'รายการที่จ่ายแล้ว',
        'overdue' => 'รายการเกินกำหนดคืน',
        'popular' => 'อุปกรณ์ที่ถูกยืมบ่อย',
        'inventory' => 'อุปกรณ์คงเหลือ',
        'stock' => 'ประวัติ Stock',
        'borrower' => 'ตามชื่อผู้ยืม',
        'department' => 'ตามหน่วยงาน',
    ];
}

function fetch_report(PDO $pdo, string $type, string $startDate = '', string $endDate = '', string $keyword = ''): array
{
    $types = report_types();
    if (!isset($types[$type])) {
        $type = 'borrow_return';
    }

    $dateWhere = '';
    $params = [];
    if ($startDate !== '') {
        $dateWhere .= ' AND br.created_at >= ?';
        $params[] = $startDate . ' 00:00:00';
    }
    if ($endDate !== '') {
        $dateWhere .= ' AND br.created_at <= ?';
        $params[] = $endDate . ' 23:59:59';
    }

    if ($type === 'inventory') {
        $stmt = $pdo->query(
            "SELECT e.equipment_name AS 'อุปกรณ์', COALESCE(c.category_name, '-') AS 'หมวดหมู่',
                    e.total_qty AS 'ทั้งหมด', e.available_qty AS 'พร้อมยืม',
                    e.borrowed_qty AS 'ถูกยืม', e.damaged_qty AS 'ชำรุด',
                    e.unit AS 'หน่วย', e.status AS 'สถานะ'
             FROM equipment e
             LEFT JOIN categories c ON c.id = e.category_id
             ORDER BY e.equipment_name ASC"
        );
        return ['title' => $types[$type], 'rows' => $stmt->fetchAll()];
    }

    if ($type === 'stock') {
        $stockParams = [];
        $stockWhere = '';
        if ($startDate !== '') {
            $stockWhere .= ' AND sl.created_at >= ?';
            $stockParams[] = $startDate . ' 00:00:00';
        }
        if ($endDate !== '') {
            $stockWhere .= ' AND sl.created_at <= ?';
            $stockParams[] = $endDate . ' 23:59:59';
        }
        $stmt = $pdo->prepare(
            "SELECT sl.created_at AS 'วันที่', e.equipment_name AS 'อุปกรณ์', sl.action AS 'Action',
                    sl.qty AS 'จำนวน', sl.before_available_qty AS 'ก่อน', sl.after_available_qty AS 'หลัง',
                    COALESCE(br.request_no, '-') AS 'เลขคำขอ', COALESCE(a.fullname, '-') AS 'ผู้บันทึก',
                    COALESCE(sl.note, '-') AS 'หมายเหตุ'
             FROM stock_logs sl
             INNER JOIN equipment e ON e.id = sl.equipment_id
             LEFT JOIN borrow_requests br ON br.id = sl.borrow_request_id
             LEFT JOIN admins a ON a.id = sl.created_by
             WHERE 1=1 {$stockWhere}
             ORDER BY sl.created_at DESC"
        );
        $stmt->execute($stockParams);
        return ['title' => $types[$type], 'rows' => $stmt->fetchAll()];
    }

    if ($type === 'popular') {
        $stmt = $pdo->prepare(
            "SELECT e.equipment_name AS 'อุปกรณ์', SUM(bi.qty) AS 'จำนวนที่ถูกขอ/ยืม', COUNT(DISTINCT br.id) AS 'จำนวนคำขอ'
             FROM borrow_items bi
             INNER JOIN equipment e ON e.id = bi.equipment_id
             INNER JOIN borrow_requests br ON br.id = bi.borrow_request_id
             WHERE br.status IN ('approved','borrowed','returned') {$dateWhere}
             GROUP BY e.id
             ORDER BY SUM(bi.qty) DESC, COUNT(DISTINCT br.id) DESC"
        );
        $stmt->execute($params);
        return ['title' => $types[$type], 'rows' => $stmt->fetchAll()];
    }

    $statusWhere = '';
    if ($type === 'pending') {
        $statusWhere = " AND br.status = 'pending'";
    } elseif ($type === 'issued') {
        $statusWhere = " AND br.status = 'borrowed'";
    } elseif ($type === 'overdue') {
        $statusWhere = " AND br.status = 'borrowed' AND br.due_date < CURDATE()";
    }

    if ($type === 'borrower' && $keyword !== '') {
        $statusWhere .= ' AND br.borrower_name LIKE ?';
        $params[] = '%' . $keyword . '%';
    }

    if ($type === 'department' && $keyword !== '') {
        $statusWhere .= ' AND br.borrower_department LIKE ?';
        $params[] = '%' . $keyword . '%';
    }

    $stmt = $pdo->prepare(
        "SELECT br.request_no AS 'เลขคำขอ', br.borrower_name AS 'ผู้ยืม',
                br.borrower_phone AS 'เบอร์โทร', COALESCE(br.borrower_department, '-') AS 'หน่วยงาน',
                br.borrow_date AS 'วันที่ยืม', br.due_date AS 'กำหนดคืน',
                br.status AS 'สถานะ',
                GROUP_CONCAT(CONCAT(e.equipment_name, ' ', bi.qty, ' ', e.unit) ORDER BY bi.id SEPARATOR ', ') AS 'รายการอุปกรณ์'
         FROM borrow_requests br
         LEFT JOIN borrow_items bi ON bi.borrow_request_id = br.id
         LEFT JOIN equipment e ON e.id = bi.equipment_id
         WHERE 1=1 {$dateWhere} {$statusWhere}
         GROUP BY br.id
         ORDER BY br.created_at DESC"
    );
    $stmt->execute($params);
    return ['title' => $types[$type], 'rows' => $stmt->fetchAll()];
}
