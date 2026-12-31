import addToCart from './_cart.js';
import quantity from './_quantity.js';

/**
 * The buying form of a product: size and color buttons, the chosen combination, and adding to
 * the cart without leaving the page, or on the way to the checkout. If the request fails, the form is sent the ordinary way.
 *
 * @param {HTMLElement} root   Element around the form, the price and the SKU.
 * @param {Function}    onPick Called with the chosen combination, or null when there is none.
 */
export default function buyForm(root, onPick = () => {}) {
  const form = root.querySelector('form.cart');
  if (!form) return;
  const submit = form.querySelector('.single_add_to_cart_button');
  const now = form.querySelector('[data-buy-now]');
  const idField = form.querySelector('[name="variation_id"]');
  const selects = [...form.querySelectorAll('select[name^="attribute_"]')];
  const list = JSON.parse(form.dataset.product_variations || '[]') || [];
  const message = document.createElement('p');
  message.className = 'buy-message';
  message.setAttribute('role', 'status');
  form.append(message);
  quantity(form);
  const extras = [...form.querySelectorAll('[name="frish_addons[]"]')];
  if (form.querySelector('.addons[data-one]')) {
    extras.forEach((extra) => extra.addEventListener('change', () => {
      extras.forEach((other) => { other.checked = extra.checked && other === extra; });
    }));
  }

  let picked = null;
  const fits = (item, skip) => selects.every((select) => {
    const value = item.attributes[select.name];
    return select === skip || !select.value || !value || value === select.value;
  });
  const radios = (select) => [...select.parentElement.querySelectorAll('[data-choices] input')];

  const update = () => {
    selects.forEach((select) => {
      const open = list.filter((item) => fits(item, select));
      radios(select).forEach((radio) => {
        const matches = open.filter((item) => !item.attributes[select.name] || item.attributes[select.name] === radio.value);
        radio.checked = radio.value === select.value;
        radio.disabled = !matches.length;
        radio.classList.toggle('is-out', matches.length > 0 && matches.every((item) => !item.is_in_stock));
      });
    });
    picked = selects.every((select) => select.value) ? list.find((item) => fits(item)) || null : null;
    idField.value = picked ? picked.variation_id : '';
    const holder = form.querySelector('.single_variation');
    holder.innerHTML = picked ? `${picked.price_html}${picked.availability_html}${picked.variation_description}` : ''; // Markup of this site's own server.
    const field = form.querySelector('input.qty');
    if (field && picked) {
      field.min = picked.min_qty;
      field.max = picked.max_qty;
    }
    submit.disabled = Boolean(picked && !(picked.is_in_stock && picked.is_purchasable));
    if (now) now.disabled = submit.disabled;
    const sku = root.querySelector('.sku');
    if (sku) {
      sku.dataset.own = sku.dataset.own === undefined ? sku.textContent : sku.dataset.own;
      sku.textContent = (picked && picked.sku) || sku.dataset.own;
      sku.parentElement.hidden = !sku.textContent;
    }
    const reset = form.querySelector('.reset_variations');
    if (reset) reset.hidden = !selects.some((select) => select.value && radios(select).length > 1);
    message.textContent = '';
    onPick(picked);
  };

  if (selects.length) {
    selects.forEach((select) => {
      const options = radios(select);
      if (options.length === 1) select.value = options[0].value;
      options.forEach((radio) => radio.addEventListener('change', () => {
        select.value = radio.value;
        update();
      }));
      select.addEventListener('change', update);
    });
    const reset = form.querySelector('.reset_variations');
    if (reset) {
      reset.addEventListener('click', (event) => {
        event.preventDefault();
        selects.forEach((select) => { if (radios(select).length > 1) select.value = ''; });
        update();
        radios(selects[0])[0].focus();
      });
    }
    update();
  } else if (!submit || form.classList.contains('grouped_form') || submit.name !== 'add-to-cart') {
    return;
  }

  form.addEventListener('submit', async (event) => {
    if (selects.length && !picked) {
      event.preventDefault();
      const missing = selects.find((select) => !select.value) || selects[0];
      const name = missing.parentElement.querySelector('[data-choices]');
      message.textContent = `צריך לבחור ${name ? name.getAttribute('aria-label') : ''}`;
      const first = radios(missing).find((radio) => !radio.disabled);
      if (first) first.focus();
      return;
    }
    // A combination that fits any value has to be sent with the values, as the form does.
    if (picked && Object.values(picked.attributes).some((value) => !value)) return;
    event.preventDefault();
    const button = event.submitter === now && now ? now : submit;
    if (button.hasAttribute('aria-busy')) return;
    button.setAttribute('aria-busy', 'true');
    const count = form.querySelector('input.qty');
    try {
      await addToCart(picked ? picked.variation_id : Number(submit.value), count ? Number(count.value) || 1 : 1, extras.filter((extra) => extra.checked).map((extra) => Number(extra.value)));
      if (button === now) {
        window.location.assign(now.dataset.buyNow);
        return;
      }
      extras.forEach((extra) => { extra.checked = false; });
      message.textContent = '';
      document.dispatchEvent(new CustomEvent('frish:open-cart', { detail: 'המוצר נוסף לסל' }));
    } catch (error) {
      if (error.message && error.name === 'CartError') {
        message.textContent = error.message;
      } else {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'add-to-cart';
        hidden.value = form.dataset.product_id || submit.value;
        form.append(hidden);
        if (button === now) form.action = now.formAction;
        form.submit();
      }
    }
    button.removeAttribute('aria-busy');
  });
}
