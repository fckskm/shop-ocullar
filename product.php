<?php
require 'db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /'); exit; }

$stmt = $mysqli->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if (!$product) { header('Location: /'); exit; }

$stmt = $mysqli->prepare("SELECT size, stock FROM product_sizes WHERE product_id = ? ORDER BY id");
$stmt->bind_param('i', $id);
$stmt->execute();
$sizes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$total = 0;
foreach ($sizes as $s) $total += $s['stock'];

$only_one = (count($sizes) === 1);

$page_title = $product['title'];
include 'header.php';
?>

<div class="product">

    <div class="info">
        <div class="eyebrow"><?= htmlspecialchars($product['brand']) ?> · <?= htmlspecialchars($product['category']) ?></div>
        <h1><?= htmlspecialchars($product['title']) ?></h1>
        <div class="price-big"><?= number_format($product['price'], 0, '', ' ') ?> ₽</div>
        <p class="desc"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

        <?php if ($total == 0): ?>
            <div class="stock-line">сейчас недоступно</div>
            <button class="btn disabled" disabled>нет в наличии</button>
        <?php else: ?>

            <?php if (defined('CART_MAX_LINES') && CART_MAX_LINES === 1): ?>
                <div class="label" style="color:#b85b34; margin-bottom: 18px;">— один товар в одни руки —</div>
            <?php endif; ?>


            <?php if (!$only_one): ?>
                <div class="label">ширина оправы</div>
            <?php endif; ?>

            <div class="sizes" id="sizes" <?= $only_one ? 'style="display:none"' : '' ?>>
                <?php foreach ($sizes as $s): ?>
                    <button type="button"
                            class="s <?= $s['stock'] == 0 ? 'gone' : '' ?>"
                            data-size="<?= htmlspecialchars($s['size']) ?>"
                            data-stock="<?= $s['stock'] ?>"
                            <?= $s['stock'] == 0 ? 'disabled' : '' ?>>
                        <?= htmlspecialchars($s['size']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="stock-line" id="stockLine">
                <?php if ($only_one && $sizes[0]['stock'] > 0): ?>
                    в наличии · <?= $sizes[0]['stock'] ?> шт.
                <?php else: ?>
                    выберите размер
                <?php endif; ?>
            </div>

            <form method="post" action="/cart_add.php">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                <input type="hidden" name="size" id="sizeInput"
                       value="<?= $only_one ? htmlspecialchars($sizes[0]['size']) : '' ?>">
                <input type="hidden" name="qty" value="1">
                <button class="btn btn-fill" id="addBtn" <?= $only_one ? '' : 'disabled' ?>>
                    Добавить в корзину
                    <span class="arrow">→</span>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div class="photo">
        <?php if (!empty($product['image'])): ?>
            <img src="/uploads/<?= $product['id'] ?>.png" alt="">
        <?php else: ?>
            <div class="ph">фото ожидается</div>
        <?php endif; ?>
    </div>

</div>

<script>
(function () {
    var box = document.getElementById('sizes');
    if (!box) return;
    var sizeInput = document.getElementById('sizeInput');
    var addBtn = document.getElementById('addBtn');
    var stockLine = document.getElementById('stockLine');

    box.addEventListener('click', function (e) {
        var b = e.target.closest('.s');
        if (!b || b.classList.contains('gone')) return;

        var all = box.querySelectorAll('.s');
        for (var i = 0; i < all.length; i++) all[i].classList.remove('active');
        b.classList.add('active');

        sizeInput.value = b.dataset.size;
        addBtn.disabled = false;
        addBtn.classList.remove('disabled');
        stockLine.textContent = 'в наличии · ' + b.dataset.stock + ' шт.';
    });
})();
</script>

<?php include 'footer.php'; ?>
