<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();

$categories = getCategories($pdo);

$stmt = $pdo->query("
    SELECT p.id, p.name, p.price, p.in_stock, p.category_id,
           c.name AS category_name,
           (SELECT filename FROM product_photos WHERE product_id = p.id ORDER BY sort_order, id LIMIT 1) AS thumb
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.in_stock = 1
    ORDER BY p.created_at DESC
");
$products = $stmt->fetchAll();

$pageTitle = 'Каталог товаров — AutoShine';
require_once 'includes/header.php';
?>

<div class="container">
  <div class="page-header">
    <div>
      <h1 class="page-title">Каталог товаров</h1>
      <p class="page-subtitle">Найдите всё необходимое для ухода за автомобилем</p>
    </div>
  </div>

  <div class="products-filters">
    <div class="search-box">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" id="productSearch" placeholder="Поиск по названию...">
    </div>
    <select class="filter-select" id="categoryFilter">
      <option value="">Все категории</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= e($cat['name']) ?>"><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="products-grid">
    <?php if (empty($products)): ?>
      <div class="products-empty">
        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
        <h3>Товаров пока нет</h3>
        <p>Загляните позже — мы скоро добавим новые товары</p>
      </div>
    <?php else: ?>
      <?php foreach ($products as $product): ?>
      <article class="product-card"
               data-name="<?= e($product['name']) ?>"
               data-category="<?= e($product['category_name'] ?? '') ?>">
        <a href="/product?id=<?= $product['id'] ?>" class="product-card-image">
          <?php if ($product['thumb']): ?>
            <img src="<?= getPhotoUrl($product['thumb']) ?>"
                 alt="<?= e($product['name']) ?>"
                 loading="lazy" decoding="async">
          <?php else: ?>
            <div class="no-photo">
              <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
              Нет фото
            </div>
          <?php endif; ?>
          <span class="badge badge-corner <?= $product['in_stock'] ? 'badge-stock-on' : 'badge-stock-off' ?>">
            <?= $product['in_stock'] ? 'В наличии' : 'Нет в наличии' ?>
          </span>
        </a>

        <div class="product-card-body">
          <div class="product-card-name"><?= e($product['name']) ?></div>
          <div class="product-card-meta">
            <?php if ($product['category_name']): ?>
              <span class="badge badge-category"><?= e($product['category_name']) ?></span>
            <?php endif; ?>
            <span class="product-card-price"><?= formatPrice((float)$product['price']) ?></span>
          </div>
          <div class="product-card-actions">
            <a href="/product?id=<?= $product['id'] ?>" class="btn btn-primary btn-full btn-sm" style="margin-top:6px">
              Подробнее
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
      <div id="productsEmpty" class="products-empty" style="display:none;">
        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <h3>Ничего не найдено</h3>
        <p>Попробуйте изменить запрос или фильтр</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
