<?php
// УДАЛИ ЭТОТ ФАЙЛ ПОСЛЕ ДИАГНОСТИКИ!
if (!ob_get_level()) ob_start();

$sessDir = __DIR__ . '/sessions';
$results = [];

$results['php_version']       = PHP_VERSION;
$results['session_save_path'] = session_save_path() ?: ini_get('session.save_path');
$results['sys_temp_dir']      = sys_get_temp_dir();
$results['sessions_dir_exists']   = is_dir($sessDir) ? 'да' : 'НЕТ';
$results['sessions_dir_writable'] = (is_dir($sessDir) && is_writable($sessDir)) ? 'да' : 'НЕТ';
$results['tmp_writable']      = is_writable(sys_get_temp_dir()) ? 'да' : 'НЕТ';
$results['post_max_size']     = ini_get('post_max_size');
$results['upload_max_filesize'] = ini_get('upload_max_filesize');

// Тест сессии
foreach ([$sessDir, sys_get_temp_dir(), '/tmp'] as $sd) {
    if (@is_dir($sd) && @is_writable($sd)) {
        session_save_path($sd);
        $results['using_path'] = $sd;
        break;
    }
}

session_set_cookie_params(0, '/', '', false, true);
session_start();

if (isset($_GET['set'])) {
    $_SESSION['test_token'] = 'abc123';
    $results['action'] = 'Токен записан в сессию';
} elseif (isset($_GET['check'])) {
    $results['session_token'] = $_SESSION['test_token'] ?? 'ПУСТО — сессия не сохранилась!';
} else {
    $results['action'] = 'Добавь ?set в URL, затем ?check';
}

$results['session_id'] = session_id();

header('Content-Type: text/plain; charset=utf-8');
foreach ($results as $k => $v) {
    echo str_pad($k, 30) . ': ' . $v . "\n";
}
