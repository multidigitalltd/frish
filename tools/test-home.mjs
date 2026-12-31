/**
 * Homepage and control panel checks in a real browser, on a local seeded site. The panel is
 * changed the way a person would, and its first state is put back at the end.
 *
 * Usage: node tools/test-home.mjs http://localhost:8080 [SCREENSHOT_DIR]
 */
import { createRequire } from 'node:module';
import fs from 'node:fs';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const axe = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const [base, shots] = process.argv.slice(2);
const panelUrl = `${base}/wp-admin/admin.php?page=frish`;
const browser = await chromium.launch();
let failed = 0;
const check = (name, ok, more = '') => {
  if (!ok) failed += 1;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok || !more ? '' : `  ${more}`}`);
};
const audit = async (page, name, scope = 'body') => {
  await page.evaluate(axe);
  const found = await page.evaluate((target) => window.axe.run(target, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }), scope);
  check(`axe: ${name}`, !found.violations.length, JSON.stringify(found.violations.map((v) => [v.id, v.nodes.slice(0, 3).map((n) => `${n.target} ${(n.any[0] || {}).message || ''}`)])));
};
const open = async (width, height, options = {}) => {
  const context = await browser.newContext({ viewport: { width, height }, reducedMotion: 'reduce', ...options });
  context.setDefaultTimeout(12000);
  const page = await context.newPage();
  page.errors = [];
  page.on('pageerror', (e) => page.errors.push(e.message));
  page.on('response', (r) => r.status() >= 400 && page.errors.push(`${r.status()} ${r.url()}`));
  return page;
};
const wide = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
const local = (seconds) => new Date(Date.now() + seconds * 1000);

/** Post a whole state through the panel's own form. */
const put = async (page, state) => {
  await page.goto(panelUrl);
  const status = await page.evaluate(async (data) => {
    const body = new FormData(document.querySelector('#frish-panel'));
    body.set('data', JSON.stringify(data));
    return (await fetch(document.querySelector('#frish-panel').getAttribute('action'), { method: 'POST', body })).url;
  }, state);
  return status.includes('status=saved');
};
const save = (page) => Promise.all([page.waitForNavigation({ url: /status=saved/ }), page.locator('.frp-bar .button-primary').click()]);

const admin = await open(1300, 900);
await admin.goto(`${base}/wp-login.php`);
await admin.fill('#user_login', 'admin');
await admin.fill('#user_pass', 'admin');
await Promise.all([admin.waitForURL(/wp-admin/), admin.click('#wp-submit')]);
await admin.goto(panelUrl);
const before = await admin.evaluate(() => JSON.parse(JSON.stringify({ options: window.frishPanel.options, home: window.frishPanel.home })));
const zone = await admin.evaluate(async () => (await window.wp.apiFetch({ path: '/wp/v2/settings' })).timezone);
/** A date field's value in the site's time zone. */
const field = (date) => new Intl.DateTimeFormat('sv-SE', { timeZone: zone || 'UTC', dateStyle: 'short', timeStyle: 'short' }).format(date).replace(' ', 'T');

/** Everything on, with running offers. */
const full = JSON.parse(JSON.stringify(before));
full.home.forEach((section) => {
  section.enabled = true;
  if (section.type === 'offers') section.items.forEach((item, i) => { item.from = ''; item.to = field(local(86400 * (i + 1))); });
  if (section.type === 'reviews') section.items = Array.from({ length: 5 }, (_, i) => ({ title: `בדיקה ${i}`, text: 'טקסט לבדיקה', image: 0, url: 'https://example.com' }));
  if (section.type === 'club') section.url = '/about-us/';
});

async function home(name, width, height, options) {
  const page = await open(width, height, options);
  await page.goto(base);
  await page.waitForTimeout(300);
  check(`${name}: every section is shown`, (await page.locator('.front > section').count()) === full.home.length, String(await page.locator('.front > section').count()));
  check(`${name}: one h1`, (await page.locator('h1').count()) === 1);
  check(`${name}: no sideways scroll`, (await wide(page)) <= 0);
  check(`${name}: only the first banner loads at once`, (await page.locator('.front img:not([loading="lazy"])').count()) === 1);
  await audit(page, name);
  if (width > 1000) {
    const row = page.locator('.row').first();
    await row.locator('[data-next]').click();
    check(`${name}: next scrolls the row`, (await row.locator('[data-track]').evaluate((t) => Math.abs(t.scrollLeft))) > 200);
    check(`${name}: previous is on after scrolling`, await row.locator('[data-prev]').isEnabled());
  }
  const add = page.locator('[data-add]:visible').first();
  await add.click();
  await page.getByRole('status').filter({ hasText: 'נוסף לסל' }).waitFor({ state: 'attached' });
  check(`${name}: adding to the cart updates the badge`, (await page.locator('[data-cart-count]').first().textContent()).includes('1'));
  check(`${name}: no errors`, !page.errors.length, page.errors.join(' | '));
}

async function guests() {
  const page = await open(1000, 800);
  const answer = await page.request.post(`${base}/wp-admin/admin-post.php`, { form: { action: 'frish_save_panel', data: '{}' }, maxRedirects: 0 });
  check('panel: refuses visitors', answer.status() !== 302 || !(answer.headers().location || '').includes('saved'), String(answer.status()));
  const forged = await admin.request.post(`${base}/wp-admin/admin-post.php`, { form: { action: 'frish_save_panel', data: '{}' }, maxRedirects: 0 });
  check('panel: refuses a request without a nonce', forged.status() === 403, String(forged.status()));
}

/** What the client has to be able to do alone. */
async function panel() {
  const front = await open(1300, 900);
  await admin.goto(panelUrl);
  await audit(admin, 'panel', '.frp');
  const sections = admin.locator('.frp-rows--sections > li');
  const names = await sections.locator('> .frp-row__body > summary .frp-row__title').allTextContents();
  check('panel: lists every section', names.length === full.home.length, names.join(', '));

  // Replace a banner: another image from the library, and new words.
  await sections.first().locator('summary').first().click();
  await sections.first().locator('.frp-rows--inner summary').first().click();
  const banner = sections.first().locator('.frp-rows--inner > li').first();
  await banner.locator('.frp-image button').first().click();
  const modal = admin.locator('.media-modal:visible');
  await modal.locator('#menu-item-browse').click();
  await modal.locator('.attachments .attachment').nth(1).click();
  await modal.locator('.media-button-select').click();
  await banner.getByLabel('מה כתוב בבאנר').fill('באנר חדש');
  // Turn one section off, and move another up.
  await sections.nth(2).locator('.frp-switch input').uncheck();
  check('panel: warns about unsaved changes', (await admin.locator('[data-state]').textContent()).trim() !== '');
  await save(admin);
  await front.goto(base);
  const image = front.locator('.hero__image').first();
  check('panel: the new banner is on the site', (await image.getAttribute('alt')) === 'באנר חדש' && !(await image.getAttribute('src')).includes('2-1-2'));
  check('panel: a section that was turned off is gone', (await front.locator('.brands').count()) === 0);

  await sections.nth(1).locator('> .frp-row__tools [data-down]').click();
  await sections.nth(1).locator('> .frp-row__tools [data-down]').click();
  const handle = await sections.nth(0).locator('.frp-handle').first().boundingBox();
  const target = await sections.nth(1).boundingBox();
  await admin.mouse.move(handle.x + 8, handle.y + 12);
  await admin.mouse.down();
  await admin.mouse.move(target.x + 700, target.y + 20, { steps: 8 });
  await admin.mouse.move(target.x + 700, target.y + target.height + 5, { steps: 8 });
  await admin.mouse.up();
  await save(admin);
  const order = await admin.evaluate(() => window.frishPanel.home.map((s) => s.type));
  check('panel: buttons and dragging change the order', order[0] !== 'hero' && order.includes('hero'), order.join(','));

  // Offers: one is over, one has not started, one ends while the page is open.
  const state = JSON.parse(JSON.stringify(full));
  const offers = state.home.find((s) => s.type === 'offers');
  offers.items[0].to = field(local(-3600));
  offers.items[1].from = field(local(3600));
  const hero = state.home.find((s) => s.type === 'hero');
  hero.items.unshift({ ...hero.items[0], alt: 'עבר', to: field(local(-3600)) });
  hero.items.push({ ...hero.items[0], alt: '<b>"נקי"</b>', to: '', url: 'javascript:alert(1)' });
  check('panel: saves', await put(admin, state));
  await front.goto(base);
  const shown = await front.locator('.offer h2').allTextContents();
  check('offers: only the running ones are shown', shown.length === offers.items.length - 2, shown.join(', '));
  check('hero: a banner whose time passed is gone', (await front.locator('.hero__image').count()) === hero.items.length - 1 && (await front.locator('[alt="עבר"]').count()) === 0);
  check('hero: unsafe links are dropped', (await front.locator('a[href^="javascript"]').count()) === 0);
  await front.locator('[data-until]').first().evaluate((clock) => { clock.dataset.until = String(Math.floor(Date.now() / 1000) + 1); });
  await front.waitForTimeout(2500);
  check('offers: one that ends while the page is open is removed', (await front.locator('.offer').count()) === shown.length - 1);
  check('panel: no errors', !admin.errors.length && !front.errors.length, [...admin.errors, ...front.errors].join(' | '));

  await admin.setViewportSize({ width: 390, height: 844 });
  await admin.goto(panelUrl);
  check('panel: no sideways scroll on a phone', (await wide(admin)) <= 0);
  await admin.setViewportSize({ width: 1300, height: 900 });
}

/** Two banners move by themselves, and a visitor can stop them. */
async function motion() {
  const page = await open(1300, 900, { reducedMotion: 'no-preference' });
  const state = JSON.parse(JSON.stringify(full));
  const hero = state.home.find((s) => s.type === 'hero');
  hero.items.push({ ...hero.items[0] });
  await put(admin, state);
  await page.goto(base);
  const at = () => page.locator('.hero [data-track]').evaluate((t) => Math.round(Math.abs(t.scrollLeft)));
  await page.waitForTimeout(6000);
  const moved = await at();
  check('hero: moves by itself', moved > 500, String(moved));
  await page.locator('[data-play]').click();
  await page.mouse.move(5, 5);
  await page.evaluate(() => document.activeElement.blur());
  await page.waitForTimeout(6000);
  check('hero: the pause button stops it', (await at()) === moved, String(await at()));
}

const run = (job, ...args) => job(...args).catch((error) => check(job.name, false, error.message.slice(0, 400)));
try {
  check('panel: turns everything on', await put(admin, full));
  await Promise.all([run(home, 'home desktop', 1440, 900), run(home, 'home mobile', 390, 844, { hasTouch: true, isMobile: true }), run(guests)]);
  if (shots) {
    const page = await open(1440, 900);
    await page.goto(base);
    await page.screenshot({ path: `${shots}/home.png`, fullPage: true });
  }
  await run(panel);
  await run(motion);
} finally {
  check('the first state is back', await put(admin, before));
  await browser.close();
}
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
