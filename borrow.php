<?php
$pageTitle = 'ยืมอุปกรณ์ - SATIT IT Borrow';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$stmt = $pdo->query(
    "SELECT id, equipment_name, available_qty, unit
     FROM equipment
     WHERE status = 'active' AND available_qty > 0
     ORDER BY equipment_name ASC"
);
$equipment = $stmt->fetchAll();
?>
<section class="panel">
    <h1>ยืมอุปกรณ์</h1>
    <p>กรอกข้อมูลให้ครบถ้วน ระบบจะส่งคำขอให้เจ้าหน้าที่ IT ตรวจสอบและอนุมัติก่อนจ่ายอุปกรณ์</p>

    <?php if (!$equipment): ?>
        <div class="card">ยังไม่มีอุปกรณ์ที่พร้อมให้ยืมในระบบ</div>
    <?php else: ?>
        <form id="borrowForm" class="grid" method="post" action="<?= e(base_url('api/create_request.php')) ?>">
            <input class="hidden" type="text" name="website" tabindex="-1" autocomplete="off">

            <div class="grid two">
                <div class="field">
                    <label for="borrower_name">ชื่อ-สกุล *</label>
                    <input id="borrower_name" name="borrower_name" required>
                </div>
                <div class="field">
                    <label for="borrower_phone">เบอร์โทร *</label>
                    <input id="borrower_phone" name="borrower_phone" inputmode="numeric" maxlength="10" required>
                    <span class="help">ตัวเลข 9-10 หลัก</span>
                </div>
            </div>

            <div class="grid two">
                <div class="field">
                    <label for="borrower_department">หน่วยงาน/กลุ่มสาระ</label>
                    <input id="borrower_department" name="borrower_department">
                </div>
                <div class="field">
                    <label for="use_location">สถานที่ใช้งาน</label>
                    <input id="use_location" name="use_location">
                </div>
            </div>

            <div class="grid two">
                <div class="field">
                    <label for="borrow_date">วันที่ยืม *</label>
                    <input id="borrow_date" name="borrow_date" type="date" required>
                </div>
                <div class="field">
                    <label for="due_date">วันที่กำหนดคืน *</label>
                    <input id="due_date" name="due_date" type="date" required>
                </div>
            </div>

            <div class="field">
                <label>รายการอุปกรณ์ *</label>
                <div id="borrowItems" class="grid"></div>
                <button class="btn secondary" id="addItemBtn" type="button">เพิ่มรายการ</button>
            </div>

            <div class="field">
                <label for="purpose">วัตถุประสงค์ *</label>
                <textarea id="purpose" name="purpose" required></textarea>
            </div>

            <div class="actions">
                <button class="btn" type="submit">ส่งคำขอยืม</button>
                <a class="btn secondary" href="<?= e(base_url('index.php')) ?>">กลับหน้าแรก</a>
            </div>
        </form>

        <template id="borrowItemTemplate">
            <div class="borrow-item">
                <div class="field">
                    <select name="equipment_id[]" required>
                        <option value="">เลือกอุปกรณ์</option>
                        <?php foreach ($equipment as $item): ?>
                            <option value="<?= (int) $item['id'] ?>" data-available="<?= (int) $item['available_qty'] ?>" data-unit="<?= e($item['unit']) ?>">
                                <?= e($item['equipment_name']) ?> - พร้อมยืม <?= (int) $item['available_qty'] ?> <?= e($item['unit']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="help availability">เลือกอุปกรณ์เพื่อดูจำนวนคงเหลือ</span>
                    <input type="hidden" name="item_note[]" value="">
                </div>
                <div class="field">
                    <input name="qty[]" type="number" min="1" value="1" required>
                    <span class="error qty-error"></span>
                </div>
                <button class="btn secondary icon-btn remove-item" type="button" title="ลบรายการ">×</button>
            </div>
        </template>
        <script src="<?= e(base_url('assets/js/borrow.js')) ?>" defer></script>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
