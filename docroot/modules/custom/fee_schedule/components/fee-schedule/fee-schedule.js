/**
 * @file
 * Fee schedule filters: a text filter (every typed word must be in the row
 * or its category) and a category filter. Matches are highlighted, empty
 * categories are hidden, and the count is announced (debounced). Nothing is
 * sent anywhere.
 *
 * Sorting (when on): the Service, Fee and Unit headings become buttons and
 * the sorted column has aria-sort. Rows are sorted inside each category, so
 * the category grouping stays. Fees sort by amount ("$1,250.00" is 1250,
 * "Free" and "No charge" are 0); fees without a number and empty cells go
 * last. A narrow-screen "Sort by" drop-down (the headings are hidden there)
 * stays in step. The new order is announced in a polite status message.
 *
 * Print (when on): the Print button hides the rest of the page for the
 * print-out (marks the block's ancestors' siblings) and calls
 * window.print(); the print style sheet shows every row and repeats the
 * column headings on each page.
 */
((Drupal, once) => {
  const DIACRITICS = /[\u0300-\u036f]/g;
  const fold = (s) => {
    let out = '';
    for (const ch of s) {
      const f = ch.normalize('NFD').replace(DIACRITICS, '').toLowerCase();
      out += f.length === ch.length ? f : ch;
    }
    return out;
  };
  const unmark = (root) => {
    root.querySelectorAll('mark.fee__mark').forEach((m) => {
      const parent = m.parentNode;
      parent.replaceChild(document.createTextNode(m.textContent), m);
      parent.normalize();
    });
  };
  const mark = (el, words) => {
    const node = el.firstChild;
    if (!node || node.nodeType !== Node.TEXT_NODE || el.childNodes.length !== 1) {
      return;
    }
    const text = node.nodeValue;
    const folded = fold(text);
    const ranges = [];
    words.forEach((w) => {
      let i = folded.indexOf(w);
      while (i !== -1) {
        ranges.push([i, i + w.length]);
        i = folded.indexOf(w, i + w.length);
      }
    });
    if (!ranges.length) {
      return;
    }
    ranges.sort((a, b) => a[0] - b[0]);
    const merged = [];
    ranges.forEach((r) => {
      const last = merged[merged.length - 1];
      if (last && r[0] <= last[1]) {
        last[1] = Math.max(last[1], r[1]);
      } else {
        merged.push(r.slice());
      }
    });
    const frag = document.createDocumentFragment();
    let pos = 0;
    merged.forEach(([a, b]) => {
      if (a > pos) {
        frag.appendChild(document.createTextNode(text.slice(pos, a)));
      }
      const m = document.createElement('mark');
      m.className = 'fee__mark';
      m.textContent = text.slice(a, b);
      frag.appendChild(m);
      pos = b;
    });
    if (pos < text.length) {
      frag.appendChild(document.createTextNode(text.slice(pos)));
    }
    el.replaceChild(frag, node);
  };

  const CELL = { service: '.fee__service', fee: '.fee__fee', unit: '.fee__unit' };
  const FREE = /^(free|no charge|no fee)\b/i;

  // An amount from fee text: "$1,250.00 per permit" is 1250. NULL when the
  // text has no number.
  const amount = (text) => {
    const t = text.trim();
    if (FREE.test(t)) {
      return 0;
    }
    const m = t.replace(/[$,\s]/g, '').match(/-?\d+(?:\.\d+)?/);
    return m ? parseFloat(m[0]) : null;
  };

  const cellText = (tr, key) => {
    const cell = tr.querySelector(CELL[key]);
    if (!cell || cell.classList.contains('fee__cell--empty')) {
      return '';
    }
    const v = cell.querySelector('[data-fee-text]');
    return (v ? v.textContent : cell.textContent).trim();
  };

  const setupSort = (root) => {
    const buttons = [...root.querySelectorAll('[data-fee-sort]')];
    if (!buttons.length) {
      return;
    }
    const select = root.querySelector('[data-fee-sortsel]');
    const status = root.querySelector('[data-fee-sort-status]');
    const collator = new Intl.Collator(document.documentElement.lang || undefined, { numeric: true, sensitivity: 'base' });
    const bodies = [...root.querySelectorAll('[data-fee-group]')];
    bodies.forEach((tb) => {
      [...tb.querySelectorAll('[data-fee-row]')].forEach((tr, i) => {
        tr.dataset.feeIdx = String(i);
      });
    });
    const labels = {};
    buttons.forEach((b) => {
      labels[b.dataset.feeSort] = b.querySelector('.fee__sort-label').textContent.trim();
    });
    let current = { key: '', dir: '' };

    const announce = (key, dir) => {
      if (!status) {
        return;
      }
      let text;
      if (!key) {
        text = Drupal.t('Sorted in the original order');
      } else if (key === 'fee') {
        text = dir === 'ascending' ? Drupal.t('Sorted by @col, low to high', { '@col': labels[key] }) : Drupal.t('Sorted by @col, high to low', { '@col': labels[key] });
      } else {
        text = dir === 'ascending' ? Drupal.t('Sorted by @col, A to Z', { '@col': labels[key] }) : Drupal.t('Sorted by @col, Z to A', { '@col': labels[key] });
      }
      // Clear first so the same message is announced again.
      status.textContent = '';
      setTimeout(() => {
        status.textContent = text;
      }, 100);
    };

    const sort = (key, dir, say) => {
      current = { key, dir };
      const button = buttons.find((b) => b.dataset.feeSort === key);
      const numeric = button && button.dataset.feeKind === 'number';
      bodies.forEach((tb) => {
        const rows = [...tb.querySelectorAll('[data-fee-row]')];
        const keyed = rows.map((tr) => {
          const text = key ? cellText(tr, key) : '';
          return { tr, idx: Number(tr.dataset.feeIdx), text, num: numeric ? amount(text) : null };
        });
        keyed.sort((a, b) => {
          if (!key) {
            return a.idx - b.idx;
          }
          let r = 0;
          if (numeric) {
            // Numbers first (in order), then text without a number, then empty.
            const ra = a.num !== null ? 0 : (a.text ? 1 : 2);
            const rb = b.num !== null ? 0 : (b.text ? 1 : 2);
            if (ra !== rb) {
              return ra - rb;
            }
            r = ra === 0 ? a.num - b.num : collator.compare(a.text, b.text);
          } else {
            if (!a.text !== !b.text) {
              return a.text ? -1 : 1;
            }
            r = collator.compare(a.text, b.text);
          }
          if (dir === 'descending') {
            r = -r;
          }
          return r || a.idx - b.idx;
        });
        keyed.forEach((k) => tb.appendChild(k.tr));
      });
      buttons.forEach((b) => {
        const th = b.closest('th');
        if (b.dataset.feeSort === key) {
          th.setAttribute('aria-sort', dir);
        } else {
          th.removeAttribute('aria-sort');
        }
      });
      if (select) {
        select.value = key ? `${key}:${dir}` : '';
      }
      if (say) {
        announce(key, dir);
      }
    };

    buttons.forEach((b) => {
      b.hidden = false;
      const plain = b.parentNode.querySelector('[data-fee-sort-plain]');
      if (plain) {
        plain.remove();
      }
      b.addEventListener('click', () => {
        const key = b.dataset.feeSort;
        const dir = current.key === key && current.dir === 'ascending' ? 'descending' : 'ascending';
        sort(key, dir, true);
      });
    });
    if (select) {
      select.addEventListener('change', () => {
        const [key, dir] = select.value ? select.value.split(':') : ['', ''];
        sort(key, dir, true);
      });
      // A value the browser restored (back button).
      if (select.value) {
        const [key, dir] = select.value.split(':');
        sort(key, dir, false);
      }
    }
  };

  const setupPrint = (root) => {
    const button = root.querySelector('[data-fee-print]');
    if (!button) {
      return;
    }
    const ATTR = 'data-fee-print-hide';
    const cleanup = () => {
      document.querySelectorAll(`[${ATTR}]`).forEach((el) => el.removeAttribute(ATTR));
      document.documentElement.classList.remove('fee-print-only');
      root.classList.remove('fee--printing');
    };
    button.addEventListener('click', () => {
      cleanup();
      // Hide everything on the page except this block and its ancestors.
      let el = root;
      while (el && el.parentElement && el !== document.body) {
        [...el.parentElement.children].forEach((sib) => {
          if (sib !== el && !/^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(sib.tagName)) {
            sib.setAttribute(ATTR, '');
          }
        });
        el = el.parentElement;
      }
      document.documentElement.classList.add('fee-print-only');
      root.classList.add('fee--printing');
      window.addEventListener('afterprint', cleanup, { once: true });
      window.print();
    });
  };

  // 1.5.0: "Printed December 11, 2026." on paper, today's date.
  const setupPrinted = (root) => {
    const line = root.querySelector('[data-fee-printed-line]');
    const out = root.querySelector('[data-fee-printed]');
    if (!line || !out) {
      return;
    }
    const stamp = () => {
      out.textContent = new Date().toLocaleDateString(document.documentElement.lang || 'en-US', { year: 'numeric', month: 'long', day: 'numeric' });
      line.hidden = false;
    };
    stamp();
    window.addEventListener('beforeprint', stamp);
  };

  Drupal.behaviors.feeSchedule = {
    attach(context) {
      once('fee-schedule', '[data-fee]', context).forEach((root) => {
        setupPrinted(root);
        const bar = root.querySelector('[data-fee-bar]');
        if (bar) {
          bar.hidden = false;
        }
        setupFilter(root);
        setupSort(root);
        setupPrint(root);
      });
    },
  };

  function setupFilter(root) {
    const tools = root.querySelector('[data-fee-tools]');
    if (!tools) {
      return;
    }
    const input = root.querySelector('[data-fee-q]');
    const cat = root.querySelector('[data-fee-cat]');
    const clear = root.querySelector('[data-fee-clear]');
    const count = root.querySelector('[data-fee-count]');
    const none = root.querySelector('[data-fee-none]');
    const groups = [...root.querySelectorAll('[data-fee-group]')];
    const total = Number(root.dataset.feeTotal) || root.querySelectorAll('[data-fee-row]').length;
    const rows = [...root.querySelectorAll('[data-fee-row]')].map((tr) => {
      const group = tr.closest('[data-fee-group]');
      const head = group.querySelector('.fee__group');
      // 1.5.0: rows read from a CSV file are one group; each carries its
      // service area in data-fee-cat.
      return { tr, group: tr.dataset.feeCat || group.dataset.feeGroup, text: fold(`${tr.textContent} ${head ? head.textContent : ''}`) };
    });
    let timer = 0;
    const say = (shown, q, catName) => {
      let text;
      if (!q && !catName) {
        text = Drupal.formatPlural(total, 'Showing 1 fee', 'Showing all @count fees');
      } else if (q && catName) {
        text = Drupal.formatPlural(total, 'Showing @shown of 1 fee matching “@q” in @cat', 'Showing @shown of @count fees matching “@q” in @cat', { '@shown': shown, '@q': q, '@cat': catName });
      } else if (q) {
        text = Drupal.formatPlural(total, 'Showing @shown of 1 fee matching “@q”', 'Showing @shown of @count fees matching “@q”', { '@shown': shown, '@q': q });
      } else {
        text = Drupal.formatPlural(total, 'Showing @shown of 1 fee in @cat', 'Showing @shown of @count fees in @cat', { '@shown': shown, '@cat': catName });
      }
      count.textContent = text;
    };
    const apply = () => {
      const q = input ? input.value.trim().replace(/\s+/g, ' ') : '';
      const words = fold(q).split(' ').filter(Boolean);
      const c = cat ? cat.value : '';
      const catName = c && cat ? cat.options[cat.selectedIndex].text : '';
      let shown = 0;
      rows.forEach((r) => {
        const show = (!c || r.group === c) && words.every((w) => r.text.includes(w));
        r.tr.hidden = !show;
        unmark(r.tr);
        if (show) {
          shown += 1;
          if (words.length) {
            r.tr.querySelectorAll('[data-fee-text]').forEach((el) => mark(el, words));
          }
        }
      });
      groups.forEach((g) => {
        g.hidden = !g.querySelector('[data-fee-row]:not([hidden])');
      });
      none.hidden = shown > 0;
      clearTimeout(timer);
      timer = setTimeout(() => say(shown, q, catName), 250);
    };
    tools.hidden = false;
    count.hidden = false;
    if (input) {
      input.addEventListener('input', apply);
    }
    if (cat) {
      cat.addEventListener('change', apply);
    }
    clear.addEventListener('click', () => {
      if (input) {
        input.value = '';
      }
      if (cat) {
        cat.value = '';
      }
      apply();
      (input || cat).focus();
    });
    // Values the browser restored (back button).
    if ((input && input.value) || (cat && cat.value)) {
      apply();
    }
  }
})(Drupal, once);
