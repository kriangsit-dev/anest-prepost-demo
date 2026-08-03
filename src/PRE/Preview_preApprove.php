<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=UTF-8');

/* ---------- เชื่อมต่อฐานข้อมูล ---------- */
$DB_PATH = __DIR__ . '/../../LOGIN/db.php';
if (!is_file($DB_PATH)) {
  http_response_code(500);
  echo 'ไม่พบไฟล์เชื่อมต่อฐานข้อมูล: ' . htmlspecialchars($DB_PATH);
  exit;
}
require_once $DB_PATH;

if (!isset($pdo) || !($pdo instanceof PDO)) {
  http_response_code(500);
  echo 'ตัวแปร $pdo ไม่พร้อมใช้งาน โปรดตรวจสอบไฟล์ db.php';
  exit;
}
try { $pdo->query('SELECT 1')->fetch(); } catch (Throwable $e) {
  http_response_code(500);
  echo 'เชื่อมต่อฐานข้อมูลไม่ได้: ' . htmlspecialchars($e->getMessage());
  exit;
}

/* ---------- Helpers ---------- */
function normalize_date_ymd(?string $raw): string {
  $raw = trim((string)$raw);
  if ($raw === '') return '';
  if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) return $raw;
  $ts = strtotime($raw);
  return $ts !== false ? date('Y-m-d', $ts) : '';
}
/* SHOW COLUMNS ใช้ prepare ไม่ได้ → ใช้ query() */
function has_col(PDO $pdo, string $table, string $col): bool {
  $table = str_replace('`', '``', $table);
  $like  = $pdo->quote($col);
  $sql   = "SHOW COLUMNS FROM `{$table}` LIKE {$like}";
  try {
    $stmt = $pdo->query($sql);
    return $stmt !== false && (bool)$stmt->fetch();
  } catch (Throwable $e) { return false; }
}

/* ---------- รับ id ---------- */
$id = $_GET['id'] ?? null;
$id = is_numeric($id) ? (int)$id : null;
if ($id === null) {
  http_response_code(400);
  echo 'ต้องระบุพารามิเตอร์ id';
  exit;
}
$userid = null;
if (isset($_GET['userid']) && ctype_digit((string)$_GET['userid'])) {
  $userid = (int)$_GET['userid'];
}
if ($userid === null) {
  try {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $jwtSecretKey = $_ENV['JWT_SECRET_KEY'] ?? getenv('JWT_SECRET_KEY') ?? '';
    if ($jwtSecretKey && isset($_COOKIE['token'])) {
      $decoded = \Firebase\JWT\JWT::decode((string)$_COOKIE['token'], new \Firebase\JWT\Key($jwtSecretKey, 'HS256'));
      $current_user_id = $decoded->user_id ?? $decoded->userid ?? null;
      if (!is_int($current_user_id)) $current_user_id = is_numeric($current_user_id) ? (int)$current_user_id : null;
      if ($current_user_id !== null && has_col($pdo, 'users', 'userid')) {
        $us = $pdo->prepare("SELECT `userid` FROM `users` WHERE `id` = :id LIMIT 1");
        $us->execute([':id' => $current_user_id]);
        $ur = $us->fetch(PDO::FETCH_ASSOC);
        if ($ur && isset($ur['userid']) && is_numeric($ur['userid'])) $userid = (int)$ur['userid'];
      }
    }
  } catch (Throwable $e) { /* ไป fallback ต่อ */ }
}
if ($userid === null) {
  try {
    if (has_col($pdo, 'users', 'userid')) {
      $q = "SELECT `userid` FROM `users` ";
      $q .= has_col($pdo, 'users', 'is_active') ? "WHERE `is_active`=1 " : "";
      $q .= "ORDER BY `id` DESC LIMIT 1";
      $row = $pdo->query($q)->fetch(PDO::FETCH_ASSOC);
      if (!$row) $row = $pdo->query("SELECT `userid` FROM `users` ORDER BY `id` DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
      if ($row && isset($row['userid']) && is_numeric($row['userid'])) $userid = (int)$row['userid'];
    }
  } catch (Throwable $e) { /* เฉย */ }
}

$must = ['hn','patvisitid','patregid','pre_text','flag_type','locationid','visitdate'];
foreach ($must as $c) {
  if (!has_col($pdo, 'data_anes', $c)) {
    http_response_code(500);
    echo 'ตาราง data_anes ไม่มีคอลัมน์ที่จำเป็น: ' . htmlspecialchars($c);
    exit;
  }
}

$select = '`hn`,`patvisitid`,`patregid`,`pre_text`,`flag_type`,`locationid`,`visitdate`';
$st = $pdo->prepare("SELECT $select FROM `data_anes` WHERE id = :id LIMIT 1");
$st->bindValue(':id', $id, PDO::PARAM_INT);
$st->execute();
$anes = $st->fetch(PDO::FETCH_ASSOC);
if (!$anes) {
  http_response_code(404);
  echo 'ไม่พบข้อมูลใน data_anes สำหรับ id นี้';
  exit;
}

$hn_raw     = (string)($anes['hn'] ?? '');
$hn         = ctype_digit($hn_raw) ? (int)$hn_raw : (int)preg_replace('/\D+/', '', $hn_raw);
$patvisitid = isset($anes['patvisitid']) ? (int)$anes['patvisitid'] : null;
$patregid   = isset($anes['patregid'])   ? (int)$anes['patregid']   : null;
$textdetail = (string)($anes['pre_text'] ?? '');
$flag_type  = strtoupper((string)($anes['flag_type'] ?? ''));
$locationid = isset($anes['locationid']) ? (int)$anes['locationid'] : null;
$visitdate  = normalize_date_ymd((string)($anes['visitdate'] ?? ''));

$doctorid    = 0;
$flag_status = 'A';
$flag_user   = 'A';

$err = [];
if ($hn === 0 && $hn_raw === '')   $err[] = 'hn';
if ($patvisitid === null)          $err[] = 'patvisitid';
if ($patregid === null)            $err[] = 'patregid';
if ($textdetail === '')            $err[] = 'textdetail(pre_text)';
if (!in_array($flag_type, ['I','O'], true)) $err[] = 'flag_type(I/O)';
if ($userid === null)              $err[] = 'userid';
if ($locationid === null)          $err[] = 'locationid';
if ($visitdate === '')             $err[] = 'visitdate (YYYY-MM-DD)';

if ($err) {
  http_response_code(500);
  echo 'ข้อมูลไม่ครบจากฐานข้อมูล: ' . htmlspecialchars(implode(', ', $err));
  exit;
}

$payload = [
  'data' => [
    'hn'          => $hn,
    'patvisitid'  => $patvisitid,
    'patregid'    => $patregid,
    'textdetail'  => $textdetail,
    'flag_type'   => $flag_type,
    'userid'      => $userid,
    'doctorid'    => $doctorid,
    'flag_status' => $flag_status,
    'flag_user'   => $flag_user,
    'locationid'  => $locationid,
    'visitdate'   => $visitdate
  ]
];

echo '<script>window.PRE_PAYLOAD = ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . ';</script>';
$pre_text_to_show = $textdetail;
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>PRE ANESTHETIC RECORD</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  /* --- หน้าจอ --- */
  body{background:#f5f7fa;font-family:'Kanit',sans-serif;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center}
  .container{max-width:960px;width:100%;background:#fff;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,.12);padding:32px;min-height:92vh;display:flex;flex-direction:column;gap:14px}
  h1{font-weight:700;color:#0d6efd;text-align:center;margin:0 0 8px}
  .header-buttons{display:flex;justify-content:space-between;align-items:center}
  .preblock{border:1px solid #ced4da;border-radius:8px;padding:14px;background:#fff;font-family:"Courier New",monospace;font-size:13px;line-height:1.35;white-space:pre;overflow:auto;flex:1}

  /* --- พิมพ์ “แบบเดิม” --- */
  @media print {
    @page { size: A4; margin: 0.2in; }
    html,body{background:#fff!important}
    .header-buttons{display:none!important}
    .container{box-shadow:none;border-radius:0;padding:0;margin:0;max-width:none;width:100%}
    h1{color:#000!important;font-family:"Courier New",monospace;font-size:14px;margin-bottom:6px}
    .preblock{
      border:none!important; padding:0!important; background:#fff!important;
      font-family:"Courier New",monospace!important; font-size:10.5px!important;
      white-space:pre!important; line-height:1.15!important; overflow:visible!important; height:auto!important;
    }
  }
</style>
</head>
<body>
  <div class="container">
    <div class="header-buttons">
      <button type="button" class="btn btn-primary btn-lg" onclick="window.location.href='../../HOME/table_Pre_approve.php'">ย้อนกลับ</button>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-success btn-lg" id="printButton">🖨️ พิมพ์</button>
        <button type="button" class="btn btn-primary btn-lg" id="saveButton">บันทึกส่ง PPK11</button>
      </div>
    </div>

    <h1>PRE ANESTHETIC RECORD</h1>

    <!-- แสดงแบบเดิม: คงรูปบรรทัดทั้งหมดด้วย <pre> -->
    <pre id="pre_text_display" class="preblock"><?php echo htmlspecialchars($pre_text_to_show, ENT_QUOTES, 'UTF-8'); ?></pre>
  </div>

<script>
  document.getElementById('printButton').addEventListener('click', () => {
    if (confirm('พร้อมพิมพ์เอกสารหรือไม่?')) window.print();
  });

  const SAVE_PRE_ENDPOINT = '../../api/pre.php'; // proxy ภายใน (ENV: API_URL_PRE)

  document.getElementById('saveButton').addEventListener('click', async () => {
    const btn = document.getElementById('saveButton');
    btn.disabled = true; btn.textContent = 'กำลังบันทึก...';
    try {
      const payload = window.PRE_PAYLOAD;
      if (!payload || !payload.data) throw new Error('ไม่มี payload จากฐานข้อมูล');

      const res = await fetch(SAVE_PRE_ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });

      const text = await res.text();
      let json;
      try { json = JSON.parse(text); } catch(e) {
        throw new Error('Upstream ตอบไม่ใช่ JSON: ' + text.slice(0,200));
      }
      if (!res.ok || (json && json.status === 'error')) {
        const detail = (json && (json.upstream?.body?.Message || json.message || json.Message)) || ('HTTP ' + res.status);
        throw new Error(detail);
      }

      alert(json.Message || 'บันทึกสำเร็จ');
      window.location.href = '../FINAL/final_success_approve.html';
    } catch (err) {
      console.error(err);
      alert('เกิดข้อผิดพลาด: ' + (err?.message || err));
    } finally {
      btn.disabled = false; btn.textContent = 'บันทึกข้อมูล';
    }
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
