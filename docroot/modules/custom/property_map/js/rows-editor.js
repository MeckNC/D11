/**
 * @file
 * Edit rows (property_map 1.4.0): the rows editor for a location CSV file.
 *
 * Works like the Fee Schedule's rows editor. Built from
 * drupalSettings.propertyMapRows: a "Find a row" box, one table row per
 * location with every cell editable, a Delete / Undo button with its status
 * to the right, an "Add a location" form, and a bar with the unsaved changes.
 * Inputs have no names; saving puts the rows in the hidden rows_json field.
 */
((Drupal, drupalSettings, once) => {
  const el = (tag, attrs = {}, text = '') => {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([key, value]) => {
      if (key === 'class') {
        node.className = value;
      } else if (value !== null && value !== undefined && value !== false) {
        node.setAttribute(key, value === true ? '' : String(value));
      }
    });
    if (text) {
      node.textContent = text;
    }
    return node;
  };

  Drupal.behaviors.propertyMapRows = {
    attach(context) {
      once('pm-rows', '[data-pm-rows]', context).forEach((root) => {
        const { columns = [], rows: saved = [] } = drupalSettings.propertyMapRows || {};
        const form = root.closest('form');
        const jsonField = form.querySelector('[data-pm-rows-json]');
        const summaryField = form.querySelector('[data-pm-rows-summary]');
        const actions = form.querySelector('[data-pm-rows-actions]');
        let rows = saved.map((r) => ({ saved: r, values: { ...r }, deleted: false, added: false }));
        const name = (r) => r.values.name || r.values.address || Drupal.t('new location');
        const missing = (values) => columns.find((c) => c.required && !(values[c.key] || '').trim());
        const differs = (r) => columns.filter((c) => (r.values[c.key] || '') !== (r.saved[c.key] || ''));

        // Find a row.
        const find = el('div', { class: 'pm-rows__find' });
        const q = el('input', { id: 'pm-rows-q', type: 'search', class: 'pm-rows__input', autocomplete: 'off' });
        const shown = el('p', { class: 'pm-rows__shown', role: 'status' });
        find.append(el('label', { for: 'pm-rows-q', class: 'pm-rows__label' }, Drupal.t('Find a location by name, address or category')), q, shown);

        // The table.
        const wrap = el('div', { class: 'pm-rows__table-wrap', role: 'region', tabindex: '0', 'aria-label': Drupal.t('Locations table') });
        const table = el('table', { class: 'pm-rows__table' });
        const head = el('tr');
        columns.forEach((c) => head.append(el('th', { scope: 'col', class: `pm-rows__h pm-rows__h--${c.key}` }, c.label)));
        head.append(el('th', { scope: 'col', class: 'pm-rows__h pm-rows__h--act' }, Drupal.t('Delete')));
        const thead = el('thead');
        const tbody = el('tbody');
        thead.append(head);
        table.append(thead, tbody);
        wrap.append(table);

        // Add a location.
        const add = el('fieldset', { class: 'pm-rows__add' });
        add.append(el('legend', {}, Drupal.t('Add a location')));
        const addFields = el('div', { class: 'pm-rows__add-fields' });
        const addInputs = {};
        const list = el('datalist', { id: 'pm-rows-categories' });
        [...new Set(saved.map((r) => r.category).filter(Boolean))].forEach((c) => list.append(el('option', { value: c })));
        const categoryList = (c) => (c.key === 'category' ? list.id : null);
        columns.forEach((c) => {
          const box = el('div', { class: `pm-rows__add-field pm-rows__add-field--${c.key}` });
          const id = `pm-rows-new-${c.key}`;
          addInputs[c.key] = el('input', { id, type: 'text', class: 'pm-rows__input', maxlength: c.max, list: categoryList(c), 'aria-required': c.required ? 'true' : null });
          box.append(el('label', { for: id, class: 'pm-rows__label' }, c.required ? Drupal.t('@label (required)', { '@label': c.label }) : c.label), addInputs[c.key]);
          addFields.append(box);
        });
        const addButton = el('button', { type: 'button', class: 'meck-button meck-button--white meck-button--blue' }, Drupal.t('Add location'));
        const addNote = el('p', { class: 'pm-rows__add-note', role: 'status' });
        add.append(addFields, list, addButton, addNote);

        // Unsaved changes.
        const bar = el('div', { class: 'pm-rows__bar' });
        const changes = el('p', { class: 'pm-rows__changes' });
        const discard = el('button', { type: 'button', class: 'meck-button meck-button--white meck-button--blue' }, Drupal.t('Discard'));
        bar.append(changes);
        root.append(find, wrap, add, bar);
        if (actions) {
          bar.append(actions);
          actions.append(discard);
        }

        const changeList = () => rows.flatMap((r) => {
          if (r.added) {
            return [Drupal.t('add @row', { '@row': name(r) })];
          }
          if (r.deleted) {
            return [Drupal.t('delete @row', { '@row': name(r) })];
          }
          const cols = differs(r).map((c) => c.label.toLowerCase());
          return cols.length ? [`${name(r)}: ${cols.join(', ')}`] : [];
        });

        const paintRow = (r) => {
          const bad = !r.deleted && missing(r.values);
          let status = '';
          if (r.deleted) {
            status = Drupal.t('Deleted');
          } else if (bad) {
            status = Drupal.t('Needs @field', { '@field': bad.label.toLowerCase() });
          } else if (r.added) {
            status = Drupal.t('New');
          } else if (differs(r).length) {
            status = Drupal.t('Changed');
          }
          r.tr.className = `pm-rows__row${r.deleted ? ' is-deleted' : ''}${bad ? ' is-bad' : ''}${!r.deleted && !bad && status ? ' is-changed' : ''}`;
          r.flag.textContent = status;
          r.button.textContent = r.deleted ? Drupal.t('Undo') : Drupal.t('Delete');
          r.button.setAttribute('aria-label', r.deleted ? Drupal.t('Undo delete of @row', { '@row': name(r) }) : Drupal.t('Delete @row', { '@row': name(r) }));
          r.button.className = `pm-rows__del${r.deleted ? ' is-undo' : ''}`;
          r.inputs.forEach((input) => {
            input.disabled = r.deleted;
          });
        };

        const paintBar = () => {
          const items = changeList();
          changes.textContent = '';
          changes.append(el('strong', {}, Drupal.formatPlural(items.length, '1 unsaved change', '@count unsaved changes')));
          if (items.length) {
            changes.append(`: ${items.slice(0, 8).join('; ')}${items.length > 8 ? ' …' : ''}`);
          }
          discard.hidden = !items.length;
          summaryField.value = items.join('; ').slice(0, 240);
        };

        const applyFind = () => {
          const words = q.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
          let count = 0;
          rows.forEach((r) => {
            const text = columns.map((c) => r.values[c.key] || '').join(' ').toLowerCase();
            const show = words.every((word) => text.includes(word));
            r.tr.hidden = !show;
            count += show ? 1 : 0;
          });
          shown.textContent = Drupal.t('Showing @n of @total locations', { '@n': count, '@total': rows.length });
        };

        const buildRow = (r) => {
          r.tr = el('tr');
          r.inputs = columns.map((c) => {
            const input = el('input', { type: 'text', class: 'pm-rows__cell', value: r.values[c.key] || '', maxlength: c.max, list: categoryList(c), 'aria-label': `${c.label}: ${name(r)}` });
            input.addEventListener('input', () => {
              r.values[c.key] = input.value;
              paintRow(r);
              paintBar();
            });
            const td = el('td', { class: `pm-rows__c pm-rows__c--${c.key}` });
            td.append(input);
            r.tr.append(td);
            return input;
          });
          r.button = el('button', { type: 'button' });
          r.flag = el('span', { class: 'pm-rows__flag', role: 'status' });
          r.button.addEventListener('click', () => {
            if (r.added) {
              rows = rows.filter((other) => other !== r);
              r.tr.remove();
              applyFind();
              q.focus();
            } else {
              r.deleted = !r.deleted;
              paintRow(r);
            }
            paintBar();
          });
          const box = el('div', { class: 'pm-rows__act' });
          box.append(r.button, r.flag);
          const td = el('td', { class: 'pm-rows__c' });
          td.append(box);
          r.tr.append(td);
          paintRow(r);
          return r.tr;
        };

        tbody.append(...rows.map(buildRow));
        applyFind();
        paintBar();
        q.addEventListener('input', applyFind);
        q.addEventListener('keydown', (event) => {
          // Enter in the search box must not save the file.
          if (event.key === 'Enter') {
            event.preventDefault();
          }
        });

        addButton.addEventListener('click', () => {
          const values = {};
          columns.forEach((c) => {
            values[c.key] = addInputs[c.key].value.trim();
          });
          const need = missing(values);
          if (need) {
            addNote.textContent = Drupal.t('A new location needs a name and an address.');
            addInputs[need.key].focus();
            return;
          }
          const same = (r) => !r.deleted && ['name', 'address'].every((key) => (r.values[key] || '').trim().toLowerCase() === values[key].toLowerCase());
          if (rows.some(same)) {
            addNote.textContent = Drupal.t('A location with this name and address is already in the table.');
            return;
          }
          const r = { saved: {}, values, deleted: false, added: true };
          rows.push(r);
          tbody.append(buildRow(r));
          columns.forEach((c) => {
            addInputs[c.key].value = '';
          });
          addNote.textContent = Drupal.t('Added @row at the end of the table. Save new version to keep it.', { '@row': name(r) });
          applyFind();
          paintBar();
        });

        let saving = false;
        discard.addEventListener('click', () => {
          saving = true;
          window.location.reload();
        });
        form.addEventListener('submit', (event) => {
          // "Find missing pins" reads the saved file, so it keeps the warning.
          if (event.submitter && event.submitter.name === 'find_pins') {
            return;
          }
          saving = true;
          jsonField.value = JSON.stringify(rows.filter((r) => !r.deleted).map((r) => r.values));
        });
        window.addEventListener('beforeunload', (event) => {
          if (!saving && changeList().length) {
            event.preventDefault();
            event.returnValue = '';
          }
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
