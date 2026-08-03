<?php
// /api/doctor.php — 500-proof proxy (always returns HTTP 200 with JSON)
// ใช้ได้แม้ cURL/ENV ขาด; มี shutdown handler กัน Fatal/Parse error
declare(strict_types=1);

// ---------- Output & CORS ----------
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: *');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
  header('Access-Control-Allow-Headers: Content-Type, Authorization');
  header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
  http_response_code(204);
  exit;
}

// ---------- Safety: convert any error to JSON (HTTP 200) ----------
$__has_output = false;
function out200(array $data): void {
  global $__has_output;
  if ($__has_output) return;
  $__has_output = true;
  http_response_code(200);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
set_error_handler(function($severity, $message, $file, $line) {
  throw new ErrorException($message, 0, $severity, $file, $line);
});
register_shutdown_function(function() {
  global $__has_output;
  if ($__has_output) return;
  $err = error_get_last();
  if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
    out200([
      'ok' => false,
      'error' => 'php_fatal',
      'detail' => $err['message'] . ' @ ' . ($err['file'] ?? '?') . ':' . ($err['line'] ?? 0),
    ]);
  }
});

// ---------- โหมดสาธิต ----------
require_once __DIR__ . '/_demo.php';
if (demo_enabled()) demo_handle_doctor();

// ---------- Helpers ----------
function get_env_any(string $key, ?string $def=null): ?string {
  $v = getenv($key);
  if ($v !== false && $v !== '') return $v;
  if (isset($_ENV[$key]) && $_ENV[$key] !== '') return $_ENV[$key];
  if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') return $_SERVER[$key];
  return $def;
}

// ---------- Load .env (หลายตำแหน่ง) ----------
$env = [];
foreach ([__DIR__.'/../.env', __DIR__.'/.env', dirname(__DIR__,2).'/.env'] as $p) {
  if (is_file($p)) {
    $t = @parse_ini_file($p, false, INI_SCANNER_RAW);
    if (is_array($t)) { $env = $t; break; }
  }
}

$UP_URL       = trim($env['API_URL_DOCTOR'] ?? get_env_any('API_URL_DOCTOR', '') ?? '');
$UP_METHOD    = strtoupper(trim($env['API_DOCTOR_METHOD'] ?? get_env_any('API_DOCTOR_METHOD','POST')));
$UP_SEND_FORM = trim($env['API_DOCTOR_SEND_FORM'] ?? get_env_any('API_DOCTOR_SEND_FORM','0')) === '1';
$UP_TIMEOUT   = (int)($env['API_DOCTOR_TIMEOUT'] ?? get_env_any('API_DOCTOR_TIMEOUT','20'));
$UP_SSL       = trim($env['API_DOCTOR_SSL_VERIFY'] ?? get_env_any('API_DOCTOR_SSL_VERIFY','1')) === '1';
$UP_BEARER    = trim($env['API_DOCTOR_AUTH_BEARER'] ?? get_env_any('API_DOCTOR_AUTH_BEARER',''));
$UP_WRAP      = array_key_exists('API_DOCTOR_WRAP_KEY',$env) ? (string)$env['API_DOCTOR_WRAP_KEY'] : (get_env_any('API_DOCTOR_WRAP_KEY','data') ?? 'data');
$DEBUG        = (trim($env['API_DOCTOR_DEBUG'] ?? get_env_any('API_DOCTOR_DEBUG','0')) === '1') || (($_GET['debug'] ?? '') === '1');

if ($UP_URL === '') {
  out200(['ok'=>false,'error'=>'missing_env','detail'=>'API_URL_DOCTOR not set']);
}

// ---------- Read input (json/form/get) ----------
$raw = file_get_contents('php://input') ?: '';
$ctype = $_SERVER['CONTENT_TYPE'] ?? '';
$payload = [];

// form-urlencoded supports data=<json> or fields
if (stripos($ctype, 'application/x-www-form-urlencoded') !== false) {
  $payload = $_POST;
  if (isset($_POST['data']) && is_string($_POST['data'])) {
    $j = json_decode($_POST['data'], true);
    if (is_array($j)) $payload = $j;
  }
}
if (!$payload && stripos($ctype, 'application/json') !== false) {
  $j = json_decode($raw, true);
  if (is_array($j)) $payload = isset($j['data']) && is_array($j['data']) ? $j['data'] : $j;
}
if (!$payload && $raw !== '') {
  $j = json_decode($raw, true);
  if (is_array($j)) $payload = isset($j['data']) && is_array($j['data']) ? $j['data'] : $j;
}
if (!$payload) $payload = $_GET ?: [];

// ---------- Normalize keys ----------
$ctx = [];
$map = [
  'pattype'    => ['pattype','pat_type','type','pattypeid','pattypid'],
  'patvisitid' => ['patvisitid','pat_visit_id','patvisit_id','visitid'],
  'patregid'   => ['patregid','pat_reg_id','patreg_id','regid'],
  'locationid' => ['locationid','ward','wardid','loc','location'],
  'q'          => ['q','query','search','keyword'],
];
foreach ($map as $to=>$cands) {
  foreach ($cands as $k) {
    if (array_key_exists($k, $payload)) { $ctx[$to] = $payload[$k]; break; }
  }
}
// pattype -> O/I
if (isset($ctx['pattype'])) {
  $v = strtoupper(trim((string)$ctx['pattype']));
  if (in_array($v, ['10','OPD','O'])) $v = 'O';
  elseif (in_array($v, ['20','IPD','I'])) $v = 'I';
  else unset($ctx['pattype']);
  if (isset($v)) $ctx['pattype'] = $v;
}
foreach (['patvisitid','patregid'] as $k) {
  if (isset($ctx[$k]) && is_numeric($ctx[$k])) $ctx[$k] = (int)$ctx[$k];
  else unset($ctx[$k]);
}
$merged = array_merge($payload, $ctx);
$payload_to_send = ($UP_WRAP === '') ? $merged : [$UP_WRAP => $merged];

// ---------- Ensure cURL ----------
if (!function_exists('curl_init')) {
  out200(['ok'=>false,'error'=>'curl_missing','detail'=>'PHP cURL extension is not installed/enabled']);
}

// ---------- Build request ----------
$headers = [];
if ($UP_METHOD === 'POST' && $UP_SEND_FORM) $headers[] = 'Content-Type: application/x-www-form-urlencoded';
else $headers[] = 'Content-Type: application/json';
$headers[] = 'Accept: application/json';
if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
  $headers[] = 'Authorization: ' . $_SERVER['HTTP_AUTHORIZATION'];
} elseif ($UP_BEARER !== '') {
  $headers[] = 'Authorization: Bearer ' . $UP_BEARER;
}

$ch = curl_init();
if (!$ch) out200(['ok'=>false,'error'=>'curl_init_failed']);

$query = '';
$body  = '';
if ($UP_METHOD === 'GET') {
  $query = http_build_query($payload_to_send, '', '&', PHP_QUERY_RFC3986);
  curl_setopt($ch, CURLOPT_URL, $UP_URL . (strpos($UP_URL,'?')===false?'?':'&') . $query);
  curl_setopt($ch, CURLOPT_HTTPGET, true);
} else {
  curl_setopt($ch, CURLOPT_URL, $UP_URL);
  curl_setopt($ch, CURLOPT_POST, true);
  $body = $UP_SEND_FORM
    ? http_build_query($payload_to_send, '', '&', PHP_QUERY_RFC3986)
    : json_encode($payload_to_send, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
}
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, max(5, $UP_TIMEOUT));
if (stripos($UP_URL, 'https://') === 0) {
  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $UP_SSL ? 1 : 0);
  curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $UP_SSL ? 2 : 0);
}

// ---------- Execute ----------
$resp = curl_exec($ch);
if ($resp === false) {
  $err = curl_error($ch);
  $errno = curl_errno($ch);
  curl_close($ch);
  out200([
    'ok'=>false,'error'=>'curl_failed','detail'=>$err,'errno'=>$errno,
    '_debug'=>$DEBUG ? ['url'=>$UP_URL,'method'=>$UP_METHOD,'send_form'=>$UP_SEND_FORM,'wrap'=>$UP_WRAP,'query'=>$query,'body'=>$body] : null
  ]);
}

$hsz   = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$ctype = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$hraw  = substr($resp, 0, $hsz);
$braw  = substr($resp, $hsz);
curl_close($ch);

// ---------- Parse upstream ----------
$asJson = null;
if (stripos($ctype, 'application/json') !== false) {
  $asJson = json_decode($braw, true);
} else {
  $try = json_decode($braw, true);
  if (json_last_error() === JSON_ERROR_NONE) $asJson = $try;
}

// ---------- Extract items ----------
$items = [];

/* กรณี API ตอบมาเป็น single object เช่น
   { "message":"ok", "doctorname":"พญ...." }
   หรือห่ออยู่ใน data: { doctorname: "..." }
   จะดึงชื่อออกมาเป็น items[ {id:1,text:doctorname} ]
*/
$pick_doctorname = function(array $data): ?string {
  $keys = ['doctorname','doctor_name','DoctorName','doctor','drname','nameTH','name_th','fullname','name'];
  foreach ($keys as $k) {
    if (isset($data[$k]) && is_string($data[$k]) && trim($data[$k])!=='') {
      return trim($data[$k]);
    }
  }
  return null;
};

// 1) ลองหาระดับบนก่อน
if (is_array($asJson)) {
  if ($name = $pick_doctorname($asJson)) {
    $items[] = ['id' => 1, 'text' => $name];
  }
}

// 2) ถ้ายังไม่เจอ ลองค้นใน key กลุ่ม container เช่น data/result ฯลฯ
if (!$items && is_array($asJson)) {
  foreach (['data','result','payload'] as $c) {
    if (isset($asJson[$c]) && is_array($asJson[$c])) {
      if ($name = $pick_doctorname($asJson[$c])) {
        $items[] = ['id' => 1, 'text' => $name];
        break;
      }
    }
  }
}

// 3) รูปแบบลิสต์ (ดั้งเดิม) เช่น items/doctors/results/rows/list
if (!$items && is_array($asJson)) {
  $data = $asJson;
  foreach (['items','data','doctors','result','results','rows','list'] as $k) {
    if (isset($data[$k]) && is_array($data[$k])) { $data = $data[$k]; break; }
  }
  if (isset($data[0]) || is_array($data)) {
    foreach ((array)$data as $row) {
      if (!is_array($row)) continue;
      $id = $row['id'] ?? $row['doctor_id'] ?? $row['drcode'] ?? $row['code'] ?? $row['staff_id'] ?? $row['userid'] ?? null;
      $text = $row['text'] ?? $row['name'] ?? $row['fullname'] ?? $row['doctor_name'] ?? $row['name_th'] ?? null;
      if ($text === null) {
        $prefix = $row['prefix'] ?? '';
        $first  = $row['first_name'] ?? $row['firstname'] ?? '';
        $last   = $row['last_name'] ?? $row['lastname'] ?? '';
        $name = trim(implode(' ', array_filter([$prefix,$first,$last], fn($v)=>$v!=='')));
        if ($name !== '') $text = $name;
      }
      if ($id === null && $text !== null) { $id = uniqid('doc_', true); }
      if ($id !== null && $text !== null) $items[] = ['id'=>$id,'text'=>$text];
    }
  }
}

// 4) ถ้าไม่ใช่ JSON แต่เป็น string (text/html) — ใส่เป็น raw item
if (!$items && !is_array($asJson) && is_string($braw) && trim($braw) !== '') {
  $items[] = ['id'=>$braw, 'text'=>$braw];
}

// ---------- Final output (never 500) ----------
$out = [
  'ok' => ($code >= 200 && $code < 300) && (bool)$items,
  'items' => $items,
  '_upstream_status' => $code,
];
if (!$out['ok']) {
  $out['note'] = 'Upstream not OK or items empty';
  if ($DEBUG) {
    $out['_raw_head'] = $hraw;
    $out['_raw_body'] = $braw;
    $out['_parsed']   = $asJson;
    $out['_debug']    = [
      'url'=>$UP_URL,'method'=>$UP_METHOD,'send_form'=>$UP_SEND_FORM,'wrap'=>$UP_WRAP,
      'payload_sent'=>$payload_to_send,'headers'=>$headers
    ];
  }
}
out200($out);
