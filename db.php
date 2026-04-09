<?php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'notebook');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $cols = array_column($pdo->query('SHOW COLUMNS FROM students')->fetchAll(), 'Field');
        if (!in_array('password', $cols)) {
            $pdo->exec("ALTER TABLE students ADD COLUMN password VARCHAR(255) DEFAULT NULL");
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS notes (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT          NOT NULL,
            title      VARCHAR(100) NOT NULL,
            text       TEXT         NOT NULL DEFAULT '',
            created_at DATETIME     NOT NULL,
            updated_at DATETIME     NOT NULL,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS user_settings (
            student_id INT         PRIMARY KEY,
            theme      VARCHAR(10) NOT NULL DEFAULT 'light',
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    return $pdo;
}
