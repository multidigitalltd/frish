import withJQuery from './_jquery.js';
import quantity from './_quantity.js';

/** Additions to WooCommerce's cart and checkout pages. Its own scripts do the rest. */
const steppers = () => document.querySelectorAll('.woocommerce-cart-form .product-quantity').forEach((cell) => {
  if (!cell.querySelector('.quantity__button')) quantity(cell);
});
steppers();

// The cart is updated by itself a moment after a quantity changes.
let timer;
document.addEventListener('change', (event) => {
  if (!event.target.matches('.woocommerce-cart-form input.qty')) return;
  clearTimeout(timer);
  timer = setTimeout(() => {
    const button = document.querySelector('.woocommerce-cart-form [name="update_cart"]');
    if (!button) return;
    button.disabled = false;
    button.click();
  }, 600);
});

/** An order that is collected from the store needs no address. */
const pickup = () => {
  const form = document.querySelector('form.checkout');
  if (!form) return;
  const chosen = [...form.querySelectorAll('input[name^="shipping_method"]')].filter((input) => input.type === 'hidden' || input.checked);
  form.classList.toggle('is-pickup', chosen.length > 0 && chosen.every((input) => /^(local_pickup|pickup_location)\b/.test(input.value)));
};
document.addEventListener('change', (event) => event.target.matches('input[name^="shipping_method"]') && pickup());
pickup();

/** Quantities in the order summary of the checkout. */
document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-summary]');
  if (!button) return;
  const data = document.querySelector('[data-summary-url]');
  const table = button.closest('table');
  if (table.hasAttribute('aria-busy')) return;
  table.setAttribute('aria-busy', 'true');
  const body = new URLSearchParams({ key: button.closest('[data-key]').dataset.key, quantity: button.dataset.summary, token: data.dataset.token });
  try {
    const answer = await (await fetch(data.dataset.summaryUrl, { method: 'POST', credentials: 'same-origin', body })).json();
    if (!answer.count) {
      window.location.reload();
      return;
    }
    document.dispatchEvent(new CustomEvent('frish:cart', { detail: answer.count }));
    withJQuery(($) => $(document.body).trigger('update_checkout'));
  } catch (error) {
    window.location.reload();
  }
  table.removeAttribute('aria-busy');
});

withJQuery(($) => $(document.body).on('updated_wc_div', steppers).on('updated_checkout', pickup));
