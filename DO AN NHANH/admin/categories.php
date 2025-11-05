<?php
// === FILE: admin/categories.php ===
// Quản lý danh mục sản phẩm cho cửa hàng fastfood.
require_once __DIR__ . '/includes/admin_init.php';

admin_require_auth();

/**
 * Sinh slug thân thiện cho danh mục.
 */
function category_slugify(string $text): string
{
    $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    if ($transliterated !== false) {
        $text = $transliterated;
    }
    $text = strtolower((string)$text);
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim((string)$text, '-');
    return $text ?: 'category-' . uniqid();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        admin_add_flash('Phiên làm việc hết hạn, vui lòng thử lại.', 'danger');
        header('Location: categories.php');
        exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            admin_add_flash('Tên danh mục không được để trống.', 'danger');
        } else {
            $slug = category_slugify($name);
            $stmt = $pdo->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)');
            $stmt->execute([$name, $slug]);
            admin_add_flash('Đã thêm danh mục mới.', 'success');
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if ($id <= 0 || $name === '') {
            admin_add_flash('Không thể cập nhật danh mục.', 'danger');
        } else {
            $slug = category_slugify($name);
            $stmt = $pdo->prepare('UPDATE categories SET name = ?, slug = ? WHERE id = ?');
            $stmt->execute([$name, $slug, $id]);
            admin_add_flash('Đã cập nhật danh mục.', 'success');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
                $stmt->execute([$id]);
                admin_add_flash('Đã xóa danh mục.', 'warning');
            } catch (PDOException $e) {
                admin_add_flash('Không thể xóa: còn sản phẩm thuộc danh mục này.', 'danger');
            }
        }
    }
    header('Location: categories.php');
    exit;
}

$categories = $pdo->query('SELECT id, name, slug FROM categories ORDER BY name ASC')->fetchAll();

admin_render_header('Danh mục', 'categories');
?>

<section class="card-panel">
    <div class="section-header">
        <h2>Thêm danh mục</h2>
        <span class="note-muted">Sử dụng để nhóm các món ăn (Burger, Đồ uống...)</span>
    </div>
    <?php admin_flash(); ?>
    <form method="post" class="admin-form" style="max-width:500px;">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create">
        <div>
            <label for="category_name">Tên danh mục *</label>
            <input type="text" id="category_name" name="name" required placeholder="Burger">
        </div>
        <button type="submit" class="btn-primary">Thêm</button>
    </form>
</section>

<section class="card-panel">
    <div class="section-header">
        <h2>Danh sách danh mục</h2>
        <span class="note-muted">Click vào từng danh mục để chỉnh sửa</span>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên</th>
                    <th>Slug</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td><?php echo (int)$category['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($category['name']); ?></strong></td>
                    <td class="note-muted smaller"><?php echo htmlspecialchars($category['slug']); ?></td>
                    <td>
                        <details>
                            <summary class="pill-button">Sửa</summary>
                            <div style="margin-top:10px;">
                                <form method="post" class="admin-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?php echo (int)$category['id']; ?>">
                                    <div>
                                        <label>Tên danh mục *</label>
                                        <input type="text" name="name" value="<?php echo htmlspecialchars($category['name']); ?>" required>
                                    </div>
                                    <button type="submit" class="btn-primary"><?php echo admin_svg('edit'); ?> Lưu</button>
                                </form>
                                <form method="post" onsubmit="return confirm('Xóa danh mục sẽ ảnh hưởng tới sản phẩm liên quan. Bạn chắc chắn?');" style="margin-top:10px;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$category['id']; ?>">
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

<?php
admin_render_footer();
