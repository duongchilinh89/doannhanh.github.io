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
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Thiếu ID bài viết.'], JSON_UNESCAPED_UNICODE);
    return;
}

$current = blog_find($pdo, $id);
if (!$current) {
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE); // đã xóa hoặc không tồn tại
    return;
}

if (!blog_delete($pdo, $id)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Không thể xóa bài viết.'], JSON_UNESCAPED_UNICODE);
    return;
}

if (blog_admin_is_local_image($current['image'] ?? null)) {
    blog_admin_delete_local_image($current['image']);
}

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
