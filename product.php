<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /products'); exit; }

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) { header('Location: /products'); exit; }

$photos  = getProductPhotos($pdo, $id);
$chars   = getProductCharacteristics($pdo, $id);

$pageTitle = e($product['name']) . ' — AutoShine';
require_once 'includes/header.php';
?>

<div class="container">
  <nav class="breadcrumb">
    <a href="/products">Каталог</a>
    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
    <?php if ($product['category_name']): ?>
      <span><?= e($product['category_name']) ?></span>
      <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
    <?php endif; ?>
    <span style="color:var(--text-primary)"><?= e($product['name']) ?></span>
  </nav>

  <div class="product-detail">

    <!-- Gallery -->
    <div class="product-gallery">
      <div class="gallery-main">
        <?php if (!empty($photos)): ?>
          <img id="galleryMain" src="<?= getPhotoUrl($photos[0]['filename']) ?>" alt="<?= e($product['name']) ?>">
        <?php else: ?>
          <div class="no-photo-lg">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            <span>Фото отсутствуют</span>
          </div>
        <?php endif; ?>
      </div>

      <?php if (count($photos) > 1): ?>
      <div class="gallery-thumbs">
        <?php foreach ($photos as $photo): ?>
          <div class="gallery-thumb">
            <img src="<?= getPhotoUrl($photo['filename']) ?>" alt="" loading="lazy" decoding="async">
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Info -->
    <div class="product-info">
      <div class="product-info-header">
        <?php if ($product['category_name']): ?>
          <div class="product-category-badge">
            <span class="badge badge-category">
              <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
              <?= e($product['category_name']) ?>
            </span>
          </div>
        <?php endif; ?>
        <h1 class="product-name"><?= e($product['name']) ?></h1>
      </div>

      <div class="product-price-block">
        <div class="product-price"><?= formatPrice((float)$product['price']) ?></div>
        <span class="status-badge <?= $product['in_stock'] ? 'status-confirmed' : 'status-cancelled' ?>">
          <?= $product['in_stock'] ? 'В наличии' : 'Нет в наличии' ?>
        </span>
      </div>

      <?php if ($product['in_stock']): ?>
      <div class="product-actions">
        <div class="qty-control">
          <button type="button" class="qty-btn qty-dec">−</button>
          <input type="number" class="qty-input" value="1" min="1" max="<?= $product['stock_quantity'] ?: 99 ?>">
          <button type="button" class="qty-btn qty-inc">+</button>
        </div>
        <button class="btn btn-primary btn-lg add-to-cart-btn" data-product-id="<?= $product['id'] ?>" style="flex:1">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
          <span>Добавить в корзину</span>
        </button>
      </div>
      <?php else: ?>
      <div class="alert alert-error" style="margin:0">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        Товар временно отсутствует в наличии
      </div>
      <?php endif; ?>

      <?php if ($product['description']): ?>
      <div>
        <p class="section-label">Описание</p>
        <div class="product-description"><?= nl2br(e($product['description'])) ?></div>
      </div>
      <?php endif; ?>

      <?php if (!empty($chars)): ?>
      <div>
        <p class="section-label">Характеристики</p>
        <table class="chars-table">
          <?php foreach ($chars as $char): ?>
          <tr>
            <td><?= e($char['char_name']) ?></td>
            <td><?= e($char['char_value']) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>
      <?php endif; ?>

      <div style="padding-top:8px">
        <a href="/products" class="btn btn-ghost btn-sm">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
          Вернуться в каталог
        </a>
      </div>
    </div>

  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
