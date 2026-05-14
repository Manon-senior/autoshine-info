<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$user = getCurrentUser();

$stmt = $pdo->prepare("
    SELECT ci.id, ci.quantity,
           p.id AS product_id, p.name, p.price, p.in_stock, p.stock_quantity,
           (SELECT filename FROM product_photos WHERE product_id = p.id ORDER BY sort_order, id LIMIT 1) AS thumb
    FROM cart_items ci
    JOIN products p ON p.id = ci.product_id
    WHERE ci.user_id = ?
    ORDER BY ci.added_at DESC
");
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

$total  = array_sum(array_map(function($i) { return $i['price'] * $i['quantity']; }, $items));
$count  = array_sum(array_column($items, 'quantity'));

$pageTitle = 'Корзина — AutoShine';
require_once 'includes/header.php';
?>

<div class="container">
  <div class="page-header">
    <div>
      <h1 class="page-title">Корзина</h1>
      <?php if (!empty($items)): ?>
        <p class="page-subtitle"><?= $count ?> <?= $count === 1 ? 'товар' : ($count < 5 ? 'товара' : 'товаров') ?></p>
      <?php endif; ?>
    </div>
    <?php if (!empty($items)): ?>
      <a href="/products" class="btn btn-ghost btn-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Продолжить покупки
      </a>
    <?php endif; ?>
  </div>

  <?php if (empty($items)): ?>
  <div class="empty-state">
    <svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
    <h3>Корзина пуста</h3>
    <p>Добавьте товары из каталога</p>
    <a href="/products" class="btn btn-primary">Перейти в каталог</a>
  </div>

  <?php else: ?>
  <div class="cart-layout">
    <div class="card">
      <?php foreach ($items as $item): ?>
      <div class="cart-item" data-cart-row="<?= $item['id'] ?>">
        <div class="cart-item-img">
          <?php if ($item['thumb']): ?>
            <img src="<?= getPhotoUrl($item['thumb']) ?>" alt="<?= e($item['name']) ?>" loading="lazy" decoding="async">
          <?php else: ?>
            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--g-50)">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--g-300)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            </div>
          <?php endif; ?>
        </div>

        <div class="cart-item-info">
          <div class="cart-item-name">
            <a href="/product?id=<?= $item['product_id'] ?>" style="color:inherit;hover:color:var(--blue-600)"><?= e($item['name']) ?></a>
          </div>
          <div class="cart-item-price"><?= formatPrice((float)$item['price']) ?> / шт.</div>
          <?php if (!$item['in_stock']): ?>
            <span class="badge badge-stock-off" style="margin-top:4px">Нет в наличии</span>
          <?php endif; ?>
        </div>

        <div class="cart-item-controls">
          <div class="qty-control">
            <button type="button" class="qty-btn qty-dec">−</button>
            <input type="number" class="qty-input"
                   value="<?= $item['quantity'] ?>"
                   min="1" max="<?= $item['stock_quantity'] ?: 99 ?>"
                   data-cart-update="<?= $item['id'] ?>">
            <button type="button" class="qty-btn qty-inc">+</button>
          </div>

          <div class="cart-item-total" data-item-total="<?= $item['id'] ?>">
            <?= formatPrice((float)$item['price'] * $item['quantity']) ?>
          </div>

          <button class="cart-remove" data-cart-remove="<?= $item['id'] ?>" title="Удалить">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div>
      <div class="card cart-sticky-summary" style="position:sticky;top:72px">
        <div class="card-header">
          <span class="card-title">Итого</span>
        </div>
        <div class="card-body">
          <div class="order-summary">
            <div class="sum-row">
              <span class="sum-label">Товаров</span>
              <span><?= $count ?> шт.</span>
            </div>
            <div class="sum-row" style="font-weight:700;font-size:1.05rem;border-bottom:none;padding-top:14px">
              <span>Итого</span>
              <span id="cartTotal"><?= formatPrice($total) ?></span>
            </div>
          </div>
          <a href="/checkout" class="btn btn-primary btn-full btn-lg" style="margin-top:18px">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Оформить заказ
          </a>
          <a href="/products" class="btn btn-ghost btn-full" style="margin-top:8px">Продолжить покупки</a>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
