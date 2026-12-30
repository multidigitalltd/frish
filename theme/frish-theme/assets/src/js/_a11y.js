/** The accessibility button: loads its panel on the first use. A reading guide that was kept needs it at once. */
const button = document.querySelector('[data-a11y-open]');

if (button) {
  const load = async () => {
    if (!document.getElementById('a11y-css')) {
      await new Promise((done) => {
        const link = document.createElement('link');
        link.id = 'a11y-css';
        link.rel = 'stylesheet';
        link.href = button.dataset.css;
        link.onload = done;
        link.onerror = done;
        document.head.append(link);
      });
    }
    await import(button.dataset.js);
  };
  button.addEventListener('click', async () => {
    await load();
    document.querySelector('[data-a11y-panel]').showModal();
  });
  if (/\bguide\b/.test(document.documentElement.dataset.a11y || '')) load();
}
