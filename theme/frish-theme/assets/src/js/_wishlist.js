import { all, keep } from './_wishlist-store.js';

/** Hearts on the products, and their number in the header. */
const badge = document.querySelector('[data-wish-count]');

function show() {
  const ids = all();
  document.querySelectorAll('[data-wish]').forEach((button) => {
    button.hidden = false;
    button.setAttribute('aria-pressed', String(ids.includes(Number(button.dataset.wish))));
  });
  if (badge) {
    badge.textContent = ids.length;
    badge.hidden = !ids.length;
  }
}

document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-wish]');
  if (!button) return;
  const id = Number(button.dataset.wish);
  const ids = all();
  keep(ids.includes(id) ? ids.filter((other) => other !== id) : [id, ...ids]);
});
document.addEventListener('frish:wish', show);
// Another tab changed the list.
window.addEventListener('storage', show);
// Cards that arrive later: "more products", filters and the quick view.
new MutationObserver((changes) => {
  if (changes.some((change) => [...change.addedNodes].some((node) => node.nodeType === 1 && (node.matches('[data-wish]') || node.querySelector('[data-wish]'))))) show();
}).observe(document.getElementById('main'), { childList: true, subtree: true });
show();
