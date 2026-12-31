/** Tabs of the product page. A link to something inside a closed tab opens it. */
export default function tabs() {
  const root = document.querySelector('[data-tabs]');
  if (!root) return;
  const buttons = [...root.querySelectorAll('[role="tab"]')];
  const panel = (button) => document.getElementById(button.getAttribute('aria-controls'));
  const open = (chosen) => buttons.forEach((button) => {
    const on = button === chosen;
    button.setAttribute('aria-selected', String(on));
    button.tabIndex = on ? 0 : -1;
    panel(button).classList.toggle('is-open', on);
  });
  buttons.forEach((button, index) => {
    button.addEventListener('click', () => open(button));
    button.addEventListener('keydown', (event) => {
      // Arrows follow the direction of reading: right to left.
      const step = { ArrowLeft: 1, ArrowRight: -1 }[event.key];
      if (!step) return;
      event.preventDefault();
      const next = buttons[(index + step + buttons.length) % buttons.length];
      open(next);
      next.focus();
    });
  });
  const follow = () => {
    const target = window.location.hash.length > 1 && document.getElementById(decodeURIComponent(window.location.hash.slice(1)));
    const owner = target && buttons.find((button) => panel(button).contains(target));
    if (!owner) return;
    open(owner);
    target.scrollIntoView();
  };
  window.addEventListener('hashchange', follow);
  document.addEventListener('click', (event) => event.target.closest('a[href^="#"]') && setTimeout(follow));
  follow();
}
