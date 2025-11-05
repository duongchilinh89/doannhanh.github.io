<?php
// === FILE: admin/logout.php ===
// Đăng xuất admin và bảo vệ bằng CSRF + phương thức POST.
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

auth_start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    logout_admin();
}

header('Location: login.php');
exit;
