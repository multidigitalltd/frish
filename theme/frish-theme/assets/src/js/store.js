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

withJQuery(($) => $(document.body).on('updated_wc_div', steppers).on('updated_checkout', pickup));
