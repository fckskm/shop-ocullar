<?php
require 'db.php';
require 'lib.php';

$err = '';
$old = ['email' => '', 'name' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $name  = trim($_POST['name'] ?? '');
    $phone_raw = trim($_POST['phone'] ?? '');
    $addr  = trim($_POST['address'] ?? '');

    $old = ['email' => $email, 'name' => $name, 'phone' => $phone_raw, 'address' => $addr];

    if (!validate_email($email)) {
        $err = 'Email указан неверно.';
    } elseif (($r = validate_password($pass)) !== true) {
        $err = ucfirst($r) . '.';
    } elseif (($r = validate_name($name)) !== true) {
        $err = ucfirst($r) . '.';
    } else {
        $phone = null;
        if ($phone_raw !== '') {
            $phone = normalize_phone($phone_raw);
            if (!$phone) $err = 'Телефон в странном формате. Пример: +7 999 123-45-67.';
        }
        if (!$err && $addr !== '' && ($r = validate_address($addr)) !== true) {
            $err = ucfirst($r) . '.';
        }
        if (!$err) {
            $check = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param('s', $email);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $err = 'Аккаунт с таким email уже есть.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $ins = $mysqli->prepare("INSERT INTO users (email, password_hash, name, phone, address) VALUES (?, ?, ?, ?, ?)");
                $ins->bind_param('sssss', $email, $hash, $name, $phone, $addr);
                $ins->execute();

                $_SESSION['user_id'] = $ins->insert_id;
                header('Location: /');
                exit;
            }
        }
    }
}

$page_title = 'Регистрация';
include 'header.php';
?>

<div class="eyebrow">Аккаунт</div>
<h1>Регистрация</h1>

<?php if ($err): ?>
    <div class="err"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<form method="post" class="form">
    <label>Email
        <input type="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" required>
    </label>
    <label>Пароль · от 8 символов, с буквой и цифрой
        <input type="password" name="password" required minlength="8">
    </label>
    <label>Имя
        <input type="text" name="name" value="<?= htmlspecialchars($old['name']) ?>" required>
    </label>
    <label>Телефон · +7 999 123-45-67
        <input type="tel" name="phone" value="<?= htmlspecialchars($old['phone']) ?>" placeholder="+7 ___ ___-__-__">
    </label>
    <label>Адрес доставки
        <textarea name="address" rows="2"><?= htmlspecialchars($old['address']) ?></textarea>
    </label>

    <button class="btn btn-fill" type="submit">
        Создать аккаунт
        <span class="arrow">→</span>
    </button>
</form>

<p class="muted" style="margin-top: 24px;">Уже есть аккаунт? <a href="/login.php">Войти</a></p>

<?php include 'footer.php'; ?>
