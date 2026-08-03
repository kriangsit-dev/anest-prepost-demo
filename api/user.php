<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_demo.php';

$method  = $_SERVER['REQUEST_METHOD'] ?? 'POST';

// โหมดสาธิต: ตอบจากข้อมูลจำลองในเครื่อง ไม่ต้องต่อ API โรงพยาบาล
if (demo_enabled()) demo_handle_user();

$backend = $_ENV['API_URL_USER'] ?? '';
if ($backend === '') json_error(500, 'API_URL_USER not set');

switch ($method) {
  case 'POST':
    // Login / user verification typically does NOT require token
    $body = read_json_body();
    $data = forward_http('POST', $backend, [], $body);
    break;
  case 'GET':
    // For user info endpoints that may require token, make it optional if needed.
    // If your upstream requires token here, uncomment the next line:
    // $headers = auth_header_from_cookie();
    $headers = []; // adjust as per your upstream
    $allowed = ['id','username','cid'];
    $url = build_url_with_query($backend, $allowed);
    $data = forward_http('GET', $url, $headers);
    break;
  default:
    json_error(405, 'Method Not Allowed');
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode($data, JSON_UNESCAPED_UNICODE);
