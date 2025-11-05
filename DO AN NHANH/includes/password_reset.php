<?php
// === FILE: includes/password_reset.php ===
// Helper functions for issuing and validating password reset tokens.

require_once __DIR__ . '/auth.php';

/**
 * Xoá các token đã hết hạn để giữ bảng gọn gàng.
 */
function password_reset_cleanup(PDO $pdo): void
{
    static $lastRun = 0;
    $now = time();
    if ($now - $lastRun < 60) {
        return; // tránh dọn dẹp liên tục trong cùng request.
    }
    $lastRun = $now;
    $pdo->exec('DELETE FROM password_resets WHERE (expires_at < UTC_TIMESTAMP()) OR used_at IS NOT NULL');
}

/**
 * Tạo token khôi phục mật khẩu và trả về chuỗi raw để gửi cho người dùng.
 *
 * @return string Raw token (64 hex chars) cần gửi kèm đường dẫn reset_password.php?token=...
 */
function password_reset_issue(PDO $pdo, string $userType, int $userId, string $email, int $ttlMinutes = 30): string
{
    $userType = $userType === 'admin' ? 'admin' : 'user';
    password_reset_cleanup($pdo);

    $token = bin2hex(random_bytes(32)); // 256-bit token
    $hash = hash('sha256', $token);
    $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
        ->modify("+{$ttlMinutes} minutes")
        ->format('Y-m-d H:i:s');

    // Mỗi người chỉ giữ 1 token có hiệu lực tại một thời điểm.
    $stmt = $pdo->prepare('DELETE FROM password_resets WHERE user_type = :type AND user_id = :id');
    $stmt->execute([
        ':type' => $userType,
        ':id' => $userId,
    ]);

    $stmt = $pdo->prepare('
        INSERT INTO password_resets (user_type, user_id, email, token_hash, expires_at)
        VALUES (:type, :user_id, :email, :token_hash, :expires_at)
    ');
    $stmt->execute([
        ':type' => $userType,
        ':user_id' => $userId,
        ':email' => $email,
        ':token_hash' => $hash,
        ':expires_at' => $expiresAt,
    ]);

    return $token;
}

/**
 * Tìm token hợp lệ cho người dùng/admin dựa trên raw token.
 */
function password_reset_lookup(PDO $pdo, string $token, string $userType): ?array
{
    $token = trim($token);
    if ($token === '') {
        return null;
    }
    $userType = $userType === 'admin' ? 'admin' : 'user';
    password_reset_cleanup($pdo);

    $hash = hash('sha256', $token);
    $stmt = $pdo->prepare('
        SELECT *
        FROM password_resets
        WHERE token_hash = :hash
          AND user_type = :type
        LIMIT 1
    ');
    $stmt->execute([
        ':hash' => $hash,
        ':type' => $userType,
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    if (!empty($row['used_at'])) {
        return null;
    }
    if (!empty($row['expires_at'])) {
        try {
            $expires = new DateTimeImmutable($row['expires_at'], new DateTimeZone('UTC'));
        } catch (Throwable $e) {
            $expires = false;
        }
        if (!$expires || $expires->getTimestamp() < time()) {
            $pdo->prepare('DELETE FROM password_resets WHERE id = ?')->execute([$row['id']]);
            return null;
        }
    }
    return $row;
}

/**
 * Đánh dấu token đã được dùng.
 */
function password_reset_mark_used(PDO $pdo, int $resetId): void
{
    $stmt = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
    $stmt->execute([$resetId]);
}
