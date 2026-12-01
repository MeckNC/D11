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
   * 1.8.6: accordion tables (Budget by agency and program). Each group's
   * tbody (.mbb-acc) starts closed: its name row and subtotal row show, the
   * rows in between (.mbb-acc__row) are hidden. The name becomes a button
   * (aria-expanded, aria-controls = its tbody). One "Expand all" button above
   * the table opens or closes every group. A link to a row inside a closed
   * group, or printing, opens it. Without this file every row shows.
   */
  Drupal.behaviors.mbbAccordion = {
    attach(context) {
      once('mbb-acc', 'table.mbb-table--acc', context).forEach((table) => {
        const groups = Array.from(table.tBodies).filter((b) => b.classList.contains('mbb-acc'));
        if (!groups.length) {
          return;
        }
        const wrap = table.closest('.mbb-table-wrap');
        const refit = () => { if (wrap && Drupal.mbbFit) { Drupal.mbbFit(wrap); } };
        const all = document.createElement('button');
        all.type = 'button';
        all.className = 'meck-button meck-button--white meck-button--purple mbb-acc__all';
        const sync = () => {
          const open = groups.some((g) => !g.classList.contains('is-closed'));
          all.textContent = open ? Drupal.t('Collapse all') : Drupal.t('Expand all');
        };
        const set = (g, open) => {
          g.classList.toggle('is-closed', !open);
          const btn = g.querySelector('.mbb-acc__btn');
          if (btn) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
          }
        };
        groups.forEach((g) => {
          const th = g.querySelector('tr.mbb-row--group > th');
          if (!th) {
            return;
          }
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'mbb-acc__btn';
          btn.setAttribute('aria-controls', g.id);
          const icon = document.createElement('span');
          icon.className = 'fa-solid fa-angle-right mbb-acc__ico';
          icon.setAttribute('aria-hidden', 'true');
          btn.append(icon);
          while (th.firstChild) {
            btn.append(th.firstChild);
          }
          th.append(btn);
          btn.addEventListener('click', () => {
            set(g, g.classList.contains('is-closed'));
            sync();
            refit();
          });
          set(g, false);
        });
        all.addEventListener('click', () => {
          const open = !groups.some((g) => !g.classList.contains('is-closed'));
          groups.forEach((g) => set(g, open));
          sync();
          refit();
        });
        sync();
        const bar = document.createElement('p');
        bar.className = 'mbb-acc__bar';
        bar.append(all);
        (wrap || table).before(bar);
        const reveal = () => {
          const id = decodeURIComponent(location.hash.slice(1));
          const el = id && document.getElementById(id);
          const g = el && el.closest && el.closest('tbody.mbb-acc.is-closed');
          if (g && table.contains(g)) {
            set(g, true);
            sync();
            refit();
            el.scrollIntoView();
          }
        };
        reveal();
        window.addEventListener('hashchange', reveal);
        window.addEventListener('beforeprint', () => groups.forEach((g) => g.classList.add('is-print')));
        window.addEventListener('afterprint', () => groups.forEach((g) => g.classList.remove('is-print')));
      });
    },
  };

})(Drupal, once);
