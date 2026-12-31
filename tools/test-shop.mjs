/**
 * Listing, product, quick view, wishlist and search checks in a real browser, on a local seeded site.
 *
 * Usage: node tools/test-shop.mjs http://localhost:8080 [listing|plain|phone|product|buyNow|quick|wishlist|search|brand|extras|reviews]
 */
import { createRequire } from 'node:module';
import fs from 'node:fs';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const axe = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const [base] = process.argv.slice(2);
const browser = await chromium.launch();
const category = '/product-category/strollers/';
let failed = 0;
const check = (name, ok, more = '') => {
  if (!ok) failed += 1;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${ok || !more ? '' : `  ${more}`}`);
};
const audit = async (page, name) => {
  await page.evaluate(axe);
  const found = await page.evaluate(() => window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] }));
  check(`axe: ${name}`, !found.violations.length, JSON.stringify(found.violations.map((v) => [v.id, v.nodes.slice(0, 3).map((n) => `${n.target} ${(n.any[0] || {}).message || ''}`)])));
};
const open = async (path, width = 1300, options = {}) => {
  const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce', ...options });
  context.setDefaultTimeout(12000);
  const page = await context.newPage();
  page.errors = [];
  page.on('pageerror', (e) => page.errors.push(e.message));
  page.on('response', (r) => r.status() >= 400 && page.errors.push(`${r.status()} ${r.url()}`));
  await page.goto(path.startsWith('http') ? path : base + path);
  return page;
};
const clean = (page, name) => check(`${name}: no errors`, !page.errors.length, page.errors.join(' | '));
const wide = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
const total = async (page) => Number((await page.locator('[data-status]').textContent()).replace(/\D/g, ''));
const prices = (page) => page.locator('.grid .price').evaluateAll((all) => all.map((p) => parseFloat(((p.querySelector('ins') || p).textContent.match(/[\d,.]+/) || ['0'])[0].replace(/,/g, ''))));

/** Products of each kind, found through the store's own API. */
const finder = await open('/404-find/');
const api = async (query) => (await finder.request.get(`${base}/wp-json/wc/store/v1/products?catalog_visibility=catalog&per_page=100&${query}`)).json();
const variable = (await Promise.all([1, 2, 3].map((page) => api(`type=variable&page=${page}`)))).flat();
const simple = await api('type=simple&min_price=1000&stock_status=instock');
const two = variable.find((p) => p.is_purchasable && p.attributes.filter((a) => a.has_variations && a.terms.length > 1).length === 2 && p.variations.length > 3);
const one = variable.find((p) => p.is_purchasable && p.attributes.length === 1 && p.attributes[0].terms.length > 2);
const priceless = (await Promise.all([1, 2, 3, 4].map((page) => api(`type=simple&page=${page}`)))).flat().find((p) => !p.is_purchasable);

const plainName = (p) => p.name.replace(/&[^;]+;/g, ' ').split(/\s+/).slice(0, 4).join(' ');

async function listing() {
  const page = await open(category);
  await audit(page, 'category');
  check('category: 12 products and one h1', (await page.locator('.grid > li').count()) === 12 && (await page.locator('h1').count()) === 1);
  const all = await total(page);
  await page.locator('[name="sale"]').check();
  await page.waitForURL(/sale=1/);
  const sale = await total(page);
  check('filter: sale narrows the list', sale > 0 && sale < all, `${sale}/${all}`);
  check('filter: every product shown is on sale', (await page.locator('.grid > li').count()) === (await page.locator('.grid .badge').count()));
  await page.locator('[name="filter_product_brand[]"]').nth(2).check();
  await page.waitForURL(/filter_product_brand=/);
  check('filter: the brand narrows it more', (await total(page)) < sale);
  const shared = await open(page.url());
  check('filter: the address can be shared', (await total(shared)) === (await total(page)) && await shared.locator('[name="sale"]').isChecked());
  check('filter: a filtered page is kept out of search engines', (await shared.locator('meta[name="robots"]').getAttribute('content')).includes('noindex'));
  await page.locator('[data-clear] a').click();
  await page.waitForFunction((count) => document.querySelector('[data-status]').textContent.includes(count), String(all));
  check('filter: clearing brings everything back', !(await page.locator('[name="sale"]').isChecked()));
  await page.locator('[name="min_price"]').fill('100');
  await page.locator('[name="max_price"]').fill('300');
  await page.locator('[name="orderby"]').selectOption('price');
  await page.waitForURL(/orderby=price/);
  await page.waitForTimeout(400);
  // A product with several prices counts by its whole range, so only its cheapest price is compared.
  const list = await prices(page);
  check('filter: price range and order', list.length > 1 && list[list.length - 1] >= 100 && list.every((p, i) => p <= 300 && (!i || p >= list[i - 1])), list.join(','));
  await page.goBack();
  await page.waitForLoadState();
  check('filter: back returns to the earlier list', !page.url().includes('orderby'));

  const views = await open(category);
  await views.locator('[name="per_page"][value="18"] + *, label:has([name="per_page"][value="18"])').first().click();
  await views.waitForURL(/per_page=18/);
  await views.waitForFunction(() => document.querySelectorAll('.grid > li').length === 18);
  check('view: 18 products at a time', true);
  const columns = () => views.locator('[data-grid]').evaluate((grid) => getComputedStyle(grid).gridTemplateColumns.split(' ').length);
  const counts = [];
  for (const view of ['list', '2', '3', '4']) {
    await views.locator(`[data-view-set="${view}"]`).click();
    counts.push(await columns());
  }
  check('view: list, two, three and four in a row', counts.join() === '1,2,3,4', counts.join());
  await views.locator('[data-view-set="3"]').click();
  await views.reload();
  check('view: kept after a reload', (await columns()) === 3);
  await views.locator('[name="stock"]').check();
  await views.waitForURL(/stock=1/);
  check('filter: in stock', (await views.locator('.grid .card__action--out').count()) === 0 && (await total(views)) > 0);
  await views.evaluate(() => window.scrollTo(0, document.body.scrollHeight - 1800));
  await views.waitForFunction(() => document.querySelectorAll('.grid > li').length > 18);
  check('more: products come while scrolling', true);
  clean(views, 'view');
  const pictures = await open('/?s=סובינקס&post_type=product');
  await pictures.locator('.grid .card[data-second]').first().hover();
  await pictures.locator('.card__second.is-ready').first().waitFor();
  check('card: the second picture comes under the pointer', true);

  const more = await open(category);
  await more.locator('[data-more-link]').click();
  await more.waitForFunction(() => document.querySelectorAll('.grid > li').length > 12);
  await more.waitForTimeout(300);
  const names = await more.locator('.grid .card__link').evaluateAll((a) => a.map((x) => x.href));
  check('more: adds products without repeating', names.length === 24 && new Set(names).size === 24, String(names.length));
  clean(page, 'category');
  clean(more, 'more');
}

async function plain() {
  const page = await open(category, 1300, { javaScriptEnabled: false });
  await page.locator('[name="cats[]"]').first().check();
  await page.locator('.filters__submit').click();
  check('without JavaScript: the filter works', /cats=\d+/.test(page.url()) && (await page.locator('.grid > li').count()) > 0, page.url());
  await page.goto(two.permalink);
  check('without JavaScript: the drop-downs are shown', await page.locator('.variations select').first().isVisible());
}

async function phone() {
  const page = await open(category, 390, { hasTouch: true, isMobile: true });
  check('phone: filters start closed', !(await page.locator('.filters__form').isVisible()));
  await page.locator('[data-filters-toggle]').click();
  check('phone: filters open', await page.locator('.filters__form').isVisible());
  await audit(page, 'category on a phone');
  check('phone: no sideways scroll', (await wide(page)) <= 0);
  await page.goto(two.permalink);
  await audit(page, 'product on a phone');
  check('phone: no sideways scroll on a product', (await wide(page)) <= 0);
  clean(page, 'phone');
}

/** Choose the first option that is open in every group. */
const choose = async (scope) => {
  for (let i = 0; i < await scope.locator('[data-choices]').count(); i += 1) {
    const group = scope.locator('[data-choices]').nth(i);
    if (!(await group.locator('input:checked').count())) await group.locator('input:not(:disabled):not(.is-out) + label').first().click();
  }
};

async function product() {
  const page = await open(two.permalink);
  await audit(page, 'product with options');
  await page.locator('.single_add_to_cart_button').click();
  check('product: asks to choose first', (await page.locator('.buy-message').textContent()).includes('צריך לבחור'));
  await choose(page.locator('.summary'));
  const id = await page.locator('[name="variation_id"]').inputValue();
  check('product: a combination is found', two.variations.some((v) => String(v.id) === id), id);
  await page.locator('.quantity__button').last().click();
  await page.locator('.single_add_to_cart_button').click();
  await page.locator('.drawer .drawer__item').waitFor();
  check('product: two are in the cart', (await page.locator('[data-cart-count]').first().textContent()) === '2');
  const cart = await page.evaluate(async (url) => (await fetch(url)).json(), `${base}/wp-json/wc/store/v1/cart`);
  check('product: the right combination was added', String(cart.items[0].id) === id && cart.items[0].quantity === 2);
  await page.keyboard.press('Escape');
  await page.locator('.reset_variations').click();
  check('product: the choice can be cleared', (await page.locator('[name="variation_id"]').inputValue()) === '');
  check('product: structured data is there', (await page.locator('script[type="application/ld+json"]').allTextContents()).join('').includes('"Product"'));
  check('product: no jQuery', await page.evaluate(() => typeof window.jQuery === 'undefined'));
  clean(page, 'product');

  // Every combination the store has can be reached, and leads to itself.
  const data = await page.evaluate(() => {
    const form = document.querySelector('form.cart');
    const list = JSON.parse(form.dataset.product_variations);
    return list.filter((item) => {
      Object.entries(item.attributes).forEach(([name, value]) => { form.querySelector(`[name="${name}"]`).value = value; });
      form.querySelector('select').dispatchEvent(new Event('change', { bubbles: true }));
      return Object.values(item.attributes).every(Boolean) && form.querySelector('[name="variation_id"]').value !== String(item.variation_id);
    }).length;
  });
  check('product: every combination leads to itself', data === 0, String(data));

  const ask = await open(priceless.permalink);
  check('no price: no cart button', (await ask.locator('.single_add_to_cart_button').count()) === 0);
  check('no price: a phone link and a form that knows the product', (await ask.locator('.ask a[href^="tel:"]').count()) === 1 && (await ask.locator('#contact [name="product"]').inputValue()) === String(priceless.id));
  check('no price: kept out of search engines', (await ask.locator('meta[name="robots"]').getAttribute('content')).includes('noindex'));
  const cards = await (await ask.request.get(`${base}/wp-json/frish/v1/cards?ids=${priceless.id},${simple[0].id}`)).json();
  const live = await (await ask.request.get(`${base}/wp-json/frish/v1/search?q=${encodeURIComponent(plainName(priceless))}`)).json();
  const found = await open(`/?s=${encodeURIComponent(plainName(priceless))}&post_type=product`);
  const hidden = (await ask.locator(`.row [data-wish="${priceless.id}"]`).count()) + (await found.locator(`.grid [data-wish="${priceless.id}"]`).count());
  check('no price: not in lists, search or the wishlist', cards.ids.join() === String(simple[0].id) && !live.products.some((p) => p.url === priceless.permalink) && !hidden);
  const whole = await open('/shop/?orderby=price');
  const priced = (await Promise.all(Array.from({ length: 20 }, (x, i) => i + 1).map((n) => api(`page=${n}`)))).flat().filter((p) => p.is_purchasable || p.prices.price !== '0');
  check('no price: the shop holds only products with a price', (await total(whole)) === priced.length && (await whole.locator('.price-ask').count()) === 0, `${await total(whole)}/${priced.length}`);
  await audit(ask, 'product without a price');
  clean(ask, 'no price');

  const single = await open(simple[0].permalink);
  await audit(single, 'simple product');
  if (await single.locator('[data-zoom]').count()) {
    await single.locator('[data-zoom]').first().click();
    check('gallery: the large view opens', await single.locator('.zoom').isVisible());
    await single.keyboard.press('Escape');
    check('gallery: Escape closes it', !(await single.locator('.zoom').isVisible()));
  }
  await single.locator('.single_add_to_cart_button').click();
  await single.locator('.drawer .drawer__item').waitFor();
  check('simple: added to the cart', (await single.locator('[data-cart-count]').first().textContent()) === '1');
  clean(single, 'simple');
}

async function buyNow() {
  const page = await open(simple[0].permalink);
  await page.locator('.buy-now').click();
  await page.waitForURL(/checkout/);
  check('buy now: leads to the checkout with the product', (await page.locator('#order_review .cart_item').count()) === 1);
  await page.locator('[data-summary="2"]').click();
  await page.waitForFunction(() => document.querySelector('#order_review .quantity > span')?.textContent === '2');
  check('checkout: the quantity changes in the summary', (await page.locator('[data-cart-count]').first().textContent()) === '2');
  await page.locator('[data-summary="0"]').click();
  await page.waitForURL(/cart/);
  check('checkout: taking out the last product leads to the empty cart', await page.locator('.cart-empty').isVisible());
  clean(page, 'buy now');
  const plainPage = await open(simple[0].permalink, 1300, { javaScriptEnabled: false });
  await plainPage.locator('.buy-now').click();
  check('buy now: works without a script', plainPage.url().includes('/checkout') && (await plainPage.locator('#order_review .cart_item').count()) === 1, plainPage.url());
}

async function quick() {
  const page = await open(`/?s=${encodeURIComponent(one.name.replace(/&[^;]+;/g, ' ').split(' ').slice(0, 3).join(' '))}&post_type=product`);
  const card = page.locator(`.card:has([data-wish="${one.id}"])`);
  await card.locator('[data-quick]').click();
  const dialog = page.locator('dialog.quick');
  await dialog.waitFor();
  check('quick view: opens with the name', (await dialog.locator('h2').first().textContent()).length > 3);
  await audit(page, 'quick view');
  await choose(dialog);
  await dialog.locator('.single_add_to_cart_button').click();
  await page.locator('.drawer .drawer__item').waitFor();
  check('quick view: adds the chosen combination', (await page.locator('[data-cart-count]').first().textContent()) === '1');
  await page.keyboard.press('Escape');
  check('quick view: closed once the side cart opened', !(await dialog.isVisible()) && !(await page.locator('.drawer').isVisible()));
  clean(page, 'quick view');
}

async function wishlist() {
  const page = await open(category);
  await page.locator('[data-wish]').nth(0).click();
  await page.locator('[data-wish]').nth(1).click();
  check('wishlist: the header counts', (await page.locator('[data-wish-count]').textContent()) === '2');
  await page.goto(`${base}/wishlist/`);
  await page.locator('.grid > li').first().waitFor();
  check('wishlist: the page shows both', (await page.locator('.grid > li').count()) === 2);
  await audit(page, 'wishlist');
  await page.locator('[data-wish]').first().click();
  await page.locator('[data-wish]').first().click();
  check('wishlist: empties', (await page.locator('.grid > li').count()) === 0 && (await page.locator('[data-wishlist-status]').textContent()).includes('אין עדיין'));
  const bad = await page.request.get(`${base}/wp-json/frish/v1/cards?ids=1%20OR%201`);
  check('wishlist: refuses anything but numbers', bad.status() === 400);
  clean(page, 'wishlist');
}

async function search() {
  const page = await open(`/?s=${encodeURIComponent('עגלה')}&post_type=product&product_cat=strollers`);
  const all = await total(page);
  check('search: results and filters', all > 0 && (await page.locator('[data-filters]').count()) === 1, String(all));
  await page.locator('[name="sale"]').check();
  await page.waitForURL(/sale=1/);
  const left = await total(page);
  check('search: filtering keeps the search', left > 0 && left < all && page.url().includes('s='), `${left}/${all}`);
  check('search: the results fill the page', (await page.locator('.grid > li').first().boundingBox()).width > 220);
  await audit(page, 'search');
  const none = await open('/?s=zzzzqq&post_type=product');
  check('search: says when nothing was found', (await none.locator('.listing__empty').textContent()).includes('לא נמצאו'));
  clean(page, 'search');
}

async function brand() {
  const page = await open(category);
  const url = await page.evaluate(async (root) => (await (await fetch(`${root}/wp-json/wc/store/v1/products/brands?per_page=100`)).json()).sort((a, b) => b.count - a.count)[0].permalink, base);
  await page.goto(url);
  check('brand: products, and no brand filter', (await page.locator('.grid > li').count()) > 0 && (await page.locator('[name="filter_product_brand[]"]').count()) === 0, url);
  await audit(page, 'brand');
  clean(page, 'brand');
}

/** The product of tools/seed/extras.php. */
async function extras() {
  const page = await open('/product/test-bed/');
  const boxes = page.locator('.addons input');
  check('extras: shown with a price', (await boxes.count()) === 2 && (await page.locator('.addons__item').first().textContent()).includes('199'));
  await boxes.nth(0).check();
  await boxes.nth(1).check();
  check('extras: only one stays marked', !(await boxes.nth(0).isChecked()) && await boxes.nth(1).isChecked());
  await page.locator('.single_add_to_cart_button').click();
  await page.locator('.drawer__item').nth(1).waitFor();
  check('extras: both are in the cart', (await page.locator('.drawer__item').count()) === 2 && (await page.locator('.drawer').textContent()).includes('1,190'));
  await page.locator('.drawer__close').click();
  await audit(page, 'product with extras and reviews');
  clean(page, 'extras');
  const plainPage = await open('/product/test-bed/', 1300, { javaScriptEnabled: false });
  await plainPage.locator('.addons input').nth(0).check();
  await plainPage.locator('.single_add_to_cart_button').click();
  await plainPage.goto(`${base}/cart/`);
  check('extras: work without a script', (await plainPage.locator('.cart_item').count()) === 2);
}

async function reviews() {
  const page = await open('/product/test-bed/', 390);
  check('reviews: the average is under the name', (await page.locator('.summary__rating').textContent()).includes('2 חוות דעת'));
  await page.locator('.summary__rating').click();
  check('reviews: the link opens the list', await page.locator('.commentlist').isVisible());
  const color = (n) => page.locator('.rate label').nth(n).evaluate((e) => getComputedStyle(e).color);
  await page.locator('.rate input').nth(3).check({ force: true });
  await page.mouse.move(0, 0);
  check('reviews: four stars are filled', (await color(0)) === (await color(3)) && (await color(3)) !== (await color(4)));
  await page.locator('.rate input').nth(3).press('ArrowLeft');
  check('reviews: arrows change the stars', await page.locator('.rate input').nth(4).isChecked() || await page.locator('.rate input').nth(2).isChecked());
  check('reviews: nothing is wider than the screen', (await wide(page)) <= 0);
  await audit(page, 'reviews');
  clean(page, 'reviews');
}

const jobs = [listing, plain, phone, product, buyNow, quick, wishlist, search, brand, extras, reviews];
const only = process.argv[3];
const queue = jobs.filter((job) => !only || job.name === only);
await Promise.all([1, 2, 3, 4].map(async () => {
  while (queue.length) {
    const job = queue.shift();
    await job().catch((error) => check(job.name, false, error.message.slice(0, 400)));
  }
}));
await browser.close();
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
