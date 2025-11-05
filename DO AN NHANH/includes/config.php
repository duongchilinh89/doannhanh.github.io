<?php
// === FILE: includes/config.php ===
// Cấu hình kết nối MySQL (phpMyAdmin chỉ là giao diện quản trị cho MySQL).
// Điền thông tin giống như bạn dùng để đăng nhập vào MySQL/phpMyAdmin.
// Có thể override bằng biến môi trường: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_CHARSET

return [
  'db_host' => getenv('DB_HOST') ?: '127.0.0.1', // hoặc hostname MySQL của hosting
  'db_port' => (int)(getenv('DB_PORT') ?: 3306), // cổng mặc định MySQL
  'db_name' => getenv('DB_NAME') ?: 'food_db',
  'db_user' => getenv('DB_USER') ?: 'root',
  'db_pass' => getenv('DB_PASS') ?: '',
  'db_charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
  // Tuỳ chọn PDO nâng cao (có thể bỏ qua)
  'db_options' => [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    // PDO::ATTR_PERSISTENT => true, // bật nếu muốn kết nối persistent (tuỳ môi trường)
  ],
];


