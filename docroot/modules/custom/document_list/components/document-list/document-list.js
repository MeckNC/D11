/**
 * @file
 * Document list: the predictive "Filter documents" box, category and sort.
 *
 * The filter box is an ARIA 1.2 combobox (list autocomplete): typing filters
 * the documents in this block at once and shows up to 8 matching titles in
 * a listbox. It never searches the website.
 * - Down / Up arrow: move through the suggestions (aria-activedescendant;
 *   focus stays in the box). Alt+Down opens the list.
 * - Enter or a click on a suggestion: shows just that document and closes
 *   the list.
 * - Escape: closes the list; pressed again, clears the box.
 * Matching ignores case and accents and finds parts of words: every word
 * typed must appear in the title, category, description or file type.
 * One polite status line announces the result after typing pauses.
 */
((Drupal, once) => {
  const MAX = 8;
  const fold = (s) => (s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

  Drupal.behaviors.documentList = {
    attach(context) {
      // File icons (cards since 1.1.0, the List style since 1.3.0) use the
      // theme's Font Awesome. When it is found (an <svg> from the kit, or the
      // webfont on the <i>), the section gets "docl--fa"; otherwise each
      // document keeps a small file-type tile.
      once('document-list-fa', '[data-docl]', context).forEach((root) => {
        const check = () => {
          const i = root.querySelector('.docl__fi i');
          // 1.6.0: Meck Font Awesome icons are drawn from the start (their
          // box keeps its size while the font loads).
          const found = root.querySelector('.docl__fi .meck-fa')
            || root.querySelector('.docl__fi svg')
            || (i && /font awesome/i.test(getComputedStyle(i, '::before').getPropertyValue('font-family'))
              && getComputedStyle(i, '::before').getPropertyValue('content') !== 'none');
          root.classList.toggle('docl--fa', !!found);
        };
        check();
        window.setTimeout(check, 300);
        window.addEventListener('load', check, { once: true });
        // The icon webfont may load later (or the kit swaps <i> for <svg>).
        if (document.fonts && document.fonts.addEventListener) {
          document.fonts.addEventListener('loadingdone', check);
        }
      });
      once('document-list', '[data-docl]', context).forEach((root) => {
        const tools = root.querySelector('[data-docl-tools]');
        const input = root.querySelector('[data-docl-q]');
        const lb = root.querySelector('[data-docl-lb]');
        const clear = root.querySelector('[data-docl-clear]');
        const cat = root.querySelector('[data-docl-cat]');
        const sortSel = root.querySelector('[data-docl-sort]');
        const countEl = root.querySelector('[data-docl-count]');
        const say = root.querySelector('[data-docl-say]');
        const none = root.querySelector('[data-docl-none]');
        const items = [...root.querySelectorAll('[data-docl-item]')];
        const total = items.length;
        // 1.7.0: a large DAM collection shows pageSize documents first, then
        // a "Show more" button. Without JavaScript every document shows.
        const pageSize = Number(root.dataset.pageSize || 0);
        const more = root.querySelector('[data-docl-more]');
        let limit = pageSize;
        if (total < 2) {
          return;
        }
        if (tools) {
          tools.hidden = false;
        }
        const hay = new Map(items.map((li) => [li, fold(li.dataset.text)]));
        let pick = '';
        let active = -1;
        let options = [];
        let timer = 0;
        let hinted = false;

        const countText = (shown) => (shown === total
          ? Drupal.formatPlural(total, '1 document', '@count documents')
          : Drupal.formatPlural(total, 'Showing @shown of 1 document', 'Showing @shown of @count documents', { '@shown': shown }));
        const words = () => fold(input ? input.value : '').split(/\s+/).filter(Boolean);
        const matches = (li, ws) => ws.every((w) => hay.get(li).includes(w));

        const apply = () => {
          const ws = words();
          const c = cat ? cat.value : '';
          let shown = 0;
          let matched = 0;
          // In page order (after a sort), so "the first 25" are the ones seen.
          root.querySelectorAll('[data-docl-item]').forEach((li) => {
            const ok = (pick ? li.dataset.id === pick : matches(li, ws)) && (!c || li.dataset.cat === c);
            matched += ok ? 1 : 0;
            const show = ok && (!pageSize || matched <= limit);
            li.hidden = !show;
            shown += show ? 1 : 0;
          });
          if (more) {
            const left = matched - shown;
            more.hidden = left <= 0;
            more.textContent = Drupal.formatPlural(Math.min(pageSize, left), 'Show 1 more document', 'Show @count more documents');
            more.setAttribute('aria-describedby', countEl.id);
          }
          root.querySelectorAll('[data-docl-group]').forEach((g) => {
            g.hidden = !g.querySelector('[data-docl-item]:not([hidden])');
          });
          if (none) {
            none.hidden = shown > 0;
          }
          countEl.textContent = countText(shown);
          return shown;
        };

        const announce = (text, delay = 0) => {
          clearTimeout(timer);
          timer = setTimeout(() => {
            // Clear first so the same words are read again.
            say.textContent = '';
            setTimeout(() => { say.textContent = text; }, 50);
          }, delay);
        };

        const setActive = (i) => {
          active = i;
          options.forEach((o, n) => o.setAttribute('aria-selected', n === i ? 'true' : 'false'));
          if (i >= 0 && options[i]) {
            input.setAttribute('aria-activedescendant', options[i].id);
            options[i].scrollIntoView({ block: 'nearest' });
          }
          else {
            input.removeAttribute('aria-activedescendant');
          }
        };

        const close = () => {
          if (!lb) {
            return;
          }
          lb.hidden = true;
          input.setAttribute('aria-expanded', 'false');
          setActive(-1);
        };

        // Suggestion text with the typed parts underlined (text nodes only).
        const highlight = (el, text, ws) => {
          const f = fold(text);
          const marks = new Array(text.length).fill(false);
          ws.forEach((w) => {
            let at = f.indexOf(w);
            while (at > -1) {
              for (let k = at; k < at + w.length; k += 1) marks[k] = true;
              at = f.indexOf(w, at + w.length);
            }
          });
          let k = 0;
          while (k < text.length) {
            const on = marks[k];
            let j = k;
            while (j < text.length && marks[j] === on) j += 1;
            const part = text.slice(k, j);
            if (on) {
              const m = document.createElement('span');
              m.className = 'docl__hl';
              m.textContent = part;
              el.append(m);
            }
            else {
              el.append(document.createTextNode(part));
            }
            k = j;
          }
        };

        const suggest = () => {
          if (!lb) {
            return [];
          }
          const ws = words();
          const c = cat ? cat.value : '';
          lb.textContent = '';
          options = [];
          if (!ws.length) {
            close();
            return [];
          }
          const found = items.filter((li) => matches(li, ws) && (!c || li.dataset.cat === c));
          found.slice(0, MAX).forEach((li) => {
            const o = document.createElement('li');
            o.id = `${root.id}-o${li.dataset.id}`;
            o.setAttribute('role', 'option');
            o.setAttribute('aria-selected', 'false');
            o.dataset.id = li.dataset.id;
            o.className = 'docl__option';
            highlight(o, li.dataset.title, ws);
            lb.append(o);
            options.push(o);
          });
          lb.hidden = !options.length;
          input.setAttribute('aria-expanded', options.length ? 'true' : 'false');
          setActive(-1);
          return found;
        };

        const choose = (o) => {
          const li = items.find((x) => x.dataset.id === o.dataset.id);
          if (!li) {
            return;
          }
          pick = li.dataset.id;
          input.value = li.dataset.title;
          clear.hidden = false;
          close();
          apply();
          announce(Drupal.t('Showing 1 document: @title.', { '@title': li.dataset.title }));
        };

        const reset = (focusBox) => {
          input.value = '';
          pick = '';
          clear.hidden = true;
          close();
          const shown = apply();
          announce(Drupal.t('Filter cleared. @count', { '@count': countText(shown) }));
          if (focusBox) {
            input.focus();
          }
        };

        if (input) {
          input.addEventListener('input', () => {
            pick = '';
            limit = pageSize;
            clear.hidden = input.value === '';
            const shown = apply();
            const found = suggest();
            if (!input.value.trim()) {
              announce(countText(shown), 600);
              return;
            }
            let text = shown
              ? Drupal.formatPlural(Math.min(found.length, MAX), '1 suggestion.', '@count suggestions.') + ' ' + countText(shown) + '.'
              : (none ? none.textContent.trim() : '');
            if (shown && !hinted) {
              text += ' ' + Drupal.t('Use the up and down arrow keys to choose one.');
              hinted = true;
            }
            announce(text, 600);
          });
          input.addEventListener('keydown', (e) => {
            const open = !lb.hidden;
            if (e.key === 'ArrowDown') {
              e.preventDefault();
              if (!open) {
                suggest();
                if (e.altKey) {
                  return;
                }
              }
              if (options.length) {
                setActive(active < options.length - 1 ? active + 1 : 0);
              }
            }
            else if (e.key === 'ArrowUp') {
              if (open && options.length) {
                e.preventDefault();
                setActive(active > 0 ? active - 1 : options.length - 1);
              }
            }
            else if (e.key === 'Enter') {
              if (open && active >= 0) {
                e.preventDefault();
                choose(options[active]);
              }
            }
            else if (e.key === 'Escape') {
              if (open) {
                e.preventDefault();
                close();
              }
              else if (input.value) {
                e.preventDefault();
                reset(false);
              }
            }
            else if (e.key === 'Tab') {
              close();
            }
          });
          input.addEventListener('blur', () => { setTimeout(() => { if (document.activeElement !== input) close(); }, 150); });
          lb.addEventListener('mousedown', (e) => e.preventDefault());
          lb.addEventListener('click', (e) => {
            const o = e.target.closest('[role="option"]');
            if (o) {
              choose(o);
              input.focus();
            }
          });
          clear.addEventListener('click', () => reset(true));
        }

        if (cat) {
          cat.addEventListener('change', () => {
            limit = pageSize;
            const shown = apply();
            if (input && input.value && !pick) {
              suggest();
              close();
            }
            announce(countText(shown) + '.');
          });
        }

        if (sortSel) {
          const by = {
            title: (a, b) => a.dataset.title.localeCompare(b.dataset.title, undefined, { numeric: true, sensitivity: 'base' }),
            newest: (a, b) => b.dataset.date.localeCompare(a.dataset.date) || by.title(a, b),
            oldest: (a, b) => a.dataset.date.localeCompare(b.dataset.date) || by.title(a, b),
            manual: (a, b) => Number(a.dataset.order) - Number(b.dataset.order),
            // 1.1.0: category A to Z, ties by title A to Z; no category last.
            category: (a, b) => (!a.dataset.cat - !b.dataset.cat)
              || a.dataset.cat.localeCompare(b.dataset.cat, undefined, { numeric: true, sensitivity: 'base' })
              || by.title(a, b),
          };
          sortSel.addEventListener('change', () => {
            const fn = by[sortSel.value] || by.manual;
            root.querySelectorAll('.docl__list').forEach((ul) => {
              [...ul.children].sort(fn).forEach((li) => ul.append(li));
            });
            if (pageSize) {
              apply();
            }
            announce(Drupal.t('Sorted by @how.', { '@how': sortSel.options[sortSel.selectedIndex].text }));
          });
        }

        // 1.7.0: "Show more": the next documents appear, focus moves to the
        // first of them and the new count is announced.
        if (more && pageSize) {
          more.addEventListener('click', () => {
            const before = new Set(items.filter((li) => !li.hidden));
            limit += pageSize;
            const shown = apply();
            const first = [...root.querySelectorAll('[data-docl-item]')].find((li) => !li.hidden && !before.has(li));
            const link = first && first.querySelector('a');
            if (link) {
              link.focus();
            }
            announce(countText(shown) + '.');
          });
          apply();
        }
      });
    },
  };
})(Drupal, once);
