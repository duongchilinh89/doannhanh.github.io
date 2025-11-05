<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/account.php';

$sessionUser = account_require_login('../login.php');
$userId = (int)$sessionUser['id'];
$isAdmin = isset($sessionUser['role']) && $sessionUser['role'] === 'admin';

$userRow = account_fetch_user($pdo, $userId);
$customerSupported = account_customers_supported($pdo);
$customer = account_fetch_customer($pdo, $userId);
$flashes = account_take_flashes();
$recentOrders = account_recent_orders($pdo, $userId, 5);
$ordersSupported = account_orders_has_user($pdo);

$fullName = $customer['full_name'] ?? ($userRow['name'] ?? $sessionUser['name']);
$email = $userRow['email'] ?? $sessionUser['email'];
$phone = $customer['phone'] ?? '';
$address = $customer['address'] ?? '';
$avatarPath = $customer['avatar'] ?? '';
$initial = '?';
if ($fullName !== '') {
    if (function_exists('mb_substr')) {
        $initial = mb_strtoupper(mb_substr($fullName, 0, 1, 'UTF-8'), 'UTF-8');
    } else {
        $initial = strtoupper(substr($fullName, 0, 1));
    }
}

$baseHref = '../';
$assetBase = '../';
$pageTitle = 'Hồ sơ của tôi · AEFOOD';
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

      <?php if (!$customerSupported): ?>
        <div class="alert alert-warning">
          Bảng <code>customers</code> chưa sẵn sàng trong cơ sở dữ liệu, vì vậy chỉ hiển thị được thông tin cơ bản. Hãy chạy script SQL mới để bật đầy đủ hồ sơ khách hàng.
        </div>
      <?php endif; ?>

      <div class="row g-4">
        <div class="col-lg-4">
          <div class="account-card text-center h-100">
            <div class="avatar-frame mx-auto mb-3">
              <?php if ($avatarPath): ?>
                <img src="<?php echo htmlspecialchars($assetBase . $avatarPath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="Avatar" class="avatar-img">
              <?php else: ?>
                <div class="avatar-placeholder">
                  <span><?php echo htmlspecialchars($initial, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                </div>
              <?php endif; ?>
            </div>
            <h1 class="h5 mb-1"><?php echo htmlspecialchars($fullName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h1>
            <p class="text-muted small mb-3"><?php echo htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
            <div class="d-grid gap-2">
              <a class="btn btn-warning" href="edit.php">Chỉnh sửa thông tin</a>
              <a class="btn btn-outline-light" href="change_password.php">Đổi mật khẩu</a>
              <a class="btn btn-outline-danger" href="delete.php">Xóa tài khoản</a>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="account-card h-100">
            <h2 class="h5 mb-3">Thông tin cá nhân</h2>
            <dl class="row mb-0">
              <dt class="col-sm-4">Họ tên</dt>
              <dd class="col-sm-8"><?php echo htmlspecialchars($fullName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></dd>

              <dt class="col-sm-4">Email</dt>
              <dd class="col-sm-8"><?php echo htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></dd>

              <dt class="col-sm-4">Số điện thoại</dt>
              <dd class="col-sm-8"><?php echo $phone ? htmlspecialchars($phone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '<span class="text-muted">Chưa cập nhật</span>'; ?></dd>

              <dt class="col-sm-4">Địa chỉ</dt>
              <dd class="col-sm-8"><?php echo $address ? nl2br(htmlspecialchars($address, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) : '<span class="text-muted">Chưa cập nhật</span>'; ?></dd>
            </dl>
          </div>
        </div>
      </div>

      <div class="account-card mt-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <h2 class="h5 mb-0">Đơn hàng gần đây</h2>
          <a class="btn btn-sm btn-warning" href="orders.php">Xem tất cả</a>
        </div>

        <?php if (!$ordersSupported): ?>
          <p class="text-muted mb-0">Chức năng đơn hàng cần cập nhật cấu trúc cơ sở dữ liệu (thiếu cột <code>user_id</code> trong bảng <code>orders</code>).</p>
        <?php elseif ($recentOrders): ?>
          <div class="table-responsive">
            <table class="table table-dark table-borderless align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">#</th>
                  <th scope="col">Ngày đặt</th>
                  <th scope="col">Tổng tiền</th>
                  <th scope="col">Trạng thái</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentOrders as $order): ?>
                  <tr>
                    <td>#<?php echo (int)$order['id']; ?></td>
                    <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($order['created_at'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars(number_format((float)$order['total_price'], 0, '.', ','), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> ₫</td>
                    <td>
                      <span class="badge <?php echo account_status_badge_class($order['status']); ?>">
                        <?php echo htmlspecialchars(account_status_label($order['status']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="text-muted mb-0">Bạn chưa có đơn hàng nào.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
