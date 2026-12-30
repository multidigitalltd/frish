import addToCart from './_cart.js';

/**
 * Add a simple product to the cart without leaving the page. If anything fails, the browser
 * follows the link, which adds the product the ordinary way.
 */
document.addEventListener('click', async (event) => {
  const link = event.target.closest('[data-add]');
  // The cart page has no side cart: there the link itself adds the product and shows the cart.
  if (!link || !document.querySelector('[data-drawer]') || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  if (link.hasAttribute('aria-busy')) return;
  link.setAttribute('aria-busy', 'true');
  try {
    await addToCart(Number(link.dataset.add), 1);
    const detail = `${link.lastElementChild.textContent.replace(/^:\s*/, '')}: נוסף לסל`;
    document.dispatchEvent(new CustomEvent('frish:open-cart', { detail }));
  } catch (error) {
    window.location.href = link.href;
  }
  link.removeAttribute('aria-busy');
});
