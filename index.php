<?php
/**
 * index.php — หน้าแรกของระบบ
 *
 * อธิบายว่าระบบนี้คืออะไร และให้ทางลัดเข้าใช้งานในโหมดสาธิต
 * ถ้าผู้ใช้เข้าสู่ระบบอยู่แล้ว จะพาไปหน้าหลักทันที
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap/env.php';

// เข้าสู่ระบบอยู่แล้ว → ข้ามหน้านี้ไป
if (!empty($_COOKIE['token'])) {
    header('Location: /HOME/home.php');
    exit;
}

$demoMode = trim((string)(getenv('DEMO_MODE') ?: ($_ENV['DEMO_MODE'] ?? '0'))) === '1';

$demoAccounts = [
    ['role' => 'ผู้ดูแลระบบ', 'cid' => '1100000000001', 'name' => 'สมหญิง ผู้ดูแลระบบ', 'note' => 'เห็นเมนูอนุมัติผู้ใช้งานเพิ่ม'],
    ['role' => 'พยาบาลวิสัญญี', 'cid' => '1100000000002', 'name' => 'วิสัญญี พยาบาลหนึ่ง', 'note' => 'สิทธิ์ผู้ใช้งานทั่วไป'],
    ['role' => 'พยาบาลวิสัญญี', 'cid' => '1100000000003', 'name' => 'ประเมิน พยาบาลสอง', 'note' => 'สิทธิ์ผู้ใช้งานทั่วไป'],
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Anest Pre/Post — ระบบบันทึกการประเมินผู้ป่วยทางวิสัญญี</title>
<meta name="description" content="ระบบบันทึกและประเมินผู้ป่วยก่อนและหลังการระงับความรู้สึก สำหรับงานวิสัญญีในโรงพยาบาล">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; }

  :root {
    --bg: #f6f8fb;
    --surface: #ffffff;
    --text: #16202e;
    --muted: #5c6b80;
    --border: #e2e8f0;
    --primary: #1d6fd0;
    --primary-dark: #17549e;
    --accent: #0fa47f;
    --shadow: 0 1px 2px rgba(16,24,40,.06), 0 8px 24px rgba(16,24,40,.06);
  }

  @media (prefers-color-scheme: dark) {
    :root {
      --bg: #0e1520;
      --surface: #16202e;
      --text: #e8eef7;
      --muted: #93a3b8;
      --border: #263349;
      --primary: #4d9bf0;
      --primary-dark: #3c85d4;
      --accent: #34d0a8;
      --shadow: 0 1px 2px rgba(0,0,0,.3), 0 8px 24px rgba(0,0,0,.35);
    }
  }

  body {
    margin: 0;
    font-family: 'Sarabun', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background: var(--bg);
    color: var(--text);
    line-height: 1.65;
    -webkit-font-smoothing: antialiased;
  }

  .wrap { max-width: 940px; margin: 0 auto; padding: 0 20px; }

  /* ---------------- hero ---------------- */
  .hero { padding: 72px 0 48px; text-align: center; }

  .badge {
    display: inline-flex; align-items: center; gap: 8px;
    background: color-mix(in srgb, var(--accent) 14%, transparent);
    color: var(--accent);
    border: 1px solid color-mix(in srgb, var(--accent) 35%, transparent);
    padding: 6px 14px; border-radius: 999px;
    font-size: .82rem; font-weight: 600; letter-spacing: .01em;
    margin-bottom: 22px;
  }
  .badge::before {
    content: ''; width: 7px; height: 7px; border-radius: 50%;
    background: var(--accent); box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 25%, transparent);
  }

  .logo-mark {
    width: 60px; height: 60px; margin: 0 auto 20px;
    display: grid; place-items: center;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    border-radius: 16px;
    box-shadow: var(--shadow);
  }
  .logo-mark svg { width: 32px; height: 32px; }

  h1 {
    font-size: clamp(1.75rem, 4.2vw, 2.6rem);
    font-weight: 700; letter-spacing: -.02em;
    margin: 0 0 14px;
  }

  .tagline {
    color: var(--muted); font-size: 1.05rem;
    max-width: 620px; margin: 0 auto 32px;
  }

  /* ---------------- buttons ---------------- */
  .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }

  .btn {
    display: inline-flex; align-items: center; gap: 9px;
    padding: 12px 24px; border-radius: 10px;
    font: inherit; font-weight: 600; font-size: .96rem;
    text-decoration: none; cursor: pointer;
    border: 1px solid transparent;
    transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
  }
  .btn:hover { transform: translateY(-1px); }
  .btn:active { transform: translateY(0); }

  .btn-primary { background: var(--primary); color: #fff; box-shadow: var(--shadow); }
  .btn-primary:hover { background: var(--primary-dark); }

  .btn-ghost { background: var(--surface); color: var(--text); border-color: var(--border); }
  .btn-ghost:hover { border-color: var(--primary); color: var(--primary); }

  /* ---------------- sections ---------------- */
  section { padding: 12px 0 40px; }

  h2 {
    font-size: 1.15rem; font-weight: 600;
    margin: 0 0 16px; letter-spacing: -.01em;
  }

  .grid {
    display: grid; gap: 14px;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  }

  .card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 20px;
  }
  .card h3 {
    font-size: .98rem; font-weight: 600;
    margin: 0 0 6px; display: flex; align-items: center; gap: 9px;
  }
  .card p { margin: 0; color: var(--muted); font-size: .9rem; }
  .card .ico {
    width: 30px; height: 30px; flex: 0 0 30px;
    display: grid; place-items: center; border-radius: 8px;
    background: color-mix(in srgb, var(--primary) 12%, transparent);
    color: var(--primary); font-size: .95rem;
  }

  /* ---------------- accounts table ---------------- */
  .accounts {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    overflow: hidden;
  }
  .acct-row {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 14px; align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border);
  }
  .acct-row:last-child { border-bottom: 0; }
  .acct-role { font-weight: 600; font-size: .94rem; }
  .acct-meta { color: var(--muted); font-size: .84rem; }
  .acct-meta code {
    font-family: ui-monospace, 'SF Mono', Menlo, Consolas, monospace;
    background: color-mix(in srgb, var(--muted) 12%, transparent);
    padding: 1px 6px; border-radius: 5px; font-size: .88em;
  }

  .note {
    background: color-mix(in srgb, var(--accent) 8%, transparent);
    border: 1px solid color-mix(in srgb, var(--accent) 28%, transparent);
    border-radius: 12px; padding: 18px 20px;
    font-size: .89rem; color: var(--text);
  }
  .note strong { color: var(--accent); }

  footer {
    padding: 32px 0 48px; text-align: center;
    color: var(--muted); font-size: .84rem;
    border-top: 1px solid var(--border); margin-top: 24px;
  }
  footer a { color: var(--primary); text-decoration: none; }
  footer a:hover { text-decoration: underline; }

  @media (max-width: 560px) {
    .hero { padding: 48px 0 32px; }
    .acct-row { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<div class="wrap">

  <div class="hero">
    <div class="logo-mark">
      <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M6 2v6a6 6 0 0 0 12 0V2"/>
        <path d="M6 2H4M18 2h2"/>
        <path d="M12 14v3a4 4 0 0 0 8 0v-1"/>
        <circle cx="20" cy="15" r="2"/>
      </svg>
    </div>

    <?php if ($demoMode): ?>
      <div class="badge">โหมดสาธิต — ข้อมูลจำลองทั้งหมด</div>
    <?php endif; ?>

    <h1>ระบบบันทึกการประเมินผู้ป่วยทางวิสัญญี</h1>
    <p class="tagline">
      บันทึกการประเมินผู้ป่วยก่อนและหลังการระงับความรู้สึก (Pre / Post Anesthetic Record)
      ตั้งแต่ค้นหาผู้ป่วย กรอกแบบประเมิน ตรวจทาน พิมพ์เอกสาร ไปจนถึงส่งข้อมูลกลับเข้าระบบสารสนเทศของโรงพยาบาล
    </p>

    <div class="actions">
      <?php if ($demoMode): ?>
        <form method="post" action="/LOGIN/login.php" style="margin:0">
          <input type="hidden" name="citizen_id" value="1100000000001">
          <input type="hidden" name="password" value="demo1234">
          <button type="submit" class="btn btn-primary">
            เข้าใช้งานทันที (ผู้ดูแลระบบ)
          </button>
        </form>
      <?php endif; ?>
      <a href="/LOGIN/login.php" class="btn btn-ghost">เข้าสู่ระบบด้วยบัญชีอื่น</a>
    </div>
  </div>

  <?php if ($demoMode): ?>
  <section>
    <h2>บัญชีสำหรับทดลองใช้</h2>
    <div class="accounts">
      <?php foreach ($demoAccounts as $a): ?>
        <div class="acct-row">
          <div>
            <div class="acct-role"><?= htmlspecialchars($a['role'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="acct-meta">
              <?= htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8') ?> ·
              เลขบัตร <code><?= htmlspecialchars($a['cid'], ENT_QUOTES, 'UTF-8') ?></code> ·
              รหัสผ่าน <code>demo1234</code>
            </div>
            <div class="acct-meta" style="margin-top:2px"><?= htmlspecialchars($a['note'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <form method="post" action="/LOGIN/login.php" style="margin:0">
            <input type="hidden" name="citizen_id" value="<?= htmlspecialchars($a['cid'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="password" value="demo1234">
            <button type="submit" class="btn btn-ghost">เข้าใช้งาน</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section>
    <h2>ความสามารถของระบบ</h2>
    <div class="grid">
      <div class="card">
        <h3><span class="ico">1</span> ค้นหาผู้ป่วย</h3>
        <p>ดึงข้อมูลผู้ป่วย ประวัติการเข้ารับบริการ หอผู้ป่วย และสัญญาณชีพจากระบบสารสนเทศของโรงพยาบาล ด้วยเลข HN</p>
      </div>
      <div class="card">
        <h3><span class="ico">2</span> แบบประเมินก่อนระงับความรู้สึก</h3>
        <p>ครอบคลุมประวัติผู้ป่วย การตรวจร่างกาย การประเมินทางเดินหายใจ ผลตรวจทางห้องปฏิบัติการ และการเตรียมผู้ป่วย</p>
      </div>
      <div class="card">
        <h3><span class="ico">3</span> แบบเยี่ยมหลังระงับความรู้สึก</h3>
        <p>บันทึกภาวะแทรกซ้อน อาการไม่พึงประสงค์ ระดับความปวด และการดูแลรักษาหลังได้รับยาระงับความรู้สึก</p>
      </div>
      <div class="card">
        <h3><span class="ico">4</span> ตรวจทานและพิมพ์</h3>
        <p>ดูตัวอย่างเอกสารก่อนยืนยัน แก้ไขย้อนหลังได้ และพิมพ์ในรูปแบบ A4 ที่จัดหน้าไว้แล้ว</p>
      </div>
      <div class="card">
        <h3><span class="ico">5</span> ส่งเข้าระบบโรงพยาบาล</h3>
        <p>ส่งข้อมูลที่ตรวจทานแล้วกลับเข้าระบบ HIS พร้อมติดตามสถานะว่าเรคอร์ดใดส่งแล้วหรือรอส่ง</p>
      </div>
      <div class="card">
        <h3><span class="ico">6</span> จัดการผู้ใช้และรายงาน</h3>
        <p>ผู้ดูแลระบบอนุมัติผู้ใช้งานใหม่ ดูประวัติการกรอกแบบฟอร์ม และสรุปยอดการบันทึกย้อนหลัง</p>
      </div>
    </div>
  </section>

  <?php if ($demoMode): ?>
  <section>
    <div class="note">
      <strong>หมายเหตุเรื่องข้อมูล</strong> — ข้อมูลผู้ป่วย ชื่อ เลข HN เลขบัตรประชาชน และผลตรวจทั้งหมดในระบบนี้
      เป็นข้อมูลสังเคราะห์ที่สร้างขึ้นเพื่อการสาธิตเท่านั้น ไม่ใช่ข้อมูลของบุคคลจริง
      ในโหมดสาธิต ระบบจะไม่เชื่อมต่อออกไปยังเครือข่ายหรือระบบสารสนเทศของโรงพยาบาลใด ๆ
    </div>
  </section>
  <?php endif; ?>

  <footer>
    Anest Pre/Post Anesthetic Record ·
    <a href="https://github.com/" rel="noopener">ดูซอร์สโค้ดและวิธีติดตั้งใน README</a>
  </footer>

</div>

</body>
</html>
