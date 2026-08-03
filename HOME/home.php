<?php
session_start();

// โหลด autoload + env (.env จะถูกโหลดเฉพาะเมื่อไฟล์มีจริง)
require_once __DIR__ . '/../bootstrap/env.php';

// เชื่อมต่อฐานข้อมูล
require_once __DIR__ . '/../LOGIN/db.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// อ่าน JWT secret key จาก ENV (รองรับทั้ง $_ENV และ getenv)
$jwtSecretKey = $_ENV['JWT_SECRET_KEY'] ?? getenv('JWT_SECRET_KEY') ?: '';

// ค่าตั้งต้น
$full_name      = 'ผู้ใช้งานทั่วไป';
$is_admin       = 0;
$loggedInUserId = null;

if (!is_string($jwtSecretKey) || $jwtSecretKey === '') {
    error_log('[home.php] JWT_SECRET_KEY is empty. Check docker-compose or .env');
    setcookie('token', '', time() - 3600, '/');
    header('Location: ../LOGIN/login.php');
    exit();
}

if (isset($_COOKIE['token'])) {
    $token = $_COOKIE['token'];

    try {
        $decoded = JWT::decode($token, new Key($jwtSecretKey, 'HS256'));

        if (!empty($decoded->exp) && $decoded->exp < time()) {
            setcookie('token', '', time() - 3600, '/');
            header('Location: ../LOGIN/login.php');
            exit();
        }

        $firstName      = $decoded->first_name ?? '';
        $lastName       = $decoded->last_name  ?? '';
        $is_admin       = (int)($decoded->is_admin ?? 0);
        $loggedInUserId = $decoded->id ?? null;
        $citizen_id     = $decoded->citizen_id ?? '';

        $full_name = htmlspecialchars(trim($firstName . ' ' . $lastName), ENT_QUOTES, 'UTF-8');

        $_SESSION['first_name'] = $firstName;
        $_SESSION['last_name']  = $lastName;
        $_SESSION['is_admin']   = $is_admin;
        $_SESSION['user_id']    = $loggedInUserId;
        $_SESSION['citizen_id'] = $citizen_id;

    } catch (Throwable $e) {
        error_log('[home.php] JWT decoding error: ' . $e->getMessage());
        setcookie('token', '', time() - 3600, '/');
        header('Location: ../LOGIN/login.php');
        exit();
    }

} else {
    header('Location: ../LOGIN/login.php');
    exit();
}

$pending_count = 0;
$pending_users = [];

try {
  if ($is_admin == 1) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE is_approved = 0 AND is_active = 1");
    $stmt->execute();
    $pending_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE is_approved = 0 AND is_active = 1");
    $stmt->execute();
    $pending_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
} catch (PDOException $e) {
  error_log("Database connection or query error on search.php: " . $e->getMessage());
}

// --- Pagination and Search Logic ---
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];

if (!empty($search)) {
  $where = "WHERE (hn LIKE :search_hn OR name LIKE :search_name)";
  $params[':search_hn'] = '%' . $search . '%';
  $params[':search_name'] = '%' . $search . '%';
}

$total_sql = "SELECT COUNT(*) FROM data_anes " . $where;
$total_stmt = $pdo->prepare($total_sql);
foreach ($params as $key => &$val) {
  $total_stmt->bindParam($key, $val, PDO::PARAM_STR);
}
$total_stmt->execute();
$total_rows = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $perPage);

$sql = "SELECT id, hn, an, name, lastname, age, ward, created_at, pre_approve, post_approve
        FROM data_anes
        " . $where . "
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => &$val) {
  $stmt->bindParam($key, $val, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ระบบจัดการข้อมูลผู้ป่วย - โรงพยาบาล</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../CSS/style_home.css">
</head>
<body>
  <!-- Desktop Layout -->
  <div class="app-container" id="appContainer">
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay" onclick="toggleMobileSidebar()"></div>

    <!-- Desktop Sidebar -->
    <aside class="desktop-sidebar" id="desktopSidebar">
      <!-- Sidebar Header -->
      <div class="sidebar-header">
        <!-- <div class="logo">
          <img src="../images/logo_login.png"
              alt="Logo"
              width="24" height="24"
              style="display:block;object-fit:contain">
        </div> -->

        <span class="sidebar-title">Anesthetic Record</span>

        <!-- ปุ่ม hamburger สำหรับเปิด/ปิดเมนู (เหลืออันเดียว) -->
        <button class="sidebar-toggle" onclick="toggleSidebar()" title="ซ่อน/แสดงเมนู">
          <i class="fas fa-bars"></i>
        </button>
      </div>

      <!-- Sidebar Navigation -->
      <nav class="sidebar-nav">
        <div class="nav-section">
          <div class="nav-section-title">เมนูหลัก</div>
          
          <div class="nav-item">
            <a href="view_history.php" class="nav-link" title="ประวัติการกรอกแบบฟอร์ม">
              <div class="icon"><i class="fas fa-history"></i></div>
              <div class="text">ประวัติการกรอกแบบฟอร์ม</div>
            </a>
          </div>

          <?php if ($_SESSION['is_admin'] ?? 0): ?>
          <div class="nav-item">
            <a href="approve_users.php" class="nav-link" title="อนุมัติผู้ใช้งาน">
              <div class="icon"><i class="fas fa-user-check"></i></div>
              <div class="text">อนุมัติผู้ใช้งาน</div>
            </a>
          </div>
          <?php endif; ?>

          <div class="nav-item">
            <a href="selectform.php" class="nav-link active" title="ค้นหาข้อมูลผู้ป่วย">
              <div class="icon"><i class="fas fa-search"></i></div>
              <div class="text">ค้นหาข้อมูลผู้ป่วย</div>
            </a>
          </div>

          <div class="nav-item">
            <a href="total.php" class="nav-link" title="ยอดรวมย้อนหลัง">
              <div class="icon"><i class="fas fa-chart-bar"></i></div>
              <div class="text">ยอดรวมย้อนหลัง</div>
            </a>
          </div>
        </div>

        <div class="nav-section">
          <div class="nav-section-title">จัดการแบบฟอร์ม</div>
          
          <!-- แก้ไขแบบฟอร์ม Section -->
          <div class="dropdown-menu-container">
            <button class="dropdown-btn" onclick="toggleDropdown('editDropdown', this)" title="แก้ไขแบบฟอร์ม">
              <div style="display: flex; align-items: center; gap: 1rem;">
                <div class="icon"><i class="fas fa-edit"></i></div>
                <div class="text">แก้ไขแบบฟอร์ม</div>
              </div>
              <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div id="editDropdown" class="dropdown-content">
              <a href="table.php">
                <i class="fas fa-file-medical mr-2"></i>
                แก้ไข Pre Anesthetic Record
              </a>
              <a href="table_edit_Post.php">
                <i class="fas fa-clipboard-check mr-2"></i>
                แก้ไข Post Anesthetic Record
              </a>
            </div>
          </div>

          <!-- ส่งแบบฟอร์ม Section -->
          <div class="dropdown-menu-container">
            <button class="dropdown-btn" onclick="toggleDropdown('sendDropdown', this)" title="ส่งแบบฟอร์ม">
              <div style="display: flex; align-items: center; gap: 1rem;">
                <div class="icon"><i class="fas fa-paper-plane"></i></div>
                <div class="text">ส่งแบบฟอร์ม</div>
              </div>
              <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div id="sendDropdown" class="dropdown-content">
              <a href="table_Pre_approve.php">
                <i class="fas fa-upload mr-2"></i>
                PRE ANESTHETIC RECORD
              </a>
              <a href="table_Post_approve.php">
                <i class="fas fa-share-square mr-2"></i>
                POST ANESTHETIC RECORD
              </a>
            </div>
          </div>
        </div>
      </nav>

      <!-- Sidebar Footer -->
      <div class="sidebar-footer">
        <a href="../LOGIN/logout.php" class="logout-btn">
          <i class="fas fa-sign-out-alt"></i>
          <span class="text">ออกจากระบบ</span>
        </a>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
      <!-- Header -->
      <header class="main-header">
        <div class="header-left">
          <!-- Mobile Menu Button - แสดงเฉพาะใน mobile/tablet -->
          <button class="mobile-menu-btn" onclick="toggleMobileSidebar()" aria-label="เปิดเมนูหลัก" style="display: none;">
            <i class="fas fa-bars"></i>
          </button>
          <div>
            <h1 class="page-title with-icon">
              <i class="fas fa-home"></i>
              หน้าหลัก
            </h1>
          </div>
        </div>
        
        <div class="header-right">
          <?php if ($is_admin == 1): ?>
          <div style="position: relative;">
            <button class="notification-btn" type="button" onclick="toggleNotification()">
              <i class="fas fa-bell"></i>
              <?php if ($pending_count > 0): ?>
              <span class="notification-badge"><?= $pending_count ?></span>
              <?php endif; ?>
            </button>
            
            <div id="notificationDropdown" class="notification-dropdown hidden">
              <div class="notification-header">
                <h4 class="notification-title">
                  <i class="fas fa-users" style="color:#2563eb;margin-right:.5rem;"></i>
                  ผู้รออนุมัติ
                </h4>
              </div>
              <div class="notification-list">
                <?php if ($pending_count > 0): ?>
                  <?php foreach ($pending_users as $user): ?>
                    <a href="approve_users.php?id=<?= htmlspecialchars($user['id']) ?>" class="notification-item">
                      <div style="font-weight:600; color: var(--text-primary);">
                        <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                      </div>
                      <div style="font-size:.9rem; color: var(--text-secondary); margin-top:.25rem;">
                        รอการอนุมัติเข้าใช้งานระบบ
                      </div>
                    </a>
                  <?php endforeach; ?>
                <?php else: ?>
                  <div class="no-notifications" style="display:flex; align-items:center; gap:.5rem;">
                    <i class="fas fa-check-circle" style="color: var(--text-secondary);"></i>
                    ไม่มีรายการแจ้งเตือน
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endif; ?>
          
          <div class="user-profile">
            <i class="fas fa-user-md"></i>
            <span><?= $full_name ?></span>
          </div>
        </div>
      </header>

      <!-- Stats Section -->
      <section class="stats-section">
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-header">
              <div class="stat-icon pre">
                <i class="fas fa-file-medical-alt"></i>
              </div>
              <div class="stat-info">
                <p class="stat-label">ยอดรวมบันทึก Pre Anesthetic รายวัน</p>
                <p class="stat-value">
                  <?php
                  $date_today = date('Y-m-d');
                  $sql = "SELECT COUNT(*) FROM data_anes WHERE pre_text IS NOT NULL AND DATE(created_at) = :date_today";
                  $stmt = $pdo->prepare($sql);
                  $stmt->execute(['date_today' => $date_today]);
                  $pre_total = $stmt->fetchColumn();
                  echo number_format($pre_total);
                  ?>
                </p>
              </div>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-header">
              <div class="stat-icon post">
                <i class="fas fa-clipboard-check"></i>
              </div>
              <div class="stat-info">
                <p class="stat-label">ยอดรวมบันทึก Post Anesthetic รายวัน</p>
                <p class="stat-value">
                  <?php
                  $sql = "SELECT COUNT(*) FROM data_anes WHERE post_text IS NOT NULL AND DATE(created_at) = :date_today";
                  $stmt = $pdo->prepare($sql);
                  $stmt->execute(['date_today' => $date_today]);
                  $post_total = $stmt->fetchColumn();
                  echo number_format($post_total);
                  ?>
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Table Section -->
      <section class="table-section">
        <div class="table-container">
          <div class="table-header">
            <h2 class="table-title">รายการข้อมูลผู้ป่วย</h2>
            <div class="table-controls">
              <a href="selectform.php" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                กรอกแบบฟอร์มใหม่
              </a>
              
              <form id="searchForm" method="GET" action="home.php" class="search-form">
                <input 
                  type="text" 
                  name="search" 
                  placeholder="ค้นหา HN หรือชื่อผู้ป่วย..." 
                  value="<?= htmlspecialchars($search) ?>" 
                  class="search-input"
                >
                <button id="searchBtn" type="submit" class="btn btn-success">
                  <i class="fas fa-search"></i>
                  ค้นหา
                </button>
                <?php if (!empty($search)): ?>
                <a href="home.php" class="btn btn-secondary">
                  <i class="fas fa-times"></i>
                  ล้าง
                </a>
                <?php endif; ?>
              </form>
            </div>
          </div>

          <!-- Desktop Table View -->
          <div style="overflow-x: auto;">
            <?php if ($total_rows > 0): ?>
            <table class="data-table">
              <thead>
                <tr>
                  <th>HN</th>
                  <th>AN</th>
                  <th>ชื่อผู้ป่วย</th>
                  <th>นามสกุล</th>
                  <th>อายุ</th>
                  <th>Ward</th>
                  <th>วันที่บันทึก</th>
                  <th>สถานะการส่ง</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($results as $row): ?>
                <tr>
                  <td>
                    <strong style="color: var(--primary-blue);"><?= htmlspecialchars($row['hn']) ?></strong>
                  </td>
                  <td><?= htmlspecialchars($row['an']) ?></td>
                  <td><?= htmlspecialchars($row['name']) ?></td>
                  <td><?= htmlspecialchars($row['lastname']) ?></td>
                  <td><?= htmlspecialchars($row['age']) ?> ปี</td>
                  <td>
                    <span style="background: var(--secondary-blue); color: var(--primary-blue); padding: 0.25rem 0.75rem; border-radius: 6px; font-size: 0.875rem; font-weight: 600;">
                      <?= htmlspecialchars($row['ward']) ?>
                    </span>
                  </td>
                  <td>
                    <div style="font-weight: 600;"><?= (new DateTime($row['created_at']))->format('d/m/Y') ?></div>
                    <div style="font-size: 0.875rem; color: var(--text-secondary);"><?= (new DateTime($row['created_at']))->format('H:i') ?></div>
                  </td>
                  <td>
                    <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                      <?php if ($row['pre_approve'] == 'import success'): ?>
                        <span class="status-badge success">
                          <i class="fas fa-check-circle mr-1"></i>
                          PRE: ส่งแล้ว
                        </span>
                      <?php else: ?>
                        <span class="status-badge warning">
                          <i class="fas fa-clock mr-1"></i>
                          PRE: รอส่ง
                        </span>
                      <?php endif; ?>
                      
                      <?php if ($row['post_approve'] == 'import success'): ?>
                        <span class="status-badge success">
                          <i class="fas fa-check-circle mr-1"></i>
                          POST: ส่งแล้ว
                        </span>
                      <?php else: ?>
                        <span class="status-badge warning">
                          <i class="fas fa-clock mr-1"></i>
                          POST: รอส่ง
                        </span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php else: ?>
            <div style="text-align: center; padding: 4rem 2rem; color: var(--text-secondary);">
              <i class="fas fa-search" style="font-size: 4rem; opacity: 0.3; margin-bottom: 1rem;"></i>
              <h3 style="margin: 0 0 0.5rem;">ไม่พบข้อมูล</h3>
              <p style="margin: 0;">
                <?php if (!empty($search)): ?>
                  ไม่พบผลลัพธ์สำหรับ "<?= htmlspecialchars($search) ?>"
                  <br><a href="home.php" style="color: var(--primary-blue); text-decoration: underline;">ล้างการค้นหา</a>
                <?php else: ?>
                  ยังไม่มีข้อมูลผู้ป่วยในระบบ
                <?php endif; ?>
              </p>
            </div>
            <?php endif; ?>
          </div>

          <!-- Mobile Card View -->
          <div class="mobile-card-view">
            <?php if ($total_rows > 0): ?>
              <?php foreach ($results as $row): ?>
              <div class="patient-card">
                <div class="patient-card-header">
                  <div class="patient-hn"><?= htmlspecialchars($row['hn']) ?></div>
                  <div class="patient-date">
                    <?= (new DateTime($row['created_at']))->format('d/m/Y H:i') ?>
                  </div>
                </div>
                <div class="patient-info">
                  <div class="info-item">
                    <span class="info-label">AN:</span>
                    <span><?= htmlspecialchars($row['an']) ?></span>
                  </div>
                  <div class="info-item">
                    <span class="info-label">ชื่อ-สกุล:</span>
                    <span><?= htmlspecialchars($row['name'] . ' ' . $row['lastname']) ?></span>
                  </div>
                  <div class="info-item">
                    <span class="info-label">อายุ:</span>
                    <span><?= htmlspecialchars($row['age']) ?> ปี</span>
                  </div>
                  <div class="info-item">
                    <span class="info-label">Ward:</span>
                    <span><?= htmlspecialchars($row['ward']) ?></span>
                  </div>
                </div>
                <div class="patient-status">
                  <?php if ($row['pre_approve'] == 'import success'): ?>
                    <span class="status-badge success">PRE: ส่งแล้ว</span>
                  <?php else: ?>
                    <span class="status-badge warning">PRE: รอส่ง</span>
                  <?php endif; ?>
                  
                  <?php if ($row['post_approve'] == 'import success'): ?>
                    <span class="status-badge success">POST: ส่งแล้ว</span>
                  <?php else: ?>
                    <span class="status-badge warning">POST: รอส่ง</span>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
            <div style="text-align: center; padding: 2rem; color: var(--text-secondary);">
              <i class="fas fa-search" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
              <h3 style="margin: 0 0 0.5rem;">ไม่พบข้อมูล</h3>
              <p style="margin: 0; font-size: 0.9rem;">
                <?php if (!empty($search)): ?>
                  ไม่พบผลลัพธ์สำหรับ "<?= htmlspecialchars($search) ?>"
                <?php else: ?>
                  ยังไม่มีข้อมูลผู้ป่วยในระบบ
                <?php endif; ?>
              </p>
            </div>
            <?php endif; ?>
          </div>

          <?php if ($total_pages > 1): ?>
          <div class="pagination-container">
            <?php if ($page > 1): ?>
            <a href="?search=<?= urlencode($search) ?>&page=<?= $page - 1 ?>" class="pagination-btn">
              <i class="fas fa-chevron-left mr-1"></i>ก่อนหน้า
            </a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?search=<?= urlencode($search) ?>&page=<?= $i ?>" 
               class="pagination-btn <?= $i == $page ? 'active' : '' ?>">
              <?= $i ?>
            </a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
            <a href="?search=<?= urlencode($search) ?>&page=<?= $page + 1 ?>" class="pagination-btn">
              ถัดไป<i class="fas fa-chevron-right ml-1"></i>
            </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </section>
    </main>
  </div>

  <script src="../SCRIPT/script_home.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const newFormBtn = document.getElementById('newFormBtn');
  const searchForm = document.getElementById('searchForm');

  // ถ้าเคยค้นหาแล้วใน session → ปลดล็อกปุ่ม
  if (sessionStorage.getItem('patientSearched') === '1') {
    if (newFormBtn) newFormBtn.disabled = false;
  }

  // เมื่อมีการค้นหา → mark ว่าค้นหาแล้ว และปลดล็อกปุ่ม
  if (searchForm) {
    searchForm.addEventListener('submit', function () {
      sessionStorage.setItem('patientSearched', '1');
      if (newFormBtn) newFormBtn.disabled = false;
    });
  }

  // กันกดถ้าปุ่มยัง disabled
  if (newFormBtn) {
    newFormBtn.addEventListener('click', function (e) {
      if (newFormBtn.disabled) {
        e.preventDefault();
        return false;
      }
    });
  }
});
</script>

</body>
</html>