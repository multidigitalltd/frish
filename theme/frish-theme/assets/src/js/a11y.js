/**
 * The accessibility panel. The choices are words in one attribute of the page, "text2 links",
 * which the styles read. They are kept in this browser only.
 */
const root = document.documentElement;
const panel = document.querySelector('[data-a11y-panel]');
const sizes = ['100%', '115%', '130%', '150%'];
const chosen = new Set((root.dataset.a11y || '').split(' ').filter(Boolean));
const level = () => sizes.findIndex((size, index) => chosen.has(`text${index}`));

/** The bar that follows the pointer while reading. */
const guide = document.createElement('div');
guide.className = 'a11y-guide';
guide.hidden = true;
document.body.append(guide);
document.addEventListener('pointermove', (event) => { guide.style.top = `${event.clientY}px`; });

function show() {
  const size = Math.max(0, level());
  panel.querySelector('[data-a11y-size]').textContent = sizes[size];
  panel.querySelectorAll('[data-a11y-text]').forEach((button) => {
    button.setAttribute('aria-disabled', String(!sizes[size + Number(button.dataset.a11yText)]));
  });
  panel.querySelectorAll('[data-a11y-switch]').forEach((button) => {
    button.setAttribute('aria-pressed', String(chosen.has(button.dataset.a11ySwitch)));
  });
  guide.hidden = !chosen.has('guide');
}

function save() {
  const value = [...chosen].join(' ');
  if (value) root.dataset.a11y = value;
  else delete root.dataset.a11y;
  try {
    if (value) localStorage.setItem('frish_a11y', value);
    else localStorage.removeItem('frish_a11y');
  } catch (error) {
    // Storage is blocked: the choices last until the page is left.
  }
  show();
}

panel.addEventListener('click', (event) => {
  const button = event.target.closest('button');
  if (event.target === panel || (button && 'a11yClose' in button.dataset)) {
    panel.close();
  } else if (button && 'a11yReset' in button.dataset) {
    chosen.clear();
    save();
  } else if (button && button.dataset.a11ySwitch) {
    const key = button.dataset.a11ySwitch;
    if (!chosen.delete(key)) chosen.add(key);
    save();
  } else if (button && button.dataset.a11yText) {
    const size = Math.max(0, level());
    const next = size + Number(button.dataset.a11yText);
    if (!sizes[next]) return;
    chosen.delete(`text${size}`);
    if (next) chosen.add(`text${next}`);
    save();
  }
});

show();
