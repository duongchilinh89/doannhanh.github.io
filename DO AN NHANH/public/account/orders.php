<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/account.php';
require_once __DIR__ . '/../../includes/csrf.php';

$sessionUser = account_require_login('../login.php');
$userId = (int)$sessionUser['id'];
$isAdmin = isset($sessionUser['role']) && $sessionUser['role'] === 'admin';

$ordersSupported = account_orders_has_user($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!$ordersSupported) {
    account_add_flash('Tính năng quản lý đơn hàng chưa được bật, không thể hủy đơn.', 'danger');
  } elseif (!csrf_verify()) {
    account_add_flash('Phiên làm việc đã hết hạn, vui lòng thử lại.', 'danger');
  } else {
    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($orderId <= 0) {
      account_add_flash('Đơn hàng không hợp lệ.', 'danger');
    } else {
      $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
      $stmt->execute([$orderId, $userId]);
      $orderRow = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$orderRow) {
        account_add_flash('Không tìm thấy đơn hàng cần hủy.', 'danger');
      } elseif ($orderRow['status'] !== 'pending') {
        account_add_flash('Đơn hàng hiện không thể hủy.', 'warning');
      } else {
        $updateStmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND user_id = ? AND status = ?');
        $updateStmt->execute(['cancelled', $orderId, $userId, 'pending']);

        if ($updateStmt->rowCount() > 0) {
          account_add_flash('Đơn #' . $orderId . ' đã được hủy.', 'success');
        } else {
          account_add_flash('Không thể hủy đơn hàng, vui lòng thử lại.', 'danger');
        }
      }
    }
  }

  header('Location: orders.php');
  exit;
}

$orders = $ordersSupported ? account_all_orders($pdo, $userId) : [];
$flashes = account_take_flashes();
$hasOrderDetailPage = file_exists(__DIR__ . '/../order_detail.php');

$baseHref = '../';
$assetBase = '../';
$pageTitle = 'Đơn hàng của tôi · AEFOOD';
$additionalStyles = [$assetBase . 'assets/css/account.css'];
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="account-wrapper container py-4 text-light">
  <div class="row justify-content-center">
    <div class="col-xl-10">
      <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flash['type'] ?? 'info', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> alert-dismissible fade show" role="alert">
          <?php echo htmlspecialchars($flash['message'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endforeach; ?>

      <?php if ($isAdmin): ?>
        <div class="alert alert-warning">
          Bạn đang đăng nhập bằng tài khoản quản trị.
        </div>
      <?php endif; ?>

      <div class="account-card">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h1 class="h5 mb-1">Đơn hàng của tôi</h1>
            <p class="text-muted small mb-0">Theo dõi trạng thái và lịch sử đặt món.</p>
          </div>
          <a class="btn btn-outline-light btn-sm" href="profile.php"><i class="bi bi-person-circle me-1"></i> Hồ sơ của tôi</a>
        </div>

        <?php if (!$ordersSupported): ?>
          <div class="alert alert-warning mb-0">
            Chức năng theo dõi đơn hàng cần cập nhật cấu trúc cơ sở dữ liệu (thiếu cột <code>user_id</code> trong bảng <code>orders</code>).
          </div>
        <?php elseif ($orders): ?>
          <div class="table-responsive">
            <table class="table table-dark table-borderless align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">Mã đơn</th>
                  <th scope="col">Ngày đặt</th>
                  <th scope="col">Thanh toán</th>
                  <th scope="col">Tổng tiền</th>
                  <th scope="col">Trạng thái</th>
                  <?php if ($hasOrderDetailPage): ?>
                    <th scope="col" class="text-end">Chi tiết</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $order): ?>
                  <tr>
                    <td>#<?php echo (int)$order['id']; ?></td>
                    <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($order['created_at'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($order['payment_method'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars(number_format((float)$order['total_price'], 0, '.', ','), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> ₫</td>
                    <td>
                      <span class="badge <?php echo account_status_badge_class($order['status']); ?>">
                        <?php echo htmlspecialchars(account_status_label($order['status']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
                      </span>
                      <?php if ($order['status'] === 'pending'): ?>
                        <form method="post" class="mt-2">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Bạn có chắc muốn hủy đơn này?');">
                            Hủy đơn
                          </button>
                        </form>
                      <?php endif; ?>
                    </td>
                    <?php if ($hasOrderDetailPage): ?>
                      <td class="text-end">
                        <a class="btn btn-sm btn-warning" href="<?php echo htmlspecialchars($baseHref . 'order_detail.php?id=' . (int)$order['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                          Xem chi tiết
                        </a>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-center py-4">
            <p class="text-muted mb-3">Bạn chưa có đơn hàng nào.</p>
            <a class="btn btn-warning" href="<?php echo htmlspecialchars($baseHref . 'menu.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Đặt món ngay</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
