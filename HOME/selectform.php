<?php
session_start();
require '../LOGIN/db.php';
require '../vendor/autoload.php';

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

$jwtSecretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');
$full_name     = 'ผู้ใช้ทั่วไป';
$is_admin      = 0;
$pending_count = 0;
$pending_users = [];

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
} else {
    header('Location: ../LOGIN/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>เลือกแบบฟอร์ม</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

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

    /* Header Styles - เหมือน search.php เป๊ะๆ */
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

    
@media (max-width: 768px){
  .btn-back{
    padding: 12px 14px;
    font-size: 14px;
    min-height: 48px;
    border-radius: 12px;
    gap: 10px;
  }
  .btn-back i{ font-size: 18px; }
  .btn-back .back-text{ line-height: 1; }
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
      overflow: hidden;
    }

    .main-fill{
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      align-items: center;
      padding: clamp(15px, 2vh, 20px) clamp(16px, 3vw, 24px);
      max-width: 1400px;
      margin: 0 auto;
      width: 100%;
      overflow-y: auto;
    }

    /* Page Title */
    .page-title{
      text-align: center;
      margin-bottom: clamp(15px, 2vh, 20px);
      width: 100%;
    }

    .page-title h2{
      font-weight: 600;
      font-size: clamp(18px, 3.5vw, 24px);
      letter-spacing: 0.3px;
      margin: 0;
      color: var(--ink);
    }

    .page-title .lead{
      display: block;
      color: var(--muted);
      font-weight: 300;
      font-size: clamp(12px, 2.2vw, 14px);
      margin-top: 4px;
    }

    .title-rule{
      width: 70px;
      height: 3px;
      border-radius: 999px;
      margin: 10px auto 0;
      background: linear-gradient(90deg, var(--pri), var(--sec));
      box-shadow: 0 6px 14px rgba(43,182,115,0.25);
    }

    /* Cards Section */
    .cards-section {
      width: 100%;
      max-width: 1000px;
      margin: 0 auto;
      flex: 1;
      display: flex;
      align-items: flex-start;
      padding-top: clamp(10px, 2vh, 20px);
    }

    /* Cards */
    .card-menu{
      background: var(--card);
      border: 1px solid rgba(11,114,231,0.08);
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      padding: clamp(35px, 8vw, 50px);
      height: 100%;
      min-height: clamp(220px, 30vh, 280px);
      position: relative;
      overflow: hidden;
      transition: all 0.3s ease;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .card-menu:hover{
      transform: translateY(-8px);
      box-shadow: var(--shadow-md);
      border-color: rgba(11,114,231,0.20);
    }

    .card-pre{--edge:var(--pri)}
    .card-post{--edge:var(--sec)}

    .edge{
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 6px;
      background: linear-gradient(90deg, var(--edge), transparent);
      opacity: 0.9;
    }

    .big-icon{
      font-size: clamp(56px, 12vw, 80px);
      color: var(--edge);
      margin: 0 0 20px;
      display: block;
      text-align: center;
    }

    .title{
      font-size: clamp(20px, 5vw, 28px);
      font-weight: 600;
      margin: 0 0 16px;
      color: var(--ink);
      line-height: 1.3;
      text-align: center;
    }

    .sub{
      color: var(--muted);
      font-size: clamp(15px, 3.5vw, 18px);
      margin: 0;
      line-height: 1.5;
      text-align: center;
    }

    .ghost-link{
      display: block;
      text-decoration: none;
      color: inherit;
    }

    /* Responsive Design */
    @media (max-width: 767.98px) {
      :root {
        --header-h: 64px;
      }
      
      .header-container {
        padding: 0 12px;
      }
      
      .main-fill {
        padding: 12px 12px;
        justify-content: flex-start;
      }
      
      .page-title {
        margin-bottom: 12px;
      }
      
      .page-title h2 {
        font-size: clamp(16px, 4.5vw, 20px);
      }
      
      .page-title .lead {
        font-size: clamp(11px, 3vw, 13px);
      }
      
      .cards-section {
        max-width: none;
        width: 100%;
        padding-top: 5px;
      }
      
      .card-menu {
        min-height: clamp(180px, 25vh, 240px);
        padding: clamp(28px, 7vw, 40px);
      }
      
      .big-icon {
        font-size: clamp(48px, 14vw, 70px);
        margin-bottom: 16px;
      }
      
      .title {
        font-size: clamp(18px, 5.5vw, 24px);
        margin-bottom: 12px;
      }
      
      .sub {
        font-size: clamp(14px, 4vw, 16px);
      }
      
      .btn-user {
        padding: 10px 14px;
        font-size: 13px;
      }
      
      .btn-back {
        padding: 12px 16px;
        font-size: 14px;
      }
    }

    @media (max-width: 575.98px) {
      .header-container {
        padding: 0 10px;
      }
      
      .main-fill {
        padding: 12px 8px;
      }
      
      .card-menu {
        min-height: 150px;
        padding: 20px 16px;
      }
    }

    /* แนวนอน (Landscape) สำหรับ mobile */
    @media (max-height: 500px) and (orientation: landscape) {
      .main-fill {
        padding: 8px 12px;
      }
      
      .page-title {
        margin-bottom: 12px;
      }
      
      .page-title h2 {
        font-size: 20px;
      }
      
      .page-title .lead {
        font-size: 13px;
      }
      
      .card-menu {
        min-height: 120px;
        padding: 16px 20px;
      }
      
      .big-icon {
        font-size: 36px;
        margin-bottom: 8px;
      }
      
      .title {
        font-size: 16px;
        margin-bottom: 6px;
      }
      
      .sub {
        font-size: 13px;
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
  <main class="container-fluid main-fill">
    <section class="page-title fade-in">
      <h2>
        <i class="fa-solid fa-clipboard-list me-2 text-primary"></i>
        เลือกประเภทแบบฟอร์มที่ต้องการ
      </h2>
      <span class="lead">โปรดเลือกแบบฟอร์มที่ต้องการใช้งาน</span>
      <div class="title-rule"></div>
    </section>

    <section class="cards-section fade-in">
      <div class="row justify-content-center g-4 g-xl-5 w-100">
        <div class="col-12 col-md-6 col-xl-6 d-flex">
          <a class="ghost-link w-100" href="search.php" aria-label="แบบฟอร์ม Pre Anesthetic">
            <div class="card-menu card-pre h-100">
              <div class="edge"></div>
              <i class="fa-solid fa-file-medical big-icon"></i>
              <p class="title">PRE ANESTHETIC FORM</p>
              <p class="sub">แบบฟอร์มประเมินก่อนการระงับความรู้สึก</p>
            </div>
          </a>
        </div>

        <div class="col-12 col-md-6 col-xl-6 d-flex">
          <a class="ghost-link w-100" href="table_Post.php" aria-label="แบบฟอร์ม Post Anesthetic">
            <div class="card-menu card-post h-100">
              <div class="edge" style="background:linear-gradient(90deg,var(--sec),transparent)"></div>
              <i class="fa-solid fa-notes-medical big-icon"></i>
              <p class="title">POST ANESTHETIC FORM</p>
              <p class="sub">แบบฟอร์มติดตามหลังการระงับความรู้สึก</p>
            </div>
          </a>
        </div>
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

  // Event listeners
  window.addEventListener('load', initializeApp);
  window.addEventListener('resize', updateHeaderHeight);
  window.addEventListener('orientationchange', () => {
    setTimeout(updateHeaderHeight, 100);
  });

  // Smooth scrolling for mobile
  if ('scrollBehavior' in document.documentElement.style) {
    document.documentElement.style.scrollBehavior = 'smooth';
  }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>