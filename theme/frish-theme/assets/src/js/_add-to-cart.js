/**
 * Add a simple product to the cart without leaving the page. If anything fails, the browser
 * follows the link, which adds the product the ordinary way.
 */
document.addEventListener('click', async (event) => {
  const link = event.target.closest('[data-add]');
  const badge = document.querySelector('[data-cart-count]');
  if (!link || !badge || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  if (link.hasAttribute('aria-busy')) return;
  link.setAttribute('aria-busy', 'true');
  const url = badge.dataset.cartCount;
  try {
    const nonce = (await fetch(url, { credentials: 'same-origin', cache: 'no-store' })).headers.get('Nonce');
    const response = await fetch(`${url}/add-item`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', Nonce: nonce },
      body: JSON.stringify({ id: Number(link.dataset.add), quantity: 1 }),
    });
    if (!response.ok) throw new Error(String(response.status));
    const cart = await response.json();
    document.dispatchEvent(new CustomEvent('frish:cart', { detail: cart.items_count }));
    link.firstChild.textContent = 'נוסף לסל';
    say(`${link.lastElementChild.textContent.replace(/^:\s*/, '')}: נוסף לסל`);
    setTimeout(() => { link.firstChild.textContent = 'הוספה לסל'; }, 3000);
  } catch (error) {
    window.location.href = link.href;
  }
  link.removeAttribute('aria-busy');
});

let status;
function say(text) {
  if (!status) {
    status = document.createElement('p');
    status.className = 'screen-reader-text';
    status.setAttribute('role', 'status');
    document.body.append(status);
  }
  setTimeout(() => { status.textContent = text; }, 100);
}
