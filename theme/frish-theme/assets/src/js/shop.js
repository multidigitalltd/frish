import carousels from './_carousel.js';
import * as wishlist from './_wishlist-store.js';

carousels();

/**
 * Catalog: filters, views and the next products without reloading. Every state has its own address,
 * and each step falls back to a normal page load when the request fails.
 */
const listing = document.querySelector('[data-listing]');
const form = listing && listing.querySelector('[data-filters]');

if (form) {
  const results = listing.querySelector('[data-results]');
  const parts = ['[data-status]', '[data-clear]', '[data-results]'];
  let request;
  let batches = 0;

  const price = ['min', 'max'].map((edge) => form.querySelector(`[name="${edge}_price"]`));
  const [low, high] = price;
  const usual = listing.querySelector('[name="per_page"][data-default]');

  /** Whether a field is at its default, so the address does not need it. */
  const untouched = (key, value) => (key === 'per_page' && value === usual.value)
    || (key === 'min_price' && value === low.min) || (key === 'max_price' && value === high.max);

  const drawPrice = () => {
    if (!low) return;
    const share = (field) => `${(100 * (field.value - field.min)) / (field.max - field.min)}%`;
    low.parentElement.style.cssText = `--from:${share(low)};--to:${share(high)}`;
    form.querySelector('[data-low]').textContent = Number(low.value).toLocaleString('he-IL');
    form.querySelector('[data-high]').textContent = Number(high.value).toLocaleString('he-IL');
  };
  price.filter(Boolean).forEach((field) => field.addEventListener('input', () => {
    if (Number(low.value) > Number(high.value)) field.value = field === low ? high.value : low.value;
    drawPrice();
  }));

  /** The short address of the chosen filters. */
  const address = () => {
    const values = new Map();
    new FormData(form).forEach((value, key) => {
      if (value === '' || untouched(key, value)) return;
      const name = key.replace('[]', '');
      values.set(name, values.has(name) ? `${values.get(name)},${value}` : value);
    });
    const url = new URL(form.action);
    values.forEach((value, name) => url.searchParams.set(name, value));
    return url.href.replace(/%2C/g, ',');
  };

  const load = async (url) => {
    if (request) request.abort();
    request = new AbortController();
    const response = await fetch(url, { signal: request.signal });
    if (!response.ok) throw new Error(response.status);
    return new DOMParser().parseFromString(await response.text(), 'text/html');
  };

  const show = async (url, push) => {
    results.setAttribute('aria-busy', 'true');
    try {
      const page = await load(url);
      parts.forEach((part) => listing.querySelector(part).replaceChildren(...page.querySelector(`[data-listing] ${part}`).childNodes));
      batches = 0;
      watch();
      if (push) window.history.pushState({ frish: true }, '', url);
      results.removeAttribute('aria-busy');
      return page;
    } catch (error) {
      if (error.name !== 'AbortError') window.location.assign(url);
      return null;
    }
  };

  /** Add the next page to the list. Returns its first link. */
  const loadMore = async (more) => {
    if (more.getAttribute('aria-disabled') === 'true') return null;
    more.setAttribute('aria-disabled', 'true');
    more.textContent = 'טוען…';
    try {
      const page = await load(more.href);
      const cards = [...page.querySelectorAll('[data-grid] > li')];
      results.querySelector('[data-grid]').append(...cards);
      results.querySelector('[data-more]').replaceWith(page.querySelector('[data-more]'));
      watch();
      return cards[0] && cards[0].querySelector('.card__link');
    } catch (error) {
      if (error.name !== 'AbortError') window.location.assign(more.href);
      return null;
    }
  };

  // The next products come while scrolling. After a few times a press is needed, so that the
  // bottom of the page stays within reach.
  const seen = new IntersectionObserver((entries) => entries.forEach((entry) => {
    if (!entry.isIntersecting || batches > 3) return;
    batches += 1;
    seen.unobserve(entry.target);
    loadMore(entry.target);
  }), { rootMargin: '300px' });
  function watch() {
    seen.disconnect();
    const more = results.querySelector('[data-more-link]');
    if (more && window.scrollY > 0) seen.observe(more);
  }
  window.addEventListener('scroll', watch, { once: true, passive: true });

  let timer;
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(timer);
    show(address(), true);
  });
  // "change" also comes from the order list, which belongs to the form but sits outside it.
  listing.addEventListener('change', (event) => {
    // The price waits for its own button, as the keyboard moves it one step at a time.
    if (event.target.form !== form || event.target.type === 'range') return;
    clearTimeout(timer);
    timer = setTimeout(() => show(address(), true), 250);
  });

  listing.addEventListener('click', async (event) => {
    const clear = event.target.closest('[data-clear] a');
    if (clear) {
      event.preventDefault();
      form.querySelectorAll('input[type="checkbox"]').forEach((box) => { box.checked = false; });
      price.filter(Boolean).forEach((field) => { field.value = field === low ? field.min : field.max; });
      drawPrice();
      usual.checked = true;
      listing.querySelector('[name="orderby"]').value = '';
      await show(clear.href, true);
      listing.querySelector('[name="orderby"]').focus();
      return;
    }

    const more = event.target.closest('[data-more-link]');
    if (!more) return;
    event.preventDefault();
    batches = 0;
    const first = await loadMore(more);
    if (first) first.focus({ preventScroll: true });
  });

  /** How the products are arranged. The choice is kept in this browser. */
  const views = [...listing.querySelectorAll('[data-view-set]')];
  const root = document.documentElement;
  const markView = () => views.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.viewSet === (root.dataset.view || '4'))));
  views.forEach((button) => button.addEventListener('click', () => {
    root.dataset.view = button.dataset.viewSet;
    try {
      localStorage.setItem('frish_view', button.dataset.viewSet);
    } catch (error) {
      // Storage is blocked: the choice lasts until the page is left.
    }
    markView();
  }));
  markView();

  // Back and forward restore the filters from the page itself.
  window.addEventListener('popstate', () => window.location.reload());

  const toggle = listing.querySelector('[data-filters-toggle]');
  if (toggle) toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true')));
}

/** The wishlist page: cards of the products kept in this browser. */
const page = document.querySelector('[data-wishlist]');

if (page) {
  const grid = page.querySelector('[data-wishlist-grid]');
  const status = page.querySelector('[data-wishlist-status]');
  const none = page.querySelector('[data-wishlist-none]');
  const tell = () => {
    none.hidden = grid.children.length > 0;
    status.textContent = grid.children.length ? '' : status.dataset.empty;
  };
  const ids = wishlist.all();
  if (ids.length) {
    fetch(`${page.dataset.wishlist}?ids=${ids.join(',')}`)
      .then((response) => (response.ok ? response.json() : Promise.reject(response.status)))
      .then((data) => {
        grid.innerHTML = data.html; // Cards of this site's own server.
        wishlist.keep(data.ids); // Products that were removed from the shop leave the list.
        tell();
      })
      .catch(() => { status.textContent = status.dataset.error; });
  } else {
    tell();
  }
  document.addEventListener('frish:wish', () => {
    const left = wishlist.all();
    [...grid.children].forEach((item) => {
      if (!left.includes(Number(item.querySelector('[data-wish]').dataset.wish))) item.remove();
    });
    tell();
  });
}
