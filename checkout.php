<?php
require 'db.php';
require 'lib.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /login.php?back=/checkout.php');
    exit;
}

if (empty($_SESSION['cart'])) {
    header('Location: /cart.php');
    exit;
}

$stmt = $mysqli->prepare("SELECT name, phone, address FROM users WHERE id = ?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();

$err = '';

$ids = array_unique(array_column($_SESSION['cart'], 'product_id'));
$in  = implode(',', array_map('intval', $ids));
$prods = [];
if ($in) {
    $res = $mysqli->query("SELECT id, title, price FROM products WHERE id IN ($in)");
    while ($p = $res->fetch_assoc()) $prods[$p['id']] = $p;
}

$lines = [];
$total = 0;
foreach ($_SESSION['cart'] as $c) {
    if (!isset($prods[$c['product_id']])) continue;
    $p = $prods[$c['product_id']];
    $sum = $p['price'] * $c['qty'];
    $total += $sum;
    $lines[] = ['p' => $p, 'c' => $c, 'sum' => $sum];
}

$old = [
    'name'    => $_POST['name']    ?? $me['name']    ?? '',
    'phone'   => $_POST['phone']   ?? $me['phone']   ?? '',
    'address' => $_POST['address'] ?? $me['address'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone_raw = trim($_POST['phone'] ?? '');
    $addr = trim($_POST['address'] ?? '');

    $card_raw = $_POST['card'] ?? '';
    $cvv      = trim($_POST['cvv'] ?? '');
    $expiry   = trim($_POST['expiry'] ?? '');

    if (($r = validate_name($name)) !== true)        $err = ucfirst($r) . '.';
    elseif (!($phone = normalize_phone($phone_raw))) $err = 'Телефон в странном формате. Пример: +7 999 123-45-67.';
    elseif (($r = validate_address($addr)) !== true) $err = ucfirst($r) . '.';
    else {
        $card = normalize_card($card_raw);
        if (($r = validate_card($card)) !== true)    $err = 'Карта: ' . $r . '.';
        elseif (($r = validate_cvv($cvv)) !== true)  $err = $r . '.';
        elseif (($r = validate_expiry($expiry)) !== true) $err = 'Срок: ' . $r . '.';
    }

    if (!$err) {
        $card_mask = mask_card($card);

        $mysqli->begin_transaction();
        try {
            $real_total = 0;
            $ord_items  = [];

            if (CART_MAX_LINES > 0 && count($lines) > CART_MAX_LINES) {
                throw new Exception('В одном заказе максимум ' . CART_MAX_LINES . ' позиций.');
            }

            foreach ($lines as $L) {
                $pid  = $L['c']['product_id'];
                $size = $L['c']['size'];
                $qty  = $L['c']['qty'];

                if (CART_MAX_PER_ITEM > 0 && $qty > CART_MAX_PER_ITEM) {
                    throw new Exception('"' . $L['p']['title'] . '" — больше ' . CART_MAX_PER_ITEM . ' шт. в один заказ нельзя.');
                }

                $q = $mysqli->prepare("SELECT id, stock FROM product_sizes WHERE product_id = ? AND size = ? FOR UPDATE");
                $q->bind_param('is', $pid, $size);
                $q->execute();
                $s = $q->get_result()->fetch_assoc();
                if (!$s || $s['stock'] < $qty) {
                    throw new Exception('Не хватает: ' . $L['p']['title'] . ' (' . $size . ').');
                }
                $real_total += $L['p']['price'] * $qty;
                $ord_items[] = [
                    'pid' => $pid, 'size' => $size, 'qty' => $qty,
                    'title' => $L['p']['title'], 'price' => $L['p']['price'],
                ];
            }

            $uid = $_SESSION['user_id'];
            $ins = $mysqli->prepare("INSERT INTO orders (user_id, total, status, payment_card_mask, address, phone, name, paid_at)
                                     VALUES (?, ?, 'paid', ?, ?, ?, ?, NOW())");
            $ins->bind_param('iissss', $uid, $real_total, $card_mask, $addr, $phone, $name);
            $ins->execute();
            $order_id = $ins->insert_id;

            $it = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, size, title_snapshot, price_snapshot, quantity) VALUES (?, ?, ?, ?, ?, ?)");
            $dec = $mysqli->prepare("UPDATE product_sizes SET stock = stock - ? WHERE product_id = ? AND size = ?");

            foreach ($ord_items as $oi) {
                $it->bind_param('iissii', $order_id, $oi['pid'], $oi['size'], $oi['title'], $oi['price'], $oi['qty']);
                $it->execute();
                $dec->bind_param('iis', $oi['qty'], $oi['pid'], $oi['size']);
                $dec->execute();
            }

            $mysqli->commit();
            $_SESSION['cart'] = [];

            header('Location: /order.php?id=' . $order_id . '&new=1');
            exit;

        } catch (Exception $e) {
            $mysqli->rollback();
            $err = $e->getMessage();
        }
    }
}

$page_title = 'Оформление';
include 'header.php';
?>

<div class="eyebrow">Шаг финал — доставка и оплата</div>
<h1>Оформление</h1>

<?php if ($err): ?>
    <div class="err"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<div class="checkout">

    <form method="post" class="form ck-form" autocomplete="off">
        <h2>Куда отправить</h2>
        <label>Имя
            <input type="text" name="name" value="<?= htmlspecialchars($old['name']) ?>" required>
        </label>
        <label>Телефон
            <input type="tel" name="phone" value="<?= htmlspecialchars($old['phone']) ?>" placeholder="+7 999 123-45-67" required>
        </label>
        <label>Адрес доставки
            <textarea name="address" rows="3" required><?= htmlspecialchars($old['address']) ?></textarea>
        </label>

        <h2 style="margin-top: 16px;">Оплата картой</h2>
        <label>Номер карты
            <input type="text" name="card" inputmode="numeric" maxlength="23"
                   value="<?= htmlspecialchars($_POST['card'] ?? '') ?>"
                   placeholder="1234 5678 9012 3456" id="cardInput" required>
        </label>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 28px;">
            <label>Срок · MM/YY
                <input type="text" name="expiry" maxlength="5"
                       value="<?= htmlspecialchars($_POST['expiry'] ?? '') ?>"
                       placeholder="12/29" id="expInput" required>
            </label>
            <label>CVV
                <input type="text" name="cvv" inputmode="numeric" maxlength="4"
                       value="<?= htmlspecialchars($_POST['cvv'] ?? '') ?>"
                       placeholder="123" required>
            </label>
        </div>

        <button class="btn btn-fill" type="submit">
            Оплатить и подтвердить
            <span class="arrow">→</span>
        </button>
    </form>

    <aside class="ck-items">
        <h2>В заказе</h2>
        <table>
            <?php foreach ($lines as $L): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($L['p']['title']) ?>
                        <div style="font-size: 11px; letter-spacing: 1.5px; text-transform: uppercase; color: #8a7a68; margin-top: 4px;">
                            <?= htmlspecialchars($L['c']['size']) ?> · <?= $L['c']['qty'] ?> шт.
                        </div>
                    </td>
                    <td><?= number_format($L['sum'], 0, '', ' ') ?> ₽</td>
                </tr>
            <?php endforeach; ?>
        </table>
        <div class="ck-total">
            <div class="label">К оплате</div>
            <b><?= number_format($total, 0, '', ' ') ?> ₽</b>
        </div>
    </aside>

</div>

<script>
(function () {
    var card = document.getElementById('cardInput');
    if (card) {
        card.addEventListener('input', function () {
            var d = card.value.replace(/\D/g, '').slice(0, 19);
            card.value = d.replace(/(.{4})/g, '$1 ').trim();
        });
    }
    var exp = document.getElementById('expInput');
    if (exp) {
        exp.addEventListener('input', function () {
            var d = exp.value.replace(/\D/g, '').slice(0, 4);
            if (d.length >= 3) d = d.slice(0,2) + '/' + d.slice(2);
            exp.value = d;
        });
    }
})();
</script>

<?php include 'footer.php'; ?>
