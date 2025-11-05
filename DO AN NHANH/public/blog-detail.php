<?php
declare(strict_types=1);
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/blog_model.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$blog = $id > 0 ? blog_find($pdo, $id) : null;

$pageTitle = $blog
    ? 'Blog AEFOOD — ' . ($blog['title'] ?? 'Bài viết')
    : 'Blog AEFOOD — Không tìm thấy bài viết';
$bodyClass = 'blog-body';
$additionalStyles = [
    'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
    'assets/css/blog.css',
];

require_once __DIR__ . '/../includes/header.php';

$image = blog_image_url($blog['image'] ?? null);
$created = $blog['created_at'] ?? null;
$createdDisplay = $created ? date('d/m/Y', strtotime((string)$created)) : null;

?>

<main class="blog-main pb-5">
  <section class="hero">
    <div class="container">
      <div class="hero-content mx-auto">
        <p class="text-uppercase small fw-semibold letter-spacing-1 mb-3 text-warning">Blog AEFODD</p>
        <h1><?php echo htmlspecialchars($blog['title'] ?? 'Không tìm thấy bài viết', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h1>
        <?php if ($createdDisplay): ?>
          <p class="text-white-50 mb-0"><?php echo htmlspecialchars($createdDisplay, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="py-5">
    <div class="container">
      <?php if (!$blog): ?>
        <div class="alert alert-warning" role="alert">
          Bài viết bạn yêu cầu không tồn tại hoặc đã bị xóa.
        </div>
        <a class="btn btn-outline-dark" href="blog.php">← Quay lại danh sách</a>
      <?php else: ?>
        <article class="blog-detail">
          <figure class="mb-4">
            <img src="<?php echo htmlspecialchars($image, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($blog['title'] ?? 'Ảnh bài viết', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" class="img-fluid rounded-4 shadow-sm w-100">
          </figure>
          <div class="blog-content fs-5 lh-lg text-justify">
            <?php
              $content = (string)$blog['content'];
              $content = str_replace(["\r\n", "\r"], "\n", $content);
              $parts = array_filter(array_map('trim', explode("\n\n", $content)), static fn($p) => $p !== '');
            ?>
            <?php if ($parts): ?>
              <?php foreach ($parts as $paragraph): ?>
                <p><?php echo nl2br(htmlspecialchars($paragraph, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false); ?></p>
              <?php endforeach; ?>
            <?php else: ?>
              <p><?php echo nl2br(htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false); ?></p>
            <?php endif; ?>
          </div>
          <div class="mt-4">
            <a class="btn btn-outline-dark" href="blog.php">← Quay lại danh sách</a>
          </div>
        </article>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
