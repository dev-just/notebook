<?php
require_once 'functions.php';
requireAuth();
$theme = getTheme();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$login = $_SESSION['user_login'];
$filepath = noteFilePath($login, $id);

if (!$id || !file_exists($filepath)) { header('Location: notes.php'); exit(); }

$note = parseNoteFile($filepath);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $text  = trim($_POST['text'] ?? '');
    $error = validateTitle($title);
    if (!$error) {
        saveNoteFile($login, $id, $title, $text, $note['created']);
        header('Location: notes.php'); exit();
    }
    $note['title'] = $title;
    $note['text']  = $text;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Редактирование — Блокнот</title>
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
        <h1>Редактирование ✏️</h1>
        <a href="notes.php" class="btn btn-secondary">← Назад</a>
    </div>
    <div class="card">
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= h($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="form-group">
                <label>Заголовок <span style="color:var(--danger)">*</span></label>
                <input type="text" name="title" value="<?= h($note['title']) ?>" required autofocus>
            </div>
            <div class="form-group">
                <label>Текст</label>
                <textarea name="text"><?= h($note['text']) ?></textarea>
            </div>
            <div class="divider"></div>
            <div style="font-size:0.8rem; color:var(--text2); margin-bottom:16px;">
                🕐 Создано: <?= h($note['created']) ?> &nbsp;·&nbsp; Изменено: <?= h($note['updated']) ?>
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
