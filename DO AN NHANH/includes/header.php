<?php
// === FILE: includes/header.php ===
// Header chung (Bootstrap 5 + Google Font + nav)
// Khởi tạo session để hiện các nút đăng nhập/đăng xuất trên thanh navbar.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle : 'AEFOOD — Đồ Ăn Nhanh';
$bodyClass = isset($bodyClass) && $bodyClass !== '' ? $bodyClass : 'bg-dark text-light';
$additionalStyles = $additionalStyles ?? [];
if (!is_array($additionalStyles)) {
    $additionalStyles = [$additionalStyles];
}
$baseHref = $baseHref ?? ($assetBase ?? '');
if ($baseHref !== '' && substr($baseHref, -1) !== '/') {
    $baseHref .= '/';
}
$assetBase = $assetBase ?? $baseHref;
if ($assetBase !== '' && substr($assetBase, -1) !== '/') {
    $assetBase .= '/';
}
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$requestPath = trim($requestPath, '/');
$currentPath = $requestPath !== '' ? basename($requestPath) : '';
if ($currentPath === '') {
    $currentPath = 'index.php';
}
$blogRoutes = [
    'blog.php',
    'blog-detail.php',
];
$isBlogActive = in_array($currentPath, $blogRoutes, true);
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="<?php echo htmlspecialchars($assetBase . 'assets/css/style.css', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" rel="stylesheet">
  <?php foreach ($additionalStyles as $styleHref): ?>
    <link href="<?php echo htmlspecialchars($styleHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" rel="stylesheet">
  <?php endforeach; ?>
</head>
<body class="<?php echo htmlspecialchars($bodyClass, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
  <nav class="navbar navbar-expand-lg navbar-dark bg-black sticky-top shadow-sm border-0">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center" href="<?php echo htmlspecialchars($baseHref . 'index.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
        <img class="logo-mark me-2" src="<?php echo htmlspecialchars($assetBase . 'assets/images/logo-aefood.svg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="AEFOOD logo">
        <span class="fw-bold brand-text">AEFOOD</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div id="nav" class="collapse navbar-collapse">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link<?php echo $currentPath === 'index.php' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($baseHref . 'index.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Trang chủ</a></li>
          <li class="nav-item"><a class="nav-link<?php echo $currentPath === 'menu.php' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($baseHref . 'menu.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Thực đơn</a></li>
          <li class="nav-item"><a class="nav-link<?php echo $currentPath === 've.php' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($baseHref . 've.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Giới thiệu</a></li>
          <li class="nav-item"><a class="nav-link<?php echo $isBlogActive ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($baseHref . 'blog.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Blog</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
          <a class="btn btn-sm btn-outline-light d-none d-md-inline" href="#contact">Liên hệ với chúng tôi <i class="bi bi-arrow-right-short"></i></a>
          <a class="btn btn-sm btn-outline-warning position-relative" href="<?php echo htmlspecialchars($baseHref . 'cart.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
            <i class="bi bi-bag"></i> <span class="ms-1">Giỏ hàng</span>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cartCount"><?php echo (int)cart_count(); ?></span>
          </a>
          <?php
            $isLogged = isset($_SESSION['user']);
            $isAdminRole = $isLogged && isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
            // Back-compat: một số trang cũ dùng $_SESSION['admin']
            if (!$isAdminRole && !empty($_SESSION['admin'])) { $isAdminRole = true; }
          ?>

          <?php if ($isAdminRole): ?>
            <a class="btn btn-sm btn-outline-light" href="<?php echo htmlspecialchars($baseHref . '../admin/dashboard.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"><i class="bi bi-speedometer2"></i> Admin</a>
          <?php endif; ?>

          <?php if ($isLogged): ?>
            <div class="dropdown">
              <button class="btn btn-sm btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                Tôi
              </button>
              <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark shadow">
                <li><a class="dropdown-item" href="<?php echo htmlspecialchars($baseHref . 'account/profile.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"><i class="bi bi-person-circle me-2"></i>Hồ sơ của tôi</a></li>
                <li><a class="dropdown-item" href="<?php echo htmlspecialchars($baseHref . 'account/orders.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"><i class="bi bi-receipt-cutoff me-2"></i>Đơn hàng của tôi</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?php echo htmlspecialchars($baseHref . 'logout.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</a></li>
              </ul>
            </div>
          <?php else: ?>
            <a class="btn btn-sm btn-outline-light" href="<?php echo htmlspecialchars($baseHref . 'login.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"><i class="bi bi-box-arrow-in-right"></i> Đăng nhập</a>
            <a class="btn btn-sm btn-warning" href="<?php echo htmlspecialchars($baseHref . 'register.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"><i class="bi bi-person-plus"></i> Đăng ký</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>

  <div id="toastContainer" class="toast-container position-fixed bottom-0 end-0 p-3"></div>
