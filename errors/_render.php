<?php
/**
 * _render.php — เทมเพลตกลางสำหรับหน้าแสดงข้อผิดพลาด
 *
 * ไม่แสดงรายละเอียดทางเทคนิคให้ผู้ใช้เห็น (path, SQL, stack trace)
 * รายละเอียดจริงถูกบันทึกไว้ใน error log ของ PHP แทน
 */

declare(strict_types=1);

function render_error_page(int $status, string $title, string $message, string $hint = ''): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $e = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    ?><!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e((string)$status) ?> — <?= $e($title) ?></title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; }
  :root {
    --bg:#f6f8fb; --surface:#fff; --text:#16202e; --muted:#5c6b80;
    --border:#e2e8f0; --primary:#1d6fd0; --primary-dark:#17549e;
  }
  @media (prefers-color-scheme: dark) {
    :root {
      --bg:#0e1520; --surface:#16202e; --text:#e8eef7; --muted:#93a3b8;
      --border:#263349; --primary:#4d9bf0; --primary-dark:#3c85d4;
    }
  }
  body {
    margin:0; min-height:100vh; display:grid; place-items:center; padding:24px;
    font-family:'Sarabun',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
    background:var(--bg); color:var(--text); line-height:1.65;
    -webkit-font-smoothing:antialiased;
  }
  .box {
    background:var(--surface); border:1px solid var(--border); border-radius:16px;
    padding:44px 40px; max-width:480px; width:100%; text-align:center;
    box-shadow:0 1px 2px rgba(16,24,40,.06), 0 8px 24px rgba(16,24,40,.06);
  }
  .code {
    font-size:3.4rem; font-weight:700; line-height:1;
    color:var(--primary); letter-spacing:-.03em; margin-bottom:12px;
  }
  h1 { font-size:1.2rem; font-weight:600; margin:0 0 10px; }
  p { color:var(--muted); font-size:.94rem; margin:0 0 8px; }
  .hint { font-size:.86rem; margin-bottom:0; }
  .actions { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-top:26px; }
  .btn {
    display:inline-flex; align-items:center; padding:11px 22px; border-radius:10px;
    font:inherit; font-weight:600; font-size:.93rem; text-decoration:none;
    border:1px solid transparent; cursor:pointer;
    transition:background .12s ease, border-color .12s ease, color .12s ease;
  }
  .btn-primary { background:var(--primary); color:#fff; }
  .btn-primary:hover { background:var(--primary-dark); }
  .btn-ghost { background:transparent; color:var(--text); border-color:var(--border); }
  .btn-ghost:hover { border-color:var(--primary); color:var(--primary); }
</style>
</head>
<body>
  <div class="box">
    <div class="code"><?= $e((string)$status) ?></div>
    <h1><?= $e($title) ?></h1>
    <p><?= $e($message) ?></p>
    <?php if ($hint !== ''): ?><p class="hint"><?= $e($hint) ?></p><?php endif; ?>
    <div class="actions">
      <a href="/HOME/home.php" class="btn btn-primary">กลับหน้าหลัก</a>
      <a href="/" class="btn btn-ghost">หน้าแรก</a>
    </div>
  </div>
</body>
</html><?php
}
