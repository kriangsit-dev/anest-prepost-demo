<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_demo.php';

$method  = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$headers = auth_header_from_cookie();

// โหมดสาธิต: ตอบจากข้อมูลจำลองในเครื่อง ไม่ต้องต่อ API โรงพยาบาล
if (demo_enabled()) demo_handle_pat();

$backend = $_ENV['API_URL_PAT'] ?? '';
if ($backend === '') json_error(500, 'API_URL_PAT not set');

switch ($method) {
  case 'GET':
    // Allowed query params for patient visit lookups
    $allowed = ['hn','visit','pat_type','limit','offset','from','to'];
    $url = build_url_with_query($backend, $allowed);
    $data = forward_http('GET', $url, $headers);
    break;
  case 'POST':
    $body = read_json_body();
    $data = forward_http('POST', $backend, $headers, $body);
    break;
  default:
    json_error(405, 'Method Not Allowed');
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode($data, JSON_UNESCAPED_UNICODE);
