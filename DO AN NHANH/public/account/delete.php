<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/account.php';

$sessionUser = account_require_login('../login.php');
$userId = (int)$sessionUser['id'];
$isAdmin = isset($sessionUser['role']) && $sessionUser['role'] === 'admin';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');

    if ($password === '') {
        $errors[] = 'Vui lòng nhập mật khẩu để xác nhận.';
    } else {
        $userRow = account_fetch_user($pdo, $userId);
        if (!$userRow || empty($userRow['password_hash'])) {
            $errors[] = 'Không tìm thấy tài khoản.';
        } elseif (!password_verify($password, $userRow['password_hash'])) {
            $errors[] = 'Mật khẩu không đúng.';
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id LIMIT 1');
                $stmt->execute([':id' => $userId]);
                $pdo->commit();

                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['login_notice'] = [
                    'type' => 'success',
                    'message' => 'Tài khoản của bạn đã được xóa thành công.',
                ];
                header('Location: ../login.php');
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Không thể xóa tài khoản lúc này. Vui lòng thử lại.';
            }
        }
    }
}

$baseHref = '../';
$assetBase = '../';
$pageTitle = 'Xóa tài khoản · AEFOOD';
$additionalStyles = [$assetBase . 'assets/css/account.css'];
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="account-wrapper container py-4 text-light">
  <div class="row justify-content-center">
    <div class="col-lg-6 col-xl-5">
      <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endforeach; ?>

      <?php if ($isAdmin): ?>
        <div class="alert alert-warning">
          Bạn đang đăng nhập bằng tài khoản quản trị. Hãy cẩn trọng khi xóa vì thao tác này không thể hoàn tác.
        </div>
      <?php endif; ?>

      <div class="account-card border border-danger-subtle">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div>
            <h1 class="h5 mb-1 text-danger">Xóa tài khoản</h1>
            <p class="text-muted small mb-0">Tài khoản và dữ liệu liên quan sẽ bị xóa vĩnh viễn.</p>
          </div>
          <a class="btn btn-outline-light btn-sm" href="profile.php"><i class="bi bi-arrow-left me-1"></i> Quay lại</a>
        </div>

        <div class="alert alert-warning">
          <strong>Lưu ý:</strong> Thao tác này sẽ xóa toàn bộ thông tin khách hàng và đơn hàng gắn với tài khoản của bạn. Hành động không thể hoàn tác.
        </div>

        <form method="post" class="account-form">
          <div class="mb-3">
            <label class="form-label" for="password">Nhập mật khẩu để xác nhận</label>
            <input type="password" class="form-control" id="password" name="password" required>
          </div>

          <div class="d-grid gap-2 mt-4">
            <button type="submit" class="btn btn-danger">Tôi hiểu và muốn xóa tài khoản</button>
            <a class="btn btn-outline-light" href="profile.php">Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
