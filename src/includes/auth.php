<?php
/**
 * Authentication & Role-Based Access Control (RBAC) Module
 * JWT Cookie-Based Session System (httponly = false)
 */

require_once __DIR__ . '/db.php';

function init_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 86400,
            'path' => '/',
            'httponly' => false, // Set to false per lab requirement
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

// Start session automatically for flash messages / cart
init_session();

/**
 * JWT Helper Functions (HS256)
 */
function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string {
    return base64_decode(strtr($data, '-_', '+/'));
}

function generate_jwt(array $payload): string {
    $secret = JWT_SECRET;
    $header = base64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload['iat'] = time();
    $payload['exp'] = time() + (86400 * 7); // 7 days expiration
    $payloadEncoded = base64url_encode(json_encode($payload));
    $signature = base64url_encode(hash_hmac('sha256', "$header.$payloadEncoded", $secret, true));
    return "$header.$payloadEncoded.$signature";
}

function decode_jwt(string $token): ?array {
    $secret = JWT_SECRET;
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    list($header, $payload, $signature) = $parts;

    $validSig = base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
    if (!hash_equals($validSig, $signature)) return null;

    $data = json_decode(base64url_decode($payload), true);
    if (!is_array($data)) return null;
    if (isset($data['exp']) && $data['exp'] < time()) return null;

    return $data;
}

function set_jwt_cookie(string $cookieName, string $jwtToken): void {
    setcookie($cookieName, $jwtToken, [
        'expires'  => time() + (86400 * 7),
        'path'     => '/',
        'domain'   => '',
        'secure'   => false,
        'httponly' => false, // HttpOnly set to false per user request
        'samesite' => 'Lax'
    ]);
    $_COOKIE[$cookieName] = $jwtToken;
}

function clear_jwt_cookie(string $cookieName): void {
    setcookie($cookieName, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'domain'   => '',
        'secure'   => false,
        'httponly' => false, // HttpOnly set to false per user request
        'samesite' => 'Lax'
    ]);
    unset($_COOKIE[$cookieName]);
}

/**
 * User Authentication Helpers (JWT Cookie)
 */
function login_user(int $userId, string $username): void {
    $jwt = generate_jwt([
        'user_id'  => $userId,
        'username' => $username,
        'role'     => 'user'
    ]);
    set_jwt_cookie('user_token', $jwt);
}

function logout_user(): void {
    clear_jwt_cookie('user_token');
    unset($_SESSION['user_id'], $_SESSION['username']);
}

function is_user_logged_in(): bool {
    $token = $_COOKIE['user_token'] ?? '';
    if (empty($token)) return false;
    $payload = decode_jwt($token);
    return !empty($payload['user_id']);
}

function get_current_user_data(): ?array {
    $token = $_COOKIE['user_token'] ?? '';
    if (empty($token)) return null;
    $payload = decode_jwt($token);
    if (empty($payload['user_id'])) return null;

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$payload['user_id']]);
    return $stmt->fetch() ?: null;
}

function require_user(): void {
    if (!is_user_logged_in()) {
        header("Location: /login.php");
        //exit;
    }
}

/**
 * Admin Authentication Helpers (JWT Cookie)
 */
function login_admin(int $adminId, string $username): void {
    $jwt = generate_jwt([
        'admin_id' => $adminId,
        'username' => $username,
        'role'     => 'admin'
    ]);
    set_jwt_cookie('admin_token', $jwt);
}

function logout_admin(): void {
    clear_jwt_cookie('admin_token');
    unset($_SESSION['admin_id'], $_SESSION['admin_username']);
}

function is_admin_logged_in(): bool {
    $token = $_COOKIE['admin_token'] ?? '';
    if (empty($token)) return false;
    $payload = decode_jwt($token);
    return !empty($payload['admin_id']) && isset($payload['role']) && $payload['role'] === 'admin';
}

function get_current_admin_data(): ?array {
    $token = $_COOKIE['admin_token'] ?? '';
    if (empty($token)) return null;
    $payload = decode_jwt($token);
    if (empty($payload['admin_id'])) return null;

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$payload['admin_id']]);
    return $stmt->fetch() ?: null;
}

function require_admin(): void {
    if (!is_admin_logged_in()) {
        header("Location: /admin/login.php");
    }
}
