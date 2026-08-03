<?php
session_start();
require 'db.php';
require '../vendor/autoload.php';

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;
use Dotenv\Dotenv;

// โหลดค่า .env จากโฟลเดอร์รากโปรเจกต์ (ขึ้นหนึ่งระดับจากโฟลเดอร์ไฟล์นี้)
if (class_exists(Dotenv::class)) {
    Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
}

$error = '';

// อ่านค่าจาก .env (ไม่แสดงค่าออกหน้าจอ)
$apiUrlUser   = $_ENV['API_URL_USER']   ?? getenv('API_URL_USER')   ?? '';
$jwtSecretKey = $_ENV['JWT_SECRET_KEY'] ?? getenv('JWT_SECRET_KEY') ?? '';

/**
 * เรียก API ตรวจเลขบัตรประชาชน
 * คืนค่าเป็น [bool $ok, string $msg, ?int $apiUserid]
 */
function verifyCitizenWithApi(string $cid, string $apiUrl): array
{
    if ($apiUrl === '') {
        return [false, 'ระบบยังไม่ตั้งค่า API ตรวจเลขบัตร', null];
    }

    $payload = ['data' => ['cid' => $cid, 'ppk11' => 1]];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $apiUrl,
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json','Accept: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);

    $body = curl_exec($ch);
    if ($body === false) {
        curl_close($ch);
        return [false, 'ไม่สามารถติดต่อ API ยืนยันตัวตนได้', null];
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code !== 200) { 
        // ไม่บอกรายละเอียดปลายทาง เพื่อความปลอดภัย
        return [false, 'ไม่พบเลขบัตรประชาชนในระบบ', null];
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
        return [false, 'รูปแบบข้อมูลตอบกลับไม่ถูกต้อง', null];
    }

    // ตัวอย่างผลลัพธ์ API:
    // { "success": true, "message": "auth successful", "userid": 13809 }
    if (!empty($json['success'])) {
        $apiUserid = isset($json['userid']) && is_numeric($json['userid']) ? (int)$json['userid'] : null;
        return [true, $json['message'] ?? 'auth successful', $apiUserid];
    }

    return [false, $json['message'] ?? 'ยืนยันตัวตนไม่สำเร็จ', null];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $citizen_id = trim($_POST['citizen_id'] ?? '');
    $password   = $_POST['password'] ?? '';
    $keep       = isset($_POST['remember']);

    if (!preg_match('/^\d{13}$/', $citizen_id)) {
        $error = 'กรุณากรอกเลขบัตรประชาชนให้ถูกต้อง (13 หลัก)';
    } else {
        $stmt = $pdo->prepare('SELECT id, citizen_id, password_hash, first_name, last_name, is_admin, is_approved 
                               FROM users 
                               WHERE citizen_id = ? AND is_active = 1');
        $stmt->execute([$citizen_id]);
        $user = $stmt->fetch();

        if (!$user) {
            // ข้อความเดียวกับกรณีรหัสผ่านผิด เพื่อไม่ให้เดาได้ว่าเลขบัตรนี้มีในระบบหรือไม่
            $error = 'เลขบัตรประชาชนหรือรหัสผ่านไม่ถูกต้อง';
        } elseif ((int)$user['is_approved'] !== 1) {
            $error = 'บัญชีของคุณรอการอนุมัติจากผู้ดูแลระบบ';
        } elseif (!password_verify($password, $user['password_hash'])) {
            $error = 'เลขบัตรประชาชนหรือรหัสผ่านไม่ถูกต้อง';
        } elseif ($jwtSecretKey === '') {
            error_log('login.php: JWT_SECRET_KEY ว่าง — ตรวจสอบ environment');
            $error = 'ระบบยังตั้งค่าไม่สมบูรณ์ กรุณาติดต่อผู้ดูแลระบบ';
        } else {
            // ผ่านทุกเงื่อนไข → ออกโทเค็นและเข้าสู่ระบบ
            $issuedAt       = time();
            $expirationTime = $issuedAt + 7600;
            $payload = [
                'user_id'    => $user['id'],
                'citizen_id' => $user['citizen_id'],
                'first_name' => $user['first_name'],
                'last_name'  => $user['last_name'],
                'is_admin'   => $user['is_admin'],
                'iat'        => $issuedAt,
                'exp'        => $expirationTime
            ];
            $token = JWT::encode($payload, $jwtSecretKey, 'HS256');
            setcookie('token', $token, [
                'expires'  => $expirationTime,
                'path'     => '/',
                'secure'   => !empty($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            if ($keep) {
                setcookie('remember_user', $user['citizen_id'], [
                    'expires'  => time() + 60 * 60 * 24 * 30,
                    'path'     => '/',
                    'secure'   => !empty($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            } else {
                setcookie('remember_user', '', time() - 3600, '/');
            }

            header('Location: ../HOME/home.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <title>Login ระบบ Anest_db</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link href="../CSS/style_login.css" rel="stylesheet" />
  <script>
    const isDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const storedTheme = localStorage.getItem('theme');
    const userTheme = storedTheme || (isDark ? 'dark' : 'light');
    if (userTheme === 'dark') document.documentElement.classList.add('dark-theme');
  </script>
</head>
<body>
<button class="theme-toggle" onclick="toggleTheme()">🌓</button>

<div class="card shadow-sm">
  <div class="text-center mb-3">
    <img src="../images/logo_login.png" alt="Logo" class="login-logo" />
  </div>
  <h3>เข้าสู่ระบบ</h3>

  <?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
    <div class="alert alert-success">เปลี่ยนรหัสผ่านเรียบร้อยแล้ว กรุณาเข้าสู่ระบบ</div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" novalidate>
    <div class="mb-3">
      <label for="citizen_id">เลขบัตรประชาชน 13 หลัก</label>
      <input type="text" id="citizen_id" name="citizen_id" class="form-control" maxlength="13" required autofocus
             inputmode="numeric" pattern="\d{13}" oninput="this.value=this.value.replace(/[^0-9]/g,'')"
             placeholder="กรอกเลขบัตรประชาชนของคุณ" />
    </div>

    <div class="mb-3">
      <label for="password">รหัสผ่าน</label>
      <div class="input-group">
        <input type="password" id="password" name="password" class="form-control" required placeholder="กรอกรหัสผ่าน" />
        <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)">
          <i id="eyeIcon" class="bi bi-eye-slash"></i>
        </button>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" id="remember" name="remember" />
        <label class="form-check-label" for="remember">จดจำฉัน</label>
      </div>
      <a href="forgot_password.php" class="link-secondary small">ลืมรหัสผ่าน?</a>
    </div>

    <button type="submit" class="btn btn-primary w-100 mb-3">เข้าสู่ระบบ</button>
  </form>

  <div class="text-center">
    <a href="register.php" class="btn btn-outline-success w-100">สมัครสมาชิก</a>
  </div>

  <p class="text-center mt-3 small text-muted">© <?= date('Y') ?> Anest PPK</p>
</div>

<script src="../SCRIPT/script_login.js"></script>
<script>
  function toggleTheme(){
    const body=document.body;
    body.classList.toggle('dark-theme');
    localStorage.setItem('theme', body.classList.contains('dark-theme')?'dark':'light');
  }
  function togglePassword(btn){
    const input=document.getElementById('password');
    const icon=document.getElementById('eyeIcon');
    if(input.type==='password'){input.type='text';icon.classList.replace('bi-eye-slash','bi-eye');}
    else{input.type='password';icon.classList.replace('bi-eye','bi-eye-slash');}
  }
</script>
</body>
</html>
