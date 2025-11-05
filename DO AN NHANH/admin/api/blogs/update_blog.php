<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/admin_init.php';
require_once __DIR__ . '/../../../includes/blog_model.php';
require_once __DIR__ . '/../../includes/blog_admin.php';

header('Content-Type: application/json; charset=utf-8');

try {
    admin_require_auth();
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    return;
}

if (!csrf_verify()) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'CSRF token không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    return;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$title = trim((string)($_POST['title'] ?? ''));
$content = trim((string)($_POST['content'] ?? ''));
$imageUrlInput = trim((string)($_POST['image_url'] ?? ''));

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Thiếu ID bài viết.'], JSON_UNESCAPED_UNICODE);
    return;
}

if ($title === '' || $content === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Vui lòng nhập tiêu đề và nội dung.'], JSON_UNESCAPED_UNICODE);
    return;
}

$current = blog_find($pdo, $id);
if (!$current) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Không tìm thấy bài viết.'], JSON_UNESCAPED_UNICODE);
    return;
}

$imageOverride = null;

try {
    $hasUpload = !empty($_FILES['image_file']) && is_uploaded_file($_FILES['image_file']['tmp_name'] ?? '');
    if ($hasUpload) {
        $uploaded = blog_admin_store_uploaded_file($_FILES['image_file']);
        if ($uploaded === null) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Ảnh tải lên không hợp lệ (JPG, PNG, WebP, tối đa 4MB).'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $imageOverride = $uploaded;
    } elseif ($imageUrlInput !== '') {
        if (!filter_var($imageUrlInput, FILTER_VALIDATE_URL)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Đường dẫn ảnh không hợp lệ.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $ext = strtolower((string)pathinfo(parse_url($imageUrlInput, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Ảnh phải có định dạng JPG, JPEG, PNG hoặc WEBP.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $imageOverride = $imageUrlInput;
    } elseif (isset($_POST['image_url']) && $imageUrlInput === '') {
        // Người dùng xóa nội dung ảnh thủ công -> giữ nguyên ảnh cũ.
        $imageOverride = null;
    }

    if (!blog_update($pdo, $id, $title, $content, $imageOverride)) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Không thể cập nhật bài viết.'], JSON_UNESCAPED_UNICODE);
        return;
    }

    if ($imageOverride !== null && blog_admin_is_local_image($current['image'] ?? null)) {
        blog_admin_delete_local_image($current['image']);
    }

    echo json_encode(['ok' => true, 'id' => $id], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Lỗi máy chủ: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
