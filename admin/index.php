<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireAdmin();

$stats = [];
$stats['orders']   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$stats['pending']  = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$stats['products'] = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$stats['users']    = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$recentOrders = $pdo->query("
    SELECT o.*, u.name AS user_name,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS items_count
    FROM orders o
    JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Панель управления — AutoShine';
$adminPage = 'dashboard';
require_once '../includes/header.php';
require_once 'admin_sidebar.php';
?>

<div class="container">
  <div class="admin-layout">
    <?php echo $sidebarHtml; ?>

    <div>
      <div class="page-header">
        <div>
          <h1 class="page-title">Панель управления</h1>
          <p class="page-subtitle">Добро пожаловать, <?= e(getCurrentUser()['name']) ?></p>
        </div>
      </div>

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon stat-icon-blue">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <div class="stat-value"><?= $stats['orders'] ?></div>
          <div class="stat-label">Всего заказов</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon stat-icon-orange">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </div>
          <div class="stat-value"><?= $stats['pending'] ?></div>
          <div class="stat-label">Ожидают обработки</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon stat-icon-green">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
          </div>
          <div class="stat-value"><?= $stats['products'] ?></div>
          <div class="stat-label">Товаров</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon stat-icon-purple">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div class="stat-value"><?= $stats['users'] ?></div>
          <div class="stat-label">Покупателей</div>
        </div>
      </div>

      <!-- Recent orders -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">Последние заказы</span>
          <a href="/admin/orders" class="btn btn-ghost btn-sm">
            Все заказы
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </a>
        </div>
        <?php if (empty($recentOrders)): ?>
        <div class="card-body">
          <p class="text-muted text-center">Заказов пока нет</p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Покупатель</th>
                <th>Сумма</th>
                <th>Статус</th>
                <th>Дата</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentOrders as $order):
                $si = getOrderStatusInfo($order['status']);
              ?>
              <tr>
                <td style="font-weight:600;color:var(--g-900)"><?= $order['id'] ?></td>
                <td><?= e($order['user_name']) ?> <span style="color:var(--text-muted);font-size:0.8rem">(<?= e($order['customer_name']) ?>)</span></td>
                <td style="font-weight:600"><?= formatPrice((float)$order['total_amount']) ?></td>
                <td><span class="status-badge <?= $si['class'] ?>"><?= e($si['label']) ?></span></td>
                <td style="white-space:nowrap;color:var(--text-muted)"><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></td>
                <td><a href="/admin/orders?id=<?= $order['id'] ?>" class="btn btn-ghost btn-sm">Открыть</a></td>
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
