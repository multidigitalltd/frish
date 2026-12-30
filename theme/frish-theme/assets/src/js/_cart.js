/**
 * Add a product or a combination to the cart. Throws a CartError with the store's own words when
 * the store refuses, such as when there are not enough in stock. Extras are added after it.
 */
export default async function addToCart(id, quantity, extras = []) {
  const badge = document.querySelector('[data-cart-count]');
  const url = badge.dataset.cartCount;
  let nonce = (await fetch(url, { credentials: 'same-origin', cache: 'no-store' })).headers.get('Nonce');
  const add = async (item) => {
    const response = await fetch(`${url}/add-item`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', Nonce: nonce },
      body: JSON.stringify(item),
    });
    const cart = await response.json();
    if (!response.ok) {
      const error = new Error(new DOMParser().parseFromString(cart.message || '', 'text/html').body.textContent);
      if (response.status === 400 && cart.message) error.name = 'CartError';
      throw error;
    }
    nonce = response.headers.get('Nonce') || nonce;
    document.dispatchEvent(new CustomEvent('frish:cart', { detail: cart.items_count }));
  };
  await add({ id, quantity });
  for (const extra of extras) {
    try {
      await add({ id: extra, quantity: 1 });
    } catch (error) {
      // The product itself is in the cart, so it must not be added again.
      error.name = 'CartError';
      error.message = `המוצר נוסף לסל, אבל התוספת לא נוספה. ${error.message}`;
      throw error;
    }
  }
}
