<?php
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация.']);
    exit;
}

$user = getCurrentUser();
$data = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $data['action'] ?? '';

function cartTotal(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(ci.quantity * p.price), 0) AS total,
               COALESCE(SUM(ci.quantity), 0) AS cnt
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        WHERE ci.user_id = ?
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return [(float)$row['total'], (int)$row['cnt']];
}

if ($action === 'add') {
    $productId = (int)($data['product_id'] ?? 0);
    $qty       = min(999, max(1, (int)($data['quantity'] ?? 1)));

    $check = $pdo->prepare("SELECT id, in_stock FROM products WHERE id = ? LIMIT 1");
    $check->execute([$productId]);
    $product = $check->fetch();

    if (!$product || !$product['in_stock']) {
        echo json_encode(['success' => false, 'message' => 'Товар недоступен.']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO cart_items (user_id, product_id, quantity)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
    ");
    $stmt->execute([$user['id'], $productId, $qty]);

    [$total, $count] = cartTotal($pdo, $user['id']);
    echo json_encode(['success' => true, 'cart_count' => $count, 'total' => formatPrice($total)]);
    exit;
}

if ($action === 'update') {
    $itemId = (int)($data['item_id'] ?? 0);
    $qty    = min(999, max(1, (int)($data['quantity'] ?? 1)));

    $stmt = $pdo->prepare("
        UPDATE cart_items SET quantity = ?
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$qty, $itemId, $user['id']]);

    $itemRow = $pdo->prepare("SELECT ci.quantity, p.price FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.id = ?");
    $itemRow->execute([$itemId]);
    $row = $itemRow->fetch();
    $itemTotal = $row ? formatPrice((float)$row['price'] * (int)$row['quantity']) : '0 ₽';

    [$total, $count] = cartTotal($pdo, $user['id']);
    echo json_encode(['success' => true, 'item_total' => $itemTotal, 'total' => formatPrice($total), 'cart_count' => $count]);
    exit;
}

if ($action === 'remove') {
    $itemId = (int)($data['item_id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->execute([$itemId, $user['id']]);

    [$total, $count] = cartTotal($pdo, $user['id']);
    echo json_encode(['success' => true, 'total' => formatPrice($total), 'cart_count' => $count]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Неизвестное действие.']);
