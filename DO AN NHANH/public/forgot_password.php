<?php
/* === FILE: /public/forgot_password.php === */

require_once __DIR__ . '/../includes/auth.php';
auth_start_session();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/account.php';
require_once __DIR__ . '/../includes/password_reset.php';

$errors = [];
$email = trim($_POST['email'] ?? $_SESSION['password_reset_last_email'] ?? '');
$statusMessage = $_SESSION['password_reset_notice'] ?? null;
$debugLink = $_SESSION['password_reset_preview'] ?? null;

unset($_SESSION['password_reset_notice'], $_SESSION['password_reset_preview'], $_SESSION['password_reset_last_email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $token = password_reset_issue($pdo, 'user', (int)$user['id'], $user['email']);
                $_SESSION['password_reset_preview'] = 'reset_password.php?token=' . urlencode($token);
            }

            $_SESSION['password_reset_notice'] = 'Nếu email hợp lệ trong hệ thống, chúng tôi đã gửi liên kết đặt lại mật khẩu. Vui lòng kiểm tra hộp thư của bạn.';
            $_SESSION['password_reset_last_email'] = $email;
        } catch (Throwable $e) {
            $errors[] = 'Có lỗi xảy ra. Vui lòng thử lại sau.';
        }
    }

    if (empty($errors)) {
        header('Location: forgot_password.php');
        exit;
    }
    $statusMessage = null; // chỉ hiển thị lỗi khi có lỗi.
}

function fp_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Quên mật khẩu · AEFOOD</title>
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
              <h1 class="h4 m-0 title-strong">Quên mật khẩu</h1>
            </div>
            <p class="text-muted small mb-4">Nhập email đăng ký để nhận liên kết đặt lại mật khẩu.</p>

            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $err): ?>
                  <div>- <?= fp_e($err) ?></div>
                <?php endforeach; ?>
              </div>
            <?php elseif ($statusMessage): ?>
              <div class="alert alert-success" role="alert">
                <?= fp_e($statusMessage) ?>
              </div>
            <?php endif; ?>

            <?php if ($debugLink): ?>
              <div class="alert alert-warning small" role="alert">
                <strong>Liên kết đặt lại (chỉ hiển thị khi chạy thử):</strong><br>
                <a class="link-warning text-decoration-none" href="<?= fp_e($debugLink) ?>"><?= fp_e($debugLink) ?></a>
              </div>
            <?php endif; ?>

            <form method="post" novalidate>
              <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required value="<?= fp_e($email) ?>">
              </div>
              <button type="submit" class="btn btn-warning w-100">Gửi liên kết đặt lại</button>
            </form>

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
