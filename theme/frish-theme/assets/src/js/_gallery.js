/** Product gallery: small images, large view, and the image of the chosen variation. */
const gallery = document.querySelector('[data-gallery]');
let pick = () => {};
const track = gallery && gallery.querySelector('[data-track]');

if (track && track.children.length) {
  const links = [...track.querySelectorAll('[data-zoom]')];
  const thumbs = [...gallery.querySelectorAll('[data-thumb]')];
  const dialog = gallery.querySelector('[data-zoom-dialog]');
  const large = dialog.querySelector('[data-zoom-image]');
  const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let current = 0;

  const mark = (index) => {
    current = index;
    thumbs.forEach((thumb, at) => (at === index ? thumb.setAttribute('aria-current', 'true') : thumb.removeAttribute('aria-current')));
    const strip = thumbs[index] && thumbs[index].closest('ul');
    if (strip) {
      const [box, item] = [strip.getBoundingClientRect(), thumbs[index].getBoundingClientRect()];
      strip.scrollBy({ top: item.top - box.top - (box.height - item.height) / 2, left: item.left - box.left - (box.width - item.width) / 2, behavior: calm() ? 'auto' : 'smooth' });
    }
  };
  const go = (index) => {
    const sign = getComputedStyle(track).direction === 'rtl' ? -1 : 1;
    track.scrollTo({ left: sign * index * track.clientWidth, behavior: calm() ? 'auto' : 'smooth' });
    mark(index);
  };
  thumbs.forEach((thumb, index) => thumb.addEventListener('click', () => go(index)));
  let timer;
  track.addEventListener('scroll', () => {
    clearTimeout(timer);
    timer = setTimeout(() => mark(Math.round(Math.abs(track.scrollLeft) / track.clientWidth)), 80);
  }, { passive: true });

  const enlarge = (index) => {
    current = (index + links.length) % links.length;
    large.src = links[current].href;
    large.alt = links[current].querySelector('img').alt;
  };
  links.forEach((link, index) => link.addEventListener('click', (event) => {
    event.preventDefault();
    enlarge(index);
    dialog.showModal();
  }));
  dialog.querySelectorAll('.carousel__button').forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', () => enlarge(current + ('next' in button.dataset ? 1 : -1)));
  });
  dialog.querySelector('[data-zoom-close]').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => event.target === dialog && dialog.close());
  dialog.addEventListener('close', () => {
    go(current);
    links[current].focus({ preventScroll: true });
  });

  // The picture grows under the pointer and follows it.
  links.forEach((link) => {
    const picture = link.querySelector('img');
    link.addEventListener('pointermove', (event) => {
      if (event.pointerType !== 'mouse') return;
      const box = link.getBoundingClientRect();
      picture.style.transformOrigin = `${(100 * (event.clientX - box.left)) / box.width}% ${(100 * (event.clientY - box.top)) / box.height}%`;
      link.classList.add('is-near');
    });
    link.addEventListener('pointerleave', () => link.classList.remove('is-near'));
  });

  // The variation's own image takes the first place, and leaves it when the choice is cleared.
  const first = links[0];
  const image = first.querySelector('img');
  const original = { href: first.href, src: image.src, srcset: image.srcset, alt: image.alt };
  const put = (next) => {
    if (image.src === next.src) return;
    first.href = next.href;
    image.srcset = next.srcset || '';
    image.src = next.src;
    image.alt = next.alt || original.alt;
  };
  pick = (variation) => {
    const next = variation && variation.image;
    if (!next || !next.src) {
      put(original);
      return;
    }
    // The variation's image may already be one of the gallery's.
    const same = links.findIndex((link, index) => index > 0 && link.href === next.full_src);
    if (same > 0) {
      go(same);
      return;
    }
    put({ href: next.full_src, src: next.src, srcset: next.srcset, alt: next.alt });
    go(0);
  };
}

/** Show the image of the chosen combination, or the product's own when nothing is chosen. */
export default (variation) => pick(variation);
