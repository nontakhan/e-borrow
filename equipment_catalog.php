<?php
$pageTitle = 'รายการอุปกรณ์ - SATIT IT Borrow';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$keyword = trim((string) ($_GET['q'] ?? ''));
$categoryId = (int) ($_GET['category_id'] ?? 0);

$categoryStmt = $pdo->query("SELECT id, category_name FROM categories WHERE status = 'active' ORDER BY category_name ASC");
$categories = $categoryStmt->fetchAll();

$where = ["e.status = 'active'"];
$params = [];
if ($keyword !== '') {
    $where[] = 'e.equipment_name LIKE ?';
    $params[] = '%' . $keyword . '%';
}
if ($categoryId > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $categoryId;
}

$stmt = $pdo->prepare(
    "SELECT e.*, c.category_name
     FROM equipment e
     LEFT JOIN categories c ON c.id = e.category_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY e.available_qty DESC, e.equipment_name ASC"
);
$stmt->execute($params);
$equipment = $stmt->fetchAll();
?>
<section class="panel">
    <div class="section-title">
        <div>
            <h1>รายการอุปกรณ์พร้อมให้ยืม</h1>
            <p>ค้นหาอุปกรณ์ IT และดูจำนวนพร้อมยืมก่อนส่งคำขอ</p>
        </div>
        <a class="btn" href="<?= e(base_url('borrow.php')) ?>">ยืมอุปกรณ์</a>
    </div>

    <form class="filter-bar" method="get">
        <input name="q" value="<?= e($keyword) ?>" placeholder="ค้นหาอุปกรณ์">
        <select name="category_id">
            <option value="0">ทุกหมวดหมู่</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['category_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn secondary small" type="submit">ค้นหา</button>
    </form>

    <div class="catalog-grid">
        <?php foreach ($equipment as $item): ?>
            <?php
            $total = max((int) $item['total_qty'], 1);
            $available = (int) $item['available_qty'];
            $percent = min(100, max(0, ($available / $total) * 100));
            ?>
            <article class="catalog-card">
                <?php if (!empty($item['image_path'])): ?>
                    <img src="<?= e(base_url($item['image_path'])) ?>" alt="">
                <?php else: ?>
                    <div class="catalog-thumb">IT</div>
                <?php endif; ?>
                <div>
                    <h2><?= e($item['equipment_name']) ?></h2>
                    <p><?= e($item['category_name'] ?: 'ไม่ระบุหมวดหมู่') ?></p>
                </div>
                <div class="availability-bar"><i style="width: <?= $percent ?>%"></i></div>
                <strong>พร้อมยืม <?= $available ?> <?= e($item['unit']) ?></strong>
            </article>
        <?php endforeach; ?>
        <?php if (!$equipment): ?>
            <div class="card">ไม่พบอุปกรณ์ตามเงื่อนไขที่ค้นหา</div>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
