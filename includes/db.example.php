<?php
if (!ob_get_level()) ob_start();

define('DB_HOST', 'localhost');
define('DB_PORT', 'your_database_port');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_CHARSET', 'utf8mb4');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            // MySQL 8 требует явного указания кодировки при инициализации
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('<div style="font-family:sans-serif;padding:40px;color:#c00">
        <h2>Ошибка подключения к базе данных</h2>
        <p>Проверьте настройки в <code>includes/db.php</code> и убедитесь, что MySQL запущен.</p>
        <p>Детали: ' . htmlspecialchars($e->getMessage()) . '</p>
    </div>');
}
