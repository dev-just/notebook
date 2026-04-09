<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function boot() {
    getDb();
}
boot();

function findUser(string $email): ?array {
    $stmt = getDb()->prepare('SELECT * FROM students WHERE email = ?');
    $stmt->execute([$email]);
    return $stmt->fetch() ?: null;
}

function registerUser(string $login, string $password, string $name, string $email): ?string {
    if (findUser($email)) return 'Email уже зарегистрирован';
    $parts = explode(' ', trim($name), 2);
    $stmt  = getDb()->prepare(
        'INSERT INTO students (first_name, last_name, email, password, created_at) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$parts[0], $parts[1] ?? '', $email, password_hash($password, PASSWORD_BCRYPT), date('Y-m-d')]);
    return null;
}

function loginUser(string $email, string $password): ?array {
    $u = findUser($email);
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

function getCurrentUser(): ?array {
    return currentUser();
}

function getUserSetting(int $studentId, string $key): ?string {
    $stmt = getDb()->prepare("SELECT $key FROM user_settings WHERE student_id = ?");
    $stmt->execute([$studentId]);
    $row = $stmt->fetch();
    return $row ? $row[$key] : null;
}

function setUserSetting(int $studentId, string $key, string $value): void {
    $db   = getDb();
    $stmt = $db->prepare('SELECT student_id FROM user_settings WHERE student_id = ?');
    $stmt->execute([$studentId]);
    if ($stmt->fetch()) {
        $db->prepare("UPDATE user_settings SET $key = ? WHERE student_id = ?")->execute([$value, $studentId]);
    } else {
        $db->prepare("INSERT INTO user_settings (student_id, $key) VALUES (?, ?)")->execute([$studentId, $value]);
    }
}

function getTheme(): string {
    $u = currentUser();
    if ($u) {
        $t = getUserSetting($u['id'], 'theme');
        if ($t) return $t;
    }
    return $_COOKIE['theme'] ?? 'light';
}

function getUserNotes(string $email): array {
    $u = findUser($email);
    if (!$u) return [];
    $stmt = getDb()->prepare(
        'SELECT id, title, text, created_at AS created, updated_at AS updated FROM notes WHERE student_id = ? ORDER BY updated_at DESC'
    );
    $stmt->execute([$u['id']]);
    return $stmt->fetchAll();
}

function getNote(int $id, string $email): ?array {
    $u = findUser($email);
    if (!$u) return null;
    $stmt = getDb()->prepare(
        'SELECT id, title, text, created_at AS created, updated_at AS updated FROM notes WHERE id = ? AND student_id = ?'
    );
    $stmt->execute([$id, $u['id']]);
    return $stmt->fetch() ?: null;
}

function saveNote(string $email, int $id, string $title, string $text, string $created = ''): bool {
    $u   = findUser($email);
    if (!$u) return false;
    $now = date('Y-m-d H:i:s');
    if ($id === 0) {
        $stmt = getDb()->prepare(
            'INSERT INTO notes (student_id, title, text, created_at, updated_at) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$u['id'], $title, $text, $created ?: $now, $now]);
    } else {
        $stmt = getDb()->prepare(
            'UPDATE notes SET title = ?, text = ?, updated_at = ? WHERE id = ? AND student_id = ?'
        );
        $stmt->execute([$title, $text, $now, $id, $u['id']]);
    }
    return true;
}

function deleteNote(string $email, int $id): bool {
    $u = findUser($email);
    if (!$u) return false;
    $stmt = getDb()->prepare('DELETE FROM notes WHERE id = ? AND student_id = ?');
    $stmt->execute([$id, $u['id']]);
    return $stmt->rowCount() > 0;
}

function getNextNoteId(string $email): int {
    return 0;
}

function saveNoteFile(string $email, int $id, string $title, string $text, string $created = ''): bool {
    return saveNote($email, $id, $title, $text, $created);
}

function vLogin(string $v): ?string {
    return preg_match('/^[a-zA-Z0-9_]{3,20}$/', $v)
        ? null : 'Логин: 3–20 символов, только буквы/цифры/_';
}
function vPassword(string $v): ?string {
    if (strlen($v) < 6) return 'Пароль: минимум 6 символов';
    if (preg_match('/[\'"\\\\\x00\x1a]/', $v)) return 'Пароль содержит недопустимые символы';
    return null;
}
function vName(string $v): ?string {
    if (!preg_match('/^[\p{L}\s\-]{2,50}$/u', $v)) return 'Имя: только буквы, 2–50 символов';
    if (preg_match('/[\'"\\\\\x00\x1a;<>]/', $v)) return 'Имя содержит недопустимые символы';
    return null;
}
function vEmail(string $v): ?string {
    if (!filter_var($v, FILTER_VALIDATE_EMAIL)) return 'Введите корректный email';
    if (preg_match('/[\'"\\\\\x00\x1a;<>]/', $v)) return 'Email содержит недопустимые символы';
    return null;
}
function vTitle(string $v): ?string {
    $l = mb_strlen(trim($v));
    return ($l >= 3 && $l <= 100) ? null : 'Заголовок: 3–100 символов';
}

function validateLogin(string $v): ?string    { return vLogin($v); }
function validatePassword(string $v): ?string { return vPassword($v); }
function validateName(string $v): ?string     { return vName($v); }
function validateEmail(string $v): ?string    { return vEmail($v); }
function validateTitle(string $v): ?string    { return vTitle($v); }

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
