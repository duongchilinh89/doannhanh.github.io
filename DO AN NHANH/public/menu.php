<?php
declare(strict_types=1);
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
mb_internal_encoding('UTF-8');

// === FILE: public/menu.php ===
// Trang danh mục món: danh sách + phân trang + thêm vào giỏ
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/image_overrides.php';
require_once __DIR__ . '/../includes/header.php';

$isAdmin = !empty($_SESSION['user']) && (($_SESSION['user']['role'] ?? '') === 'admin');

if (!function_exists('ae_slug')) {
    function ae_slug(string $s): string {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = preg_replace('~[^\pL\d]+~u', '-', $s) ?? '';
        $s = trim($s, '-');
        $s = preg_replace('~[^-a-z0-9]+~', '', $s) ?? '';
        return $s !== '' ? $s : 'mon-an';
    }
}

// Pagination + filtering inputs
$limit = 9;
$requestedPage = max(1, (int)($_GET['page'] ?? 1));
$cat = isset($_GET['cat']) ? trim((string)$_GET['cat']) : '';
$search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';

// Danh mục
$catStmt = $pdo->query("SELECT id, name, slug FROM categories ORDER BY name");
$categories = $catStmt->fetchAll();

$query = "SELECT p.*, c.name AS category_name
          FROM products p
          LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.is_active = 1";
$params = [];
if ($cat) {
    $query .= " AND c.slug = ?";
    $params[] = $cat;
}
$query .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($query);
foreach ($params as $index => $value) {
    $stmt->bindValue($index + 1, $value, PDO::PARAM_STR);
}
$stmt->execute();
$allProducts = $stmt->fetchAll();

$allProducts = array_map(static function (array $product): array {
    $categoryName = (string)($product['category_name'] ?? '');
    $product['category_slug'] = trim($categoryName) !== '' ? ae_slug($categoryName) : '';
    $product['slug'] = (string)($product['slug'] ?? '');
    return $product;
}, $allProducts);

if ($search !== '') {
    $filteredProducts = array_values(array_filter($allProducts, static function (array $product) use ($search) {
        $name = (string)($product['name'] ?? '');
        $desc = (string)($product['description'] ?? '');
        $catName = (string)($product['category_name'] ?? '');
        return mb_stripos($name, $search) !== false
            || mb_stripos($desc, $search) !== false
            || mb_stripos($catName, $search) !== false;
    }));
} else {
    $filteredProducts = array_values($allProducts);
}

$total = count($filteredProducts);
$pages = max(1, (int)ceil($total / $limit));
$page = min($requestedPage, $pages);
$offset = ($page - 1) * $limit;
$products = array_slice($filteredProducts, $offset, $limit);
$showingFrom = $total > 0 ? $offset + 1 : 0;
$showingTo = min($offset + $limit, $total);
$queryPersist = [];
if ($cat !== '') {
    $queryPersist['cat'] = $cat;
}
if ($search !== '') {
    $queryPersist['search'] = $search;
}
?>

<div class="container py-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
    <h1 class="text-white h3 mb-0">Menu</h1>
  </div>

  <div class="menu-search-card mb-4">
    <form method="get" action="menu.php" class="row g-3 align-items-center">
      <div class="col-12 col-lg">
        <label for="menu-search-input" class="visually-hidden">Tìm kiếm món ăn </label>
        <div class="menu-search-control position-relative">
          <i class="fa fa-search"></i>
          <input
            id="menu-search-input"
            type="text"
            class="form-control ps-5"
            name="search"
            placeholder="Tìm kiếm công thức"
            value="<?php echo htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
            autocomplete="off"
          >
        </div>
      </div>
      <div class="col-12 col-md-auto">
        <label for="menu-search-category" class="visually-hidden">Danh mục món</label>
        <select
          id="menu-search-category"
          name="cat"
          class="form-select form-select-sm menu-search-select"
          onchange="this.form.submit()"
        >
          <option value="">Tất cả danh mục</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?php echo htmlspecialchars((string)$c['slug'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" <?php if ($cat === (string)$c['slug']) echo 'selected'; ?>>
              <?php echo htmlspecialchars((string)$c['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-auto">
        <button type="submit" class="btn btn-warning w-100 menu-search-submit">Tìm kiếm</button>
      </div>
    </form>
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 small text-muted">
      <div>
        <?php if ($search !== ''): ?>
          <span>Kết quả cho “<?php echo htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>”: <strong><?php echo htmlspecialchars((string)$total, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></strong> món</span>
        <?php elseif ($cat !== ''): ?>
          <span><?php echo htmlspecialchars((string)$total, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> món thuộc danh mục đã chọn</span>
        <?php else: ?>
          <span><?php echo htmlspecialchars((string)$total, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> món trong thực đơn</span>
        <?php endif; ?>
      </div>
      <?php if ($total > 0): ?>
        <div>Hiển thị <?php echo htmlspecialchars((string)$showingFrom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>–<?php echo htmlspecialchars((string)$showingTo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="row g-4">
    <?php if ($products): ?>
      <?php foreach ($products as $p): ?>
        <?php
          $productId = isset($p['id']) ? (int)$p['id'] : 0;
          $productName = (string)($p['name'] ?? '');
          $productDescription = (string)($p['description'] ?? '');
          $productSlug = (string)($p['slug'] ?? '');
          if ($productSlug === '') {
              $productSlug = ae_slug($productName);
          }
          $productPrice = (float)($p['price'] ?? 0);
          $thumb = ae_product_image_url($productId, $p['image'] ?? null);
          $thumbEsc = htmlspecialchars($thumb, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          $detailUrl = $productId > 0
              ? 'product.php?id=' . (string)$productId
              : 'product.php?slug=' . rawurlencode($productSlug);
          $manageBase = '../admin/products.php';
          $manageParams = [];
          if ($productId > 0) {
              $manageParams['product_id'] = $productId;
          } elseif ($productSlug !== '') {
              $manageParams['product_slug'] = $productSlug;
          }
          $manageUrl = $manageBase;
          if ($manageParams) {
              $manageUrl .= '?' . http_build_query($manageParams);
          }
          $displayPrice = number_format($productPrice, 0, '.', ',');
          $displayPriceEsc = htmlspecialchars($displayPrice, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          $descriptionPreview = htmlspecialchars(mb_strimwidth($productDescription, 0, 100, '...', 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          $productNameEsc = htmlspecialchars($productName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          $detailUrlEsc = htmlspecialchars($detailUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          $dataId = $productId > 0 ? (string)$productId : $productSlug;
          $dataIdEsc = htmlspecialchars($dataId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          $stockQty = array_key_exists('stock_qty', $p) ? (int)$p['stock_qty'] : null;
          $isOutOfStock = ((int)($p['is_out_of_stock'] ?? 0) === 1)
              || ($stockQty !== null && $stockQty <= 0);
          $buttonLabel = $isOutOfStock ? 'Hết món' : 'Thêm';
          $buttonLabelEsc = htmlspecialchars($buttonLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          $buttonClass = 'btn btn-warning btn-sm add-to-cart' . ($isOutOfStock ? ' disabled opacity-50' : '');
          $buttonClassEsc = htmlspecialchars($buttonClass, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          $buttonExtraAttr = $isOutOfStock ? ' disabled aria-disabled="true"' : '';
        ?>
        <div class="col-12 col-sm-6 col-lg-4">
          <div class="card product-card h-100 position-relative">
            <?php if ($isOutOfStock): ?>
              <span class="badge bg-danger position-absolute top-0 end-0 m-2">Hết món</span>
            <?php endif; ?>
            <img src="<?php echo $thumbEsc; ?>" class="card-img-top" alt="<?php echo $productNameEsc; ?>"/>
            <div class="card-body d-flex flex-column">
              <h5 class="card-title text-white"><?php echo $productNameEsc; ?></h5>
              <p class="card-text text-muted small flex-grow-1"><?php echo $descriptionPreview; ?></p>
              <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="price-badge"><?php echo $displayPriceEsc; ?> &#8363;</span>
                <div class="d-flex align-items-center">
                  <a href="<?php echo $detailUrlEsc; ?>" class="btn btn-outline-light btn-sm me-1">Chi tiết</a>

                  <button
                    class="<?php echo $buttonClassEsc; ?>"
                    data-id="<?php echo $dataIdEsc; ?>"<?php echo $buttonExtraAttr; ?>>
                    <?php echo $buttonLabelEsc; ?>
                  </button>

                  <?php if ($isAdmin): ?>
                    <a
                      href="<?php echo htmlspecialchars($manageUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                      class="btn btn-outline-warning btn-sm ms-1">Quản lý</a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="col-12">
        <div class="alert alert-warning border-0 bg-black text-warning mb-0">
          Không tìm thấy món ăn phù hợp. Thử từ khóa khác nhé!
        </div>
      </div>
    <?php endif; ?>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="mt-4">
      <ul class="pagination pagination-sm">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?php $pageQuery = array_merge($queryPersist, ['page' => $i]); ?>
          <li class="page-item <?php if ($i === $page) echo 'active'; ?>">
            <a class="page-link" href="?<?php echo htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$i, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></a>
          </li>
        <?php endfor; ?>
      </ul>
    </nav>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

