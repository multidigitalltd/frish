/**
 * Entrance animations. The style sheet plays them when the page opens; those further down wait
 * here until they are scrolled to. Without this script everything is simply shown.
 */
const root = document.documentElement;
const items = [...document.querySelectorAll('.anim')];

if (items.length && !window.matchMedia('(prefers-reduced-motion: reduce)').matches && !/\bstill\b/.test(root.dataset.a11y || '')) {
  const seen = new IntersectionObserver((entries) => entries.forEach((entry) => {
    if (entry.isIntersecting) {
      entry.target.classList.remove('is-waiting');
      seen.unobserve(entry.target);
    }
  }), { rootMargin: '0px 0px -8% 0px' });
  items.filter((item) => item.getBoundingClientRect().top > window.innerHeight).forEach((item) => {
    item.classList.add('is-waiting');
    seen.observe(item);
  });
}
