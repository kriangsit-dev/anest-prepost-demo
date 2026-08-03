/**
 * capture-screenshots.mjs — เก็บภาพหน้าจอสำหรับ README
 *
 * ใช้ Playwright กับ Chrome ที่ติดตั้งอยู่ในเครื่องจริงผ่าน channel: 'chrome'
 * จึงไม่ต้องพึ่ง Chromium ที่ Playwright ดาวน์โหลดมาเอง ซึ่งบางเครื่อง
 * ติดตั้งไม่สมบูรณ์แล้วขึ้น error "side-by-side configuration is incorrect"
 *
 * วิธีใช้:
 *   1) สตาร์ตระบบก่อน      docker compose up -d
 *   2) ติดตั้ง Playwright   npm i -D playwright
 *   3) รัน                  node docs/capture-screenshots.mjs
 *
 * เปลี่ยนปลายทางได้ด้วย BASE_URL เช่น
 *   BASE_URL=http://localhost:8090 node docs/capture-screenshots.mjs
 */

import { chromium } from 'playwright';
import { fileURLToPath } from 'node:url';

const BASE = process.env.BASE_URL || 'http://localhost:8080';
const OUT  = fileURLToPath(new URL('./screenshots/', import.meta.url));

const browser = await chromium.launch({
  headless: true,
  channel: 'chrome',                 // ใช้ Chrome ที่ติดตั้งจริงในเครื่อง
  args: ['--no-sandbox', '--disable-dev-shm-usage'],
});

const ctx = await browser.newContext({
  viewport: { width: 1440, height: 900 },
  deviceScaleFactor: 2,
  locale: 'th-TH',
});
const page = await ctx.newPage();
const done = [];

const shot = async (name, fullPage = false) => {
  await page.waitForTimeout(900);
  await page.screenshot({ path: `${OUT}${name}.png`, fullPage });
  done.push(name);
};

try {
  await page.goto(`${BASE}/`, { waitUntil: 'networkidle', timeout: 30000 });
  await shot('01-landing', true);

  await page.goto(`${BASE}/LOGIN/login.php`, { waitUntil: 'networkidle' });
  await shot('02-login');

  // เข้าสู่ระบบผ่านปุ่ม demo บนหน้าแรก
  await page.goto(`${BASE}/`, { waitUntil: 'networkidle' });
  await page.getByRole('button', { name: /เข้าใช้งานทันที/ }).click();
  await page.waitForLoadState('networkidle');
  await shot('03-dashboard');

  await page.goto(`${BASE}/HOME/table_Pre_approve.php`, { waitUntil: 'networkidle' });
  await shot('04-table-pre-approve');

  await page.goto(`${BASE}/HOME/search.php`, { waitUntil: 'networkidle' });
  await shot('05-search');

  await page.goto(`${BASE}/src/PRE/Pre_anes.html`, { waitUntil: 'networkidle' });
  await shot('06-form-pre');

  await page.goto(`${BASE}/src/PRE/Preview_preApprove.php?id=1`, { waitUntil: 'networkidle' });
  await shot('07-preview-send');

  await page.goto(`${BASE}/HOME/total.php`, { waitUntil: 'networkidle' });
  await shot('08-total');

  console.log(JSON.stringify({ ok: true, captured: done }, null, 2));
} catch (e) {
  console.log(JSON.stringify({ ok: false, captured: done, error: String(e).slice(0, 400) }, null, 2));
  process.exitCode = 1;
} finally {
  await browser.close();
}
