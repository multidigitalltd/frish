import carousels from './_carousel.js';
import buyForm from './_buy-form.js';
import showImage from './_gallery.js';

carousels();

const summary = document.querySelector('div.product > .summary');
let chosen = null;
if (summary) {
  buyForm(summary, (variation) => {
    // Nothing moves until the visitor chooses something.
    if (variation || chosen) showImage(variation);
    chosen = variation;
  });
}
