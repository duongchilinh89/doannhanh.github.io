<?php
// === FILE: includes/blog_model.php ===
// Các hàm thao tác với bảng blogs sử dụng PDO.

declare(strict_types=1);

/**
 * Lấy toàn bộ bài blog mới nhất trước.
 *
 * @return array<int, array<string, mixed>>
 */
function blog_all(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT * FROM blogs ORDER BY id DESC');
    return $stmt->fetchAll();
}

/**
 * Lấy một bài blog theo ID.
 */
function blog_find(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM blogs WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row !== false ? $row : null;
}

/**
 * Tạo bài blog mới.
 *
 * @return int ID bản ghi mới.
 */
function blog_create(PDO $pdo, string $title, string $content, string $image): int
{
    $stmt = $pdo->prepare('INSERT INTO blogs (title, content, image) VALUES (:title, :content, :image)');
    $stmt->execute([
        ':title'   => $title,
        ':content' => $content,
        ':image'   => $image,
    ]);

    return (int)$pdo->lastInsertId();
}

/**
 * Cập nhật bài blog.
 *
 * @param string|null $imageOrNull Đường dẫn ảnh mới. null nếu giữ ảnh hiện tại.
 */
function blog_update(PDO $pdo, int $id, string $title, string $content, ?string $imageOrNull): bool
{
    if ($imageOrNull === null) {
        $stmt = $pdo->prepare('UPDATE blogs SET title = :title, content = :content WHERE id = :id');
        return $stmt->execute([
            ':id'      => $id,
            ':title'   => $title,
            ':content' => $content,
        ]);
    }

    $stmt = $pdo->prepare('UPDATE blogs SET title = :title, content = :content, image = :image WHERE id = :id');
    return $stmt->execute([
        ':id'      => $id,
        ':title'   => $title,
        ':content' => $content,
        ':image'   => $imageOrNull,
    ]);
}

/**
 * Xóa bài blog theo ID.
 */
function blog_delete(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM blogs WHERE id = :id');
    return $stmt->execute([':id' => $id]);
}

/**
 * Lấy đường dẫn ảnh đã chuẩn hóa (fallback ảnh mặc định).
 */
function blog_image_url(?string $image): string
{
    $trimmed = trim((string)($image ?? ''));
    if ($trimmed === '') {
        return '../assets/default-blog.jpg';
    }

    if (preg_match('~^https?://~i', $trimmed)) {
        return $trimmed;
    }

    if (str_starts_with($trimmed, '../')) {
        return $trimmed;
    }

    $normalized = ltrim(str_replace('\\', '/', $trimmed), '/');

    if (str_starts_with($normalized, 'uploads/')) {
        return '../' . $normalized;
    }

    if (str_starts_with($normalized, 'admin/') || str_starts_with($normalized, 'public/')) {
        return '../' . $normalized;
    }

    return '../' . $normalized;
}

/**
 * Xác định ảnh có phải đường dẫn bên ngoài hay không.
 */
function blog_is_external_image(?string $image): bool
{
    if (!$image) {
        return false;
    }

    return (bool)preg_match('~^https?://~i', $image);
}
