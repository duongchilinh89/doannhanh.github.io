<?php
/* === FILE: /public/login.php === */

// Standalone (ra riêng) login page with AEFOOD dark + yellow theme.
// No global header/footer includes; minimal, clear typography.

session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php'; // expects $pdo (PDO)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account.php';

if (!function_exists('login_sanitize_redirect')) {
    function login_sanitize_redirect(?string $value): string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '';
        }
        if (strpos($value, '://') !== false) {
            return '';
        }
        if (strpos($value, "\n") !== false || strpos($value, "\r") !== false) {
            return '';
        }
        if (strlen($value) >= 2 && $value[0] === '/' && $value[1] === '/') {
            return '';
        }
        return $value;
    }
}

$redirectTo = login_sanitize_redirect($_POST['redirect'] ?? '');
if ($redirectTo === '') {
    $redirectTo = login_sanitize_redirect($_GET['redirect'] ?? '');
}

// Redirect if already logged in
if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
        exit;
    }
    $target = $redirectTo !== '' ? $redirectTo : 'index.php';
    header('Location: ' . $target);
    exit;
}

$errors = [];
$loginNotice = account_take_login_notice();
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }
    if ($password === '') {
        $errors[] = 'Vui lòng nhập mật khẩu.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, created_at FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = buildUserSession($user);
                if ($user['role'] === 'admin') {
                    header('Location: ../admin/dashboard.php');
                    exit;
                }
                $target = $redirectTo !== '' ? $redirectTo : 'index.php';
                header('Location: ' . $target);
                exit;
            } else {
                $errors[] = 'Email hoặc mật khẩu không đúng.';
            }
        } catch (Throwable $e) {
            $errors[] = 'Có lỗi xảy ra khi đăng nhập. Vui lòng thử lại sau.';
        }
    }
}

function e_out(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập · AEFOOD</title>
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
    /* Make muted text brighter on this page */
    .text-muted{color:#e8eaed!important}
    /* Strong heading with subtle gold glow */
    .title-strong{color:#fff;font-weight:800;text-shadow:0 0 0.5px rgba(255,193,7,.8),0 0 12px rgba(255,193,7,.2)}
    /* Labels and inputs */
    label{color:#fff;font-weight:600}
    .form-control{background:#0f1116;color:#fff;border-color:#444}
    .form-control:focus{border-color:#555;box-shadow:none}
    ::placeholder{color:#cbd0d6!important;opacity:1}
    .btn-warning{font-weight:700}
    a.link-warning{color:var(--brand-yellow)!important}
    a.link-warning:hover{text-decoration:underline}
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
              <h1 class="h4 m-0 title-strong">Đăng nhập AEFOOD</h1>
            </div>
            <p class="text-muted small mb-4">Nhập thông tin để tiếp tục hành trình ẩm thực của bạn.</p>

            <?php if ($loginNotice): ?>
              <div class="alert alert-<?php echo htmlspecialchars($loginNotice['type'] ?? 'info', ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($loginNotice['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $err): ?>
                  <div>- <?= e_out($err) ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form method="post" id="loginForm" novalidate>
              <input type="hidden" name="redirect" value="<?= e_out($redirectTo) ?>">
              <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" required placeholder="name@example.com" value="<?= e_out($email) ?>">
                <div class="invalid-feedback">Vui lòng nhập email hợp lệ.</div>
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Mật khẩu</label>
                <input type="password" class="form-control" id="password" name="password" required placeholder="Nhập mật khẩu">
                <div class="invalid-feedback">Vui lòng nhập mật khẩu.</div>
              </div>
              <div class="d-flex justify-content-end mb-3">
                <a class="small link-warning text-decoration-none" href="forgot_password.php">Quên mật khẩu?</a>
              </div>
              <button type="submit" class="btn btn-warning w-100">Đăng nhập</button>
            </form>

            <div class="d-flex justify-content-between align-items-center mt-3">
              <small class="text-muted">Chưa có tài khoản? <a class="link-warning text-decoration-none" href="register.php">Đăng ký ngay</a></small>
              <a href="index.php" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Trang chủ</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
  (function () {
    'use strict';
    const form = document.getElementById('loginForm');
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  })();
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
