<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$user = getCurrentUser();

$stmt = $pdo->prepare("
    SELECT ci.id, ci.quantity, p.id AS product_id, p.name, p.price, p.in_stock
    FROM cart_items ci
    JOIN products p ON p.id = ci.product_id
    WHERE ci.user_id = ?
    ORDER BY ci.added_at DESC
");
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

if (empty($items)) { header('Location: /cart'); exit; }

$total = array_sum(array_map(function($i) { return $i['price'] * $i['quantity']; }, $items));

$errors = [];
$input  = ['name' => $user['name'], 'phone' => $user['phone'], 'comment' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $input['name']    = trim($_POST['name']    ?? '');
    $input['phone']   = trim($_POST['phone']   ?? '');
    $input['comment'] = trim($_POST['comment'] ?? '');

    if ($input['name'] === '')  $errors[] = 'Введите ваше имя.';
    if ($input['phone'] === '') $errors[] = 'Введите номер телефона.';

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // Lock product rows to prevent race condition (two users buying last item)
            $lockStmt = $pdo->prepare("SELECT id, stock_quantity FROM products WHERE id = ? AND in_stock = 1 FOR UPDATE");
            foreach ($items as $item) {
                $lockStmt->execute([$item['product_id']]);
                $stock = $lockStmt->fetch();
                if (!$stock) {
                    throw new RuntimeException("Товар «{$item['name']}» недоступен.");
                }
                if ($stock['stock_quantity'] > 0 && $stock['stock_quantity'] < $item['quantity']) {
                    throw new RuntimeException("Товар «{$item['name']}»: недостаточно на складе.");
                }
            }

            // Recalculate total inside transaction with locked prices
            $recalcStmt = $pdo->prepare("SELECT id, price FROM products WHERE id = ? FOR UPDATE");
            $total = 0;
            foreach ($items as &$item) {
                $recalcStmt->execute([$item['product_id']]);
                $row = $recalcStmt->fetch();
                $item['price'] = $row ? (float)$row['price'] : (float)$item['price'];
                $total += $item['price'] * $item['quantity'];
            }
            unset($item);

            $orderStmt = $pdo->prepare("
                INSERT INTO orders (user_id, customer_name, phone, comment, total_amount, status)
                VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            $orderStmt->execute([$user['id'], $input['name'], $input['phone'], $input['comment'], $total]);
            $orderId = $pdo->lastInsertId();

            $itemStmt  = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
            $stockStmt = $pdo->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?");
            foreach ($items as $item) {
                $itemStmt->execute([$orderId, $item['product_id'], $item['name'], $item['price'], $item['quantity']]);
                $stockStmt->execute([$item['quantity'], $item['product_id']]);
            }

            $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?")->execute([$user['id']]);
            $pdo->commit();

            flash('success', 'Заказ №' . $orderId . ' успешно оформлен! Мы свяжемся с вами в ближайшее время.');
            header('Location: /orders');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage() ?: 'Ошибка при оформлении заказа. Попробуйте ещё раз.';
        }
    }
}

$pageTitle = 'Оформление заказа — AutoShine';
require_once 'includes/header.php';
?>

<div class="container" style="max-width:860px">
  <div class="page-header">
    <div>
      <h1 class="page-title">Оформление заказа</h1>
      <p class="page-subtitle">Заполните данные для доставки</p>
    </div>
    <a href="/cart" class="btn btn-ghost btn-sm">
      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
      Назад в корзину
    </a>
  </div>

  <?php if ($errors): ?>
  <div class="alert alert-error">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
  <?php endif; ?>

  <div class="side-layout">
    <div>
      <div class="card">
        <div class="card-header">
          <span class="card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Данные получателя
          </span>
        </div>
        <div class="card-body">
          <form method="POST" id="checkoutForm">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="form-group">
              <label class="form-label" for="name">Имя</label>
              <input class="form-control" type="text" id="name" name="name"
                     value="<?= e($input['name']) ?>" placeholder="Ваше полное имя" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="phone">Телефон</label>
              <input class="form-control" type="tel" id="phone" name="phone"
                     value="<?= e($input['phone']) ?>" placeholder="+7 (999) 000-00-00" required>
              <p class="form-hint">Мы свяжемся с вами по этому номеру</p>
            </div>
            <div class="form-group">
              <label class="form-label" for="comment">Комментарий к заказу <span style="color:var(--text-muted);font-weight:400">(необязательно)</span></label>
              <textarea class="form-control" id="comment" name="comment"
                        placeholder="Уточнения по заказу, пожелания..."><?= e($input['comment']) ?></textarea>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div>
      <div class="card checkout-order-summary" style="position:sticky;top:72px">
        <div class="card-header">
          <span class="card-title">Ваш заказ</span>
        </div>
        <div class="card-body" style="padding:0">
          <?php foreach ($items as $item): ?>
          <div style="display:flex;justify-content:space-between;gap:12px;padding:12px 20px;border-bottom:1px solid var(--border);font-size:0.875rem">
            <span style="color:var(--g-700)">
              <?= e($item['name']) ?> × <?= $item['quantity'] ?>
            </span>
            <span style="font-weight:600;white-space:nowrap">
              <?= formatPrice((float)$item['price'] * $item['quantity']) ?>
            </span>
          </div>
          <?php endforeach; ?>
          <div style="padding:16px 20px">
            <div style="display:flex;justify-content:space-between;font-weight:700;font-size:1.05rem;margin-bottom:16px">
              <span>Итого</span>
              <span><?= formatPrice($total) ?></span>
            </div>
            <button type="submit" form="checkoutForm" class="btn btn-primary btn-full btn-lg">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
              Подтвердить заказ
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
