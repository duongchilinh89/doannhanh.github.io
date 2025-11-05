<?php
// === FILE: admin/users.php ===
// Quản lý tài khoản admin và danh sách khách hàng.
require_once __DIR__ . '/includes/admin_init.php';

admin_require_auth();

$adminTable = auth_admin_table($pdo);
$hasAdminTable = auth_table_exists($pdo, $adminTable);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        admin_add_flash('Phiên làm việc hết hạn, vui lòng thử lại.', 'danger');
        header('Location: users.php');
        exit;
    }

    if (!$hasAdminTable) {
        admin_add_flash('Bảng quản trị viên chưa tồn tại. Vui lòng chạy script trong thư mục sql/ để khởi tạo.', 'danger');
        header('Location: users.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create_admin') {
        $name = trim($_POST['name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '';
        $password = (string)($_POST['password'] ?? '');

        if ($name === '' || !$email || strlen($password) < 6) {
            admin_add_flash('Thông tin chưa hợp lệ. Mật khẩu tối thiểu 6 ký tự.', 'danger');
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO {$adminTable} (name, email, password_hash, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$name, $email, $hash]);
                admin_add_flash('Đã tạo tài khoản admin mới.', 'success');
            } catch (PDOException $e) {
                admin_add_flash('Email đã được sử dụng. Vui lòng chọn email khác.', 'danger');
            }
        }
    } elseif ($action === 'reset_admin_password') {
        $id = (int)($_POST['id'] ?? 0);
        $password = (string)($_POST['password'] ?? '');
        if ($id > 0 && strlen($password) >= 6) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE {$adminTable} SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hash, $id]);
            admin_add_flash('Đã cập nhật mật khẩu admin.', 'success');
        } else {
            admin_add_flash('Mật khẩu mới tối thiểu 6 ký tự.', 'danger');
        }
    } elseif ($action === 'delete_admin') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM {$adminTable} WHERE id = ?");
            $stmt->execute([$id]);
            admin_add_flash('Đã xóa tài khoản admin.', 'warning');
        }
    } elseif ($action === 'delete_customer') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            admin_add_flash('Đã xóa khách hàng khỏi hệ thống.', 'warning');
        }
    }

    header('Location: users.php');
    exit;
}

$admins = [];
if ($hasAdminTable) {
    $adminsStmt = $pdo->query("SELECT id, name, email, created_at FROM {$adminTable} ORDER BY created_at DESC");
    if ($adminsStmt) {
        $admins = $adminsStmt->fetchAll();
    }
}
$customers = $pdo->query('SELECT id, name, email, created_at FROM users ORDER BY created_at DESC')->fetchAll();

admin_render_header('Khách hàng', 'users');
?>

<section class="card-panel">
    <div class="section-header">
        <h2>Thêm tài khoản admin</h2>
        <span class="note-muted">Chỉ chia sẻ cho người bạn tin tưởng quản lý cửa hàng</span>
    </div>
    <?php admin_flash(); ?>
    <form method="post" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create_admin">
        <div class="form-grid">
            <div>
                <label for="admin_name">Họ tên *</label>
                <input type="text" id="admin_name" name="name" required placeholder="Nguyễn Quản Trị">
            </div>
            <div>
                <label for="admin_email">Email *</label>
                <input type="email" id="admin_email" name="email" required placeholder="admin@fastfood.vn">
            </div>
            <div>
                <label for="admin_password">Mật khẩu *</label>
                <input type="password" id="admin_password" name="password" required placeholder="Tối thiểu 6 ký tự">
            </div>
        </div>
        <button type="submit" class="btn-primary">Tạo admin</button>
    </form>
</section>

<section class="card-panel">
    <div class="section-header">
        <h2>Tài khoản admin hiện có</h2>
        <span class="note-muted">Đặt lại mật khẩu hoặc xóa tài khoản không còn sử dụng</span>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên</th>
                    <th>Email</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($admins as $admin): ?>
                <tr>
                    <td><?php echo (int)$admin['id']; ?></td>
                    <td><?php echo htmlspecialchars($admin['name']); ?></td>
                    <td class="note-muted smaller"><?php echo htmlspecialchars($admin['email']); ?></td>
                    <td class="note-muted smaller"><?php echo date('d/m/Y H:i', strtotime($admin['created_at'])); ?></td>
                    <td>
                        <details>
                            <summary class="pill-button"><?php echo admin_svg('edit'); ?> Đặt lại mật khẩu</summary>
                            <div style="margin-top:10px;">
                                <form method="post" class="admin-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="reset_admin_password">
                                    <input type="hidden" name="id" value="<?php echo (int)$admin['id']; ?>">
                                    <div>
                                        <label>Mật khẩu mới *</label>
                                        <input type="password" name="password" required placeholder="Tối thiểu 6 ký tự">
                                    </div>
                                    <button type="submit" class="btn-primary">Lưu</button>
                                </form>
                                <form method="post" onsubmit="return confirm('Xóa admin này?');" style="margin-top:10px;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_admin">
                                    <input type="hidden" name="id" value="<?php echo (int)$admin['id']; ?>">
                                    <button type="submit" class="pill-button" style="background:rgba(255,107,107,0.18);border-color:rgba(255,107,107,0.4);color:#ffd4d4;">
                                        <?php echo admin_svg('trash'); ?> Xóa
                                    </button>
                                </form>
                            </div>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card-panel">
    <div class="section-header">
        <h2>Khách hàng đã đăng ký</h2>
        <span class="note-muted">Dữ liệu lấy từ bảng users</span>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên</th>
                    <th>Email</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $customer): ?>
                <tr>
                    <td><?php echo (int)$customer['id']; ?></td>
                    <td><?php echo htmlspecialchars($customer['name']); ?></td>
                    <td class="note-muted smaller"><?php echo htmlspecialchars($customer['email']); ?></td>
                    <td class="note-muted smaller">
                        <?php echo $customer['created_at'] ? date('d/m/Y H:i', strtotime($customer['created_at'])) : '—'; ?>
                    </td>
                    <td>
                        <form method="post" onsubmit="return confirm('Xóa khách hàng này khỏi hệ thống?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete_customer">
                            <input type="hidden" name="id" value="<?php echo (int)$customer['id']; ?>">
                            <button type="submit" class="pill-button" style="background:rgba(255,107,107,0.18);border-color:rgba(255,107,107,0.4);color:#ffd4d4;">
                                <?php echo admin_svg('trash'); ?> Xóa
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
admin_render_footer();
