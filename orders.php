<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$user = getCurrentUser();

$stmt = $pdo->prepare("
    SELECT o.id, o.customer_name, o.phone, o.comment, o.total_amount,
           o.status, o.admin_comment, o.created_at
    FROM orders o
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

// Fetch all order items in one query (fix N+1)
$allOrderItems = [];
if (!empty($orders)) {
    $ids    = array_column($orders, 'id');
    $in     = implode(',', array_fill(0, count($ids), '?'));
    $iStmt  = $pdo->prepare("SELECT order_id, product_name, price, quantity FROM order_items WHERE order_id IN ($in)");
    $iStmt->execute($ids);
    foreach ($iStmt->fetchAll() as $row) {
        $allOrderItems[$row['order_id']][] = $row;
    }
}

$pageTitle = 'Мои заказы — AutoShine';
require_once 'includes/header.php';
?>

<div class="container">
  <div class="page-header">
    <div>
      <h1 class="page-title">Мои заказы</h1>
      <p class="page-subtitle">История ваших покупок и статус заказов</p>
    </div>
  </div>

  <?php if ($msg = flash('success')): ?>
  <div class="alert alert-success">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
    <?= e($msg) ?>
  </div>
  <?php endif; ?>

  <?php if (empty($orders)): ?>
  <div class="empty-state">
    <svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
    <h3>Заказов пока нет</h3>
    <p>Выберите товары в каталоге и оформите первый заказ</p>
    <a href="/products" class="btn btn-primary">Перейти в каталог</a>
  </div>

  <?php else: ?>
  <div class="orders-list">
    <?php foreach ($orders as $order):
      $statusInfo = getOrderStatusInfo($order['status']);
      $orderItems = $allOrderItems[$order['id']] ?? [];
    ?>
    <div class="card order-card" style="animation:fadeSlideUp 0.3s var(--ease) both">
      <div class="card-header">
        <div class="order-card-header">
          <div>
            <span class="order-num">Заказ №<?= $order['id'] ?></span>
            <div class="order-date"><?= date('d.m.Y в H:i', strtotime($order['created_at'])) ?></div>
          </div>
          <span class="status-badge <?= $statusInfo['class'] ?>"><?= e($statusInfo['label']) ?></span>
        </div>
      </div>

      <div class="card-body">
        <div class="order-items-list">
          <?php foreach ($orderItems as $item): ?>
          <div class="order-line">
            <span><?= e($item['product_name']) ?> × <?= $item['quantity'] ?></span>
            <span style="font-weight:600"><?= formatPrice((float)$item['price'] * $item['quantity']) ?></span>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="order-total-row">
          <span>Итого</span>
          <span><?= formatPrice((float)$order['total_amount']) ?></span>
        </div>

        <?php if ($order['phone'] || $order['comment']): ?>
        <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border);display:flex;gap:20px;font-size:0.82rem;color:var(--text-secondary);flex-wrap:wrap">
          <?php if ($order['phone']): ?>
          <span>
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:3px"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.27h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.82a16 16 0 0 0 6 6l.92-.92a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 16z"/></svg>
            <?= e($order['phone']) ?>
          </span>
          <?php endif; ?>
          <?php if ($order['comment']): ?>
          <span>
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:3px"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <?= e($order['comment']) ?>
          </span>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($order['admin_comment']): ?>
        <div class="admin-comment-box">
          <strong>
            <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:3px"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Комментарий менеджера
          </strong>
          <?= e($order['admin_comment']) ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
