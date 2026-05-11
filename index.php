<?php
$pageTitle = 'ยืมอุปกรณ์ - SATIT IT Borrow';
$extraHead = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$departments = fetch_borrow_options($pdo, 'department');

$stmt = $pdo->query(
    "SELECT id, equipment_name, available_qty, unit
     FROM equipment
     WHERE status = 'active' AND available_qty > 0
     ORDER BY equipment_name ASC"
);
$equipment = $stmt->fetchAll();
?>
<section class="borrow-landing">
    <div class="borrow-topbar">
        <a class="brand" href="<?= e(base_url('index.php')) ?>">SATIT IT Borrow</a>
        <div class="header-actions">
            <a class="btn secondary small" href="<?= e(base_url('check_request.php')) ?>">ตรวจสอบสถานะ</a>
            <a class="btn secondary small" href="<?= e(base_url('admin/login.php')) ?>">Admin</a>
        </div>
    </div>

    <div class="borrow-copy">
        <h1>ยืมอุปกรณ์</h1>
        <p>กรอกคำขอยืมอุปกรณ์ IT ได้ทันที ระบบจะส่งคำขอให้เจ้าหน้าที่ตรวจสอบและอนุมัติก่อนจ่ายอุปกรณ์</p>
    </div>

    <?php if (!$equipment): ?>
        <div class="card">ยังไม่มีอุปกรณ์ที่พร้อมให้ยืมในระบบ</div>
    <?php else: ?>
        <div class="borrow-layout">
            <form id="borrowForm" class="borrow-form-panel" method="post" action="<?= e(base_url('api/create_request.php')) ?>">
                <input class="hidden" type="text" name="website" tabindex="-1" autocomplete="off">

                <div class="form-section-title">
                    <h2>ข้อมูลผู้ยืม</h2>
                    <span>ใช้เวลาประมาณ 2 นาที</span>
                </div>

                <div class="grid two">
                    <div class="field">
                        <label for="borrower_name">ชื่อ-สกุล *</label>
                        <input id="borrower_name" name="borrower_name" placeholder="กรอกชื่อผู้ยืม" required>
                    </div>
                    <div class="field">
                        <label for="borrower_phone">เบอร์โทร *</label>
                        <input id="borrower_phone" name="borrower_phone" inputmode="numeric" maxlength="10" placeholder="เช่น 0812345678" required>
                    </div>
                </div>

                <div class="field">
                    <label for="borrower_department">หน่วยงาน/กลุ่มสาระ</label>
                    <select id="borrower_department" class="select2-field" name="borrower_department" data-placeholder="เลือกหน่วยงาน/กลุ่มสาระ">
                        <option value=""></option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?= e($department['option_name']) ?>"><?= e($department['option_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-section-title">
                    <h2>รายละเอียดการยืม</h2>
                    <span>เลือกวันและรายการอุปกรณ์</span>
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
                    <button class="btn secondary add-item-btn" id="addItemBtn" type="button">เพิ่มรายการ</button>
                </div>

                <div class="field">
                    <label for="purpose">วัตถุประสงค์ *</label>
                    <textarea id="purpose" name="purpose" placeholder="ระบุวัตถุประสงค์และรายละเอียดการใช้งาน" required></textarea>
                </div>

                <div class="actions">
                    <button class="btn primary-submit" type="submit">ส่งคำขอยืม</button>
                </div>
            </form>

            <aside class="borrow-guide">
                <h2>ขั้นตอนหลังส่งคำขอ</h2>
                <div class="guide-step">
                    <strong>1</strong>
                    <div>
                        <h3>รับเลขคำขอ</h3>
                        <p>ระบบจะแสดงเลขคำขอสำหรับใช้ติดตามสถานะ</p>
                    </div>
                </div>
                <div class="guide-step">
                    <strong>2</strong>
                    <div>
                        <h3>รอเจ้าหน้าที่อนุมัติ</h3>
                        <p>ทีม IT ตรวจสอบจำนวนและช่วงเวลาที่ขอยืม</p>
                    </div>
                </div>
                <div class="guide-step">
                    <strong>3</strong>
                    <div>
                        <h3>รับอุปกรณ์</h3>
                        <p>นำเลขคำขอและเบอร์โทรมาติดต่อรับอุปกรณ์</p>
                    </div>
                </div>
                <a class="btn secondary full" href="<?= e(base_url('check_request.php')) ?>">ตรวจสอบสถานะ</a>
            </aside>
        </div>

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
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script src="<?= e(base_url('assets/js/borrow.js')) ?>" defer></script>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
