<?php
// === FILE: admin/products.php ===
// CRUD sản phẩm: thêm / sửa / xóa với upload ảnh và CSRF.
require_once __DIR__ . '/includes/admin_init.php';
require_once __DIR__ . '/../includes/image_overrides.php';

admin_require_auth();

$requestedProductId = null;
$rawProductId = isset($_GET['product_id']) ? trim((string)$_GET['product_id']) : '';
if ($rawProductId !== '' && ctype_digit($rawProductId)) {
    $intId = (int)$rawProductId;
    if ($intId > 0) {
        $requestedProductId = $intId;
    }
}

$requestedProductSlug = null;
$rawSlug = isset($_GET['product_slug']) ? trim((string)$_GET['product_slug']) : '';
if ($rawSlug !== '') {
    $requestedProductSlug = $rawSlug;
}

$focusProductId = $requestedProductId;
$focusProductSlug = $requestedProductSlug;

$focusRequest = trim((string)($_GET['focus'] ?? ''));
if ($focusRequest !== '') {
    if ($focusProductId === null && ctype_digit($focusRequest)) {
        $intFocus = (int)$focusRequest;
        if ($intFocus > 0) {
            $focusProductId = $intFocus;
        }
    } elseif ($focusProductSlug === null) {
        $focusProductSlug = $focusRequest;
    }
}

/**
 * Tạo slug thân thiện từ tên sản phẩm.
 */
function admin_slugify(string $text): string
{
    $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    if ($transliterated !== false) {
        $text = $transliterated;
    }
    $text = strtolower((string)$text);
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim((string)$text, '-');
    return $text ?: 'product-' . uniqid();
}

/**
 * Xử lý upload ảnh và trả về đường dẫn tương đối (uploads/xxx.jpg).
 */
function admin_upload_image(array $file, string $slug): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = null;

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : null;
        if ($finfo) {
            finfo_close($finfo);
        }
    }

    if (!$mime && function_exists('mime_content_type')) {
        $mime = mime_content_type($file['tmp_name']);
    }

    if (isset($mime, $allowed[$mime]) === false) {
        admin_add_flash('Ảnh không hợp lệ (chỉ nhận JPG, PNG, WebP).', 'danger');
        return null;
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        admin_add_flash('Ảnh vượt quá 2MB, vui lòng chọn ảnh nhẹ hơn.', 'danger');
        return null;
    }

    $ext = $allowed[$mime];
    $safeSlug = preg_replace('~[^a-z0-9\-]+~i', '-', $slug);
    $safeSlug = trim((string)$safeSlug, '-');
    if ($safeSlug === '') {
        $safeSlug = 'image';
    }
    $uniquePart = substr(sha1(uniqid((string)mt_rand(), true)), 0, 10);
    $filename = strtolower($safeSlug . '-' . $uniquePart . '.' . $ext);

    $targetDir = realpath(__DIR__ . '/images') ?: (__DIR__ . '/images');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
        admin_add_flash('Không thể tạo thư mục lưu ảnh.', 'danger');
        return null;
    }

    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        admin_add_flash('Không thể lưu ảnh lên máy chủ.', 'danger');
        return null;
    }

    return $filename;
}

function admin_is_valid_image_url(string $url): bool
{
    $trimmed = trim($url);
    if ($trimmed === '' || strlen($trimmed) > 500) {
        return false;
    }
    if (!filter_var($trimmed, FILTER_VALIDATE_URL)) {
        return false;
    }
    $path = parse_url($trimmed, PHP_URL_PATH) ?? '';
    $ext = strtolower((string)pathinfo($path, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        admin_add_flash('Phiên làm việc hết hạn, vui lòng thử lại.', 'danger');
        header('Location: products.php');
        exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stockQty = max(0, (int)($_POST['stock_qty'] ?? 0));
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $isOutOfStockInput = $_POST['is_out_of_stock'] ?? null;
        $isOutOfStock = $stockQty <= 0 ? 1 : ($isOutOfStockInput !== null ? 1 : 0);

        if ($name === '' || $price <= 0 || $categoryId <= 0) {
            admin_add_flash('Hãy nhập tên, giá > 0 và chọn danh mục.', 'danger');
        } else {
            $slug = admin_slugify($name);
            $imageUrlInput = trim((string)($_POST['image_url'] ?? ''));
            $imagePath = null;
            $canInsert = true;
            if ($imageUrlInput !== '') {
                if (!admin_is_valid_image_url($imageUrlInput)) {
                    admin_add_flash('Link ảnh không hợp lệ hoặc không đúng định dạng (JPG, PNG, WebP).', 'danger');
                    $canInsert = false;
                } else {
                    $imagePath = substr($imageUrlInput, 0, 512);
                }
            } elseif (!empty($_FILES['image']['name'])) {
                $imagePath = admin_upload_image($_FILES['image'], $slug);
                if ($imagePath === null) {
                    $canInsert = false;
                }
            }

            if ($canInsert) {
                $stmt = $pdo->prepare('INSERT INTO products (name, slug, description, price, image, stock_qty, is_out_of_stock, category_id, created_at) VALUES (?,?,?,?,?,?,?,?,NOW())');
                $stmt->execute([$name, $slug, $description, $price, $imagePath, $stockQty, $isOutOfStock, $categoryId]);
                $createMessage = $isOutOfStock === 1
                    ? sprintf('Đã thêm "%s" và đánh dấu Hết món.', $name)
                    : 'Đã thêm sản phẩm mới.';
                admin_add_flash($createMessage, 'success');
                admin_add_flash('Đã lưu số lượng món.', 'success');
            }
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $stockQty = max(0, (int)($_POST['stock_qty'] ?? 0));
        $isOutOfStockInput = $_POST['is_out_of_stock'] ?? null;
        $isOutOfStock = $stockQty <= 0 ? 1 : ($isOutOfStockInput !== null ? 1 : 0);

        if ($id <= 0 || $name === '' || $price <= 0 || $categoryId <= 0) {
            admin_add_flash('Dữ liệu không hợp lệ khi cập nhật sản phẩm.', 'danger');
        } else {
            $slug = admin_slugify($name);
            $stmt = $pdo->prepare('SELECT image, is_out_of_stock, stock_qty FROM products WHERE id = ?');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            $previousOutOfStock = (int)($current['is_out_of_stock'] ?? 0) === 1;

            $imageUrlInput = trim((string)($_POST['image_url'] ?? ''));
            $imagePath = $current['image'] ?? null;
            $canUpdate = true;

            if ($imageUrlInput !== '') {
                if (!admin_is_valid_image_url($imageUrlInput)) {
                    admin_add_flash('Link ảnh không hợp lệ hoặc không đúng định dạng (JPG, PNG, WebP).', 'danger');
                    $canUpdate = false;
                } else {
                    $imagePath = substr($imageUrlInput, 0, 512);
                }
            } elseif (!empty($_FILES['image']['name'])) {
                $uploaded = admin_upload_image($_FILES['image'], $slug);
                if ($uploaded === null) {
                    $canUpdate = false;
                } else {
                    $imagePath = $uploaded;
                }
            } elseif (isset($_POST['image_url']) && $imageUrlInput === '' && empty($_FILES['image']['name'])) {
                // Không thay đổi ảnh nếu admin để trống cả hai trường.
            }

            if ($canUpdate) {
                $stmt = $pdo->prepare('UPDATE products SET name=?, slug=?, description=?, price=?, image=?, category_id=?, stock_qty=?, is_out_of_stock=? WHERE id=?');
                $stmt->execute([$name, $slug, $description, $price, $imagePath, $categoryId, $stockQty, $isOutOfStock, $id]);

                if ($isOutOfStock === 1) {
                    admin_add_flash(sprintf('Đã cập nhật trạng thái Hết món cho "%s".', $name), 'warning');
                } elseif ($previousOutOfStock) {
                    admin_add_flash(sprintf('Đã mở lại món "%s".', $name), 'success');
                } else {
                    admin_add_flash(sprintf('Đã cập nhật sản phẩm "%s".', $name), 'success');
                }
                admin_add_flash('Đã lưu số lượng món.', 'success');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$id]);
            admin_add_flash('Đã xóa sản phẩm #' . $id . '.', 'warning');
        }
    }
    header('Location: products.php');
    exit;
}

$products = $pdo->query('
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    ORDER BY p.created_at DESC
')->fetchAll();

$focusTargetFound = false;
if ($focusProductId !== null) {
    foreach ($products as $product) {
        if ((int)$product['id'] === $focusProductId) {
            $focusTargetFound = true;
            break;
        }
    }
}

if (!$focusTargetFound && $focusProductSlug !== null) {
    $targetSlug = strtolower($focusProductSlug);
    foreach ($products as $product) {
        $slug = strtolower((string)($product['slug'] ?? ''));
        if ($slug !== '' && $slug === $targetSlug) {
            $focusProductId = (int)$product['id'];
            $focusTargetFound = true;
            break;
        }
    }
}

if (!$focusTargetFound && ($requestedProductId !== null || $requestedProductSlug !== null || $focusRequest !== '')) {
    admin_add_flash('Không tìm thấy sản phẩm', 'warning');
    $focusProductId = null;
    $focusProductSlug = null;
}

admin_render_header('Sản phẩm', 'products');
?>

<section class="card-panel">
    <div class="section-header">
        <h2>Thêm sản phẩm mới</h2>
        <span class="note-muted">Điền thông tin cơ bản và ảnh đại diện (tùy chọn)</span>
    </div>
    <?php admin_flash(); ?>
    <?php if (!$categories): ?>
        <div class="alert alert-warning mb-0">
            Chưa có danh mục nào. Hãy tạo danh mục tại trang <a href="categories.php" class="pill-button">Danh mục</a>.
        </div>
    <?php else: ?>
        <form method="post" enctype="multipart/form-data" class="admin-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create">
            <div class="form-grid">
                <div>
                    <label for="name">Tên món *</label>
                    <input type="text" id="name" name="name" required placeholder="Burger Bò Phô Mai">
                </div>
                <div>
                    <label for="price">Giá bán (VND) *</label>
                    <input type="number" id="price" name="price" min="1000" step="500" required placeholder="65000">
                </div>
                <div>
                    <label for="stock_qty">Số lượng món *</label>
                    <input type="number" id="stock_qty" name="stock_qty" min="0" step="1" value="0" required>
                </div>
                <div>
                    <label for="category">Danh mục *</label>
                    <select id="category" name="category_id" required>
                        <option value="">-- Chọn danh mục --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="image_url">Link ảnh (tùy chọn)</label>
                    <input type="url" id="image_url" name="image_url" placeholder="https://.../image.jpg" inputmode="url">
                    <small class="note-muted d-block mt-1">Nếu nhập link ảnh thì không cần upload.</small>
                </div>
                <div>
                    <label for="image">Ảnh đại diện</label>
                    <input type="file" id="image" name="image" accept="image/*">
                    <small class="note-muted">Tối đa 2MB, JPG/PNG/WebP</small>
                </div>
                <div class="align-self-end">
                    <div class="form-check form-switch mt-3">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="create-out-of-stock"
                            name="is_out_of_stock"
                            value="1"
                        >
                        <label
                            class="form-check-label"
                            for="create-out-of-stock"
                            title="Khách sẽ không thể đặt món này."
                        >
                            Hết món
                        </label>
                    </div>
                </div>
            </div>
            <div>
                <label for="description">Mô tả</label>
                <textarea id="description" name="description" rows="3" placeholder="Điểm nổi bật của món..."></textarea>
            </div>
            <button type="submit" class="btn-primary align-self-start">Thêm sản phẩm</button>
        </form>
    <?php endif; ?>
</section>

<section class="card-panel">
    <div class="section-header">
        <h2>Danh sách sản phẩm</h2>
        <span class="note-muted">Sắp xếp theo sản phẩm mới nhất</span>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên món</th>
                    <th>Danh mục</th>
                    <th>Giá</th>
                    <th>Tồn kho</th>
                    <th>Trạng thái</th>
                    <th>Ảnh</th>
                    <th>Cập nhật</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <?php
                    $productStockQty = array_key_exists('stock_qty', $product) ? (int)$product['stock_qty'] : null;
                    $productOutOfStock = ((int)($product['is_out_of_stock'] ?? 0) === 1)
                        || ($productStockQty !== null && $productStockQty <= 0);
                ?>
                <tr>
                    <td><?php echo (int)$product['id']; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                        <div class="note-muted smaller"><?php echo htmlspecialchars($product['slug']); ?></div>
                    </td>
                    <td><?php echo htmlspecialchars($product['category_name'] ?? ''); ?></td>
                    <td><?php echo number_format((float)$product['price'], 0, '.', ','); ?> ₫</td>
                    <td>
                        <?php if ($productOutOfStock): ?>
                            <span class="badge danger">Hết món</span>
                        <?php else: ?>
                            <span class="badge info"><?php echo number_format(max(0, (int)$productStockQty)); ?> món</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($productOutOfStock): ?>
                            <span class="badge danger">Đã khóa</span>
                        <?php else: ?>
                            <span class="badge success">Đang bán</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                            $adminImageSrc = ae_product_image_url((int)$product['id'], $product['image'] ?? null);
                        ?>
                        <img src="<?php echo htmlspecialchars($adminImageSrc); ?>" alt="" style="height:48px;border-radius:10px;object-fit:cover;">
                    </td>
                    <td>
                        <details
                            data-product-id="<?php echo (int)$product['id']; ?>"
                            data-product-slug="<?php echo htmlspecialchars((string)($product['slug'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                        >
                            <summary class="pill-button"><?php echo admin_svg('edit'); ?> Sửa</summary>
                            <div style="margin-top:12px;">
                                <form method="post" enctype="multipart/form-data" class="admin-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>">
                                    <div class="form-grid">
                                        <div>
                                            <label>Tên món *</label>
                                            <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                                        </div>
                                        <div>
                                            <label>Giá bán *</label>
                                            <input type="number" name="price" min="1000" step="500" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                                        </div>
                                        <div>
                                            <label>Số lượng món *</label>
                                            <input
                                                type="number"
                                                name="stock_qty"
                                                min="0"
                                                step="1"
                                                value="<?php echo htmlspecialchars((string)max(0, (int)($productStockQty ?? 0))); ?>"
                                                required
                                            >
                                        </div>
                                        <div>
                                            <label>Danh mục *</label>
                                            <select name="category_id" required>
                                                <?php foreach ($categories as $cat): ?>
                                                    <option value="<?php echo (int)$cat['id']; ?>" <?php if ((int)$product['category_id'] === (int)$cat['id']) echo 'selected'; ?>>
                                                        <?php echo htmlspecialchars($cat['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="image-url-<?php echo (int)$product['id']; ?>">Link ảnh (tùy chọn)</label>
                                            <input
                                                type="url"
                                                id="image-url-<?php echo (int)$product['id']; ?>"
                                                name="image_url"
                                                value="<?php echo htmlspecialchars((string)($product['image'] ?? '')); ?>"
                                                placeholder="https://.../image.jpg"
                                                inputmode="url"
                                            >
                                            <small class="note-muted d-block mt-1">Nếu nhập link ảnh thì không cần upload.</small>
                                            <?php
                                                $currentImageUrl = ae_product_image_url((int)$product['id'], $product['image'] ?? null);
                                            ?>
                                            <small class="note-muted d-block mt-1">Ảnh hiện tại: <a href="<?php echo htmlspecialchars($currentImageUrl); ?>" target="_blank" rel="noopener">Xem</a></small>
                                        </div>
                                        <div>
                                            <label>Ảnh mới</label>
                                            <input type="file" name="image" accept="image/*">
                                        </div>
                                        <div class="align-self-end">
                                            <div class="form-check form-switch mt-3">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    id="product-out-<?php echo (int)$product['id']; ?>"
                                                    name="is_out_of_stock"
                                                    value="1"
                                                    <?php if ($productOutOfStock): ?>checked<?php endif; ?>
                                                >
                                                <label
                                                    class="form-check-label"
                                                    for="product-out-<?php echo (int)$product['id']; ?>"
                                                    title="Khách sẽ không thể đặt món này."
                                                >
                                                    Hết món
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label>Mô tả</label>
                                        <textarea name="description" rows="3"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn-primary"><?php echo admin_svg('edit'); ?> Lưu</button>
                                </form>
                                <form method="post" onsubmit="return confirm('Bạn chắc chắn muốn xóa sản phẩm này?');" style="margin-top:10px;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>">
                                    <button type="submit" class="pill-button" style="background:rgba(255,107,107,0.18);border-color:rgba(255,107,107,0.4);color:#ffd4d4;">
                                        <?php echo admin_svg('trash'); ?> Xóa
                                    </button>
                                </form>
                            </div>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($focusProductId !== null || $focusProductSlug !== null): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var focusId = <?php echo $focusProductId !== null ? (int)$focusProductId : 'null'; ?>;
    var focusSlug = <?php echo $focusProductSlug !== null ? json_encode($focusProductSlug, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) : 'null'; ?>;
    var target = null;

    if (focusId !== null) {
        target = document.querySelector('[data-product-id="' + focusId + '"]');
    }
    if (!target && focusSlug) {
        target = document.querySelector('[data-product-slug="' + focusSlug + '"]');
    }
    if (!target) {
        return;
    }

    target.open = true;

    var form = target.querySelector('form.admin-form');
    if (form) {
        var firstField = form.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])');
        if (firstField) {
            try {
                firstField.focus({ preventScroll: true });
            } catch (err) {
                firstField.focus();
            }
        }
        if (typeof form.scrollIntoView === 'function') {
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    } else if (typeof target.scrollIntoView === 'function') {
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    if (window.history && typeof window.history.replaceState === 'function') {
        try {
            var url = new URL(window.location.href);
            url.searchParams.delete('focus');
            url.searchParams.delete('product_id');
            url.searchParams.delete('product_slug');
            window.history.replaceState(null, document.title, url.toString());
        } catch (err) {
            var stripped = window.location.href
                .replace(/([?&])focus=[^&#]*/g, '$1')
                .replace(/([?&])product_id=[^&#]*/g, '$1')
                .replace(/([?&])product_slug=[^&#]*/g, '$1')
                .replace(/[?&]$/, '');
            window.history.replaceState(null, document.title, stripped);
        }
    }
});
</script>
<?php endif; ?>

<?php
admin_render_footer();
