/**
 * @file
 * Meck budget book: column sorting on wide screens, and the agency card
 * filter and three-way sort (By service area, A–Z, Largest).
 * Everything works without this file; it only adds conveniences.
 */
(function (Drupal, once) {
  'use strict';

  function cellValue(row, i) {
    const cell = row.children[i];
    if (!cell) {
      return '';
    }
    const t = cell.textContent.trim();
    const n = t.replace(/[$,%¢M+\s]/g, '');
    return n !== '' && !isNaN(n) ? parseFloat(n) : t.toLowerCase();
  }

  Drupal.behaviors.mbbSort = {
    attach(context) {
      once('mbb-sort', 'table.mbb-sortable', context).forEach((table) => {
        const body = table.tBodies[0];
        // 1.5.4: a two-row header marks its column headers with data-col
        // (the year row above them has no sort buttons).
        const marked = table.tHead ? Array.from(table.tHead.querySelectorAll('th[data-col]')) : [];
        const heads = marked.length ? marked : (table.tHead ? Array.from(table.tHead.rows[0].cells) : []);
        heads.forEach((th, n) => {
          const i = marked.length ? Number(th.dataset.col) : n;
          const nodes = Array.from(th.childNodes);
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'mbb-sort';
          btn.innerHTML = '<span></span><span class="fa-solid fa-sort" aria-hidden="true"></span>';
          const plain = document.createElement('span');
          plain.className = 'mbb-sort-label';
          nodes.forEach((node) => {
            btn.firstChild.append(node.cloneNode(true));
            plain.append(node);
          });
          th.append(btn, plain);
          btn.addEventListener('click', () => {
            const asc = th.getAttribute('aria-sort') !== 'ascending';
            heads.forEach((h) => {
              h.removeAttribute('aria-sort');
              const ic = h.querySelector('.mbb-sort .fa-solid');
              if (ic) {
                ic.className = 'fa-solid fa-sort';
              }
            });
            th.setAttribute('aria-sort', asc ? 'ascending' : 'descending');
            btn.lastChild.className = 'fa-solid ' + (asc ? 'fa-sort-up' : 'fa-sort-down');
            const rows = Array.from(body.rows);
            rows.sort((a, b) => {
              const x = cellValue(a, i);
              const y = cellValue(b, i);
              const r = typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y));
              return asc ? r : -r;
            });
            rows.forEach((r) => body.appendChild(r));
          });
        });
      });
    },
  };

  // Agency cards: filter by name and a three-way sort toggle. "By service
  // area" (data-sort="group") is the grouped view the server renders and the
  // default; "A–Z" and "Largest" move every card into one flat list.
  Drupal.behaviors.mbbAgencyGrid = {
    attach(context) {
      once('mbb-agrid', '[data-mbb-agrid]', context).forEach((sec) => {
        const tools = sec.querySelector('.mbb-agrid__tools');
        const input = tools.querySelector('input[type=search]');
        const status = tools.querySelector('[role=status]');
        const btns = [...tools.querySelectorAll('[data-sort]')];
        const groups = [...sec.querySelectorAll('[data-group]')];
        const flatWrap = sec.querySelector('.mbb-agrid-flatwrap');
        const flat = flatWrap.querySelector('.mbb-agrid--flat');
        const flatH = flatWrap.querySelector('[data-az]');
        const none = sec.querySelector('.mbb-agrid__none');
        const cards = groups.flatMap((g) => [...g.querySelectorAll('li')].map((li) => ({ li, home: li.parentElement })));
        const norm = (t) => t.toLowerCase().replace(/[’']/g, "'");
        const byName = (a, b) => a.li.dataset.name.localeCompare(b.li.dataset.name);
        const first = (btns.find((x) => x.getAttribute('aria-pressed') === 'true') || btns[0]).dataset.sort;
        let sort = first;
        let said = '';
        tools.hidden = false;
        const run = (announce) => {
          const t = norm(input.value.trim());
          let n = 0;
          cards.forEach((c) => {
            const hit = !t || norm(c.li.dataset.name).includes(t);
            c.li.hidden = !hit;
            n += hit ? 1 : 0;
          });
          if (sort === 'group') {
            cards.forEach((c) => c.home.append(c.li));
            flatWrap.hidden = true;
            groups.forEach((g) => { g.hidden = ![...g.querySelectorAll('li')].some((li) => !li.hidden); });
          }
          else {
            const list = [...cards].sort(sort === 'size'
              ? (a, b) => (parseFloat(b.li.dataset.total) - parseFloat(a.li.dataset.total)) || byName(a, b)
              : byName);
            list.forEach((c) => flat.append(c.li));
            if (flatH) { flatH.textContent = flatH.dataset[sort === 'size' ? 'size' : 'az']; }
            else { flat.setAttribute('aria-label', Drupal.t(sort === 'size' ? 'All departments, largest budget first' : 'All departments, A to Z')); }
            groups.forEach((g) => { g.hidden = true; });
            flatWrap.hidden = n === 0;
          }
          none.hidden = n > 0;
          const cur = btns.find((x) => x.dataset.sort === sort);
          let msg = Drupal.t('Showing @n of @t departments', { '@n': n, '@t': cards.length });
          if (announce && cur) { msg += ', ' + cur.dataset.say; }
          // Only rewrite the live region when the words change.
          if (msg !== said) { status.textContent = msg; said = msg; }
        };
        const pick = (s, announce) => {
          sort = s;
          btns.forEach((x) => x.setAttribute('aria-pressed', x.dataset.sort === s ? 'true' : 'false'));
          run(announce);
        };
        let tm;
        input.addEventListener('input', () => { clearTimeout(tm); tm = setTimeout(() => run(false), 120); });
        btns.forEach((b) => b.addEventListener('click', () => pick(b.dataset.sort, true)));
        // Arrow keys move between the sort buttons (Tab still reaches each).
        tools.querySelector('.mbb-seg').addEventListener('keydown', (e) => {
          const i = btns.indexOf(document.activeElement);
          if (i < 0) { return; }
          const k = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
          const j = k ? (i + k + btns.length) % btns.length : (e.key === 'Home' ? 0 : (e.key === 'End' ? btns.length - 1 : -1));
          if (j < 0) { return; }
          e.preventDefault();
          btns[j].focus();
        });
        // A link to a focus-area group (for example /budget#mbb-ag-...) needs
        // the grouped view, so switch back to it before the browser jumps.
        const needsGroups = (hash) => {
          if (sort === 'group' || !hash || hash.length < 2) { return false; }
          let el = null;
          try { el = document.getElementById(decodeURIComponent(hash.slice(1))); }
          catch (e) { return false; }
          return !!(el && sec.contains(el) && groups.some((g) => g.contains(el)));
        };
        document.addEventListener('click', (e) => {
          const a = e.target.closest && e.target.closest('a[href*="#"]');
          if (a && a.pathname === location.pathname && needsGroups(a.hash)) { input.value = ''; pick('group', false); }
        }, true);
        window.addEventListener('hashchange', () => {
          if (needsGroups(location.hash)) {
            input.value = '';
            pick('group', false);
            const el = document.getElementById(decodeURIComponent(location.hash.slice(1)));
            if (el) { el.scrollIntoView(); }
          }
        });
        window.addEventListener('beforeprint', () => { if (input.value || sort !== first) { input.value = ''; pick(first, false); } });
      });
    },
  };
  /**
   * 1.4.2: one H1. When the Budget book prints the page's H1 but the theme
   * still shows another visible H1 outside the book (a title banner the
   * module could not remove), the book title becomes a level 2 heading for
   * screen readers (role="heading" aria-level="2"), so the page keeps one
   * H1. The look does not change.
   */
  Drupal.behaviors.mbbOneH1 = {
    attach(context) {
      once('mbb-one-h1', 'h1.mbb-title', context).forEach((own) => {
        const other = Array.from(document.querySelectorAll('h1')).find((h) => h !== own
          && !h.closest('.mbb, .mbb-wrap') && h.getClientRects().length && h.getBoundingClientRect().width > 1
          && getComputedStyle(h).visibility !== 'hidden' && h.textContent.trim() !== '');
        if (other) {
          own.setAttribute('role', 'heading');
          own.setAttribute('aria-level', '2');
          own.classList.add('mbb-title--demoted');
        }
      });
    },
  };

  /**
   * 1.8.6: accordion tables (Budget by agency and program, Program funding
   * choice matrix). Groups are departments or quadrants (Spec collapse).
   *
   * Each department's tbody (.mbb-acc) opens and closes on its own; opening
   * one never closes another. Closed, it shows one button row (chevron,
   * name, program count and, on phones, Total cost) and, on wide screens,
   * its "Department total" row. A department with one program
   * (.mbb-acc--single) shows its total closed and its one program open. On
   * phones the table's grand Total (tfoot) folds too: closed, one line with
   * Total cost. Above the table: "Find a department" (a
   * name or a program name; a program match opens its department) and
   * "Expand all departments". A link to a row in a closed department, or
   * printing, opens it. Focus and toggled rows are kept clear of the sticky
   * Contents bar (WCAG 2.4.11). Without this file every row shows.
   */
  const CHEVRON = '<svg class="mbb-acc__ico" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">'
    + '<path d="M5.5 2.5 11 8l-5.5 5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  // Bottom edge of whatever is stuck to the top of the window (the site
  // header and the phone Contents bar).
  function stuckBottom() {
    let b = 0;
    document.querySelectorAll('.mbb__mbar, [data-mbb-sticky]').forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.height && r.top <= 1 + b && getComputedStyle(el).position === 'sticky') {
        b = Math.max(b, r.bottom);
      }
    });
    const v = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--mbb-top')) || 0;
    return Math.max(b, v);
  }

  function keepClear(el) {
    const limit = stuckBottom() + 8;
    const top = el.getBoundingClientRect().top;
    if (top < limit) {
      window.scrollBy(0, top - limit);
    }
  }

  /**
   * A phone-only toggle in a row header (th): the th keeps its text in a
   * plain span (shown on wide screens) and gains a button (shown only when
   * the table is stacked cards) with the chevron, the name, an optional
   * second line and the row's key figure. Returns the button.
   */
  function phoneToggle(th, target, name, sub, amt, amtLabel) {
    const plain = document.createElement('span');
    plain.className = 'mbb-acc__plain';
    while (th.firstChild) {
      plain.append(th.firstChild);
    }
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'mbb-acc__btn mbb-acc__btn--phone';
    btn.setAttribute('aria-controls', target.id);
    btn.innerHTML = CHEVRON;
    const txt = document.createElement('span');
    txt.className = 'mbb-acc__txt';
    const nm = document.createElement('span');
    nm.className = 'mbb-acc__name';
    nm.textContent = name;
    txt.append(nm);
    if (sub) {
      const n = document.createElement('span');
      n.className = 'mbb-acc__n';
      n.textContent = sub;
      txt.append(n);
    }
    btn.append(txt);
    if (amt) {
      const a = document.createElement('span');
      a.className = 'mbb-acc__amt';
      const vh = document.createElement('span');
      vh.className = 'mbb-vh';
      vh.textContent = amtLabel + ': ';
      a.append(vh, document.createTextNode(amt));
      btn.append(a);
    }
    th.append(plain, btn);
    return btn;
  }

  // The visible text of a header cell, without hidden helper text.
  function headText(th) {
    return th ? th.textContent.replace(/\s+/g, ' ').trim() : '';
  }

  /**
   * 1.8.6: phone row folding for flat tables (Spec fold: Key figures
   * compared, CMS and Central Piedmont funding, Staff summary, Staff
   * changes). Only when the table is stacked cards: each row is one line
   * (name, a second line such as the position title, and its key figure)
   * that opens to every column; the Total folds the same way; "Expand all"
   * above. Wide screens and printing show the table as before.
   */
  Drupal.behaviors.mbbRowFold = {
    attach(context) {
      once('mbb-fold', 'table[data-mbb-fold]', context).forEach((table) => {
        const wrap = table.closest('.mbb-table-wrap');
        const uid = ((table.closest('.mbb-section') || {}).id || 'mbb-fold');
        const key = Number(table.dataset.keyCol);
        const heads = table.tHead ? Array.from(table.tHead.querySelectorAll('th')) : [];
        const marked = heads.filter((h) => h.hasAttribute('data-col'));
        const keyHead = marked.length ? marked.find((h) => Number(h.dataset.col) === key) : (table.tHead ? table.tHead.rows[table.tHead.rows.length - 1].cells[key] : null);
        const keyLabel = headText(keyHead);
        const items = [];
        const set = (tr, open) => {
          tr.classList.toggle('is-closed', !open);
          const b = tr.querySelector('.mbb-acc__btn--phone');
          if (b) {
            b.setAttribute('aria-expanded', open ? 'true' : 'false');
          }
        };
        const rows = Array.from(table.querySelectorAll('tbody tr, tfoot tr')).filter((tr) => {
          const th = tr.cells[0];
          return th && th.tagName === 'TH' && th.getAttribute('scope') === 'row' && tr.cells.length > 1;
        });
        rows.forEach((tr, i) => {
          if (!tr.id) {
            tr.id = uid + '-row' + (i + 1);
          }
          tr.classList.add('mbb-fold');
          const th = tr.cells[0];
          const second = Array.from(tr.cells).slice(1).find((c) => !c.classList.contains('mbb-num') && c.textContent.trim() !== '');
          const cell = tr.cells[key];
          const btn = phoneToggle(th, tr, headText(th), second ? second.textContent.trim() : '', cell ? cell.textContent.trim() : '', keyLabel);
          btn.addEventListener('click', () => {
            set(tr, tr.classList.contains('is-closed'));
            sync();
            keepClear(btn);
          });
          set(tr, false);
          items.push(tr);
        });
        if (!items.length) {
          return;
        }
        const bar = document.createElement('div');
        bar.className = 'mbb-acc__bar mbb-acc__bar--phone';
        const all = document.createElement('button');
        all.type = 'button';
        all.className = 'meck-button meck-button--white meck-button--purple meck-button--small meck-button--phone-full mbb-acc__all';
        if (keyLabel) {
          const note = document.createElement('p');
          note.className = 'mbb-acc__note';
          note.textContent = Drupal.t('Closed rows show @col.', { '@col': keyLabel });
          bar.append(note);
        }
        bar.append(all);
        (wrap || table).before(bar);
        function sync() {
          all.textContent = items.some((tr) => !tr.classList.contains('is-closed')) ? Drupal.t('Collapse all') : Drupal.t('Expand all');
          const vh = document.createElement('span');
          vh.className = 'mbb-vh';
          vh.textContent = ' ' + Drupal.t('rows');
          all.append(vh);
        }
        all.addEventListener('click', () => {
          const open = !items.some((tr) => !tr.classList.contains('is-closed'));
          items.forEach((tr) => set(tr, open));
          sync();
        });
        sync();
        table.addEventListener('focusin', (e) => { if (wrap && wrap.classList.contains('is-stacked')) { keepClear(e.target); } });
        window.addEventListener('beforeprint', () => items.forEach((tr) => tr.classList.add('is-print')));
        window.addEventListener('afterprint', () => items.forEach((tr) => tr.classList.remove('is-print')));
      });
    },
  };

  Drupal.behaviors.mbbAccordion = {
    attach(context) {
      // 1.11.0: one table per group (.mbb-acc-tables > table.mbb-table--part).
      // Each table's caption becomes the toggle; each table opens and closes
      // on its own. Closed: the caption and (wide screens) the group's total
      // row; the first table keeps its column headers visible, the others
      // only while open (still there for screen readers).
      once('mbb-acc', '.mbb-acc-tables', context).forEach((box) => {
        const all = Array.from(box.querySelectorAll('table.mbb-table--part'));
        if (!all.length) {
          return;
        }
        const wrap = box.closest('.mbb-table-wrap');
        const refit = () => { if (wrap && Drupal.mbbFit) { Drupal.mbbFit(wrap); } };
        const set = (t, open) => {
          t.classList.toggle('is-closed', !open);
          const btn = t.querySelector('.mbb-acc__btn');
          if (btn) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
          }
        };
        const isOpen = (t) => !t.classList.contains('is-closed');
        const items = box.dataset.accItems || Drupal.t('groups');

        const bar = document.createElement('div');
        bar.className = 'mbb-acc__bar';
        const uid = (box.closest('.mbb-section') || {}).id || 'mbb-acc';
        bar.innerHTML = '<div class="mbb-acc__find"><label for="' + uid + '-find"></label>'
          + '<input type="search" id="' + uid + '-find" autocomplete="off" spellcheck="false"></div>'
          + '<button type="button" class="meck-button meck-button--white meck-button--purple meck-button--small meck-button--phone-full mbb-acc__all"><span class="mbb-acc__all-t"></span><span class="mbb-vh"></span></button>'
          + '<p class="mbb-acc__status mbb-vh" role="status" aria-live="polite"></p>';
        bar.querySelector('label').textContent = box.dataset.accFind || Drupal.t('Find a group or row');
        bar.querySelector('.mbb-acc__all .mbb-vh').textContent = ' ' + items;
        (wrap || box).before(bar);
        const input = bar.querySelector('input');
        const allBtn = bar.querySelector('.mbb-acc__all');
        const status = bar.querySelector('.mbb-acc__status');
        const sync = () => {
          const shown = all.filter((t) => !t.hidden);
          allBtn.querySelector('.mbb-acc__all-t').textContent = shown.some(isOpen) ? Drupal.t('Collapse all') : Drupal.t('Expand all');
          allBtn.hidden = !shown.length;
        };

        all.forEach((t) => {
          const cap = t.caption;
          if (!cap) {
            return;
          }
          // The "All ..." table: its total always shows on wide screens, so
          // its toggle is for phones only (a plain caption elsewhere).
          if (t.classList.contains('mbb-acc--all')) {
            const name = (cap.querySelector('.mbb-acc__name') || cap).textContent.trim();
            const amt = cap.querySelector('.mbb-acc__amt');
            const label = amt && amt.querySelector('.mbb-vh') ? amt.querySelector('.mbb-vh').textContent.replace(/:\s*$/, '') : '';
            const value = amt ? amt.textContent.replace(amt.querySelector('.mbb-vh') ? amt.querySelector('.mbb-vh').textContent : '', '').trim() : '';
            const pbtn = phoneToggle(cap, t, name, '', value, label);
            pbtn.addEventListener('click', () => {
              set(t, !isOpen(t));
              sync();
              keepClear(pbtn);
            });
            t.classList.add('is-closed');
            pbtn.setAttribute('aria-expanded', 'false');
            return;
          }
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'mbb-acc__btn';
          btn.setAttribute('aria-controls', t.id);
          btn.innerHTML = CHEVRON;
          while (cap.firstChild) {
            btn.append(cap.firstChild);
          }
          cap.append(btn);
          btn.addEventListener('click', () => {
            set(t, !isOpen(t));
            sync();
            refit();
            keepClear(btn);
          });
          set(t, false);
        });

        allBtn.addEventListener('click', () => {
          const shown = all.filter((t) => !t.hidden);
          const open = !shown.some(isOpen);
          shown.forEach((t) => set(t, open));
          sync();
          refit();
        });

        // Find: a group name or a row name (a row match opens its group).
        // The "All ..." table stays.
        const norm = (x) => x.toLowerCase().replace(/[’']/g, "'").replace(/\s+/g, ' ').trim();
        let opened = [];
        input.addEventListener('input', () => {
          const q = norm(input.value);
          opened.forEach((t) => set(t, false));
          opened = [];
          let n = 0;
          const groups = all.filter((t) => !t.classList.contains('mbb-acc--all'));
          groups.forEach((t) => {
            if (!q) {
              t.hidden = false;
              return;
            }
            const name = norm((t.querySelector('.mbb-acc__name') || {}).textContent || '');
            const row = Array.from(t.querySelectorAll('tbody tr.mbb-acc__row > th')).some((th) => norm(th.textContent).includes(q));
            const hit = name.includes(q) || row;
            t.hidden = !hit;
            if (hit) {
              n++;
              if (!name.includes(q) && row && !isOpen(t)) {
                set(t, true);
                opened.push(t);
              }
            }
          });
          status.textContent = q ? Drupal.t('@n of @t @items shown', { '@n': n, '@t': groups.length, '@items': items }) : '';
          sync();
          refit();
        });

        sync();
        box.addEventListener('focusin', (e) => keepClear(e.target));
        const reveal = () => {
          const id = decodeURIComponent(location.hash.slice(1));
          const el = id && document.getElementById(id);
          const t = el && el.closest && el.closest('table.mbb-table--part.is-closed');
          if (t && box.contains(t)) {
            set(t, true);
            sync();
            refit();
            el.scrollIntoView();
          }
        };
        reveal();
        window.addEventListener('hashchange', reveal);
        window.addEventListener('beforeprint', () => all.forEach((t) => { t.classList.add('is-print'); t.dataset.mbbHidden = t.hidden ? '1' : ''; t.hidden = false; }));
        window.addEventListener('afterprint', () => all.forEach((t) => { t.classList.remove('is-print'); t.hidden = t.dataset.mbbHidden === '1'; }));
      });
    },
  };

})(Drupal, once);
