<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdmin();

$id      = (int)($_GET['id'] ?? 0);
$isEdit  = $id > 0;
$product = null;
$existingPhotos = [];
$existingChars  = [];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) { header('Location: /admin/products'); exit; }
    $existingPhotos = getProductPhotos($pdo, $id);
    $existingChars  = getProductCharacteristics($pdo, $id);
}

$categories = getCategories($pdo);
$errors     = [];
$input      = [
    'name'           => $product['name'] ?? '',
    'description'    => $product['description'] ?? '',
    'price'          => $product['price'] ?? '',
    'category_id'    => $product['category_id'] ?? '',
    'in_stock'       => $product['in_stock'] ?? 1,
    'stock_quantity' => $product['stock_quantity'] ?? 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Если $_POST пустой при POST-запросе — превышен post_max_size, PHP сбросил всё
    if (empty($_POST)) {
        $errors[] = 'Фотографии слишком большие — браузер сожмёт их автоматически. Попробуйте ещё раз.';
    } else {
        verifyCsrf();
        $input['name']           = trim($_POST['name'] ?? '');
        $input['description']    = trim($_POST['description'] ?? '');
        $input['price']          = trim($_POST['price'] ?? '');
        $input['category_id']    = (int)($_POST['category_id'] ?? 0) ?: null;
        $input['in_stock']       = isset($_POST['in_stock']) ? 1 : 0;
        $input['stock_quantity'] = max(0, (int)($_POST['stock_quantity'] ?? 0));

        if ($input['name'] === '') $errors[] = 'Введите название товара.';
        if (!is_numeric($input['price']) || (float)$input['price'] < 0) $errors[] = 'Введите корректную цену.';
    }

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $pdo->prepare("
                UPDATE products SET name=?, description=?, price=?, category_id=?, in_stock=?, stock_quantity=?, updated_at=NOW()
                WHERE id=?
            ");
            $stmt->execute([$input['name'], $input['description'], $input['price'], $input['category_id'], $input['in_stock'], $input['stock_quantity'], $id]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO products (name, description, price, category_id, in_stock, stock_quantity)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$input['name'], $input['description'], $input['price'], $input['category_id'], $input['in_stock'], $input['stock_quantity']]);
            $id = (int)$pdo->lastInsertId();
        }

        // Handle photo deletions
        $deletePhotos = $_POST['delete_photos'] ?? [];
        foreach ($deletePhotos as $photoId) {
            $photoId = (int)$photoId;
            $row = $pdo->prepare("SELECT filename FROM product_photos WHERE id = ? AND product_id = ?");
            $row->execute([$photoId, $id]);
            $photo = $row->fetch();
            if ($photo) {
                $path = dirname(__DIR__) . '/uploads/products/' . $photo['filename'];
                if (file_exists($path)) unlink($path);
                $pdo->prepare("DELETE FROM product_photos WHERE id = ?")->execute([$photoId]);
            }
        }

        // Upload new photos (limit to 6 total)
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM product_photos WHERE product_id = ?");
        $countStmt->execute([$id]);
        $currentCount = (int)$countStmt->fetchColumn();

        if (!empty($_FILES['photos']['name'][0])) {
            $files = $_FILES['photos'];
            $count = count($files['name']);
            $sortStmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order),0)+1 FROM product_photos WHERE product_id = ?");
            $sortStmt->execute([$id]);
            $sortOrder = (int)$sortStmt->fetchColumn();

            for ($i = 0; $i < $count && $currentCount < 6; $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                $file = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
                $filename = uploadProductPhoto($file, $pdo, $id);
                if ($filename) {
                    $pdo->prepare("INSERT INTO product_photos (product_id, filename, sort_order) VALUES (?,?,?)")
                        ->execute([$id, $filename, $sortOrder++]);
                    $currentCount++;
                }
            }
        }

        // Handle characteristics
        $pdo->prepare("DELETE FROM product_characteristics WHERE product_id = ?")->execute([$id]);
        $charNames  = $_POST['char_names']  ?? [];
        $charValues = $_POST['char_values'] ?? [];
        $charStmt   = $pdo->prepare("INSERT INTO product_characteristics (product_id, char_name, char_value, sort_order) VALUES (?,?,?,?)");
        foreach ($charNames as $k => $charName) {
            $charName  = trim($charName);
            $charValue = trim($charValues[$k] ?? '');
            if ($charName !== '' && $charValue !== '') {
                $charStmt->execute([$id, $charName, $charValue, $k]);
            }
        }

        header('Location: /admin/products');
        exit;
    }

    $existingPhotos = getProductPhotos($pdo, $id);
}

$pageTitle = ($isEdit ? 'Редактировать товар' : 'Добавить товар') . ' — AutoShine Admin';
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
          <h1 class="page-title"><?= $isEdit ? 'Редактировать товар' : 'Добавить товар' ?></h1>
          <?php if ($isEdit): ?>
            <p class="page-subtitle"><?= e($product['name']) ?></p>
          <?php endif; ?>
        </div>
        <a href="/admin/products" class="btn btn-ghost btn-sm">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
          Назад к товарам
        </a>
      </div>

      <?php if ($errors): ?>
      <div class="alert alert-error">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <div><?= implode('<br>', array_map('e', $errors)) ?></div>
      </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="side-layout-wide">

          <!-- Main fields -->
          <div style="display:flex;flex-direction:column;gap:16px">

            <div class="card">
              <div class="card-header"><span class="card-title">Основная информация</span></div>
              <div class="card-body">
                <div class="form-group">
                  <label class="form-label">Название товара <span style="color:var(--danger)">*</span></label>
                  <input type="text" name="name" class="form-control"
                         value="<?= e($input['name']) ?>" placeholder="Название товара" required>
                </div>
                <div class="form-group">
                  <label class="form-label">Описание</label>
                  <textarea name="description" class="form-control" rows="5"
                            placeholder="Подробное описание товара..."><?= e($input['description']) ?></textarea>
                </div>
                <div class="form-row">
                  <div class="form-group">
                    <label class="form-label">Цена (₽) <span style="color:var(--danger)">*</span></label>
                    <input type="number" name="price" class="form-control" step="0.01" min="0"
                           value="<?= e($input['price']) ?>" placeholder="0.00" required>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Категория</label>
                    <select name="category_id" class="form-control">
                      <option value="">Без категории</option>
                      <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (string)$input['category_id'] === (string)$cat['id'] ? 'selected' : '' ?>>
                          <?= e($cat['name']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <!-- Characteristics -->
            <div class="card">
              <div class="card-header">
                <span class="card-title">Характеристики</span>
                <button type="button" class="btn btn-ghost btn-sm" id="addCharBtn">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                  Добавить
                </button>
              </div>
              <div class="card-body">
                <div id="charsContainer">
                  <?php foreach ($existingChars as $char): ?>
                  <div class="char-row">
                    <input type="text" name="char_names[]" class="form-control"
                           value="<?= e($char['char_name']) ?>" placeholder="Название">
                    <input type="text" name="char_values[]" class="form-control"
                           value="<?= e($char['char_value']) ?>" placeholder="Значение">
                    <button type="button" class="char-remove-btn" onclick="this.closest('.char-row').remove()">
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php if (empty($existingChars)): ?>
                <p class="text-muted" style="font-size:0.8rem;text-align:center;padding:12px 0" id="charsHint">
                  Нажмите «Добавить», чтобы добавить характеристику
                </p>
                <?php endif; ?>
              </div>
            </div>

            <!-- Photos -->
            <div class="card">
              <div class="card-header">
                <span class="card-title">Фотографии</span>
                <span style="font-size:0.8rem;color:var(--text-muted)"><span id="photoCount"><?= count($existingPhotos) ?></span>/6 фото (3:4)</span>
              </div>
              <div class="card-body">
                <!-- Existing photos -->
                <?php if (!empty($existingPhotos)): ?>
                <div class="photos-preview" id="photosPreview">
                  <?php foreach ($existingPhotos as $photo): ?>
                  <div class="photo-preview-item" data-existing="1">
                    <img src="<?= getPhotoUrl($photo['filename']) ?>" alt="" loading="lazy" decoding="async">
                    <label style="position:absolute;top:4px;right:4px;cursor:pointer" title="Удалить">
                      <input type="checkbox" name="delete_photos[]"
                             value="<?= $photo['id'] ?>"
                             style="display:none"
                             onchange="this.closest('.photo-preview-item').style.opacity=this.checked?'0.3':'1';updateDeletedCount()">
                      <span class="photo-delete">×</span>
                    </label>
                    <span class="photo-order"><?= $photo['sort_order'] ?></span>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="photos-preview" id="photosPreview"></div>
                <?php endif; ?>

                <?php if (count($existingPhotos) < 6): ?>
                <div class="photo-upload-zone" id="photoUploadZone" style="margin-top:14px">
                  <input type="file" id="photoInput" name="photos[]" multiple
                         accept="image/jpeg,image/png,image/webp">
                  <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                  <p>Перетащите фото сюда или нажмите для выбора</p>
                  <small>JPG, PNG, WebP · до 8 МБ каждое · соотношение 3:4 · макс. <?= 6 - count($existingPhotos) ?> фото</small>
                </div>
                <?php endif; ?>
              </div>
            </div>

          </div>

          <!-- Sidebar fields -->
          <div>
            <div class="card" style="position:sticky;top:72px">
              <div class="card-header"><span class="card-title">Публикация</span></div>
              <div class="card-body">
                <div class="form-group">
                  <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:12px;background:var(--g-50);border-radius:var(--radius-sm);border:1px solid var(--border)">
                    <input type="checkbox" name="in_stock" <?= $input['in_stock'] ? 'checked' : '' ?>
                           style="width:18px;height:18px;accent-color:var(--blue-600);cursor:pointer">
                    <span>
                      <strong style="display:block;font-size:0.875rem">В наличии</strong>
                      <small style="color:var(--text-muted)">Товар виден покупателям</small>
                    </span>
                  </label>
                </div>
                <div class="form-group">
                  <label class="form-label">Количество на складе</label>
                  <input type="number" name="stock_quantity" class="form-control" min="0"
                         value="<?= (int)$input['stock_quantity'] ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                  <?= $isEdit ? 'Сохранить изменения' : 'Создать товар' ?>
                </button>
                <?php if ($isEdit): ?>
                <a href="/admin/products" class="btn btn-ghost btn-full" style="margin-top:8px">Отмена</a>
                <?php endif; ?>
              </div>
            </div>
          </div>

        </div>
      </form>
    </div>
  </div>
</div>

<script>
function updateDeletedCount() {
  const checked = document.querySelectorAll('input[name="delete_photos[]"]:checked').length;
  const total = document.querySelectorAll('[data-existing]').length;
  const counter = document.getElementById('photoCount');
  if (counter) counter.textContent = total - checked + document.querySelectorAll('.photo-preview-item:not([data-existing])').length;
}
</script>

<?php require_once '../includes/footer.php'; ?>
