<?php
// === FILE: admin/login.php ===
// Trang đăng nhập admin với CSRF + password hash.
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

auth_start_session();

if (isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? null) === 'admin') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$notice = $_SESSION['admin_login_notice'] ?? null;
unset($_SESSION['admin_login_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Phiên đăng nhập hết hạn, vui lòng tải lại trang.';
    } else {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '';
        $password = (string)($_POST['password'] ?? '');
        if (!$email || !$password) {
            $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
        } else {
            if (login_admin($pdo, $email, $password)) {
                header('Location: dashboard.php');
                exit;
            }
            $error = 'Email hoặc mật khẩu không đúng.';
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FastFood Admin · Đăng nhập</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin-body" style="align-items:center;justify-content:center;">
    <div class="card-panel" style="max-width:420px;width:100%;position:relative;">
        <div class="admin-brand" style="margin-bottom:20px;">
            <div class="admin-brand-icon">FF</div>
            <div>
                <h1 style="margin:0;font-size:1.4rem;">AeFood Admin</h1>
                <small class="note-muted">Đăng nhập để quản trị cửa hàng</small>
            </div>
        </div>
        <?php if ($notice): ?>
            <div class="alert alert-success py-2 mb-3"><?php echo htmlspecialchars($notice); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2 mb-3"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post" class="admin-form">
            <?php echo csrf_field(); ?>
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="admin@example.com" required autofocus>
            </div>
            <div>
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <div class="text-end" style="margin:-6px 0 12px 0;">
                <a href="forgot_password.php" class="note-muted text-decoration-none" style="font-size:0.9rem;">Quên mật khẩu?</a>
            </div>
            <button type="submit" class="btn-primary w-100 text-center">Đăng nhập</button>
        </form>
        <p class="note-muted mt-3 mb-0 text-center">Luôn đăng xuất sau khi sử dụng để bảo mật tài khoản.</p>
        <p class="note-muted mt-2 mb-0 text-center">
            Chưa có tài khoản? <a href="register.php" class="text-decoration-none">Đăng ký quản trị</a>.
        </p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
