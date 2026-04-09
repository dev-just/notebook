<?php
require_once 'functions.php';
requireAuth();

$user    = getCurrentUser();
$theme   = getTheme();
$success = '';
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newName  = trim($_POST['name']  ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newTheme = $_POST['theme'] ?? 'light';

    if (!in_array($newTheme, ['light', 'dark', 'blue'])) $newTheme = 'light';

    if ($e = validateName($newName))   $errors['name']  = $e;
    if ($e = validateEmail($newEmail)) $errors['email'] = $e;

    if (empty($errors)) {
        $parts = explode(' ', trim($newName), 2);
        updateUser($user['email'], [
            'first_name' => $parts[0],
            'last_name'  => $parts[1] ?? '',
            'email'      => $newEmail,
        ]);
        setUserSetting($user['id'], 'theme', $newTheme);
        setcookie('theme', $newTheme, time() + 365 * 86400, '/');
        $_SESSION['user_login'] = $newEmail;
        $user    = findUser($newEmail);
        $theme   = $newTheme;
        $success = 'Настройки сохранены';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Настройки — Блокнот</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="theme-<?= h($theme) ?>">
<nav>
    <span class="brand">📓 <span>Блокнот</span></span>
    <a href="index.php">Главная</a>
    <a href="notes.php">Заметки</a>
    <a href="settings.php">Настройки</a>
    <a href="logout.php" class="nav-logout">Выйти</a>
</nav>
<div class="container-sm">
    <div class="page-header">
        <h1>Настройки ⚙️</h1>
    </div>
    <div class="card">
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= h($success) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label>Имя</label>
                <input type="text" name="name" value="<?= h(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?>">
                <?php if (isset($errors['name'])): ?>
                    <div class="alert alert-error alert-inline">⚠️ <?= h($errors['name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= h($user['email']) ?>">
                <?php if (isset($errors['email'])): ?>
                    <div class="alert alert-error alert-inline">⚠️ <?= h($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="divider"></div>

            <div class="form-group">
                <label>Тема оформления</label>
                <div class="theme-options">
                    <?php foreach (['light' => '☀️ Светлая', 'dark' => '🌙 Тёмная', 'blue' => '🌊 Синяя'] as $val => $label): ?>
                        <label class="theme-btn theme-<?= $val ?>-btn <?= $theme === $val ? 'active' : '' ?>" style="cursor:pointer;">
                            <input type="radio" name="theme" value="<?= $val ?>"
                                <?= $theme === $val ? 'checked' : '' ?>
                                style="display:none;">
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
        </form>

        <div class="info-row">
            <span>📧 Email: <strong><?= h($user['email']) ?></strong></span>
            <span>·</span>
            <span>📅 Зарегистрирован: <?= h($user['created_at']) ?></span>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.theme-options .theme-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.theme-options .theme-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const val = btn.querySelector('input').value;
        document.body.className = 'theme-' + val;
    });
});
</script>
</body>
</html>
