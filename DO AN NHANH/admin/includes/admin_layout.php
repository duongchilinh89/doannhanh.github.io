<?php
// === FILE: admin/includes/admin_layout.php ===
// Bộ khung giao diện chung cho khu vực admin (header, sidebar, footer).

declare(strict_types=1);

/**
 * Render phần đầu của mỗi trang admin: <head>, sidebar và mở main wrapper.
 *
 * @param string $title      Tiêu đề trang.
 * @param string $activeSlug Tên trang để đánh dấu menu đang chọn (dashboard/products/...).
 * @param array<string> $extraStyles  Danh sách link CSS bổ sung (nếu cần).
 */
function admin_render_header(string $title, string $activeSlug = 'dashboard', array $extraStyles = []): void
{
    $navItems = [
        'dashboard'  => ['label' => 'Dashboard', 'icon' => admin_svg('home'),        'href' => 'dashboard.php'],
        'products'   => ['label' => 'Sản phẩm', 'icon' => admin_svg('package'),      'href' => 'products.php'],
        'blog'       => ['label' => 'Blog',      'icon' => admin_svg('edit'),         'href' => 'blog.php'],
        'categories' => ['label' => 'Danh mục', 'icon' => admin_svg('layers'),       'href' => 'categories.php'],
        'orders'     => ['label' => 'Đơn hàng', 'icon' => admin_svg('receipt'),      'href' => 'orders.php'],
        'users'      => ['label' => 'Khách hàng', 'icon' => admin_svg('users'),      'href' => 'users.php'],
    ];

    $adminName = $_SESSION['user']['name'] ?? 'Quản trị viên';
    ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($title); ?> · FastFood Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <?php foreach ($extraStyles as $style): ?>
        <link rel="stylesheet" href="<?php echo htmlspecialchars($style); ?>">
    <?php endforeach; ?>
</head>
<body class="admin-body">
  <div class="admin-wrapper">
    <aside class="admin-sidebar">
      <div class="admin-brand">
        <div class="admin-brand-icon">FF</div>
        <h1>FastFood Admin</h1>
      </div>
      <nav>
        <ul class="admin-nav">
          <?php foreach ($navItems as $slug => $nav): ?>
            <li>
              <a href="<?php echo htmlspecialchars($nav['href']); ?>" class="<?php echo $slug === $activeSlug ? 'active' : ''; ?>">
                <?php echo $nav['icon']; ?>
                <?php echo htmlspecialchars($nav['label']); ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </aside>
    <main class="admin-main">
      <header class="admin-topbar">
        <div class="greeting">
          <span>Xin chào,</span>
          <strong><?php echo htmlspecialchars($adminName); ?></strong>
        </div>
        <div class="actions">
          <form method="post" action="logout.php">
            <?php echo csrf_field(); ?>
            <button type="submit" class="btn-glass">
              <?php echo admin_svg('logout'); ?> Đăng xuất
            </button>
          </form>
          <a class="btn-glass" href="../public/index.php">
              <?php echo admin_svg('external'); ?> Xem website
          </a>
        </div>
      </header>
<?php
}

/**
 * Render footer chung: đóng main + body + scripts.
 *
 * @param array<string> $extraScripts Danh sách script bổ sung (ví dụ Chart.js).
 * @param string        $inlineScript Script inline tuỳ chỉnh (tuỳ chọn).
 */
function admin_render_footer(array $extraScripts = [], string $inlineScript = ''): void
{
    ?>
    </main>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <?php foreach ($extraScripts as $script): ?>
    <script src="<?php echo htmlspecialchars($script); ?>"></script>
  <?php endforeach; ?>
  <?php if ($inlineScript): ?>
    <script><?php echo $inlineScript; ?></script>
  <?php endif; ?>
</body>
</html>
<?php
}

/**
 * Nhận inline SVG icon để dùng cho menu.
 */
function admin_svg(string $name): string
{
    $icons = [
        'home'     => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M4.8 9.6 12 3l7.2 6.6v9.4a1 1 0 0 1-1 1h-4.3a1 1 0 0 1-1-1v-4.6h-2.8v4.6a1 1 0 0 1-1 1H5.8a1 1 0 0 1-1-1V9.6z"/></svg>',
        'package'  => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="m4.8 5.1 6.9-2.3 7 2.3-7 2.4-6.9-2.4v11.8l6.9 2.4 7-2.4V5.1M12 7.5v11.8"/></svg>',
        'layers'   => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="m3.3 8.4 8.7 4.4 8.7-4.4L12 3.9 3.3 8.4zm0 7.2 8.7 4.5 8.7-4.5m-17.4-3.6 8.7 4.4 8.7-4.4"/></svg>',
        'receipt'  => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zm3 5h6M9 11h6"/></svg>',
        'users'    => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" d="M16.8 17.6a5.5 5.5 0 0 0-9.6 0m13.4-.4a3.7 3.7 0 0 0-2.7-6.2 3.7 3.7 0 0 0-2.7 6.2m-4.1-8a3.7 3.7 0 1 1-7.4 0 3.7 3.7 0 0 1 7.4 0"/></svg>',
        'logout'   => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M15 17.4V20a1 1 0 0 1-1 1H5.9a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1H14a1 1 0 0 1 1 1v2.6m2.5 3.2 3.6 3.2-3.6 3.2m-6.5-3.2h10"/></svg>',
        'external' => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6m-1-5.2-7.7 7.7m-3.5-5.7H6a2 2 0 0 0-2 2v9.5a2 2 0 0 0 2 2h9.5a2 2 0 0 0 2-2v-2.8"/></svg>',
        'edit'     => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M14.1 5.8 17.6 9.3 8.9 18H5.4v-3.5l8.7-8.7zM19 7.9a1.5 1.5 0 0 0 0-2.1L16.2 3a1.5 1.5 0 0 0-2.1 0l-1 1"/></svg>',
        'trash'    => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M5 7h14m-9-2h4m-6 3v11a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V8"/></svg>',
        'plus'     => '<svg viewBox="0 0 24 24" fill="none"><path stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>',
    ];

    return $icons[$name] ?? '';
}

/**
 * Tạo badge trạng thái đơn hàng đẹp mắt.
 */
function admin_order_status_badge(string $status): string
{
    $map = [
        'pending'   => ['label' => 'Chờ xử lý', 'class' => 'warning'],
        'preparing' => ['label' => 'Đang chuẩn bị', 'class' => 'muted'],
        'dang_giao' => ['label' => 'Đang giao', 'class' => 'info'],
        'completed' => ['label' => 'Hoàn tất', 'class' => 'success'],
        'cancelled' => ['label' => 'Đã hủy', 'class' => 'danger'],
    ];

    $info = $map[$status] ?? ['label' => $status, 'class' => 'muted'];
    return sprintf('<span class="badge %s">%s</span>', $info['class'], htmlspecialchars($info['label']));
}

/**
 * Hiển thị thông báo flash từ session (nếu có).
 */
function admin_flash(): void
{
    $messages = $_SESSION['admin_flash'] ?? [];
    if (!$messages) {
        return;
    }
    echo '<div class="alert-stack">';
    foreach ($messages as $flash) {
        $type = htmlspecialchars($flash['type'] ?? 'info');
        $text = htmlspecialchars($flash['message'] ?? '');
        printf('<div class="alert alert-%s">%s</div>', $type, $text);
    }
    echo '</div>';
    unset($_SESSION['admin_flash']);
}

/**
 * Thêm thông báo flash vào session.
 */
function admin_add_flash(string $message, string $type = 'success'): void
{
    $_SESSION['admin_flash'][] = [
        'message' => $message,
        'type'    => $type,
    ];
}
