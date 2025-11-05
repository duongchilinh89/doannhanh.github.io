<?php
// === FILE: admin/includes/blog_admin.php ===
// Các helper phục vụ module blog trong khu vực admin.

declare(strict_types=1);

/**
 * Thư mục vật lý chứa ảnh blog (tự động tạo nếu chưa có).
 */
function blog_admin_upload_dir(): string
{
    static $dir;

    if ($dir === null) {
        $root = realpath(__DIR__ . '/..') ?: __DIR__ . '/..';
        $target = $root . '/../uploads/blog';

        if (!is_dir($target) && !mkdir($target, 0775, true) && !is_dir($target)) {
            throw new RuntimeException('Không thể tạo thư mục uploads/blog.');
        }

        $dir = realpath($target) ?: $target;
    }

    return $dir;
}

/**
 * Kiểm tra ảnh có phải file nội bộ uploads/blog hay không.
 */
function blog_admin_is_local_image(?string $image): bool
{
    if (!$image) {
        return false;
    }

    return str_starts_with($image, '/uploads/blog/');
}

/**
 * Xóa file ảnh nội bộ nếu tồn tại.
 */
function blog_admin_delete_local_image(?string $image): void
{
    if (!blog_admin_is_local_image($image)) {
        return;
    }

    $path = blog_admin_upload_dir() . DIRECTORY_SEPARATOR . basename($image);
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Lưu file upload hợp lệ và trả về đường dẫn tương đối (/uploads/blog/xxx.ext) hoặc null nếu lỗi.
 */
function blog_admin_store_uploaded_file(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > 4 * 1024 * 1024) {
        return null;
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $mime = null;
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $file['tmp_name']) ?: null;
            finfo_close($finfo);
        }
    }

    if (!$mime && function_exists('mime_content_type')) {
        $mime = mime_content_type($file['tmp_name']);
    }

    if (!$mime || !isset($allowed[$mime])) {
        return null;
    }

    $ext = $allowed[$mime];
    $unique = bin2hex(random_bytes(6));
    $filename = 'blog-' . $unique . '.' . $ext;

    $targetDir = blog_admin_upload_dir();
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return null;
    }

    return '/uploads/blog/' . $filename;
}
