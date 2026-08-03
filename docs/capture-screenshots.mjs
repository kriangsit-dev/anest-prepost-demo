const OUT = 'C:/Users/aekun/Downloads/anest-prepost-demo/docs/screenshots';
const BASE = 'http://localhost:8090';

export default async function run(page, ui) {
  const done = [];
  const shot = async (name, opts = {}) => {
    await page.waitForTimeout(700);
    await page.screenshot({ path: `${OUT}/${name}.png`, ...opts });
    done.push(name);
  };

  await page.setViewportSize({ width: 1440, height: 900 });

  // 1) landing page
  await page.goto(`${BASE}/`, { waitUntil: 'networkidle' });
  await shot('01-landing', { fullPage: true });

  // 2) login page
  await page.goto(`${BASE}/LOGIN/login.php`, { waitUntil: 'networkidle' });
  await shot('02-login');

  // 3) log in via the demo form on the landing page
  await page.goto(`${BASE}/`, { waitUntil: 'networkidle' });
  const snap = await ui.snapshot();
  const btn = snap.match(/@(e\d+) button "เข้าใช้งานทันที[^"]*"/)?.[1];
  if (!btn) return { error: 'demo login button not found', snap };
  await ui.click('@' + btn);
  await page.waitForLoadState('networkidle');
  await shot('03-dashboard', { fullPage: false });

  // 4) ตารางรอส่ง
  await page.goto(`${BASE}/HOME/table_Pre_approve.php`, { waitUntil: 'networkidle' });
  await shot('04-table-pre-approve');

  // 5) หน้าค้นหาผู้ป่วย
  await page.goto(`${BASE}/HOME/search.php`, { waitUntil: 'networkidle' });
  await shot('05-search');

  // 6) แบบฟอร์ม Pre
  await page.goto(`${BASE}/src/PRE/Pre_anes.html`, { waitUntil: 'networkidle' });
  await shot('06-form-pre');

  // 7) หน้าพรีวิว/ส่งเข้า HIS
  await page.goto(`${BASE}/src/PRE/Preview_preApprove.php?id=1`, { waitUntil: 'networkidle' });
  await shot('07-preview-send');

  // 8) สรุปยอด
  await page.goto(`${BASE}/HOME/total.php`, { waitUntil: 'networkidle' });
  await shot('08-total');

  return { captured: done, outDir: OUT };
}
