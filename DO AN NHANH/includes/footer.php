<?php
// === FILE: includes/footer.php ===
// Footer + scripts
$additionalScripts = $additionalScripts ?? [];
if (!is_array($additionalScripts)) {
    $additionalScripts = [$additionalScripts];
}
$baseHref = $baseHref ?? ($assetBase ?? '');
if ($baseHref !== '' && substr($baseHref, -1) !== '/') {
    $baseHref .= '/';
}
$assetBase = $assetBase ?? $baseHref;
if ($assetBase !== '' && substr($assetBase, -1) !== '/') {
    $assetBase .= '/';
}
?>
  <footer class="footer-dark pt-5 mt-5" id="contact">
    <div class="container">
      <div class="row g-4 mb-4">
        <div class="col-lg-4">
          <div class="d-flex align-items-center mb-3">
            <img src="https://images.unsplash.com/photo-1586190848861-99aa4a171e90?auto=format&fit=crop&w=120&q=80" alt="AEFOOD logo placeholder (thay bằng logo thật)" class="footer-logo me-3">
            <div>
              <span class="h3 m-0 brand-text">AEFOOD</span>
              <p class="small text-muted mb-0 mt-1">Tinh hoa ẩm thực nhanh, sáng tạo hương vị đậm đà như ở nhà.</p>
            </div>
          </div>
          <p class="text-muted mb-3">Tại AEFOOD, chúng tôi chế biến từng bữa ăn chỉ bằng những nguyên liệu tươi ngon nhất và hương vị thơm ngon nhất, được chế biến riêng cho bạn!</p>
          <div class="d-flex gap-3 fs-5">
            <a class="text-muted hover-yellow" href="#"><i class="bi bi-facebook"></i></a>
            <a class="text-muted hover-yellow" href="#"><i class="bi bi-instagram"></i></a>
            <a class="text-muted hover-yellow" href="#"><i class="bi bi-linkedin"></i></a>
            <a class="text-muted hover-yellow" href="#"><i class="bi bi-tiktok"></i></a>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <h6 class="footer-title mb-3">Liên kết nhanh</h6>
          <ul class="list-unstyled small footer-links">
            <li><a href="<?php echo htmlspecialchars($baseHref . 'index.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Trang chủ</a></li>
            <li><a href="<?php echo htmlspecialchars($baseHref . 'menu.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Thực đơn</a></li>
            <li><a href="<?php echo htmlspecialchars($baseHref . 've.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Giới thiệu AEFOOD</a></li>
            <li><a href="<?php echo htmlspecialchars($baseHref . 'blog.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Blog & Bài viết</a></li>
          </ul>
        </div>
        <div class="col-lg-3">
          <h6 class="footer-title mb-3">Liên hệ</h6>
          <ul class="list-unstyled small text-muted m-0">
            <li class="mb-2"><i class="bi bi-telephone me-2 text-warning"></i> (84+)372-819-707</li>
            <li class="mb-2"><i class="bi bi-envelope me-2 text-warning"></i> AeFood@gmail.com</li>
            <li><i class="bi bi-geo-alt me-2 text-warning"></i> Đường Nguyễn Thiện Thành, Phường Nguyệt Hóa, Tỉnh Vĩnh Long</li>
          </ul>
        </div>
      </div>
      <hr class="border-secondary">
      <div class="text-center text-muted small py-3">© Bản quyền <?php echo date('Y'); ?> AEFOOD · Bảo lưu mọi quyền.</div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?php echo htmlspecialchars($assetBase . 'assets/js/main.js', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></script>
  <?php foreach ($additionalScripts as $scriptSrc): ?>
    <script src="<?php echo htmlspecialchars($scriptSrc, ENT_QUOTES, 'UTF-8'); ?>"></script>
  <?php endforeach; ?>
</body>
</html>
