<?php
if (!isset($me)) require __DIR__ . '/_check.php';
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($page_title) ? htmlspecialchars($page_title) . ' · admin' : 'admin' ?> · zofuu</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Manrope:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<link rel="stylesheet" href="/admin/admin.css">
</head>
<body class="admin">

<header class="adm-top">
    <div class="adm-brand">zofuu <span>/ admin</span></div>
    <nav class="adm-nav">
        <a href="/admin/">Дашборд</a>
        <a href="/admin/products.php">Товары</a>
        <a href="/admin/orders.php">Заказы</a>
        <a href="/admin/users.php">Пользователи</a>
    </nav>
    <div class="adm-me">
        <?= htmlspecialchars($me['name'] ?: $me['email']) ?>
        <a href="/" style="margin-left: 16px;">↗ сайт</a>
        <a href="/logout.php" style="margin-left: 12px;">выйти</a>
    </div>
</header>

<main class="adm-wrap">
