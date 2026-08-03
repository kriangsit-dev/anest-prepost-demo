<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/../bootstrap/env.php';

require_once __DIR__ . '/../LOGIN/db.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$jwtSecretKey = $_ENV['JWT_SECRET_KEY'] ?? (getenv('JWT_SECRET_KEY') ?: '');
$full_name     = 'ผู้ใช้ทั่วไป';
$is_admin      = 0;
$pending_count = 0;
$pending_users = [];
$loggedInUserId = null;

if (isset($_COOKIE['token'])) {
    try {
        $decoded = JWT::decode($_COOKIE['token'], new Key($jwtSecretKey, 'HS256'));
        if (($decoded->exp ?? 0) < time()) {
            setcookie('token', '', time() - 3600, '/');
            header('Location: ../LOGIN/login.php');
            exit();
        }

        $first = $decoded->first_name ?? '';
        $last  = $decoded->last_name  ?? '';
        $full_name = htmlspecialchars(trim($first.' '.$last)) ?: 'ผู้ใช้ทั่วไป';
        $is_admin  = (int)($decoded->is_admin ?? 0);
        $loggedInUserId = $decoded->user_id;
        $citizen_id = $decoded->citizen_id ?? '';

        $_SESSION['first_name'] = $first;
        $_SESSION['last_name'] = $last;
        $_SESSION['is_admin'] = $is_admin;
        $_SESSION['user_id'] = $loggedInUserId;
        $_SESSION['citizen_id'] = $citizen_id;

        if ($is_admin === 1) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE is_approved = 0 AND is_active = 1");
            $stmt->execute();
            $pending_count = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE is_approved = 0 AND is_active = 1 ORDER BY id DESC LIMIT 8");
            $stmt->execute();
            $pending_users = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Exception $e) {
        error_log("Invalid token on search.php: " . $e->getMessage());
        setcookie('token', '', time() - 3600, '/');
        header('Location: ../LOGIN/login.php');
        exit();
    }
} else {
    header('Location: ../LOGIN/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ระบบ Anestesia - ค้นหาข้อมูลผู้ป่วย</title>
  
  <!-- Vendor CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    :root{
      --pri:#0b72e7; --pri-2:#1e88e5; --sec:#2bb673;
      --bg-grad:linear-gradient(135deg,#f7fbff 0%,#eef8f2 100%);
      --ink:#2c3e50; --muted:#6b7a90;
      --card:linear-gradient(135deg,#ffffff 0%,#f9fbff 100%);
      --shadow-sm:0 6px 18px rgba(11,114,231,.10);
      --shadow-md:0 12px 28px rgba(11,114,231,.15);
      --radius:22px;
      --header-h: 70px;
      --primary-blue: #2563eb;
      --primary-teal: #0891b2;
      --primary-green: #059669;
      --accent-blue: #3b82f6;
      --accent-teal: #06b6d4;
      --light-blue: #dbeafe;
      --light-teal: #cffafe;
      --glass-bg: rgba(255, 255, 255, 0.95);
      --glass-border: rgba(37, 99, 235, 0.2);
      --shadow-light: 0 4px 20px rgba(37, 99, 235, 0.15);
      --shadow-heavy: 0 8px 40px rgba(37, 99, 235, 0.25);
      --text-primary: #1e293b;
      --text-secondary: #64748b;
      --success-color: #10b981;
      --warning-color: #f59e0b;
      --danger-color: #ef4444;
    }

    *{box-sizing:border-box}
    html,body{height:100%;margin:0;padding:0;overflow:hidden}
    body{
      font-family:'Kanit',sans-serif;
      background:var(--bg-grad);
      color:var(--ink);
      line-height:1.65;
      -webkit-font-smoothing:antialiased;
      text-rendering:optimizeLegibility;
    }
    body::before{
      content:""; position:fixed; inset:0;
      background:radial-gradient(circle at 20px 20px,rgba(14,111,230,.06) 1.5px,transparent 1.6px) 0 0/40px 40px;
      pointer-events:none; z-index:-1;
    }

    /* Header Styles - เหมือน selectform.php */
    .app-header{
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
      background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(255,255,255,0.85));
      backdrop-filter: saturate(1.2) blur(20px);
      -webkit-backdrop-filter: saturate(1.2) blur(20px);
      border-bottom: 1px solid rgba(11,114,231,0.1);
      box-shadow: 0 4px 20px rgba(11,114,231,0.08);
      height: var(--header-h);
    }

    .header-container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: 100%;
      padding: 0 clamp(16px, 4vw, 32px);
      width: 100%;
    }

    /* Left Section - Back Button */
    .header-left {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      flex: 0 0 auto;
    }

    .btn-back{
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: linear-gradient(135deg, var(--pri), var(--pri-2));
      color: #fff;
      border: none;
      border-radius: 14px;
      padding: 14px 20px;
      font-weight: 500;
      font-size: 15px;
      box-shadow: var(--shadow-sm);
      transition: all 0.2s ease;
      text-decoration: none;
      min-height: 48px;
      cursor: pointer;
    }
    
    .btn-back:hover{
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
      color: #fff;
    }

    /* Right Section - User Menu */
    .header-right {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 12px;
      flex: 0 0 auto;
    }

    .notif-btn{
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #fff, #f8fbff);
      border: 1px solid rgba(11,114,231,0.12);
      color: var(--pri);
      box-shadow: var(--shadow-sm);
      position: relative;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .notif-btn:hover {
      transform: translateY(-1px);
      box-shadow: var(--shadow-md);
      border-color: rgba(11,114,231,0.2);
    }

    .badge-dot{
      position: absolute;
      top: -2px;
      right: -2px;
      background: linear-gradient(135deg, #ff4d4f, #ff2d2f);
      color: #fff;
      border-radius: 10px;
      font-size: 10px;
      font-weight: 700;
      padding: 2px 6px;
      box-shadow: 0 2px 8px rgba(255,77,79,0.4);
      min-width: 18px;
      height: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .btn-user{
      background: linear-gradient(135deg, var(--pri), var(--pri-2));
      color: #fff;
      border: none;
      border-radius: 12px;
      padding: 10px 16px;
      font-weight: 500;
      font-size: clamp(13px, 2.5vw, 14px);
      box-shadow: var(--shadow-sm);
      display: flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s ease;
      white-space: nowrap;
      min-height: 44px;
    }

    .btn-user:hover {
      transform: translateY(-1px);
      box-shadow: var(--shadow-md);
      color: #fff;
    }

    /* Dropdown Menu */
    .dropdown-menu{
      border: none;
      border-radius: 16px;
      background: var(--card);
      box-shadow: var(--shadow-md);
      padding: 12px 0;
      margin-top: 8px;
    }

    .dropdown-item{
      padding: 12px 20px;
      border-left: 3px solid transparent;
      font-size: 14px;
      transition: all 0.2s ease;
    }

    .dropdown-item:hover{
      background: linear-gradient(90deg, #eef6ff, transparent);
      color: var(--pri);
      border-left-color: var(--pri);
    }

    .dropdown-header {
      color: var(--muted);
      font-weight: 500;
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* Medical Pattern Background */
    .floating-medical {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      overflow: hidden;
      pointer-events: none;
      z-index: 1;
    }
    .medical-icon {
      position: absolute;
      color: var(--primary-blue);
      opacity: 0.1;
      animation: medicalFloat 25s infinite linear;
    }
    .medical-icon:nth-child(1) {
      left: 10%;
      font-size: 2rem;
      animation-delay: 0s;
    }
    .medical-icon:nth-child(2) {
      left: 25%;
      font-size: 1.5rem;
      animation-delay: 5s;
    }
    .medical-icon:nth-child(3) {
      left: 50%;
      font-size: 2.5rem;
      animation-delay: 10s;
    }
    .medical-icon:nth-child(4) {
      left: 75%;
      font-size: 1.8rem;
      animation-delay: 15s;
    }
    .medical-icon:nth-child(5) {
      left: 85%;
      font-size: 2.2rem;
      animation-delay: 20s;
    }
    @keyframes medicalFloat {
      0% {
        transform: translateY(100vh) rotate(0deg);
        opacity: 0;
      }
      10% {
        opacity: 0.1;
      }
      90% {
        opacity: 0.1;
      }
      100% {
        transform: translateY(-100px) rotate(360deg);
        opacity: 0;
      }
    }

    /* Main content */
    .main-content {
      position: fixed;
      top: var(--header-h);
      left: 0;
      right: 0;
      bottom: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
      overflow: hidden;
      z-index: 10;
    }

    .search-container {
      display: flex;
      justify-content: center;
      align-items: center;
      width: 100%;
      max-width: 600px;
    }

    .search-card {
      background: var(--glass-bg);
      backdrop-filter: blur(20px);
      border: 2px solid var(--glass-border);
      border-radius: 24px;
      padding: 50px 40px;
      box-shadow: var(--shadow-heavy);
      text-align: center;
      width: 100%;
      max-height: calc(100vh - var(--header-h) - 40px);
      overflow-y: auto;
      position: relative;
      animation: slideInUp 0.8s ease-out;
    }

    @keyframes slideInUp {
      from {
        opacity: 0;
        transform: translateY(50px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .card-header {
      margin-bottom: 40px;
    }

    .medical-cross {
      width: 100px;
      height: 100px;
      background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-teal) 100%);
      border-radius: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 25px;
      position: relative;
      box-shadow: 0 10px 30px rgba(37, 99, 235, 0.3);
      animation: medicalBounce 3s infinite;
    }

    .medical-cross::before,
    .medical-cross::after {
      content: '';
      position: absolute;
      background: white;
      border-radius: 4px;
    }

    .medical-cross::before {
      width: 60px;
      height: 12px;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
    }

    .medical-cross::after {
      width: 12px;
      height: 60px;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
    }

    @keyframes medicalBounce {
      0%, 20%, 50%, 80%, 100% {
        transform: translateY(0);
      }
      40% {
        transform: translateY(-8px);
      }
      60% {
        transform: translateY(-4px);
      }
    }

    .card-title {
      font-size: 2.2rem;
      font-weight: 700;
      color: var(--primary-blue);
      margin-bottom: 10px;
      text-shadow: 0 2px 10px rgba(37, 99, 235, 0.1);
    }

    .card-subtitle {
      font-size: 1.1rem;
      color: var(--text-secondary);
      font-weight: 400;
      margin-bottom: 30px;
    }

    .form-group {
      margin-bottom: 30px;
      position: relative;
    }

    .input-wrapper {
      position: relative;
      display: flex;
      align-items: center;
    }

    .input-icon {
      position: absolute;
      left: 20px;
      color: var(--primary-blue);
      font-size: 1.3rem;
      z-index: 2;
      transition: all 0.3s ease;
    }

    .app-input {
      width: 100%;
      padding: 20px 20px 20px 60px;
      font-size: 1.2rem;
      font-weight: 500;
      background: white;
      border: 3px solid var(--light-blue);
      border-radius: 16px;
      color: var(--text-primary);
      transition: all 0.3s ease;
      box-shadow: inset 0 2px 10px rgba(37, 99, 235, 0.05);
    }

    .app-input::placeholder {
      color: var(--text-secondary);
      font-weight: 400;
    }

    .app-input:focus {
      outline: none;
      border-color: var(--primary-blue);
      background: #fafbff;
      box-shadow: 0 0 0 0.25rem rgba(37, 99, 235, 0.1), inset 0 2px 10px rgba(37, 99, 235, 0.05);
      transform: translateY(-2px);
    }

    .app-input:focus + .input-icon {
      color: var(--primary-teal);
      transform: scale(1.1);
    }

    .app-button {
      width: 100%;
      padding: 18px 30px;
      font-size: 1.3rem;
      font-weight: 700;
      background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-teal) 100%);
      border: none;
      border-radius: 16px;
      color: white;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 8px 25px rgba(37, 99, 235, 0.3);
      position: relative;
      overflow: hidden;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .app-button::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s;
    }

    .app-button:hover {
      background: linear-gradient(135deg, var(--accent-blue) 0%, var(--accent-teal) 100%);
      transform: translateY(-3px);
      box-shadow: 0 12px 35px rgba(37, 99, 235, 0.4);
    }

    .app-button:hover::before {
      left: 100%;
    }

    .app-button:active {
      transform: translateY(-1px);
    }

    .loading-spinner {
      display: none;
      margin-right: 10px;
    }

    /* Responsive Design */
    @media (max-width: 767.98px) {
      :root {
        --header-h: 64px;
      }
      
      .header-container {
        padding: 0 12px;
      }
      
      .main-content {
        padding: 16px;
      }
      
      .search-card {
        padding: 30px 25px;
        border-radius: 20px;
        margin: 0;
        max-height: calc(100vh - var(--header-h) - 32px);
      }
      
      .medical-cross {
        width: 80px;
        height: 80px;
        margin-bottom: 20px;
      }
      
      .card-title {
        font-size: 1.6rem;
        margin-bottom: 8px;
      }
      
      .card-subtitle {
        font-size: 0.95rem;
        margin-bottom: 25px;
      }
      
      .app-input {
        padding: 16px 16px 16px 50px;
        font-size: 1.1rem;
      }
      
      .input-icon {
        left: 15px;
        font-size: 1.1rem;
      }
      
      .app-button {
        padding: 15px 25px;
        font-size: 1.1rem;
      }
      
      .btn-user {
        padding: 12px 14px;
        font-size: 13px;
      }
      
      .btn-back {
        padding: 12px 16px;
        font-size: 14px;
      }
      
      .card-header {
        margin-bottom: 30px;
      }
      
      .form-group {
        margin-bottom: 25px;
      }
    }

    @media (max-width: 575.98px) {
      .header-container {
        padding: 0 10px;
      }
      
      .main-content {
        padding: 12px;
      }
      
      .search-card {
        padding: 25px 20px;
        margin: 0;
        max-height: calc(100vh - var(--header-h) - 24px);
      }
      
      .medical-cross {
        width: 70px;
        height: 70px;
      }
      
      .card-title {
        font-size: 1.4rem;
      }
      
      .card-subtitle {
        font-size: 0.9rem;
      }
      
      .app-input {
        padding: 14px 14px 14px 45px;
        font-size: 1rem;
      }
      
      .app-button {
        padding: 14px 20px;
        font-size: 1rem;
      }
    }

    /* แนวนอน (Landscape) สำหรับ mobile */
    @media (max-height: 600px) and (orientation: landscape) {
      .main-content {
        padding: 8px;
      }
      
      .search-card {
        padding: 20px 25px;
        max-height: calc(100vh - var(--header-h) - 16px);
      }
      
      .medical-cross {
        width: 60px;
        height: 60px;
        margin-bottom: 15px;
      }
      
      .card-title {
        font-size: 1.3rem;
        margin-bottom: 5px;
      }
      
      .card-subtitle {
        font-size: 0.85rem;
        margin-bottom: 20px;
      }
      
      .card-header {
        margin-bottom: 20px;
      }
      
      .form-group {
        margin-bottom: 20px;
      }
      
      .app-input {
        padding: 12px 12px 12px 40px;
        font-size: 0.95rem;
      }
      
      .app-button {
        padding: 12px 20px;
        font-size: 0.95rem;
      }
    }

    /* Enhanced Error Modal */
    .error-modal .modal-content {
      border: 3px solid var(--danger-color);
      box-shadow: 0 20px 60px rgba(239, 68, 68, 0.2);
    }

    .error-icon {
      background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
      animation: errorShake 0.8s ease-in-out;
    }

    @keyframes errorShake {
      0%, 100% { transform: translateX(0); }
      25% { transform: translateX(-8px); }
      75% { transform: translateX(8px); }
    }

    /* Animation */
    .fade-in {
      opacity: 0;
      animation: fadeIn 0.6s ease forwards;
    }

    @keyframes fadeIn {
      to { opacity: 1; }
    }

    /* Loading State */
    .loading {
      opacity: 0;
      transition: opacity 0.4s ease;
    }

    .loaded {
      opacity: 1;
    }
  </style>

  <script>
    // เรียกผ่าน proxy ภายในเสมอ ไม่เปิดเผย URL ปลายทางของโรงพยาบาลให้ฝั่ง browser
    // ตัว proxy จะเป็นผู้แนบ token และเลือกว่าจะยิงไป API จริงหรือตอบจากข้อมูลจำลอง
    // (ควบคุมด้วย DEMO_MODE)
    const apiUrlPat      = "/api/pat.php";
    const apiUrlVital    = "/api/vital.php";
    const apiUrlLocation = "/api/location.php";
  </script>
</head>
<body class="loading">

<div class="floating-medical">
  <div class="medical-icon"><i class="fas fa-stethoscope"></i></div>
  <div class="medical-icon"><i class="fas fa-heartbeat"></i></div>
  <div class="medical-icon"><i class="fas fa-user-md"></i></div>
  <div class="medical-icon"><i class="fas fa-hospital"></i></div>
  <div class="medical-icon"><i class="fas fa-pills"></i></div>
</div>

<header class="app-header">
  <div class="header-container">
    <!-- Left Section - Back Button -->
    <div class="header-left">
      <button class="btn-back" onclick="clearSessionAndBack()" aria-label="ย้อนกลับ">
        <i class="bi bi-arrow-left"></i>
        <span class="back-text">ย้อนกลับ</span>
      </button>
    </div>

    <!-- Right Section - User Menu -->
    <div class="header-right">
      <?php if ($is_admin === 1): ?>
        <div class="dropdown">
          <button class="notif-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="การแจ้งเตือน">
            <i class="fa-solid fa-bell"></i>
            <?php if ($pending_count > 0): ?>
              <span class="badge-dot"><?= htmlspecialchars((string)$pending_count) ?></span>
            <?php endif; ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end" style="min-width:320px">
            <li class="dropdown-header px-3 pb-2">
              <i class="fa-solid fa-user-clock me-2 text-primary"></i> ผู้รออนุมัติ
            </li>
            <?php if ($pending_count > 0): ?>
              <?php foreach ($pending_users as $u): ?>
                <li>
                  <a class="dropdown-item text-wrap" href="approve_users.php?id=<?= htmlspecialchars((string)$u['id']) ?>">
                    <i class="fa-solid fa-user me-2 text-primary"></i>
                    <?= htmlspecialchars(trim(($u['first_name'] ?? '').' '.($u['last_name'] ?? ''))) ?>
                  </a>
                </li>
              <?php endforeach; ?>
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item" href="approve_users.php">
                  <i class="fa-solid fa-list-check me-2 text-primary"></i> ดูทั้งหมด
                </a>
              </li>
            <?php else: ?>
              <li>
                <span class="dropdown-item text-muted text-center">
                  <i class="fa-regular fa-circle-check me-2"></i> ไม่มีรายการแจ้งเตือน
                </span>
              </li>
            <?php endif; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="dropdown">
        <button class="btn btn-user dropdown-toggle" id="profileMenu" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="fa-solid fa-user-md"></i>
          <span class="user-text"><?= $full_name ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileMenu">
          <li class="dropdown-header px-3 pb-2">
            <i class="fa-solid fa-hospital me-2 text-primary"></i> เมนูผู้ใช้
          </li>
          <li>
            <a class="dropdown-item d-flex align-items-center" href="view_history.php">
              <i class="fa-solid fa-history me-2 text-primary"></i> ประวัติการกรอกแบบฟอร์ม
            </a>
          </li>
          <li>
            <a class="dropdown-item d-flex align-items-center" href="total.php">
              <i class="fa-solid fa-chart-bar me-2 text-success"></i> ยอดรวมย้อนหลัง
            </a>
          </li>
          <?php if ($is_admin === 1): ?>
            <li>
              <a class="dropdown-item d-flex align-items-center" href="approve_users.php">
                <i class="fa-solid fa-user-check me-2 text-primary"></i> ยืนยันผู้มาสมัคร
              </a>
            </li>
          <?php endif; ?>
          <li><hr class="dropdown-divider"></li>
          <li>
            <a class="dropdown-item d-flex align-items-center text-danger" href="../LOGIN/logout.php">
              <i class="fa-solid fa-right-from-bracket me-2 text-danger"></i> ออกจากระบบ
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>
</header>

<main class="main-content">
  <div class="search-container">
    <div class="search-card">
      <div class="card-header">
        <div class="medical-cross"></div>
        <h1 class="card-title">ระบบค้นหาผู้ป่วย</h1>
        <p class="card-subtitle">กรุณากรอกหมายเลข HN เพื่อเข้าถึงข้อมูลผู้ป่วย</p>
      </div>
      <form id="searchForm" method="POST" onsubmit="handleSubmit(event)" novalidate>
        <div class="form-group">
          <div class="input-wrapper">
            <input
              type="text"
              id="hn"
              name="hn"
              class="app-input"
              placeholder="กรอกหมายเลข HN (7 หลัก)"
              required
              maxlength="7"
              inputmode="numeric"
              oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0, 7);"
              title="กรุณากรอกหมายเลข HN ที่เป็นตัวเลข 7 หลักเท่านั้น"
            >
            <i class="fas fa-id-card input-icon"></i>
          </div>
        </div>
        <button type="submit" class="app-button" id="searchButton">
          <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
          </div>
          <span class="button-text">
            <i class="fas fa-search me-2"></i>ค้นหาข้อมูลผู้ป่วย
          </span>
        </button>
      </form>
    </div>
  </div>
</main>

<script>
  function clearSessionAndBack(){
    try{ sessionStorage.clear(); }catch(e){}
    window.location.href = 'selectform.php';
  }

  // อัปเดตค่าความสูง header ให้ main เต็มเต็มหน้าจอพอดี ทุกขนาด/การหมุนจอ
  function updateHeaderHeight(){
    const header = document.querySelector('.app-header');
    if (header) {
      const height = header.offsetHeight;
      document.documentElement.style.setProperty('--header-h', height + 'px');
    }
  }

  // Loading animation
  function initializeApp() {
    updateHeaderHeight();
    setTimeout(() => {
      document.body.classList.remove('loading');
      document.body.classList.add('loaded');
    }, 100);
  }

  // Event listeners
  window.addEventListener('load', initializeApp);
  window.addEventListener('resize', updateHeaderHeight);
  window.addEventListener('orientationchange', () => {
    setTimeout(updateHeaderHeight, 100);
  });

  async function handleSubmit(event) {
    event.preventDefault();
    const hnInput = document.getElementById('hn');
    const searchButton = document.getElementById('searchButton');
    const loadingSpinner = searchButton.querySelector('.loading-spinner');
    const buttonText = searchButton.querySelector('.button-text');

    // --- รับค่าและทำความสะอาด ---
    const raw = hnInput.value;
    const hnClean = String(raw || '').replace(/\D/g, '').substring(0, 7);
    console.log('raw:', JSON.stringify(raw), 'hnClean:', hnClean, 'len:', hnClean.length);

    // ตรวจ 7 หลักเท่านั้น
    if (hnClean.length !== 7) {
      showValidationError('กรุณากรอก HN เป็นตัวเลข 7 หลัก');
      hnInput.focus();
      return;
    }

    // Loading state
    searchButton.disabled = true;
    loadingSpinner.style.display = 'inline-block';
    buttonText.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>กำลังค้นหา...';

    // Payload
    const payloadOPD = { data: { hn: hnClean, pattypeid: "10" } }; // OPD
    const payloadIPD = { data: { hn: hnClean, pattypeid: "20" } }; // IPD
    const payloadVital = { data: { hn: hnClean } };

    try {
      // เรียก 3 API พร้อมกัน: OPD, IPD, Vital
      const [opdRes, ipdRes, vitalRes] = await Promise.all([
        fetch(apiUrlPat, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payloadOPD)
        }),
        fetch(apiUrlPat, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payloadIPD)
        }),
        fetch(apiUrlVital, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payloadVital)
        })
      ]);

      if (!opdRes.ok) throw new Error('ไม่สามารถเชื่อมต่อกับ API (hnforpatvisitandloction OPD)');
      if (!ipdRes.ok) throw new Error('ไม่สามารถเชื่อมต่อกับ API (hnforpatvisitandloction IPD)');
      if (!vitalRes.ok) throw new Error('ไม่สามารถเชื่อมต่อกับ API (vitalsign)');

      const [opdJson, ipdJson, vitalJson] = await Promise.all([
        opdRes.json(), ipdRes.json(), vitalRes.json()
      ]);

      // ===== เก็บข้อมูลผู้ป่วย (fallback: ใช้จาก OPD ถ้ามี, ถ้าไม่มีใช้ IPD) =====
      const basePat = (opdJson && opdJson.data && opdJson.data[0])
        ? opdJson.data[0]
        : (ipdJson && ipdJson.data && ipdJson.data[0])
        ? ipdJson.data[0]
        : null;

      if (basePat) {
        sessionStorage.setItem('first_name', basePat.firstname || '');
        sessionStorage.setItem('last_name', basePat.lastname || '');
        sessionStorage.setItem('age', basePat.ageday ? Math.floor(basePat.ageday / 365) : '');
        sessionStorage.setItem('hn', basePat.hn || '');
        sessionStorage.setItem('an', basePat.an || '');
      } else {
        showNoPatientFound();
        return;
      }

      // ===== เก็บ weight / height =====
      if (vitalJson && vitalJson.data && vitalJson.data.length > 0) {
        const vs = vitalJson.data[0];
        sessionStorage.setItem('weight', vs.weight ?? '');
        sessionStorage.setItem('height', vs.height ?? '');
      } else {
        console.warn('ไม่พบ weight/height จาก vitalsign');
        sessionStorage.setItem('weight', '');
        sessionStorage.setItem('height', '');
      }

      // ====== โค้ดสร้าง token เดิมของคุณ (คงเดิม) ======
      <?php
      $newToken = 'null';
      $newExpirationTimeUnix = 0;
      $secure_flag_js_php = 'false';
      if (isset($_SESSION['user_id']) && isset($_SESSION['first_name'])) {
        $newIssuedAt = time();
        $newExpirationTimeUnix = $newIssuedAt + (60 * 60 * 2);
        $newPayload = [
          'user_id' => $_SESSION['user_id'],
          'citizen_id' => $_SESSION['citizen_id'] ?? '',
          'first_name' => $_SESSION['first_name'],
          'last_name' => $_SESSION['last_name'],
          'is_admin' => $_SESSION['is_admin'],
          'iat' => $newIssuedAt,
          'exp' => $newExpirationTimeUnix
        ];
        $newToken = "'" . JWT::encode($newPayload, $jwtSecretKey, 'HS256') . "'";
        $secure_flag_js_php = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off' ? 'true' : 'false');
      }
      echo "const newToken = " . $newToken . ";\n";
      echo "const newExpirationTimeUnix = " . $newExpirationTimeUnix . ";\n";
      echo "const secure_flag_js = " . $secure_flag_js_php . ";\n";
      ?>

      if (newToken) {
        const expirationDate = new Date(newExpirationTimeUnix * 1000);
        const expiresString = expirationDate.toUTCString();
        let cookieAttributes = `path=/; samesite=Lax;`;
        if (secure_flag_js) cookieAttributes += ` secure=true;`;
        document.cookie = `token=${newToken}; expires=${expiresString}; ${cookieAttributes}`;
      }

      // Show success message before redirect
      showSuccessMessage(basePat);
      setTimeout(() => {
        window.location.href = "../src/PRE/Pre_anes.html";
      }, 1500);

    } catch (error) {
      showErrorMessage('เกิดข้อผิดพลาด: ' + error.message);
    } finally {
      searchButton.disabled = false;
      loadingSpinner.style.display = 'none';
      buttonText.innerHTML = '<i class="fas fa-search me-2"></i>ค้นหาข้อมูลผู้ป่วย';
    }
  }

  function showValidationError(message) {
    const modalHTML = `
      <div id="validationModal" class="modal fade" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
          <div class="modal-content error-modal" style="
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.98) 0%, rgba(255, 255, 255, 0.95) 100%);
            backdrop-filter: blur(20px);
            border: 3px solid var(--warning-color);
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(245, 158, 11, 0.3);
            overflow: hidden;
          ">
            <div class="modal-body text-center p-4">
              <div class="error-icon" style="
                width: 70px;
                height: 70px;
                background: linear-gradient(135deg, var(--warning-color) 0%, #f97316 100%);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 20px;
                box-shadow: 0 10px 25px rgba(245, 158, 11, 0.4);
              ">
                <i class="fas fa-exclamation-triangle" style="font-size: 1.8rem; color: white;"></i>
              </div>
              <h5 style="
                font-size: 1.3rem;
                font-weight: 600;
                color: var(--text-primary);
                margin-bottom: 15px;
                font-family: 'Kanit', sans-serif;
              ">ข้อมูลไม่ถูกต้อง</h5>
              <p style="
                font-size: 1rem;
                color: var(--text-secondary);
                margin-bottom: 25px;
                font-family: 'Kanit', sans-serif;
              ">${message}</p>
              <button type="button" class="btn" data-bs-dismiss="modal" style="
                background: linear-gradient(135deg, var(--warning-color) 0%, #f97316 100%);
                border: none;
                color: white;
                padding: 10px 25px;
                font-size: 1rem;
                font-weight: 600;
                border-radius: 12px;
                box-shadow: 0 6px 20px rgba(245, 158, 11, 0.3);
                transition: all 0.3s ease;
                font-family: 'Kanit', sans-serif;
              ">
                <i class="fas fa-check me-2"></i>เข้าใจแล้ว
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    const modal = new bootstrap.Modal(document.getElementById('validationModal'));
    modal.show();
    document.getElementById('validationModal').addEventListener('hidden.bs.modal', function() {
      this.remove();
    });
  }

  function showSuccessMessage(patientData) {
    const modalHTML = `
      <div id="successModal" class="modal fade" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content" style="
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.98) 0%, rgba(255, 255, 255, 0.95) 100%);
            backdrop-filter: blur(20px);
            border: 3px solid var(--success-color);
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(16, 185, 129, 0.3);
            overflow: hidden;
          ">
            <div class="modal-body text-center p-5">
              <div style="
                width: 90px;
                height: 90px;
                background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 25px;
                box-shadow: 0 12px 30px rgba(16, 185, 129, 0.4);
                animation: successPulse 2s infinite;
              ">
                <i class="fas fa-check" style="font-size: 2.2rem; color: white;"></i>
              </div>
              <h3 style="
                font-size: 1.6rem;
                font-weight: 700;
                color: var(--primary-blue);
                margin-bottom: 15px;
                font-family: 'Kanit', sans-serif;
              ">พบข้อมูลผู้ป่วย</h3>
              <div style="
                background: rgba(37, 99, 235, 0.05);
                border: 2px solid rgba(37, 99, 235, 0.1);
                border-radius: 15px;
                padding: 20px;
                margin: 20px 0;
              ">
                <p style="
                  font-size: 1.2rem;
                  font-weight: 600;
                  color: var(--primary-blue);
                  margin: 0 0 10px 0;
                  font-family: 'Kanit', sans-serif;
                ">${patientData.firstname || ''} ${patientData.lastname || ''}</p>
                <p style="
                  font-size: 1rem;
                  color: var(--text-secondary);
                  margin: 0;
                  font-family: 'Kanit', sans-serif;
                ">HN: ${patientData.hn || ''} | อายุ: ${patientData.ageday ? Math.floor(patientData.ageday / 365) : 'ไม่ระบุ'} ปี</p>
              </div>
              <p style="
                font-size: 1rem;
                color: var(--text-secondary);
                margin-bottom: 0;
                font-family: 'Kanit', sans-serif;
              ">กำลังเข้าสู่แบบฟอร์มการบันทึก...</p>
            </div>
          </div>
        </div>
      </div>
      <style>
        @keyframes successPulse {
          0% { transform: scale(1); box-shadow: 0 12px 30px rgba(16, 185, 129, 0.4); }
          50% { transform: scale(1.05); box-shadow: 0 15px 40px rgba(16, 185, 129, 0.6); }
          100% { transform: scale(1); box-shadow: 0 12px 30px rgba(16, 185, 129, 0.4); }
        }
      </style>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    const modal = new bootstrap.Modal(document.getElementById('successModal'), {
      backdrop: 'static',
      keyboard: false
    });
    modal.show();
  }

  function showErrorMessage(message) {
    const modalHTML = `
      <div id="errorModal" class="modal fade" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content error-modal" style="
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.98) 0%, rgba(255, 255, 255, 0.95) 100%);
            backdrop-filter: blur(20px);
            border: 3px solid var(--danger-color);
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(239, 68, 68, 0.3);
            overflow: hidden;
          ">
            <div class="modal-body text-center p-5">
              <div class="error-icon" style="
                width: 90px;
                height: 90px;
                background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 25px;
                box-shadow: 0 12px 30px rgba(239, 68, 68, 0.4);
                animation: errorShake 0.8s ease-in-out;
              ">
                <i class="fas fa-times" style="font-size: 2.2rem; color: white;"></i>
              </div>
              <h3 style="
                font-size: 1.6rem;
                font-weight: 700;
                color: var(--text-primary);
                margin-bottom: 15px;
                font-family: 'Kanit', sans-serif;
              ">เกิดข้อผิดพลาด</h3>
              <p style="
                font-size: 1.1rem;
                color: var(--text-secondary);
                margin-bottom: 25px;
                line-height: 1.6;
                font-family: 'Kanit', sans-serif;
              ">${message}</p>
              <button type="button" class="btn" data-bs-dismiss="modal" style="
                background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
                border: none;
                color: white;
                padding: 12px 30px;
                font-size: 1.1rem;
                font-weight: 600;
                border-radius: 12px;
                box-shadow: 0 8px 25px rgba(239, 68, 68, 0.3);
                transition: all 0.3s ease;
                font-family: 'Kanit', sans-serif;
              ">
                <i class="fas fa-redo me-2"></i>ลองใหม่อีกครั้ง
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    const modal = new bootstrap.Modal(document.getElementById('errorModal'));
    modal.show();
    document.getElementById('errorModal').addEventListener('hidden.bs.modal', function() {
      this.remove();
    });
  }

  function showNoPatientFound() {
    const modalHTML = `
      <div id="noPatientModal" class="modal fade" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content error-modal" style="
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.98) 0%, rgba(255, 255, 255, 0.95) 100%);
            backdrop-filter: blur(20px);
            border: 3px solid var(--warning-color);
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(245, 158, 11, 0.3);
            overflow: hidden;
          ">
            <div class="modal-body text-center p-5" style="position: relative;">
              <div class="error-icon" style="
                width: 100px;
                height: 100px;
                background: linear-gradient(135deg, #64748b 0%, #475569 100%);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 30px;
                box-shadow: 0 12px 30px rgba(100, 116, 139, 0.4);
                animation: errorShake 0.8s ease-in-out;
              ">
                <i class="fas fa-user-slash" style="font-size: 2.5rem; color: white;"></i>
              </div>
              <h3 style="
                font-size: 1.8rem;
                font-weight: 700;
                color: var(--text-primary);
                margin-bottom: 15px;
                font-family: 'Kanit', sans-serif;
              ">ไม่พบข้อมูลผู้ป่วย</h3>
              <div style="
                background: rgba(245, 158, 11, 0.1);
                border: 2px solid rgba(245, 158, 11, 0.2);
                border-radius: 15px;
                padding: 20px;
                margin: 20px 0 30px 0;
              ">
                <p style="
                  font-size: 1.1rem;
                  color: var(--text-secondary);
                  margin: 0 0 10px 0;
                  line-height: 1.6;
                  font-family: 'Kanit', sans-serif;
                ">
                  ไม่พบข้อมูลผู้ป่วยที่มีหมายเลข HN:
                </p>
                <p style="
                  font-size: 1.3rem;
                  font-weight: 700;
                  color: var(--warning-color);
                  margin: 0 0 10px 0;
                  font-family: 'Kanit', sans-serif;
                ">${document.getElementById('hn').value}</p>
                <p style="
                  font-size: 1rem;
                  color: var(--text-secondary);
                  margin: 0;
                  font-family: 'Kanit', sans-serif;
                ">กรุณาตรวจสอบหมายเลข HN และลองใหม่อีกครั้ง</p>
              </div>
              <button type="button" class="btn" data-bs-dismiss="modal" style="
                background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-teal) 100%);
                border: none;
                color: white;
                padding: 12px 30px;
                font-size: 1.1rem;
                font-weight: 600;
                border-radius: 12px;
                box-shadow: 0 8px 25px rgba(37, 99, 235, 0.3);
                transition: all 0.3s ease;
                font-family: 'Kanit', sans-serif;
              ">
                <i class="fas fa-redo me-2"></i>ลองใหม่อีกครั้ง
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    const modal = new bootstrap.Modal(document.getElementById('noPatientModal'));
    modal.show();
    document.getElementById('noPatientModal').addEventListener('hidden.bs.modal', function() {
      this.remove();
      document.getElementById('hn').focus();
      document.getElementById('hn').select();
    });
  }

  // Auto focus on HN input when page loads
  document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('hn').focus();
  });

  // Enter key support
  document.getElementById('hn').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
      document.getElementById('searchForm').dispatchEvent(new Event('submit'));
    }
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>