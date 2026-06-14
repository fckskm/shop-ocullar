<?php
require 'db.php';
$page_title = 'Каталог';
$body_class = 'home';

$sql = "SELECT p.*, COALESCE(SUM(s.stock), 0) AS total_stock
        FROM products p
        LEFT JOIN product_sizes s ON s.product_id = p.id
        GROUP BY p.id
        ORDER BY p.id DESC";
$rows = $mysqli->query($sql);

include 'header.php';
?>

<section class="hero">
    <div class="num">01</div>
    <div class="text">
        <div class="eyebrow">Издание №1 · Весна–Лето</div>
        <h1>Каталог</h1>
        <div class="by">подобрано вручную</div>
    </div>
</section>

<p class="subtitle">Солнцезащитные и оптические оправы. Каждая модель — небольшим тиражом.</p>

<div class="grid">
<?php while ($p = $rows->fetch_assoc()): ?>
    <a class="card" href="/product.php?id=<?= $p['id'] ?>">
        <div class="pic">
            <?php if (!empty($p['image'])): ?>
                <img src="/uploads/<?= $p['id'] ?>.png" alt="">
            <?php else: ?>
                <div class="ph">фото ожидается</div>
            <?php endif; ?>
        </div>
        <div class="brand"><?= htmlspecialchars($p['brand']) ?></div>
        <div class="title"><?= htmlspecialchars($p['title']) ?></div>
        <div class="price"><?= number_format($p['price'], 0, '', ' ') ?> ₽</div>
        <?php if ($p['total_stock'] == 0): ?>
            <div class="out">— скоро будет —</div>
        <?php endif; ?>
    </a>
<?php endwhile; ?>
</div>

<?php include 'footer.php'; ?>
