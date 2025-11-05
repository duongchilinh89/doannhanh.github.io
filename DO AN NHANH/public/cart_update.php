<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');

auth_start_session();

if (!function_exists('cart_update_build_redirect')) {
  function cart_update_build_redirect(): string {
    $redirectBase = 'login.php';
    $source = '';
    if (isset($_POST['source']) && is_string($_POST['source'])) {
      $source = trim($_POST['source']);
    } elseif (!empty($_SERVER['HTTP_REFERER'])) {
      $source = trim((string)$_SERVER['HTTP_REFERER']);
    }
    if ($source !== '') {
      if (strpos($source, '://') === false && strpos($source, "\n") === false && strpos($source, "\r") === false) {
        if (!(strlen($source) >= 2 && $source[0] === '/' && $source[1] === '/')) {
          $redirectBase .= '?redirect=' . urlencode($source);
        }
      }
    }
    return $redirectBase;
  }
}

if (!isLoggedIn()) {
  $_SESSION['login_notice'] = [
    'type' => 'warning',
    'message' => 'Vui lòng đăng nhập để cập nhật giỏ hàng.',
  ];
  http_response_code(401);
  echo json_encode([
    'ok' => false,
    'message' => 'Bạn cần đăng nhập để sử dụng giỏ hàng.',
    'redirect' => cart_update_build_redirect(),
  ], JSON_UNESCAPED_UNICODE);
  exit;
}

$key = trim((string)($_POST['key'] ?? ''));
$qty = max(1, min(99, (int)($_POST['qty'] ?? 1)));

if ($key === '' || !isset($_SESSION['cart'][$key])) {
  echo json_encode(['ok' => false, 'message' => 'Sản phẩm không tồn tại.'], JSON_UNESCAPED_UNICODE);
  exit;
}

$cart = &$_SESSION['cart'];

$productIds = [];
foreach ($cart as $k => $entry) {
  $pid = is_array($entry) && isset($entry['id']) ? (int)$entry['id'] : (int)$k;
  if ($pid > 0) {
    $productIds[$pid] = $pid;
  }
}

if (!$productIds) {
  echo json_encode(['ok' => false, 'message' => 'Giỏ hàng không hợp lệ.'], JSON_UNESCAPED_UNICODE);
  exit;
}

$productIds = array_values($productIds);
$placeholders = implode(',', array_fill(0, count($productIds), '?'));
$stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
foreach ($productIds as $i => $pid) {
  $stmt->bindValue($i + 1, $pid, PDO::PARAM_INT);
}
$stmt->execute();
$rows = $stmt->fetchAll();
$priceMap = [];
foreach ($rows as $row) {
  $priceMap[(int)$row['id']] = (float)$row['price'];
}

$current = &$cart[$key];
$currentPid = is_array($current) && isset($current['id']) ? (int)$current['id'] : (int)$key;
if (!isset($priceMap[$currentPid])) {
  echo json_encode(['ok' => false, 'message' => 'Sản phẩm không tồn tại.'], JSON_UNESCAPED_UNICODE);
  exit;
}

$currentPrice = $priceMap[$currentPid];
$current = [
  'id' => $currentPid,
  'qty' => $qty,
  'price' => $currentPrice,
] + (is_array($current) ? array_diff_key($current, ['id' => true, 'qty' => true, 'price' => true]) : []);

$line_total = $currentPrice * $qty;

$grand_total = 0.0;
foreach ($cart as $k => &$entry) {
  $pid = is_array($entry) && isset($entry['id']) ? (int)$entry['id'] : (int)$k;
  if (!isset($priceMap[$pid])) {
    continue;
  }
  $price = $priceMap[$pid];
  $qtyVal = is_array($entry) ? (int)($entry['qty'] ?? 0) : (int)$entry;
  if ($qtyVal < 1) {
    $qtyVal = 1;
  }
  $entry = [
    'id' => $pid,
    'qty' => $qtyVal,
    'price' => $price,
  ] + (is_array($entry) ? array_diff_key($entry, ['id' => true, 'qty' => true, 'price' => true]) : []);
  $grand_total += $price * $qtyVal;
}
unset($entry);

echo json_encode(['ok' => true, 'line_total' => $line_total, 'grand_total' => $grand_total], JSON_UNESCAPED_UNICODE);
