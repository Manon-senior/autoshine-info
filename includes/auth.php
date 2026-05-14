<?php
if (session_status() === PHP_SESSION_NONE) {
    if (!ob_get_level()) ob_start();

    // Перебираем варианты хранилища сессий: своя папка → sys temp → /tmp
    foreach ([dirname(__DIR__) . '/sessions', sys_get_temp_dir(), '/tmp'] as $_sd) {
        if (@is_dir($_sd) && @is_writable($_sd)) {
            session_save_path($_sd);
            break;
        }
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(0, '/', '', false, true);
    session_start();
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function requireLogin(string $redirect = '/login.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        header('Location: /products');
        exit;
    }
}

function getCurrentUser(): ?array
{
    if (!isLoggedIn()) return null;
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'phone' => $_SESSION['user_phone'] ?? '',
        'role'  => $_SESSION['user_role'],
    ];
}

function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_phone'] = $user['phone'] ?? '';
    $_SESSION['user_role']  = $user['role'];
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $expected = $_SESSION['csrf_token'] ?? '';
    $received = $_POST['csrf_token'] ?? '';
    if ($expected === '' || !hash_equals($expected, $received)) {
        http_response_code(403);
        exit('Неверный токен запроса.');
    }
}
