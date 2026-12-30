import buyForm from './_buy-form.js';

/**
 * Quick view: the picture and the buying form of a product, taken from its own page. If that
 * fails, the page itself opens.
 */
const main = document.getElementById('main');
let dialog;

const show = (root) => root.querySelectorAll('[data-quick]').forEach((button) => { button.hidden = false; });

function build() {
  dialog = document.createElement('dialog');
  dialog.className = 'quick';
  dialog.setAttribute('aria-labelledby', 'quick-title');
  dialog.innerHTML = '<button type="button" class="quick__close" aria-label="סגירה">×</button><div class="quick__body"></div>';
  dialog.querySelector('button').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => event.target === dialog && dialog.close());
  main.append(dialog);
}

async function open(button) {
  const url = button.dataset.quick;
  button.setAttribute('aria-busy', 'true');
  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error(response.status);
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const summary = page.querySelector('div.product > .summary');
    const picture = page.querySelector('.gallery__image, .gallery > img');
    const heading = page.createElement('h2');
    const link = page.createElement('a');
    link.href = url;
    link.textContent = summary.querySelector('.product_title').textContent;
    heading.id = 'quick-title';
    heading.className = 'product_title';
    heading.append(link);
    // IDs of the form may already be in this page.
    summary.querySelectorAll('[id]').forEach((element) => {
      const { id } = element;
      element.id = `${id}-quick`;
      summary.querySelectorAll('label').forEach((label) => { if (label.htmlFor === id) label.htmlFor = element.id; });
    });
    summary.querySelector('.product_title').replaceWith(heading);
    // The footer's form does not know which product this window shows, so ask on the product's page.
    summary.querySelectorAll('[href="#contact"]').forEach((ask) => { ask.href = `${url}#contact`; });
    if (!dialog) build();
    const holder = document.createElement('div');
    holder.className = 'quick__picture';
    if (picture) holder.append(picture);
    dialog.querySelector('.quick__body').replaceChildren(holder, summary);
    const own = picture && { src: picture.src, srcset: picture.srcset };
    buyForm(summary, (variation) => {
      const image = (variation && variation.image && variation.image.src && variation.image) || own;
      if (!picture || !image || picture.src === image.src) return;
      picture.srcset = image.srcset || '';
      picture.src = image.src;
    });
    dialog.showModal();
  } catch (error) {
    window.location.assign(url);
  }
  button.removeAttribute('aria-busy');
}

document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-quick]');
  if (button) open(button);
});
new MutationObserver((changes) => changes.forEach((change) => change.addedNodes.forEach((node) => node.nodeType === 1 && show(node)))).observe(main, { childList: true, subtree: true });
show(main);
