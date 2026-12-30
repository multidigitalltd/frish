/** Main menu. Desktop: panels under the bar. Mobile: a side panel with submenus that fold open. */
const nav = document.getElementById('site-nav');
const burger = document.querySelector('[data-burger]');

if (nav && burger) {
  const desktop = window.matchMedia('(min-width: 1025px)');
  const open = (button, value) => button.setAttribute('aria-expanded', String(value));
  const isOpen = (button) => button.getAttribute('aria-expanded') === 'true';
  const closeAll = (scope) => scope.querySelectorAll('[data-nav-toggle][aria-expanded="true"]').forEach((b) => open(b, false));
  const behind = document.querySelectorAll('.skip-link, .topbar, .masthead, .site-main, .site-footer');

  /** The side panel. While it is open the rest of the page is out of reach, so the focus stays in it. */
  const toggleMenu = (value) => {
    if (value === isOpen(burger)) return;
    open(burger, value);
    document.documentElement.classList.toggle('nav-open', value);
    behind.forEach((part) => { part.inert = value; });
    if (value) nav.querySelector('[data-nav-close]').focus();
    else burger.focus();
  };
  burger.addEventListener('click', () => toggleMenu(true));
  document.querySelectorAll('[data-nav-close]').forEach((part) => part.addEventListener('click', () => toggleMenu(false)));
  desktop.addEventListener('change', () => {
    closeAll(nav);
    toggleMenu(false);
  });

  nav.addEventListener('click', (event) => {
    const button = event.target.closest('[data-nav-toggle]');
    if (!button) return;
    const next = !isOpen(button);
    closeAll(button.closest('ul'));
    open(button, next);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const expanded = [...nav.querySelectorAll('[data-nav-toggle][aria-expanded="true"]')];
    const current = expanded.reverse().find((b) => b.parentElement.contains(document.activeElement));
    if (current) {
      open(current, false);
      current.focus();
    } else {
      toggleMenu(false);
    }
    // A panel opened by hover closes too, until the pointer leaves the menu.
    if (nav.matches(':hover')) nav.classList.add('nav-dismissed');
  });
  nav.addEventListener('mouseleave', () => nav.classList.remove('nav-dismissed'));

  const leave = (target) => {
    if (desktop.matches && !nav.contains(target)) closeAll(nav);
  };
  // Hovering another item closes the panel that a button opened.
  nav.querySelectorAll('.nav-top__item').forEach((item) => item.addEventListener('mouseenter', () => {
    if (desktop.matches && !item.querySelector(':scope > [aria-expanded="true"]')) closeAll(nav);
  }));
  document.addEventListener('click', (event) => leave(event.target));
  nav.addEventListener('focusout', (event) => event.relatedTarget && leave(event.relatedTarget));
}
