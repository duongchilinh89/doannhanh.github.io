<?php
// === FILE: public/checkout.php ===
// Trang thanh toán: hiển thị form + xử lý lưu đơn hàng
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/header.php';

$errors = [];
$success_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $note = trim($_POST['note'] ?? '');
  $payment_method = $_POST['payment_method'] ?? 'cod';

  if ($name === '') $errors[] = 'Vui lòng nhập họ tên';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ';
  if ($address === '') $errors[] = 'Vui lòng nhập địa chỉ';
  if (!in_array($payment_method, ['cod','card','ewallet'], true)) $payment_method = 'cod';

  $cart = $_SESSION['cart'] ?? [];
  if (!$cart) $errors[] = 'Giỏ hàng trống';

  if (!$errors) {
    $map = [];
    $hasStockColumn = false;
    $preparedItems = [];
    // Tính lại tổng từ DB
    $idMap = [];
    foreach ($cart as $key => $entry) {
      $pid = is_array($entry) && isset($entry['id']) ? (int)$entry['id'] : (int)$key;
      if ($pid > 0) {
        $idMap[$pid] = $pid;
      }
    }
    $ids = array_values($idMap);
    if (!$ids) {
      $errors[] = 'Giỏ hàng không hợp lệ.';
    } else {
      $in  = implode(',', array_fill(0, count($ids), '?'));
      $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($in)");
      foreach ($ids as $i => $pid) $stmt->bindValue($i+1, $pid, PDO::PARAM_INT);
      $stmt->execute();
      $rows = $stmt->fetchAll();
      foreach ($rows as $r) {
        $pid = (int)$r['id'];
        $map[$pid] = $r;
        if (!$hasStockColumn && array_key_exists('stock_qty', $r)) {
          $hasStockColumn = true;
        }
      }
    }

    if (empty($map)) {
      $errors[] = 'Không thể xác định giá sản phẩm.';
    }

    if (!$errors) {
      $total = 0.0;
      foreach ($cart as $key => $entry) {
        $pid = is_array($entry) && isset($entry['id']) ? (int)$entry['id'] : (int)$key;
        if (!isset($map[$pid])) {
          continue;
        }
        $productRow = $map[$pid];
        $qtyVal = is_array($entry) ? (int)($entry['qty'] ?? 0) : (int)$entry;
        if ($qtyVal < 1) {
          $qtyVal = 1;
        }
        $stockQty = array_key_exists('stock_qty', $productRow) ? (int)$productRow['stock_qty'] : null;
        $isOut = ((int)($productRow['is_out_of_stock'] ?? 0) === 1)
          || ($stockQty !== null && $stockQty <= 0);
        if ($isOut) {
          $errors[] = sprintf('Sản phẩm "%s" đã hết món.', (string)($productRow['name'] ?? ('#' . $pid)));
          break;
        }
        if ($stockQty !== null && $qtyVal > $stockQty) {
          $errors[] = sprintf(
            'Sản phẩm "%s" chỉ còn %d phần.',
            (string)($productRow['name'] ?? ('#' . $pid)),
            max(0, $stockQty)
          );
          break;
        }
        $price = (float)($productRow['price'] ?? 0.0);
        $total += $price * $qtyVal;
        $preparedItems[$pid] = [
          'id' => $pid,
          'qty' => $qtyVal,
          'price' => $price,
          'stock_qty' => $stockQty,
          'name' => $productRow['name'] ?? '',
          'is_out_of_stock' => (int)($productRow['is_out_of_stock'] ?? 0),
        ];
      }

      if ($errors) {
        // Giữ nguyên $errors để hiển thị ở phía trên.
      } elseif ($total <= 0) {
        $errors[] = 'Không thể tạo đơn hàng do dữ liệu giỏ hàng không hợp lệ';
      } else {
        // Lưu orders + order_items (transaction)
        $pdo->beginTransaction();
        try {
          $columns = ['customer_name', 'customer_email', 'phone', 'address', 'note', 'total_price', 'payment_method', 'status'];
          $placeholders = array_fill(0, count($columns), '?');
          $params = [
            $name,
            $email,
            $phone !== '' ? $phone : null,
            $address,
            $note !== '' ? $note : null,
            $total,
            $payment_method,
            'pending',
          ];

          $loggedUserId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
          if ($loggedUserId && account_orders_has_user($pdo)) {
            array_unshift($columns, 'user_id');
            array_unshift($placeholders, '?');
            array_unshift($params, $loggedUserId);
          }

          $stmt = $pdo->prepare('INSERT INTO orders (' . implode(',', $columns) . ') VALUES (' . implode(',', $placeholders) . ')');
          $stmt->execute($params);
          $order_id = (int)$pdo->lastInsertId();

          $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?,?,?,?)");
          $stockStmt = null;
          if ($hasStockColumn) {
            $stockStmt = $pdo->prepare('UPDATE products SET stock_qty = ?, is_out_of_stock = ? WHERE id = ?');
          }
          foreach ($preparedItems as $item) {
            $itemStmt->execute([$order_id, $item['id'], $item['qty'], $item['price']]);
            if ($stockStmt && $item['stock_qty'] !== null) {
              $newStock = max(0, $item['stock_qty'] - $item['qty']);
              $newOut = $newStock <= 0 ? 1 : $item['is_out_of_stock'];
              $stockStmt->execute([$newStock, $newOut, $item['id']]);
            }
          }
          $pdo->commit();
          $_SESSION['cart'] = [];
          $success_id = $order_id;
        } catch (Throwable $e) {
          $pdo->rollBack();
          $errors[] = 'Có lỗi khi lưu đơn hàng. Vui lòng thử lại.';
        }
      }
    }
  }
}
?>

<div class="container py-4 text-white">
  <h1 class="h3 mb-3">Thanh toán</h1>

  <?php if ($success_id): ?>
    <div class="alert alert-success">Cảm ơn bạn! Đơn hàng #<?php echo (int)$success_id; ?> của bạn đã được ghi nhận (trạng thái: pending).</div>
    <a class="btn btn-warning" href="index.php">Về trang chủ</a>
  <?php else: ?>
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="m-0 ps-3">
          <?php foreach ($errors as $er) echo '<li>'.htmlspecialchars($er).'</li>'; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" id="checkoutForm" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Họ tên</label>
          <input type="text" class="form-control" name="name" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" name="email" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Số điện thoại (tuỳ chọn)</label>
          <input type="text" class="form-control" name="phone" placeholder="098x...">
        </div>
        <div class="col-md-6">
          <label class="form-label">Phương thức thanh toán</label>
          <select class="form-select" name="payment_method">
            <option value="cod" selected>Thanh toán khi nhận hàng (COD)</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Địa chỉ</label>
          <textarea class="form-control" name="address" rows="3" required></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">Ghi chú (tuỳ chọn)</label>
          <textarea class="form-control" name="note" rows="2" placeholder="Hướng dẫn giao hàng, thời gian..."></textarea>
        </div>
      </div>
      <button class="btn btn-warning mt-3" type="submit">Xác nhận đặt hàng</button>
    </form>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
