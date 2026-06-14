<?php
require __DIR__ . '/config.php';

// подключение к базе
// dev: пользователь kip / kip; на openserver вернуть root и пустой пароль
$host = 'localhost';
$user = 'h91067nq_kip';
$pass = 'h91067nq_kip_psw';
$db   = 'h91067nq_kip';

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    die('База не подключилась: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

$DEV = isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == '8001';

session_start();
