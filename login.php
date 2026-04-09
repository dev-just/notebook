<?php
require_once 'functions.php';
$theme = getTheme();

if (isset($_SESSION['user_login'])) { header('Location: index.php'); exit(); }

if (!isset($_SESSION['user_login']) && isset($_COOKIE['remember_login'])) {
    $user = findUser($_COOKIE['remember_login']);
    if ($user) {
        $_SESSION['user_login'] = $user['email'];
        header('Location: index.php'); exit();
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $user = loginUser($login, $password);
    if ($user) {
        $_SESSION['user_login'] = $user['email'];
        if ($remember) setcookie('remember_login', $user['email'], time() + 30 * 86400, '/');
        header('Location: index.php'); exit();
    } else {
        $error = 'Неверный email или пароль';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход — Блокнот</title>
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
        <h2>С возвращением 👋</h2>
        <p class="subtitle">Войдите в свой аккаунт</p>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= h($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="login" placeholder="example@mail.com" required autofocus>
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <div class="form-group">
                <div class="checkbox-row">
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">Запомнить меня на 30 дней</label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Войти</button>
        </form>

        <p class="auth-footer">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
    </div>
</div>
</body>
</html>
