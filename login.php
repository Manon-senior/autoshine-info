<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (isLoggedIn()) { header('Location: /products'); exit; }

$error = '';

// Brute-force rate limiting: max 10 failed attempts per IP per 15 minutes
function _loginRateKey(): string {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ip = trim(explode(',', $ip)[0]);
    return 'login_rl_' . md5($ip);
}
function _loginIsBlocked(): bool {
    $key  = _loginRateKey();
    $dirs = [dirname(__DIR__) . '/sessions', sys_get_temp_dir()];
    foreach ($dirs as $d) {
        if (@is_dir($d) && @is_writable($d)) {
            $f = $d . '/' . $key;
            if (!file_exists($f)) return false;
            $data = json_decode(file_get_contents($f), true);
            if (!$data) return false;
            if (time() - $data['start'] >= 900) { @unlink($f); return false; }
            return $data['count'] >= 10;
        }
    }
    return false;
}
function _loginRecordFail(): void {
    $key  = _loginRateKey();
    $dirs = [dirname(__DIR__) . '/sessions', sys_get_temp_dir()];
    foreach ($dirs as $d) {
        if (@is_dir($d) && @is_writable($d)) {
            $f    = $d . '/' . $key;
            $data = file_exists($f) ? json_decode(file_get_contents($f), true) : null;
            if (!$data || time() - $data['start'] >= 900) {
                $data = ['start' => time(), 'count' => 0];
            }
            $data['count']++;
            file_put_contents($f, json_encode($data), LOCK_EX);
            return;
        }
    }
}
function _loginClearFail(): void {
    $key  = _loginRateKey();
    $dirs = [dirname(__DIR__) . '/sessions', sys_get_temp_dir()];
    foreach ($dirs as $d) {
        if (@is_dir($d) && @is_writable($d)) {
            @unlink($d . '/' . $key);
            return;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    verifyCsrf();

    if (_loginIsBlocked()) {
        $error = 'Слишком много неудачных попыток. Попробуйте через 15 минут.';
    } elseif ($email === '' || $password === '') {
        $error = 'Заполните все поля.';
    } else {
        $stmt = $pdo->prepare("SELECT id, name, email, phone, password, role FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Always call password_verify to prevent timing-based email enumeration
        $hash = $user ? $user['password'] : '$2y$10$invalidhashfortimingXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX';
        if ($user && password_verify($password, $hash)) {
            _loginClearFail();
            loginUser($user);
            header('Location: /products');
            exit;
        } else {
            _loginRecordFail();
            $error = 'Неверный email или пароль.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Вход — AutoShine</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/style.css">
</head>
<body class="auth-page">

<div class="auth-card">
  <div class="auth-logo">
    <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.67V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
    Auto<span class="logo-accent">Shine</span>
  </div>

  <h1 class="auth-title">Добро пожаловать</h1>
  <p class="auth-subtitle">Войдите в свой аккаунт</p>

  <?php if ($error): ?>
  <div class="alert alert-error">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <?= e($error) ?>
  </div>
  <?php endif; ?>

  <?php if ($msg = flash('success')): ?>
  <div class="alert alert-success">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
    <?= e($msg) ?>
  </div>
  <?php endif; ?>

  <form method="POST" autocomplete="on">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="form-group">
      <label class="form-label" for="email">Email</label>
      <input class="form-control" type="email" id="email" name="email"
             value="<?= e($_POST['email'] ?? '') ?>"
             placeholder="admin@autoshine.ru" required autocomplete="email">
    </div>
    <div class="form-group">
      <label class="form-label" for="password">Пароль</label>
      <input class="form-control" type="password" id="password" name="password"
             placeholder="••••••••" required autocomplete="current-password">
    </div>
    <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px">
      Войти
    </button>
  </form>

  <p class="auth-link">
    Нет аккаунта? <a href="/register">Зарегистрироваться</a>
  </p>
</div>

<script src="/js/main.js"></script>
</body>
</html>
