<?php
require 'db.php';

$pid  = (int)($_POST['product_id'] ?? 0);
$size = trim($_POST['size'] ?? '');
$qty  = (int)($_POST['qty'] ?? 1);
if ($qty < 1) $qty = 1;

if (!$pid || $size === '') {
    header('Location: /');
    exit;
}

$stmt = $mysqli->prepare("SELECT stock FROM product_sizes WHERE product_id = ? AND size = ?");
$stmt->bind_param('is', $pid, $size);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) {
    header('Location: /product.php?id=' . $pid);
    exit;
}

if (empty($_SESSION['cart'])) $_SESSION['cart'] = [];

$key = $pid . '_' . $size;
$already_in_line = $_SESSION['cart'][$key]['qty'] ?? 0;

// у zofuu: один товар в одни руки.
// если в корзине уже есть ДРУГАЯ позиция — отказ.
if (CART_MAX_LINES > 0 && !isset($_SESSION['cart'][$key]) && count($_SESSION['cart']) >= CART_MAX_LINES) {
    $_SESSION['flash'] = 'В корзине уже есть товар. Один в одни руки — оформите или удалите текущий.';
    header('Location: /product.php?id=' . $pid);
    exit;
}

$new_qty = $already_in_line + $qty;

// верхняя планка по строке
$cap = $row['stock'];
if (CART_MAX_PER_ITEM > 0 && CART_MAX_PER_ITEM < $cap) $cap = CART_MAX_PER_ITEM;

if ($new_qty > $cap) {
    $new_qty = $cap;
    $_SESSION['flash'] = 'Только ' . $cap . ' шт. этого товара в один заказ.';
}

$_SESSION['cart'][$key] = [
    'product_id' => $pid,
    'size'       => $size,
    'qty'        => $new_qty,
];

header('Location: /product.php?id=' . $pid);
