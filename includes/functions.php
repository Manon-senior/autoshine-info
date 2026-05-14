<?php

function formatPrice(float $price): string
{
    return number_format($price, 0, ',', ' ') . ' ₽';
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function getProductPhotos(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare("SELECT id, product_id, filename, sort_order FROM product_photos WHERE product_id = ? ORDER BY sort_order, id");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function getProductCharacteristics(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare("SELECT id, product_id, char_name, char_value, sort_order FROM product_characteristics WHERE product_id = ? ORDER BY sort_order, id");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function getCartCount(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function getPhotoUrl(string $filename): string
{
    return '/uploads/products/' . $filename;
}

function getPlaceholderSvg(): string
{
    return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='400' viewBox='0 0 300 400'%3E%3Crect width='300' height='400' fill='%23e5e7eb'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' font-family='sans-serif' font-size='14' fill='%239ca3af'%3EНет фото%3C/text%3E%3C/svg%3E";
}

function uploadProductPhoto(array $file, PDO $pdo, int $productId): ?string
{
    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Validate real MIME type via file magic bytes (not extension)
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($file['tmp_name']);

    if (!in_array($mime, $allowed, true)) return null;
    if ($file['size'] > 8 * 1024 * 1024) return null;

    // Re-encode through GD to strip any embedded payloads (polyglot files)
    if ($mime === 'image/jpeg') {
        $src = imagecreatefromjpeg($file['tmp_name']);
    } elseif ($mime === 'image/png') {
        $src = imagecreatefrompng($file['tmp_name']);
    } elseif ($mime === 'image/webp') {
        $src = function_exists('imagecreatefromwebp') ? imagecreatefromwebp($file['tmp_name']) : null;
    } else {
        $src = null;
    }
    if (!$src) return null;

    $filename = uniqid('photo_', true) . '.jpg';
    $saved    = imagejpeg($src, $uploadDir . $filename, 88);
    imagedestroy($src);

    return $saved ? $filename : null;
}

function getOrderStatuses(): array
{
    return [
        'pending'           => ['label' => 'На рассмотрении',  'class' => 'status-pending'],
        'reviewing'         => ['label' => 'Рассматривается',  'class' => 'status-reviewing'],
        'awaiting_response' => ['label' => 'Ожидает ответа',   'class' => 'status-awaiting'],
        'confirmed'         => ['label' => 'Подтверждён',      'class' => 'status-confirmed'],
        'shipping'          => ['label' => 'В доставке',       'class' => 'status-shipping'],
        'delivered'         => ['label' => 'Доставлен',        'class' => 'status-delivered'],
        'cancelled'         => ['label' => 'Отменён',          'class' => 'status-cancelled'],
    ];
}

function getOrderStatusInfo(string $status): array
{
    $statuses = getOrderStatuses();
    return $statuses[$status] ?? ['label' => $status, 'class' => 'status-pending'];
}

function getCategories(PDO $pdo): array
{
    return $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
}

function flash(string $key, string $message = ''): string
{
    if ($message !== '') {
        $_SESSION['flash'][$key] = $message;
        return '';
    }
    $msg = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $msg;
}
