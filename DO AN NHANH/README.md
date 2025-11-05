# Đồ Ăn Nhanh — PHP + MySQL + Bootstrap

Dự án website bán đồ ăn nhanh: Frontend (Bootstrap 5), Backend (PHP 8, PDO, prepared statements), Database (MySQL). Có giỏ hàng session, thanh toán giả, và trang Admin quản lý sản phẩm/đơn hàng.

## Cấu trúc thư mục

```
project-root/
├─ public/
│  ├─ index.php
│  ├─ menu.php
│  ├─ product.php
│  ├─ cart.php
│  ├─ cart_action.php
│  ├─ checkout.php
│  └─ assets/
│     ├─ css/style.css
│     ├─ js/main.js
│     └─ images/
│        ├─ sample-1.jpg (placeholder)
│        └─ README.txt
├─ admin/
│  ├─ login.php
│  ├─ logout.php
│  ├─ dashboard.php
│  ├─ products.php
│  └─ orders.php
├─ includes/
│  ├─ config.php
│  ├─ db.php
│  ├─ header.php
│  ├─ footer.php
│  ├─ auth.php
│  ├─ csrf.php
│  └─ .htaccess (chặn truy cập)
├─ uploads/
│  ├─ .htaccess (chặn thực thi PHP)
│  └─ README.txt
├─ sql/
│  └─ schema.sql
└─ README.md
```

## Yêu cầu hệ thống

- PHP 8+
- MySQL 5.7+/8+
- XAMPP/MAMP/LAMP

## Hướng dẫn cài đặt (XAMPP)

1) Tạo database và import schema
- Mở phpMyAdmin: http://localhost/phpmyadmin
- Tạo DB mới: `food_db`
- Import file: `sql/schema.sql`

2) Cấu hình kết nối DB
- Mở file `includes/config.php` và cập nhật:
  - `db_host`, `db_name`, `db_user`, `db_pass`
- Mặc định XAMPP: user `root`, pass rỗng

3) Phân quyền thư mục uploads
- Đảm bảo thư mục `uploads/` ghi được bởi web server
  - Windows: Properties → Security → cấp quyền ghi cho IIS_IUSRS/Users (tùy môi trường)
  - Linux/Mac: `chmod 775 uploads` (hoặc 777 khi dev cục bộ)

4) Chạy dự án
- Đặt toàn bộ thư mục vào `htdocs/DO ANH NHANH`
- Mở: `http://localhost/DO%20ANH%20NHANH/public/`

5) Tài khoản admin mặc định
- Email: `admin@example.com`
- Mật khẩu: `password`
- Có thể đổi trong DB hoặc tự tạo thêm tài khoản (password_hash PHP)

## Sử dụng

- Trang chủ: `public/index.php`
- Menu: `public/menu.php` (phân trang, lọc danh mục)
- Chi tiết: `public/product.php?id=...`
- Giỏ hàng: `public/cart.php` (AJAX thêm/cập nhật/xóa)
- Thanh toán: `public/checkout.php` (lưu đơn với status `pending`)
- Admin:
  - Login: `admin/login.php`
  - Dashboard: `admin/dashboard.php`
  - Sản phẩm: `admin/products.php` (CRUD + upload ảnh; kiểm tra mime/ext/kích thước)
  - Đơn hàng: `admin/orders.php` (đổi trạng thái: pending, preparing, completed)

## Bảo mật & Thực hành tốt

- Tất cả truy vấn sử dụng PDO prepared statements (tránh SQL injection)
- XSS: escape output bằng `htmlspecialchars`
- Admin login: `password_hash` + `password_verify`
- CSRF: token cho form admin (đặc biệt thao tác xóa/cập nhật)
- Upload: giới hạn mime type (jpg/png/webp), đuôi hợp lệ, kích thước ≤ 2MB, chặn thực thi PHP trong `uploads/.htaccess`

## FRONTEND (HTML/CSS/JS)

- Bootstrap 5 CDN
- Font: Google Font Montserrat
- Màu chủ đạo: nền đen, điểm nhấn vàng (`--brand-yellow`)
- `public/assets/css/style.css`: style responsive, card món, badge giá, hover
- `public/assets/js/main.js`: fetch/AJAX giỏ hàng, toast, validate checkout
- Ảnh: dùng `public/assets/images/sample-1.jpg` (placeholder). Hãy thay bằng ảnh thật trong thư mục `public/assets/images/` hoặc dùng đường dẫn upload trong DB (`products.image`).

## BACKEND (PHP)

- `includes/db.php`: khởi tạo PDO + session, helper `cart_count()`
- `includes/auth.php`: login/logout, kiểm tra session admin
- `includes/csrf.php`: tạo/kiểm tra token
- `admin/*`: các trang quản trị có `require_admin()`
- `public/cart_action.php`: endpoint POST cho giỏ hàng (add/update/remove), trả JSON
- `public/checkout.php`: form + lưu orders và order_items bằng transaction, status mặc định `pending`

## Snippet .htaccess (tùy chọn)

Nếu muốn đặt webroot ở project root và rewrite sang `public/`, bạn có thể tham khảo snippet sau (có thể không cần trên XAMPP nếu truy cập trực tiếp thư mục `public/`):

```
RewriteEngine On
RewriteRule ^$ public/ [L]
RewriteRule (.*) public/$1 [L]
```

Đã kèm theo:
- `includes/.htaccess`: chặn truy cập trực tiếp
- `uploads/.htaccess`: chặn thực thi PHP

## Lưu ý

- Dự án dùng session cho giỏ hàng. Nếu cần scale, xem xét chuyển sang DB/Redis.
- Dùng prepared statements mọi nơi để tránh SQL injection.
- Kiểm tra và thay thế ảnh placeholder.
