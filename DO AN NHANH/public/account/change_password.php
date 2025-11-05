<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/account.php';

$sessionUser = account_require_login('../login.php');
$userId = (int)$sessionUser['id'];
$isAdmin = isset($sessionUser['role']) && $sessionUser['role'] === 'admin';

$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($currentPassword === '') {
        $errors[] = 'Vui lòng nhập mật khẩu hiện tại.';
    }
    if (strlen($newPassword) < 6) {
        $errors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    }
    if ($newPassword !== $confirmPassword) {
        $errors[] = 'Xác nhận mật khẩu không khớp.';
    }

    if (!$errors) {
        $userRow = account_fetch_user($pdo, $userId);
        if (!$userRow || empty($userRow['password_hash'])) {
            $errors[] = 'Không tìm thấy tài khoản.';
        } elseif (!password_verify($currentPassword, $userRow['password_hash'])) {
            $errors[] = 'Mật khẩu hiện tại không đúng.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $stmt->execute([
                ':hash' => $newHash,
                ':id' => $userId,
            ]);
            $successMessage = 'Đổi mật khẩu thành công.';
        }
    }
}

$baseHref = '../';
$assetBase = '../';
$pageTitle = 'Đổi mật khẩu · AEFOOD';
$additionalStyles = [$assetBase . 'assets/css/account.css'];
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="account-wrapper container py-4 text-light">
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <?php if ($successMessage): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <?php echo htmlspecialchars($successMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endforeach; ?>

      <?php if ($isAdmin): ?>
        <div class="alert alert-warning">
          Bạn đang đăng nhập bằng tài khoản quản trị.
        </div>
      <?php endif; ?>

      <div class="account-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div>
            <h1 class="h5 mb-1">Đổi mật khẩu</h1>
            <p class="text-muted small mb-0">Đảm bảo mật khẩu mạnh và dễ nhớ với bạn.</p>
          </div>
          <a class="btn btn-outline-light btn-sm" href="profile.php"><i class="bi bi-arrow-left me-1"></i> Hồ sơ</a>
        </div>

        <form method="post" class="account-form">
          <div class="mb-3">
            <label class="form-label" for="current_password">Mật khẩu hiện tại</label>
            <input type="password" class="form-control" id="current_password" name="current_password" required>
          </div>

          <div class="mb-3">
            <label class="form-label" for="new_password">Mật khẩu mới</label>
            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
          </div>

          <div class="mb-3">
            <label class="form-label" for="confirm_password">Xác nhận mật khẩu mới</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
          </div>

          <div class="mt-4 d-grid gap-2">
            <button type="submit" class="btn btn-warning">Cập nhật mật khẩu</button>
            <a class="btn btn-outline-light" href="profile.php">Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
