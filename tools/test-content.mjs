/**
 * Accessibility panel, color and size filters, content pages and the one-time content tool, in a
 * real browser on a local site. Run tools/seed/content.php first, with the tool active.
 *
 * Usage: node tools/test-content.mjs http://localhost:8080 [all|panel|filters|pages] [screenshots folder]
 */
import { createRequire } from 'node:module';
import fs from 'node:fs';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const axe = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const [base, only = 'all', shots] = process.argv.slice(2);
if (!/^https?:\/\/(localhost|127\.0\.0\.1)(:|\/|$)/.test(base || '')) throw new Error('Local sites only.');
const browser = await chromium.launch();
let failed = 0;

const check = (name, pass, detail = '') => {
  if (!pass) failed += 1;
  console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}${pass ? '' : `  ${detail}`}`);
};
async function open(options = {}) {
  const context = await browser.newContext({ locale: 'he-IL', viewport: { width: 1366, height: 900 }, ...options });
  const page = await context.newPage();
  page.errors = [];
  page.on('pageerror', (error) => page.errors.push(error.message));
  page.on('response', (response) => { if (response.status() >= 400 && response.url().startsWith(base) && response.request().resourceType() !== 'document') page.errors.push(`${response.status()} ${response.url()}`); });
  return page;
}
async function audit(page, name) {
  await page.evaluate(axe);
  const { violations } = await page.evaluate(() => window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] }));
  check(`${name}: axe`, !violations.length, violations.map((v) => `${v.id}: ${v.nodes.slice(0, 3).map((n) => n.target).join(' ; ')}`).join(' | '));
  const wide = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  check(`${name}: no sideways scroll`, wide <= 0, `${wide}px`);
  check(`${name}: one main heading`, (await page.locator('h1').count()) === 1);
  check(`${name}: no errors`, !page.errors.length, page.errors.join(' | '));
}
const shot = (page, name, full = false) => (shots ? page.screenshot({ path: `${shots}/${name}.png`, fullPage: full }) : null);

async function panel() {
  const page = await open();
  await page.goto(base);
  check('panel: nothing loaded before it is opened', !(await page.locator('#a11y-css').count()));
  const opener = page.locator('[data-a11y-open]');
  await opener.focus();
  await page.keyboard.press('Enter');
  await page.locator('[data-a11y-panel][open]').waitFor();
  await audit(page, 'panel');
  await shot(page, 'a11y-panel');
  const size = () => page.evaluate(() => parseFloat(getComputedStyle(document.body).fontSize));
  const before = await size();
  for (let i = 0; i < 4; i += 1) await page.locator('[data-a11y-text="1"]').click({ force: true });
  check('panel: text grows by half and stops', Math.abs((await size()) / before - 1.5) < 0.01, `${before} ${await size()}`);
  const keys = await page.locator('[data-a11y-switch]').evaluateAll((list) => list.map((b) => b.dataset.a11ySwitch));
  for (const key of keys) {
    const button = page.locator(`[data-a11y-switch="${key}"]`);
    await button.click();
    check(`panel: ${key} turns on`, (await button.getAttribute('aria-pressed')) === 'true' && (await page.locator(`html[data-a11y~="${key}"]`).count()) === 1);
  }
  await page.keyboard.press('Escape');
  check('panel: Escape returns to the button', await opener.evaluate((b) => b === document.activeElement));
  await page.goto(`${base}/shop/`);
  check('panel: choices stay on the next page', Math.abs((await size()) / before - 1.5) < 0.01 && (await page.locator('html[data-a11y~="links"]').count()) === 1);
  await page.locator('.a11y-guide:not([hidden])').waitFor();
  await opener.click();
  await page.locator('[data-a11y-reset]').click();
  check('panel: reset clears everything', (await size()) === before && !(await page.evaluate(() => localStorage.getItem('frish_a11y'))));
  await page.context().close();
}

/** Large text and high contrast on the main pages, where they could break the layout. */
async function look(name, path, choice, options) {
  const page = await open(options);
  await page.addInitScript((value) => localStorage.setItem('frish_a11y', value), choice);
  await page.goto(base + path);
  await page.locator('#a11y-css').waitFor({ state: 'attached' });
  await page.waitForLoadState('load');
  await audit(page, `${name}`);
  await shot(page, name.replace(/\W+/g, '-'));
  await page.context().close();
}

async function filters() {
  const page = await open();
  await page.goto(`${base}/shop/`);
  const total = async () => Number((await page.locator('[data-status]').textContent()).replace(/\D/g, ''));
  const all = await total();
  const sizes = await page.locator('[name="sizes[]"]').evaluateAll((list) => list.map((i) => i.parentElement.textContent.trim()));
  check('filters: sizes from newborn up', sizes[0].includes('NB') && sizes.indexOf('9-12 חודשים') < sizes.indexOf('2-3 שנים') && sizes.indexOf('2-3 שנים') < sizes.indexOf('S'), sizes.join());
  const settled = () => page.waitForFunction(() => !document.querySelector('[data-results][aria-busy]'));
  await page.locator('label.check', { hasText: 'ורוד' }).click();
  await page.waitForURL(/colors=/);
  await settled();
  const pink = await total();
  await page.locator('label.check', { hasText: '3-6 חודשים' }).click();
  await page.waitForURL(/sizes=/);
  await settled();
  const both = await total();
  check('filters: color and size narrow the list', all > pink && pink > both && both > 0, `${all} ${pink} ${both}`);
  await page.evaluate(() => window.scrollTo(0, 0));
  await audit(page, 'filters');
  await shot(page, 'filters');
  await page.reload();
  check('filters: the address keeps them', (await total()) === both && (await page.locator('.filters :checked').count()) === 2);
  const answer = await page.request.get(`${base}/shop/?colors[]=1&colors[]=2`, { maxRedirects: 0 });
  check('filters: work without JavaScript', answer.status() === 302 && /colors=1(,|%2C)2/.test(answer.headers().location), answer.headers().location);
  await page.context().close();
}

async function pages() {
  const admin = await open();
  await admin.goto(`${base}/wp-login.php`);
  await admin.fill('#user_login', 'admin');
  await admin.fill('#user_pass', 'admin');
  await admin.click('#wp-submit');
  const tool = async () => {
    await admin.goto(`${base}/wp-admin/tools.php?page=frish-content`);
    await admin.locator('.wrap form button').click();
    await admin.locator('.notice-success').waitFor();
  };
  const page = await open();
  await tool();
  await page.goto(`${base}/about-us/`);
  check('about: plain content', (await page.locator('main li').count()) === 3 && !(await page.locator('main').textContent()).includes('Elementor'));
  await tool();
  await page.goto(`${base}/about-us/`);
  check('tool: undo brings the page back', (await page.locator('main').textContent()).includes('Elementor about-us'));
  check('tool: undo brings the sample back', (await page.request.get(`${base}/baby-growsuit/`)).ok());
  await tool();
  check('tool: the sample is hidden', (await page.request.get(`${base}/baby-growsuit/`)).status() === 404);
  check('tool: the statement waits for approval', (await page.request.get(`${base}/accessibility-statement/`)).status() === 404);
  for (const [name, path] of [['about', '/about-us/'], ['contact', '/contact-us/'], ['blog', '/blog/'], ['post', '/sleeping-guide/'], ['missing', '/no-such-page/']]) {
    for (const [kind, viewport] of [['', { width: 1366, height: 900 }], [' phone', { width: 390, height: 844 }]]) {
      await page.setViewportSize(viewport);
      await page.goto(base + path);
      await audit(page, name + kind);
      await shot(page, name + kind.replace(' ', '-'), true);
    }
  }
  await page.goto(`${base}/blog/`);
  check('blog: lists the posts', (await page.locator('.post').count()) >= 1);
  await page.goto(`${base}/contact-us/`);
  check('contact: one form', (await page.locator('.contact-form').count()) === 1);
  let sent;
  await page.route('**/frish/v1/contact', (route) => {
    if (route.request().method() === 'POST') sent = route.request().postData();
    return route.continue();
  });
  await page.fill('#contact-name', 'ישראל');
  await page.fill('#contact-email', 'test@example.com');
  await page.fill('#contact-message', 'שלום\nשורה');
  await page.check('#contact-consent');
  await page.click('.contact-form__submit');
  await page.waitForFunction(() => !document.querySelector('.contact-form__submit').disabled);
  const status = await page.locator('.contact-form__status').textContent();
  check('contact: accepted without a phone', sent && sent.includes('שורה') && !status.includes('חובה'), status);
  await page.context().close();
  await admin.context().close();
}

const phone = { viewport: { width: 390, height: 844 } };
const jobs = {
  panel: [panel, () => look('contrast home', '/', 'contrast'), () => look('contrast shop', '/shop/', 'contrast'), () => look('large home', '/', 'text3'), () => look('large phone', '/', 'text3', phone), () => look('large shop phone', '/shop/', 'text3 space', phone), () => look('large checkout', '/my-account/', 'text3 contrast', phone)],
  filters: [filters],
  pages: [pages],
};
await Promise.all(Object.entries(jobs).filter(([name]) => only === 'all' || only === name).flatMap(([, list]) => list).map((job) => job().catch((error) => check(job.name || 'look', false, error.message.slice(0, 400)))));
await browser.close();
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
