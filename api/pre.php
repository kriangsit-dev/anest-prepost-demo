<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

set_exception_handler(function(Throwable $e){
  if (http_response_code() < 400) http_response_code(500);
  echo json_encode(['status'=>'error','message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
  exit;
});

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
  http_response_code(405);
  echo json_encode(['status'=>'error','message'=>'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
  exit;
}

// โหมดสาธิต: ยืนยันการส่งโดยไม่ส่งข้อมูลออกนอกเครื่อง
require_once __DIR__ . '/_demo.php';
if (demo_enabled()) demo_handle_pre();

$raw = file_get_contents('php://input');
if ($raw === false) throw new RuntimeException('อ่าน payload ไม่สำเร็จ');
$payload = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE) {
  throw new InvalidArgumentException('รูปแบบ JSON ไม่ถูกต้อง: ' . json_last_error_msg());
}

// ปลายทางต้องมาจาก environment เท่านั้น ไม่ฝัง endpoint ภายในของโรงพยาบาลไว้ในซอร์ส
$apiUrl = getenv('API_URL_PRE');
if (!is_string($apiUrl) || trim($apiUrl) === '') {
  $apiUrl = (string)($_ENV['API_URL_PRE'] ?? '');
}
if (trim($apiUrl) === '') {
  http_response_code(500);
  echo json_encode([
    'status'  => 'error',
    'message' => 'ยังไม่ได้ตั้งค่า API_URL_PRE (หรือเปิด DEMO_MODE=1 เพื่อใช้โหมดสาธิต)',
  ], JSON_UNESCAPED_UNICODE);
  exit;
}
if (filter_var($apiUrl, FILTER_VALIDATE_URL) === false) {
  throw new InvalidArgumentException('API_URL_PRE ไม่ใช่ URL ที่ถูกต้อง');
}

$maxAttempts = 3;
$attempt = 0;
$lastErr = null;
do {
  $attempt++;

  $ch = curl_init($apiUrl);
  if ($ch === false) throw new RuntimeException('เริ่มต้น cURL ไม่สำเร็จ');

  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_TIMEOUT        => 45,   // รวมทั้งหมด
    CURLOPT_CONNECTTIMEOUT => 8,    // เวลา connect
  ]);

  $respBody = curl_exec($ch);
  if ($respBody === false) {
    $lastErr = new RuntimeException("เรียก API ไม่สำเร็จ: [" . curl_errno($ch) . '] ' . curl_error($ch));
    curl_close($ch);
    // backoff เล็กน้อยแล้วลองใหม่
    usleep(250000 * $attempt); // 0.25s, 0.5s, 0.75s
    continue;
  }
  $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  http_response_code($httpCode);

  $decoded = json_decode($respBody, true);
  if (json_last_error() === JSON_ERROR_NONE) {
    echo json_encode($decoded, JSON_UNESCAPED_UNICODE);
  } else {
    echo json_encode(['status'=>'ok','upstream'=>['status'=>$httpCode,'body'=>$respBody]], JSON_UNESCAPED_UNICODE);
  }
  exit;

} while ($attempt < $maxAttempts);

throw $lastErr ?: new RuntimeException('เรียก API ไม่สำเร็จ (หมดรอบ retry)');
