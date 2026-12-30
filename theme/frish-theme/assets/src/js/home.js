import carousels from './_carousel.js';

carousels();

/** Countdown of the offers. One that ends while the page is open, or in a cached page, is removed. */
const clocks = [...document.querySelectorAll('[data-until]')];
const steps = [['days', 86400, Infinity], ['hours', 3600, 24], ['minutes', 60, 60], ['seconds', 1, 60]];

function tick() {
  clocks.forEach((clock) => {
    const left = Number(clock.dataset.until) - Math.floor(Date.now() / 1000);
    if (left <= 0) {
      const list = clock.closest('.offers');
      clocks.splice(clocks.indexOf(clock), 1);
      clock.closest('.offer').remove();
      if (!list.children.length) list.parentElement.remove();
      return;
    }
    steps.forEach(([name, size, most]) => {
      clock.querySelector(`[data-unit="${name}"]`).textContent = String(Math.floor(left / size) % most).padStart(2, '0');
    });
    clock.hidden = false;
  });
}

if (clocks.length) {
  tick();
  setInterval(tick, 1000);
}
