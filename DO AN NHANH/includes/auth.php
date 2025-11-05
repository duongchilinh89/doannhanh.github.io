<?php
/* === FILE: /includes/auth.php === */

// Authentication helper utilities for admin/customer access control.
// This file assumes PDO connection and configuration are handled elsewhere.

// Safely start session if not already started
function auth_start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Kiểm tra bảng có tồn tại trong CSDL hiện tại hay không.
 */
function auth_table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }
    try {
        $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1');
        $stmt->execute([$table]);
        $cache[$table] = (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        $cache[$table] = false;
    }
    return $cache[$table];
}

/**
 * Trả về tên bảng admin hiện có (ưu tiên `admins`, fallback `admin`).
 */
function auth_admin_table(PDO $pdo): string {
    static $tableName = null;
    if ($tableName !== null) {
        return $tableName;
    }
    foreach (['admins', 'admin'] as $candidate) {
        if (auth_table_exists($pdo, $candidate)) {
            $tableName = $candidate;
            return $tableName;
        }
    }
    // Nếu chưa có bảng, mặc định theo schema mới (`admins`)
    $tableName = 'admins';
    return $tableName;
}

/**
 * Kiểm tra bảng users có cột role để hỗ trợ schema cũ.
 */
function auth_users_has_role(PDO $pdo): bool {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $stmt = $pdo->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? LIMIT 1');
        $stmt->execute(['users', 'role']);
        $cache = (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        $cache = false;
    }
    return $cache;
}

// Check if a user session exists
function isLoggedIn(): bool {
    auth_start_session();
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

// Check if current user is admin
function isAdmin(): bool {
    auth_start_session();
    return isset($_SESSION['user']) && isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
}

// Protect admin pages. Redirects to admin/login.php (relative) if not admin
function checkAdmin(): void {
    auth_start_session();
    if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
        header('Location: login.php');
        exit;
    }
}

// Optional: redirect logged-in users away from auth pages
function redirectIfAuthenticated(): void {
    auth_start_session();
    if (isset($_SESSION['user'])) {
        if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
            // from public pages, admin dashboard is one level up
            header('Location: ../admin/dashboard.php');
            exit;
        }
        // from public auth pages, go to public index
        header('Location: index.php');
        exit;
    }
}

// Build a standard session payload from a DB row
function buildUserSession(array $userRow, ?string $roleOverride = null): array {
    return [
        'id' => (int)$userRow['id'],
        'name' => $userRow['name'],
        'email' => $userRow['email'],
        'role' => $roleOverride ?? ($userRow['role'] ?? 'customer'),
        'created_at' => $userRow['created_at'] ?? null,
    ];
}

// Escape output safely
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ===== Backward-compatible admin helpers used by existing admin pages =====

// Ensure admin session exists or redirect to admin/login.php in current dir
function require_admin(): void {
    auth_start_session();
    if (isset($_SESSION['user']) && isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
        $_SESSION['admin'] = true; // keep legacy flag in sync
        return;
    }
    if (!empty($_SESSION['admin'])) {
        return; // legacy admin flag present
    }
    header('Location: login.php');
    exit;
}

// Admin login by email/password against admins table
function login_admin(PDO $pdo, string $email, string $password): bool {
    auth_start_session();

    $user = null;
    $roleOverride = 'admin';
    $passwordColumn = 'password_hash';
    $targetTable = auth_admin_table($pdo);

    // Ưu tiên bảng admins/admin
    if (auth_table_exists($pdo, $targetTable)) {
        try {
            $stmt = $pdo->prepare("SELECT id, name, email, password_hash, created_at FROM {$targetTable} WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $user = $row;
            }
        } catch (PDOException $e) {
            // ignore để fallback users
        }
    }

    if (!$user && auth_users_has_role($pdo)) {
        // Backward compatibility: bảng users với role = admin
        $targetTable = 'users';
        try {
            $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, created_at FROM users WHERE email = ? AND role = "admin" LIMIT 1');
            $stmt->execute([$email]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $user = $row;
                $roleOverride = $row['role'] ?? 'admin';
            }
        } catch (PDOException $e) {
            return false;
        }
    }

    if (!$user) {
        return false;
    }

    $hash = (string)$user[$passwordColumn];

    // Chuẩn: so khớp bằng password_verify
    if (!password_verify($password, $hash)) {
        // Hỗ trợ dữ liệu cũ lưu plain-text: nếu khớp thì tự động băm lại
        if (hash_equals($hash, $password)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $hash = $newHash;
            $stmt = $pdo->prepare("UPDATE {$targetTable} SET {$passwordColumn} = ? WHERE id = ?");
            $stmt->execute([$newHash, (int)$user['id']]);
            $user[$passwordColumn] = $newHash;
        } else {
            return false;
        }
    }

    session_regenerate_id(true);
    $_SESSION['user'] = buildUserSession($user, $roleOverride);
    $_SESSION['admin'] = true; // legacy flag for existing templates
    return true;
}

// Admin logout clears both new and legacy flags
function logout_admin(): void {
    auth_start_session();
    unset($_SESSION['user']);
    unset($_SESSION['admin']);
}
