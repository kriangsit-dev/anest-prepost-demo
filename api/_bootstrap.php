<?php
// api/_bootstrap.php — shared proxy helpers (secure)
declare(strict_types=1);
@date_default_timezone_set('Asia/Bangkok');

header('X-Content-Type-Options: nosniff');

$root = dirname(__DIR__, 1);
$autoload = $root . '/vendor/autoload.php';
if (is_file($autoload)) require_once $autoload;

if (class_exists('Dotenv\Dotenv')) {
  Dotenv\Dotenv::createImmutable($root)->safeLoad();
}

/**
 * Send JSON error and exit
 */
function json_error(int $code, string $msg, array $extra = []): never {
  http_response_code($code);
  header('Content-Type: application/json; charset=UTF-8');
  echo json_encode(['status' => 'error', 'message' => $msg] + $extra, JSON_UNESCAPED_UNICODE);
  exit;
}

/**
 * Read JSON body into array
 */
function read_json_body(): array {
  $raw = file_get_contents('php://input');
  if ($raw === '' || $raw === false) return [];
  $j = json_decode($raw, true);
  if (!is_array($j)) json_error(400, 'Invalid JSON body');
  return $j;
}

/**
 * Require JWT from HttpOnly cookie and return Authorization header
 */
function auth_header_from_cookie(): array {
  $token = $_COOKIE['token'] ?? '';
  if (!$token) json_error(401, 'กรุณาเข้าสู่ระบบอีกครั้ง (ไม่พบ token)');
  // Minimal sanity check
  if (!preg_match('~^[A-Za-z0-9-_]+\.[A-Za-z0-9-_]+\.[A-Za-z0-9-_]+$~', $token)) {
    json_error(401, 'โทเค็นไม่ถูกต้อง');
  }
  return ['Authorization: Bearer ' . $token];
}

/**
 * Forward HTTP request (JSON-only upstream expected)
 */
function forward_http(string $method, string $url, array $headers = [], ?array $json = null): array {
  if (!$url) json_error(500, 'Upstream URL not configured');
  $ch = curl_init();
  if (!$ch) json_error(500, 'curl init failed');

  $httpHeaders = array_merge([
    'Accept: application/json',
    'X-Requested-With: XMLHttpRequest',
  ], $headers);

  $opts = [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER         => false,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_CONNECTTIMEOUT => 6,
    CURLOPT_HTTPHEADER     => $httpHeaders,
    CURLOPT_CUSTOMREQUEST  => strtoupper($method),
  ];

  if ($json !== null) {
    $httpHeaders[] = 'Content-Type: application/json; charset=UTF-8';
    $opts[CURLOPT_HTTPHEADER] = $httpHeaders;
    $opts[CURLOPT_POSTFIELDS] = json_encode($json, JSON_UNESCAPED_UNICODE);
  }

  if (stripos($url, 'https://') === 0) {
    $opts[CURLOPT_SSL_VERIFYPEER] = true;
    $opts[CURLOPT_SSL_VERIFYHOST] = 2;
  }

  curl_setopt_array($ch, $opts);
  $resp = curl_exec($ch);
  $errno = curl_errno($ch);
  $err   = curl_error($ch);
  $info  = curl_getinfo($ch);
  curl_close($ch);

  if ($errno) json_error(502, "เรียก API ไม่สำเร็จ: [$errno] $err", ['upstream' => $info]);
  if (!is_string($resp)) json_error(502, 'Upstream ไม่มี response', ['upstream' => $info]);

  $ct = strtolower((string)($info['content_type'] ?? ''));
  if (!str_contains($ct, 'application/json')) {
    json_error(502, 'Upstream ตอบไม่ใช่ JSON', ['upstream' => ['http_code' => $info['http_code'], 'content_type' => $ct]]);
  }

  $data = json_decode($resp, true);
  if (!is_array($data)) {
    json_error(502, 'Upstream JSON parse ไม่ได้', ['upstream' => ['http_code' => $info['http_code']]]);
  }

  $code = (int)($info['http_code'] ?? 0);
  if ($code >= 400) {
    json_error($code, 'Upstream error', ['upstream' => $data]);
  }

  return $data;
}

/**
 * Build URL with whitelisted query keys
 */
function build_url_with_query(string $base, array $allowedKeys): string {
  if (!$base) return $base;
  $qs = [];
  foreach ($allowedKeys as $k) {
    if (isset($_GET[$k])) {
      $v = $_GET[$k];
      // normalize to string
      if (is_array($v)) { $v = implode(',', array_map('strval', $v)); }
      $qs[$k] = (string)$v;
    }
  }
  if (!$qs) return $base;
  return $base . (str_contains($base, '?') ? '&' : '?') . http_build_query($qs);
}
