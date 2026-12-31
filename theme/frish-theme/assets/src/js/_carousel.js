/**
 * Carousels: native scrolling, with buttons only when there is something to scroll, or with dots. One with a
 * pause button also moves by itself, unless the visitor asked for less motion.
 */
const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

function start(root) {
  const track = root.querySelector('[data-track]');
  const [prev, next, play, dots] = ['prev', 'next', 'play', 'dots'].map((name) => root.querySelector(`[data-${name}]`));
  if (!prev && !dots) return;
  const loop = root.dataset.carousel === 'loop';
  const sign = getComputedStyle(track).direction === 'rtl' ? -1 : 1;
  const room = () => track.scrollWidth - track.clientWidth;

  const smooth = () => (calm.matches || /\bstill\b/.test(document.documentElement.dataset.a11y || '') ? 'auto' : 'smooth');
  const marks = dots ? [...track.children].map((slide, index) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.className = 'dots__dot';
    dot.setAttribute('aria-label', `תמונה ${index + 1} מתוך ${track.children.length}`);
    dot.addEventListener('click', () => track.scrollTo({ left: sign * index * track.clientWidth, behavior: smooth() }));
    dots.append(dot);
    return dot;
  }) : [];

  const update = () => {
    const position = Math.abs(track.scrollLeft);
    const page = Math.round(position / (track.clientWidth || 1));
    marks.forEach((dot, index) => (index === page ? dot.setAttribute('aria-current', 'true') : dot.removeAttribute('aria-current')));
    if (!prev) return;
    prev.hidden = room() < 2;
    next.hidden = room() < 2;
    prev.disabled = !loop && position < 2;
    next.disabled = !loop && position > room() - 2;
  };
  const move = (direction) => {
    let position = Math.abs(track.scrollLeft) + direction * track.clientWidth;
    if (loop && position < -2) position = room();
    if (loop && position > room() + 2) position = 0;
    track.scrollTo({ left: sign * position, behavior: smooth() });
  };
  if (prev) {
    prev.addEventListener('click', () => move(-1));
    next.addEventListener('click', () => move(1));
  }
  track.addEventListener('scroll', update, { passive: true });
  new ResizeObserver(update).observe(track);

  if (!play || calm.matches) return;
  let busy = false;
  let paused = false;
  play.hidden = false;
  play.addEventListener('click', () => {
    paused = !paused;
    root.classList.toggle('is-paused', paused);
    play.setAttribute('aria-label', paused ? 'הפעלת ההחלפה' : 'עצירת ההחלפה');
  });
  ['pointerenter', 'focusin', 'touchstart'].forEach((name) => root.addEventListener(name, () => { busy = true; }, { passive: true }));
  ['pointerleave', 'focusout'].forEach((name) => root.addEventListener(name, () => { busy = false; }));
  setInterval(() => busy || paused || document.hidden || smooth() === 'auto' || move(1), 5000);
}

export default function carousels() {
  document.querySelectorAll('[data-carousel]').forEach(start);
}
