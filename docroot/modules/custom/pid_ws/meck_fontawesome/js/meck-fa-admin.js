/**
 * @file
 * www admin page: browse every shipped icon, search it, and add or remove
 * icons with toggle buttons. The textarea (the real form value) follows.
 *
 * 1.0.2: a pick shows at once in "Icons sites may use" (marked "not saved
 * yet") with a note to press Save, and a note when the icon is in no ticked
 * style (a Brands icon such as android while Brands is not ticked), because
 * pickers only offer icons in allowed styles. Before, a pick changed only the
 * textarea, so the list above looked as if the icon had not been added.
 */
((Drupal, once, drupalSettings) => {
  const PAGE_SIZE = 240;
  // Style words that are not icon names (Icon::NOT_ICONS).
  const NOT_ICONS = ['fas', 'far', 'fal', 'fat', 'fad', 'fab', 'fa', 'sharp', 'fw', 'lg', 'xl', '2x', 'solid', 'regular', 'light', 'thin', 'duotone', 'brands', 'classic'];

  /**
   * Names in the box, the same way the form reads them (parseNames()).
   */
  function names(value) {
    const out = new Set();
    value.split(/[\r\n,]+/).forEach((line) => {
      const m = line.match(/class\s*=\s*["']([^"']*)["']/i);
      (m ? m[1] : line).toLowerCase().split(/\s+/).forEach((t) => {
        const n = t.replace(/^[\s"'<>/]+|[\s"'<>/]+$/g, '').replace(/^fa-/, '');
        if (n && !NOT_ICONS.includes(n)) {
          out.add(n);
        }
      });
    });
    return out;
  }

  Drupal.behaviors.meckFaAdmin = {
    attach(context) {
      once('meck-fa-admin', '[data-meck-fa-browse]', context).forEach(async (box) => {
        const area = document.querySelector('[data-meck-fa-icons]');
        if (!area || !drupalSettings.meckFa) {
          return;
        }
        let catalog;
        try {
          const res = await fetch(drupalSettings.meckFa.catalog, { credentials: 'same-origin' });
          catalog = await res.json();
        } catch (e) {
          return;
        }
        const icons = Object.entries(catalog.icons || {});
        const picked = () => names(area.value);
        const savedNames = names(area.value);
        const grid = document.querySelector('[data-meck-fa-selected]');
        const pending = document.querySelector('[data-meck-fa-pending]');
        const styleLabels = drupalSettings.meckFa.styles || {};
        const ticked = () => [...document.querySelectorAll('input[name^="styles["]:checked')].map((i) => i.value);
        const styleText = (keys) => keys.map((k) => styleLabels[k] || k).join(` ${Drupal.t('or')} `);
        const tile = (name, row) => {
          const li = document.createElement('li');
          li.className = 'meck-fa-admin__tile meck-fa-admin__tile--new';
          li.dataset.name = name;
          li.dataset.styles = row[2].join(' ');
          const g = document.createElement('span');
          g.className = `meck-fa meck-fa--${row[2][0]}`;
          g.setAttribute('aria-hidden', 'true');
          g.textContent = String.fromCodePoint(parseInt(row[1], 16));
          const n = document.createElement('span');
          n.className = 'meck-fa-picker__name';
          n.textContent = row[0];
          const e = document.createElement('em');
          e.className = 'meck-fa-admin__unsaved';
          e.textContent = Drupal.t('(not saved yet)');
          li.append(g, n, e);
          return li;
        };
        // Shows the unsaved picks in the list above and what to do next.
        const sync = () => {
          const sel = picked();
          const on = ticked();
          const added = [...sel].filter((n) => !savedNames.has(n));
          const removed = [...savedNames].filter((n) => !sel.has(n));
          if (grid) {
            grid.querySelectorAll('.meck-fa-admin__tile--new').forEach((li) => {
              if (!sel.has(li.dataset.name)) {
                li.remove();
              }
            });
            added.forEach((n) => {
              if (catalog.icons[n] && !grid.querySelector(`.meck-fa-admin__tile--new[data-name="${n}"]`)) {
                grid.prepend(tile(n, catalog.icons[n]));
              }
            });
            grid.querySelectorAll('.meck-fa-admin__tile:not(.meck-fa-admin__tile--new)').forEach((li) => {
              li.classList.toggle('meck-fa-admin__tile--removed', !sel.has(li.dataset.name));
            });
            const summary = grid.closest('details') ? grid.closest('details').querySelector('summary') : null;
            if (summary) {
              summary.textContent = Drupal.t('Icons sites may use (@n)', { '@n': sel.size });
            }
          }
          if (!pending) {
            return;
          }
          pending.textContent = '';
          const notes = [];
          if (added.length || removed.length) {
            notes.push(Drupal.t('Not saved yet: @added added, @removed removed. Press "@save" to publish the list.', {
              '@added': added.length,
              '@removed': removed.length,
              '@save': drupalSettings.meckFa.save,
            }));
          }
          [...sel].forEach((n) => {
            const row = catalog.icons[n];
            if (row && !row[2].some((st) => on.includes(st))) {
              notes.push(Drupal.t('@icon is only in @styles, which is not ticked under "Styles sites may use": tick it, or pickers will not offer @icon.', { '@icon': row[0], '@styles': styleText(row[2]) }));
            }
          });
          notes.forEach((t) => {
            const pEl = document.createElement('p');
            pEl.textContent = t;
            pending.append(pEl);
          });
          pending.classList.toggle('is-active', notes.length > 0);
        };
        document.querySelectorAll('input[name^="styles["]').forEach((i) => i.addEventListener('change', sync));
        area.addEventListener('input', sync);
        box.hidden = false;
        box.innerHTML = `<div class="meck-fa-admin__search"><label for="meck-fa-admin-q">${Drupal.t('Add or remove icons: search all @n icons', { '@n': icons.length })}</label> <input type="search" id="meck-fa-admin-q" size="30" autocomplete="off"></div>
          <div class="meck-fa-admin__filters"><label for="meck-fa-admin-style">${Drupal.t('Filter by style')}</label> <select id="meck-fa-admin-style" data-meck-fa-filter-style><option value="">${Drupal.t('All styles')}</option></select>
          <label for="meck-fa-admin-list">${Drupal.t('Filter by list')}</label> <select id="meck-fa-admin-list" data-meck-fa-filter-list><option value="">${Drupal.t('All icons')}</option><option value="on">${Drupal.t('On the list')}</option><option value="off">${Drupal.t('Not on the list')}</option></select></div>
          <p class="meck-fa-admin__count" role="status" aria-live="polite" aria-atomic="true"></p>
          <ul></ul><button type="button" class="meck-fa-admin__more">${Drupal.t('Load more icons')}</button>`;
        const q = box.querySelector('input');
        const list = box.querySelector('ul');
        const count = box.querySelector('.meck-fa-admin__count');
        const more = box.querySelector('.meck-fa-admin__more');
        const style = box.querySelector('[data-meck-fa-filter-style]');
        const onList = box.querySelector('[data-meck-fa-filter-list]');
        Object.entries(styleLabels).forEach(([key, label]) => {
          const opt = document.createElement('option');
          opt.value = key;
          opt.textContent = label;
          style.append(opt);
        });
        let hits = [];
        let shown = 0;
        // Append only new tiles. Existing tiles (and their state) are kept.
        // Filtering always runs against the full catalog before pagination.
        const formatCount = (n) => n.toLocaleString(document.documentElement.lang || 'en');
        const append = (loadMore = false) => {
          const before = shown;
          const sel = picked();
          const batch = document.createDocumentFragment();
          hits.slice(shown, shown + PAGE_SIZE).forEach(([name, row]) => {
            const li = document.createElement('li');
            const b = document.createElement('button');
            b.type = 'button';
            b.dataset.name = name;
            b.setAttribute('aria-pressed', sel.has(name) ? 'true' : 'false');
            const g = document.createElement('span');
            g.className = `meck-fa meck-fa--${style.value || row[2][0]}`;
            g.setAttribute('aria-hidden', 'true');
            g.textContent = String.fromCodePoint(parseInt(row[1], 16));
            const n = document.createElement('span');
            n.className = 'meck-fa-picker__name';
            n.textContent = row[0];
            b.append(g, n);
            li.append(b);
            batch.append(li);
          });
          const firstNew = batch.querySelector('button');
          list.append(batch);
          shown = Math.min(shown + PAGE_SIZE, hits.length);
          more.hidden = shown >= hits.length;
          // Move focus before updating the ONE browse status region. Keep the
          // count and loaded message together (no second live region or
          // Drupal.announce(), which would announce the same count twice).
          if (loadMore && firstNew) {
            firstNew.focus();
          }
          const args = { '@shown': formatCount(shown), '@total': formatCount(hits.length) };
          count.textContent = loadMore
            ? Drupal.formatPlural(shown - before, '1 more icon loaded. Showing @shown of @total.', '@count more icons loaded. Showing @shown of @total.', args)
            : Drupal.t('Showing @shown of @total icons.', args);
        };
        const draw = () => {
          const term = q.value.trim().toLowerCase();
          const sel = picked();
          hits = icons.filter(([name, row]) => {
            const match = !term || name.includes(term) || String(row[0]).toLowerCase().includes(term) || String(row[3] || '').toLowerCase().includes(term);
            const inStyle = !style.value || row[2].includes(style.value);
            const inList = !onList.value || (onList.value === 'on' ? sel.has(name) : !sel.has(name));
            return match && inStyle && inList;
          });
          shown = 0;
          list.replaceChildren();
          append();
        };
        // Focus stays on the first new tile even on the last batch, when the
        // Load more button hides. Search/filter redraws never steal focus.
        more.addEventListener('click', () => append(true));
        style.addEventListener('change', draw);
        onList.addEventListener('change', draw);
        list.addEventListener('click', (e) => {
          const b = e.target.closest('button[data-name]');
          if (!b) {
            return;
          }
          const sel = picked();
          const on = !sel.has(b.dataset.name);
          if (on) {
            sel.add(b.dataset.name);
          } else {
            sel.delete(b.dataset.name);
          }
          area.value = [...sel].sort().join('\n');
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
          sync();
        });
        // A new search starts again at the first 240 matches.
        q.addEventListener('input', draw);
        draw();
        sync();
      });
    },
  };
})(Drupal, once, drupalSettings);
