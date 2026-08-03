<?php
session_start();
require '../LOGIN/db.php';
require '../vendor/autoload.php';
use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

$jwtSecretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');
$full_name = 'ผู้ใช้ทั่วไป';
$is_admin = 0;
$pending_count = 0;
$pending_users = [];

if (isset($_COOKIE['token'])) {
    try {
        $decoded = JWT::decode($_COOKIE['token'], new Key($jwtSecretKey, 'HS256'));
        if ($decoded->exp < time()) {
            setcookie('token', '', time() - 3600, '/');
            header('Location: ../LOGIN/login.php');
            exit();
        }
        $full_name = htmlspecialchars($decoded->first_name . ' ' . $decoded->last_name);
        $is_admin = $decoded->is_admin ?? 0;

        if ($is_admin == 1) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE is_approved = 0 AND is_active = 1");
            $stmt->execute();
            $pending_count = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE is_approved = 0 AND is_active = 1");
            $stmt->execute();
            $pending_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../CSS/style_search.css">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Kanit', sans-serif;
      background-color: #f5f8fc;
    }
    .header-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px 40px;
      background-color: #fff;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .btn-back-custom {
      background-color: #c0392b;
      color: #fff;
      border: none;
      padding: 10px 24px;
      font-size: 16px;
      font-weight: 600;
      border-radius: 30px;
      text-decoration: none;
    }
    .notification-btn {
      position: relative;
      background: linear-gradient(to bottom right, #ffffff, #f0f4ff);
      border: none;
      border-radius: 50%;
      width: 50px;
      height: 50px;
      font-size: 20px;
      color: #4187f6;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .notification-badge {
      position: absolute;
      top: -6px;
      right: -6px;
      background-color: #f44336;
      color: #ffffff;
      border-radius: 50%;
      font-size: 12px;
      font-weight: bold;
      padding: 3px 7px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    }
    .user-dropdown .btn {
      background-color: #4187f6;
      color: white;
      border-radius: 25px;
      padding: 8px 16px;
      font-weight: 500;
    }
    .menu-box {
      background: linear-gradient(to bottom right, #ffffff, #f0f4ff);
      padding: 30px;
      border-radius: 24px;
      min-width: 300px;
      max-width: 350px;
      flex: 1;
      text-align: center;
      box-shadow: 0 6px 16px rgba(0,0,0,0.05);
    }
    .menu-box h5 {
      font-weight: bold;
      margin-bottom: 25px;
      font-size: 18px;
    }
    .menu-button {
      background-color: #5669ff;
      color: #fff;
      font-weight: 600;
      border: none;
      padding: 14px 20px;
      border-radius: 30px;
      width: 100%;
      margin-bottom: 15px;
      font-size: 15px;
      transition: background-color 0.3s ease;
    }
    .menu-button:hover {
      background-color: #3d53e0;
    }
    .dropdown-menu {
    border: none;
    border-radius: 10px; /* More rounded corners */
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15); /* More significant shadow */
    padding: 10px 0; /* Padding inside dropdown */
}

.dropdown-header {
    font-weight: 600;
    color: #6c757d;
    padding: 8px 20px;
    font-size: 0.9rem;
}

.dropdown-item {
    font-size: 0.95rem;
    padding: 10px 20px;
    color: #555;
    transition: background-color 0.2s, color 0.2s;
}

.dropdown-item:hover {
    background-color: #eef2f6; /* Light gray background on hover */
    color: #4a90e2; /* Primary blue text on hover */
}

.dropdown-item i {
    color: #7f8c8d; /* Subtle icon color */
    width: 20px; /* Align icons */
    text-align: center;
}

.dropdown-item:hover i {
    color: #4a90e2; /* Change icon color on hover */
}

.dropdown-divider {
    margin: 10px 0;
    border-top: 1px solid #e9ecef;
}
  </style>
</head>

<body>

<header class="app-header">
        <div class="container mt-3">
            <button class="btn-back-custom" onclick="window.location.href='home.php'">
                <i class="bi bi-arrow-left"></i> ย้อนกลับ
            </button>
        </div>
        <?php if ($is_admin == 1) { ?>
            <div class="dropdown me-3">

                <button class="btn btn-icon-notification position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="การแจ้งเตือน">
                    <i class="fas fa-bell"></i>
                    <?php if ($pending_count > 0) { ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge">
                            <?= htmlspecialchars($pending_count) ?>
                            <span class="visually-hidden">รออนุมัติ</span>
                        </span>
                    <?php } ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end notification-dropdown">
                    <li class="dropdown-header">ผู้รออนุมัติ</li>
                    <?php if ($pending_count > 0) { ?>
                        <?php foreach ($pending_users as $user) { ?>
                            <li>
                                <a class="dropdown-item text-wrap" href="approve_users.php?id=<?= htmlspecialchars($user['id']) ?>">
                                    <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                                </a>
                            </li>
                        <?php } ?>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item text-primary" href="approve_users.php">ไปหน้าอนุมัติทั้งหมด</a></li>
                    <?php } else { ?>
                        <li><span class="dropdown-item text-muted d-flex justify-content-center">ไม่มีรายการแจ้งเตือน</span></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>

        <div class="dropdown">
            <button class="btn btn-user-profile dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                <?= $full_name ?> <i class="fas fa-user-circle ms-2"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end text-sm" style="width: 250px; border-radius: 16px; box-shadow: 0 6px 20px rgba(0,0,0,0.1);">
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2" href="view_history.php">
                        <i class="fas fa-history me-2 text-secondary"></i>
                        <span class="fw-medium text-dark">ประวัติการกรอกแบบฟอร์ม</span>
                    </a>
                </li>
                <?php if ($is_admin == 1) { ?>
                    <li>
                        <a class="dropdown-item d-flex align-items-center py-2" href="approve_users.php">
                            <i class="fas fa-user-check me-2 text-secondary"></i>
                            <span class="fw-medium text-dark">ยืนยันผู้มาสมัคร</span>
                        </a>
                    </li>
                <?php } ?>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2 text-danger fw-semibold" href="../LOGIN/logout.php">
                        <i class="fas fa-sign-out-alt me-2 text-danger"></i>
                        ออกจากระบบ
                    </a>
                </li>
            </ul>
        </div>
    </header>

<div class="container py-5">
  <h2 class="text-center mb-5 fw-bold text-primary">เลือกประเภทแบบฟอร์มที่ต้องการ</h2>
  <div class="row justify-content-center g-4">
    
<div class="col-12 col-md-5 col-lg-4">
  <a href="../src/PRE/Pre_edit.html" class="text-decoration-none">
    <div class="menu-box border border-primary border-2 hover-shadow transition-transform hover:scale-105 text-center py-5 px-4">
      <i class="fa-solid fa-file-medical fa-3x text-primary mb-3"></i>
      <div class="fs-4 fw-bold text-dark">PRE ANESTHETIC FORM</div>
    </div>
  </a>
</div>

<div class="col-12 col-md-5 col-lg-4">
  <a href="../src/POST/Post_edit.html" class="text-decoration-none">
    <div class="menu-box border border-success border-2 hover-shadow transition-transform hover:scale-105 text-center py-5 px-4">
      <i class="fa-solid fa-notes-medical fa-3x text-success mb-3"></i>
      <div class="fs-4 fw-bold text-dark">POST ANESTHETIC FORM</div>
    </div>
  </a>
</div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
