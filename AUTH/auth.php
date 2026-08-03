<?php
// auth.php - reusable JWT verification for all pages.
require_once __DIR__ . '/auth_guard.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * require_auth
 * Verifies JWT from cookie (default: 'token'), populates $_SESSION, and returns user payload array.
 * Options:
 *  - redirect: where to go if unauthorized (default '../LOGIN/login.php')
 *  - cookie: cookie name (default 'token')
 *  - require_admin: bool (default false)
 */
function require_auth(array $opts = []) : array {
    $redirect       = $opts['redirect']      ?? '../LOGIN/login.php';
    $cookieName     = $opts['cookie']        ?? 'token';
    $require_admin  = (bool)($opts['require_admin'] ?? false);

    $jwtSecretKey = $_ENV['JWT_SECRET_KEY'] ?? (getenv('JWT_SECRET_KEY') ?: '');
    if (!is_string($jwtSecretKey) || $jwtSecretKey === '') {
        error_log('JWT_SECRET_KEY missing/empty. Check .env/bootstrapping.');
        clear_auth_cookie($cookieName);
        header('Location: ' . $redirect);
        exit();
    }

    if (empty($_COOKIE[$cookieName])) {
        clear_auth_cookie($cookieName);
        header('Location: ' . $redirect);
        exit();
    }
    $token = $_COOKIE[$cookieName];

    try {
        $decoded = JWT::decode($token, new Key($jwtSecretKey, 'HS256'));
    } catch (\Throwable $e) {
        error_log('JWT decode failed: ' . $e->getMessage());
        clear_auth_cookie($cookieName);
        header('Location: ' . $redirect);
        exit();
    }

    if (isset($decoded->exp) && $decoded->exp < time()) {
        clear_auth_cookie($cookieName);
        header('Location: ' . $redirect);
        exit();
    }

    $user = [
        'user_id'    => $decoded->user_id    ?? null,
        'first_name' => $decoded->first_name ?? '',
        'last_name'  => $decoded->last_name  ?? '',
        'citizen_id' => $decoded->citizen_id ?? '',
        'is_admin'   => $decoded->is_admin   ?? 0,
        'raw'        => $decoded,
    ];

    $_SESSION['user_id']    = $user['user_id'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name']  = $user['last_name'];
    $_SESSION['citizen_id'] = $user['citizen_id'];
    $_SESSION['is_admin']   = $user['is_admin'];

    if ($require_admin && intval($user['is_admin']) !== 1) {
        header('HTTP/1.1 403 Forbidden');
        echo 'Forbidden: admin only';
        exit();
    }

    return $user;
}

/**
 * require_auth_json — สำหรับ API/AJAX
 */
function require_auth_json(array $opts = []) : array {
    $cookieName   = $opts['cookie'] ?? 'token';
    $jwtSecretKey = $_ENV['JWT_SECRET_KEY'] ?? (getenv('JWT_SECRET_KEY') ?: '');

    header('Content-Type: application/json; charset=utf-8');

    if (!is_string($jwtSecretKey) || $jwtSecretKey === '') {
        clear_auth_cookie($cookieName);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'JWT secret missing']);
        exit();
    }

    if (empty($_COOKIE[$cookieName])) {
        clear_auth_cookie($cookieName);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit();
    }

    $token = $_COOKIE[$cookieName];
    try {
        $decoded = JWT::decode($token, new Key($jwtSecretKey, 'HS256'));
    } catch (\Throwable $e) {
        clear_auth_cookie($cookieName);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Invalid token']);
        exit();
    }

    if (isset($decoded->exp) && $decoded->exp < time()) {
        clear_auth_cookie($cookieName);
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Token expired']);
        exit();
    }

    return [
        'user_id'    => $decoded->user_id    ?? null,
        'first_name' => $decoded->first_name ?? '',
        'last_name'  => $decoded->last_name  ?? '',
        'citizen_id' => $decoded->citizen_id ?? '',
        'is_admin'   => $decoded->is_admin   ?? 0,
        'raw'        => $decoded,
    ];
}

function clear_auth_cookie(string $cookieName = 'token') : void {
    setcookie($cookieName, '', time() - 3600, '/');
}
