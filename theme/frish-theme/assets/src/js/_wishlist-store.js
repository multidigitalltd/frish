/** The wishlist: product IDs kept in this browser, the newest first. */
const KEY = 'frishWishlist';

export function all() {
  try {
    const ids = JSON.parse(localStorage.getItem(KEY) || '[]');
    return Array.isArray(ids) ? ids.map(Number).filter(Boolean) : [];
  } catch (error) {
    return [];
  }
}

export function keep(ids) {
  try {
    localStorage.setItem(KEY, JSON.stringify(ids.slice(0, 60)));
  } catch (error) {
    return; // Storage is off in this browser.
  }
  document.dispatchEvent(new CustomEvent('frish:wish'));
}
