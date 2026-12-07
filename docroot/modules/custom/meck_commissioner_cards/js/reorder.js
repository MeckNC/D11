/**
 * @file
 * Commissioner cards form: reorder the cards (1.4.0, Mike, Dec. 7, 2026).
 *
 * Each card gets a drag handle and "Move up" / "Move down" buttons. Moving a
 * card moves its whole panel and renumbers every card's Position select, so
 * the saved order is what the editor sees. Without JavaScript the Position
 * selects still work. Every move is announced to screen readers, and focus
 * stays on the button that was used.
 */
(function (Drupal, once) {
  'use strict';

  function rows(list) {
    return [...list.querySelectorAll(':scope > .meck-cc-order__row')];
  }

  function renumber(list) {
    const all = rows(list);
    all.forEach((row, i) => {
      const n = i + 1;
      const select = row.querySelector('select[name$="[weight]"]');
      if (select) {
        select.value = String(n);
      }
      const summary = row.querySelector(':scope > details > summary');
      if (summary) {
        // Only the leading "Card N" text node changes.
        const walker = document.createTreeWalker(summary, NodeFilter.SHOW_TEXT);
        let node = walker.nextNode();
        while (node) {
          if (/Card \d+/.test(node.nodeValue)) {
            node.nodeValue = node.nodeValue.replace(/Card \d+/, Drupal.t('Card @n', { '@n': n }));
            break;
          }
          node = walker.nextNode();
        }
      }
      row.querySelector('.meck-cc-order__up').disabled = i === 0;
      row.querySelector('.meck-cc-order__down').disabled = i === all.length - 1;
      const name = row.dataset.name || Drupal.t('card @n', { '@n': n });
      row.querySelector('.meck-cc-order__up').setAttribute('aria-label', Drupal.t('Move @name up', { '@name': name }));
      row.querySelector('.meck-cc-order__down').setAttribute('aria-label', Drupal.t('Move @name down', { '@name': name }));
    });
  }

  function nameOf(details) {
    const input = details.querySelector('input[name$="[name]"]');
    return input && input.value.trim() ? input.value.trim() : '';
  }

  function announce(row, list) {
    const pos = rows(list).indexOf(row) + 1;
    Drupal.announce(Drupal.t('@name moved to position @pos of @count.', {
      '@name': row.dataset.name || Drupal.t('Card'),
      '@pos': pos,
      '@count': rows(list).length,
    }));
  }

  Drupal.behaviors.meckCommissionerReorder = {
    attach(context) {
      once('meck-cc-order', '[data-meck-cc-order]', context).forEach((list) => {
        list.classList.add('meck-cc-order');
        [...list.querySelectorAll(':scope > details')].forEach((details) => {
          const row = document.createElement('div');
          row.className = 'meck-cc-order__row';
          row.dataset.name = nameOf(details);
          const tools = document.createElement('div');
          tools.className = 'meck-cc-order__tools';
          tools.innerHTML = '<span class="meck-cc-order__handle" draggable="true" title="' + Drupal.t('Drag to reorder') + '" aria-hidden="true"></span>'
            + '<button type="button" class="button button--small meck-cc-order__up">' + Drupal.t('Move up') + '</button>'
            + '<button type="button" class="button button--small meck-cc-order__down">' + Drupal.t('Move down') + '</button>';
          details.before(row);
          row.append(tools, details);
          const input = details.querySelector('input[name$="[name]"]');
          if (input) {
            input.addEventListener('change', () => {
              row.dataset.name = nameOf(details);
              renumber(list);
            });
          }
        });
        // Position selects are set by the buttons; keep them for no-JS.
        list.addEventListener('click', (e) => {
          const up = e.target.closest('.meck-cc-order__up');
          const down = e.target.closest('.meck-cc-order__down');
          if (!up && !down) {
            return;
          }
          const row = e.target.closest('.meck-cc-order__row');
          if (up && row.previousElementSibling) {
            row.previousElementSibling.before(row);
          }
          else if (down && row.nextElementSibling) {
            row.nextElementSibling.after(row);
          }
          renumber(list);
          // Keep focus on the button used; if it just became disabled (top
          // or bottom), move it to the other one.
          const used = up || down;
          const other = row.querySelector(up ? '.meck-cc-order__down' : '.meck-cc-order__up');
          const target = used.disabled ? other : used;
          target.focus();
          announce(row, list);
        });
        // Drag and drop by the handle (mouse); the buttons do the same for
        // keyboard and touch.
        let dragged = null;
        list.addEventListener('dragstart', (e) => {
          const handle = e.target.closest && e.target.closest('.meck-cc-order__handle');
          if (!handle) {
            return;
          }
          dragged = handle.closest('.meck-cc-order__row');
          dragged.classList.add('is-dragging');
          e.dataTransfer.effectAllowed = 'move';
          e.dataTransfer.setData('text/plain', dragged.dataset.name || '');
          e.dataTransfer.setDragImage(dragged, 20, 20);
        });
        list.addEventListener('dragover', (e) => {
          if (!dragged) {
            return;
          }
          const over = e.target.closest('.meck-cc-order__row');
          if (!over || over === dragged) {
            return;
          }
          e.preventDefault();
          const box = over.getBoundingClientRect();
          if (e.clientY < box.top + box.height / 2) {
            over.before(dragged);
          }
          else {
            over.after(dragged);
          }
        });
        list.addEventListener('drop', (e) => {
          if (dragged) {
            e.preventDefault();
          }
        });
        list.addEventListener('dragend', () => {
          if (!dragged) {
            return;
          }
          dragged.classList.remove('is-dragging');
          renumber(list);
          announce(dragged, list);
          dragged = null;
        });
        renumber(list);
      });
    },
  };
})(Drupal, once);
