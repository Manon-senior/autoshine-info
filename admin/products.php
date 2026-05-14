<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') { verifyCsrf(); }

// Quick stock toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_stock') {
    $id = (int)($_POST['product_id'] ?? 0);
    if ($id) {
        $pdo->prepare("UPDATE products SET in_stock = NOT in_stock WHERE id = ?")->execute([$id]);
    }
    header('Location: /admin/products');
    exit;
}

// Delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['product_id'] ?? 0);
    if ($id) {
        // Delete photos from disk
        $photos = $pdo->prepare("SELECT filename FROM product_photos WHERE product_id = ?");
        $photos->execute([$id]);
        foreach ($photos->fetchAll() as $p) {
            $path = dirname(__DIR__) . '/uploads/products/' . $p['filename'];
            if (file_exists($path)) unlink($path);
        }
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    }
    header('Location: /admin/products');
    exit;
}

$products = $pdo->query("
    SELECT p.id, p.name, p.price, p.in_stock, p.stock_quantity, p.category_id, p.created_at,
           c.name AS category_name,
           (SELECT COUNT(*) FROM product_photos WHERE product_id = p.id) AS photo_count
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    ORDER BY p.created_at DESC
")->fetchAll();

$pageTitle = 'Товары — AutoShine Admin';
$adminPage = 'products';
require_once '../includes/header.php';
require_once 'admin_sidebar.php';
?>

<div class="container">
  <div class="admin-layout">
    <?= $sidebarHtml ?>

    <div>
      <div class="page-header">
        <div>
          <h1 class="page-title">Товары</h1>
          <p class="page-subtitle"><?= count($products) ?> позиц<?= count($products) === 1 ? 'ия' : 'ий' ?></p>
        </div>
        <a href="/admin/product_form" class="btn btn-primary">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Добавить товар
        </a>
      </div>

      <div class="card">
        <?php if (empty($products)): ?>
        <div class="card-body">
          <div class="empty-state" style="padding:40px 20px">
            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
            <h3>Товаров нет</h3>
            <p>Добавьте первый товар</p>
            <a href="/admin/product_form" class="btn btn-primary">Добавить товар</a>
          </div>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:60px">Фото</th>
                <th>Название</th>
                <th>Категория</th>
                <th>Цена</th>
                <th>Фото</th>
                <th>Наличие</th>
                <th>Действия</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($products as $p):
                $thumb = $pdo->prepare("SELECT filename FROM product_photos WHERE product_id = ? ORDER BY sort_order, id LIMIT 1");
                $thumb->execute([$p['id']]);
                $thumbFile = $thumb->fetchColumn();
              ?>
              <tr>
                <td>
                  <?php if ($thumbFile): ?>
                    <div style="width:44px;aspect-ratio:3/4;border-radius:6px;overflow:hidden;background:var(--g-50)">
                      <img src="<?= getPhotoUrl($thumbFile) ?>" alt="" style="width:100%;height:100%;object-fit:cover" loading="lazy" decoding="async">
                    </div>
                  <?php else: ?>
                    <div style="width:44px;aspect-ratio:3/4;border-radius:6px;background:var(--g-100);display:flex;align-items:center;justify-content:center">
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--g-400)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </div>
                  <?php endif; ?>
                </td>
                <td>
                  <span style="font-weight:600;color:var(--g-900)"><?= e($p['name']) ?></span>
                </td>
                <td>
                  <?php if ($p['category_name']): ?>
                    <span class="badge badge-category"><?= e($p['category_name']) ?></span>
                  <?php else: ?>
                    <span style="color:var(--text-muted)">—</span>
                  <?php endif; ?>
                </td>
                <td style="font-weight:600;white-space:nowrap"><?= formatPrice((float)$p['price']) ?></td>
                <td>
                  <span style="color:<?= $p['photo_count'] > 0 ? 'var(--success)' : 'var(--text-muted)' ?>">
                    <?= $p['photo_count'] ?>/6
                  </span>
                </td>
                <td>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="toggle_stock">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <button type="submit" class="btn btn-sm <?= $p['in_stock'] ? 'btn-outline' : 'btn-secondary' ?>"
                            style="<?= $p['in_stock'] ? 'border-color:var(--success);color:var(--success)' : '' ?>">
                      <?= $p['in_stock'] ? 'В наличии' : 'Нет' ?>
                    </button>
                  </form>
                </td>
                <td>
                  <div class="table-actions">
                    <a href="/admin/product_form?id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm" title="Редактировать">
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                      Изменить
                    </a>
                    <form method="POST" style="display:inline">
                      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm"
                              data-confirm="Удалить товар «<?= e(addslashes($p['name'])) ?>»? Это действие нельзя отменить.">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
