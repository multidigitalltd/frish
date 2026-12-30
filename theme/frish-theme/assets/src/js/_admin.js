/**
 * Shared parts of the admin screens. A form is drawn from the field definitions the server
 * sends, edits the values in place, and is posted back as one JSON field.
 */
const { __ } = window.wp.i18n;
const data = window.frishPanel;
const form = document.getElementById('frish-panel');
const D = 'frish-theme';
let counter = 0;
let dirty = false;

function touch() {
  if (dirty) return;
  dirty = true;
  form.querySelector('[data-state]').textContent = __('יש שינויים שלא נשמרו', D);
}

function el(tag, attributes = {}, ...children) {
  const node = document.createElement(tag);
  Object.entries(attributes).forEach(([key, value]) => {
    if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
    else if (value === true) node.setAttribute(key, '');
    else if (value !== false && value !== null && value !== undefined) node.setAttribute(key, value);
  });
  node.append(...children.filter((child) => child !== null && child !== undefined));
  return node;
}

const button = (label, onclick, extra = {}) => el('button', { type: 'button', class: 'button', onclick, ...extra }, label);

/** An empty value set for a list of fields. */
function blank(fields) {
  const values = {};
  Object.entries(fields).forEach(([key, field]) => {
    if (field.type === 'list') values[key] = Array.from({ length: field.rows || 0 }, () => blank(field.fields));
    else if (field.type === 'products') values[key] = [];
    else if (field.type === 'select') values[key] = Object.keys(field.options)[0];
    else values[key] = field.default === undefined ? '' : field.default;
  });
  return values;
}

/** Search pages, products and categories of the site. */
async function search(term, kinds) {
  const lists = await Promise.all(kinds.map((kind) => window.wp.apiFetch({
    path: `/wp/v2/search?per_page=8&${kind}&search=${encodeURIComponent(term)}`,
  }).catch(() => [])));
  const decode = (html) => new DOMParser().parseFromString(html, 'text/html').documentElement.textContent;
  return lists.flat().map((item) => ({ id: item.id, title: decode(item.title), url: item.url }));
}

/** Attach a list of search results to a text input. */
function suggest(input, kinds, choose) {
  const list = el('ul', { class: 'frp-results', hidden: true });
  let timer;
  let last = 0;
  input.addEventListener('input', () => {
    clearTimeout(timer);
    const term = input.value.trim();
    last += 1;
    const ticket = last;
    list.hidden = true;
    if (term.length < 2 || /^(\/|https?:|tel:|mailto:|#)/.test(term)) return;
    timer = setTimeout(async () => {
      const results = await search(term, kinds);
      if (ticket !== last) return;
      list.replaceChildren(...(results.length ? results.map((item) => el('li', {}, button(item.title, () => {
        list.hidden = true;
        choose(item);
      }, { class: 'button-link' }))) : [el('li', {}, __('לא נמצאו תוצאות', D))]));
      list.hidden = false;
    }, 300);
  });
  return list;
}

function pickImage(done) {
  const frame = window.wp.media({ library: { type: 'image' }, multiple: false });
  frame.on('select', () => {
    const image = frame.state().get('selection').first().toJSON();
    const size = image.sizes && (image.sizes.medium_large || image.sizes.large || image.sizes.full);
    data.media.images[image.id] = (size || image).url;
    done(image.id);
  });
  frame.open();
}

/** A list of chosen items, with a control that adds to it. */
function chips(field, chosen, set, id, control, name) {
  const items = [...(chosen || [])];
  const box = el('div', { class: 'frp-chips' });
  const draw = (focus) => {
    const add = control((item) => {
      if (item && !items.includes(item)) items.push(item);
      set([...items]);
      draw(true);
    });
    box.replaceChildren(el('ul', {}, ...items.map((item, index) => el('li', {}, name(item) || `#${item}`, button('×', () => {
      items.splice(index, 1);
      set([...items]);
      draw(true);
    }, { class: 'frp-chips__cut', 'aria-label': `${__('הסרה:', D)} ${name(item) || item}` })))), add);
    if (focus) box.querySelector(`#${id}`).focus();
  };
  draw(false);
  return box;
}

/** Inputs by field type. Each returns a node, or a list of nodes. */
const inputs = {
  text: (field, value, set, id, type = 'text') => el('input', { type, id, value, class: 'large-text', oninput: (e) => set(e.target.value) }),
  email: (field, value, set, id) => inputs.text(field, value, set, id, 'email'),
  datetime: (field, value, set, id) => el('input', { type: 'datetime-local', id, value, oninput: (e) => set(e.target.value) }),
  number: (field, value, set, id) => el('input', { type: 'number', id, value, min: field.min, max: field.max, class: 'small-text', oninput: (e) => set(e.target.value) }),
  products: (field, value, set, id) => chips(field, value, set, id, (done) => {
    const input = el('input', { type: 'text', id, class: 'large-text', placeholder: __('חיפוש מוצר לפי שם', D), 'aria-label': `${field.label}: ${__('חיפוש', D)}`, autocomplete: 'off' });
    const found = suggest(input, ['type=post&subtype=product'], (item) => { data.media.products[item.id] = item.title; done(item.id); });
    return el('div', { class: 'frp-search' }, input, found);
  }, (item) => data.media.products[item]),
  textarea: (field, value, set, id) => el('textarea', { id, rows: 3, class: 'large-text', oninput: (e) => set(e.target.value) }, value),
  select: (field, value, set, id) => el('select', { id, onchange: (e) => set(e.target.value) },
    ...Object.entries(field.options).map(([key, label]) => el('option', { value: key, selected: key === value }, label))),
  category: (field, value, set, id) => el('select', { id, onchange: (e) => set(Number(e.target.value)) },
    el('option', { value: 0 }, __('בחירת קטגוריה', D)),
    ...data.categories.map((item) => el('option', { value: item.id, selected: item.id === Number(value) }, item.name))),
  url: (field, value, set, id) => {
    const readable = (url) => { try { return decodeURI(url); } catch (e) { return url; } };
    const input = el('input', { type: 'text', id, value: readable(value), dir: 'ltr', class: 'large-text', autocomplete: 'off', placeholder: __('שם של קטגוריה, מוצר או עמוד, או כתובת', D), oninput: (e) => set(e.target.value) });
    const list = suggest(input, ['type=term&subtype=product_cat', 'type=post&subtype=page,product'], (item) => {
      input.value = readable(item.url.startsWith(data.origin) ? item.url.slice(data.origin.length) : item.url);
      set(input.value);
      input.focus();
    });
    input.addEventListener('change', () => {
      const valid = input.value === '' || /^(\/|#|https?:\/\/|tel:|mailto:)/i.test(input.value);
      input.setCustomValidity(valid ? '' : __('צריך לבחור מהרשימה, או להדביק כתובת מלאה.', D));
      if (!valid && !list.contains(document.activeElement)) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    });
    return el('div', { class: 'frp-search' }, input, list);
  },
  image: (field, value, set, id) => {
    const box = el('div', { class: 'frp-image' });
    const draw = (current) => {
      const url = data.media.images[current];
      const choose = () => pickImage((next) => { set(next); draw(next); box.querySelector('button').focus(); });
      box.replaceChildren(
        url ? el('img', { src: url, alt: '' }) : '',
        button(url ? __('החלפת תמונה', D) : __('בחירת תמונה', D), choose, { id }),
        url ? button(__('הסרה', D), () => { set(0); draw(0); }, { class: 'button-link button-link-delete' }) : '',
      );
    };
    draw(Number(value));
    return box;
  },
};

/** The fields of one object. */
function fieldset(fields, values, onchange = () => {}) {
  const wrap = el('div', { class: 'frp-fields' });
  Object.entries(fields).forEach(([key, field]) => {
    counter += 1;
    const id = `frp-${counter}`;
    let control;
    if (field.type === 'list') control = list(field, values[key], onchange);
    else {
      const set = (value) => { values[key] = value; touch(); onchange(); toggle(); };
      control = inputs[field.type](field, values[key] ?? '', set, id);
    }
    const group = ['list', 'products'].includes(field.type);
    wrap.append(el('div', { class: `frp-field frp-field--${field.type}`, 'data-key': key },
      group ? el('strong', {}, field.label) : el('label', { for: id }, field.label),
      control,
      field.help ? el('p', { class: 'description' }, field.help) : null));
  });
  // Some fields matter only with a certain choice in another field.
  function toggle() {
    [...wrap.children].forEach((node) => {
      if (!node.dataset.key) return;
      const conditions = Object.entries(fields[node.dataset.key].when || {});
      node.hidden = !conditions.every(([key, allowed]) => (allowed.includes(values[key])));
    });
  }
  toggle();
  return wrap;
}

/** Rows that can be opened, moved, removed and added. */
function rows({ items, head, body, className, onchange = () => {} }) {
  const holder = el('ol', { class: `frp-rows ${className}` });
  const draw = (focus = -1, opened = new Set()) => {
    holder.replaceChildren(...items.map((item, index) => {
      const title = el('span', { class: 'frp-row__title' }, head(item) || `${index + 1}`);
      const details = el('details', { class: 'frp-row__body', open: opened.has(item) || index === focus }, el('summary', {}, title));
      details.append(body(item, () => { title.textContent = head(item) || `${index + 1}`; }));
      const reorder = (to) => {
        const isOpen = new Set([...holder.children].filter((row) => row.querySelector('details').open).map((row) => row.frpItem));
        items.splice(to, 0, items.splice(index, 1)[0]);
        touch();
        onchange();
        draw(-1, isOpen);
        const target = holder.children[to];
        (target.querySelector(to < index ? '[data-up]:not(:disabled)' : '[data-down]:not(:disabled)') || target.querySelector('summary')).focus();
      };
      const row = el('li', { class: 'frp-row' },
        el('span', { class: 'frp-handle dashicons dashicons-move', 'aria-hidden': 'true', title: __('גרירה לשינוי הסדר', D) }),
        details,
        el('div', { class: 'frp-row__tools' },
          item.type ? el('label', { class: 'frp-switch' }, el('input', { type: 'checkbox', checked: item.enabled, onchange: (e) => { item.enabled = e.target.checked; row.classList.toggle('is-off', !item.enabled); touch(); } }), __('מוצג באתר', D)) : null,
          button('', () => reorder(index - 1), { 'data-up': true, disabled: index === 0, class: 'button dashicons-before dashicons-arrow-up-alt2', 'aria-label': `${__('הזזה למעלה:', D)} ${title.textContent}` }),
          button('', () => reorder(index + 1), { 'data-down': true, disabled: index === items.length - 1, class: 'button dashicons-before dashicons-arrow-down-alt2', 'aria-label': `${__('הזזה למטה:', D)} ${title.textContent}` }),
          button('', () => {
            if (!window.confirm(`${__('להסיר?', D)} ${title.textContent}`)) return;
            items.splice(index, 1);
            touch();
            onchange();
            draw();
          }, { class: 'button dashicons-before dashicons-trash', 'aria-label': `${__('הסרה:', D)} ${title.textContent}` })));
      row.frpItem = item;
      row.classList.toggle('is-off', Boolean(item.type) && !item.enabled);
      return row;
    }));
    if (focus >= 0) holder.children[focus].querySelector('summary').focus();
  };
  draw();
  window.jQuery(holder).sortable({
    handle: '> .frp-handle',
    axis: 'y',
    stop: () => {
      const isOpen = new Set([...holder.children].filter((row) => row.querySelector('details').open).map((row) => row.frpItem));
      items.splice(0, items.length, ...[...holder.children].map((row) => row.frpItem));
      touch();
      draw(-1, isOpen);
    },
  });
  return { holder, add: (item) => { items.push(item); touch(); onchange(); draw(items.length - 1); } };
}

function list(field, items, onchange = () => {}) {
  const view = rows({
    items,
    className: 'frp-rows--inner',
    head: (item) => item.title || item.alt || (data.categories.find((category) => category.id === item.category) || { name: '' }).name.replace(/^(— )+/, ''),
    body: (item, refresh) => fieldset(field.fields, item, () => { refresh(); onchange(); }),
    onchange,
  });
  return el('div', {}, view.holder, button(field.add, () => view.add(blank(field.fields))));
}

/** Draw the sections of a screen, and send the state when it is saved. */
function start(state, ...sections) {
  form.querySelector('[data-app]').replaceChildren(...sections.map(([title, ...content]) => el('section', { class: 'frp-card' }, el('h2', {}, title), ...content)));
  form.addEventListener('submit', () => {
    form.elements.data.value = JSON.stringify(state);
    dirty = false;
  });
  // Enter in a text field must not save half-finished work.
  form.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && event.target.matches('input')) event.preventDefault();
  });
  window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
}

export { data, el, button, blank, fieldset, rows, start };
