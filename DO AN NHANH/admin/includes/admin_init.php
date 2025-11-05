<?php
// === FILE: admin/includes/admin_init.php ===
// Khởi tạo chung cho mọi trang admin (kết nối DB, session, bảo vệ truy cập).

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/admin_layout.php';

auth_start_session();

/**
 * Đảm bảo admin đã đăng nhập, nếu chưa sẽ chuyển hướng về login.php.
 */
function admin_require_auth(): void
{
    if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? null) !== 'admin') {
        header('Location: login.php');
        exit;
    }
    $_SESSION['admin'] = true;
}

/**
 * Lấy timestamp hiện tại dạng chuỗi.
 */
function admin_now(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');
}
