<?php
require_once 'functions.php';
requireAuth();
$theme = getTheme();

$error = '';
$values = ['title' => '', 'text' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $text  = trim($_POST['text'] ?? '');
    $values = compact('title', 'text');
    $error = validateTitle($title);
    if (!$error) {
        $id = getNextNoteId($_SESSION['user_login']);
        saveNoteFile($_SESSION['user_login'], $id, $title, $text);
        header('Location: notes.php'); exit();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Новая заметка — Блокнот</title>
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
<div class="container-sm" style="max-width:640px;">
    <div class="page-header">
        <h1>Новая заметка ✏️</h1>
        <a href="notes.php" class="btn btn-secondary">← Назад</a>
    </div>
    <div class="card">
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= h($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>Заголовок <span style="color:var(--danger)">*</span></label>
                <input type="text" name="title" value="<?= h($values['title']) ?>" placeholder="3–100 символов" required autofocus>
            </div>
            <div class="form-group">
                <label>Текст <span style="opacity:0.5; font-weight:400;">(необязательно)</span></label>
                <textarea name="text" placeholder="Напишите что-нибудь..."><?= h($values['text']) ?></textarea>
            </div>
            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-primary">Сохранить</button>
                <a href="notes.php" class="btn btn-secondary">Отмена</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
