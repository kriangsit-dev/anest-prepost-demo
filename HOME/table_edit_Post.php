<?php
// กำหนดให้แสดงข้อผิดพลาดทั้งหมดสำหรับการพัฒนา
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// เรียกใช้งานไฟล์เชื่อมต่อฐานข้อมูล
// ตรวจสอบให้แน่ใจว่า db.php อยู่ในตำแหน่งที่ถูกต้องเมื่อเทียบกับไฟล์นี้

include __DIR__ . '/../LOGIN/db.php'; 

// Include auth and JWT for user info (similar to view_history and table)
require_once __DIR__ . '/../AUTH/auth.php';
require_once '../vendor/autoload.php';

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

$user = require_auth();
$loggedInUserId = $user['user_id'];
$isAdmin = intval($user['is_admin']) === 1;

// Get user info from JWT token
$jwtSecretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');
$full_name = 'ผู้ใช้ทั่วไป';
$is_admin = 0;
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
}

// ตรวจสอบและกรองค่าการค้นหาจาก URL
$search = $_GET['search'] ?? '';
$search = htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); // ป้องกัน XSS

// กำหนดหน้าปัจจุบันและตรวจสอบว่าเป็นตัวเลขที่ถูกต้อง
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10; // จำนวนรายการต่อหน้า
$offset = ($page - 1) * $limit;

$where = "
WHERE 
  (pre_text IS NOT NULL AND pre_text != '') 
  AND (json_data_PRE IS NOT NULL AND json_data_PRE != '') 
  AND (pre_approve IS NOT NULL AND pre_approve != '') 
  AND (post_text IS NOT NULL AND post_text != '') 
  AND (json_data_POST IS NOT NULL AND json_data_POST != '') 
  AND (post_approve IS NULL OR post_approve = '')
";

$params = []; // อาร์เรย์สำหรับเก็บค่าพารามิเตอร์ของ PDO

// เพิ่มเงื่อนไขการค้นหาถ้ามีการป้อนคำค้นหา
if (!empty($search)) {
    // ใช้ LIKE และ % เพื่อค้นหาบางส่วน
    $where .= " AND (hn LIKE :search_hn OR an LIKE :search_an OR name LIKE :search_name OR lastname LIKE :search_lastname)";
    $params[':search_hn'] = "%$search%";
    $params[':search_an'] = "%$search%"; // เพิ่มการค้นหา AN
    $params[':search_name'] = "%$search%";
    $params[':search_lastname'] = "%$search%"; // เพิ่มการค้นหานามสกุล
}

// ดึงจำนวนรายการทั้งหมดเพื่อคำนวณจำนวนหน้าสำหรับการแบ่งหน้า (Pagination)
$countSql = "SELECT COUNT(*) FROM data_anes $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = $countStmt->fetchColumn();
$totalPages = ceil($totalRows / $limit); // คำนวณจำนวนหน้ารวม

// ดึงข้อมูลตามหน้าปัจจุบัน
// เลือกคอลัมน์ที่จำเป็นและเรียงลำดับตามวันที่สร้างล่าสุด
$sql = "SELECT id, hn, an, name, lastname, age, ward, created_at, updated_at 
        FROM data_anes 
        $where 
        ORDER BY created_at DESC 
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

// Bind ค่าพารามิเตอร์ที่ใช้ใน WHERE clause
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
// Bind ค่า limit และ offset สำหรับการแบ่งหน้า
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC); // ดึงข้อมูลทั้งหมดในรูปแบบ Assoc Array
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ระบบจัดการข้อมูลวิสัญญี - Post Anesthetic Record</title>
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

        /* Header Styles - เหมือน table.php */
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
            justify-content:center;
            text-align:center;
            width:100%;
        }
        .mobile-page-title i{ margin-right:.5rem; }
        @media (max-width: 768px){
            .header-center .header-title{ display:none; }
            .mobile-page-title{ display:flex; font-size: clamp(18px, 5.5vw, 22px); color: var(--text); }
            /* Full-width table on mobile */
            .table-responsive{ width:100%; overflow-x:auto; }
            .hospital-table{ width:100%; min-width:unset; table-layout: fixed; }
            .hospital-table th, .hospital-table td{ white-space: nowrap; text-overflow: ellipsis; overflow: hidden; }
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
            max-width: 100%;
            margin: 0 auto;
            width: 100%;
            flex: 1;
        }

        /* Card System */
        .hospital-card { 
            width:100%;
            background: var(--card);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 24px;
            border: 1px solid rgba(11,114,231,0.08);
        }

        /* Search Section */
        .search-section {
            padding: clamp(20px, 4vw, 24px);
            background: linear-gradient(135deg, #f8fbff, #f1f5f9);
            border-bottom: 1px solid rgba(11,114,231,0.1);
        }

        .search-form {
            display: flex;
            gap: 12px;
            align-items: stretch;
            flex-wrap: wrap;
        }

        .search-input {
            flex: 1;
            min-width: 280px;
            padding: 14px 16px;
            border: 2px solid rgba(11,114,231,0.12);
            border-radius: 12px;
            background: #fff;
            font-size: 15px;
            font-family: inherit;
            color: var(--ink);
            transition: all 0.2s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--pri);
            box-shadow: 0 0 0 3px rgba(11,114,231,0.1);
            background: #fff;
        }

        .search-input::placeholder {
            color: var(--muted);
        }

        /* Button System */
        .btn {
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            cursor: pointer;
            font-size: 15px;
            white-space: nowrap;
            min-height: 48px;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--pri), var(--pri-2));
            color: #fff;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--pri-2), #1565c0);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: #fff;
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        /* Table Section */
        .table-section { 
            width:100%;
            padding: clamp(20px, 4vw, 24px);
            background: #fff;
        }

        .status-indicator {
            background: linear-gradient(135deg,  #ff8b00, #ffab00); /* Success green for Post */
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: var(--shadow-sm); 
        }

        .table-responsive {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(11,114,231,0.08);
            background: #fff;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .hospital-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            background: #fff;
            min-width: 1000px;
        }

        .hospital-table thead th {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            color: #0d47a1;
            font-weight: 600;
            padding: 16px;
            text-align: center;
            border-bottom: 2px solid var(--pri);
            font-size: 14px;
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .hospital-table tbody td {
            padding: 16px;
            text-align: center;
            border-bottom: 1px solid rgba(11,114,231,0.08);
            transition: all 0.2s ease;
            vertical-align: middle;
            font-size: 14px;
            color: var(--ink);
        }

        .hospital-table tbody tr {
            cursor: pointer;
            transition: all 0.2s ease;
            background: #fff;
        }

        .hospital-table tbody tr:hover {
            background: linear-gradient(135deg, #e3f2fd, #f0f9ff);
            transform: scale(1.005);
            box-shadow: var(--shadow-sm);
        }

        .hospital-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .hospital-table tbody tr:nth-child(even):hover {
            background: linear-gradient(135deg, #e3f2fd, #f0f9ff);
        }

        /* Data Badge */
        .data-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #065f46;
            border: 1px solid rgba(15, 123, 15, 0.2);
            white-space: nowrap;
        }

        /* Mobile Cards */
        .mobile-card {
            display: none;
            background: #fff;
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 16px;
            overflow: hidden;
            border: 1px solid rgba(11,114,231,0.08);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .mobile-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .mobile-card-header {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            padding: 16px;
            border-bottom: 1px solid rgba(11,114,231,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .mobile-card-body {
            padding: 16px;
            background: #fff;
        }

        .mobile-card-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            font-size: 14px;
            line-height: 1.4;
        }

        .mobile-card-row:last-child {
            margin-bottom: 0;
        }

        .mobile-card-label {
            font-weight: 500;
            color: #475569;
            flex-shrink: 0;
            margin-right: 12px;
            min-width: 80px;
        }

        .mobile-card-value {
            font-weight: 600;
            color: #0f172a;
            text-align: right;
            flex: 1;
            word-break: break-word;
        }

        /* Special styling for HN in header */
        .mobile-card-header .mobile-card-row:first-child {
            width: 100%;
            margin-bottom: 8px;
        }

        .mobile-card-header .mobile-card-row:first-child .mobile-card-label {
            font-size: 13px;
            color: #0d47a1;
            font-weight: 600;
        }

        /* Name styling in header */
        .mobile-card-header .mobile-card-row:last-child .mobile-card-value {
            font-size: 16px;
            font-weight: 700;
            color: #0d47a1;
        }

        .mobile-card-header .mobile-card-row:last-child .mobile-card-label {
            font-size: 13px;
            color: #0d47a1;
            font-weight: 600;
        }

        /* No Data State */
        .no-data-container {
            text-align: center;
            padding: 60px 20px;
            color: var(--muted);
            background: #fff;
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(11,114,231,0.08);
        }

        .no-data-icon {
            font-size: 4rem;
            margin-bottom: 24px;
            color: var(--pri);
            opacity: 0.5;
        }

        .no-data-text {
            color: #374151;
            font-weight: 500;
            font-size: 18px;
            line-height: 1.6;
        }

        /* Pagination */
        .pagination-wrapper {
            display: flex;
            justify-content: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid rgba(11,114,231,0.1);
        }

        .pagination {
            display: flex;
            list-style: none;
            gap: 8px;
            margin: 0;
            padding: 0;
        }

        .page-item {
            border-radius: 12px;
            overflow: hidden;
        }

        .page-link {
            display: block;
            padding: 12px 16px;
            color: var(--pri);
            text-decoration: none;
            border: 1px solid rgba(11,114,231,0.12);
            background: #fff;
            transition: all 0.2s ease;
            min-width: 40px;
            text-align: center;
            font-weight: 500;
        }

        .page-link:hover {
            background: var(--pri);
            color: #fff;
            border-color: var(--pri);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        .page-item.active .page-link {
            background: var(--pri);
            color: #fff;
            border-color: var(--pri);
            box-shadow: var(--shadow-sm);
        }

        .page-item.disabled .page-link {
            color: var(--muted);
            background: #f8fafc;
            border-color: rgba(11,114,231,0.12);
            cursor: not-allowed;
        }

        /* Text colors */
        .text-muted {
            color: var(--muted) !important;
        }

        .text-primary {
            color: var(--pri) !important;
        }

        strong {
            color: var(--ink);
            font-weight: 600;
        }

        small {
            font-size: 12px;
            color: var(--muted);
        }

        /* Loading */
        .loading {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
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
            
            .search-form {
                flex-direction: column;
            }
            
            .search-input {
                min-width: auto;
                width: 100%;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            /* Show mobile cards, hide table */
            .table-responsive {
                display: none;
            }
            
            .mobile-card {
                display: block;
            }
            
            .hospital-table thead th,
            .hospital-table tbody td {
                padding: 16px 12px;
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
            
            .mobile-card-header {
                padding: 12px;
            }
            
            .mobile-card-body {
                padding: 12px;
            }
            
            .mobile-card-row {
                font-size: 13px;
                margin-bottom: 10px;
            }
            
            .mobile-card-label {
                font-size: 13px;
                min-width: 70px;
            }
            
            .mobile-card-value {
                font-size: 13px;
            }
            
            .mobile-card-header .mobile-card-row:last-child .mobile-card-value {
                font-size: 15px;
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
        .loading-page {
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .loaded {
            opacity: 1;
        }

        /* Custom Scrollbar */
        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: var(--pri);
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: var(--pri-2);
        }

        /* Pulse animation for search button */
        .pulse {
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }

        .btn-back:active, .btn-back:focus { transform: none !important; scale: 1 !important; }

        .ripple { position: absolute; border-radius: 50%; transform: scale(0); animation: ripple 600ms linear; background-color: rgba(255,255,255,0.7); pointer-events: none; }

        @keyframes ripple { to { transform: scale(4); opacity: 0; } }

        /* === Unified Button Sizing (appended) === */
        .btn, .btn-back, .btn-user, .notif-btn {
          display: inline-flex;
          align-items: center;
          justify-content: center;
          gap: 8px;
          font-size: 14px;
          font-weight: 500;
          border-radius: 12px;
          padding: 10px 16px;
          min-height: 44px;
          white-space: nowrap;
        }

        /* Override btn-back to match view_history exactly */
        .btn-back {
          padding: 14px 20px !important;
          font-size: 15px !important;
          min-height: 48px !important;
          border-radius: 14px !important;
        }

        .btn:active, .btn:focus,
        .btn-back:active, .btn-back:focus,
        .btn-user:active, .btn-user:focus,
        .notif-btn:active, .notif-btn:focus {
          transform: none !important;
          scale: 1 !important;
        }
    </style>
</head>
<body class="loading-page">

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
            <i class="bi bi-clipboard2-plus me-2 text-primary"></i>
            แก้ไข Post Anesthetic Record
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
        <!-- Mobile-only title -->
        <h1 class="mobile-page-title">
            <i class="bi bi-clipboard2-plus text-primary"></i>
            แก้ไข Post Anesthetic Record
        </h1>

        <div class="hospital-card fade-in">
            <div class="search-section">
                <form method="GET" class="search-form" id="searchForm">
                    <input
                        type="text"
                        class="search-input"
                        id="searchInput"
                        placeholder="🔍 ค้นหา HN, AN, ชื่อ, นามสกุล..."
                        name="search"
                        value="<?= htmlspecialchars($search) ?>"
                        autocomplete="off"
                        aria-label="ช่องค้นหาหมายเลข HN, AN หรือชื่อผู้ป่วย" />
                    <button class="btn btn-primary" type="submit" id="searchButton">
                        <i class="bi bi-search"></i>
                        <span>ค้นหา</span>
                    </button>
                    
                    <?php if (!empty($search)): ?>
                        <a href="table_edit_Post.php" class="btn btn-danger" id="resetButton">
                            <i class="bi bi-x-circle"></i>
                            <span>ล้าง</span>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-section">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                    <h3 class="card-title" style="text-align: left; flex-grow: 1; margin: 0; font-size: 1.25rem;">
                        <i class="bi bi-clipboard-data me-2"></i>
                        รายการผู้ป่วย Post Anesthetic Record
                    </h3>
                    <div class="status-indicator">
                        <i class="bi bi-check-circle"></i>
                        รอดำเนินการ <?= number_format($totalRows) ?> ราย
                    </div>
                </div>

                <?php if (!empty($results)): ?>
                    <!-- Desktop/Tablet Table View -->
                    <div class="table-responsive">
                        <table class="hospital-table">
                            <thead>
                                <tr>
                                    <th><i class="bi bi-person-fill me-1"></i>HN</th>
                                    <th><i class="bi bi-arrow-right-short me-1"></i>AN</th>
                                    <th><i class="bi bi-person me-1"></i>ชื่อ-นามสกุล</th>
                                    <th><i class="bi bi-cake me-1"></i>อายุ</th>
                                    <th><i class="bi bi-hospital me-1"></i>Ward</th>
                                    <th><i class="bi bi-calendar-plus me-1"></i>สร้างเมื่อ</th>
                                    <th><i class="bi bi-arrow-clockwise me-1"></i>อัพเดทล่าสุด</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $row): ?>
                                    <tr class="clickable-row" data-id="<?= (int)$row['id'] ?>">
                                        <td><span class="data-badge"><?= htmlspecialchars($row['hn']) ?></span></td>
                                        <td><?= htmlspecialchars($row['an']) ?></td>
                                        <td><strong><?= htmlspecialchars($row['name']) ?> <?= htmlspecialchars($row['lastname']) ?></strong></td>
                                        <td><?= htmlspecialchars($row['age']) ?> ปี</td>
                                        <td><?= htmlspecialchars($row['ward']) ?></td>
                                        <td>
                                            <div style="font-size: 0.85rem;">
                                                <?= date('d/m/Y', strtotime($row['created_at'])) ?><br>
                                                <small class="text-muted"><?= date('H:i', strtotime($row['created_at'])) ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div style="font-size: 0.85rem;">
                                                <?= date('d/m/Y', strtotime($row['updated_at'])) ?><br>
                                                <small class="text-muted"><?= date('H:i', strtotime($row['updated_at'])) ?></small>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <?php foreach ($results as $row): ?>
                        <div class="mobile-card clickable-row" data-id="<?= (int)$row['id'] ?>">
                            <div class="mobile-card-header">
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">
                                     HN: <span class="data-badge"><?= htmlspecialchars($row['hn']) ?></span>
                                    </span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">ชื่อ-สกุล:</span>
                                    <span class="mobile-card-value"><?= htmlspecialchars($row['name']) ?> <?= htmlspecialchars($row['lastname']) ?></span>
                                </div>
                            </div>
                            <div class="mobile-card-body">
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label"><i class="bi bi-arrow-right-short me-1"></i>AN:</span>
                                    <span class="mobile-card-value"><?= htmlspecialchars($row['an']) ?></span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label"><i class="bi bi-cake me-1"></i>อายุ:</span>
                                    <span class="mobile-card-value"><?= htmlspecialchars($row['age']) ?> ปี</span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label"><i class="bi bi-hospital me-1"></i>Ward:</span>
                                    <span class="mobile-card-value"><?= htmlspecialchars($row['ward']) ?></span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label"><i class="bi bi-calendar-plus me-1"></i>สร้างเมื่อ:</span>
                                    <span class="mobile-card-value">
                                        <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                    </span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label"><i class="bi bi-arrow-clockwise me-1"></i>อัพเดทล่าสุด:</span>
                                    <span class="mobile-card-value">
                                        <?= date('d/m/Y H:i', strtotime($row['updated_at'])) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination-wrapper">
                            <ul class="pagination">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $page - 1 ?>" aria-label="Previous">
                                            <i class="bi bi-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                                
                                if ($startPage > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?search=<?= urlencode($search) ?>&page=1">1</a>
                                    </li>
                                    <?php if ($startPage > 2): ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    <?php endif;
                                endif;

                                for ($i = $startPage; $i <= $endPage; $i++): ?>
                                    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                        <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $i ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor;

                                if ($endPage < $totalPages): 
                                    if ($endPage < $totalPages - 1): ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    <?php endif; ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $totalPages ?>"><?= $totalPages ?></a>
                                    </li>
                                <?php endif; ?>

                                <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $page + 1 ?>" aria-label="Next">
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div style="text-align: center; margin-top: 16px; color: var(--muted); font-size: 0.9rem;">
                            แสดงหน้า <?= $page ?> จาก <?= $totalPages ?> หน้า (รวม <?= number_format($totalRows) ?> รายการ)
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- No Data State -->
                    <div class="no-data-container">
                        <div class="no-data-icon">
                            <i class="bi bi-info-circle-fill"></i>
                        </div>
                        <div class="no-data-text">
                            <?php echo !empty($search) 
                                ? "ไม่พบข้อมูลที่ตรงกับคำค้นหา \"<strong>" . htmlspecialchars($search) . "</strong>\"" 
                                : "ไม่พบข้อมูลผู้ป่วยที่รอการบันทึก Post Anesthetic Record ในขณะนี้"; ?>
                        </div>
                        <?php if (!empty($search)): ?>
                            <div class="mt-3">
                                <a href="table_edit_Post.php" class="btn btn-primary">
                                    <i class="bi bi-arrow-clockwise"></i>
                                    <span>ดูข้อมูลทั้งหมด</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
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
        updateHeaderHeight();
        setTimeout(() => {
            document.body.classList.remove('loading-page');
            document.body.classList.add('loaded');
        }, 100);
    }

    // Event listeners
    window.addEventListener('load', initializeApp);
    window.addEventListener('resize', updateHeaderHeight);
    window.addEventListener('orientationchange', () => {
        setTimeout(updateHeaderHeight, 100);
    });

    document.addEventListener('DOMContentLoaded', function() {
        const searchForm = document.getElementById('searchForm');
        const searchBtn = document.getElementById('searchButton');
        const searchInput = document.getElementById('searchInput');
        const resetButton = document.getElementById('resetButton');

        // Search form loading state
        if (searchForm && searchBtn) {
            searchForm.addEventListener('submit', function() {
                searchBtn.innerHTML = '<div class="loading"></div><span>กำลังค้นหา...</span>';
                searchBtn.disabled = true;
                if (resetButton) {
                    resetButton.classList.add('disabled');
                    resetButton.style.pointerEvents = 'none';
                }
            });
        }

        // Handle clickable rows
        const rows = document.querySelectorAll('.clickable-row');
        rows.forEach((row) => {
            row.addEventListener('click', function(e) {
                if (e.target.closest('button') || e.target.closest('a')) {
                    return;
                }
                
                const id = this.dataset.id;
                this.style.backgroundColor = 'rgba(0, 123, 255, 0.1)';
                setTimeout(() => {
                    window.location.href = '../src/POST/Post_edit.html?id=' + id;
                }, 150);
            });
            
            row.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Search input enhancements
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const value = this.value.trim();
                if (value.length > 0) {
                    searchBtn.classList.add('pulse');
                } else {
                    searchBtn.classList.remove('pulse');
                }
            });

            // Add typewriter effect to search placeholder
            const placeholders = [
                '🔍 ค้นหา HN, AN, ชื่อ, นามสกุล...',
                'ค้นหาข้อมูลผู้ป่วย...',
                'ค้นหาผู้ป่วยที่กรอกแล้ว...',
                'ค้นหาจาก HN, AN หรือ ชื่อ...'
            ];
            
            let currentPlaceholder = 0;
            
            if (!searchInput.value) {
                setInterval(() => {
                    currentPlaceholder = (currentPlaceholder + 1) % placeholders.length;
                    searchInput.placeholder = placeholders[currentPlaceholder];
                }, 3000);
            }
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
            }
            
            if (e.key === 'Escape') {
                if (searchInput) {
                    searchInput.blur();
                }
            }
        });

        // Responsive table handling
        function handleResponsiveTable() {
            const table = document.querySelector('.table-responsive');
            const mobileCards = document.querySelectorAll('.mobile-card');
            const windowWidth = window.innerWidth;
            
            if (windowWidth <= 767) {
                if (table) table.style.display = 'none';
                mobileCards.forEach(card => card.style.display = 'block');
            } else {
                if (table) table.style.display = 'block';
                mobileCards.forEach(card => card.style.display = 'none');
            }
        }
        
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(handleResponsiveTable, 150);
        });
        
        handleResponsiveTable();

        // Smooth scrolling
        if ('scrollBehavior' in document.documentElement.style) {
            document.documentElement.style.scrollBehavior = 'smooth';
        }

        // Add ripple effect to buttons
        function createRipple(event) {
            const button = event.currentTarget;
            const circle = document.createElement('span');
            const diameter = Math.max(button.clientWidth, button.clientHeight);
            const radius = diameter / 2;

            circle.style.width = circle.style.height = `${diameter}px`;
            circle.style.left = `${event.clientX - button.getBoundingClientRect().left - radius}px`;
            circle.style.top = `${event.clientY - button.getBoundingClientRect().top - radius}px`;
            circle.classList.add('ripple');

            const ripple = button.getElementsByClassName('ripple')[0];
            if (ripple) {
                ripple.remove();
            }

            button.appendChild(circle);
        }

        const buttons = document.querySelectorAll('.btn-primary, .btn-danger, .btn-back, .page-link');
        buttons.forEach(button => {
            button.addEventListener('click', createRipple);
        });

        // Add performance monitoring
        window.addEventListener('load', function() {
            const loadTime = performance.now();
            console.log(`🚀 หน้าโหลดเสร็จใน ${Math.round(loadTime)}ms`);
        });
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>