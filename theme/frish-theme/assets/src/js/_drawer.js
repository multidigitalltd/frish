/** Side cart: opens from the header and after a product is added. Without it the links work as usual. */
const drawer = document.querySelector('[data-drawer]');

if (drawer) {
  const content = drawer.querySelector('[data-drawer-content]');
  const line = drawer.querySelector('[data-drawer-message]');

  function draw(answer) {
    // The content is replaced, so the focus returns to the same button, or to the title.
    const focus = document.activeElement;
    const inside = content.contains(focus);
    const item = inside && focus.closest('[data-key]');
    const same = item && focus.dataset.step ? `[data-key="${item.dataset.key}"] [data-step="${focus.dataset.step}"]` : '';
    content.innerHTML = answer.html; // Markup of this site's own server.
    if (answer.message) line.textContent = answer.message;
    if (inside) {
      const next = same && content.querySelector(same);
      (next && !next.disabled ? next : drawer.querySelector('.drawer__title')).focus();
    }
    document.dispatchEvent(new CustomEvent('frish:cart', { detail: answer.count }));
  }

  /** Requests run one after the other, so quick presses add up. */
  let queue = Promise.resolve();
  const send = (fields = {}) => {
    const run = async () => {
      drawer.setAttribute('aria-busy', 'true');
      try {
        const response = await fetch(drawer.dataset.drawer, { method: 'POST', body: new URLSearchParams(fields), credentials: 'same-origin' });
        draw(await response.json());
      } catch (error) {
        line.textContent = drawer.dataset.failed;
      }
      drawer.removeAttribute('aria-busy');
    };
    queue = queue.then(run, run);
  };

  const open = (message = '') => {
    line.textContent = message;
    // The quick view is a window too, and has done its part.
    document.querySelectorAll('dialog[open]').forEach((dialog) => dialog !== drawer && dialog.close());
    if (!drawer.open) drawer.showModal();
    send();
  };

  document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-open-cart]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    open();
  });
  document.addEventListener('frish:open-cart', (event) => open(event.detail));

  drawer.addEventListener('click', ({ target }) => {
    // The dialog itself is pressed only outside its content.
    if (target === drawer || target.closest('[data-drawer-close]')) {
      drawer.close();
      return;
    }
    const step = target.closest('[data-step]');
    if (!step && !target.closest('[data-remove]')) return;
    const item = target.closest('[data-key]');
    let quantity = 0;
    if (step) {
      const count = item.querySelector('[data-count]');
      quantity = Math.max(0, Number(count.textContent) + Number(step.dataset.step));
      count.textContent = quantity;
    }
    line.textContent = '';
    send({ key: item.dataset.key, quantity, token: content.querySelector('[data-token]').dataset.token });
  });
}
