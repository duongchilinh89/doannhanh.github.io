<?php
// === FILE: includes/account.php ===
// Helper functions for customer account pages.

require_once __DIR__ . '/auth.php';

function account_customers_supported(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'customers'");
        $cache = (bool)$stmt->fetch(PDO::FETCH_NUM);
    } catch (Throwable $e) {
        $cache = false;
    }
    return $cache;
}

function account_orders_has_user(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE 'user_id'");
        $cache = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $cache = false;
    }
    return $cache;
}

function account_require_login(string $loginPathRelative = 'login.php', string $message = 'Vui lòng đăng nhập để truy cập trang này'): array
{
    auth_start_session();
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        $_SESSION['login_notice'] = [
            'type' => 'warning',
            'message' => $message,
        ];
        header('Location: ' . $loginPathRelative);
        exit;
    }

    return $_SESSION['user'];
}

function account_take_login_notice(): ?array
{
    auth_start_session();
    $notice = $_SESSION['login_notice'] ?? null;
    unset($_SESSION['login_notice']);
    return $notice;
}

function account_add_flash(string $message, string $type = 'info'): void
{
    auth_start_session();
    $_SESSION['account_flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function account_take_flashes(): array
{
    auth_start_session();
    $flashes = $_SESSION['account_flash'] ?? [];
    unset($_SESSION['account_flash']);
    return $flashes;
}

function account_refresh_session(PDO $pdo, int $userId): void
{
    auth_start_session();

    $stmt = $pdo->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $_SESSION['user'] = buildUserSession($row);
    }
}

function account_fetch_user(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, email, role, password_hash, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user ?: null;
}

function account_fetch_customer(PDO $pdo, int $userId): ?array
{
    if (!account_customers_supported($pdo)) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM customers WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    return $customer ?: null;
}

function account_save_customer(PDO $pdo, int $userId, array $data): void
{
    if (!account_customers_supported($pdo)) {
        return;
    }

    $existing = account_fetch_customer($pdo, $userId);
    if ($existing) {
        $stmt = $pdo->prepare('
            UPDATE customers
            SET full_name = :full_name,
                phone = :phone,
                address = :address,
                avatar = :avatar,
                updated_at = NOW()
            WHERE user_id = :user_id
        ');
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO customers (full_name, phone, address, avatar, user_id, created_at, updated_at)
            VALUES (:full_name, :phone, :address, :avatar, :user_id, NOW(), NOW())
        ');
    }

    $stmt->execute([
        ':full_name' => $data['full_name'] ?? null,
        ':phone' => $data['phone'] ?? null,
        ':address' => $data['address'] ?? null,
        ':avatar' => $data['avatar'] ?? null,
        ':user_id' => $userId,
    ]);
}

function account_recent_orders(PDO $pdo, int $userId, int $limit = 5): array
{
    if (!account_orders_has_user($pdo)) {
        return [];
    }

    $stmt = $pdo->prepare('
        SELECT id, total_price, status, created_at
        FROM orders
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT ?
    ');
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function account_all_orders(PDO $pdo, int $userId): array
{
    if (!account_orders_has_user($pdo)) {
        return [];
    }

    $stmt = $pdo->prepare('
        SELECT id, total_price, status, payment_method, created_at
        FROM orders
        WHERE user_id = ?
        ORDER BY created_at DESC
    ');
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function account_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Đang xử lý',
        'preparing' => 'Đang chuẩn bị',
        'dang_giao' => 'Đang giao',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
        default => 'Không xác định',
    };
}

function account_status_badge_class(string $status): string
{
    return match ($status) {
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger',
        'dang_giao' => 'bg-info text-dark',
        default => 'bg-warning text-dark',
    };
}
