<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_init.php';
require_once __DIR__ . '/../includes/blog_model.php';
require_once __DIR__ . '/includes/blog_admin.php';

admin_require_auth();

/**
 * Chuẩn hóa dữ liệu blog trước khi trả về frontend.
 *
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function admin_blog_present(array $row): array
{
    $image = blog_image_url($row['image'] ?? null);
    $createdAt = $row['created_at'] ?? null;

    try {
        $dt = $createdAt ? new DateTimeImmutable((string)$createdAt) : new DateTimeImmutable('now');
    } catch (Exception $e) {
        $dt = new DateTimeImmutable('now');
    }

    $content = (string)($row['content'] ?? '');
    $excerpt = trim(preg_replace('/\s+/', ' ', strip_tags($content)) ?? '');
    if (function_exists('mb_strimwidth')) {
        $excerpt = (string)mb_strimwidth($excerpt, 0, 160, '…', 'UTF-8');
    } else {
        $excerpt = substr($excerpt, 0, 157) . (strlen($excerpt) > 157 ? '…' : '');
    }

    return [
        'id' => (int)$row['id'],
        'title' => (string)$row['title'],
        'content' => $content,
        'image' => $image,
        'created_at' => $dt->format('Y-m-d H:i:s'),
        'created_at_display' => $dt->format('d/m/Y'),
        'excerpt' => $excerpt,
        'is_external_image' => blog_is_external_image($image),
    ];
}

if (($_GET['ajax'] ?? '') === 'list') {
    header('Content-Type: application/json; charset=utf-8');
    $items = array_map('admin_blog_present', blog_all($pdo));
    echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    exit;
}

$blogs = array_map('admin_blog_present', blog_all($pdo));
$csrfToken = csrf_token(); // đảm bảo token tồn tại cho JS.

admin_render_header('Quản lý Blog', 'blog', ['assets/css/blog.css']);
?>

<div class="admin-blog-page">
<section class="admin-section">
  <div class="section-header">
    <div>
      <h2 class="section-title">Module Blog</h2>
      <p class="section-subtitle text-muted">Tạo, chỉnh sửa và xóa bài viết hiển thị ở trang công khai.</p>
    </div>
  </div>
  <div id="blog-alerts" class="alert-stack"></div>
  <div class="admin-card">
    <h3 class="card-title">Thêm bài viết mới</h3>
    <form id="blog-create-form" class="admin-form" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <div class="form-grid">
        <div>
          <label for="blog-title" class="form-label">Tiêu đề</label>
          <input id="blog-title" name="title" type="text" class="form-control" placeholder="Tiêu đề bài viết" required>
        </div>
        <div>
          <label for="blog-image-url" class="form-label">Hoặc đường dẫn ảnh</label>
          <input id="blog-image-url" name="image_url" type="url" class="form-control" placeholder="https://example.com/image.jpg">
          <small class="note-muted d-block mt-1">Nhập URL nếu bạn muốn dùng ảnh ngoài Internet.</small>
        </div>
      </div>
      <div class="form-grid">
        <div>
          <label for="blog-content" class="form-label">Nội dung</label>
          <textarea id="blog-content" name="content" rows="6" class="form-control" placeholder="Nội dung bài viết" required></textarea>
        </div>
        <div>
          <label class="form-label">Ảnh tải lên</label>
          <input name="image_file" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
          <small class="note-muted d-block mt-1">Ưu tiên ảnh JPG, PNG hoặc WebP &lt;= 4MB.</small>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn-primary"><?php echo admin_svg('plus'); ?> Lưu bài viết</button>
      </div>
    </form>
  </div>
</section>

<section class="admin-section">
  <div class="section-header">
    <div>
      <h3 class="section-title">Danh sách bài viết</h3>
      <p class="text-muted mb-0">Ảnh, tiêu đề, ngày đăng và thao tác cập nhật nhanh.</p>
    </div>
  </div>
  <div id="blog-list" class="blog-grid"></div>
</section>
</div>

<?php
$jsCsrf = json_encode($csrfToken, JSON_UNESCAPED_UNICODE);
$jsBlogs = json_encode($blogs, JSON_UNESCAPED_UNICODE);

$inlineScript = <<<JS
(function () {
  const csrfToken = {$jsCsrf};
  let blogItems = {$jsBlogs} || [];

  const listEl = document.querySelector('#blog-list');
  const createForm = document.querySelector('#blog-create-form');
  const alertsEl = document.querySelector('#blog-alerts');

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function renderBlogList(items) {
    blogItems = Array.isArray(items) ? items : [];
    if (!blogItems.length) {
      listEl.innerHTML = '<div class="empty-state">Chưa có bài viết nào. Hãy thêm bài viết đầu tiên!</div>';
      return;
    }

    listEl.innerHTML = blogItems.map(function (item) {
      const image = escapeHtml(item.image);
      const title = escapeHtml(item.title);
      const metaDate = escapeHtml(item.created_at_display || '');
      const excerpt = escapeHtml(item.excerpt || '');
      const content = escapeHtml(item.content || '');

      const sourceLabel = item.is_external_image ? 'Ảnh ngoài' : 'Ảnh nội bộ';

      return `
        <article class="blog-card" data-blog-id="\${item.id}">
          <img src="\${image}" alt="Ảnh blog">
          <div class="blog-meta">
            <span>\${metaDate}</span>
            <span>\${sourceLabel}</span>
          </div>
          <h4>\${title}</h4>
          <p class="text-muted">\${excerpt}</p>
          <div class="blog-actions">
            <button type="button" class="btn-ghost" data-action="toggle-edit" data-blog-id="\${item.id}">Sửa</button>
            <button type="button" class="btn-danger-soft" data-action="delete" data-blog-id="\${item.id}">Xóa</button>
          </div>
          <form class="blog-edit-form admin-form" data-blog-id="\${item.id}" hidden enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="\${csrfToken}">
            <input type="hidden" name="id" value="\${item.id}">
            <div>
              <label>Tiêu đề</label>
              <input type="text" name="title" required class="form-control" value="\${title}">
            </div>
            <div>
              <label>Nội dung</label>
              <textarea name="content" rows="6" required class="form-control">\${content}</textarea>
            </div>
            <div>
              <label>Đường dẫn ảnh</label>
              <input type="url" name="image_url" class="form-control" placeholder="https://example.com/image.jpg">
              <small class="note-muted d-block mt-1">Để trống để giữ nguyên ảnh hiện tại.</small>
            </div>
            <div>
              <label>Ảnh mới</label>
              <input type="file" name="image_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div class="form-actions">
              <button type="submit" class="btn-primary">Lưu thay đổi</button>
            </div>
          </form>
        </article>
      `;
    }).join('');
  }

  function showAlert(type, message) {
    if (!alertsEl) return;
    const div = document.createElement('div');
    div.className = 'alert alert-' + (type === 'error' ? 'danger' : type);
    div.textContent = message;
    alertsEl.appendChild(div);
    setTimeout(function () {
      div.remove();
    }, 4000);
  }

  function reloadList() {
    fetch('blog.php?ajax=list', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok) {
          renderBlogList(data.items || []);
        }
      })
      .catch(function () {
        showAlert('danger', 'Không thể tải danh sách blog.');
      });
  }

  if (createForm) {
    createForm.addEventListener('submit', function (event) {
      event.preventDefault();
      const formData = new FormData(createForm);
      fetch('api/blogs/create_blog.php', {
        method: 'POST',
        body: formData,
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data && data.ok) {
            createForm.reset();
            showAlert('success', 'Đã tạo bài viết mới.');
            reloadList();
          } else {
            showAlert('error', data.error || 'Không thể tạo bài viết.');
          }
        })
        .catch(function () {
          showAlert('error', 'Không thể tạo bài viết.');
        });
    });
  }

  listEl.addEventListener('click', function (event) {
    const target = event.target;
    if (!(target instanceof HTMLElement)) return;
    const blogId = target.getAttribute('data-blog-id');
    if (!blogId) return;

    if (target.matches('[data-action="toggle-edit"]')) {
      const form = listEl.querySelector('.blog-edit-form[data-blog-id="' + blogId + '"]');
      if (form) {
        if (form.hasAttribute('hidden')) {
          form.removeAttribute('hidden');
        } else {
          form.setAttribute('hidden', '');
        }
      }
    }

    if (target.matches('[data-action="delete"]')) {
      if (!confirm('Bạn chắc chắn muốn xóa bài viết này?')) {
        return;
      }
      const formData = new FormData();
      formData.append('csrf_token', csrfToken);
      formData.append('id', blogId);
      fetch('api/blogs/delete_blog.php', {
        method: 'POST',
        body: formData,
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data && data.ok) {
            showAlert('success', 'Đã xóa bài viết.');
            reloadList();
          } else {
            showAlert('error', data.error || 'Không thể xóa bài viết.');
          }
        })
        .catch(function () {
          showAlert('error', 'Không thể xóa bài viết.');
        });
    }
  });

  listEl.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('blog-edit-form')) {
      return;
    }
    event.preventDefault();
    const formData = new FormData(form);
    if (!formData.get('csrf_token')) {
      formData.append('csrf_token', csrfToken);
    }
    fetch('api/blogs/update_blog.php', {
      method: 'POST',
      body: formData,
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.ok) {
          showAlert('success', 'Đã cập nhật bài viết.');
          form.setAttribute('hidden', '');
          reloadList();
        } else {
          showAlert('error', data.error || 'Không thể cập nhật bài viết.');
        }
      })
      .catch(function () {
        showAlert('error', 'Không thể cập nhật bài viết.');
      });
  });

  // Khởi tạo danh sách ban đầu
  renderBlogList(blogItems);
})();
JS;

admin_render_footer([], $inlineScript);
