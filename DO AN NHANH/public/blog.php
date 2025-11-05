<?php
declare(strict_types=1);
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/blog_model.php';

$pageTitle = 'Blog AEFOOD — Tin tức & Câu chuyện mới nhất';
$bodyClass = 'blog-body';
$additionalStyles = [
    'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
    'assets/css/blog.css',
];

$blogs = blog_all($pdo);

require_once __DIR__ . '/../includes/header.php';

?>
<main class="blog-main pb-5">
  <section class="hero">
    <div class="container">
      <div class="hero-content mx-auto">
        <p class="text-uppercase small fw-semibold letter-spacing-1 mb-3 text-warning">Blog AEFODD</p>
        <h1>Khám phá câu chuyện đằng sau mỗi món ăn</h1>
        <p>Khám phá những bí quyết bếp núc, bí kíp lựa chọn nguyên liệu và nguồn cảm hứng tạo nên thực đơn AEFOOD.</p>
      </div>
    </div>
  </section>

  <section class="py-5 blog-listing">
    <div class="container">
      <?php if (!$blogs): ?>
        <div class="alert alert-warning" role="alert">
          Chưa có bài viết nào. Hãy quay lại sau nhé!
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($blogs as $blog): ?>
            <?php
              $img = blog_image_url($blog['image'] ?? null);
              $title = $blog['title'] ?? '';
              $content = $blog['content'] ?? '';
              $excerpt = trim(preg_replace('/\s+/', ' ', $content));
              if (function_exists('mb_strimwidth')) {
                  $excerpt = (string)mb_strimwidth($excerpt, 0, 180, '...', 'UTF-8');
              } else {
                  $excerpt = substr($excerpt, 0, 177) . (strlen($excerpt) > 177 ? '...' : '');
              }
              $created = $blog['created_at'] ?? null;
              $createdDisplay = $created ? date('d/m/Y', strtotime((string)$created)) : date('d/m/Y');
            ?>
            <div class="col-12 col-md-6 col-lg-4">
              <article class="card blog-card h-100">
                <img src="<?php echo htmlspecialchars($img, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                <div class="card-body">
                  <div class="post-meta"><?php echo htmlspecialchars($createdDisplay, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
                  <h3><?php echo htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h3>
                  <p><?php echo htmlspecialchars($excerpt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
                  <a class="read-more" href="blog-detail.php?id=<?php echo (int)$blog['id']; ?>">Đọc thêm <span aria-hidden="true">→</span></a>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
