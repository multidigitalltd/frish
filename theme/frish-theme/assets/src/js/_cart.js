/**
 * Add a product or a combination to the cart. Throws a CartError with the store's own words when
 * the store refuses, such as when there are not enough in stock.
 */
export default async function addToCart(id, quantity) {
  const badge = document.querySelector('[data-cart-count]');
  const url = badge.dataset.cartCount;
  const nonce = (await fetch(url, { credentials: 'same-origin', cache: 'no-store' })).headers.get('Nonce');
  const response = await fetch(`${url}/add-item`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Nonce: nonce },
    body: JSON.stringify({ id, quantity }),
  });
  const cart = await response.json();
  if (!response.ok) {
    const error = new Error(new DOMParser().parseFromString(cart.message || '', 'text/html').body.textContent);
    if (response.status === 400 && cart.message) error.name = 'CartError';
    throw error;
  }
  document.dispatchEvent(new CustomEvent('frish:cart', { detail: cart.items_count }));
  return { url: badge.closest('a').href };
}
