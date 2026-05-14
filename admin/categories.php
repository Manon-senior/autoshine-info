<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdmin();

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $errors[] = 'Введите название категории.';
        } else {
            $check = $pdo->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
            $check->execute([$name]);
            if ($check->fetch()) {
                $errors[] = 'Такая категория уже существует.';
            } else {
                $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
                $success = 'Категория «' . $name . '» добавлена.';
            }
        }
    }

    if ($action === 'delete') {
        $catId = (int)($_POST['category_id'] ?? 0);
        if ($catId) {
            $pdo->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?")->execute([$catId]);
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$catId]);
            $success = 'Категория удалена.';
        }
    }

    if ($action === 'rename') {
        $catId   = (int)($_POST['category_id'] ?? 0);
        $newName = trim($_POST['new_name'] ?? '');
        if ($catId && $newName !== '') {
            $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$newName, $catId]);
            $success = 'Категория переименована.';
        }
    }
}

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name
")->fetchAll();

$pageTitle = 'Категории — AutoShine Admin';
$adminPage = 'categories';
require_once '../includes/header.php';
require_once 'admin_sidebar.php';
?>

<div class="container">
  <div class="admin-layout">
    <?= $sidebarHtml ?>

    <div>
      <div class="page-header">
        <div>
          <h1 class="page-title">Категории</h1>
          <p class="page-subtitle"><?= count($categories) ?> катего<?= count($categories) === 1 ? 'рия' : 'рий' ?></p>
        </div>
      </div>

      <?php if ($errors): ?>
      <div class="alert alert-error" style="margin-bottom:20px">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= implode('<br>', array_map('e', $errors)) ?>
      </div>
      <?php endif; ?>
      <?php if ($success): ?>
      <div class="alert alert-success" style="margin-bottom:20px">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        <?= e($success) ?>
      </div>
      <?php endif; ?>

      <div class="side-layout-wide">

        <!-- List -->
        <div class="card">
          <div class="card-header"><span class="card-title">Список категорий</span></div>

          <?php if (empty($categories)): ?>
          <div class="card-body">
            <div class="empty-state" style="padding:30px 20px">
              <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
              <h3>Категорий нет</h3>
              <p>Добавьте первую категорию</p>
            </div>
          </div>
          <?php else: ?>
          <div class="table-wrapper">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Название</th>
                  <th>Товаров</th>
                  <th>Действия</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($categories as $cat): ?>
                <tr id="catRow-<?= $cat['id'] ?>">
                  <td>
                    <div class="view-mode-<?= $cat['id'] ?>" style="display:flex;align-items:center;gap:8px">
                      <span class="badge badge-category" style="min-width:0">
                        <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                        <?= e($cat['name']) ?>
                      </span>
                    </div>
                    <form class="edit-mode-<?= $cat['id'] ?>" method="POST" style="display:none;margin:0">
                      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                      <input type="hidden" name="action" value="rename">
                      <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                      <div style="display:flex;gap:6px">
                        <input type="text" name="new_name" class="form-control" value="<?= e($cat['name']) ?>" required style="height:34px;padding:6px 10px">
                        <button type="submit" class="btn btn-primary btn-sm">Сохранить</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="cancelEdit(<?= $cat['id'] ?>)">Отмена</button>
                      </div>
                    </form>
                  </td>
                  <td>
                    <span style="color:<?= $cat['product_count'] > 0 ? 'var(--g-700)' : 'var(--text-muted)' ?>;font-weight:600">
                      <?= $cat['product_count'] ?>
                    </span>
                  </td>
                  <td>
                    <div class="table-actions">
                      <button type="button" class="btn btn-ghost btn-sm" onclick="startEdit(<?= $cat['id'] ?>)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Изменить
                      </button>
                      <form method="POST" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                data-confirm="Удалить категорию «<?= e(addslashes($cat['name'])) ?>»? Товары останутся без категории.">
                          <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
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

        <!-- Add form -->
        <div class="card" style="position:sticky;top:88px">
          <div class="card-header"><span class="card-title">Новая категория</span></div>
          <div class="card-body">
            <form method="POST">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="action" value="add">
              <div class="form-group">
                <label class="form-label">Название</label>
                <input type="text" name="name" class="form-control" placeholder="Например: Автохимия" required>
              </div>
              <button type="submit" class="btn btn-primary btn-full">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Добавить категорию
              </button>
            </form>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
function startEdit(id) {
  document.querySelectorAll('.view-mode-' + id).forEach(el => el.style.display = 'none');
  document.querySelectorAll('.edit-mode-' + id).forEach(el => el.style.display = 'flex');
  document.querySelector('.edit-mode-' + id + ' input[name="new_name"]')?.focus();
}
function cancelEdit(id) {
  document.querySelectorAll('.view-mode-' + id).forEach(el => el.style.display = '');
  document.querySelectorAll('.edit-mode-' + id).forEach(el => el.style.display = 'none');
}
</script>

<?php require_once '../includes/footer.php'; ?>
