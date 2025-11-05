<?php
// === FILE: admin/reset_password.php ===

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/password_reset.php';

auth_start_session();

$adminTable = auth_admin_table($pdo);
$hasAdminTable = auth_table_exists($pdo, $adminTable);

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$errors = [];
$resetRow = null;

if ($token !== '') {
    $resetRow = password_reset_lookup($pdo, $token, 'admin');
    if ($resetRow && !$hasAdminTable) {
        $resetRow = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Phiên của bạn đã hết hạn, vui lòng tải lại trang.';
    } elseif (!$resetRow) {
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

        if (!$errors) {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE {$adminTable} SET password_hash = ? WHERE id = ? LIMIT 1");
                $stmt->execute([$hash, (int)$resetRow['user_id']]);

                password_reset_mark_used($pdo, (int)$resetRow['id']);

                $_SESSION['admin_login_notice'] = 'Mật khẩu quản trị đã được cập nhật. Vui lòng đăng nhập với mật khẩu mới.';
                header('Location: login.php');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Không thể cập nhật mật khẩu. Vui lòng thử lại sau.';
            }
        }
    }
}

function admin_rp_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đặt lại mật khẩu quản trị · AEFOOD</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin-body" style="align-items:center;justify-content:center;">
    <div class="card-panel" style="max-width:440px;width:100%;position:relative;">
        <div class="admin-brand" style="margin-bottom:20px;">
            <div class="admin-brand-icon">FF</div>
            <div>
                <h1 style="margin:0;font-size:1.4rem;">AeFood Admin</h1>
                <small class="note-muted">Đặt lại mật khẩu</small>
            </div>
        </div>

        <?php if (!$resetRow): ?>
            <div class="alert alert-danger py-2 mb-3">
                Liên kết đặt lại đã hết hạn hoặc không hợp lệ. Vui lòng <a class="text-decoration-none" href="forgot_password.php">gửi yêu cầu mới</a>.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2 mb-3">
                <ul style="margin:0;padding-left:18px;">
                    <?php foreach ($errors as $msg): ?>
                        <li><?php echo admin_rp_e($msg); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($resetRow): ?>
            <form method="post" class="admin-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="token" value="<?php echo admin_rp_e($token); ?>">
                <div>
                    <label for="password">Mật khẩu mới</label>
                    <input type="password" id="password" name="password" placeholder="Tối thiểu 8 ký tự" required minlength="8">
                </div>
                <div>
                    <label for="password_confirm">Nhập lại mật khẩu</label>
                    <input type="password" id="password_confirm" name="password_confirm" placeholder="Nhập lại mật khẩu" required minlength="8">
                </div>
                <button type="submit" class="btn-primary w-100 text-center">Cập nhật mật khẩu</button>
            </form>
        <?php endif; ?>

        <p class="note-muted mt-3 mb-0 text-center">
            <a href="login.php" class="text-decoration-none">Quay lại đăng nhập</a>
        </p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
