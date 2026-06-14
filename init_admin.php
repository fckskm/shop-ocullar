<?php
// одноразовый — открой в браузере, потом удали
require 'db.php';

$email = 'admin@zofuu.local';
$pass  = 'admin123';
$hash  = password_hash($pass, PASSWORD_DEFAULT);

$check = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param('s', $email);
$check->execute();
if ($check->get_result()->fetch_assoc()) {
    echo "Админ уже есть.";
    exit;
}

$stmt = $mysqli->prepare("INSERT INTO users (email, password_hash, name, is_admin) VALUES (?, ?, 'Админ', 1)");
$stmt->bind_param('ss', $email, $hash);
$stmt->execute();

echo "Готово. Логин: $email, пароль: $pass";
