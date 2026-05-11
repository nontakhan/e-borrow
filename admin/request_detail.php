<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/checklist.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM borrow_requests WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$request = $stmt->fetch();

if (!$request) {
    http_response_code(404);
    exit('Request not found');
}

$itemStmt = $pdo->prepare(
    "SELECT bi.*, e.equipment_name, e.available_qty, e.borrowed_qty, e.unit
     FROM borrow_items bi
     INNER JOIN equipment e ON e.id = bi.equipment_id
     WHERE bi.borrow_request_id = ?
     ORDER BY bi.id ASC"
);
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();
$issueChecklist = in_array($request['status'], ['approved', 'borrowed', 'returned'], true) ? fetch_checklist($pdo, $id, 'issue') : [];
$returnChecklist = in_array($request['status'], ['borrowed', 'returned'], true) ? fetch_checklist($pdo, $id, 'return') : [];

$pageTitle = 'คำขอ ' . $request['request_no'];
$activeMenu = 'requests';

require_once __DIR__ . '/../includes/admin_header.php';
?>
<section class="detail-layout">
    <div class="admin-panel">
        <div class="section-title">
            <div>
                <h2><?= e($request['request_no']) ?></h2>
                <span class="badge <?= e(request_status_class($request['status'])) ?>"><?= e(request_status_label($request['status'])) ?></span>
            </div>
            <div class="actions inline-actions">
                <a class="btn secondary small" href="<?= e(base_url('admin/document_detail.php?id=' . (int) $request['id'])) ?>">เอกสาร/ลายเซ็น</a>
                <a class="btn secondary small" href="<?= e(base_url('admin/requests.php')) ?>">กลับรายการ</a>
            </div>
        </div>

        <div class="info-grid">
            <div><span>ผู้ยืม</span><strong><?= e($request['borrower_name']) ?></strong></div>
            <div><span>เบอร์โทร</span><strong><?= e($request['borrower_phone']) ?></strong></div>
            <div><span>หน่วยงาน</span><strong><?= e($request['borrower_department'] ?: '-') ?></strong></div>
            <div><span>สถานที่ใช้งาน</span><strong><?= e($request['use_location'] ?: '-') ?></strong></div>
            <div><span>วันที่ยืม</span><strong><?= e($request['borrow_date']) ?></strong></div>
            <div><span>กำหนดคืน</span><strong><?= e($request['due_date']) ?></strong></div>
        </div>

        <div class="admin-note">
            <span>วัตถุประสงค์</span>
            <p><?= e($request['purpose']) ?></p>
        </div>

        <?php if (!empty($request['reject_reason'])): ?>
            <div class="admin-note danger">
                <span>เหตุผลที่ไม่อนุมัติ</span>
                <p><?= e($request['reject_reason']) ?></p>
            </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>อุปกรณ์</th>
                    <th>จำนวนขอยืม</th>
                    <th>คืนแล้ว</th>
                    <th>พร้อมยืมตอนนี้</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['equipment_name']) ?></td>
                        <td><?= (int) $item['qty'] ?> <?= e($item['unit']) ?></td>
                        <td><?= (int) $item['returned_qty'] ?> <?= e($item['unit']) ?></td>
                        <td><?= (int) $item['available_qty'] ?> <?= e($item['unit']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="admin-panel action-panel">
        <h2>การดำเนินการ</h2>
        <?php if ($request['status'] === 'pending'): ?>
            <form method="post" action="<?= e(base_url('admin/request_action.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
                <input type="hidden" name="action" value="approve">
                <button class="btn full" type="submit">อนุมัติ</button>
            </form>
            <form class="grid" method="post" action="<?= e(base_url('admin/request_action.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <div class="field">
                    <label for="reject_reason">เหตุผลที่ไม่อนุมัติ</label>
                    <textarea id="reject_reason" name="reject_reason" required></textarea>
                </div>
                <button class="btn danger full" type="submit">ไม่อนุมัติ</button>
            </form>
        <?php elseif ($request['status'] === 'approved'): ?>
            <p>ตรวจจำนวนอุปกรณ์ก่อนจ่าย ระบบจะตัด stock เมื่อกดยืนยันจ่ายอุปกรณ์</p>
            <form method="post" action="<?= e(base_url('admin/request_action.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
                <input type="hidden" name="action" value="issue">
                <div class="checklist-box">
                    <h3>ตรวจสอบก่อนจ่าย</h3>
                    <?php foreach ($issueChecklist as $check): ?>
                        <label class="check-row">
                            <input type="checkbox" name="checklist_issue[]" value="<?= e($check['item_key']) ?>" <?= (int) $check['is_checked'] === 1 ? 'checked' : '' ?>>
                            <span><?= e($check['item_label']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button class="btn full" type="submit">จ่ายอุปกรณ์</button>
            </form>
        <?php elseif ($request['status'] === 'borrowed'): ?>
            <form class="grid" method="post" action="<?= e(base_url('admin/request_action.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
                <input type="hidden" name="action" value="return">
                <div class="checklist-box">
                    <h3>ตรวจสอบตอนรับคืน</h3>
                    <?php foreach ($returnChecklist as $check): ?>
                        <label class="check-row">
                            <input type="checkbox" name="checklist_return[]" value="<?= e($check['item_key']) ?>" <?= (int) $check['is_checked'] === 1 ? 'checked' : '' ?>>
                            <span><?= e($check['item_label']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="field">
                    <label for="return_note">หมายเหตุการรับคืน</label>
                    <textarea id="return_note" name="return_note"></textarea>
                </div>
                <button class="btn full" type="submit">รับคืน</button>
            </form>
        <?php else: ?>
            <p>คำขอนี้ไม่ต้องดำเนินการเพิ่มเติมในขั้นตอน Phase 2</p>
            <?php if ($issueChecklist || $returnChecklist): ?>
                <div class="checklist-box">
                    <h3>Checklist</h3>
                    <?php foreach (array_merge($issueChecklist, $returnChecklist) as $check): ?>
                        <label class="check-row readonly">
                            <input type="checkbox" disabled <?= (int) $check['is_checked'] === 1 ? 'checked' : '' ?>>
                            <span><?= e($check['item_label']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </aside>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
