<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/account.php';

$sessionUser = account_require_login('../login.php');
$userId = (int)$sessionUser['id'];
$isAdmin = isset($sessionUser['role']) && $sessionUser['role'] === 'admin';

$userRow = account_fetch_user($pdo, $userId);
$customerSupported = account_customers_supported($pdo);
$customer = account_fetch_customer($pdo, $userId);

$fullName = $customer['full_name'] ?? ($userRow['name'] ?? $sessionUser['name']);
$phone = $customer['phone'] ?? '';
$address = $customer['address'] ?? '';
$avatarPath = $customer['avatar'] ?? '';

$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $removeAvatar = !empty($_POST['remove_avatar']);
    $newAvatarPath = $avatarPath;

    if ($fullName === '') {
        $errors[] = 'Họ tên không được để trống.';
    }

    if ($phone !== '' && !preg_match('/^[0-9+\-\s().]{9,20}$/', $phone)) {
        $errors[] = 'Số điện thoại không hợp lệ.';
    }

    if ($removeAvatar && $avatarPath) {
        $fileOnDisk = realpath(__DIR__ . '/../' . $avatarPath);
        if ($fileOnDisk && str_contains($avatarPath, 'uploads/avatars/')) {
            @unlink($fileOnDisk);
        }
        $newAvatarPath = '';
    }

    if (!empty($_FILES['avatar']['name'])) {
        $file = $_FILES['avatar'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Tải ảnh đại diện thất bại. Vui lòng thử lại.';
        } else {
            $maxSize = 2 * 1024 * 1024;
            if ($file['size'] > $maxSize) {
                $errors[] = 'Ảnh đại diện không được vượt quá 2MB.';
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $errors[] = 'Định dạng ảnh không hợp lệ. Chỉ hỗ trợ JPG, PNG, GIF hoặc WEBP.';
            }

            if (!$errors) {
                $uploadDir = __DIR__ . '/../uploads/avatars';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                $destPath = $uploadDir . '/' . $fileName;
                if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                    $errors[] = 'Không thể lưu ảnh đại diện. Vui lòng thử lại.';
                } else {
                    if ($avatarPath && str_contains($avatarPath, 'uploads/avatars/')) {
                        $oldAbsolute = realpath(__DIR__ . '/../' . $avatarPath);
                        if ($oldAbsolute && is_file($oldAbsolute)) {
                            @unlink($oldAbsolute);
                        }
                    }
                    $newAvatarPath = 'uploads/avatars/' . $fileName;
                }
            }
        }
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE users SET name = :name WHERE id = :id');
            $stmt->execute([
                ':name' => $fullName,
                ':id' => $userId,
            ]);

            if ($customerSupported) {
                account_save_customer($pdo, $userId, [
                    'full_name' => $fullName,
                    'phone' => $phone !== '' ? $phone : null,
                    'address' => $address !== '' ? $address : null,
                    'avatar' => $newAvatarPath !== '' ? $newAvatarPath : null,
                ]);
            }

            $pdo->commit();

            $avatarPath = $newAvatarPath;
            account_refresh_session($pdo, $userId);
            $sessionUser = $_SESSION['user'];
            $isAdmin = isset($sessionUser['role']) && $sessionUser['role'] === 'admin';
            $userRow = account_fetch_user($pdo, $userId);
            $customer = account_fetch_customer($pdo, $userId);
            $successMessage = 'Cập nhật thành công.';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Không thể cập nhật thông tin. Vui lòng thử lại.';
        }
    }
}

$baseHref = '../';
$assetBase = '../';
$pageTitle = 'Chỉnh sửa hồ sơ · AEFOOD';
$additionalStyles = [$assetBase . 'assets/css/account.css'];
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="account-wrapper container py-4 text-light">
  <div class="row justify-content-center">
    <div class="col-xl-8">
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

      <?php if (!$customerSupported): ?>
        <div class="alert alert-warning">
          Bảng <code>customers</code> chưa có trong cơ sở dữ liệu, nên chỉ cập nhật được tên hiển thị. Vui lòng chạy script SQL mới để lưu thêm số điện thoại, địa chỉ và avatar.
        </div>
      <?php endif; ?>

      <div class="account-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div>
            <h1 class="h5 mb-1">Chỉnh sửa thông tin cá nhân</h1>
            <p class="text-muted small mb-0">Cập nhật tên, liên hệ và ảnh đại diện.</p>
          </div>
          <a class="btn btn-outline-light btn-sm" href="profile.php"><i class="bi bi-arrow-left me-1"></i> Hồ sơ</a>
        </div>

        <form method="post" enctype="multipart/form-data" class="account-form">
          <div class="mb-3">
            <label class="form-label" for="full_name">Họ tên</label>
            <input type="text" class="form-control" id="full_name" name="full_name" required value="<?php echo htmlspecialchars($fullName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="phone">Số điện thoại</label>
              <input type="text" class="form-control" id="phone" name="phone" placeholder="09xx..." value="<?php echo htmlspecialchars($phone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="address">Địa chỉ</label>
              <input type="text" class="form-control" id="address" name="address" placeholder="Số nhà, đường, phường..." value="<?php echo htmlspecialchars($address, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
            </div>
          </div>

          <div class="mt-3">
            <label class="form-label" for="avatar">Ảnh đại diện</label>
            <input type="file" class="form-control" id="avatar" name="avatar" accept="image/*">
            <div class="form-text text-muted">Dung lượng tối đa 2MB. Định dạng JPG, PNG, GIF hoặc WEBP.</div>
            <?php if ($avatarPath): ?>
              <div class="mt-3 d-flex align-items-center gap-3 flex-wrap">
                <img src="<?php echo htmlspecialchars($assetBase . $avatarPath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="Avatar hiện tại" class="avatar-thumbnail">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" value="1" id="remove_avatar" name="remove_avatar">
                  <label class="form-check-label" for="remove_avatar">Xóa ảnh hiện tại</label>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <div class="mt-4 d-flex gap-2 flex-wrap">
            <button type="submit" class="btn btn-warning">Lưu thay đổi</button>
            <a class="btn btn-outline-light" href="profile.php">Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
