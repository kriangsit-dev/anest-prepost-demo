<?php
// กำหนดให้แสดงข้อผิดพลาดทั้งหมดสำหรับการพัฒนา
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// เรียกใช้งานไฟล์เชื่อมต่อฐานข้อมูล
// ตรวจสอบให้แน่ใจว่า db.php อยู่ในตำแหน่งที่ถูกต้องเมื่อเทียบกับไฟล์นี้

include __DIR__ . '/../LOGIN/db.php'; 

// ตรวจสอบและกรองค่าการค้นหาจาก URL
$search = $_GET['search'] ?? '';
$search = htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); // ป้องกัน XSS

// กำหนดหน้าปัจจุบันและตรวจสอบว่าเป็นตัวเลขที่ถูกต้อง
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10; // จำนวนรายการต่อหน้า
$offset = ($page - 1) * $limit;

// ส่วนของ SQL WHERE clause เพื่อกรองข้อมูล
// เงื่อนไข: pre_text ต้องไม่เป็น NULL และไม่ว่างเปล่า
// และ pre_text_wait ต้องไม่เป็น NULL และไม่ว่างเปล่า
// และ json_data_PRE ต้องไม่เป็น NULL และไม่ว่างเปล่า
// และ post_text/post_text_wait/json_data_POST ต้องเป็น NULL หรือว่างเปล่า
$where = "
WHERE 
  (pre_text IS NULL OR pre_text = '') 
  AND (pre_text_wait IS NOT NULL AND pre_text_wait != '') 
  AND (json_data_PRE IS NOT NULL AND json_data_PRE != '') 
  AND (pre_approve IS NULL OR pre_approve = '') 
  AND (post_text IS NULL OR post_text = '') 
  AND (post_text_wait IS NULL OR post_text_wait = '') 
  AND (json_data_POST IS NULL OR json_data_POST = '')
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
  <title>ระบบจัดการข้อมูลวิสัญญี - Pre Anesthetic Record</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">
  
  <style>
    /* กำหนดตัวแปรสีและขนาดสำหรับธีมทางการแพทย์ */
    :root {
      --hospital-blue: #007bff; /* Primary brand color */
      --hospital-blue-light: #e0f2ff; /* Light version for backgrounds */
      --hospital-green: #28a745; /* Success color */
      --hospital-red: #dc3545; /* Danger/clear color */
      --text-dark: #343a40;
      --text-muted: #6c757d;
      --border-light: #dee2e6;
      --card-bg: #ffffff;
      --shadow-subtle: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
      --border-radius-sm: 0.25rem;
      --border-radius-md: 0.5rem;
      --transition-ease: all 0.2s ease-in-out;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Noto Sans Thai', 'Roboto', sans-serif;
        background-color: #f4f7f6; /* A very light, calming background */
        min-height: 100vh;
        color: var(--text-dark);
        line-height: 1.6;
    }

    /* Removed floating shapes and grain for a cleaner look */
    .floating-shapes {
        display: none;
    }
    body::before {
        display: none;
    }

    .container-fluid {
        padding: 2.5rem 1.5rem; /* More generous padding */
        max-width: 1200px; /* Constrain width for better readability */
        margin: auto; /* Center the container */
    }

    .main-card {
        background: var(--card-bg);
        border-radius: var(--border-radius-md);
        box-shadow: var(--shadow-subtle);
        overflow: hidden;
        margin-bottom: 2rem;
        animation: fadeIn 0.8s ease-out; /* Simpler animation */
        border: 1px solid var(--border-light); /* Subtle border */
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .card-header {
        background: var(--hospital-blue); /* Solid hospital blue */
        color: white;
        padding: 1.8rem 2rem;
        position: relative;
        text-align: center; /* Center header content */
        border-bottom: 4px solid var(--hospital-blue-light); /* Accent line */
    }

    .card-header::before {
        display: none; /* Remove shimmer */
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
        z-index: 1;
    }

    .card-title {
        font-size: 1.8rem;
        font-weight: 600;
        margin: 0;
        text-shadow: none; /* Remove text shadow */
        flex-grow: 1; /* Allow title to take available space */
        text-align: center;
    }

    .back-button {
        background: rgba(255, 255, 255, 0.15); /* Lighter, more subtle background */
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: var(--border-radius-sm); /* Slightly less rounded */
        padding: 0.6rem 1.2rem;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex; /* Use inline-flex */
        align-items: center;
        gap: 0.5rem;
        transition: var(--transition-ease);
        position: relative;
        overflow: hidden;
    }

    .back-button::before {
        display: none; /* Remove shimmer */
    }

    .back-button:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3); /* Blue shadow */
        background-color: rgba(255, 255, 255, 0.25);
        color: white;
    }

    .search-container {
        padding: 1.5rem 2rem;
        background-color: #f8f9fa; /* Light grey background for search */
        border-bottom: 1px solid var(--border-light);
    }

    .search-form {
        display: flex;
        gap: 0.8rem; /* Smaller gap */
        flex-wrap: wrap;
        align-items: center;
        justify-content: center; /* Center search form items */
    }

    .search-input {
        flex: 1;
        min-width: 280px;
        padding: 0.8rem 1.2rem;
        border: 1px solid var(--border-light); /* Subtle border */
        border-radius: var(--border-radius-sm);
        background-color: #ffffff;
        font-size: 1rem;
        transition: var(--transition-ease);
    }

    .search-input:focus {
        outline: none;
        border-color: var(--hospital-blue);
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25); /* Bootstrap-like focus glow */
        transform: translateY(0); /* No transform on focus */
    }

    .search-btn, .clear-btn {
        padding: 0.8rem 1.5rem;
        border: none;
        border-radius: var(--border-radius-sm);
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: var(--transition-ease);
        position: relative;
        overflow: hidden;
        white-space: nowrap;
        cursor: pointer;
    }

    .search-btn {
        background-color: var(--hospital-blue);
        color: white;
        box-shadow: 0 2px 5px rgba(0, 123, 255, 0.2);
    }

    .search-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 123, 255, 0.3);
        background-color: #0069d9; /* Darker shade on hover */
    }

    .clear-btn {
        background-color: var(--hospital-red);
        color: white;
        box-shadow: 0 2px 5px rgba(220, 53, 69, 0.2);
    }

    .clear-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(220, 53, 69, 0.3);
        background-color: #c82333; /* Darker shade on hover */
        color: white;
    }

    .table-container {
        padding: 2rem;
        background: white;
    }

    .table-responsive {
        border-radius: var(--border-radius-md);
        overflow: hidden;
        box-shadow: var(--shadow-subtle);
        border: 1px solid var(--border-light);
        overflow-x: auto; /* Ensure horizontal scrolling on small screens */
        -webkit-overflow-scrolling: touch;
    }

    .table {
        margin: 0;
        background: white;
        width: 100%;
        border-collapse: collapse; /* Ensure clean borders */
        min-width: 1000px; /* Added for better display with nowrap */
    }

    .table thead th {
        background-color: var(--hospital-blue-light); /* Light blue header */
        color: var(--text-dark);
        font-weight: 600;
        padding: 1rem 1rem;
        border-bottom: 2px solid var(--hospital-blue); /* Stronger border bottom */
        text-align: center;
        position: relative;
        white-space: nowrap; /* Prevent text wrapping in headers */
    }

    .table thead th::after {
        display: none; /* Remove gradient underline */
    }

    .table tbody td {
        padding: 0.8rem 1rem;
        border-bottom: 1px solid #f1f3f4;
        text-align: center;
        transition: background-color 0.2s ease;
        vertical-align: middle; /* Align content vertically */
        white-space: nowrap; /* Prevent text wrapping in cells */
    }

    .table tbody tr {
        cursor: pointer;
    }

    .table tbody tr:last-child td {
        border-bottom: none; /* No border on last row */
    }

    .table tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05); /* Light blue hover */
        transform: none; /* No translateX on hover */
    }

    .table tbody tr:hover td {
        color: var(--text-dark);
    }

    .pagination {
        justify-content: center;
        margin-top: 2rem;
        display: flex; /* Ensure flexbox for centering */
        list-style: none; /* Remove default list style */
        padding: 0;
    }

    .page-item {
        margin: 0 0.2rem;
    }

    .page-link {
        border: 1px solid var(--border-light); /* Subtle border */
        color: var(--hospital-blue);
        padding: 0.6rem 1rem;
        border-radius: var(--border-radius-sm);
        transition: var(--transition-ease);
        background: #ffffff;
    }

    .page-link:hover {
        background: var(--hospital-blue);
        color: white;
        border-color: var(--hospital-blue);
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(0, 123, 255, 0.2);
    }

    .page-item.active .page-link {
        background: var(--hospital-blue);
        color: white;
        border-color: var(--hospital-blue);
        box-shadow: 0 2px 5px rgba(0, 123, 255, 0.2);
    }

    .no-data-container {
        text-align: center;
        padding: 4rem 2rem;
        background: white;
        border-radius: var(--border-radius-md);
        box-shadow: var(--shadow-subtle);
        border: 1px solid var(--border-light);
    }

    .no-data-icon {
        width: 100px; /* Slightly smaller icon */
        height: 100px;
        margin: 0 auto 1.5rem;
        background: var(--hospital-blue);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: white;
        animation: none; /* Remove pulse animation */
    }

    .no-data-text {
        font-size: 1.25rem;
        color: var(--text-muted);
        font-weight: 400;
    }

    .data-badge {
        display: inline-block;
        padding: 0.25rem 0.7rem;
        border-radius: var(--border-radius-sm);
        font-size: 0.8rem;
        font-weight: 500;
        background-color: var(--hospital-blue-light);
        color: var(--hospital-blue);
        border: 1px solid var(--hospital-blue);
    }

    /* Status Indicator for table_PrePT.php */
    .status-indicator {
      background: linear-gradient(135deg, #ff8b00, #ffab00); /* Warning orange */
      color: white;
      padding: 8px 16px;
      border-radius: 20px;
      font-size: 13px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 6px;
      box-shadow: var(--shadow-subtle); 
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .container-fluid {
            padding: 1rem;
        }

        .header-content {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }

        .card-title {
            font-size: 1.6rem;
        }
        
        .back-button {
            align-self: flex-start; /* Align back button to start */
        }

        .search-form {
            flex-direction: column;
            align-items: stretch; /* Stretch items to full width */
        }

        .search-input {
            min-width: auto;
            width: 100%;
        }

        .search-btn, .clear-btn {
            width: 100%;
            justify-content: center;
        }

        .table-responsive {
            font-size: 0.9rem;
        }

        .table thead th,
        .table tbody td {
            padding: 0.6rem 0.4rem;
        }
    }

    @media (max-width: 480px) {
        .card-header {
            padding: 1.2rem;
        }

        .search-container,
        .table-container {
            padding: 1rem;
        }

        .table-responsive {
            font-size: 0.8rem;
        }

        .table thead th,
        .table tbody td {
            padding: 0.5rem 0.3rem;
        }
        .card-title {
            font-size: 1.4rem;
        }
    }

    /* Loading Animation - Made it consistent with the hospital theme */
    .loading {
        display: inline-block;
        width: 18px;
        height: 18px;
        border: 2px solid rgba(255, 255, 255, 0.5);
        border-radius: 50%;
        border-top-color: white;
        animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* Ripple effect - Made it more subtle and blue */
    .ripple {
        position: absolute;
        border-radius: 50%;
        background-color: rgba(0, 123, 255, 0.2); /* Blue ripple */
        transform: scale(0);
        animation: ripple-animation 600ms linear;
        pointer-events: none;
    }

    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="main-card" data-aos="fade-up" data-aos-delay="100">
      <div class="card-header">
        <div class="header-content">
          <a href="home.php" class="back-button">
            <i class="bi bi-arrow-left"></i>
            <span>ย้อนกลับ</span>
          </a>
          
          <h1 class="card-title">
            <i class="bi bi-clipboard2-pulse me-2"></i> แก้ไข การประเมินผู้ป่วยก่อนเข้าผ่าตัด
          </h1>
          <div style="width: 120px;"></div>
        </div>
      </div>

      <div class="search-container">
        <form method="GET" class="search-form" id="searchForm">
          <input type="text" name="search" id="searchInput" class="search-input" 
                 placeholder="🔍 ค้นหา HN, AN, ชื่อ, นามสกุล..." 
                 value="<?= htmlspecialchars($search) ?>"
                 aria-label="ช่องค้นหาหมายเลข HN, AN หรือชื่อผู้ป่วย">
          <button type="submit" class="search-btn" id="searchButton">
            <i class="bi bi-search"></i>
            <span>ค้นหา</span>
          </button>
          <?php if (!empty($search)): ?>
            <a href="table_PrePT.php" class="clear-btn" id="resetButton">
              <i class="bi bi-x-circle"></i>
              <span>ล้าง</span>
            </a>
          <?php endif; ?>
        </form>
      </div>

      <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
          <h3 class="card-title" style="text-align: left; flex-grow: 1; margin: 0; font-size: 1.25rem;">
            <i class="bi bi-clipboard-data me-2"></i>
            รายการผู้ป่วย Pre Anesthetic Record
          </h3>
          <div class="status-indicator">
            <i class="bi bi-exclamation-circle"></i>
            รอดำเนินการ <?= number_format($totalRows) ?> ราย
          </div>
        </div>

        <?php if (!empty($results)): ?>
          <div class="table-responsive" data-aos="fade-up" data-aos-delay="200">
            <table class="table">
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
                      <span><?= date('d/m/Y', strtotime($row['created_at'])) ?></span><br>
                      <small class="text-muted"><?= date('H:i', strtotime($row['created_at'])) ?></small>
                    </td>
                    <td>
                      <span><?= date('d/m/Y', strtotime($row['updated_at'])) ?></span><br>
                      <small class="text-muted"><?= date('H:i', strtotime($row['updated_at'])) ?></small>
                    </td>
                  </tr>
                <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="7" class="text-center empty-row">ไม่พบข้อมูลผู้ป่วยที่รอการบันทึก Pre Anesthetic Record ในขณะนี้</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
          <nav class="mt-4" data-aos="fade-up" data-aos-delay="300">
            <ul class="pagination">
              <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                  <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $i ?>">
                    <?= $i ?>
                  </a>
                </li>
              <?php endfor; ?>
            </ul>
          </nav>
          <div style="text-align: center; margin-top: 16px; color: var(--text-muted); font-size: 0.9rem;">
            แสดงหน้า <?= $page ?> จาก <?= $totalPages ?> หน้า (รวม <?= number_format($totalRows) ?> รายการ)
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>
    // Initialize AOS (Animate On Scroll)
    AOS.init({
        duration: 600, /* Slightly faster */
        easing: 'ease-out', /* Simpler easing */
        once: true,
        offset: 80 /* Trigger earlier */
    });

    // Add loading state to search button
    document.addEventListener('DOMContentLoaded', function() {
        const searchForm = document.getElementById('searchForm');
        const searchBtn = document.getElementById('searchButton');
        const searchInput = document.getElementById('searchInput');
        const resetButton = document.getElementById('resetButton');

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

        // Handle row clicks
        const rows = document.querySelectorAll('.clickable-row');
        rows.forEach((row) => {
            row.addEventListener('click', function() {
                const id = this.dataset.id;
                this.style.backgroundColor = 'rgba(0, 123, 255, 0.1)';
                setTimeout(() => {
                    window.location.href = '../src/PRE/Pre_editPT.html?id=' + id;
                }, 150);
            });
        });

        // Add smooth scroll to pagination
        const pageLinks = document.querySelectorAll('.pagination .page-link');
        pageLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                const originalText = this.innerHTML;
                this.innerHTML = '<div class="loading"></div>';
            });
        });

        // Add typewriter effect to search placeholder
        const placeholders = [
            '🔍 ค้นหา HN, AN, ชื่อ, นามสกุล...',
            'ค้นหาข้อมูลผู้ป่วย...',
            'ค้นหาผู้ป่วยรอบันทึก...',
            'ค้นหาจาก HN, AN หรือ ชื่อ...'
        ];
        
        let currentPlaceholder = 0;
        
        if (searchInput && !searchInput.value) {
            setInterval(() => {
                currentPlaceholder = (currentPlaceholder + 1) % placeholders.length;
                searchInput.placeholder = placeholders[currentPlaceholder];
            }, 3000);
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

        const buttons = document.querySelectorAll('.search-btn, .clear-btn, .back-button, .page-link');
        buttons.forEach(button => {
            button.addEventListener('click', createRipple);
        });

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                if (searchInput) {
                    searchInput.focus();
                }
            }
            
            if (e.key === 'Escape') {
                if (searchInput) {
                  searchInput.blur();
                }
            }
        });

        // Add performance monitoring
        window.addEventListener('load', function() {
            const loadTime = performance.now();
            console.log(`🚀 หน้าโหลดเสร็จใน ${Math.round(loadTime)}ms`);
            
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.3s ease-in';
            
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 50);
        });
    });
  </script>
</body>
</html>