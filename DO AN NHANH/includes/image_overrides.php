<?php
/* === FILE: /includes/image_overrides.php === */

// DÁN LINK ẢNH TRỰC TIẾP Ở ĐÂY
// - Khóa là product_id (số) hoặc để trống và dùng sau khi biết ID.
// - Giá trị là URL ảnh đầy đủ (https://...) hoặc đường dẫn tương đối (uploads/ten-anh.jpg).
// Ví dụ:
//   1 => 'https://cdn.example.com/images/burger-bo-pho-mai.jpg',
//   2 => 'uploads/ga-ran-gion.webp',

$IMAGE_OVERRIDES = [
    // 1 => 'https://cdn.example.com/images/burger.jpg',
    // 2 => 'uploads/ga-ran.jpg',
    // 1 => 'https://cdn.example.com/images/burger.jpg',
    // 2 => 'uploads/ga-ran.jpg',
    // Các mục mẫu dưới đây dùng ảnh minh hoạ từ Unsplash. Bạn có thể
    // thay bằng link CDN của bạn hoặc đường dẫn tương đối trong dự án.
    // Ghi chú: ID ở đây khớp với dữ liệu mẫu trong sql/schema.sql
    // 1. Burger Bò Phô Mai
    1 => 'https://burgerking.vn/media/catalog/product/cache/1/image/1800x/040ec09b1e35df139433887a97daa66f/b/u/burger_b_n_ng_ph_mai_th_t_heo_x_ng_kh_i_whopper_1.jpg',
    // 2. Gà Rán Giòn
    2 => 'https://www.kfc.co.at/img/containers/assets/products/Bucket_30_HotWings-1614788515.jpg/e417df7fd9326098a73565c72e2ffad5.png',
    // 3. Pizza Hải Sản
    3 => 'https://tse2.mm.bing.net/th/id/OIP.yHPJZWqjsfIyYQzgJpc6vgHaHQ?cb=12&rs=1&pid=ImgDetMain&o=7&rm=3',
    // 4. Khoai Tây Chiên
    4 => 'https://doiduavang.vn/wp-content/uploads/2021/04/loi-ich-khi-su-dung-khoai-tay-chien-dong-lanh.jpg',
    // 5. Nước Chanh
    5 => 'https://th.bing.com/th/id/R.661735e1e7551c99603be4008d781bd3?rik=%2b%2bsFU2wuOmJwtg&pid=ImgRaw&r=0',
    // 6. Trà Đào
    6 => 'https://product.hstatic.net/200000140863/product/68.tra_dao_57af0e82545d44e0b421fe6e0051e4b5_1024x1024.png',
];

if (!defined('AE_PRODUCT_IMAGE_BASE_URL')) {
    define('AE_PRODUCT_IMAGE_BASE_URL', '../admin/images/');
}

if (!defined('AE_PRODUCT_IMAGE_FALLBACK')) {
    define('AE_PRODUCT_IMAGE_FALLBACK', '../public/assets/images/sample-1.jpg');
}

/**
 * Chuẩn hóa giá trị ảnh (URL ngoài hoặc tên file nội bộ) về URL hiển thị cuối cùng.
 *
 * @param string|null $value    Giá trị ảnh (URL tuyệt đối hoặc tên file).
 * @param string|null $fallback Đường dẫn fallback (URL tuyệt đối). Mặc định dùng AE_PRODUCT_IMAGE_FALLBACK.
 */
function ae_resolve_product_image(?string $value, ?string $fallback = null): string
{
    $fallbackUrl = $fallback ?? AE_PRODUCT_IMAGE_FALLBACK;
    $candidate = is_string($value) ? trim($value) : '';

    if ($candidate !== '') {
        if (preg_match('#^https?://#i', $candidate)) {
            return $candidate;
        }

        $normalized = str_replace('\\', '/', $candidate);
        $normalized = ltrim($normalized, '/');
        if (strpos($normalized, '/') !== false) {
            if (str_starts_with($normalized, 'uploads/')) {
                return '../' . $normalized;
            }
            if (str_starts_with($normalized, 'admin/')) {
                return '../' . $normalized;
            }
            return '../' . $normalized;
        }

        $basename = basename($normalized);
        if ($basename !== '') {
            return AE_PRODUCT_IMAGE_BASE_URL . rawurlencode($basename);
        }
    }

    if ($fallbackUrl !== null && $fallbackUrl !== '') {
        return $fallbackUrl;
    }

    return AE_PRODUCT_IMAGE_FALLBACK;
}

/**
 * Trả về URL ảnh để hiển thị cho sản phẩm.
 * Ưu tiên: override theo ID -> ảnh từ DB -> fallback mặc định.
 */
function ae_product_image_url($productId, ?string $dbImage, ?string $fallback = null): string
{
    global $IMAGE_OVERRIDES;
    if (isset($IMAGE_OVERRIDES[$productId]) && trim((string)$IMAGE_OVERRIDES[$productId]) !== '') {
        return ae_resolve_product_image($IMAGE_OVERRIDES[$productId], $fallback);
    }

    return ae_resolve_product_image($dbImage, $fallback);
}
