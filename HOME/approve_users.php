<?php
session_start();
require_once '../LOGIN/db.php';
require_once '../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// JWT Secret Key
$secretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');

// Get user info from JWT token
$full_name = 'ผู้ใช้ทั่วไป';
$is_admin = 0;
$pending_count = 0;
$pending_users_for_dropdown = [];

// JWT Token validation
if (isset($_COOKIE['token'])) {
    try {
        $decoded = JWT::decode($_COOKIE['token'], new Key($secretKey, 'HS256'));
        
        if ($decoded->exp < time()) {
            setcookie('token', '', time() - 3600, '/');
            header('Location: ../LOGIN/login.php');
            exit();
        }
        
        $first = $decoded->first_name ?? '';
        $last  = $decoded->last_name  ?? '';
        $full_name = htmlspecialchars(trim($first.' '.$last)) ?: 'ผู้ใช้ทั่วไป';
        $is_admin = (int)($decoded->is_admin ?? 0);
        $loggedInUserId = $decoded->user_id;
        
        if ($is_admin != 1) {
            header('Location: ../LOGIN/login.php');
            exit();
        }

        // Get pending count for notification
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE is_approved = 0 AND is_active = 1");
        $stmt->execute();
        $pending_count = (int)$stmt->fetchColumn();

        // Get pending users for dropdown
        $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE is_approved = 0 AND is_active = 1 ORDER BY id DESC LIMIT 8");
        $stmt->execute();
        $pending_users_for_dropdown = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
    } catch (Exception $e) {
        error_log("Invalid token on approve_users.php: " . $e->getMessage());
        setcookie('token', '', time() - 3600, '/');
        header('Location: ../LOGIN/login.php');
        exit();
    }
} else {
    header('Location: ../LOGIN/login.php');
    exit();
}

// Handle approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_id'])) {
    $approve_id = intval($_POST['approve_id']);
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET is_approved = 1 WHERE id = ?");
        if ($stmt->execute([$approve_id])) {
            $_SESSION['message'] = 'ผู้ใช้งานได้รับการอนุมัติเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'เกิดข้อผิดพลาดในการอนุมัติผู้ใช้งาน';
            $_SESSION['message_type'] = 'danger';
        }
    } catch (PDOException $e) {
        error_log("Approval error: " . $e->getMessage());
        $_SESSION['message'] = 'เกิดข้อผิดพลาดทางเทคนิค: ' . $e->getMessage();
        $_SESSION['message_type'] = 'danger';
    }
    
    header('Location: approve_users.php');
    exit;
}

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Get total records
$count_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_approved = 0 AND is_active = 1");
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $records_per_page);

// Get pending users with pagination
$stmt = $pdo->prepare("SELECT id, first_name, last_name, citizen_id, created_at FROM users WHERE is_approved = 0 AND is_active = 1 LIMIT ? OFFSET ?");
$stmt->execute([$records_per_page, $offset]);
$pending_users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>อนุมัติผู้ใช้งาน</title>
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

        /* Header Styles - เหมือน total.php */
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
      justify-content:center;
      text-align:center;
      width:100%;
    }
    .mobile-page-title i{ margin-right:.5rem; }
    @media (max-width: 768px){
      .header-center .header-title{ display:none; }
      .mobile-page-title{ display:flex; font-size: clamp(18px, 5.5vw, 22px); color: var(--text); }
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

        /* Statistics Cards */
        .stats-grid{
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: clamp(16px, 3vw, 20px);
            margin-bottom: clamp(16px, 3vh, 20px);
        }

        .stat-card{
            background: var(--card);
            border: 1px solid rgba(11,114,231,0.08);
            border-radius: var(--radius);
            padding: clamp(20px, 4vw, 24px);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--pri), var(--sec));
            opacity: 0.8;
        }

        .stat-card:hover{
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon{
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #fff;
            flex-shrink: 0;
        }

        .stat-content h3 {
            font-size: clamp(20px, 4vw, 28px);
            font-weight: 700;
            margin: 0 0 4px 0;
            color: var(--ink);
        }

        .stat-content p {
            font-size: clamp(13px, 2.5vw, 15px);
            color: var(--muted);
            margin: 0;
            font-weight: 500;
        }

        /* Main Card */
        .main-card {
            background: var(--card);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(11,114,231,0.08);
            overflow: hidden;
        }

        .card-header-custom {
            background: linear-gradient(135deg, var(--pri), var(--pri-2));
            color: #fff;
            padding: clamp(24px, 5vw, 32px);
            position: relative;
        }

        .card-header-custom::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="80" r="1" fill="rgba(255,255,255,0.1)"/></svg>');
            opacity: 0.4;
        }

        .card-title-custom {
            font-size: clamp(20px, 4vw, 28px);
            font-weight: 700;
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
            z-index: 1;
        }

        .card-subtitle {
            opacity: 0.85;
            font-size: clamp(14px, 2.5vw, 16px);
            margin: 0;
            position: relative;
            z-index: 1;
        }

        /* Alerts */
        .alert-enhanced {
            border: none;
            border-radius: 14px;
            padding: 16px 20px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
            border-left: 4px solid;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success-enhanced {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border-left-color: var(--sec);
        }

        .alert-danger-enhanced {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border-left-color: #ef4444;
        }

        /* Table Styling */
        .table-container {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(11,114,231,0.08);
        }

        .table-enhanced {
            margin: 0;
        }

        .table-enhanced thead {
            background: linear-gradient(135deg, #f8fafc, #e2e8f0);
        }

        .table-enhanced thead th {
            border: none;
            padding: 20px;
            font-weight: 600;
            color: var(--ink);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid rgba(11,114,231,0.1);
        }

        .table-enhanced tbody td {
            padding: 20px;
            border-top: 1px solid rgba(11,114,231,0.08);
            vertical-align: middle;
        }

        .table-enhanced tbody tr {
            transition: all 0.2s ease;
        }

        .table-enhanced tbody tr:hover {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        }

        /* User Avatar */
        .user-avatar {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            color: #fff;
            background: linear-gradient(135deg, var(--pri), var(--pri-2));
            border: 2px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow-sm);
        }

        /* Action Buttons */
        .btn-approve {
            background: linear-gradient(135deg, var(--sec), #22c55e);
            border: none;
            border-radius: 12px;
            padding: 10px 20px;
            color: #fff;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s ease;
            box-shadow: var(--shadow-sm);
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .btn-approve:hover {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            color: #fff;
        }

        .btn-cancel {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 1px solid rgba(11,114,231,0.12);
            color: var(--muted);
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-cancel:hover {
            background: linear-gradient(135deg, #e9ecef, #dee2e6);
            color: var(--ink);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        /* Modal Styling */
        .modal-content {
            border: none;
            border-radius: 20px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--pri), var(--pri-2));
            color: #fff;
            border: none;
            padding: 24px;
            text-align: center;
        }

        .modal-body {
            padding: 32px 24px 24px;
            text-align: center;
        }

        .question-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            color: var(--pri);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 20px;
            box-shadow: var(--shadow-sm);
        }

        /* Badge Styling */
        .badge-status {
            font-size: 12px;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--muted);
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 24px;
            color: var(--pri);
            opacity: 0.5;
        }

        /* Pagination */
        .pagination {
            --bs-pagination-border-radius: 12px;
        }

        .page-link {
            border: 1px solid rgba(11,114,231,0.12);
            color: var(--ink);
            font-weight: 500;
            padding: 12px 16px;
        }

        .page-item.active .page-link {
            background: linear-gradient(135deg, var(--pri), var(--pri-2));
            border-color: var(--pri);
        }

        .page-link:hover, .page-link:focus {
            background: linear-gradient(135deg, var(--pri), var(--pri-2));
            border-color: var(--pri);
            color: #fff;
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .table-enhanced thead th,
            .table-enhanced tbody td {
                padding: 16px 12px;
                font-size: 13px;
            }
            
            .btn-approve {
                padding: 8px 16px;
                font-size: 13px;
            }
        }

        @media (max-width: 575.98px) {
            .header-container {
                padding: 0 10px;
            }
            
            .main-content {
                padding: 8px;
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
                <i class="fa-solid fa-user-check me-2 text-primary"></i>
                อนุมัติผู้ใช้งาน
            </h1>
        </div>

        <!-- Right Section - User Menu -->
        <div class="header-right">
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
                        <?php foreach ($pending_users_for_dropdown as $u): ?>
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
                    <li>
                        <a class="dropdown-item d-flex align-items-center" href="approve_users.php">
                            <i class="fa-solid fa-user-check me-2 text-primary"></i> อนุมัติผู้ใช้งาน
                        </a>
                    </li>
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
      <i class="fa-solid fa-user-check text-primary"></i>
      อนุมัติผู้ใช้งาน
    </h1>

        <!-- Statistics Cards Row -->
        <section class="stats-grid fade-in">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, var(--pri), var(--pri-2));">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $total_records ?></h3>
                    <p>ผู้ใช้งานรออนุมัติ</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, var(--sec), #22c55e);">
                    <i class="fa-solid fa-user-check"></i>
                </div>
                <div class="stat-content">
                    <h3>
                        <?php 
                        $approved_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_approved = 1");
                        echo $approved_stmt->fetchColumn();
                        ?>
                    </h3>
                    <p>ผู้ใช้งานที่อนุมัติแล้ว</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #06b6d4, #0891b2);">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3>
                        <?php 
                        $today_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE() AND is_approved = 0");
                        echo $today_stmt->fetchColumn();
                        ?>
                    </h3>
                    <p>ลงทะเบียนวันนี้</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <div class="stat-content">
                    <h3>
                        <?php 
                        $total_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
                        echo $total_stmt->fetchColumn();
                        ?>
                    </h3>
                    <p>ผู้ใช้งานทั้งหมด</p>
                </div>
            </div>
        </section>

        <!-- Main Card -->
        <div class="main-card fade-in">
            <div class="card-header-custom">
                <h2 class="card-title-custom">
                    <i class="fa-solid fa-user-check"></i>
                    จัดการการอนุมัติผู้ใช้งาน
                </h2>
                <p class="card-subtitle">
                    จัดการการอนุมัติผู้ใช้งานใหม่ในระบบ (หน้า <?= $page ?> จาก <?= $total_pages ?>)
                </p>
            </div>
            
            <div class="card-body p-4">
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-<?= $_SESSION['message_type'] ?> alert-enhanced alert-<?= $_SESSION['message_type'] ?>-enhanced alert-dismissible fade show" role="alert">
                        <i class="fas fa-<?= $_SESSION['message_type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                        <strong><?= htmlspecialchars($_SESSION['message']) ?></strong>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                    ?>
                <?php endif; ?>

                <?php if (empty($pending_users)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fa-solid fa-clipboard-check"></i>
                        </div>
                        <h3 class="h2 mb-3">ไม่มีผู้ใช้งานรออนุมัติ</h3>
                        <p class="lead text-muted">ขณะนี้ไม่มีผู้ใช้งานใหม่ที่ต้องการการอนุมัติ</p>
                        <div class="mt-4">
                            <span class="badge bg-success badge-status">
                                <i class="fa-solid fa-check me-2"></i>ระบบพร้อมใช้งาน
                            </span>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Action Bar -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <span class="badge bg-primary badge-status">
                                <i class="fa-solid fa-users me-2"></i>รออนุมัติ: <?= $total_records ?> คน
                            </span>
                            <span class="badge bg-info badge-status ms-2">
                                <i class="fa-solid fa-file-alt me-2"></i>หน้า <?= $page ?>/<?= $total_pages ?>
                            </span>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary btn-sm" onclick="refreshPage()">
                                <i class="fa-solid fa-sync-alt me-1"></i>รีเฟรช
                            </button>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="table-container">
                        <table class="table table-enhanced table-hover">
                            <thead>
                                <tr>
                                    <th scope="col">
                                        <i class="fa-solid fa-user me-2"></i>ข้อมูลผู้ใช้งาน
                                    </th>
                                    <th scope="col">
                                        <i class="fa-solid fa-id-card me-2"></i>เลขบัตรประชาชน
                                    </th>
                                    <th scope="col" class="text-center">
                                        <i class="fa-solid fa-calendar me-2"></i>วันที่ลงทะเบียน
                                    </th>
                                    <th scope="col" class="text-center">
                                        <i class="fa-solid fa-cogs me-2"></i>การดำเนินการ
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar me-3">
                                                    <?= strtoupper(substr($user['first_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1 fw-bold">
                                                        <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                                                    </h6>
                                                    <small class="text-muted">
                                                        <i class="fa-solid fa-circle text-warning me-1" style="font-size: 0.5rem;"></i>
                                                        รออนุมัติ
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <code class="bg-light px-3 py-2 rounded-pill border">
                                                <?= htmlspecialchars($user['citizen_id']) ?>
                                            </code>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark badge-status">
                                                <i class="fa-solid fa-calendar-alt me-1"></i>
                                                <?= $user['created_at'] ? date('d/m/Y', strtotime($user['created_at'])) : date('d/m/Y') ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-approve" 
                                                    onclick="openModal('<?= addslashes(htmlspecialchars($user['first_name'] . ' ' . $user['last_name'])) ?>', <?= $user['id'] ?>)">
                                                <i class="fa-solid fa-check me-2"></i>อนุมัติ
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= $page > 1 ? '?page=' . ($page - 1) : '#' ?>">
                                        <i class="fa-solid fa-chevron-left me-1"></i>ก่อนหน้า
                                    </a>
                                </li>

                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                
                                if ($start_page > 1): ?>
                                    <li class="page-item"><a class="page-link" href="?page=1">1</a></li>
                                    <?php if ($start_page > 2): ?>
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    <?php endif;
                                endif;

                                for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor;

                                if ($end_page < $total_pages): 
                                    if ($end_page < $total_pages - 1): ?>
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    <?php endif; ?>
                                    <li class="page-item"><a class="page-link" href="?page=<?= $total_pages ?>"><?= $total_pages ?></a></li>
                                <?php endif; ?>

                                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= $page < $total_pages ? '?page=' . ($page + 1) : '#' ?>">
                                        ถัดไป<i class="fa-solid fa-chevron-right ms-1"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal -->
<div class="modal fade" id="approvalModal" tabindex="-1" aria-labelledby="approvalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="approvalModalLabel">
                    <i class="fa-solid fa-question-circle me-2"></i>
                    ยืนยันการอนุมัติ
                </h5>
            </div>
            <div class="modal-body">
                <div class="question-icon">
                    <i class="fa-solid fa-question-circle"></i>
                </div>
                <h4 class="mb-3">ยืนยันการอนุมัติผู้ใช้งาน</h4>
                <p id="modalText" class="text-muted">คุณต้องการอนุมัติผู้ใช้งาน "..." หรือไม่?</p>
                <div class="d-flex justify-content-center gap-3 mt-4">
                    <button type="button" class="btn btn-approve" onclick="confirmApproval()">
                        <i class="fa-solid fa-check me-2"></i>อนุมัติ
                    </button>
                    <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">
                        <i class="fa-solid fa-times me-2"></i>ยกเลิก
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Form -->
<form id="approvalForm" method="POST" style="display: none;">
    <input type="hidden" name="approve_id" id="approveUserId">
</form>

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

    let currentUserId = null;

    function refreshPage() {
        window.location.reload();
    }

    function openModal(userName, userId) {
        currentUserId = userId;
        document.getElementById('modalText').textContent = 
            'คุณต้องการอนุมัติผู้ใช้งาน "' + userName + '" หรือไม่?';
        
        const modal = new bootstrap.Modal(document.getElementById('approvalModal'));
        modal.show();
    }

    function confirmApproval() {
        if (currentUserId) {
            document.getElementById('approveUserId').value = currentUserId;
            document.getElementById('approvalForm').submit();
        }
    }

    // Smooth scrolling
    if ('scrollBehavior' in document.documentElement.style) {
        document.documentElement.style.scrollBehavior = 'smooth';
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>