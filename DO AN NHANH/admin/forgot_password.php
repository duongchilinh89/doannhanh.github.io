<?php
// === FILE: admin/forgot_password.php ===

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/password_reset.php';

auth_start_session();

$adminTable = auth_admin_table($pdo);
$hasAdminTable = auth_table_exists($pdo, $adminTable);

$errors = [];
$email = trim($_POST['email'] ?? $_SESSION['admin_reset_last_email'] ?? '');
$statusMessage = $_SESSION['admin_reset_notice'] ?? null;
$debugLink = $_SESSION['admin_reset_preview'] ?? null;

unset($_SESSION['admin_reset_notice'], $_SESSION['admin_reset_preview'], $_SESSION['admin_reset_last_email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Phiên của bạn đã hết hạn, vui lòng tải lại trang.';
    } elseif (!$hasAdminTable) {
        $errors[] = 'Bảng quản trị chưa sẵn sàng. Vui lòng chạy lại script trong thư mục sql/.';
    } else {
        $email = trim($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT id, email FROM {$adminTable} WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($admin) {
                    $token = password_reset_issue($pdo, 'admin', (int)$admin['id'], $admin['email']);
                    $_SESSION['admin_reset_preview'] = 'reset_password.php?token=' . urlencode($token);
                }

                $_SESSION['admin_reset_notice'] = 'Nếu email tồn tại, chúng tôi đã gửi liên kết đặt lại mật khẩu quản trị.';
                $_SESSION['admin_reset_last_email'] = $email;
            } catch (Throwable $e) {
                $errors[] = 'Không thể xử lý yêu cầu. Vui lòng thử lại sau.';
            }
        }
    }

    if (empty($errors)) {
        header('Location: forgot_password.php');
        exit;
    }
    $statusMessage = null;
}

function admin_fp_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quên mật khẩu quản trị · AEFOOD</title>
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
                <small class="note-muted">Khôi phục mật khẩu quản trị</small>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2 mb-3">
                <ul style="margin:0;padding-left:18px;">
                    <?php foreach ($errors as $msg): ?>
                        <li><?php echo admin_fp_e($msg); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php elseif ($statusMessage): ?>
            <div class="alert alert-success py-2 mb-3">
                <?php echo admin_fp_e($statusMessage); ?>
            </div>
        <?php endif; ?>

        <?php if ($debugLink): ?>
            <div class="alert alert-warning py-2 mb-3 small">
                <strong>Liên kết đặt lại (chỉ dành cho môi trường thử nghiệm):</strong><br>
                <a class="text-decoration-none" href="<?php echo admin_fp_e($debugLink); ?>"><?php echo admin_fp_e($debugLink); ?></a>
            </div>
        <?php endif; ?>

        <form method="post" class="admin-form">
            <?php echo csrf_field(); ?>
            <div>
                <label for="email">Email quản trị</label>
                <input type="email" id="email" name="email" placeholder="admin@example.com" required value="<?php echo admin_fp_e($email); ?>">
            </div>
            <button type="submit" class="btn-primary w-100 text-center">Gửi liên kết đặt lại</button>
        </form>

        <p class="note-muted mt-3 mb-0 text-center">
            <a href="login.php" class="text-decoration-none">Quay lại đăng nhập</a>
        </p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
