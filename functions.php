<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

define('NOTES_DIR', __DIR__ . '/data/notes');

function boot() {
    if (!is_dir(NOTES_DIR)) mkdir(NOTES_DIR, 0777, true);
    getDb();
}
boot();

function findUser(string $email): ?array {
    $stmt = getDb()->prepare('SELECT * FROM students WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function registerUser(string $login, string $password, string $name, string $email): ?string {
    if (findUser($email)) return 'Email уже зарегистрирован';
    $parts      = explode(' ', trim($name), 2);
    $first_name = $parts[0];
    $last_name  = $parts[1] ?? '';
    $stmt = getDb()->prepare(
        'INSERT INTO students (first_name, last_name, email, password, created_at) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $first_name,
        $last_name,
        $email,
        password_hash($password, PASSWORD_BCRYPT),
        date('Y-m-d'),
    ]);
    return null;
}

function loginUser(string $login, string $password): ?array {
    $u = findUser($login);
    if (!$u || !password_verify($password, $u['password'])) return null;
    return $u;
}

function updateUser(string $email, array $fields): void {
    if (empty($fields)) return;
    $set  = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
    $vals = array_values($fields);
    $vals[] = $email;
    getDb()->prepare("UPDATE students SET $set WHERE email = ?")->execute($vals);
}

/* ── AUTH ───────────────────────────────────────────────── */

function requireAuth(): void {
    if (empty($_SESSION['user_login'])) {
        header('Location: login.php');
        exit;
    }
}

function currentLogin(): string {
    return $_SESSION['user_login'] ?? '';
}

function currentUser(): ?array {
    $e = currentLogin();
    return $e ? findUser($e) : null;
}

function getTheme(): string {
    return $_COOKIE['theme'] ?? 'light';
}

/* ── NOTES ──────────────────────────────────────────────── */

function nextNoteId(string $login): int {
    $files = glob(NOTES_DIR . '/' . $login . '_*.txt') ?: [];
    $max   = 0;
    foreach ($files as $f) {
        if (preg_match('/_(\d+)\.txt$/', $f, $m)) {
            $max = max($max, (int)$m[1]);
        }
    }
    return $max + 1;
}

function noteFilePath(string $login, int $id): string {
    return NOTES_DIR . '/' . $login . '_' . $id . '.txt';
}

function parseNote(string $path): array {
    $raw = file_get_contents($path);
    preg_match('/^title:\s*(.+)$/m',   $raw, $t);
    preg_match('/^created:\s*(.+)$/m', $raw, $c);
    preg_match('/^updated:\s*(.+)$/m', $raw, $u);
    $body = '';
    if (($pos = strpos($raw, "\n---\n")) !== false) {
        $body = trim(substr($raw, $pos + 5));
    }
    return [
        'title'   => trim($t[1] ?? ''),
        'created' => trim($c[1] ?? ''),
        'updated' => trim($u[1] ?? ''),
        'text'    => $body,
    ];
}

function saveNote(string $login, int $id, string $title, string $text, string $created = ''): bool {
    $now  = date('Y-m-d H:i:s');
    $cAt  = $created ?: $now;
    $data = "title: {$title}\ncreated: {$cAt}\nupdated: {$now}\n---\n{$text}";
    $path = noteFilePath($login, $id);
    return file_put_contents($path, $data, LOCK_EX) !== false;
}

function getUserNotes(string $login): array {
    $files = glob(NOTES_DIR . '/' . $login . '_*.txt') ?: [];
    $notes = [];
    foreach ($files as $f) {
        if (!preg_match('/_(\d+)\.txt$/', $f, $m)) continue;
        $n       = parseNote($f);
        $n['id'] = (int)$m[1];
        $notes[] = $n;
    }
    usort($notes, fn($a, $b) => strcmp($b['updated'], $a['updated']));
    return $notes;
}

function deleteNote(string $login, int $id): bool {
    $path = noteFilePath($login, $id);
    return file_exists($path) && unlink($path);
}

/* ── VALIDATION ─────────────────────────────────────────── */

function vLogin(string $v): ?string {
    return preg_match('/^[a-zA-Z0-9_]{3,20}$/', $v)
        ? null : 'Логин: 3–20 символов, только буквы/цифры/_';
}
function vPassword(string $v): ?string {
    if (strlen($v) < 6) return 'Пароль: минимум 6 символов';
    if (preg_match('/[\'"\\\\\x00\x1a]/', $v))
        return 'Пароль содержит недопустимые символы';
    return null;
}
function vName(string $v): ?string {
    if (!preg_match('/^[\p{L}\s\-]{2,50}$/u', $v))
        return 'Имя: только буквы, 2–50 символов';
    if (preg_match('/[\'"\\\\\x00\x1a;<>]/', $v))
        return 'Имя содержит недопустимые символы';
    return null;
}
function vEmail(string $v): ?string {
    if (!filter_var($v, FILTER_VALIDATE_EMAIL))
        return 'Введите корректный email';
    if (preg_match('/[\'"\\\\\x00\x1a;<>]/', $v))
        return 'Email содержит недопустимые символы';
    return null;
}

// Aliases used by register.php
function validateLogin(string $v): ?string    { return vLogin($v); }
function validatePassword(string $v): ?string { return vPassword($v); }
function validateName(string $v): ?string     { return vName($v); }
function validateEmail(string $v): ?string    { return vEmail($v); }
function validateTitle(string $v): ?string    { return vTitle($v); }

// Aliases used by index.php
function getCurrentUser(): ?array             { return currentUser(); }
function getNextNoteId(string $login): int    { return nextNoteId($login); }
function saveNoteFile(string $login, int $id, string $title, string $text, string $created = ''): bool {
    return saveNote($login, $id, $title, $text, $created);
}
function parseNoteFile(string $path): array   { return parseNote($path); }
function vTitle(string $v): ?string {
    $l = mb_strlen(trim($v));
    return ($l >= 3 && $l <= 100) ? null : 'Заголовок: 3–100 символов';
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
