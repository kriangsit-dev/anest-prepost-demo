<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php'; // ตรวจสอบให้แน่ใจว่าไฟล์ db.php เชื่อมต่อฐานข้อมูลได้ถูกต้อง

$message = '';
$message_type = ''; // 'success', 'info', 'warning', 'danger'
$showPasswordForm = false;
$citizen_id_input = ''; // เก็บค่าเลขบัตรประชาชนที่ผู้ใช้กรอกเข้ามา

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['check_id'])) {
    $citizen_id_input = trim($_POST['citizen_id'] ?? '');

    if (empty($citizen_id_input)) {
      $message = 'กรุณาป้อนเลขบัตรประชาชน';
      $message_type = 'warning';
    } elseif (!preg_match('/^\d{13}$/', $citizen_id_input)) {
      $message = 'รูปแบบเลขบัตรประชาชนไม่ถูกต้อง (ต้องเป็นตัวเลข 13 หลัก)';
      $message_type = 'warning';
    } else {
      $stmt = $pdo->prepare('SELECT * FROM users WHERE citizen_id = ?');
      $stmt->execute([$citizen_id_input]);
      $user = $stmt->fetch();

      if ($user) {
        $_SESSION['reset_citizen_id'] = $citizen_id_input;
        $showPasswordForm = true;
        $message = 'พบข้อมูลผู้ใช้แล้ว กรุณาตั้งรหัสผ่านใหม่';
        $message_type = 'info';
      } else {
        $message = 'ไม่พบเลขบัตรประชาชนนี้ในระบบ กรุณาตรวจสอบอีกครั้ง';
        $message_type = 'danger';
      }
    }
  } elseif (isset($_POST['reset_password'])) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $citizen_id_session = $_SESSION['reset_citizen_id'] ?? null; // ดึง citizen_id จาก session

    if (!$citizen_id_session) {
      $message = 'เซสชันหมดอายุหรือข้อมูลไม่ถูกต้อง กรุณาลองตรวจสอบเลขบัตรประชาชนใหม่';
      $message_type = 'danger';
      $showPasswordForm = false; // กลับไปหน้าป้อนเลขบัตรประชาชน
    } elseif (empty($new_password) || empty($confirm_password)) {
      $message = 'กรุณากรอกรหัสผ่านใหม่และยืนยันรหัสผ่านให้ครบถ้วน';
      $message_type = 'warning';
      $showPasswordForm = true; // ยังคงแสดงฟอร์มตั้งรหัสผ่าน
    } elseif (strlen($new_password) < 4) { // กำหนดความยาวรหัสผ่านขั้นต่ำ 4 ตัวอักษร
      $message = 'รหัสผ่านต้องมีความยาวอย่างน้อย 4 ตัวอักษร';
      $message_type = 'warning';
      $showPasswordForm = true;
    } elseif ($new_password !== $confirm_password) {
      $message = 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน';
      $message_type = 'danger';
      $showPasswordForm = true;
    } else {
      $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE citizen_id = ?');
      $stmt->execute([$hashedPassword, $citizen_id_session]);

      unset($_SESSION['reset_citizen_id']); // ล้าง session เมื่อทำรายการสำเร็จ

      $message = 'ตั้งรหัสผ่านใหม่เรียบร้อยแล้ว! คุณสามารถเข้าสู่ระบบได้ทันที';
      $message_type = 'success';
      $showPasswordForm = false; // แสดงหน้าสำเร็จ
    }
  }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>
    <?= $message_type === 'success' ? 'ตั้งรหัสผ่านสำเร็จ' : 'ลืมรหัสผ่าน' ?>
  </title>
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
  />
  <link
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
    rel="stylesheet"
  />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
  />
  <style>
    body {
      font-family: 'Kanit', sans-serif;
      background: linear-gradient(135deg, #e0f2f7 0%, #cbe9f4 100%);
      display: flex; /* ใช้ Flexbox */
      justify-content: center; /* จัดกึ่งกลางแนวนอน */
      align-items: center; /* จัดกึ่งกลางแนวตั้ง */
      min-height: 100vh; /* ทำให้ body สูงเต็มหน้าจอ */
      margin: 0;
      color: #34495e;
    }
    .card {
      border-radius: 18px;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
      padding: 3rem 2.5rem;
      background-color: #ffffff;
      max-width: 500px;
      width: 100%;
      animation: fadeIn 0.8s ease-out;
      border: none;
      /* เพิ่ม margin-auto เพื่อรองรับกรณีที่หน้าจอเล็กกว่า min-height */
      margin: auto; /* ทำให้ card จัดกึ่งกลางในกรณีที่ไม่ใช่ flex item หลัก */
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .card-header-custom {
      background-color: transparent;
      border-bottom: none;
      padding-bottom: 1.5rem;
    }
    .card-title {
      color: #3498db;
      font-weight: 700;
      font-size: 2.2rem;
      margin-bottom: 0.5rem;
      letter-spacing: -0.5px;
    }
    .card-subtitle {
      color: #7f8c8d;
      font-weight: 400;
      font-size: 1rem;
    }
    .form-label {
      font-weight: 500;
      color: #555;
      margin-bottom: 0.5rem;
    }
    .form-control {
      border-radius: 10px;
      padding: 0.85rem 1.2rem;
      border: 1px solid #dcdcdc;
      transition: border-color 0.3s ease, box-shadow 0.3s ease;
    }
    .form-control:focus {
      border-color: #3498db;
      box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
    }
    .input-group-text {
      background-color: #f0f4f7;
      border-radius: 0 10px 10px 0;
      border: 1px solid #dcdcdc;
      border-left: none;
      cursor: pointer;
      padding: 0.85rem 1.2rem;
      color: #7f8c8d;
    }
    .btn-primary {
      background-color: #3498db;
      border-color: #3498db;
      border-radius: 10px;
      padding: 0.85rem 1.5rem;
      font-weight: 600;
      font-size: 1.1rem;
      transition: background-color 0.3s ease, border-color 0.3s ease, transform 0.2s ease;
    }
    .btn-primary:hover {
      background-color: #2980b9;
      border-color: #2980b9;
      transform: translateY(-2px);
    }
    .btn-success {
      background-color: #2ecc71;
      border-color: #2ecc71;
      border-radius: 10px;
      padding: 0.85rem 1.5rem;
      font-weight: 600;
      font-size: 1.1rem;
      transition: background-color 0.3s ease, border-color 0.3s ease, transform 0.2s ease;
    }
    .btn-success:hover {
      background-color: #27ae60;
      border-color: #27ae60;
      transform: translateY(-2px);
    }
    /* ปรับสี alert ให้กลมกลืนกับธีมสบายตา */
    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    .alert-info {
      background-color: #d1ecf1;
      color: #0c5460;
      border: 1px solid #bee5eb;
    }
    .alert-warning {
      background-color: #fff3cd;
      color: #856404;
      border: 1px solid #ffeeba;
    }
    .alert-danger {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    a {
      color: #3498db;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s ease;
    }
    a:hover {
      color: #2980b9;
      text-decoration: underline;
    }
    .text-center {
      text-align: center;
    }
    .mb-2_5 {
        margin-bottom: 1.5rem;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-sm-10 col-md-8 col-lg-7">
        <div class="card">
          <div class="card-header-custom text-center">
            <h1 class="card-title">
              <i class="fas fa-lock me-2"></i>
              <?= $message_type === 'success' ? 'ตั้งรหัสผ่านสำเร็จ!' : 'ตั้งรหัสผ่านใหม่' ?>
            </h1>
            <p class="card-subtitle">
              <?= $message_type === 'success' ? 'รหัสผ่านของคุณถูกเปลี่ยนเรียบร้อยแล้ว' : 'กรุณาระบุเลขบัตรประชาชนเพื่อดำเนินการต่อ' ?>
            </p>
          </div>
          <div class="card-body">
            <?php if ($message): ?>
              <div class="alert alert-<?= htmlspecialchars($message_type) ?> text-center mb-4" role="alert">
                <?= htmlspecialchars($message) ?>
              </div>
            <?php endif; ?>

            <?php if ($message_type === 'success'): ?>
              <div class="text-center mt-3">
                <a href="login.php" class="btn btn-primary w-75">
                  <i class="fas fa-sign-in-alt me-2"></i>เข้าสู่ระบบตอนนี้
                </a>
              </div>
            <?php elseif (!$showPasswordForm): ?>
              <form method="POST">
                <input type="hidden" name="check_id" value="1" />
                <div class="mb-4">
                  <label for="citizen_id" class="form-label">เลขบัตรประชาชน</label>
                  <input
                    type="text"
                    id="citizen_id"
                    name="citizen_id"
                    class="form-control"
                    maxlength="13"
                    pattern="\d{13}"
                    inputmode="numeric"
                    placeholder="กรอกเลขบัตรประชาชน 13 หลัก"
                    required
                    value="<?= htmlspecialchars($citizen_id_input) ?>"
                  />
                  <div class="form-text text-muted mt-2">
                    ใช้สำหรับยืนยันตัวตนเพื่อตั้งรหัสผ่านใหม่
                  </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="fas fa-search me-2"></i>ตรวจสอบข้อมูล
                </button>
              </form>
            <?php else: ?>
              <form method="POST" novalidate>
                <input type="hidden" name="reset_password" value="1" />
                <div class="mb-3">
                  <label for="new_password" class="form-label">รหัสผ่านใหม่</label>
                  <div class="input-group">
                    <input
                      type="password"
                      id="new_password"
                      name="new_password"
                      class="form-control"
                      placeholder="ป้อนรหัสผ่านใหม่ของคุณ"
                      required
                      minlength="8"
                    />
                    <button
                      type="button"
                      class="input-group-text"
                      onclick="togglePasswordVisibility('new_password', this)"
                      aria-label="แสดงหรือซ่อนรหัสผ่าน"
                    >
                      <i class="fas fa-eye-slash"></i>
                    </button>
                  </div>
                  <div class="form-text text-muted mt-2">
                    รหัสผ่านควรมีความยาวอย่างน้อย 4 ตัวอักษร
                  </div>
                </div>
                <div class="mb-4">
                  <label for="confirm_password" class="form-label">ยืนยันรหัสผ่านใหม่</label>
                  <div class="input-group">
                    <input
                      type="password"
                      id="confirm_password"
                      name="confirm_password"
                      class="form-control"
                      placeholder="ยืนยันรหัสผ่านใหม่อีกครั้ง"
                      required
                      minlength="8"
                    />
                    <button
                      type="button"
                      class="input-group-text"
                      onclick="togglePasswordVisibility('confirm_password', this)"
                      aria-label="แสดงหรือซ่อนรหัสผ่าน"
                    >
                      <i class="fas fa-eye-slash"></i>
                    </button>
                  </div>
                </div>
                <button type="submit" class="btn btn-success w-100">
                  <i class="fas fa-redo-alt me-2"></i>ยืนยันการตั้งรหัสผ่านใหม่
                </button>
              </form>
            <?php endif; ?>

            <?php if ($message_type !== 'success'): ?>
              <p class="mt-4 text-center mb-2_5">
                <a href="login.php">
                  <i class="fas fa-arrow-left me-1"></i>กลับไปหน้าเข้าสู่ระบบ
                </a>
              </p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function togglePasswordVisibility(inputId, buttonElement) {
      const input = document.getElementById(inputId);
      const icon = buttonElement.querySelector('i');

      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      } else {
        input.type = 'password';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      }
    }

    document.getElementById('citizen_id').addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, ''); // อนุญาตเฉพาะตัวเลข
    });
  </script>
</body>
</html>