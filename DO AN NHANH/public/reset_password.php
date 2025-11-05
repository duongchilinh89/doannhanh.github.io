<?php
/* === FILE: /public/reset_password.php === */

require_once __DIR__ . '/../includes/auth.php';
auth_start_session();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/password_reset.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$errors = [];
$completed = false;
$resetRow = null;

if ($token !== '') {
    $resetRow = password_reset_lookup($pdo, $token, 'user');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$resetRow) {
        $errors[] = 'Liên kết đặt lại không còn hiệu lực. Vui lòng yêu cầu liên kết mới.';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');

        if (strlen($password) < 8) {
            $errors[] = 'Mật khẩu cần tối thiểu 8 ký tự.';
        }
        if (!hash_equals($password, $confirm)) {
            $errors[] = 'Xác nhận mật khẩu không khớp.';
        }

        if (empty($errors)) {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
                $stmt->execute([$hash, (int)$resetRow['user_id']]);

                password_reset_mark_used($pdo, (int)$resetRow['id']);

                $_SESSION['login_notice'] = [
                    'type' => 'success',
                    'message' => 'Mật khẩu đã được cập nhật. Vui lòng đăng nhập bằng mật khẩu mới.',
                ];

                header('Location: login.php');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Không thể cập nhật mật khẩu. Vui lòng thử lại sau.';
            }
        }
    }
}

function rp_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đặt lại mật khẩu · AEFOOD</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root{--brand-yellow:#ffc107;--bg:#0a0a0a;--panel:#0e1013;--muted:#9aa0a6}
    body{font-family:'Montserrat',system-ui,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:var(--bg);color:#fff}
    .auth-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;background:
      radial-gradient(1200px 600px at 85% 40%, rgba(255,193,7,.18), transparent 60%),
      linear-gradient(120deg,#0b0d10 0,#0f1216 60%,#12161a 100%)}
    .card-auth{background:var(--panel);border:1px solid #2a2f36;border-radius:1rem;box-shadow:0 20px 40px rgba(0,0,0,.35)}
    .logo-mark{width:40px;height:40px;border-radius:10px;object-fit:cover;flex-shrink:0}
    .title-strong{color:#fff;font-weight:800;text-shadow:0 0 0.5px rgba(255,193,7,.8),0 0 12px rgba(255,193,7,.2)}
    label{color:#fff;font-weight:600}
    .form-control{background:#0f1116;color:#fff;border-color:#444}
    .form-control:focus{border-color:#555;box-shadow:none}
    ::placeholder{color:#cbd0d6!important;opacity:1}
    a.link-warning{color:var(--brand-yellow)!important}
    a.link-warning:hover{text-decoration:underline}
    .text-muted{color:#e8eaed!important}
  </style>
</head>
<body>
  <div class="container auth-wrap py-4">
    <div class="row w-100 justify-content-center g-0">
      <div class="col-11 col-sm-9 col-md-7 col-lg-5 col-xl-4">
        <div class="card card-auth">
          <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-center mb-3">
              <img class="logo-mark me-2" src="assets/images/logo-aefood.svg" alt="AEFOOD logo">
              <h1 class="h4 m-0 title-strong">Đặt lại mật khẩu</h1>
            </div>
            <p class="text-muted small mb-4">Nhập mật khẩu mới để hoàn tất quá trình đặt lại.</p>

            <?php if (!$resetRow): ?>
              <div class="alert alert-danger" role="alert">
                Liên kết đặt lại đã hết hạn hoặc không hợp lệ. Vui lòng <a class="link-warning text-decoration-none" href="forgot_password.php">yêu cầu liên kết mới</a>.
              </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $err): ?>
                  <div>- <?= rp_e($err) ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if ($resetRow): ?>
              <form method="post" novalidate>
                <input type="hidden" name="token" value="<?= rp_e($token) ?>">
                <div class="mb-3">
                  <label for="password" class="form-label">Mật khẩu mới</label>
                  <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required minlength="8">
                  <div class="form-text text-muted">Tối thiểu 8 ký tự, nên bao gồm cả chữ và số.</div>
                </div>
                <div class="mb-3">
                  <label for="password_confirm" class="form-label">Xác nhận mật khẩu</label>
                  <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="Nhập lại mật khẩu" required minlength="8">
                </div>
                <button type="submit" class="btn btn-warning w-100">Cập nhật mật khẩu</button>
              </form>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mt-3">
              <a href="login.php" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Quay lại đăng nhập</a>
              <a href="index.php" class="small text-muted text-decoration-none">Trang chủ</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
