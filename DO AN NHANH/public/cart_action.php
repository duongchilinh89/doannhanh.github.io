<?php
// === FILE: public/cart_action.php ===
// API giỏ hàng (session-based): add/update/remove, trả JSON
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'message' => 'Method not allowed']);
  exit;
}

auth_start_session();

if (!function_exists('cart_build_redirect')) {
  function cart_build_redirect(): string {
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
    'message' => 'Vui lòng đăng nhập để sử dụng giỏ hàng.',
  ];
  http_response_code(401);
  echo json_encode([
    'success' => false,
    'message' => 'Bạn cần đăng nhập để tiếp tục.',
    'redirect' => cart_build_redirect(),
  ]);
  exit;
}

$action = $_POST['action'] ?? '';
$product_id = (int)($_POST['product_id'] ?? 0);
$qty = (int)($_POST['qty'] ?? 1);
if ($qty < 1) {
  $qty = 1;
}

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$cart = &$_SESSION['cart'];

$product = null;
$stockQty = null;
$isOutOfStock = false;

$requiresProduct = in_array($action, ['add', 'update'], true);
if ($requiresProduct) {
  if ($product_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Thiếu mã sản phẩm']);
    exit;
  }
  $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
  $stmt->execute([$product_id]);
  $product = $stmt->fetch();
  if (!$product) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại']);
    exit;
  }
  $stockQty = array_key_exists('stock_qty', $product) ? (int)$product['stock_qty'] : null;
  $isOutOfStock = ((int)($product['is_out_of_stock'] ?? 0) === 1)
      || ($stockQty !== null && $stockQty <= 0);
  if ($isOutOfStock) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Món này đã hết']);
    exit;
  }
}

switch ($action) {
  case 'add':
    $currentQty = 0;
    if (isset($cart[$product_id])) {
      if (is_array($cart[$product_id])) {
        $currentQty = (int)($cart[$product_id]['qty'] ?? 0);
      } else {
        $currentQty = (int)$cart[$product_id];
      }
    }
    $newQty = $currentQty + $qty;
    if ($stockQty !== null && $newQty > $stockQty) {
      http_response_code(422);
      echo json_encode([
        'success' => false,
        'message' => 'Món này chỉ còn ' . $stockQty . ' phần',
      ]);
      exit;
    }
    $cart[$product_id] = [
      'id' => (int)$product['id'],
      'name' => $product['name'],
      'price' => (float)$product['price'],
      'qty' => $newQty,
    ];
    break;
  case 'update':
    if (isset($cart[$product_id])) {
      if ($stockQty !== null && $qty > $stockQty) {
        http_response_code(422);
        echo json_encode([
          'success' => false,
          'message' => 'Món này chỉ còn ' . $stockQty . ' phần',
        ]);
        exit;
      }
      if (is_array($cart[$product_id])) {
        $cart[$product_id]['qty'] = $qty;
        if (!isset($cart[$product_id]['id'])) {
          $cart[$product_id]['id'] = $product_id;
        }
        if (!isset($cart[$product_id]['price'])) {
          $cart[$product_id]['price'] = (float)($product['price'] ?? 0.0);
        }
        if (!isset($cart[$product_id]['name']) && isset($product['name'])) {
          $cart[$product_id]['name'] = $product['name'];
        }
      } else {
        $cart[$product_id] = [
          'id' => $product_id,
          'qty' => $qty,
          'price' => (float)($product['price'] ?? 0.0),
        ];
      }
    }
    break;
  case 'remove':
    unset($cart[$product_id]);
    break;
  default:
    echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);
    exit;
}

$count = 0;
foreach ($cart as $item) {
  if (is_array($item)) {
    $count += max(0, (int)($item['qty'] ?? 0));
  } else {
    $count += (int)$item;
  }
}
echo json_encode(['success' => true, 'cart_count' => $count]);
