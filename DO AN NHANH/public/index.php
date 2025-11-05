<?php
// === FILE: public/index.php ===
// Trang chủ mới: hero, stats, categories, promos, featured, blog, reels, testimonials, FAQ, footer
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/image_overrides.php';
require_once __DIR__ . '/../includes/blog_model.php';

// Lấy 6 món nổi bật (mới nhất)
$stmt = $pdo->query("SELECT p.* FROM products p ORDER BY p.created_at DESC LIMIT 6");
$featured = $stmt->fetchAll();
$latestBlogs = array_slice(blog_all($pdo), 0, 3);
?>

<main class="home-main">
  <!-- HERO -->
  <section class="hero-xl text-white">
    <div class="container py-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-6">
          <span class="badge bg-warning-subtle text-black fw-semibold mb-3">AEFOOD — Thực phẩm tốt nhất mãi mãi</span>
          <h1 class="display-4 fw-bold mb-3">Thỏa mãn cơn thèm ăn, làm hài lòng vị giác của bạn</h1>
          <p class="lead text-white-50">Chúng tôi chế biến bằng nguyên liệu tươi ngon nhất. Nhanh chóng, tiện lợi và đậm chất AEFOOD.</p>
          <div class="d-flex gap-2 mt-3">
            <a class="btn btn-warning btn-lg" href="menu.php">Khám phá Menu <i class="bi bi-arrow-right-short"></i></a>
            <a class="btn btn-outline-light btn-lg" href="ve.php">Tìm hiểu thêm</a>
          </div>
          <div class="d-flex align-items-center gap-2 mt-3 small text-white-50"><i class="bi bi-google"></i> <span>4/5⭐️⭐️⭐️⭐️ </span></div>
        </div>
        <div class="col-lg-6 text-center">
          <!-- IMAGE: Hero banner (Thay src bằng URL ảnh của bạn: ví dụ /public/assets/images/hero.jpg hoặc https://.../hero.jpg) -->
          <img class="img-fluid hero-burger" src="https://th.bing.com/th/id/R.0787aa462b4395eb4e5e0a0f6bbbaa9d?rik=eh5%2bYgnE4VMiuQ&riu=http%3a%2f%2ffuelshack.com.my%2fblog%2fmedia%2fk2%2fitems%2fcache%2ff710044bf79a4b1f5d8b085e5e5d9711_XL.jpg&ehk=9pnVZskXv57t%2bkYfVzhtOODjywMWqjJRdevtWOMtS5E%3d&risl=&pid=ImgRaw&r=0" alt="Burger">
        </div>
      </div>
    </div>
  </section>

  <!-- STATS on cream background -->
  <section class="section-cream py-5" id="about">
    <div class="container">
      <div class="row text-center g-4">
        <div class="col-6 col-md-3"><div class="stat-card"><div class="h2 fw-bold text-black">255+</div><div class="text-muted">Các mục menu độc đáo</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="h2 fw-bold text-black">1.99k+</div><div class="text-muted">Đánh giá tích cực</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="h2 fw-bold text-black">200+</div><div class="text-muted">Cửa hàng & phát triển</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="h2 fw-bold text-black">10.000+</div><div class="text-muted">Đơn hàng đã giao</div></div></div>
      </div>
    </div>
  </section>

  <!-- FEATURED PRODUCTS -->
  <section class="py-5 bg-dark-2">
    <div class="container">
      <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="text-white fw-bold m-0">Tìm hương vị ngon nhất của bạn</h2>
        <a class="btn btn-outline-light btn-sm" href="menu.php">Duyệt thêm món ăn <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="row g-4">
        <?php foreach ($featured as $p): ?>
        <?php
          $stockQty = array_key_exists('stock_qty', $p) ? (int)$p['stock_qty'] : null;
          $isOutOfStock = ((int)($p['is_out_of_stock'] ?? 0) === 1)
              || ($stockQty !== null && $stockQty <= 0);
          $buttonLabel = $isOutOfStock ? 'Hết món' : 'Thêm';
          $buttonClasses = 'btn btn-warning btn-sm add-to-cart' . ($isOutOfStock ? ' disabled opacity-50' : '');
          $buttonExtraAttr = $isOutOfStock ? ' disabled aria-disabled="true"' : '';
        ?>
        <div class="col-12 col-sm-6 col-lg-4">
          <div class="card product-card card-outline h-100 position-relative">
            <?php if ($isOutOfStock): ?>
              <span class="badge bg-danger position-absolute top-0 end-0 m-2">Hết món</span>
            <?php endif; ?>
            <?php // IMAGE: Product thumbnail (Ưu tiên override -> DB -> fallback)
                  $thumb = ae_product_image_url((int)$p['id'], $p['image'] ?? null);
                  $thumbEsc = htmlspecialchars($thumb);
                  // Gợi ý link ảnh từ Internet dựa theo tên món (slug)
                  if (!function_exists('ae_slug')) {
                    function ae_slug($s){
                      $s = mb_strtolower(trim($s), 'UTF-8');
                      $s = preg_replace('~[^\pL\d]+~u', '-', $s); // thay khoảng trắng = -
                      $s = trim($s, '-');
                      $s = preg_replace('~[^-a-z0-9]+~', '', $s); // bỏ ký tự lạ
                      return $s ?: 'mon-an';
                    }
                  }
                  $slug = ae_slug($p['name']);
                  $suggest = 'https://img.example.com/aefood/'.$slug.'.jpg';
            ?>
            <!-- IMAGE: Product thumbnail (Thay $p['image'] trong DB hoặc sửa đường dẫn fallback bên dưới) -->
            <img src="<?php echo $thumbEsc; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($p['name']); ?>"/>
            <?php /* HINT links (đã gỡ khỏi giao diện theo yêu cầu) */ ?>
            <div class="card-body d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="price-badge"><?php echo number_format($p['price'], 0, '.', ','); ?> ₫</span>
  
              </div>
              <h5 class="card-title text-white"><?php echo htmlspecialchars($p['name']); ?></h5>
              <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars(mb_strimwidth($p['description'], 0, 110, '...')); ?></p>
              <div class="d-flex justify-content-between align-items-center mt-2">
                <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-outline-light btn-sm">Chi tiết</a>
                <button
                  class="<?php echo htmlspecialchars($buttonClasses, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                  data-id="<?php echo (int)$p['id']; ?>"<?php echo $buttonExtraAttr; ?>>
                  <?php echo htmlspecialchars($buttonLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
                </button>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- PROMOS -->
  <section class="section-cream py-5">
    <div class="container">
      <div class="row g-4">
        <div class="col-md-6">
          <div class="promo-card p-4 p-md-5 h-100">
            <div class="small text-warning">🔥 Ưu đãi hấp dẫn đang chờ đón!</div>
            <h3 class="text-white mt-2">Mua 1 Tặng 1 cho một số mặt hàng vào Thứ Sáu</h3>
            <a class="btn btn-light mt-3" href="menu.php">Khám phá Menu <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
        <div class="col-md-6">
          <div class="promo-card p-4 p-md-5 h-100 bg-burger">
            <div class="small text-warning">🔥 Bữa ăn ngon bắt đầu từ đây!</div>
            <h3 class="text-white mt-2">Thưởng thức món ăn yêu thích của bạn ngay hôm nay</h3>
            <a class="btn btn-light mt-3" href="menu.php">Khám phá Menu <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- BLOG PREVIEW -->
  <section class="py-5 section-cream" id="blog">
    <div class="container">
      <div class="row align-items-end mb-3">
        <div class="col">
          <h2 class="display-6 fw-bold text-black">Nếm thử cuộc trò chuyện — Câu chuyện ẩm thực của chúng tôi</h2>
          <p class="text-muted">Khám phá những câu chuyện đằng sau các món ăn yêu thích của bạn.</p>
        </div>
        <div class="col-auto"><a class="btn btn-outline-dark" href="blog.php">Duyệt thêm bài viết <i class="bi bi-arrow-right"></i></a></div>
      </div>
      <div class="row g-4">
        <?php if (!$latestBlogs): ?>
          <div class="col-12">
            <div class="alert alert-warning mb-0" role="alert">
              Blog sẽ được cập nhật sớm. Hãy quay lại sau nhé!
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($latestBlogs as $blog):
            $image = blog_image_url($blog['image'] ?? null);
            $title = $blog['title'] ?? '';
            $content = trim(preg_replace('/\s+/', ' ', (string)($blog['content'] ?? '')));
            if (function_exists('mb_strimwidth')) {
                $excerpt = (string)mb_strimwidth($content, 0, 150, '...', 'UTF-8');
            } else {
                $excerpt = substr($content, 0, 147) . (strlen($content) > 147 ? '...' : '');
            }
            $created = $blog['created_at'] ?? null;
            $meta = $created ? date('d/m/Y', strtotime((string)$created)) : '';
            $link = 'blog-detail.php?id=' . (int)$blog['id'];
          ?>
        <div class="col-12 col-lg-4">
          <div class="card blog-card h-100">
            <img src="<?php echo htmlspecialchars($image, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
            <div class="card-body">
              <?php if ($meta !== ''): ?>
              <div class="small text-muted mb-1"><?php echo htmlspecialchars($meta, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
              <?php endif; ?>
              <h5 class="card-title"><?php echo htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h5>
              <?php if ($excerpt !== ''): ?>
              <p class="card-text text-muted"><?php echo htmlspecialchars($excerpt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
              <?php endif; ?>
              <a class="link-dark" href="<?php echo htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Đọc thêm</a>
            </div>
          </div>
        </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>
  <!-- FAQ -->
  <section class="py-5 bg-dark-2 text-white">
    <div class="container">
      <div class="text-center mb-4">
        <h2 class="fw-bold">Câu hỏi thường gặp</h2>
        <p class="text-white-50">Chúng tôi đã giải đáp mọi thắc mắc thường gặp về giao hàng, thanh toán, tùy chỉnh.</p>
      </div>
      <div class="row g-4 align-items-start">
        <div class="col-lg-5">
          <!-- IMAGE: FAQ illustration (thay src bằng ảnh minh họa của bạn) -->
          <img class="faq-illustration shadow-lg" src="https://media.istockphoto.com/photos/happy-girl-eating-burger-standing-studio-shot-picture-id1181612624?k=20&m=1181612624&s=612x612&w=0&h=dmA_GcicdS2FkwahoFar-WuIeaR7ibwO8v86RAGKjE4=" alt="FAQ">
          <p class="faq-note">Vẫn còn thắc mắc? Đội ngũ chúng tôi luôn sẵn sàng hỗ trợ.</p>

        </div>
        <div class="col-lg-7">
          <div class="accordion" id="faq">
            <?php $faqs = [
              ['AEFOOD cung cấp những loại thực phẩm nào?','Chúng tôi cung cấp menu đa dạng từ burger, pizza, gà rán đến đồ uống.'],
              ['Tôi có thể thanh toán bằng cách nào?','Thanh toán COD, thẻ hoặc ví điện tử.'],
              ['Có chương trình giảm giá / khách hàng thân thiết?','Có, xem mục khuyến mãi và tích điểm.'],
              ['Thực phẩm có tươi và hợp vệ sinh không?','Nguyên liệu được chọn lọc kỹ, bếp đảm bảo vệ sinh.'],
            ]; $i=0; foreach ($faqs as $f): $i++; ?>
            <div class="accordion-item bg-transparent text-white border-secondary">
              <h2 class="accordion-header" id="h<?php echo $i; ?>">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c<?php echo $i; ?>">
                  <?php echo htmlspecialchars($f[0]); ?>
                </button>
              </h2>
              <div id="c<?php echo $i; ?>" class="accordion-collapse collapse" data-bs-parent="#faq">
                <div class="accordion-body text-white-50"><?php echo htmlspecialchars($f[1]); ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

