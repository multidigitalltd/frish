import addToCart from './_cart.js';

/**
 * Add a simple product to the cart without leaving the page. If anything fails, the browser
 * follows the link, which adds the product the ordinary way.
 */
document.addEventListener('click', async (event) => {
  const link = event.target.closest('[data-add]');
  if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  if (link.hasAttribute('aria-busy')) return;
  link.setAttribute('aria-busy', 'true');
  try {
    await addToCart(Number(link.dataset.add), 1);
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
