/**
 * The one-button site setup, its undo and its end, on a local site that was not set up yet. Run
 * tools/seed/content.php first.
 *
 * Usage: node tools/test-setup.mjs http://localhost:8080 [screenshots folder]
 */
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const [base, shots] = process.argv.slice(2);
if (!/^https?:\/\/(localhost|127\.0\.0\.1)(:|\/|$)/.test(base || '')) throw new Error('Local sites only.');
const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1366, height: 900 } });
let failed = 0;
const check = (name, pass, detail = '') => {
  if (!pass) failed += 1;
  console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}  ${detail}`);
};
page.on('dialog', (dialog) => dialog.accept());
const screen = `${base}/wp-admin/admin.php?page=frish-setup`;
const press = async (step, wait) => {
  const start = Date.now();
  await page.locator(`a[href*="step=${step}"]`).click();
  await page.locator(wait).waitFor({ timeout: 55000 });
  return `${((Date.now() - start) / 1000).toFixed(1)}s`;
};

await page.goto(`${base}/wp-login.php`);
await page.fill('#user_login', 'admin');
await page.fill('#user_pass', 'admin');
await page.click('#wp-submit');
await page.goto(`${base}/wp-admin/`);
check('the dashboard leads to the setup', await page.locator('.notice a[href*="frish-setup"]').isVisible());
await page.goto(screen);
if (shots) await page.screenshot({ path: `${shots}/setup-before.png` });
check('one click sets everything up', true, await press('start', '.notice-success'));
if (shots) await page.screenshot({ path: `${shots}/setup-after.png` });
await page.goto(base);
check('the menu is in place', (await page.locator('.nav-top__item').count()) >= 8);
await page.goto(`${base}/about-us/`);
check('the pages are plain content', (await page.locator('main li').count()) === 3);
await page.goto(screen);
check('one click undoes it', true, await press('undo', 'a[href*="step=start"]'));
await page.goto(`${base}/about-us/`);
check('the old page is back', (await page.locator('main').textContent()).includes('Elementor'));
await page.goto(screen);
check('it can be set up again', true, await press('start', '.notice-success'));
const forged = await page.request.get(`${base}/wp-admin/admin-post.php?action=frish_setup&step=undo`);
check('a step without its token is refused', forged.status() === 403, String(forged.status()));
check('the end cleans up', true, await press('finish', 'text=הכול מוכן'));
await page.goto(`${base}/wp-admin/`);
check('nothing is left in the menu', !(await page.locator('a[href*="frish-setup"]').count()));
await browser.close();
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
