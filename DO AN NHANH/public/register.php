<?php
/* === FILE: /public/register.php === */

// Standalone (ra riêng) register page with AEFOOD dark + yellow theme.
// No global header/footer includes; minimal, clear typography.

session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

$errors = [];
$name = '';
$email = '';

function getRegistrationSchemaHints(PDO $pdo): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $cache = [
        'users_has_role_id' => false,
        'customers_exists' => false,
        'customer_role_id' => null,
    ];

    try {
        $colStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'role_id'");
        $cache['users_has_role_id'] = (bool)$colStmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $cache['users_has_role_id'] = false;
    }

    if ($cache['users_has_role_id']) {
        try {
            $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE slug = :slug LIMIT 1");
            $roleStmt->execute([':slug' => 'customer']);
            $roleId = $roleStmt->fetchColumn();
            if ($roleId !== false) {
                $cache['customer_role_id'] = (int)$roleId;
            }
        } catch (PDOException $e) {
            $cache['customer_role_id'] = null;
        }
    }

    try {
        $tableStmt = $pdo->query("SHOW TABLES LIKE 'customers'");
        $cache['customers_exists'] = (bool)$tableStmt->fetch(PDO::FETCH_NUM);
    } catch (PDOException $e) {
        $cache['customers_exists'] = false;
    }

    return $cache;
}

function redirectRelative(string $target): void
{
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($base === '.' || $base === '') {
        $base = '';
    } elseif ($base !== '/') {
        $base = rtrim($base, '/');
    }
    $path = ($base === '' ? '' : $base) . '/' . ltrim($target, '/');
    header('Location: ' . $path);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $schemaHints = null;
    $name  = trim($_POST['name'] ?? '');
    $email = mb_strtolower(trim($_POST['email'] ?? ''), 'UTF-8');
    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');

    if ($name === '') {
        $errors[] = 'Vui lòng nhập họ và tên.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }
    if (mb_strlen($pass) < 6) {
        $errors[] = 'Mật khẩu phải từ 6 ký tự trở lên.';
    }
    if ($pass !== $pass2) {
        $errors[] = 'Xác nhận mật khẩu không khớp.';
    }

    if (!$errors) {
        $schemaHints = getRegistrationSchemaHints($pdo);
        if ($schemaHints['users_has_role_id'] && !$schemaHints['customer_role_id']) {
            $errors[] = 'Không tìm thấy quyền khách hàng trong bảng roles. Vui lòng kiểm tra cấu hình dữ liệu.';
        }
    }

    if (!$errors) {
        try {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $chk->bindValue(':email', $email, PDO::PARAM_STR);
            $chk->execute();

            if ($chk->fetch()) {
                $errors[] = 'Email đã được đăng ký. Vui lòng sử dụng email khác.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);

                if ($schemaHints && $schemaHints['users_has_role_id']) {
                    $ins = $pdo->prepare('
                        INSERT INTO users (role_id, role, name, email, password_hash, created_at)
                        VALUES (:role_id, "customer", :name, :email, :hash, NOW())
                    ');
                    $ins->execute([
                        ':role_id' => $schemaHints['customer_role_id'],
                        ':name'    => $name,
                        ':email'   => $email,
                        ':hash'    => $hash,
                    ]);
                } else {
                    $ins = $pdo->prepare('
                        INSERT INTO users (name, email, password_hash, role, created_at)
                        VALUES (:name, :email, :hash, "customer", NOW())
                    ');
                    $ins->execute([
                        ':name'  => $name,
                        ':email' => $email,
                        ':hash'  => $hash,
                    ]);
                }

                $userId = (int)$pdo->lastInsertId();

                if ($schemaHints && $schemaHints['customers_exists']) {
                    $insCus = $pdo->prepare('INSERT INTO customers (user_id, full_name) VALUES (:uid, :full)');
                    $insCus->execute([
                        ':uid'  => $userId,
                        ':full' => $name,
                    ]);
                }

                $fetchUser = $pdo->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = :id LIMIT 1');
                $fetchUser->execute([':id' => $userId]);
                $userRow = $fetchUser->fetch(PDO::FETCH_ASSOC) ?: [
                    'id' => $userId,
                    'name' => $name,
                    'email' => $email,
                    'role' => 'customer',
                    'created_at' => null,
                ];

                session_regenerate_id(true);
                $_SESSION['user'] = buildUserSession($userRow);

                redirectRelative('index.php');
            }
        } catch (PDOException $e) {
            $errorInfo = $e->errorInfo;
            $mysqlCode = isset($errorInfo[1]) ? (int)$errorInfo[1] : null;
            if ($mysqlCode === 1062) {
                $errors[] = 'Email đã tồn tại. Vui lòng sử dụng email khác.';
            } else {
                $errors[] = 'Lỗi hệ thống: ' . $e->getMessage();
            }
        }
    }
}

function e_out(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng ký · AEFOOD</title>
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
              <h1 class="h4 m-0 title-strong">Đăng ký AEFOOD</h1>
            </div>
            <p class="text-muted small mb-4">Tạo tài khoản để đặt món nhanh hơn và nhận ưu đãi.</p>

            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger">
                <?php foreach ($errors as $er): ?>
                  <div><?= htmlspecialchars($er, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form method="post" id="registerForm" novalidate>
              <div class="mb-3">
                <label for="name" class="form-label">Họ và tên</label>
                <input type="text" class="form-control" id="name" name="name" required value="<?= e_out($name) ?>" placeholder="Nguyễn Văn A">
                <div class="invalid-feedback">Vui lòng nhập họ tên.</div>
              </div>
              <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" required value="<?= e_out($email) ?>" placeholder="name@example.com">
                <div class="invalid-feedback">Vui lòng nhập email hợp lệ.</div>
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Mật khẩu</label>
                <input type="password" class="form-control" id="password" name="password" required minlength="6" placeholder="Tối thiểu 6 ký tự">
                <div class="invalid-feedback">Mật khẩu tối thiểu 6 ký tự.</div>
              </div>
              <div class="mb-3">
                <label for="password_confirm" class="form-label">Xác nhận mật khẩu</label>
                <input type="password" class="form-control" id="password_confirm" name="password_confirm" required placeholder="Nhập lại mật khẩu">
                <div class="invalid-feedback">Mật khẩu xác nhận chưa đúng.</div>
              </div>
              <button type="submit" class="btn btn-warning w-100">Tạo tài khoản</button>
            </form>

            <div class="d-flex justify-content-between align-items-center mt-3">
              <small class="text-muted">Đã có tài khoản? <a class="link-warning text-decoration-none" href="login.php">Đăng nhập</a></small>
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
    const form = document.getElementById('registerForm');
    form.addEventListener('submit', function (event) {
      const pass = document.getElementById('password');
      const confirm = document.getElementById('password_confirm');
      if (pass.value.length < 6) { pass.setCustomValidity('Mật khẩu tối thiểu 6 ký tự.'); } else { pass.setCustomValidity(''); }
      if (confirm.value !== pass.value) { confirm.setCustomValidity('Mật khẩu xác nhận không khớp.'); } else { confirm.setCustomValidity(''); }
      if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); }
      form.classList.add('was-validated');
    });
  })();
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
