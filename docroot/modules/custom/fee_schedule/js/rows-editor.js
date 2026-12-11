/**
 * @file
 * Edit rows (fee_schedule 1.5.0): the rows editor for a fee CSV file.
 *
 * Built from drupalSettings.feeScheduleRows. A "Find a row" box, one table
 * row per fee with every cell editable, a Delete / Undo button in each row
 * (its status, "Changed", "Deleted", "New" or "Check cost", to the right of
 * the button), an "Add a row" form that warns about an exact duplicate, and
 * a bar listing the unsaved changes. "Save new version" puts the rows in
 * the hidden rows_json field; inputs have no names, so a long schedule does
 * not hit PHP's max_input_vars. Discard reloads the saved rows.
 */
((Drupal, drupalSettings, once) => {
  const COST = /^\$?\s*[\d,]+(\.\d+)?\s*(([-–]\s*\$?\s*[\d,]+(\.\d+)?)|\+)?$|^(as|at) cost$|^free$|^no (fee|charge)$|^varies$/i;

  const el = (tag, attrs = {}, text = '') => {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
      if (k === 'class') {
        node.className = v;
      } else if (v !== null && v !== undefined && v !== false) {
        node.setAttribute(k, v === true ? '' : String(v));
      }
    });
    if (text) {
      node.textContent = text;
    }
    return node;
  };

  Drupal.behaviors.feeScheduleRows = {
    attach(context) {
      once('fee-rows', '[data-fee-rows]', context).forEach((root) => {
        const conf = drupalSettings.feeScheduleRows || {};
        const columns = conf.columns || [];
        const form = root.closest('form');
        const jsonField = form.querySelector('[data-fee-rows-json]');
        const summaryField = form.querySelector('[data-fee-rows-summary]');
        const actions = form.querySelector('[data-fee-rows-actions]');
        const saved = (conf.rows || []).map((r) => ({ ...r }));
        // Working copies: each keeps its saved values to tell what changed.
        let rows = saved.map((r, i) => ({ id: `r${i}`, saved: r, values: { ...r }, deleted: false, added: false }));
        let next = rows.length;
        const name = (r) => (r.values.code ? `${r.values.code} ${r.values.service}` : r.values.service) || Drupal.t('new row');

        // Find a row.
        const find = el('div', { class: 'fee-rows__find' });
        const findLabel = el('label', { for: 'fee-rows-q', class: 'fee-rows__label' }, Drupal.t('Find a row'));
        const q = el('input', { id: 'fee-rows-q', type: 'search', class: 'fee-rows__input', placeholder: Drupal.t('Code or description'), autocomplete: 'off', 'aria-controls': 'fee-rows-table' });
        const shown = el('p', { class: 'fee-rows__shown', role: 'status' });
        find.append(findLabel, q, shown);

        // The table.
        const wrap = el('div', { class: 'fee-rows__table-wrap' });
        const table = el('table', { class: 'fee-rows__table', id: 'fee-rows-table' });
        const thead = el('thead');
        const htr = el('tr');
        columns.forEach((c) => htr.append(el('th', { scope: 'col', class: `fee-rows__h fee-rows__h--${c.key}` }, c.label)));
        const hAct = el('th', { scope: 'col', class: 'fee-rows__h fee-rows__h--act' });
        hAct.append(el('span', { class: 'visually-hidden' }, Drupal.t('Delete or undo, and status')));
        htr.append(hAct);
        thead.append(htr);
        const tbody = el('tbody');
        table.append(thead, tbody);
        wrap.append(table);

        // Add a row.
        const add = el('fieldset', { class: 'fee-rows__add' });
        add.append(el('legend', {}, Drupal.t('Add a row')));
        const addFields = el('div', { class: 'fee-rows__add-fields' });
        const addInputs = {};
        const areas = el('datalist', { id: 'fee-rows-areas' });
        [...new Set(saved.map((r) => r.category).filter(Boolean))].forEach((a) => areas.append(el('option', { value: a })));
        columns.forEach((c) => {
          const box = el('div', { class: `fee-rows__add-field fee-rows__add-field--${c.key}` });
          const id = `fee-rows-new-${c.key}`;
          box.append(el('label', { for: id, class: 'fee-rows__label' }, c.label));
          const input = el('input', { id, type: 'text', class: 'fee-rows__input', maxlength: c.max, list: c.key === 'category' ? 'fee-rows-areas' : null });
          addInputs[c.key] = input;
          box.append(input);
          addFields.append(box);
        });
        const addButton = el('button', { type: 'button', class: 'meck-button meck-button--white meck-button--blue fee-rows__add-btn' }, Drupal.t('Add row'));
        const addNote = el('p', { class: 'fee-rows__add-note', role: 'status' });
        add.append(addFields, areas, addButton, addNote);

        // Unsaved changes.
        const bar = el('div', { class: 'fee-rows__bar' });
        const changes = el('p', { class: 'fee-rows__changes', 'aria-live': 'polite' });
        const discard = el('button', { type: 'button', class: 'meck-button meck-button--white meck-button--blue fee-rows__discard' }, Drupal.t('Discard'));
        bar.append(changes);

        root.append(find, wrap, add, bar);
        if (actions) {
          bar.append(actions);
          actions.append(discard);
        }

        const status = (r) => {
          if (r.deleted) {
            return Drupal.t('Deleted');
          }
          if (!COST.test((r.values.fee || '').trim())) {
            return Drupal.t('Check cost');
          }
          if (r.added) {
            return Drupal.t('New');
          }
          return columns.some((c) => (r.values[c.key] || '') !== (r.saved[c.key] || '')) ? Drupal.t('Changed') : '';
        };

        const changeList = () => {
          const out = [];
          rows.forEach((r) => {
            if (r.added) {
              out.push(Drupal.t('add @row', { '@row': name(r) }));
            } else if (r.deleted) {
              out.push(Drupal.t('delete @row', { '@row': name(r) }));
            } else {
              columns.forEach((c) => {
                const a = r.saved[c.key] || '';
                const b = r.values[c.key] || '';
                if (a !== b) {
                  out.push(c.key === 'fee' ? `${name(r)} ${a} → ${b}` : Drupal.t('@row: @col changed', { '@row': name(r), '@col': c.label }));
                }
              });
            }
          });
          return out;
        };

        const paintRow = (r) => {
          const s = status(r);
          r.tr.className = `fee-rows__row${r.deleted ? ' is-deleted' : ''}${s === Drupal.t('Check cost') ? ' is-bad' : ''}${!r.deleted && s && s !== Drupal.t('Check cost') ? ' is-changed' : ''}`;
          r.flag.textContent = s;
          r.button.textContent = r.deleted ? Drupal.t('Undo') : Drupal.t('Delete');
          r.button.setAttribute('aria-label', r.deleted ? Drupal.t('Undo delete of @row', { '@row': name(r) }) : Drupal.t('Delete @row', { '@row': name(r) }));
          r.button.className = `fee-rows__del ${r.deleted ? 'is-undo' : ''}`;
          r.inputs.forEach((input) => {
            input.disabled = r.deleted;
          });
        };

        const paintBar = () => {
          const list = changeList();
          changes.textContent = '';
          const strong = el('strong', {}, Drupal.formatPlural(list.length, '1 unsaved change', '@count unsaved changes'));
          changes.append(strong);
          if (list.length) {
            const shownList = list.slice(0, 8).join('; ') + (list.length > 8 ? ' …' : '');
            changes.append(document.createTextNode(`: ${shownList}`));
          }
          discard.hidden = !list.length;
          summaryField.value = list.join('; ').slice(0, 240);
        };

        const buildRow = (r) => {
          const tr = el('tr');
          r.tr = tr;
          r.inputs = [];
          columns.forEach((c) => {
            const td = el('td', { class: `fee-rows__c fee-rows__c--${c.key}` });
            const input = el('input', { type: 'text', class: 'fee-rows__cell', value: r.values[c.key] || '', maxlength: c.max });
            input.setAttribute('aria-label', `${c.label}: ${name(r)}`);
            input.addEventListener('input', () => {
              r.values[c.key] = input.value;
              paintRow(r);
              paintBar();
            });
            r.inputs.push(input);
            td.append(input);
            tr.append(td);
          });
          const td = el('td', { class: 'fee-rows__c fee-rows__c--act' });
          const box = el('div', { class: 'fee-rows__act' });
          r.button = el('button', { type: 'button' });
          r.flag = el('span', { class: 'fee-rows__flag' });
          r.button.addEventListener('click', () => {
            if (r.added) {
              rows = rows.filter((x) => x !== r);
              tr.remove();
              paintBar();
              q.focus();
              return;
            }
            r.deleted = !r.deleted;
            paintRow(r);
            paintBar();
          });
          box.append(r.button, r.flag);
          td.append(box);
          tr.append(td);
          paintRow(r);
          return tr;
        };

        const applyFind = () => {
          const words = q.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
          let n = 0;
          rows.forEach((r) => {
            const text = columns.map((c) => r.values[c.key] || '').join(' ').toLowerCase();
            const show = words.every((w) => text.includes(w));
            r.tr.hidden = !show;
            n += show ? 1 : 0;
          });
          shown.textContent = Drupal.t('Showing @n of @total rows', { '@n': n, '@total': rows.length });
        };

        const frag = document.createDocumentFragment();
        rows.forEach((r) => frag.append(buildRow(r)));
        tbody.append(frag);
        applyFind();
        paintBar();
        q.addEventListener('input', applyFind);

        const dupWarn = () => {
          const code = addInputs.code.value.trim();
          const desc = addInputs.service.value.trim();
          const dup = desc && rows.some((r) => !r.deleted && (r.values.code || '').trim() === code && (r.values.service || '').trim() === desc);
          addNote.textContent = dup ? Drupal.t('A row with this code and description already exists. Change its cost in the table instead.') : '';
          return dup;
        };
        addInputs.code.addEventListener('input', dupWarn);
        addInputs.service.addEventListener('input', dupWarn);
        addButton.addEventListener('click', () => {
          const values = {};
          columns.forEach((c) => {
            values[c.key] = addInputs[c.key].value.trim();
          });
          if (!values.service || !values.fee) {
            addNote.textContent = Drupal.t('A new row needs a description and a cost.');
            (values.service ? addInputs.fee : addInputs.service).focus();
            return;
          }
          if (dupWarn()) {
            return;
          }
          const r = { id: `r${next}`, saved: {}, values, deleted: false, added: true };
          next += 1;
          rows.push(r);
          tbody.append(buildRow(r));
          columns.forEach((c) => {
            addInputs[c.key].value = '';
          });
          addNote.textContent = Drupal.t('Added @row at the end of the table. Save new version to keep it.', { '@row': name(r) });
          applyFind();
          paintBar();
        });

        discard.addEventListener('click', () => {
          window.location.reload();
        });

        let saving = false;
        form.addEventListener('submit', () => {
          saving = true;
          const keep = rows.filter((r) => !r.deleted).map((r) => ({ ...r.saved, ...r.values }));
          jsonField.value = JSON.stringify(keep);
        });
        window.addEventListener('beforeunload', (e) => {
          if (!saving && changeList().length) {
            e.preventDefault();
            e.returnValue = '';
          }
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
