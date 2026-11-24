/**
 * @file
 * Staff directory: the predictive "Filter people" box, "Organize by" and
 * the division list.
 *
 * The filter box is an ARIA 1.2 combobox (list autocomplete): typing filters
 * the people in this block at once and suggests up to 8 matching names in a
 * listbox. It never searches the website.
 * - Down / Up arrow: move through the suggestions (aria-activedescendant;
 *   focus stays in the box). Alt+Down opens the list.
 * - Enter or a click on a suggestion: shows just that person and moves focus
 *   to their entry.
 * - Escape: closes the list; pressed again, clears the box.
 * Matching ignores case and accents and finds parts of words: every word
 * typed must appear in the name, job title, division, department or location
 * (and the phone and email when the editor turns that on).
 * "Organize by" regroups the people A to Z by last name, by job title or by
 * division, with the same rules as the server. The A to Z links show only
 * letters that have people shown.
 */
((Drupal, once) => {
  const MAX = 8;
  const fold = (s) => (s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  const cmp = (a, b) => (a < b ? -1 : (a > b ? 1 : 0));

  // 1.1.2: Copy email. The button is in the markup but hidden until this runs.
  const copyText = async (text) => {
    if (navigator.clipboard && window.isSecureContext) {
      try {
        await navigator.clipboard.writeText(text);
        return true;
      }
      catch (e) {
        // Fall back below.
      }
    }
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.setAttribute('aria-hidden', 'true');
    ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0;pointer-events:none';
    document.body.append(ta);
    ta.select();
    let ok = false;
    try {
      ok = document.execCommand('copy');
    }
    catch (e) {
      ok = false;
    }
    ta.remove();
    return ok;
  };

  Drupal.behaviors.staffDirectoryCopy = {
    attach(context) {
      once('staff-directory-copy', '[data-sdir-copy]', context).forEach((btn) => {
        const root = btn.closest('[data-sdir]');
        const say = root ? root.querySelector('[data-sdir-say]') : null;
        let timer = 0;
        const tell = (text) => {
          if (say) {
            say.textContent = '';
            setTimeout(() => { say.textContent = text; }, 50);
          }
        };
        btn.hidden = false;
        // 1.1.5: the card reserves room for the pinned button only when it shows.
        const row = btn.closest('.sdir__name-row');
        if (row) {
          row.classList.add('sdir__name-row--copy');
        }
        btn.addEventListener('click', async () => {
          const email = btn.dataset.sdirCopy || '';
          const ok = await copyText(email);
          btn.focus();
          if (!ok) {
            tell(Drupal.t('Could not copy. The email address is @email.', { '@email': email }));
            return;
          }
          tell(Drupal.t('Email copied'));
          // Both icons are in the markup; CSS shows the check while
          // .is-copied is set, so this still works after Font Awesome
          // replaces the icon elements with <svg>.
          btn.classList.add('is-copied');
          btn.dataset.sdirCopied = 'true';
          clearTimeout(timer);
          timer = setTimeout(() => {
            btn.classList.remove('is-copied');
            delete btn.dataset.sdirCopied;
          }, 4000);
        });
      });
    },
  };

  // 1.1.9: single-image photo lightbox (native <dialog> with showModal()).
  // The full image is only requested when the lightbox opens. Esc (the
  // dialog's own cancel), the Close button and a click on the dark backdrop
  // close it; focus goes to Close on open and back to the photo on close.
  // Browsers without <dialog> keep the plain link to the image.
  Drupal.behaviors.staffDirectoryLightbox = {
    attach(context) {
      once('staff-directory-lightbox', '[data-sdir-lightbox]', context).forEach((dlg) => {
        const root = dlg.closest('[data-sdir]');
        if (!root || typeof dlg.showModal !== 'function') {
          return;
        }
        const closeBtn = dlg.querySelector('[data-sdir-lb-close]');
        const figure = dlg.querySelector('[data-sdir-lb-figure]');
        const nameEl = dlg.querySelector('[data-sdir-lb-name]');
        const sepEl = dlg.querySelector('[data-sdir-lb-sep]');
        const titleEl = dlg.querySelector('[data-sdir-lb-title]');
        const html = document.documentElement;
        let img = null;
        let trigger = null;
        const open = (btn) => {
          trigger = btn;
          if (img) {
            img.remove();
          }
          img = document.createElement('img');
          img.className = 'sdir__lb-img';
          img.decoding = 'async';
          img.alt = btn.dataset.alt || Drupal.t('Photo of @name', { '@name': btn.dataset.zoomName || '' });
          if (btn.dataset.w && btn.dataset.h) {
            img.width = Number(btn.dataset.w);
            img.height = Number(btn.dataset.h);
          }
          img.src = btn.dataset.full;
          figure.insertBefore(img, figure.firstChild);
          nameEl.textContent = btn.dataset.zoomName || '';
          titleEl.textContent = btn.dataset.zoomTitle || '';
          sepEl.hidden = !btn.dataset.zoomTitle;
          titleEl.hidden = !btn.dataset.zoomTitle;
          html.classList.add('sdir-lb-lock');
          dlg.showModal();
          closeBtn.focus();
        };
        root.querySelectorAll('a[data-sdir-zoom]').forEach((a) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = a.className;
          Object.assign(btn.dataset, a.dataset);
          btn.dataset.full = a.getAttribute('href');
          while (a.firstChild) {
            btn.appendChild(a.firstChild);
          }
          a.replaceWith(btn);
          btn.addEventListener('click', () => open(btn));
        });
        closeBtn.addEventListener('click', () => dlg.close());
        // The dialog fills the screen; a click on it, not on its contents,
        // is a click on the backdrop.
        dlg.addEventListener('click', (e) => {
          if (e.target === dlg) {
            dlg.close();
          }
        });
        dlg.addEventListener('close', () => {
          html.classList.remove('sdir-lb-lock');
          if (trigger && trigger.isConnected) {
            trigger.focus();
          }
          trigger = null;
        });
      });
    },
  };

  Drupal.behaviors.staffDirectory = {
    attach(context) {
      once('staff-directory', '[data-sdir]', context).forEach((root) => {
        const tools = root.querySelector('[data-sdir-tools]');
        const input = root.querySelector('[data-sdir-q]');
        const lb = root.querySelector('[data-sdir-lb]');
        const clear = root.querySelector('[data-sdir-clear]');
        const orgSel = root.querySelector('[data-sdir-org]');
        const divSel = root.querySelector('[data-sdir-div]');
        const countEl = root.querySelector('[data-sdir-count]');
        const say = root.querySelector('[data-sdir-say]');
        const none = root.querySelector('[data-sdir-none]');
        const az = root.querySelector('[data-sdir-az]');
        const wrap = root.querySelector('[data-sdir-groups]');
        const items = [...root.querySelectorAll('[data-sdir-item]')];
        const total = items.length;
        if (!tools || total < 2) {
          return;
        }
        tools.hidden = false;
        const hay = new Map(items.map((li) => [li, fold(li.dataset.text)]));
        const sub = /^h[1-6]$/.test(root.dataset.sub || '') ? root.dataset.sub : 'h3';
        let org = root.dataset.org || 'name';
        let pick = '';
        let active = -1;
        let options = [];
        let timer = 0;
        let hinted = false;

        const countText = (shown) => (shown === total
          ? Drupal.formatPlural(total, '1 person', '@count people')
          : Drupal.formatPlural(total, 'Showing @shown of 1 person', 'Showing @shown of @count people', { '@shown': shown }));
        const words = () => fold(input ? input.value : '').split(/\s+/).filter(Boolean);
        const matches = (li, ws) => ws.every((w) => hay.get(li).includes(w));
        const inDivision = (li) => !divSel || !divSel.value || li.dataset.divisionKey === divSel.value;

        // Same grouping as StaffDirectoryRenderer::groups().
        const groupOf = (li) => {
          if (org === 'name') {
            const l = li.dataset.letter;
            return { key: l, order: l === '#' ? '~' : l, label: l === '#' ? root.dataset.other : l, anchor: `${root.id}-az-${l === '#' ? 'other' : l.toLowerCase()}` };
          }
          const key = org === 'title' ? li.dataset.titleKey : li.dataset.divisionKey;
          const label = org === 'title' ? li.dataset.title : li.dataset.division;
          return { key, order: key ? `0${key}` : '1', label: key ? label : (org === 'title' ? root.dataset.noTitle : root.dataset.noDivision) };
        };

        const regroup = () => {
          const map = new Map();
          items.forEach((li) => {
            const g = groupOf(li);
            if (!map.has(g.key)) {
              map.set(g.key, { ...g, people: [] });
            }
            map.get(g.key).people.push(li);
          });
          const groups = [...map.values()].sort((a, b) => cmp(a.order, b.order));
          wrap.textContent = '';
          groups.forEach((g, n) => {
            const box = document.createElement('div');
            box.className = 'sdir__group';
            box.setAttribute('data-sdir-group', '');
            const h = document.createElement(sub);
            h.className = 'sdir__group-title';
            h.id = g.anchor || `${root.id}-${org === 'title' ? 't' : 'v'}-${n}`;
            h.tabIndex = -1;
            h.textContent = g.label;
            const ul = document.createElement('ul');
            ul.className = 'sdir__list';
            ul.setAttribute('aria-labelledby', h.id);
            g.people.sort((a, b) => cmp(a.dataset.sort, b.dataset.sort)).forEach((li) => ul.append(li));
            box.append(h, ul);
            wrap.append(box);
          });
          root.dataset.org = org;
        };

        // Letters with people shown are links; the others are plain text.
        const updateAz = () => {
          if (!az) {
            return;
          }
          az.hidden = org !== 'name';
          if (az.hidden) {
            return;
          }
          az.querySelectorAll('li[data-letter]').forEach((li) => {
            const h = document.getElementById(li.dataset.anchor);
            const on = !!h && root.contains(h) && !h.closest('[data-sdir-group]').hidden;
            const cur = li.firstElementChild;
            if (cur && on === (cur.tagName === 'A')) {
              return;
            }
            li.textContent = '';
            if (on) {
              const a = document.createElement('a');
              a.href = `#${li.dataset.anchor}`;
              a.textContent = li.dataset.label;
              li.append(a);
            }
            else {
              const s = document.createElement('span');
              s.className = 'sdir__az-off';
              s.textContent = li.dataset.label;
              const v = document.createElement('span');
              v.className = 'sdir-vh';
              v.textContent = ` ${az.dataset.none}`;
              s.append(v);
              li.append(s);
            }
          });
        };

        const apply = () => {
          const ws = words();
          let shown = 0;
          items.forEach((li) => {
            const ok = (pick ? li.dataset.id === pick : matches(li, ws)) && inDivision(li);
            li.hidden = !ok;
            shown += ok ? 1 : 0;
          });
          root.querySelectorAll('[data-sdir-group]').forEach((g) => {
            g.hidden = !g.querySelector('[data-sdir-item]:not([hidden])');
          });
          if (none) {
            none.hidden = shown > 0;
          }
          countEl.textContent = countText(shown);
          updateAz();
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

        // Text with the typed parts bold and underlined (text nodes only).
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
              m.className = 'sdir__hl';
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
          lb.textContent = '';
          options = [];
          if (!ws.length) {
            close();
            return [];
          }
          const found = items.filter((li) => matches(li, ws) && inDivision(li)).sort((a, b) => cmp(a.dataset.sort, b.dataset.sort));
          found.slice(0, MAX).forEach((li) => {
            const o = document.createElement('li');
            o.id = `${root.id}-o${li.dataset.id}`;
            o.setAttribute('role', 'option');
            o.setAttribute('aria-selected', 'false');
            o.dataset.id = li.dataset.id;
            o.className = 'sdir__option';
            const n = document.createElement('span');
            n.className = 'sdir__opt-name';
            highlight(n, li.dataset.name, ws);
            o.append(n);
            const meta = [li.dataset.title, li.dataset.division].filter(Boolean).join(', ');
            if (meta) {
              const m = document.createElement('span');
              m.className = 'sdir__opt-meta';
              m.append(document.createTextNode(', '));
              highlight(m, meta, ws);
              o.append(m);
            }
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
          input.value = li.dataset.name;
          clear.hidden = false;
          close();
          apply();
          announce(Drupal.t('Showing 1 person: @name.', { '@name': li.dataset.name }));
          // Move to the person; Shift+Tab goes back to the filter box.
          li.tabIndex = -1;
          li.focus();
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
            }
          });
          clear.addEventListener('click', () => reset(true));
        }

        if (divSel) {
          divSel.addEventListener('change', () => {
            const shown = apply();
            if (input && input.value && !pick) {
              suggest();
              close();
            }
            announce(countText(shown) + '.');
          });
        }

        if (orgSel) {
          const reorganize = (speak) => {
            org = ['name', 'title', 'division'].includes(orgSel.value) ? orgSel.value : 'name';
            regroup();
            const shown = apply();
            if (speak) {
              announce(Drupal.t('Organized by @how. @count.', { '@how': orgSel.options[orgSel.selectedIndex].text, '@count': countText(shown) }));
            }
          };
          orgSel.addEventListener('change', () => reorganize(true));
          // The browser may restore an earlier choice on Back, sometimes after this runs.
          const sync = () => {
            if (orgSel.value !== org) {
              reorganize(false);
            }
            if (divSel && divSel.value) {
              apply();
            }
          };
          sync();
          window.addEventListener('pageshow', sync);
          window.addEventListener('load', sync);
        }
        if (divSel && divSel.value) {
          apply();
        }
      });
    },
  };
})(Drupal, once);
