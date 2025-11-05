<?php
// === FILE: admin/register.php ===
// Đăng ký tài khoản quản trị và tự động đăng nhập sau khi tạo thành công.
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

auth_start_session();

if (!function_exists('admin_column_exists')) {
    /**
     * Kiểm tra cột có tồn tại trong bảng hay không.
     */
    function admin_column_exists(PDO $pdo, string $table, string $column): bool {
        static $cache = [];
        $key = $table . '.' . $column;
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? LIMIT 1');
            $stmt->execute([$table, $column]);
            $cache[$key] = (bool)$stmt->fetchColumn();
        } catch (PDOException $e) {
            $cache[$key] = false;
        }
        return $cache[$key];
    }
}

if (isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? null) === 'admin') {
    header('Location: dashboard.php');
    exit;
}

$adminTable = auth_admin_table($pdo);
$hasAdminTable = auth_table_exists($pdo, $adminTable);

// Tự tạo bảng admins nếu chưa tồn tại (trong schema mới).
if (!$hasAdminTable && $adminTable === 'admins') {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                role_id INT NOT NULL,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(150) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                status ENUM('active','suspended') NOT NULL DEFAULT 'active',
                last_login DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_admins_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");
        $hasAdminTable = auth_table_exists($pdo, $adminTable);
    } catch (PDOException $e) {
        $hasAdminTable = false;
    }
}

$rolesTableExists = auth_table_exists($pdo, 'roles');
$adminHasRoleId = $hasAdminTable ? admin_column_exists($pdo, $adminTable, 'role_id') : false;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Phiên đăng ký hết hạn, vui lòng tải lại trang.';
    } elseif (!$hasAdminTable) {
        $errors[] = 'Không tìm thấy bảng quản trị viên. Vui lòng chạy lại script trong thư mục sql/.';
    } elseif (!$rolesTableExists) {
        $errors[] = 'Không tìm thấy bảng quyền (roles). Vui lòng chạy lại script trong thư mục sql/.';
    } elseif (!$adminHasRoleId) {
        $errors[] = 'Bảng quản trị viên thiếu cột role_id. Vui lòng cập nhật cấu trúc CSDL từ sql/food_db.sql.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '';
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');

        if ($name === '' || mb_strlen($name) < 2) {
            $errors[] = 'Vui lòng nhập họ tên (tối thiểu 2 ký tự).';
        }
        if (!$email) {
            $errors[] = 'Email không hợp lệ.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        }
        if (!hash_equals($password, $confirm)) {
            $errors[] = 'Mật khẩu xác nhận không khớp.';
        }

        if (!$errors) {
            try {
                $pdo->exec("
                    INSERT INTO roles (name, slug, description)
                    VALUES ('Quản trị viên', 'admin', 'Toàn quyền quản lý hệ thống')
                    ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description)
                ");
            } catch (PDOException $e) {
                error_log('ADMIN_ROLE_SEED_FAIL: ' . $e->getMessage());
                $errors[] = 'Không thể đảm bảo quyền admin tồn tại. Vui lòng kiểm tra bảng roles.';
            }
        }

        $adminRoleId = null;
        if (!$errors) {
            try {
                $stmt = $pdo->prepare('SELECT id FROM roles WHERE slug = :slug LIMIT 1');
                $stmt->execute([':slug' => 'admin']);
                $adminRoleId = $stmt->fetchColumn();
                if (!$adminRoleId) {
                    $stmt = $pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
                    $stmt->execute([':name' => 'admin']);
                    $adminRoleId = $stmt->fetchColumn();
                }
                $adminRoleId = $adminRoleId ? (int)$adminRoleId : null;
                if (!$adminRoleId) {
                    $errors[] = 'Không tìm thấy role "admin" trong bảng roles.';
                }
            } catch (PDOException $e) {
                error_log('ADMIN_ROLE_LOOKUP_FAIL: ' . $e->getMessage());
                $errors[] = 'Không thể lấy thông tin role admin. Vui lòng thử lại sau.';
            }
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$adminTable} WHERE email = :email");
                $stmt->execute([':email' => $email]);
                if ((int)$stmt->fetchColumn() > 0) {
                    $errors[] = 'Email đã tồn tại.';
                }
            } catch (PDOException $e) {
                error_log('ADMIN_EMAIL_CHECK_FAIL: ' . $e->getMessage());
                $errors[] = 'Không thể kiểm tra email. Vui lòng thử lại sau.';
            }
        }

        if (!$errors) {
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("
                    INSERT INTO {$adminTable} (role_id, name, email, password_hash)
                    VALUES (:role, :name, :email, :hash)
                ");
                $stmt->execute([
                    ':role' => $adminRoleId,
                    ':name' => $name,
                    ':email' => $email,
                    ':hash' => $hash,
                ]);
                // Đăng nhập ngay sau khi đăng ký thành công.
                if (login_admin($pdo, $email, $password)) {
                    header('Location: dashboard.php');
                    exit;
                }
                $errors[] = 'Đăng ký thành công nhưng không thể đăng nhập tự động. Vui lòng đăng nhập lại.';
            } catch (Throwable $e) {
                error_log('ADMIN_REGISTER_FAIL: ' . $e->getMessage());
                $message = $e->getMessage();
                $errorCode = ($e instanceof PDOException && isset($e->errorInfo[1])) ? (int)$e->errorInfo[1] : null;
                if ($errorCode === 1062 || strpos($message, '1062') !== false) {
                    $errors[] = 'Email đã tồn tại.';
                } elseif (stripos($message, 'foreign key') !== false) {
                    $errors[] = 'Vai trò không hợp lệ. Hãy tạo role "admin" trong bảng roles.';
                } else {
                    $errors[] = 'Có lỗi khi tạo tài khoản: ' . $message;
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FastFood Admin · Đăng ký</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin-body" style="align-items:center;justify-content:center;">
    <div class="card-panel" style="max-width:480px;width:100%;position:relative;">
        <div class="admin-brand" style="margin-bottom:20px;">
            <div class="admin-brand-icon">FF</div>
            <div>
                <h1 style="margin:0;font-size:1.4rem;">AeFood Admin</h1>
                <small class="note-muted">Tạo tài khoản quản trị mới</small>
            </div>
        </div>
        <?php if ($errors): ?>
            <div class="alert alert-danger py-2 mb-3">
                <ul style="margin:0;padding-left:18px;">
                    <?php foreach ($errors as $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="post" class="admin-form">
            <?php echo csrf_field(); ?>
            <div>
                <label for="name">Họ tên *</label>
                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
            </div>
            <div>
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div>
                <label for="password">Mật khẩu *</label>
                <input type="password" id="password" name="password" required placeholder="Tối thiểu 6 ký tự">
            </div>
            <div>
                <label for="password_confirm">Nhập lại mật khẩu *</label>
                <input type="password" id="password_confirm" name="password_confirm" required placeholder="Nhập lại mật khẩu">
            </div>
            <button type="submit" class="btn-primary w-100 text-center">Đăng ký và vào quản trị</button>
        </form>
        <p class="note-muted mt-3 mb-0 text-center">
            Đã có tài khoản? <a href="login.php" class="text-decoration-none">Đăng nhập tại đây</a>.
        </p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
