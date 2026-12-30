/** Control panel: homepage and general settings. */
import { data, el, button, blank, fieldset, rows, start } from './_admin.js';

const { __ } = window.wp.i18n;
const D = 'frish-theme';
const state = { options: data.options, home: data.home };

function home() {
  const view = rows({
    items: state.home,
    className: 'frp-rows--sections',
    head: (item) => [data.types[item.type].label, item.title].filter(Boolean).join(': '),
    body: (item, refresh) => el('div', {},
      data.types[item.type].help ? el('p', { class: 'description' }, data.types[item.type].help) : null,
      fieldset(data.types[item.type].fields, item, refresh)),
  });
  const select = el('select', { id: 'frp-add-type' }, ...Object.entries(data.types).map(([key, type]) => el('option', { value: key }, type.label)));
  return el('div', {}, view.holder, el('p', { class: 'frp-add' },
    el('label', { for: 'frp-add-type' }, __('אזור חדש:', D)), select,
    button(__('הוספה', D), () => view.add({ type: select.value, id: Math.floor(Date.now() / 1000), enabled: true, ...blank(data.types[select.value].fields) }))));
}

start(
  state,
  [__('עמוד הבית', D), home()],
  [__('הידר ופרטי קשר', D), fieldset(data.fields, state.options)],
);
