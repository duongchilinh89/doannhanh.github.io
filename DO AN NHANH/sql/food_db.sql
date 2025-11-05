-- === FILE: sql/fastfood.sql ===
-- Bộ schema và dữ liệu mẫu hoàn chỉnh cho dự án FastFood/AEFOOD.
-- Chạy script này trong MySQL (CLI, phpMyAdmin, Adminer, v.v.) để khởi tạo cơ sở dữ liệu từ đầu.

DROP DATABASE IF EXISTS food_db;
CREATE DATABASE food_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE food_db;

SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS image_overrides;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS blogs;
DROP TABLE IF EXISTS blog_posts;
DROP TABLE IF EXISTS blog_categories;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_admins_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role_id INT NOT NULL,
  role ENUM('admin','customer','staff') NOT NULL DEFAULT 'customer',
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  address TEXT,
  status ENUM('active','inactive','banned') NOT NULL DEFAULT 'active',
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_type ENUM('user','admin') NOT NULL,
  user_id INT NULL,
  email VARCHAR(150) NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_password_resets_email (email),
  INDEX idx_password_resets_expires (expires_at)
) ENGINE=InnoDB;
-- Bảng thông tin khách hàng mở rộng
DROP TABLE IF EXISTS customers;
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  full_name VARCHAR(100),
  phone VARCHAR(20),
  address TEXT,
  avatar VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_customers_users FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(120) NOT NULL UNIQUE,
  setting_value TEXT,
  value_type ENUM('string','number','boolean','json') NOT NULL DEFAULT 'string',
  description VARCHAR(255),
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description VARCHAR(255),
    display_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  ) ENGINE=InnoDB;
  
  CREATE TABLE blogs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    image VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  description TEXT,
  price DECIMAL(12,2) NOT NULL,
  image VARCHAR(512),
  stock_qty INT NOT NULL DEFAULT 0,
  is_out_of_stock TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_products_category (category_id),
  INDEX idx_products_created (created_at),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE image_overrides (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  image_url VARCHAR(255) NOT NULL,
  alt_text VARCHAR(255),
  source VARCHAR(255),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_image_overrides_product (product_id),
  CONSTRAINT fk_image_overrides_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  session_token CHAR(36) NULL,
  status ENUM('active','converted','abandoned') NOT NULL DEFAULT 'active',
  total_items INT NOT NULL DEFAULT 0,
  total_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_carts_session (session_token),
  INDEX idx_carts_user (user_id),
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cart_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL,
  line_total DECIMAL(12,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_cart_items_cart (cart_id),
  INDEX idx_cart_items_product (product_id),
  CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  cart_id INT NULL,
  customer_name VARCHAR(150) NOT NULL,
  customer_email VARCHAR(150) NOT NULL,
  phone VARCHAR(30),
  address TEXT NOT NULL,
  note TEXT,
  total_price DECIMAL(12,2) NOT NULL,
  payment_method ENUM('cod','card','ewallet') NOT NULL DEFAULT 'cod',
  payment_status ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  status ENUM('pending','preparing','dang_giao','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_orders_status (status),
  INDEX idx_orders_created (created_at),
  INDEX idx_orders_user (user_id),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_orders_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  product_name VARCHAR(200) NOT NULL,
  product_slug VARCHAR(220),
  qty INT NOT NULL DEFAULT 1,
  price DECIMAL(12,2) NOT NULL,
  line_total DECIMAL(12,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_order_items_order (order_id),
  INDEX idx_order_items_product (product_id),
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ===== DỮ LIỆU MẪU =====

INSERT INTO roles (name, slug, description) VALUES
('Quản trị viên', 'admin', 'Toàn quyền quản lý hệ thống'),
('Khách hàng', 'customer', 'Người dùng đặt món và thanh toán'),
('Nhân viên', 'staff', 'Nhân sự xử lý đơn hàng và nội dung');

INSERT INTO admins (role_id, name, email, password_hash, status, created_at) VALUES
(1, 'Administrator', 'admin@aefood.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9r3XG8KZf6x5w5v7vY1QeW', 'active', NOW());

INSERT INTO users (role_id, role, name, email, password_hash, phone, address, status, created_at) VALUES
(1, 'admin', 'Minh Quản Trị', 'minh.admin@aefood.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9r3XG8KZf6x5w5v7vY1QeW', '0987000111', '98 Nguyễn Đình Chiểu, Quận 1, TP.HCM', 'active', NOW()),
(2, 'customer', 'Nguyễn Văn A', 'user1@aefood.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9r3XG8KZf6x5w5v7vY1QeW', '0901234567', '123 Đường Hoa Mai, Quận Phú Nhuận, TP.HCM', 'active', NOW()),
(2, 'customer', 'Trần Thị B', 'user2@aefood.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9r3XG8KZf6x5w5v7vY1QeW', '0912345678', '456 Phan Xích Long, Quận Phú Nhuận, TP.HCM', 'active', NOW()),
(3, 'staff', 'Lê Quốc C', 'staff@aefood.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9r3XG8KZf6x5w5v7vY1QeW', '0933456789', 'Kho trung tâm AEFOOD, Thủ Đức, TP.HCM', 'active', NOW());

INSERT INTO settings (setting_key, setting_value, value_type, description) VALUES
('site_name', 'AEFOOD FastFood', 'string', 'Tên thương hiệu hiển thị trên website'),
('support_email', 'support@aefood.vn', 'string', 'Email hỗ trợ khách hàng'),
('default_currency', 'VND', 'string', 'Mã tiền tệ được sử dụng cho giá bán'),
('delivery_fee', '15000', 'number', 'Phí giao hàng mặc định nội thành');

INSERT INTO categories (name, slug, description, display_order, created_at) VALUES
('Bánh mì kẹp', 'banh-mi-kep', 'Bánh mì kẹp nóng giòn cho mọi thời điểm', 10, NOW()),
('Burger', 'burger', 'Burger đặc trưng với nhiều lớp topping', 20, NOW()),
('Pizza', 'pizza', 'Pizza nướng lò với nhiều loại nhân', 30, NOW()),
('Ăn nhanh', 'an-nhanh', 'Món ăn nhanh tiện lợi', 40, NOW()),
('Taco', 'taco', 'Taco cảm hứng Mexico', 50, NOW()),
('Mì Ý', 'mi-y', 'Các biến tấu pasta chuẩn Ý', 60, NOW()),
('Salad', 'salad', 'Salad tươi theo mùa', 70, NOW()),
('Cơm hộp', 'com-hop', 'Cơm hộp đậm đà hương vị Việt', 80, NOW()),
('Gà rán', 'ga-ran', 'Gà rán giòn rụm', 90, NOW()),
('Ăn kèm', 'an-kem', 'Món ăn kèm và khai vị', 100, NOW()),
('Ăn vặt', 'an-vat', 'Quầy món ăn vặt phong phú', 110, NOW()),
('Đồ uống', 'do-uong', 'Đồ uống mát lạnh và cà phê', 120, NOW()),
('Tráng miệng', 'trang-mieng', 'Tráng miệng ngọt dịu', 130, NOW()),
('Ăn nhẹ', 'an-nhe', 'Món ăn nhẹ cho buổi chiều', 140, NOW()),
('Bữa sáng', 'bua-sang', 'Combo bữa sáng đầy năng lượng', 150, NOW()),
('Sandwich', 'sandwich', 'Sandwich kẹp nhân đặc biệt', 160, NOW());

INSERT INTO products (category_id, name, slug, description, price, image, stock_qty, is_out_of_stock, is_active, created_at) VALUES
(2, 'Burger Bò Phô Mai', 'burger-bo-pho-mai', 'Burger bò với phô mai tan chảy.', 65000.00, NULL, 50, 0, 1, NOW()),
(9, 'Gà Rán Giòn', 'ga-ran-gion', 'Miếng gà rán giòn rụm, tẩm ướp 12 loại gia vị.', 45000.00, NULL, 50, 0, 1, NOW()),
(3, 'Pizza Hải Sản', 'pizza-hai-san', 'Pizza topping hải sản tươi ngon với phô mai kéo sợi.', 120000.00, NULL, 50, 0, 1, NOW()),
(10, 'Khoai Tây Chiên', 'khoai-tay-chien', 'Khoai tây chiên vàng ruộm dùng kèm sốt đặc chế.', 30000.00, NULL, 50, 0, 1, NOW()),
(12, 'Nước Chanh', 'nuoc-chanh', 'Đồ uống giải khát mát lạnh từ chanh tươi.', 20000.00, NULL, 50, 0, 1, NOW()),
(12, 'Trà Đào', 'tra-dao', 'Trà đào hương vị đậm đà với miếng đào giòn.', 25000.00, NULL, 50, 0, 1, NOW()),
(1, 'Bánh Mì Bò Nướng Mật Ong', 'banh-mi-bo-nuong-mat-ong', 'Bánh mì kẹp bò nướng sốt mật ong thơm lừng.', 52000.00, 'https://tse2.mm.bing.net/th/id/OIP.bA4TPdFWfyrC9ziKWBqhKAHaHa?cb=12&w=996&h=996&rs=1&pid=ImgDetMain&o=7&rm=3', 50, 0, 1, NOW()),
(2, 'Burger Cá Phi Lê Sả', 'burger-ca-phile-lemongrass', 'Burger nhân cá phi lê chiên giòn, hương sả chanh nhẹ.', 69000.00, 'https://images.unsplash.com/photo-1561758033-d89a9ad46330?auto=format&fit=crop&w=800&q=80', 50, 0, 1, NOW()),
(3, 'Pizza Thập Cẩm', 'pizza-thap-cam', 'Đế mỏng giòn, thập cẩm topping phong phú.', 135000.00, 'https://images7.alphacoders.com/596/596343.jpg', 50, 0, 1, NOW()),
(4, 'Hotdog Phô Mai', 'hotdog-pho-mai', 'Xúc xích nóng kèm sốt phô mai béo ngậy.', 42000.00, 'https://lcfoods.vn/wp-content/uploads/2022/03/Xuc-xich-pho-mai-beo-ngay-e1648546598126.png', 50, 0, 1, NOW()),
(5, 'Taco Bò Kiểu Mexico', 'taco-bo-kieu-mexico', 'Taco bò xào sốt cay kiểu Mexico, rau salsa tươi.', 68000.00, 'https://songkhoe.medplus.vn/wp-content/uploads/2020/05/banh-taco-cuon-thit-bo-1.png', 50, 0, 1, NOW()),
(6, 'Mì Ý Hải Sản Sốt Cream', 'mi-y-hai-san-sot-cream', 'Mì Ý sốt kem béo kèm tôm mực tươi.', 99000.00, 'https://tse4.mm.bing.net/th/id/OIP.hn1cZ2D2WNbGup-CJxK-DQHaEK?cb=12&rs=1&pid=ImgDetMain&o=7&rm=3', 50, 0, 1, NOW()),
(7, 'Salad Cá Hồi Avocado', 'salad-ca-hoi-ava', 'Cá hồi xông khói, bơ sáp, xốt chanh dây nhẹ.', 115000.00, 'https://chefstudio.vn/uploads/r/cach-lam-ca-hoi-sot-chanh-leo-thom-ngon.jpg', 50, 0, 1, NOW()),
(8, 'Cơm Gà Xối Mỡ', 'com-ga-xoi-mo', 'Cơm trắng, gà chiên nước mắm và dưa chua.', 65000.00, 'https://i.ytimg.com/vi/KRvoSqtxqeE/maxresdefault.jpg', 50, 0, 1, NOW()),
(1, 'Bánh Mì Thịt Nướng Sa Tế', 'banh-mi-thit-nuong-sa-te', 'Thịt nướng thơm, sa tế cay, đồ chua giòn.', 39000.00, 'https://happyfood.vn/wp-content/uploads/2023/02/qFAFDFDF.png', 50, 0, 1, NOW()),
(9, 'Gà Popcorn Sốt Mật Ong', 'ga-popcorn-sot-mat-ong', 'Gà popcorn giòn rụm, sốt mật ong chua ngọt.', 57000.00, 'https://tse3.mm.bing.net/th/id/OIP.l17_Wjf-reNxpJW35KVj8QHaE7?cb=12&w=800&h=532&rs=1&pid=ImgDetMain&o=7&rm=3', 50, 0, 1, NOW()),
(10, 'Khoai Tây Lắc Rong Biển', 'khoai-tay-lac-rong-bien', 'Khoai tây lắc bột rong biển đậm vị.', 36000.00, 'https://down-vn.img.susercontent.com/file/vn-11134207-7r98o-lzcpq58dxkf513', 50, 0, 1, NOW()),
(11, 'Bánh Gạo Cay Hàn Quốc', 'banh-gao-cay-han-quoc', 'Tteokbokki sốt gochujang cay ngọt hấp dẫn.', 49000.00, 'https://th.bing.com/th/id/R.bbae1b0738d7319d730faa32bfc1a3d9?rik=dxGaL1N%2bHKROjQ&riu=http%3a%2f%2fwww.phucthinhfood.com%2fuploads%2ftiny_uploads%2f1448081940006_8244909.jpg&ehk=imTVoUNiEtjUVoL4DmO3P8mlhNx%2bBI8ma%2bY%2fP3zTCIY%3d&risl=&pid=ImgRaw&r=0', 50, 0, 1, NOW()),
(12, 'Trà Sữa Matcha Trân Châu', 'tra-sua-matcha-tran-chau', 'Matcha thanh mát, trân châu mềm dai.', 45000.00, 'https://th.bing.com/th/id/R.e0566c4bbb2eb62b5b8015d34a27c07c?rik=Jh2I2F%2fvzo9K5g&pid=ImgRaw&r=0', 50, 0, 1, NOW()),
(12, 'Sinh Tố Xoài Sữa Chua', 'sinh-to-xoai-sua-chua', 'Xoài chín xay cùng sữa chua mát lạnh.', 39000.00, 'https://tse3.mm.bing.net/th/id/OIP.rVCPAcwq2InK2JcEAyjhIAHaE-?cb=12&rs=1&pid=ImgDetMain&o=7&rm=3', 50, 0, 1, NOW()),
(12, 'Nước Ép Dưa Hấu Bạc Hà', 'nuoc-ep-dua-hau-bac-ha', 'Nước ép dưa hấu cùng lá bạc hà tươi sảng khoái.', 35000.00, 'https://file.hstatic.net/1000394081/article/nuoc-ep-dua-hau-mix-tao_d3243f4b8f7849949d383bfaf24a1715.jpg', 50, 0, 1, NOW()),
(13, 'Kem Ý Gelato Vani', 'kem-y-gelato-vani', 'Gelato vani chuẩn Ý, mềm mượt.', 32000.00, 'https://dayphache.edu.vn/wp-content/uploads/2015/05/kem-y-gelato.jpg', 50, 0, 1, NOW()),
(13, 'Bánh Lava Socola', 'banh-lava-socola', 'Bánh lava nhân socola chảy, dùng nóng.', 52000.00, 'https://tse2.mm.bing.net/th/id/OIP.mWkdyIB00HHDRKWroNcU8QHaFa?cb=12&w=1080&h=790&rs=1&pid=ImgDetMain&o=7&rm=3', 50, 0, 1, NOW()),
(14, 'Bánh Phở Cuốn Tôm', 'banh-pho-cuon-tom', 'Bánh phở cuốn tôm, rau thơm và nước chấm.', 59000.00, 'https://th.bing.com/th/id/R.7b1c09e386d67dd21abeefad2c08d9ca?rik=LWCcNqyJApB%2fQg&pid=ImgRaw&r=0', 50, 0, 1, NOW()),
(15, 'Bánh Mì Ốp La Đặc Biệt', 'banh-mi-op-la-dac-biet', 'Ốp la lòng đào, pate, chả, dưa leo và tương ớt.', 37000.00, 'https://product.hstatic.net/200000915807/product/bm_opla_8847c2f03b184e1b845b604fa9aa115c_1024x1024.png', 50, 0, 1, NOW()),
(16, 'Sandwich Cá Ngừ Olive', 'sandwich-ca-ngu-olive', 'Cá ngừ trộn sốt mayo, olive và xà lách.', 48000.00, 'https://cdn.tgdd.vn/2021/11/CookRecipe/Avatar/com-tron-ca-ngu-sot-mayonaise-thumbnail.jpg', 50, 0, 1, NOW());

INSERT INTO image_overrides (product_id, image_url, alt_text, source) VALUES
(1, 'https://burgerking.vn/media/catalog/product/cache/1/image/1800x/040ec09b1e35df139433887a97daa66f/b/u/burger_b_n_ng_ph_mai_th_t_heo_x_ng_kh_i_whopper_1.jpg', 'Ảnh override Burger Bò Phô Mai', 'burgerking.vn'),
(2, 'https://www.kfc.co.at/img/containers/assets/products/Bucket_30_HotWings-1614788515.jpg/e417df7fd9326098a73565c72e2ffad5.png', 'Ảnh override Gà Rán Giòn', 'kfc.co.at'),
(3, 'https://tse2.mm.bing.net/th/id/OIP.yHPJZWqjsfIyYQzgJpc6vgHaHQ?cb=12&rs=1&pid=ImgDetMain&o=7&rm=3', 'Ảnh override Pizza Hải Sản', 'bing.com'),
(4, 'https://doiduavang.vn/wp-content/uploads/2021/04/loi-ich-khi-su-dung-khoai-tay-chien-dong-lanh.jpg', 'Ảnh override Khoai Tây Chiên', 'doiduavang.vn'),
(5, 'https://th.bing.com/th/id/R.661735e1e7551c99603be4008d781bd3?rik=%2b%2bsFU2wuOmJwtg&pid=ImgRaw&r=0', 'Ảnh override Nước Chanh', 'bing.com'),
(6, 'https://product.hstatic.net/200000140863/product/68.tra_dao_57af0e82545d44e0b421fe6e0051e4b5_1024x1024.png', 'Ảnh override Trà Đào', 'hstatic.net');

INSERT INTO carts (user_id, session_token, status, total_items, total_price, created_at, updated_at) VALUES
(2, '11111111-2222-3333-4444-555555555555', 'converted', 4, 178000.00, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO cart_items (cart_id, product_id, qty, unit_price, line_total, created_at, updated_at) VALUES
(1, 7, 1, 52000.00, 52000.00, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 19, 2, 45000.00, 90000.00, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 17, 1, 36000.00, 36000.00, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO orders (user_id, cart_id, customer_name, customer_email, phone, address, note, total_price, payment_method, payment_status, status, created_at, updated_at) VALUES
(2, 1, 'Nguyễn Văn A', 'user1@aefood.vn', '0901234567', '123 Đường Hoa Mai, Quận Phú Nhuận, TP.HCM', 'Giao trong khung giờ 11h-12h, gọi trước 5 phút.', 178000.00, 'cod', 'paid', 'completed', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(3, NULL, 'Trần Thị B', 'user2@aefood.vn', '0912345678', '456 Phan Xích Long, Quận Phú Nhuận, TP.HCM', 'Ít đá cho phần nước ép.', 219000.00, 'card', 'paid', 'preparing', DATE_SUB(NOW(), INTERVAL 6 HOUR), NOW()),
(NULL, NULL, 'Phạm Hoàng D', 'guest@example.com', '0977008899', '789 Nguyễn Văn Quá, Quận 12, TP.HCM', 'Khách thanh toán qua ví, vui lòng chuẩn bị tiền lẻ trả lại.', 82000.00, 'ewallet', 'unpaid', 'pending', NOW(), NOW());

INSERT INTO order_items (order_id, product_id, product_name, product_slug, qty, price, line_total, created_at) VALUES
(1, 7, 'Bánh Mì Bò Nướng Mật Ong', 'banh-mi-bo-nuong-mat-ong', 1, 52000.00, 52000.00, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 19, 'Trà Sữa Matcha Trân Châu', 'tra-sua-matcha-tran-chau', 2, 45000.00, 90000.00, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 17, 'Khoai Tây Lắc Rong Biển', 'khoai-tay-lac-rong-bien', 1, 36000.00, 36000.00, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 8, 'Burger Cá Phi Lê Sả', 'burger-ca-phile-lemongrass', 1, 69000.00, 69000.00, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(2, 13, 'Salad Cá Hồi Avocado', 'salad-ca-hoi-ava', 1, 115000.00, 115000.00, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(2, 21, 'Nước Ép Dưa Hấu Bạc Hà', 'nuoc-ep-dua-hau-bac-ha', 1, 35000.00, 35000.00, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(3, 16, 'Gà Popcorn Sốt Mật Ong', 'ga-popcorn-sot-mat-ong', 1, 57000.00, 57000.00, NOW()),
(3, 6, 'Trà Đào', 'tra-dao', 1, 25000.00, 25000.00, NOW());

INSERT INTO blogs (title, content, image, created_at) VALUES
('Thảo mộc tươi nâng tầm hương vị AEFOOD',
'Trong hành trình mang đến bữa ăn hoàn hảo cho khách hàng, AEFOOD luôn chú trọng vào từng nguyên liệu, đặc biệt là các loại thảo mộc tươi. Mỗi sáng sớm, đội ngũ bếp của chúng tôi lựa chọn những bó rau thơm được hái mới trong ngày — từ húng quế, ngò rí, thì là cho đến hương thảo và bạc hà. 
Thảo mộc không chỉ là gia vị, mà còn là linh hồn của món ăn, giúp đánh thức vị giác và mang lại cảm giác thanh mát, tự nhiên.  
Để giữ trọn hương vị nguyên bản, AEFOOD áp dụng quy trình bảo quản lạnh ngay sau khi sơ chế, đảm bảo lá rau vẫn giữ được màu xanh mướt và mùi thơm đặc trưng khi đến tay thực khách.  
Đội ngũ đầu bếp cũng nghiên cứu tỉ mỉ cách phối hợp các loại thảo mộc theo mùa, nhằm mang lại trải nghiệm hương vị cân bằng nhất. Dù là món nướng, món súp hay salad, hương vị tươi mới của thảo mộc luôn là điểm nhấn làm nên bản sắc ẩm thực riêng của AEFOOD.',
'https://daubepgiadinh.vn/wp-content/uploads/2018/04/hinh-cac-loai-thao-moc.jpg',
DATE_SUB(NOW(), INTERVAL 5 DAY)),

('Bí quyết tối ưu thực đơn cuối tuần',
'Cuối tuần là khoảng thời gian để gia đình quây quần, và AEFOOD mong muốn giúp bạn tận hưởng những bữa ăn ấm cúng mà không cần tốn nhiều công sức. Đội ngũ bếp của chúng tôi đã xây dựng thực đơn “Family Combo” gồm những món ăn giàu dinh dưỡng, dễ chế biến nhưng vẫn đảm bảo hương vị tuyệt hảo.  
Từ thịt nướng mật ong thơm lừng, salad ngũ sắc giòn mát, đến nước ép trái cây tươi mát, tất cả đều được chuẩn bị theo công thức riêng của AEFOOD. Chúng tôi thiết kế các combo theo khẩu phần tiêu chuẩn cho 2-4 người, giúp tiết kiệm thời gian nấu nướng mà vẫn đầy đủ dinh dưỡng.  
Mỗi món ăn trong combo đều được chọn lựa nguyên liệu tươi mới, đóng gói cẩn thận và có hướng dẫn hâm nóng nhanh trong vài phút. Với AEFOOD, cuối tuần của bạn sẽ trở nên nhẹ nhàng hơn, khi chỉ cần vài thao tác đơn giản là có ngay bữa ăn nóng hổi, trọn vị yêu thương.',
'https://media.assettype.com/healthday-en%2F2024-11-18%2Fw1norcej%2FAdobeStock518290248.jpeg?w=1200&ar=40%3A21&auto=format%2Ccompress&ogImage=true&mode=crop&enlarge=true&overlay=false&overlay_position=bottom&overlay_width=100',
DATE_SUB(NOW(), INTERVAL 2 DAY)),

('Câu chuyện ly trà đào chữ ký',
'Từ những ngày đầu, AEFOOD luôn mong muốn tạo ra những thức uống mang đậm dấu ấn riêng. Ly trà đào chữ ký chính là kết tinh của hàng chục lần thử nghiệm tỉ mỉ của đội ngũ Barista.  
Chúng tôi sử dụng đào chín tự nhiên, ngâm cùng mật ong rừng và trà ô long được ủ đúng nhiệt độ để giữ lại vị thanh ngọt tự nhiên. Hương quế nhẹ, thoang thoảng, giúp cân bằng vị ngọt và mang đến cảm giác dễ chịu khi thưởng thức.  
Đặc biệt, mỗi ly trà được làm lạnh nhanh để giữ độ giòn của miếng đào, cùng hương thơm nhẹ đặc trưng. Không chỉ là thức uống, trà đào AEFOOD còn là biểu tượng của tinh thần sáng tạo – sự hòa quyện giữa truyền thống Á Đông và phong cách hiện đại.  
Ly trà đào chữ ký đã trở thành lựa chọn quen thuộc của hàng ngàn khách hàng, là “người bạn” không thể thiếu trong những ngày nắng ấm hay khi muốn thư giãn giữa nhịp sống bận rộn.',
'https://png.pngtree.com/thumb_back/fw800/background/20241104/pngtree-refreshing-iced-tea-with-peaches-image_16511900.jpg',
NOW()),

('Burger phô mai tan chảy – niềm vui của vị giác',
'Chiếc burger phô mai AEFOOD được tạo nên từ sự kết hợp hoàn hảo giữa lớp bánh mì mềm, nhân thịt bò tươi xay nhuyễn và phô mai cheddar tan chảy béo ngậy. Từng lớp nguyên liệu được sắp xếp tỉ mỉ để mang lại sự hài hòa giữa vị mặn, ngọt và béo.  
Đầu bếp của chúng tôi chú trọng đến từng chi tiết nhỏ — từ việc nướng bánh đúng nhiệt độ, cho đến canh thời điểm phô mai tan vừa đủ để phủ đều lên miếng thịt. Khi cắn một miếng, bạn sẽ cảm nhận được sự hòa quyện trọn vẹn: vị ngọt của thịt, mùi thơm của bơ, và lớp phô mai tan ra nơi đầu lưỡi.  
Mỗi phần burger đều được chế biến ngay sau khi nhận đơn để đảm bảo hương vị tươi mới. Thêm một chút khoai tây chiên vàng giòn và nước ngọt mát lạnh, bạn đã có một bữa ăn hoàn chỉnh mang đậm phong cách AEFOOD.',
'https://png.pngtree.com/background/20230614/original/pngtree-large-cheeseburger-burger-is-sitting-on-a-dark-background-picture-image_3497046.jpg',
DATE_SUB(NOW(), INTERVAL 1 DAY)),

('Món tráng miệng ngọt ngào với hương vị Việt',
'Ẩm thực Việt Nam luôn ẩn chứa những nét tinh tế mà AEFOOD mong muốn tôn vinh trong từng món ăn. Bộ sưu tập tráng miệng mới của chúng tôi là sự hòa quyện giữa hương vị truyền thống và phong cách hiện đại.  
Từ bánh flan cốt dừa, chè xoài cốm non đến kem sầu riêng mini, mỗi món đều được chế biến thủ công, đảm bảo độ ngọt thanh tự nhiên và mùi thơm đặc trưng. Nguyên liệu được chọn lọc kỹ càng từ các vùng miền nổi tiếng, mang lại cảm giác thân thuộc nhưng vẫn mới lạ.  
Đội ngũ đầu bếp AEFOOD còn sáng tạo thêm các phiên bản “dessert art” – trình bày món tráng miệng theo phong cách nhà hàng 5 sao, vừa đẹp mắt vừa tinh tế. Chúng tôi tin rằng, một chút ngọt ngào cuối bữa sẽ giúp khách hàng cảm nhận trọn vẹn hạnh phúc trong từng khoảnh khắc.',
'https://foto.hrsstatic.com/fotos/0/2/1024/680/80/000000/http://foto-origin.hrsstatic.com/foto/dms/423086/AMADEUS/1274c6c9aa5d41588d568314598464f7.jpeg/0566ec4cf18e3acf4967254bd86692a8/512%2C340/6/WINDSOR_HOTEL_TAICHUNG-Taichung-Restaurant-13-423086.jpg',
DATE_SUB(NOW(), INTERVAL 3 DAY)),

('Hành trình bếp xanh – giữ vững tinh thần bền vững',
'Tại AEFOOD, chúng tôi tin rằng ẩm thực không chỉ là nghệ thuật của hương vị mà còn là trách nhiệm với môi trường. “Bếp xanh” là triết lý mà toàn bộ đội ngũ AEFOOD theo đuổi – từ việc chọn nguồn nguyên liệu, quy trình chế biến, cho đến cách đóng gói sản phẩm.  
Chúng tôi ưu tiên sử dụng nguyên liệu từ các nhà cung cấp địa phương, giảm thiểu tối đa quãng đường vận chuyển để tiết kiệm năng lượng. Bao bì được làm từ vật liệu tái chế, thân thiện với môi trường và có thể phân hủy tự nhiên.  
Ngoài ra, AEFOOD áp dụng mô hình “zero waste kitchen”, tái sử dụng phần thừa từ quá trình chế biến cho các món ăn sáng tạo khác. Không chỉ dừng ở đó, mỗi nhân viên AEFOOD đều được khuyến khích mang theo ly, hộp cá nhân khi đi làm.  
Chúng tôi tin rằng, từng hành động nhỏ mỗi ngày sẽ góp phần tạo nên sự thay đổi lớn – vì một tương lai xanh hơn, sạch hơn và tốt đẹp hơn cho tất cả.',
'https://digiticket.vn/blog/wp-content/uploads/2021/05/nha-hang-bep-quan-2-1.jpg',
DATE_SUB(NOW(), INTERVAL 4 DAY));


