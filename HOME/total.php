<?php
require_once __DIR__ . '/../AUTH/auth.php';
require '../vendor/autoload.php';

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

$user = require_auth();
@date_default_timezone_set('Asia/Bangkok');

// ---- DB Connection ----
// ใช้ตัวเชื่อมต่อกลางตัวเดียวกับหน้าอื่น แทนการสร้าง PDO เองซ้ำซ้อน
try {
  require_once __DIR__ . '/../LOGIN/db.php';
  $pdo = pdo();
} catch (Throwable $e) {
  error_log('total.php DB connect: ' . $e->getMessage());
  http_response_code(500);
  echo 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
  exit;
}

// Get user info from JWT token (similar to selectform.php)
$jwtSecretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');
$full_name     = 'ผู้ใช้ทั่วไป';
$is_admin      = 0;
$pending_count = 0;
$pending_users = [];

// JWT processing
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

        if ($is_admin === 1) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE is_approved = 0 AND is_active = 1");
            $stmt->execute();
            $pending_count = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE is_approved = 0 AND is_active = 1 ORDER BY id DESC LIMIT 8");
            $stmt->execute();
            $pending_users = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Exception $e) {
        setcookie('token', '', time() - 3600, '/');
        header('Location: ../LOGIN/login.php');
        exit();
    }
}

// ---------------- API (AJAX) ---------------- //
if (isset($_GET['action']) && $_GET['action'] === 'fetch') {
    // Quick range: 7d, 30d, 365d | หรือ custom from/to (YYYY-MM-DD)
    $range = $_GET['range'] ?? '7d';
    $from  = isset($_GET['from']) ? trim($_GET['from']) : null;
    $to    = isset($_GET['to'])   ? trim($_GET['to'])   : null;

    $isValidYmd = function($s) {
        $dt = DateTime::createFromFormat('Y-m-d', $s);
        return $dt && $dt->format('Y-m-d') === $s;
    };

    if ($from && $to) {
        if (!$isValidYmd($from) || !$isValidYmd($to)) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'รูปแบบวันที่ไม่ถูกต้อง (YYYY-MM-DD)']);
            exit;
        }
        $startDT = DateTime::createFromFormat('Y-m-d H:i:s', $from.' 00:00:00');
        $endDT   = DateTime::createFromFormat('Y-m-d H:i:s', $to.' 23:59:59');
        if ($startDT > $endDT) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'วันเริ่มต้องไม่มากกว่าวันสิ้นสุด']);
            exit;
        }
        $rangeUsed = 'custom';
    } else {
        $daysMap = ['7d' => 7, '30d' => 30, '365d' => 365];
        $days = $daysMap[$range] ?? 7;
        $endDT   = new DateTime('today 23:59:59');
        $startDT = (clone $endDT)->modify('-' . ($days - 1) . ' days')->setTime(0, 0, 0);
        $rangeUsed = $range;
    }

    $start = $startDT->format('Y-m-d 00:00:00');
    $end   = $endDT->format('Y-m-d 23:59:59');

    // === Query แยก Pre / Post โดยใช้คอลัมน์ created_at (Pre) และ created_at_post (Post) ===
    // หมายเหตุ: ถ้า created_at_post บางแถวเป็น NULL จะไม่ถูกนับเป็น Post
    $sqlPre = "
      SELECT DATE(created_at) AS d, COUNT(*) AS c
      FROM data_anes
      WHERE created_at BETWEEN :start AND :end
      GROUP BY DATE(created_at)
      ORDER BY d ASC
    ";
    $stmtPre = $pdo->prepare($sqlPre);
    $stmtPre->execute(['start' => $start, 'end' => $end]);
    $preRows = $stmtPre->fetchAll();

    $sqlPost = "
      SELECT DATE(created_at_post) AS d, COUNT(*) AS c
      FROM data_anes
      WHERE created_at_post BETWEEN :start AND :end
      GROUP BY DATE(created_at_post)
      ORDER BY d ASC
    ";
    $stmtPost = $pdo->prepare($sqlPost);
    $stmtPost->execute(['start' => $start, 'end' => $end]);
    $postRows = $stmtPost->fetchAll();

    $mapPre  = [];
    $mapPost = [];
    foreach ($preRows as $r)  { $mapPre[$r['d']]  = (int)$r['c']; }
    foreach ($postRows as $r) { $mapPost[$r['d']] = (int)$r['c']; }

    $labels = [];
    $pre    = [];
    $post   = [];
    $totalPre = 0;
    $totalPost= 0;

    $period = new DatePeriod($startDT, new DateInterval('P1D'), (clone $endDT)->modify('+1 day'));
    foreach ($period as $d) {
        $key = $d->format('Y-m-d');
        $p   = $mapPre[$key]  ?? 0;
        $q   = $mapPost[$key] ?? 0;
        $labels[] = $key;
        $pre[]  = $p;
        $post[] = $q;
        $totalPre  += $p;
        $totalPost += $q;
    }

    $todayKey   = (new DateTime())->format('Y-m-d');
    $todayPre   = $mapPre[$todayKey]  ?? 0;
    $todayPost  = $mapPost[$todayKey] ?? 0;

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'labels'    => $labels,
        'pre'       => $pre,
        'post'      => $post,
        'totalPre'  => $totalPre,
        'totalPost' => $totalPost,
        'todayPre'  => $todayPre,
        'todayPost' => $todayPost,
        'start'     => $startDT->format('Y-m-d'),
        'end'       => $endDT->format('Y-m-d'),
        'range'     => $rangeUsed,
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>ยอดรวมการบันทึกแบบฟอร์ม</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Vendor CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
    }

    *{box-sizing:border-box}
    html,body{height:100%;margin:0;padding:0;overflow-x:hidden}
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

    /* Center Section - Title */
    .header-center {
      display: flex;
      align-items: center;
      justify-content: center;
      flex: 1;
    }

    .header-title{
      font-size: clamp(18px, 3.5vw, 24px);
      font-weight: 600;
      color: var(--ink);
      margin: 0;
      text-align: center;
      letter-spacing: 0.3px;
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
      background: linear-gradient(135deg, var(--pri), var(--pri-2)) !important;
      color: #fff !important;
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
      color: #fff !important;
    }

    /* Force dropdown button colors */
    .dropdown-toggle {
      background: linear-gradient(135deg, var(--pri), var(--pri-2)) !important;
      color: #fff !important;
      border: none !important;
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


    /* Mobile title handling */
    .mobile-page-title{
      display:none;
      font-family: 'Kanit', system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, 'Noto Sans', 'Liberation Sans', sans-serif;
      font-weight:600;
      margin: 4px 0 12px 0;
      gap:8px;
      align-items:center;
    }
    .mobile-page-title i{ margin-right:.5rem; }
    @media (max-width: 768px){
      .header-center .header-title{ display:none; }
      .mobile-page-title{ display:flex; justify-content:center; text-align:center; width:100%; font-size: clamp(18px, 5.5vw, 22px); color: var(--text); }
    }

    /* Main Content */
    .main-content {
      position: fixed;
      top: var(--header-h);
      left: 0;
      right: 0;
      bottom: 0;
      display: flex;
      flex-direction: column;
      overflow-y: auto;
      padding: clamp(15px, 2vh, 24px);
    }

    .main-container {
      max-width: 1400px;
      margin: 0 auto;
      width: 100%;
      flex: 1;
    }

    /* Controls Section */
    .controls-section{
      background: var(--card);
      border-radius: var(--radius);
      padding: clamp(20px, 4vw, 24px);
      margin-bottom: clamp(16px, 3vh, 20px);
      box-shadow: var(--shadow-sm);
      border: 1px solid rgba(11,114,231,0.08);
    }

    .controls{
      display: flex;
      gap: 1rem;
      align-items: center;
      flex-wrap: wrap;
    }

    .btn-group{
      display: flex;
      gap: 0.5rem;
      border: 1px solid rgba(11,114,231,0.12);
      border-radius: 14px;
      padding: 6px;
      background: linear-gradient(135deg, #f8fbff, #ffffff);
    }

    .btn{
      appearance: none;
      border: none;
      background: transparent;
      color: var(--muted);
      padding: 10px 16px;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 500;
      font-size: 14px;
      transition: all 0.2s ease;
      white-space: nowrap;
    }

    .btn[aria-pressed="true"]{
      background: linear-gradient(135deg, var(--pri), var(--pri-2));
      color: #fff;
      box-shadow: var(--shadow-sm);
    }

    .custom-range{
      display: flex;
      gap: 0.75rem;
      align-items: center;
      padding: 12px 16px;
      background: linear-gradient(135deg, #ffffff, #f9fbff);
      border: 1px solid rgba(11,114,231,0.12);
      border-radius: 14px;
      flex-wrap: wrap;
    }

    .date-input{
      border: 1px solid rgba(11,114,231,0.12);
      padding: 8px 12px;
      border-radius: 10px;
      font-size: 14px;
      background: #fff;
      transition: all 0.2s ease;
    }

    .date-input:focus{
      outline: none;
      border-color: var(--pri);
      box-shadow: 0 0 0 3px rgba(11,114,231,0.1);
    }

    .apply-btn{
      background: linear-gradient(135deg, var(--sec), #22c55e);
      color: #fff;
      border: none;
      padding: 10px 16px;
      border-radius: 10px;
      font-weight: 500;
      font-size: 14px;
      cursor: pointer;
      transition: all 0.2s ease;
      box-shadow: var(--shadow-sm);
    }

    .apply-btn:hover{
      transform: translateY(-1px);
      box-shadow: var(--shadow-md);
    }

    /* Stats Grid */
    .stats-grid{
      display: grid;
      grid-template-columns: 1fr;
      gap: clamp(16px, 3vw, 20px);
      margin-bottom: clamp(16px, 3vh, 20px);
    }

    @media (min-width: 768px){
      .stats-grid{
        grid-template-columns: 1fr 1fr;
      }
    }

    .stat-card{
      background: var(--card);
      border: 1px solid rgba(11,114,231,0.08);
      border-radius: var(--radius);
      padding: clamp(20px, 4vw, 24px);
      box-shadow: var(--shadow-sm);
      display: flex;
      align-items: center;
      justify-content: space-between;
      transition: all 0.2s ease;
    }

    .stat-card:hover{
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    .stat-left{
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .dot{
      width: 12px;
      height: 12px;
      border-radius: 999px;
      display: inline-block;
    }

    .dot-pre{
      background: linear-gradient(135deg, var(--sec), #22c55e);
    }

    .dot-post{
      background: linear-gradient(135deg, var(--pri), var(--pri-2));
    }

    .stat-title{
      font-weight: 600;
      color: var(--ink);
      font-size: clamp(14px, 3vw, 16px);
    }

    .stat-value{
      font-size: clamp(24px, 5vw, 32px);
      font-weight: 700;
      color: var(--ink);
    }

    /* Range Info */
    .range-info{
      background: var(--card);
      border: 1px solid rgba(11,114,231,0.08);
      border-radius: 14px;
      padding: clamp(16px, 3vw, 20px);
      text-align: center;
      margin-bottom: clamp(16px, 3vh, 20px);
      box-shadow: var(--shadow-sm);
    }

    .error-message{
      display: none;
      color: #ef4444;
      margin-top: 8px;
      font-weight: 500;
    }

    /* Chart Section */
    .chart-section{
      background: var(--card);
      border-radius: var(--radius);
      padding: clamp(20px, 4vw, 24px);
      box-shadow: var(--shadow-sm);
      border: 1px solid rgba(11,114,231,0.08);
    }

    .chart-header{
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 20px;
      border-bottom: 1px solid rgba(11,114,231,0.1);
      padding-bottom: 16px;
    }

    .chart-icon{
      width: 40px;
      height: 40px;
      background: linear-gradient(135deg, var(--pri), var(--pri-2));
      color: #fff;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
    }

    .chart-title{
      font-weight: 600;
      color: var(--ink);
      font-size: clamp(16px, 3.5vw, 20px);
      margin: 0;
    }

    .chart-container{
      position: relative;
      height: 450px;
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
        padding: 12px;
      }
      
      .controls {
        flex-direction: column;
        align-items: stretch;
      }
      
      .btn-group {
        justify-content: center;
      }
      
      .custom-range {
        flex-direction: column;
        align-items: stretch;
      }
      
      .chart-container {
        height: 300px;
      }
    }

    @media (max-width: 575.98px) {
      .header-container {
        padding: 0 10px;
      }
      
      .main-content {
        padding: 8px;
      }
      
      .btn-group {
        flex-direction: column;
      }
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
</head>
<body class="loading">

<header class="app-header">
  <div class="header-container">
    <!-- Left Section - Back Button -->
    <div class="header-left">
      <button class="btn-back" onclick="clearSessionAndBack()" aria-label="ย้อนกลับ">
        <i class="bi bi-arrow-left"></i>
        <span class="back-text">ย้อนกลับ</span>
      </button>
    </div>

    <!-- Center Section - Title -->
    <div class="header-center">
      <h1 class="header-title">
        <i class="fa-solid fa-chart-bar me-2 text-success"></i>
        ยอดรวมการบันทึกแบบฟอร์ม
      </h1>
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

<div class="main-content">
  <main class="main-container">
    <!-- Mobile-only title (moved from header into main content) -->
    <h1 class="mobile-page-title">
      <i class="fa-solid fa-chart-bar text-success"></i>
      ยอดรวมการบันทึกแบบฟอร์ม
    </h1>

    <section class="controls-section fade-in">
      <div class="controls">
        <div class="btn-group" role="tablist" aria-label="ช่วงเวลา">
          <button class="btn" data-range="7d" aria-pressed="true">7 วันล่าสุด</button>
          <button class="btn" data-range="30d" aria-pressed="false">30 วันล่าสุด</button>
          <button class="btn" data-range="365d" aria-pressed="false">1 ปีล่าสุด</button>
        </div>
        <div class="custom-range">
          <label>กำหนดช่วงเอง:</label>
          <input type="date" id="fromDate" class="date-input" aria-label="วันที่เริ่มต้น">
          <span>ถึง</span>
          <input type="date" id="toDate" class="date-input" aria-label="วันที่สิ้นสุด">
          <button class="apply-btn" id="applyRange">แสดงผล</button>
        </div>
      </div>
    </section>

    <section class="stats-grid fade-in">
      <div class="stat-card">
        <div class="stat-left">
          <span class="dot dot-pre"></span>
          <div class="stat-title">ยอดรวมบันทึก Pre รายวัน</div>
        </div>
        <div class="stat-value" id="todayPre">—</div>
      </div>
      <div class="stat-card">
        <div class="stat-left">
          <span class="dot dot-post"></span>
          <div class="stat-title">ยอดรวมบันทึก Post รายวัน</div>
        </div>
        <div class="stat-value" id="todayPost">—</div>
      </div>
    </section>

    <div class="range-info fade-in">
      รวมช่วงที่เลือก — Pre: <strong id="totalPre">—</strong> | Post: <strong id="totalPost">—</strong>
      <div id="rangeLabel" style="margin-top:.25rem;color:var(--muted)"></div>
      <div class="error-message" id="errorMsg"></div>
    </div>

    <section class="chart-section fade-in">
      <div class="chart-header">
        <div class="chart-icon">
          <i class="fa-solid fa-chart-line"></i>
        </div>
        <h2 class="chart-title">แผนภูมิการใช้บริการรายวัน (Pre & Post)</h2>
      </div>
      <div class="chart-container">
        <canvas id="chart"></canvas>
      </div>
    </section>
  </main>
</div>

<script>
  function clearSessionAndBack(){
    try{ sessionStorage.clear(); }catch(e){}
    window.location.href = 'home.php';
  }

  // Update header height for dynamic calculations
  function updateHeaderHeight(){
    const header = document.querySelector('.app-header');
    if (header) {
      const height = header.offsetHeight;
      document.documentElement.style.setProperty('--header-h', height + 'px');
    }
  }

  // Loading animation
  function initializeApp() {
    // Update header height
    updateHeaderHeight();
    
    // Fade in animation
    setTimeout(() => {
      document.body.classList.remove('loading');
      document.body.classList.add('loaded');
    }, 100);
  }

  // Event listeners for header
  window.addEventListener('load', initializeApp);
  window.addEventListener('resize', updateHeaderHeight);
  window.addEventListener('orientationchange', () => {
    setTimeout(updateHeaderHeight, 100);
  });

  // Main application JavaScript
  const getElement = (sel) => document.querySelector(sel);
  const getAllElements = (sel) => Array.from(document.querySelectorAll(sel));

  const rangeBtns = getAllElements('.btn[data-range]');
  rangeBtns.forEach(btn => btn.addEventListener('click', () => {
    rangeBtns.forEach(b => b.setAttribute('aria-pressed', 'false'));
    btn.setAttribute('aria-pressed', 'true');
    getElement('#fromDate').value = ''; 
    getElement('#toDate').value = '';
    loadRange({ range: btn.dataset.range });
  }));

  getElement('#applyRange').addEventListener('click', () => {
    const from = getElement('#fromDate').value, to = getElement('#toDate').value;
    if (!from || !to) return showError('โปรดเลือกวันที่เริ่มต้นและวันที่สิ้นสุด');
    if (new Date(from) > new Date(to)) return showError('วันที่เริ่มต้นต้องไม่มากกว่าวันที่สิ้นสุด');
    rangeBtns.forEach(b => b.setAttribute('aria-pressed', 'false'));
    loadRange({ from, to });
  });

  function showError(msg){ 
    const box = getElement('#errorMsg'); 
    box.textContent = msg; 
    box.style.display = 'block'; 
    setTimeout(() => box.style.display = 'none', 4000); 
  }

  let chart;

  async function loadRange({ range = null, from = null, to = null } = {}) {
    const params = new URLSearchParams({ action: 'fetch' });
    if (from && to) { params.set('from', from); params.set('to', to); }
    else { params.set('range', range || '7d'); }

    try {
      const res = await fetch('?' + params.toString());
      if (!res.ok) {
        try { const j = await res.json(); showError(j.error || 'เกิดข้อผิดพลาดในการดึงข้อมูล'); }
        catch { showError('เกิดข้อผิดพลาดในการดึงข้อมูล'); }
        return;
      }
      const json = await res.json();
      renderStats(json);
      renderChart(json);
    } catch (e) {
      showError('ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้');
    }
  }

  function fmtDateTH(yyyy_mm_dd) {
    const [y, m, d] = yyyy_mm_dd.split('-').map(Number);
    const dt = new Date(y, m - 1, d);
    return dt.toLocaleDateString('th-TH', { day:'2-digit', month:'short', year:'numeric' });
  }

  function renderStats({ todayPre, todayPost, totalPre, totalPost, start, end }) {
    getElement('#todayPre').textContent  = Number(todayPre).toLocaleString('th-TH');
    getElement('#todayPost').textContent = Number(todayPost).toLocaleString('th-TH');
    getElement('#totalPre').textContent  = Number(totalPre).toLocaleString('th-TH');
    getElement('#totalPost').textContent = Number(totalPost).toLocaleString('th-TH');
    getElement('#rangeLabel').textContent = `ช่วงเวลา: ${fmtDateTH(start)} — ${fmtDateTH(end)}`;
  }

  function renderChart({ labels, pre, post }) {
    const ctx = document.getElementById('chart').getContext('2d');

    const green = '#10b981';
    const blue  = '#1e40af';

    const gradPre = ctx.createLinearGradient(0, 0, 0, ctx.canvas.height);
    gradPre.addColorStop(0, 'rgba(16, 185, 129, 0.20)');
    gradPre.addColorStop(1, 'rgba(16, 185, 129, 0.02)');
    const gradPost = ctx.createLinearGradient(0, 0, 0, ctx.canvas.height);
    gradPost.addColorStop(0, 'rgba(30, 64, 175, 0.20)');
    gradPost.addColorStop(1, 'rgba(30, 64, 175, 0.02)');

    const dsPre = { 
      label:'Pre', 
      data:pre, 
      borderColor:green, 
      backgroundColor:gradPre, 
      fill:true, 
      tension:.35, 
      borderWidth:3, 
      pointRadius:4, 
      pointBackgroundColor:green, 
      pointBorderColor:'#fff', 
      pointBorderWidth:2,
      pointHoverRadius:6
    };
    
    const dsPost= { 
      label:'Post', 
      data:post, 
      borderColor:blue,  
      backgroundColor:gradPost, 
      fill:true, 
      tension:.35, 
      borderWidth:3, 
      pointRadius:4, 
      pointBackgroundColor:blue,  
      pointBorderColor:'#fff', 
      pointBorderWidth:2,
      pointHoverRadius:6
    };

    const options = {
      responsive: true, 
      maintainAspectRatio: false,
      plugins: {
        legend: { 
          display:true, 
          position:'top',
          labels: {
            usePointStyle: true,
            font: { size: 14, weight: '500' },
            padding: 20
          }
        },
        tooltip: { 
          backgroundColor:'rgba(255,255,255,.95)', 
          titleColor:'#374151', 
          bodyColor:'#374151', 
          borderColor:'#e5e7eb', 
          borderWidth:1, 
          cornerRadius:12, 
          padding:16,
          titleFont: { size: 14, weight: '600' },
          bodyFont: { size: 13 }
        }
      },
      scales: {
        x: { 
          grid: { display:false }, 
          ticks:{ 
            color:'#6b7280', 
            font:{ size:12, weight:'500' }, 
            callback:(v,i)=>{ 
              const [y,m,d]=labels[i].split('-').map(Number); 
              return new Date(y,m-1,d).toLocaleDateString('th-TH',{day:'2-digit',month:'short'});
            } 
          } 
        },
        y: { 
          beginAtZero:true, 
          grid:{ color:'rgba(107,114,128,0.1)', drawBorder:false }, 
          ticks:{ 
            precision:0, 
            color:'#6b7280', 
            font:{ size:12, weight:'500' }, 
            callback:(val)=>Number(val).toLocaleString('th-TH') 
          } 
        }
      },
      interaction: { intersect:false, mode:'index' }
    };

    if (!chart) {
      chart = new Chart(ctx, { 
        type:'line', 
        data:{ labels, datasets:[dsPre, dsPost] }, 
        options 
      });
    } else { 
      chart.data.labels = labels; 
      chart.data.datasets = [dsPre, dsPost]; 
      chart.options = options; 
      chart.update('active'); 
    }
  }

  // init dates + first load
  (function initDates() {
    const now = new Date(), y = now.getFullYear(), m = String(now.getMonth() + 1).padStart(2,'0');
    const lastDay = new Date(y, now.getMonth() + 1, 0).getDate();
    getElement('#fromDate').value = `${y}-${m}-01`; 
    getElement('#toDate').value = `${y}-${m}-${String(lastDay).padStart(2,'0')}`;
  })();
  
  loadRange({ range: '7d' });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { 
      rangeBtns.forEach(b => b.setAttribute('aria-pressed','false')); 
      rangeBtns[0].setAttribute('aria-pressed','true'); 
      getElement('#fromDate').value = ''; 
      getElement('#toDate').value = ''; 
      loadRange({ range: '7d' }); 
    }
  });

  // Smooth scrolling for mobile
  if ('scrollBehavior' in document.documentElement.style) {
    document.documentElement.style.scrollBehavior = 'smooth';
  }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>