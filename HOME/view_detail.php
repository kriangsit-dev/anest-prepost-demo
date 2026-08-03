<?php
// เริ่มต้น session
session_start();

// เชื่อมต่อฐานข้อมูล
require_once '../LOGIN/db.php'; 
require_once '../vendor/autoload.php'; // โหลด Firebase JWT Library

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

// ตรวจสอบและโหลด JWT Key จาก Environment Variable
$jwtSecretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');

$loggedInUserId = null;
$isAdmin = false;
$full_name = 'ผู้ใช้ทั่วไป';
$pending_count = 0;
$pending_users = [];

// ตรวจสอบ Token จาก Cookie
if (isset($_COOKIE['token'])) {
    $token = $_COOKIE['token'];
    try {
        $decoded = JWT::decode($token, new Key($jwtSecretKey, 'HS256'));
        if ($decoded->exp < time()) {
            setcookie('token', '', time() - 3600, '/');
            header('Location: ../LOGIN/login.php');
            exit();
        }

        $loggedInUserId = $decoded->user_id;
        $isAdmin = $decoded->is_admin ?? false;
        
        // Get user full name
        $first = $decoded->first_name ?? '';
        $last  = $decoded->last_name  ?? '';
        $full_name = htmlspecialchars(trim($first.' '.$last)) ?: 'ผู้ใช้ทั่วไป';

        // Get pending users count for admin
        if ($isAdmin) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE is_approved = 0 AND is_active = 1");
            $stmt->execute();
            $pending_count = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE is_approved = 0 AND is_active = 1 ORDER BY id DESC LIMIT 8");
            $stmt->execute();
            $pending_users = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

    } catch (Exception $e) {
        error_log("Invalid token on view_detail.php: " . $e->getMessage());
        setcookie('token', '', time() - 3600, '/');
        header('Location: ../LOGIN/login.php');
        exit();
    }
} else {
    header('Location: ../LOGIN/login.php');
    exit();
}

$detail = null;
$created_at_display = 'ไม่พบวันที่';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];

    // ดึงข้อมูลจากฐานข้อมูล
    $sql = "SELECT hn, pre_text, post_text, created_at FROM data_anes WHERE id = :id";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $detail = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($detail && isset($detail['created_at'])) {
            $created_at_display = date('d/m/Y H:i', strtotime($detail['created_at']));
        }

    } catch (PDOException $e) {
        error_log("Error fetching detail: " . $e->getMessage());
        $detail = null;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>รายละเอียดผู้ป่วย</title>
    
    <!-- Vendor CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        :root {
            /* Hospital Color Palette */
            --medical-blue: #1565c0;
            --medical-blue-light: #42a5f5; 
            --medical-teal: #00695c;
            --medical-green: #2e7d32;
            --medical-red: #c62828;
            --medical-orange: #ef6c00;
            
            /* Primary Colors */
            --pri: var(--medical-blue);
            --pri-2: var(--medical-blue-light);
            --sec: var(--medical-teal);
            --accent: var(--medical-green);
            --danger: var(--medical-red);
            --warning: var(--medical-orange);
            
            /* Background & Surface */
            --bg-grad: linear-gradient(135deg, #f8fffe 0%, #f0f9ff 100%);
            --card: linear-gradient(135deg, #ffffff 0%, #fefffe 100%);
            --surface: #ffffff;
            --surface-alt: #f8fafc;
            
            /* Text Colors - High Contrast for Medical Environment */
            --text-primary: #1a202c;
            --text-secondary: #4a5568;
            --text-muted: #718096;
            --text-inverse: #ffffff;
            --text-link: var(--medical-blue);
            
            /* Shadows - Softer for Medical Feel */
            --shadow-sm: 0 2px 8px rgba(26, 32, 44, 0.08);
            --shadow-md: 0 4px 16px rgba(26, 32, 44, 0.12);
            --shadow-lg: 0 8px 24px rgba(26, 32, 44, 0.15);
            
            /* Layout */
            --radius: 12px;
            --radius-sm: 8px;
            --radius-lg: 16px;
            --header-h: 75px;
        }

        * { box-sizing: border-box; }
        
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        
        body {
            font-family: 'Sarabun', 'Kanit', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            font-weight: 400;
            font-size: 16px;
            background: var(--bg-grad);
            color: var(--text-primary);
            line-height: 1.7;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
        }
        
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background: radial-gradient(circle at 30px 30px, rgba(21, 101, 192, 0.03) 2px, transparent 2.1px) 0 0/60px 60px;
            pointer-events: none;
            z-index: -1;
        }

        /* Header Styles - เหมือน total.php */
        .app-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(255, 255, 255, 0.85));
            backdrop-filter: saturate(1.2) blur(20px);
            -webkit-backdrop-filter: saturate(1.2) blur(20px);
            border-bottom: 1px solid rgba(11, 114, 231, 0.1);
            box-shadow: 0 4px 20px rgba(11, 114, 231, 0.08);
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

        .btn-back {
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
        
        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            color: #fff;
        }

        /* Center Section - Title */
        .header-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex: 1;
        }

        .header-title {
            font-size: clamp(20px, 3.5vw, 26px);
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
            text-align: center;
            letter-spacing: 0.02em;
            font-family: 'Sarabun', sans-serif;
        }

        .hn-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--medical-blue), var(--medical-blue-light));
            color: var(--text-inverse);
            padding: 8px 14px;
            border-radius: var(--radius);
            font-size: clamp(13px, 2.5vw, 15px);
            font-weight: 500;
            margin-top: 6px;
            box-shadow: var(--shadow-sm);
            letter-spacing: 0.025em;
        }

        .created-date {
            font-size: clamp(12px, 2vw, 14px);
            color: var(--text-secondary);
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 400;
        }

        /* Right Section - User Menu */
        .header-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            flex: 0 0 auto;
        }

        .notif-btn {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #fff, #f8fbff);
            border: 1px solid rgba(11, 114, 231, 0.12);
            color: var(--pri);
            box-shadow: var(--shadow-sm);
            position: relative;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .notif-btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
            border-color: rgba(11, 114, 231, 0.2);
        }

        .badge-dot {
            position: absolute;
            top: -2px;
            right: -2px;
            background: linear-gradient(135deg, #ff4d4f, #ff2d2f);
            color: #fff;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 6px;
            box-shadow: 0 2px 8px rgba(255, 77, 79, 0.4);
            min-width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-user {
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
        .dropdown-menu {
            border: none;
            border-radius: 16px;
            background: var(--card);
            box-shadow: var(--shadow-md);
            padding: 12px 0;
            margin-top: 8px;
        }

        .dropdown-item {
            padding: 12px 20px;
            border-left: 3px solid transparent;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .dropdown-item:hover {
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

        .mobile-page-title {
            display: none;
            font-family: 'Sarabun', sans-serif;
            font-weight: 600;
            margin: 6px 0 16px 0;
            gap: 10px;
            align-items: center;
            color: var(--text-primary);
        }

        .mobile-page-title i {
            margin-right: .5rem;
            color: var(--medical-blue);
        }

        @media (max-width: 768px) {
            .header-center .header-title,
            .header-center .hn-badge,
            .header-center .created-date {
                display: none;
            }
            
            .mobile-page-title {
                display: flex;
                justify-content: center;
                text-align: center;
                width: 100%;
                font-size: clamp(20px, 5.5vw, 24px);
            }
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

        /* Mobile HN and Date Info */
        .mobile-info {
            display: none;
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 18px;
            margin-bottom: 18px;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(21, 101, 192, 0.08);
            border-left: 4px solid var(--medical-blue);
        }

        .mobile-hn-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--medical-blue), var(--medical-blue-light));
            color: var(--text-inverse);
            padding: 10px 16px;
            border-radius: var(--radius);
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 10px;
            box-shadow: var(--shadow-sm);
            letter-spacing: 0.025em;
        }

        .mobile-created-date {
            font-size: 14px;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 400;
        }

        @media (max-width: 768px) {
            .mobile-info {
                display: block;
            }
        }

        /* Controls Section */
        .controls-section {
            background: var(--card);
            border-radius: var(--radius);
            padding: clamp(16px, 3vw, 20px);
            margin-bottom: clamp(16px, 3vh, 20px);
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(11, 114, 231, 0.08);
            text-align: center;
        }

        .section-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .section-btn {
            background: var(--surface);
            border: 2px solid rgba(21, 101, 192, 0.12);
            color: var(--text-secondary);
            padding: 14px 24px;
            border-radius: var(--radius);
            cursor: pointer;
            font-weight: 500;
            font-size: clamp(14px, 2.5vw, 16px);
            transition: all 0.2s ease;
            white-space: nowrap;
            font-family: 'Sarabun', sans-serif;
            letter-spacing: 0.02em;
        }

        .section-btn.active {
            background: linear-gradient(135deg, var(--medical-blue), var(--medical-blue-light));
            color: var(--text-inverse);
            box-shadow: var(--shadow-md);
            border-color: transparent;
            font-weight: 600;
        }

        .section-btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
            border-color: rgba(21, 101, 192, 0.2);
        }

        /* Card Design */
        .content-card {
            background: var(--card);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(11, 114, 231, 0.08);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .content-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            background: linear-gradient(135deg, var(--medical-blue), var(--medical-blue-light));
            color: var(--text-inverse);
            padding: clamp(18px, 3vw, 22px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            gap: 14px;
        }

        .card-title {
            margin: 0;
            font-size: clamp(17px, 3.5vw, 21px);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 14px;
            font-family: 'Sarabun', sans-serif;
            letter-spacing: 0.02em;
        }

        .card-icon {
            width: 36px;
            height: 36px;
            background: rgba(255, 255, 255, 0.2);
            color: var(--text-inverse);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .card-content {
            padding: clamp(24px, 4vw, 28px);
            font-size: clamp(15px, 2.5vw, 17px);
            line-height: 1.8;
            color: var(--text-primary);
            white-space: pre-wrap;
            word-wrap: break-word;
            max-height: 650px;
            overflow-y: auto;
            font-family: 'Sarabun', sans-serif;
            font-weight: 400;
            letter-spacing: 0.01em;
            background: var(--surface);
        }

        /* Custom Scrollbar */
        .card-content::-webkit-scrollbar {
            width: 6px;
        }

        .card-content::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 3px;
        }

        .card-content::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        .card-content::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Error State */
        .error-state {
            text-align: center;
            padding: clamp(40px, 8vw, 60px);
            background: var(--card);
            border-radius: var(--radius);
            border: 2px dashed #e2e8f0;
        }

        .error-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #ef4444, #f87171);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 24px;
        }

        .error-title {
            font-size: clamp(20px, 4vw, 26px);
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 10px;
            font-family: 'Sarabun', sans-serif;
        }

        .error-message {
            color: var(--text-secondary);
            font-size: clamp(15px, 3vw, 17px);
            font-family: 'Sarabun', sans-serif;
            line-height: 1.6;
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
            
            .section-buttons {
                flex-direction: column;
            }
            
            .section-btn {
                width: 100%;
            }
            
            .card-content {
                max-height: 400px;
            }
        }

        @media (max-width: 575.98px) {
            .header-container {
                padding: 0 10px;
            }
            
            .main-content {
                padding: 8px;
            }
            
            .card-content {
                max-height: 300px;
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

        /* Loading Animation */
        .loading {
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .loaded {
            opacity: 1;
        }

        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }

        /* Focus styles for accessibility */
        .btn-back:focus,
        .section-btn:focus {
            outline: 2px solid var(--pri);
            outline-offset: 2px;
        }
    
        /* === Adjust header center to show ONLY title on desktop === */
        .header-center .hn-badge,
        .header-center .created-date {
            display: none !important;
        }
        /* === Desktop info in main content === */
        .desktop-info {
            display: none;
            justify-content: center;
            align-items: center;
            gap: 14px;
            margin: 6px 0 20px 0;
        }
        .desktop-info .hn-badge,
        .desktop-info .created-date {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            border-radius: 10px;
            background: linear-gradient(135deg, #e3f2fd, #e8f0fe);
            color: var(--text-primary);
            font-weight: 600;
        }
        .desktop-info .hn-badge i,
        .desktop-info .created-date i {
            font-size: 14px;
        }
        @media (min-width: 769px) {
            .desktop-info { display: flex; }
            .mobile-info { display: none !important; }
        }
        /* === Mobile info centered === */
        @media (max-width: 768px) {
            .mobile-info {
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                gap: 8px;
                text-align: center;
            }
            .mobile-hn-badge, .mobile-created-date {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 6px 12px;
                border-radius: 12px;
            }
            .mobile-hn-badge { 
                background: linear-gradient(135deg, #1e88e5, #42a5f5);
                color: white;
                font-weight: 700;
            }
            .mobile-created-date {
                background: #eef6ff;
                color: var(--text-primary);
                font-weight: 600;
            }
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
      <h1 class="header-title">รายละเอียดผู้ป่วย</h1>
      <?php if ($detail && isset($detail['hn'])): ?>
        <div class="hn-badge" aria-label="HN">
          <i class="fas fa-id-card" aria-hidden="true"></i>
          <span>HN: <?php echo htmlspecialchars($detail['hn'] ?? ''); ?></span>
        </div>
        <div class="created-date" aria-label="วันที่สร้าง">
          <i class="fas fa-calendar-alt" aria-hidden="true"></i>
          <span><?php echo htmlspecialchars($created_at_display); ?></span>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right Section - User Menu -->
    <div class="header-right">
      <?php if ($isAdmin === 1 || $isAdmin === true): ?>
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
          <?php if ($isAdmin === 1 || $isAdmin === true): ?>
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
    <!-- Mobile-only title -->
    <h1 class="mobile-page-title">
      <i class="fas fa-file-medical-alt"></i>
      รายละเอียดผู้ป่วย
    </h1>

    <?php if ($detail): ?>
      <!-- Desktop HN and Date Info (centered) -->
      <div class="desktop-info fade-in" aria-label="ข้อมูลผู้ป่วย (เดสก์ท็อป)">
        <div class="hn-badge">
          <i class="fas fa-id-card" aria-hidden="true"></i>
          <span>HN: <?php echo htmlspecialchars($detail['hn'] ?? ''); ?></span>
        </div>
        <div class="created-date">
          <i class="fas fa-calendar-alt" aria-hidden="true"></i>
          <span><?php echo htmlspecialchars($created_at_display); ?></span>
        </div>
      </div>
<?php endif; ?>
<?php if ($detail): ?>
      <!-- Mobile HN and Date Info -->
      <div class="mobile-info fade-in">
        <div class="mobile-hn-badge">
          <i class="fas fa-id-card" aria-hidden="true"></i>
          <span>HN: <?php echo htmlspecialchars($detail['hn'] ?? ''); ?></span>
        </div>
        <div class="mobile-created-date">
          <i class="fas fa-calendar-alt" aria-hidden="true"></i>
          <span>วันที่สร้าง: <?php echo htmlspecialchars($created_at_display); ?></span>
        </div>
      </div>

      <section class="controls-section fade-in">
        <div class="section-buttons">
          <button class="section-btn active" onclick="showSection('preTextSection')" id="preBtn">
            <i class="fas fa-stethoscope me-2"></i>
            PRE ANESTHETIC RECORD
          </button>
          <button class="section-btn" onclick="showSection('postTextSection')" id="postBtn">
            <i class="fas fa-clipboard-check me-2"></i>
            POST ANESTHETIC RECORD
          </button>
        </div>
      </section>

      <article class="content-card fade-in" id="preTextSection">
        <header class="card-header">
          <h2 class="card-title">
            <div class="card-icon">
              <i class="fas fa-stethoscope"></i>
            </div>
            PRE ANESTHETIC RECORD
          </h2>
        </header>
        <div class="card-content" id="preTextContent">
          <?php echo nl2br(htmlspecialchars($detail['pre_text'] ?? '')); ?>
        </div>
      </article>
      
      <article class="content-card fade-in" id="postTextSection" style="display: none;">
        <header class="card-header">
          <h2 class="card-title">
            <div class="card-icon">
              <i class="fas fa-clipboard-check"></i>
            </div>
            POST ANESTHETIC RECORD
          </h2>
        </header>
        <div class="card-content" id="postTextContent">
          <?php echo nl2br(htmlspecialchars($detail['post_text'] ?? '')); ?>
        </div>
      </article>
    <?php else: ?>
      <div class="error-state fade-in" role="alert">
        <div class="error-icon">
          <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
        </div>
        <h2 class="error-title">ไม่พบข้อมูล</h2>
        <p class="error-message">ไม่พบข้อมูลสำหรับ ID นี้ หรือ ID ไม่ถูกต้อง</p>
      </div>
    <?php endif; ?>
  </main>
</div>

<script>
function clearSessionAndBack() {
    try { sessionStorage.clear(); } catch(e) {}
    window.location.href = 'view_history.php';
}

// Update header height for dynamic calculations
function updateHeaderHeight() {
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

// Section switching functionality
function showSection(sectionId) {
    // Hide all sections
    document.getElementById('preTextSection').style.display = 'none';
    document.getElementById('postTextSection').style.display = 'none';
    
    // Remove active class from all buttons
    document.getElementById('preBtn').classList.remove('active');
    document.getElementById('postBtn').classList.remove('active');
    
    // Show selected section and activate button
    if (sectionId === 'preTextSection') {
        document.getElementById('preTextSection').style.display = 'block';
        document.getElementById('preBtn').classList.add('active');
    } else if (sectionId === 'postTextSection') {
        document.getElementById('postTextSection').style.display = 'block';
        document.getElementById('postBtn').classList.add('active');
    }
}

// Keyboard navigation
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        clearSessionAndBack();
    } else if (e.key === '1' && (e.ctrlKey || e.metaKey)) {
        e.preventDefault();
        showSection('preTextSection');
    } else if (e.key === '2' && (e.ctrlKey || e.metaKey)) {
        e.preventDefault();
        showSection('postTextSection');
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