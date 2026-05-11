<?php
$pageTitle = 'ตรวจสอบสถานะ - SATIT IT Borrow';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$requestNo = trim((string) ($_GET['request_no'] ?? ''));
$phone = normalize_phone((string) ($_GET['phone'] ?? ''));
$request = null;
$items = [];
$error = '';

if ($requestNo !== '' || $phone !== '') {
    if ($requestNo === '' || !is_valid_phone($phone)) {
        $error = 'กรุณากรอกเลขคำขอและเบอร์โทรให้ถูกต้อง';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM borrow_requests WHERE request_no = ? AND borrower_phone = ? LIMIT 1');
        $stmt->execute([$requestNo, $phone]);
        $request = $stmt->fetch();

        if ($request) {
            $itemStmt = $pdo->prepare(
                "SELECT bi.qty, bi.returned_qty, e.equipment_name, e.unit
                 FROM borrow_items bi
                 INNER JOIN equipment e ON e.id = bi.equipment_id
                 WHERE bi.borrow_request_id = ?
                 ORDER BY bi.id ASC"
            );
            $itemStmt->execute([(int) $request['id']]);
            $items = $itemStmt->fetchAll();
        } else {
            $error = 'ไม่พบคำขอตามข้อมูลที่ระบุ';
        }
    }
}
?>
<section class="panel">
    <div class="section-title">
        <div>
            <h1>ตรวจสอบสถานะคำขอ</h1>
            <p>กรอกเลขคำขอและเบอร์โทรที่ใช้ส่งคำขอ</p>
        </div>
        <a class="btn secondary" href="<?= e(base_url('index.php')) ?>">ย้อนกลับหน้าแรก</a>
    </div>

    <form class="grid two" method="get">
        <div class="field">
            <label for="request_no">เลขคำขอ</label>
            <input id="request_no" name="request_no" value="<?= e($requestNo) ?>" placeholder="BR-20260507-0001" required>
        </div>
        <div class="field">
            <label for="phone">เบอร์โทร</label>
            <input id="phone" name="phone" inputmode="numeric" maxlength="10" value="<?= e($phone) ?>" required>
        </div>
        <div class="actions">
            <button class="btn" type="submit">ตรวจสอบ</button>
        </div>
    </form>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($request): ?>
        <div class="card status-card">
            <h2><?= e($request['request_no']) ?></h2>
            <span class="badge <?= e(request_status_class($request['status'])) ?>"><?= e(request_status_label($request['status'])) ?></span>
            <div class="public-timeline">
                <?php foreach (request_timeline_steps($request['status']) as $step): ?>
                    <div class="timeline-step <?= e($step['state']) ?>">
                        <span></span>
                        <strong><?= e($step['label']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
            <div>ผู้ยืม: <?= e($request['borrower_name']) ?></div>
            <div>วันที่ยืม: <?= e($request['borrow_date']) ?> | วันที่คืน: <?= e($request['due_date']) ?></div>
            <div>วัตถุประสงค์: <?= e($request['purpose']) ?></div>
            <?php if (!empty($request['reject_reason'])): ?>
                <div class="error">เหตุผลที่ไม่อนุมัติ: <?= e($request['reject_reason']) ?></div>
            <?php endif; ?>
        </div>

        <div class="table-wrap card">
            <table>
                <thead>
                <tr>
                    <th>อุปกรณ์</th>
                    <th>จำนวน</th>
                    <th>คืนแล้ว</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['equipment_name']) ?></td>
                        <td><?= (int) $item['qty'] ?> <?= e($item['unit']) ?></td>
                        <td><?= (int) $item['returned_qty'] ?> <?= e($item['unit']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="actions">
            <a class="btn" href="<?= e(base_url('request_receipt.php?request_no=' . urlencode($request['request_no']) . '&phone=' . urlencode($request['borrower_phone']))) ?>">พิมพ์ใบคำขอ</a>
            <a class="btn secondary" href="<?= e(base_url('index.php')) ?>">ยืมอุปกรณ์อีกครั้ง</a>
        </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
