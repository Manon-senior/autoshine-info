<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (isLoggedIn()) { header('Location: /products'); exit; }

$errors = [];
$input  = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $input['name']  = trim($_POST['name']  ?? '');
    $input['email'] = trim($_POST['email'] ?? '');
    $input['phone'] = trim($_POST['phone'] ?? '');
    $password       = $_POST['password'] ?? '';
    $password2      = $_POST['password2'] ?? '';

    if ($input['name'] === '')     $errors[] = 'Введите имя.';
    if ($input['email'] === '')    $errors[] = 'Введите email.';
    elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Неверный формат email.';
    if ($password === '')          $errors[] = 'Введите пароль.';
    elseif (strlen($password) < 6) $errors[] = 'Пароль должен быть не менее 6 символов.';
    elseif ($password !== $password2)  $errors[] = 'Пароли не совпадают.';

    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $check->execute([$input['email']]);
        if ($check->fetch()) {
            $errors[] = 'Этот email уже зарегистрирован.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'customer')");
            $stmt->execute([$input['name'], $input['email'], $input['phone'], $hash]);

            flash('success', 'Аккаунт создан! Войдите в систему.');
            header('Location: /login');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Регистрация — AutoShine</title>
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

  <h1 class="auth-title">Создать аккаунт</h1>
  <p class="auth-subtitle">Зарегистрируйтесь, чтобы делать покупки</p>

  <?php if ($errors): ?>
  <div class="alert alert-error">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
  <?php endif; ?>

  <form method="POST" autocomplete="on">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="form-group">
      <label class="form-label" for="name">Имя</label>
      <input class="form-control" type="text" id="name" name="name"
             value="<?= e($input['name']) ?>" placeholder="Иван Иванов" required autocomplete="name">
    </div>
    <div class="form-group">
      <label class="form-label" for="email">Email</label>
      <input class="form-control" type="email" id="email" name="email"
             value="<?= e($input['email']) ?>" placeholder="you@email.ru" required autocomplete="email">
    </div>
    <div class="form-group">
      <label class="form-label" for="phone">Телефон <span style="color:var(--text-muted);font-weight:400">(необязательно)</span></label>
      <input class="form-control" type="tel" id="phone" name="phone"
             value="<?= e($input['phone']) ?>" placeholder="+7 (999) 000-00-00" autocomplete="tel">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="password">Пароль</label>
        <input class="form-control" type="password" id="password" name="password"
               placeholder="Минимум 6 символов" required autocomplete="new-password">
      </div>
      <div class="form-group">
        <label class="form-label" for="password2">Повторите пароль</label>
        <input class="form-control" type="password" id="password2" name="password2"
               placeholder="••••••••" required autocomplete="new-password">
      </div>
    </div>
    <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px">
      Зарегистрироваться
    </button>
  </form>

  <p class="auth-link">
    Уже есть аккаунт? <a href="/login">Войти</a>
  </p>
</div>

<script src="/js/main.js"></script>
</body>
</html>
