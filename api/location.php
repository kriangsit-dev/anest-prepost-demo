<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

/**
 * location.php — proxy for ward/location listing
 * Supports: GET (query), POST (JSON body), OPTIONS (204)
 * เพิ่มเติม: รองรับพารามิเตอร์ pattypid และแปลงจาก flag_type → pattypid อัตโนมัติ
 */

require_once __DIR__ . '/_demo.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// CORS preflight (safe no-op)
if ($method === 'OPTIONS') {
  http_response_code(204);
  header('Content-Type: application/json; charset=UTF-8');
  exit;
}

// ดึง Header Authorization จาก cookie (ถ้าไม่มีให้แจ้ง 401 ชัดเจน)
$headers = auth_header_from_cookie();
if (empty($headers)) {
  json_error(401, 'กรุณาเข้าสู่ระบบอีกครั้ง (ไม่พบ token)');
}

// โหมดสาธิต: ตอบจากข้อมูลจำลองในเครื่อง ไม่ต้องต่อ API โรงพยาบาล
if (demo_enabled()) demo_handle_location();

$backend = $_ENV['BACKEND_LOCATION_URL'] ?? ($_ENV['API_URL_LOCATION'] ?? '');
if ($backend === '') {
  json_error(500, 'API_URL_LOCATION not set');
}

try {
  switch ($method) {
    case 'GET': {
      // ✅ อนุญาตพารามิเตอร์เพิ่ม: pattypid, flag_type
      $allowed = ['id','locationid','pat_type','type','limit','offset','q','pattypid','flag_type'];

      // อ่าน query เดิม
      $query = $_GET ?? [];

      // ถ้าให้มาเป็น flag_type (I/O) → map เป็น pattypid (20/10) อัตโนมัติ (ถ้ายังไม่ได้ส่ง pattypid)
      if (!isset($query['pattypid']) && isset($query['flag_type'])) {
        $flag = strtoupper(trim((string)$query['flag_type']));
        if ($flag === 'I') $query['pattypid'] = '20';
        if ($flag === 'O') $query['pattypid'] = '10';
      }

      // ประกอบ URL โดยยอมให้ pattypid ผ่านเข้าไปจริง
      $url = build_url_with_query($backend, $allowed, $query);
      $data = forward_http('GET', $url, $headers);
      break;
    }
    case 'POST': {
      $body = read_json_body();
      // รองรับ body ที่ส่ง flag_type → map เช่นเดียวกัน (ถ้ายังไม่ตั้ง pattypid)
      if (is_array($body)) {
        if (!isset($body['pattypid']) && isset($body['flag_type'])) {
          $flag = strtoupper(trim((string)$body['flag_type']));
          if ($flag === 'I') $body['pattypid'] = '20';
          if ($flag === 'O') $body['pattypid'] = '10';
        }
      }
      $data = forward_http('POST', $backend, $headers, $body);
      break;
    }
    default:
      json_error(405, 'Method Not Allowed');
  }

  header('Content-Type: application/json; charset=UTF-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  // ถ้า upstream ล่ม/timeout → ตอบ 502 พร้อมข้อความอ่านง่าย
  json_error(502, 'Upstream (WARD API) ไม่พร้อมใช้งาน: ' . $e->getMessage());
}
