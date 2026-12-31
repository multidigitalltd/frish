/**
 * Side cart, cart, checkout and account checks in a real browser, on a local seeded site. Places
 * a real order with every shipping method, so never run it against the live store.
 * Run tools/seed/store.php first: it sets up delivery, payment, a coupon and a customer.
 *
 * Usage: node tools/test-store.mjs http://localhost:8080 [drawer|cart|delivery|free|pickup|furniture|account] [screenshots folder]
 */
import { createRequire } from 'node:module';
import fs from 'node:fs';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const axe = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const [base, only, shots] = process.argv.slice(2);
if (!/^http:\/\/(localhost|127\.0\.0\.1)[:/]/.test(`${base}/`)) throw new Error('Local sites only.');
const browser = await chromium.launch();
let failed = 0;
const check = (name, ok, more = '') => {
  if (!ok) failed += 1;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok || !more ? '' : `  ${more}`}`);
};
const settle = (page) => page.waitForFunction(() => !document.querySelector('.blockUI, [aria-busy="true"]'));
/** What every page has to pass: accessibility, no sideways scroll, no English words left. */
const audit = async (page, name) => {
  await page.evaluate(axe);
  const found = await page.evaluate(() => window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] }));
  check(`axe: ${name}`, !found.violations.length, JSON.stringify(found.violations.map((v) => [v.id, v.nodes.slice(0, 3).map((n) => `${n.target} ${(n.any[0] || {}).message || ''}`)])));
  const english = await page.evaluate(() => {
    const words = [];
    const walk = document.createTreeWalker(document.querySelector('.content') || document.body, NodeFilter.SHOW_TEXT);
    while (walk.nextNode()) {
      const { parentElement: parent } = walk.currentNode;
      if (!parent.closest('script, style, noscript, .drawer__name, .product-name, bdi, [lang="en"]') && parent.checkVisibility() && /[A-Za-z]{3,}/.test(walk.currentNode.textContent.replace(/\S+@\S+|test10|kone/g, ''))) words.push(walk.currentNode.textContent.trim());
    }
    return words;
  });
  check(`Hebrew: ${name}`, !english.length, english.slice(0, 8).join(' | '));
  if (shots) await page.screenshot({ path: `${shots}/${name.replace(/ /g, '-')}.png`, fullPage: true });
  const size = page.viewportSize();
  await page.setViewportSize({ width: 390, height: 844 });
  check(`phone: ${name} does not scroll sideways`, await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth));
  if (shots) await page.screenshot({ path: `${shots}/${name.replace(/ /g, '-')}-phone.png`, fullPage: true });
  await page.setViewportSize(size);
};
const open = async (path) => {
  const context = await browser.newContext({ viewport: { width: 1300, height: 900 }, reducedMotion: 'reduce' });
  context.setDefaultTimeout(15000);
  const page = await context.newPage();
  page.errors = [];
  page.on('pageerror', (e) => page.errors.push(e.message));
  page.on('response', (r) => r.status() >= 400 && page.errors.push(`${r.status()} ${r.url()}`));
  await page.goto(base + path);
  return page;
};
const clean = (page, name) => check(`${name}: no errors`, !page.errors.length, page.errors.join(' | '));

const finder = await open('/404-find/');
const api = async (query) => (await finder.request.get(`${base}/wp-json/wc/store/v1/products?per_page=100&type=simple&stock_status=instock&${query}`)).json();
const categories = (await Promise.all([1, 2, 3].map(async (n) => (await finder.request.get(`${base}/wp-json/wc/store/v1/products/categories?per_page=100&page=${n}`)).json()))).flat();
const furniture = categories.find((c) => decodeURIComponent(c.slug) === 'ריהוט');
const bed = (await api(`category=${furniture.id}&min_price=60000`)).find((p) => p.is_purchasable);
const isFurniture = new Set((await Promise.all([1, 2, 3, 4].map((n) => api(`category=${furniture.id}&page=${n}`)))).flat().map((p) => p.id));
const pick = async (query, fits) => (await api(query)).find((p) => p.is_purchasable && !isFurniture.has(p.id) && !p.sold_individually && fits(Number(p.prices.price)));
const cheap = await pick('min_price=5000&max_price=10000', (price) => price >= 5000);
const dear = await pick('min_price=40000&max_price=90000', (price) => price >= 40000);

const add = (page, product) => page.goto(`${base}/cart/?add-to-cart=${product.id}`);
const money = (text) => Number(text.replace(/[^\d.]/g, ''));

async function drawer() {
  const page = await open(new URL(cheap.permalink).pathname);
  await page.locator('.single_add_to_cart_button').click();
  const box = page.locator('.drawer');
  await box.locator('.drawer__item').waitFor();
  check('side cart: opens after adding and says so', (await box.locator('[data-drawer-message]').textContent()).includes('נוסף לסל'));
  check('side cart: shows what is left for free shipping', (await box.locator('.free').textContent()).includes('עוד'));
  const left = money(await box.locator('.free .amount').textContent());
  check('side cart: the sum left is right', Math.abs(left - (349 - cheap.prices.price / 100)) < 0.01, String(left));
  await box.locator('[data-step="1"]').click();
  await box.locator('[data-step="1"]').click();
  await settle(page);
  check('side cart: quick presses add up', (await box.locator('[data-count]').textContent()) === '3' && (await page.locator('[data-cart-count]').first().textContent()) === '3');
  check('side cart: the focus stays on the button', await page.evaluate(() => document.activeElement.dataset.step === '1'));
  await audit(page, 'side cart');
  await box.locator('[data-remove]').click();
  await box.locator('.drawer__empty').waitFor();
  check('side cart: empties, and the count goes', await page.locator('[data-cart-count]').first().isHidden());
  await page.keyboard.press('Escape');
  check('side cart: Escape closes it', !(await box.isVisible()));
  await page.goto(`${base}/shop/`);
  await page.locator('[data-add]').first().click();
  await box.locator('.drawer__item').waitFor();
  check('side cart: opens from a card', (await box.locator('.drawer__item').count()) === 1);
  await page.reload();
  await page.locator('[data-open-cart]').first().click();
  await box.locator('.drawer__item').waitFor();
  check('side cart: opens from the header with what is inside', true);
  const refused = await page.evaluate(async (url) => (await fetch(url, { method: 'POST', body: new URLSearchParams({ key: 'x', quantity: 0, token: 'bad' }) })).json(), await box.getAttribute('data-drawer'));
  check('side cart: refuses a change without a valid token', refused.message !== '' && refused.count === 1);
  clean(page, 'side cart');
}

async function cart() {
  const page = await open('/cart/');
  await audit(page, 'empty cart');
  await add(page, cheap);
  await page.goto(`${base}/cart/`);
  await page.locator('.quantity__button').last().click();
  await page.waitForFunction((sum) => document.querySelector('.cart-subtotal .amount').textContent.replace(/[^\d.]/g, '') === sum, (2 * cheap.prices.price / 100).toFixed(2));
  await settle(page);
  check('cart: updates by itself when the quantity changes', (await page.locator('.quantity__button').count()) === 2);
  await page.locator('#coupon_code').fill('test10');
  await page.locator('[name="apply_coupon"]').click();
  await page.locator('.cart-discount').waitFor();
  await settle(page);
  check('cart: a coupon works', money(await page.locator('.cart-discount .amount').textContent()) === Math.round(2 * cheap.prices.price * 0.1) / 100);
  await audit(page, 'cart');
  clean(page, 'cart');
}

const person = async (page, address) => {
  await page.locator('#billing_first_name').fill('ישראל');
  await page.locator('#billing_last_name').fill('ישראלי');
  await page.locator('#billing_phone').fill('0501234567');
  await page.locator('#billing_email').fill(`buyer${Date.now()}@example.com`);
  if (address) {
    await page.locator('#billing_city').fill('בני ברק');
    await page.locator('#billing_address_1').fill('רבי עקיבא 65');
    await page.locator('#billing_address_2').fill('דירה 3, קומה 2');
  }
};
const order = async (name, product, method, sum, address = true) => {
  const page = await open('/');
  await add(page, product);
  await page.goto(`${base}/checkout/`);
  await settle(page);
  const choice = page.locator(`input[name^="shipping_method"][value^="${method}"]`);
  if (method === 'free_shipping') check(`${name}: chosen by itself`, await choice.isChecked());
  if (await choice.count() && (await choice.getAttribute('type')) === 'radio') await choice.check();
  await settle(page);
  check(`${name}: the address is ${address ? 'asked' : 'not asked'}`, (await page.locator('#billing_address_1').isVisible()) === address);
  check(`${name}: the country is not asked`, !(await page.locator('#billing_country_field').isVisible()));
  await page.locator('#place_order').click();
  await page.locator('.woocommerce-error').waitFor();
  check(`${name}: an empty form is refused with a reason`, (await page.locator('.woocommerce-error li').count()) > 2);
  await settle(page);
  if (method === 'flat_rate') await audit(page, 'checkout with errors');
  check(`${name}: the reasons name the fields plainly`, !(await page.locator('.woocommerce-error').textContent()).includes('חיוב'));
  await person(page, address);
  await settle(page);
  if (method !== 'flat_rate') await audit(page, `checkout ${name}`);
  await page.locator('#place_order').click();
  await page.waitForURL(/order-received/);
  const total = money(await page.locator('.woocommerce-order-overview__total .amount').textContent());
  check(`${name}: the order is placed with the right sum`, total === product.prices.price / 100 + sum, String(total));
  check(`${name}: the cart is empty afterwards`, await page.locator('[data-cart-count]').first().isHidden());
  if (method === 'flat_rate') await audit(page, 'thank you');
  clean(page, name);
};
const delivery = () => order('delivery', cheap, 'flat_rate', 35);
const free = () => order('free delivery', dear, 'free_shipping', 0);
const pickup = () => order('pickup', cheap, 'local_pickup', 0, false);

async function furnitureOrder() {
  const page = await open('/');
  await add(page, bed);
  await page.goto(`${base}/checkout/`);
  await settle(page);
  check('furniture: no free shipping, delivery and pickup stay', (await page.locator('input[value^="free_shipping"]').count()) === 0 && (await page.locator('input[value^="flat_rate"]').count()) === 1 && (await page.locator('input[value^="local_pickup"]').count()) === 1);
  await add(page, dear);
  await page.goto(`${base}/cart/`);
  check('furniture: also in a mixed cart, and the bar explains it', (await page.locator('input[value^="free_shipping"]').count()) === 0 && (await page.locator('.free').textContent()).includes('לא חל'));
}

async function account() {
  const page = await open('/my-account/');
  await audit(page, 'sign in');
  await page.locator('#username').fill('kone');
  await page.locator('#password').fill('wrong');
  await page.locator('[name="login"]').click();
  await page.locator('.woocommerce-error').waitFor();
  await page.locator('#username').fill('kone');
  await page.locator('#password').fill('Kone-1234!x');
  await page.locator('[name="login"]').click();
  await page.locator('.woocommerce-MyAccount-navigation').waitFor();
  check('account: signs in after a wrong password', true);
  await audit(page, 'account');
  for (const [path, name] of [['orders', 'orders'], ['edit-address/billing', 'edit address'], ['edit-account', 'edit account']]) {
    await page.goto(`${base}/my-account/${path}/`);
    await audit(page, name);
  }
  await page.goto(`${base}/my-account/edit-address/billing/`);
  await person(page, true);
  await page.locator('[name="save_address"]').click();
  await page.locator('.woocommerce-message').waitFor();
  check('account: the address is saved', true);
  clean(page, 'account');
  const lost = await open('/my-account/lost-password/');
  await audit(lost, 'lost password');
  const fresh = await open('/my-account/');
  await fresh.locator('#reg_email').fill(`new${Date.now()}@example.com`);
  await fresh.locator('[name="register"]').click();
  await fresh.locator('.woocommerce-MyAccount-navigation').waitFor();
  check('account: a new customer signs up', true);
}

const jobs = { drawer, cart, delivery, free, pickup, furniture: furnitureOrder, account };
const queue = Object.keys(jobs).filter((name) => !only || only === 'all' || name === only);
await Promise.all([1, 2, 3, 4].map(async () => {
  while (queue.length) {
    const name = queue.shift();
    await jobs[name]().catch((error) => check(name, false, error.message.slice(0, 500)));
  }
}));
await browser.close();
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
