<?php
require_once 'functions.php';
$theme = getTheme();
$loggedIn = isset($_SESSION['user_login']);
$user = $loggedIn ? getCurrentUser() : null;

$totalNotes = 0; $todayNotes = 0; $lastActivity = '—';

if ($loggedIn) {
    $notes = getUserNotes($_SESSION['user_login']);
    $totalNotes = count($notes);
    $today = date('Y-m-d');
    foreach ($notes as $n) {
        if (str_starts_with($n['created'], $today)) $todayNotes++;
    }
    if ($totalNotes > 0) $lastActivity = $notes[0]['updated'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_title'])) {
        $title = trim($_POST['quick_title']);
        $text  = trim($_POST['quick_text'] ?? '');
        $err = validateTitle($title);
        if (!$err) {
            $id = getNextNoteId($_SESSION['user_login']);
            saveNoteFile($_SESSION['user_login'], $id, $title, $text);
            header('Location: notes.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Личный блокнот</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="theme-<?= h($theme) ?>">
<nav>
    <span class="brand">📓 <span>Блокнот</span></span>
    <?php if ($loggedIn): ?>
        <a href="index.php">Главная</a>
        <a href="notes.php">Заметки</a>
        <a href="settings.php">Настройки</a>
        <a href="logout.php" class="nav-logout">Выйти</a>
    <?php else: ?>
        <a href="login.php">Войти</a>
        <a href="register.php">Регистрация</a>
    <?php endif; ?>
</nav>

<div class="container">
<?php if (!$loggedIn): ?>
    <div class="hero">
        <span class="hero-icon">📓</span>
        <h1>Личный блокнот емае</h1>
        <p>Храните мысли, идеи и заметки в одном месте. Просто и быстро.</p>
        <div class="hero-actions">
            <a href="register.php" class="btn btn-primary">Регистрация</a>
            <a href="login.php" class="btn btn-secondary">Авторизация</a>
        </div>
    </div>
<?php else: ?>
    <div class="page-header">
        <h1>Привет, <?= h($user['first_name'] . ' ' . $user['last_name']) ?> 👋</h1>
        <a href="notes.php" class="btn btn-secondary">Все заметки →</a>
    </div>

    <div class="stats">
        <div class="stat-box">
            <div class="num"><?= $totalNotes ?></div>
            <div class="lbl">Всего заметок</div>
        </div>
        <div class="stat-box">
            <div class="num"><?= $todayNotes ?></div>
            <div class="lbl">Сегодня</div>
        </div>
        <div class="stat-box">
            <div class="num" style="font-size:0.95rem; letter-spacing:0;"><?= $lastActivity !== '—' ? date('d.m', strtotime($lastActivity)) : '—' ?></div>
            <div class="lbl">Последняя активность</div>
        </div>
    </div>

    <div class="quick-add">
        <h3>✏️ &nbsp;Быстрая заметка</h3>
        <?php if (isset($err)): ?>
            <div class="alert alert-error"><?= h($err) ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>Заголовок</label>
                <input type="text" name="quick_title" placeholder="О чём думаешь?">
            </div>
            <div class="form-group">
                <label>Текст <span style="opacity:0.5; font-weight:400;">(необязательно)</span></label>
                <textarea name="quick_text" placeholder="Подробности..." style="min-height:100px;"></textarea>
            </div>
            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-primary">Сохранить</button>
                <a href="notes.php" class="btn btn-secondary">Открыть все</a>
            </div>
        </form>
    </div>
<?php endif; ?>
</div>
</body>
</html>
