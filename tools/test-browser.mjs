/**
 * Header, menu, search and footer checks in a real browser, with axe, on a local seeded site.
 *
 * Usage: node tools/test-browser.mjs http://localhost:8080 [SCREENSHOT_DIR]
 */
import { createRequire } from 'node:module';
import fs from 'node:fs';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const axe = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const [base, shots] = process.argv.slice(2);
const browser = await chromium.launch();
let failed = 0;
const check = (name, ok, more = '') => {
  if (!ok) failed += 1;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok || !more ? '' : `  ${more}`}`);
};
const shot = (page, name) => shots && page.screenshot({ path: `${shots}/${name}.png` });
const audit = async (page, name) => {
  await page.evaluate(axe);
  const found = await page.evaluate(() => window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] }));
  check(`axe: ${name}`, !found.violations.length, JSON.stringify(found.violations.map((v) => [v.id, v.nodes.slice(0, 3).map((n) => `${n.target} ${(n.any[0] || {}).message || ''}`)])));
};
const start = async (width, height, path = '/', options = {}) => {
  const context = await browser.newContext({ viewport: { width, height }, reducedMotion: 'reduce', ...options });
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  page.on('response', (r) => r.status() >= 400 && r.request().resourceType() !== 'document' && errors.push(`${r.status()} ${r.url()}`));
  await page.goto(base + path, { waitUntil: 'load' });
  return { page, errors };
};
const wide = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

async function desktop() {
  const { page, errors } = await start(1440, 900);
  await audit(page, 'desktop');
  await shot(page, 'desktop');
  check('desktop: no sideways scroll', (await wide(page)) <= 0);
  const items = page.locator('.nav-top__item');
  check('desktop: 8 departments', (await items.count()) === 8, String(await items.count()));
  await items.first().hover();
  check('desktop: hover opens the panel', await items.first().locator('.nav-panel').isVisible());
  await page.waitForTimeout(300);
  await shot(page, 'desktop-panel');
  await audit(page, 'desktop, panel open');
  await page.keyboard.press('Escape');
  check('desktop: Escape closes a hovered panel', !(await items.first().locator('.nav-panel').isVisible()));
  await page.mouse.move(700, 850);
  const button = items.nth(2).locator('.nav-top__toggle');
  await button.focus();
  await page.keyboard.press('Enter');
  check('desktop: Enter opens the panel', await items.nth(2).locator('.nav-panel').isVisible());
  await shot(page, 'desktop-panel-3');
  await page.keyboard.press('Tab');
  await page.keyboard.press('Escape');
  check('desktop: Escape returns to the button', await button.evaluate((b) => b === document.activeElement && b.getAttribute('aria-expanded') === 'false'));
  await page.locator('.site-footer').scrollIntoViewIfNeeded();
  await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
  await page.waitForTimeout(200);
  await shot(page, 'desktop-footer');
  check('desktop: no errors', !errors.length, errors.join(' | '));
}

async function mobile() {
  const { page, errors } = await start(390, 844, '/', { hasTouch: true, isMobile: true });
  await audit(page, 'mobile');
  await shot(page, 'mobile');
  check('mobile: no sideways scroll', (await wide(page)) <= 0);
  const nav = page.locator('.site-nav');
  check('mobile: the menu starts closed', !(await nav.isVisible()));
  await page.locator('.burger').click();
  check('mobile: the menu opens', await nav.isVisible());
  check('mobile: focus moves into it', await page.evaluate(() => document.activeElement.matches('.site-nav__close')));
  await page.locator('.nav-top__toggle').first().click();
  await page.locator('.nav-col__toggle').first().click();
  check('mobile: submenus open', await page.locator('.nav-col__list').first().isVisible());
  await page.waitForTimeout(300);
  await shot(page, 'mobile-menu');
  await audit(page, 'mobile, menu open');
  for (let i = 0; i < 60; i += 1) await page.keyboard.press('Tab');
  check('mobile: focus stays in the menu', await page.evaluate(() => document.activeElement === document.body || Boolean(document.activeElement.closest('.site-nav'))));
  await page.locator('.site-nav__close').click();
  check('mobile: closing returns to the button', !(await nav.isVisible()) && (await page.evaluate(() => document.activeElement.matches('.burger'))));
  await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
  await page.waitForTimeout(200);
  await shot(page, 'mobile-footer');
  check('mobile: no errors', !errors.length, errors.join(' | '));
}

async function search() {
  const { page, errors } = await start(1440, 900);
  const input = page.locator('.searchbox__input');
  const results = page.locator('[data-search-results] a.live__product');
  await input.pressSequentially('עגלת', { delay: 20 });
  await results.first().waitFor({ timeout: 8000 }).catch(() => {});
  check('search: live results', (await results.count()) > 0);
  await shot(page, 'search');
  await audit(page, 'search open');
  await input.press('ArrowDown');
  check('search: arrow reaches the results', await page.evaluate(() => Boolean(document.activeElement.closest('.live'))));
  await input.focus();
  const api = (query) => page.evaluate((q) => fetch(`/wp-json/frish/v1/search?${q}`).then((r) => r.json()), String(query));
  const all = await api(new URLSearchParams({ q: 'תינוק' }));
  const some = await api(new URLSearchParams({ q: 'תינוק', product_cat: 'strollers' }));
  const wrong = await api(new URLSearchParams({ q: 'תינוק', product_cat: 'no-such' }));
  check('search: a category narrows the results', all.products.length > 0 && JSON.stringify(all.products) !== JSON.stringify(some.products) && !wrong.products.length);
  await page.locator('.searchbox__category').selectOption({ index: 1 });
  await input.press('Enter');
  await page.waitForLoadState('load');
  check('search: results page keeps the category', page.url().includes('product_cat=strollers') && (await page.locator('.searchbox__category').inputValue()) === 'strollers' && (await page.locator('.grid > li').count()) > 0, page.url());
  check('search: no errors', !errors.length, errors.join(' | '));
}

async function contact() {
  const { page } = await start(1440, 900);
  const send = async (fields) => page.evaluate(async (data) => {
    const url = document.querySelector('.contact-form').dataset.endpoint;
    const { token } = await (await fetch(url)).json();
    const response = await fetch(url, { method: 'POST', body: new URLSearchParams({ token, ...data }) });
    return (await response.json()).status;
  }, fields);
  const good = { name: 'בדיקה', email: 'test@example.com', phone: '050-1234567', consent: '1' };
  check('contact: without consent is refused', (await send({ ...good, consent: '' })) === 'invalid');
  check('contact: bad phone is refused', (await send({ ...good, phone: '12' })) === 'invalid');
  check('contact: bad token is refused', (await send({ ...good, token: 'x' })) !== 'sent');
  await page.fill('#contact-name', good.name);
  await page.fill('#contact-email', good.email);
  await page.fill('#contact-phone', good.phone);
  await page.check('#contact-consent');
  await page.click('.contact-form__submit');
  await page.waitForFunction(() => /תודה|נשלחו יותר/.test(document.querySelector('.contact-form__status').textContent), null, { timeout: 8000 }).catch(() => {});
  const status = await page.locator('.contact-form__status').textContent();
  check('contact: sent', status.includes('תודה'), status);
}

async function narrow() {
  for (const width of [320, 360, 768, 1024, 1100]) {
    const { page } = await start(width, 700);
    check(`${width}px: no sideways scroll`, (await wide(page)) <= 0);
    const row = await page.locator('.top-links a').last().boundingBox();
    check(`${width}px: links on one line`, row.height < 50, String(row.height));
    await shot(page, `w${width}`);
  }
}

async function plain() {
  const { page } = await start(390, 844, '/', { javaScriptEnabled: false });
  check('no script: the menu is open', await page.locator('.nav-col__list li:not(.nav-all) .nav-link').first().isVisible());
  await shot(page, 'mobile-plain');
}

async function admin() {
  const { page, errors } = await start(1300, 900, '/wp-login.php');
  await page.fill('#user_login', 'admin');
  await page.fill('#user_pass', 'admin');
  await page.click('#wp-submit');
  await page.goto(`${base}/wp-admin/nav-menus.php?action=locations`);
  const menu = await page.locator('#locations-primary').inputValue();
  await page.goto(`${base}/wp-admin/nav-menus.php?action=edit&menu=${menu}`);
  const title = page.locator('.menu-item-depth-0').first();
  await title.locator('.item-edit').click();
  check('admin: a department has two image fields', (await title.locator('.frish-menu-image').count()) === 2);
  check('admin: hidden items are explained', (await page.getByText('אין מוצרים בקטגוריה הזאת').count()) > 0);
  const image = title.locator('.frish-menu-image input').first();
  const before = await image.inputValue();
  await Promise.all([page.waitForNavigation({ timeout: 40000 }), page.locator('#save_menu_footer').evaluate((b) => b.click())]);
  check('admin: saving keeps the images', before !== '' && (await page.locator('.frish-menu-image input').first().inputValue()) === before);
  check('admin: no errors', !errors.length, errors.join(' | '));
}

async function links() {
  const { page } = await start(1440, 900);
  const urls = await page.evaluate(() => [...new Set([...document.querySelectorAll('.site-header a, .site-footer a')].map((a) => a.href.split('#')[0]))].filter((u) => u.startsWith(window.location.origin)));
  const bad = [];
  const queue = [...urls];
  await Promise.all(Array.from({ length: 5 }, async () => {
    while (queue.length) {
      const url = queue.pop();
      const response = await page.request.get(url);
      if (response.status() !== 200) bad.push(`${response.status()} ${decodeURI(url)}`);
    }
  }));
  check(`links: all ${urls.length} header and footer links answer`, !bad.length, bad.join(' | '));
}

const others = async () => {
  for (const [name, path] of [['shop', '/shop/'], ['category', '/product-category/strollers/'], ['404', '/no-such-page/'], ['page', '/about-us/'], ['account', '/my-account/']]) {
    const { page, errors } = await start(1024, 800, path);
    check(`${name}: one main, one h1, no errors`, (await page.locator('main').count()) === 1 && (await page.locator('h1').count()) === 1 && !errors.length, errors.join(' | '));
    check(`${name}: no sideways scroll`, (await wide(page)) <= 0);
  }
};

const jobs = [narrow, desktop, mobile, search, contact, plain, links, others, admin];
await Promise.all(jobs.map((job) => job().catch((error) => check(job.name, false, error.message.slice(0, 300)))));
await browser.close();
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
