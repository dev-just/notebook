<?php
require_once 'functions.php';
requireAuth();
$theme = getTheme();
$notes = getUserNotes($_SESSION['user_login']);
$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $notes = array_values(array_filter($notes, fn($n) => mb_stripos($n['title'], $search) !== false));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Заметки — Блокнот</title>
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
<div class="container">
    <div class="page-header">
        <h1>Мои заметки</h1>
        <a href="note_add.php" class="btn btn-primary">+ Новая заметка</a>
    </div>

    <form method="get" class="search-bar">
        <input type="text" name="q" value="<?= h($search) ?>" placeholder="🔍  Поиск по заголовку...">
        <?php if ($search): ?>
            <a href="notes.php" class="btn btn-secondary">Сбросить</a>
        <?php else: ?>
            <button type="submit" class="btn btn-secondary">Найти</button>
        <?php endif; ?>
    </form>

    <?php if (empty($notes)): ?>
        <div class="empty-state">
            <span class="icon"><?= $search ? '🔍' : '📭' ?></span>
            <p><?= $search ? 'Ничего не найдено по запросу «' . h($search) . '»' : 'У вас пока нет заметок' ?></p>
            <?php if (!$search): ?>
                <a href="note_add.php" class="btn btn-primary">Создать первую заметку</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="notes-grid">
            <?php foreach ($notes as $note): ?>
            <div class="note-card">
                <h3><?= h($note['title']) ?></h3>
                <?php if ($note['text']): ?>
                    <p class="note-preview"><?= h(mb_substr($note['text'], 0, 90)) ?><?= mb_strlen($note['text']) > 90 ? '…' : '' ?></p>
                <?php endif; ?>
                <div class="note-meta">
                    🕐 <?= h(date('d.m.Y H:i', strtotime($note['updated']))) ?>
                </div>
                <div class="note-actions">
                    <a href="note_edit.php?id=<?= $note['id'] ?>" class="btn btn-secondary btn-sm">✏️ Изменить</a>
                    <a href="note_delete.php?id=<?= $note['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Удалить заметку?')">Удалить</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
