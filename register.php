<?php
require_once 'functions.php';
$theme = getTheme();

if (isset($_SESSION['user_login'])) { header('Location: index.php'); exit(); }

$errors = [];
$values = ['login' => '', 'name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $values   = compact('login', 'name', 'email');

    if ($e = validateLogin($login))       $errors['login']    = $e;
    if ($e = validatePassword($password)) $errors['password'] = $e;
    if ($password !== $confirm)           $errors['confirm']  = 'Пароли не совпадают';
    if ($e = validateName($name))         $errors['name']     = $e;
    if ($e = validateEmail($email))       $errors['email']    = $e;

    if (empty($errors)) {
        $result = registerUser($login, $password, $name, $email);
        if ($result) {
            $errors['login'] = $result;
        } else {
            $_SESSION['user_login'] = $email;
            header('Location: index.php'); exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Регистрация — Блокнот</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="theme-<?= h($theme) ?>">
<nav>
    <span class="brand"><a href="index.php" style="color:inherit;">📓 <span>Блокнот</span></a></span>
    <a href="login.php">Войти</a>
    <a href="register.php">Регистрация</a>
</nav>
<div class="container-sm">
    <div class="auth-card">
        <h2>Создать аккаунт ✨</h2>
        <p class="subtitle">Это займёт меньше минуты</p>

        <form method="post" novalidate>
            <div class="form-group">
                <label>Логин</label>
                <input type="text" name="login" value="<?= h($values['login']) ?>" placeholder="от 3 символов, только латиница" autofocus>
                <?php if (isset($errors['login'])): ?><div class="alert alert-error alert-inline">⚠️ <?= h($errors['login']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" placeholder="минимум 6 символов">
                <?php if (isset($errors['password'])): ?><div class="alert alert-error alert-inline">⚠️ <?= h($errors['password']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Подтверждение пароля</label>
                <input type="password" name="confirm" placeholder="повторите пароль">
                <?php if (isset($errors['confirm'])): ?><div class="alert alert-error alert-inline">⚠️ <?= h($errors['confirm']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Имя</label>
                <input type="text" name="name" value="<?= h($values['name']) ?>" placeholder="только буквы">
                <?php if (isset($errors['name'])): ?><div class="alert alert-error alert-inline">⚠️ <?= h($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= h($values['email']) ?>" placeholder="example@mail.com">
                <?php if (isset($errors['email'])): ?><div class="alert alert-error alert-inline">⚠️ <?= h($errors['email']) ?></div><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Зарегистрироваться</button>
        </form>

        <p class="auth-footer">Уже есть аккаунт? <a href="login.php">Войти</a></p>
    </div>
</div>
</body>
</html>
