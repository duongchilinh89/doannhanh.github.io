<?php
// === FILE: includes/db.php ===
// Khởi tạo PDO + session
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$cfg = require __DIR__ . '/config.php';

$host = $cfg['db_host'] ?? '127.0.0.1';
$port = (int)($cfg['db_port'] ?? 3306);
$name = $cfg['db_name'] ?? '';
$user = $cfg['db_user'] ?? '';
$pass = $cfg['db_pass'] ?? '';
$charset = $cfg['db_charset'] ?? 'utf8mb4';
$options = $cfg['db_options'] ?? [];
// Defaults nếu chưa được cung cấp trong config
$defaults = [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES => false,
];
$options = $options + $defaults; // giữ ưu tiên cho options do người dùng cấu hình

$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

try {
  $pdo = new PDO($dsn, $user, $pass, $options);
  // Luôn bật chế độ báo lỗi dạng exception để dễ debug sự cố kết nối/truy vấn.
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
  http_response_code(500);
  die('Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra includes/config.php (host, port, user, pass, db_name).');
}

// Helper: đếm số lượng món trong giỏ
function cart_count(): int {
  $count = 0;
  if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
      if (is_array($item)) {
        $count += max(0, (int)($item['qty'] ?? 0));
      } else {
        $count += (int)$item;
      }
    }
  }
  return $count;
}
