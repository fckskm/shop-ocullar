<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $key    = $_POST['key'] ?? '';

    if ($action === 'remove' && isset($_SESSION['cart'][$key])) {
        unset($_SESSION['cart'][$key]);
    }
    if ($action === 'update' && isset($_SESSION['cart'][$key])) {
        $qty = (int)($_POST['qty'] ?? 1);
        if ($qty < 1) $qty = 1;

        $row = $_SESSION['cart'][$key];
        $stmt = $mysqli->prepare("SELECT stock FROM product_sizes WHERE product_id = ? AND size = ?");
        $stmt->bind_param('is', $row['product_id'], $row['size']);
        $stmt->execute();
        $s = $stmt->get_result()->fetch_assoc();
        if ($s) {
            $cap = $s['stock'];
            if (CART_MAX_PER_ITEM > 0 && CART_MAX_PER_ITEM < $cap) $cap = CART_MAX_PER_ITEM;
            if ($qty > $cap) {
                $qty = $cap;
                $_SESSION['flash'] = 'Только ' . $cap . ' шт. этого товара в один заказ.';
            }
            $_SESSION['cart'][$key]['qty'] = $qty;
        }
    }
    header('Location: /cart.php');
    exit;
}

$rows = [];
$total = 0;
$total_items = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_unique(array_column($_SESSION['cart'], 'product_id'));
    $in  = implode(',', array_map('intval', $ids));
    $prods = [];
    if ($in) {
        $res = $mysqli->query("SELECT id, title, brand, price, image FROM products WHERE id IN ($in)");
        while ($p = $res->fetch_assoc()) $prods[$p['id']] = $p;
    }

    foreach ($_SESSION['cart'] as $key => $c) {
        if (!isset($prods[$c['product_id']])) continue;
        $p = $prods[$c['product_id']];
        $sum = $p['price'] * $c['qty'];
        $total += $sum;
        $total_items += $c['qty'];
        $rows[] = [
            'key' => $key, 'pid' => $c['product_id'],
            'title' => $p['title'], 'brand' => $p['brand'],
            'image' => $p['image'], 'size' => $c['size'],
            'price' => $p['price'], 'qty' => $c['qty'], 'sum' => $sum,
        ];
    }
}

$page_title = 'Корзина';
include 'header.php';
?>

<div class="eyebrow">Ваш выбор</div>
<h1>Корзина</h1>

<?php if (!$rows): ?>
    <p class="muted" style="margin-top:30px">Пока пусто. <a href="/">Перейти в каталог</a></p>
<?php else: ?>

<div class="cart-wrap">

    <ul class="cart-list">
        <?php foreach ($rows as $r): ?>
            <li class="cart-row">
                <div class="thumb">
                    <?php if (!empty($r['image'])): ?>
                        <img src="/uploads/<?= $r['pid'] ?>.png" alt="">
                    <?php endif; ?>
                </div>
                <div class="body">
                    <div class="b-title"><?= htmlspecialchars($r['title']) ?></div>
                    <div class="b-sub"><?= htmlspecialchars($r['brand']) ?> · <?= htmlspecialchars($r['size']) ?></div>
                    <div class="b-controls">
                        <form method="post" class="qty-form">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="key" value="<?= htmlspecialchars($r['key']) ?>">
                            <input type="number" name="qty" value="<?= $r['qty'] ?>" min="1" onchange="this.form.submit()">
                        </form>
                        <form method="post" onsubmit="return confirm('Удалить?')">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="key" value="<?= htmlspecialchars($r['key']) ?>">
                            <button type="submit" class="del">удалить</button>
                        </form>
                    </div>
                </div>
                <div class="sum"><?= number_format($r['sum'], 0, '', ' ') ?> ₽</div>
            </li>
        <?php endforeach; ?>
    </ul>

    <aside class="cart-summary">
        <h2>Итог</h2>
        <div class="sum-line">
            <span>Товаров</span>
            <span><?= $total_items ?> шт.</span>
        </div>
        <div class="sum-line">
            <span>Доставка</span>
            <span>посчитаем позже</span>
        </div>
        <div class="total">
            <div class="lbl">К оплате</div>
            <div class="v"><?= number_format($total, 0, '', ' ') ?> ₽</div>
        </div>
        <a href="/checkout.php" class="btn btn-fill" style="width:100%; justify-content:center;">
            Оформить заказ
            <span class="arrow">→</span>
        </a>
    </aside>

</div>

<?php endif; ?>

<?php include 'footer.php'; ?>
