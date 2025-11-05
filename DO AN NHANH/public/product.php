<?php
// === FILE: public/product.php ===
// Trang chi tiết món
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/image_overrides.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
  echo '<div class="container py-5 text-white">Sản phẩm không tồn tại.</div>';
  require_once __DIR__ . '/../includes/footer.php';
  exit;
}
$productStockQty = array_key_exists('stock_qty', $product) ? (int)$product['stock_qty'] : null;
$isOutOfStock = ((int)($product['is_out_of_stock'] ?? 0) === 1)
    || ($productStockQty !== null && $productStockQty <= 0);
?>

<div class="container py-4 text-white">
  <div class="row g-4">
    <div class="col-md-6">
      <?php // IMAGE: Product detail main image (Ưu tiên override -> DB -> fallback)
            $mainImg = ae_product_image_url((int)$product['id'], $product['image'] ?? null);
            $mainImgEsc = htmlspecialchars($mainImg);
            if (!function_exists('ae_slug')) {
              function ae_slug($s){
                $s = mb_strtolower(trim($s), 'UTF-8');
                $s = preg_replace('~[^\pL\d]+~u', '-', $s);
                $s = trim($s, '-');
                $s = preg_replace('~[^-a-z0-9]+~', '', $s);
                return $s ?: 'mon-an';
              }
            }
            $slug = ae_slug($product['name']);
            $suggest = 'https://img.example.com/aefood/'.$slug.'.jpg';
      ?>
      <!-- IMAGE: Product main image (Thay $product['image'] trong DB hoặc sửa đường dẫn fallback) -->
      <img class="img-fluid rounded shadow" src="<?php echo $mainImgEsc; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>"/>
      <?php /* HINT links (đã gỡ khỏi giao diện theo yêu cầu) */ ?>
    </div>
    <div class="col-md-6 d-flex flex-column position-relative" style="z-index:2;">
      <div class="d-flex align-items-start gap-2">
        <h1 class="h3 fw-bold mb-1"><?php echo htmlspecialchars($product['name']); ?></h1>
        <?php if ($isOutOfStock): ?>
          <span class="badge bg-danger">Hết món</span>
        <?php endif; ?>
      </div>
      <p class="text-muted mb-3">Danh mục: <?php echo htmlspecialchars($product['category_name'] ?? ''); ?></p>

      <!-- MÔ TẢ CHI TIẾT BÊN PHẢI -->
      <div class="card card-outline bg-black mb-3">
        <div class="card-body">
          <h2 class="h6 text-white-50 mb-2">Mô tả món</h2>
          <p class="m-0 text-white-50"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
        </div>
      </div>

      <!-- Khu vực thêm giỏ hàng (đẩy xuống dưới) -->
      <div class="mt-auto pt-3 border-top border-secondary">
        <div class="d-flex align-items-center gap-3">
          <span class="price-badge fs-5"><?php echo number_format($product['price'], 0, '.', ','); ?> ₫</span>
          <div class="input-group w-auto">
            <span class="input-group-text">SL</span>
            <input
              type="number"
              id="qty"
              class="form-control"
              value="1"
              min="1"
              placeholder="1"
              inputmode="numeric"
              <?php if ($isOutOfStock): ?>disabled aria-disabled="true"<?php endif; ?>
            />
          </div>
        </div>
        <button
          class="btn btn-warning mt-3 add-to-cart<?php echo $isOutOfStock ? ' disabled opacity-50' : ''; ?>"
          data-id="<?php echo (int)$product['id']; ?>"
          data-qty-input="#qty"<?php if ($isOutOfStock): ?> disabled aria-disabled="true"<?php endif; ?>>
          <?php echo $isOutOfStock ? 'Hết món' : 'Thêm vào giỏ'; ?>
        </button>
        <?php if ($isOutOfStock): ?>
          <div class="text-warning small mt-2">Món hiện đang tạm hết, vui lòng quay lại sau.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
