<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdmin();

// AJAX: update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    // CSRF check for AJAX
    $expected = $_SESSION['csrf_token'] ?? '';
    $received = $_POST['csrf_token'] ?? '';
    if ($expected === '' || !hash_equals($expected, $received)) {
        echo json_encode(['success' => false, 'message' => 'Неверный токен запроса.']);
        exit;
    }

    $orderId      = (int)($_POST['order_id'] ?? 0);
    $status       = $_POST['status'] ?? '';
    $adminComment = trim($_POST['admin_comment'] ?? '');
    $allowedStatuses = array_keys(getOrderStatuses());

    if (!$orderId || !in_array($status, $allowedStatuses, true)) {
        echo json_encode(['success' => false, 'message' => 'Неверные данные.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE orders SET status = ?, admin_comment = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $adminComment, $orderId]);

    $si = getOrderStatusInfo($status);
    echo json_encode(['success' => true, 'status_label' => $si['label'], 'status_class' => $si['class']]);
    exit;
}

// Regular POST (non-AJAX fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $orderId      = (int)($_POST['order_id'] ?? 0);
    $status       = $_POST['status'] ?? '';
    $adminComment = trim($_POST['admin_comment'] ?? '');
    $allowedStatuses = array_keys(getOrderStatuses());

    if ($orderId && in_array($status, $allowedStatuses, true)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ?, admin_comment = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $adminComment, $orderId]);
    }
    header('Location: /admin/orders');
    exit;
}

// Single order view
$focusId = (int)($_GET['id'] ?? 0);

$orders = $pdo->query("
    SELECT o.id, o.user_id, o.customer_name, o.phone, o.comment,
           o.total_amount, o.status, o.admin_comment, o.created_at,
           u.name AS user_name, u.email AS user_email
    FROM orders o
    JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
")->fetchAll();

// Fetch all order items in one query (fix N+1)
$allOrderItems = [];
if (!empty($orders)) {
    $ids   = array_column($orders, 'id');
    $in    = implode(',', array_fill(0, count($ids), '?'));
    $iStmt = $pdo->prepare("SELECT order_id, product_name, price, quantity FROM order_items WHERE order_id IN ($in)");
    $iStmt->execute($ids);
    foreach ($iStmt->fetchAll() as $row) {
        $allOrderItems[$row['order_id']][] = $row;
    }
}

$statuses = getOrderStatuses();

$pageTitle = 'Заказы — AutoShine Admin';
$adminPage = 'orders';
require_once '../includes/header.php';
require_once 'admin_sidebar.php';
?>

<div class="container">
  <div class="admin-layout">
    <?= $sidebarHtml ?>

    <div>
      <div class="page-header">
        <div>
          <h1 class="page-title">Заказы</h1>
          <p class="page-subtitle"><?= count($orders) ?> заказ<?= count($orders) === 1 ? '' : 'ов' ?></p>
        </div>
      </div>

      <?php if (empty($orders)): ?>
      <div class="card"><div class="card-body">
        <div class="empty-state" style="padding:40px 20px">
          <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          <h3>Заказов пока нет</h3>
        </div>
      </div></div>

      <?php else: ?>
      <div class="orders-list">
        <?php foreach ($orders as $order):
          $si         = getOrderStatusInfo($order['status']);
          $isOpen     = $focusId === (int)$order['id'];
          $orderItems = $allOrderItems[$order['id']] ?? [];
        ?>
        <div class="card order-card" id="order-<?= $order['id'] ?>">
          <div class="card-header" style="cursor:pointer" onclick="toggleOrder(<?= $order['id'] ?>)">
            <div class="order-card-header">
              <div>
                <span class="order-num">Заказ №<?= $order['id'] ?></span>
                <div class="order-date">
                  <?= date('d.m.Y в H:i', strtotime($order['created_at'])) ?>
                  · <?= e($order['user_name']) ?> (<?= e($order['user_email']) ?>)
                </div>
              </div>
              <div style="display:flex;align-items:center;gap:12px">
                <span style="font-weight:700"><?= formatPrice((float)$order['total_amount']) ?></span>
                <span class="status-badge <?= $si['class'] ?>"><?= e($si['label']) ?></span>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="order-chevron" id="chevron-<?= $order['id'] ?>" style="transition:transform 0.25s;color:var(--g-400);<?= $isOpen ? 'transform:rotate(180deg)' : '' ?>"><polyline points="6 9 12 15 18 9"/></svg>
              </div>
            </div>
          </div>

          <div id="orderBody-<?= $order['id'] ?>" style="<?= $isOpen ? '' : 'display:none' ?>">
            <div class="card-body">
              <!-- Contact info -->
              <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;margin-bottom:20px;padding:16px;background:var(--g-50);border-radius:var(--radius-sm)">
                <div>
                  <p class="section-label">Получатель</p>
                  <p style="font-weight:600"><?= e($order['customer_name']) ?></p>
                </div>
                <div>
                  <p class="section-label">Телефон</p>
                  <p><a href="tel:<?= e($order['phone']) ?>" style="color:var(--blue-600)"><?= e($order['phone']) ?></a></p>
                </div>
                <?php if ($order['comment']): ?>
                <div style="grid-column:1/-1">
                  <p class="section-label">Комментарий покупателя</p>
                  <p><?= e($order['comment']) ?></p>
                </div>
                <?php endif; ?>
              </div>

              <!-- Order items -->
              <p class="section-label">Состав заказа</p>
              <div class="order-items-list" style="margin-bottom:16px">
                <?php foreach ($orderItems as $item): ?>
                <div class="order-line">
                  <span><?= e($item['product_name']) ?> × <?= $item['quantity'] ?></span>
                  <span style="font-weight:600"><?= formatPrice((float)$item['price'] * $item['quantity']) ?></span>
                </div>
                <?php endforeach; ?>
                <div class="order-total-row">
                  <span>Итого</span>
                  <span><?= formatPrice((float)$order['total_amount']) ?></span>
                </div>
              </div>

              <!-- Status form -->
              <form class="order-status-form" action="/admin/orders" method="POST">
                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="form-row" style="margin-bottom:14px">
                  <div class="form-group" style="margin-bottom:0">
                    <label class="form-label">Статус заказа</label>
                    <select name="status" class="form-control">
                      <?php foreach ($statuses as $key => $info): ?>
                        <option value="<?= $key ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= e($info['label']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div style="display:flex;align-items:flex-end">
                    <button type="submit" class="btn btn-primary btn-full">
                      <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                      Сохранить
                    </button>
                  </div>
                </div>

                <div class="form-group" style="margin-bottom:0">
                  <label class="form-label">Комментарий для покупателя</label>
                  <textarea name="admin_comment" class="form-control" rows="2"
                            placeholder="Сообщение покупателю (будет отображено в его заказах)..."><?= e($order['admin_comment'] ?? '') ?></textarea>
                </div>
              </form>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function toggleOrder(id) {
  const body    = document.getElementById('orderBody-' + id);
  const chevron = document.getElementById('chevron-' + id);
  if (!body) return;
  const open = body.style.display !== 'none';
  body.style.display = open ? 'none' : '';
  if (chevron) chevron.style.transform = open ? '' : 'rotate(180deg)';
}
<?php if ($focusId): ?>
document.getElementById('order-<?= $focusId ?>')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
<?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>
