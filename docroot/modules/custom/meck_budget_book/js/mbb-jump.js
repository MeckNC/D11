/**
 * @file
 * "Jump to an agency" (and, 1.13.0, "Jump to a section" on Introduction
 * pages, .mbb-jump--section): turns the select and Go button into an ARIA 1.2
 * combobox with list autocomplete. Type to narrow, arrow keys to choose,
 * Enter to open the agency page. Without this file the select and Go
 * button work as a plain GET form.
 */
(function (Drupal, once) {
  'use strict';

  const norm = (s) => s.toLowerCase().replace(/[’']/g, "'").normalize('NFD').replace(/[\u0300-\u036f]/g, '');

  Drupal.behaviors.mbbJump = {
    attach(context) {
      once('mbb-jump', '.mbb-jump', context).forEach((form) => {
        const sel = form.querySelector('select');
        if (!sel) { return; }
        const opts = [...sel.options].map((o) => ({ name: o.textContent.trim(), url: o.dataset.url, amt: o.dataset.amt || '', slug: o.value }));
        const field = form.querySelector('.mbb-jump__field');
        const label = field.querySelector('label');
        const hint = label.querySelector('.mbb-jump__hint');

        const box = document.createElement('div');
        box.className = 'mbb-jump__box';
        box.innerHTML = '<span class="fa-solid fa-magnifying-glass" aria-hidden="true"></span>';
        const input = document.createElement('input');
        input.type = 'text';
        input.id = 'mbb-jump-in';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', 'mbb-jump-lb');
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('spellcheck', 'false');
        const clear = document.createElement('button');
        clear.type = 'button';
        clear.hidden = true;
        clear.innerHTML = '<span class="fa-solid fa-xmark" aria-hidden="true"></span><span class="mbb-vh"></span>';
        clear.lastChild.textContent = Drupal.t('Clear');
        box.append(input, clear);
        const lb = document.createElement('ul');
        lb.id = 'mbb-jump-lb';
        lb.className = 'mbb-jump__list';
        lb.setAttribute('role', 'listbox');
        lb.setAttribute('aria-label', form.dataset.listLabel || Drupal.t('Agencies'));
        lb.hidden = true;
        const status = document.createElement('p');
        status.className = 'mbb-jump__status mbb-vh';
        status.setAttribute('role', 'status');
        if (hint) { hint.id = 'mbb-jump-hint'; hint.textContent = form.dataset.hint || Drupal.t('Type a name, like “library” or “health”'); input.setAttribute('aria-describedby', 'mbb-jump-hint'); }
        label.setAttribute('for', 'mbb-jump-in');
        sel.replaceWith(box);
        field.append(lb);
        form.append(status);
        // q carries typed text for the server fallback if Go is pressed
        // without choosing.
        input.name = 'q';

        let shown = [];
        let active = -1;
        const close = () => { lb.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); active = -1; };
        const setActive = (i) => {
          active = i;
          [...lb.children].forEach((li, j) => li.setAttribute('aria-selected', j === i ? 'true' : 'false'));
          if (i >= 0 && lb.children[i]) {
            input.setAttribute('aria-activedescendant', lb.children[i].id);
            lb.children[i].scrollIntoView({ block: 'nearest' });
          }
          else { input.removeAttribute('aria-activedescendant'); }
        };
        const render = () => {
          const t = norm(input.value.trim());
          clear.hidden = !input.value;
          shown = opts.filter((o) => !t || norm(o.name).includes(t));
          lb.textContent = '';
          shown.forEach((o, i) => {
            const li = document.createElement('li');
            li.id = 'mbb-jump-o' + i;
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', 'false');
            const nm = document.createElement('span');
            const n = norm(o.name);
            const at = t ? n.indexOf(t) : -1;
            if (at >= 0) {
              nm.append(o.name.slice(0, at));
              const mk = document.createElement('mark');
              mk.textContent = o.name.slice(at, at + t.length);
              nm.append(mk, o.name.slice(at + t.length));
            }
            else { nm.textContent = o.name; }
            li.append(nm);
            if (o.amt) { const sm = document.createElement('small'); sm.textContent = o.amt; li.append(sm); }
            li.addEventListener('mousedown', (e) => e.preventDefault());
            li.addEventListener('click', () => go(o));
            lb.append(li);
          });
          lb.hidden = false;
          input.setAttribute('aria-expanded', 'true');
          setActive(-1);
          const sec = form.classList.contains('mbb-jump--section');
          status.textContent = shown.length
            ? (sec
              ? Drupal.formatPlural(shown.length, '1 section matches. Use the arrow keys to choose, then press Enter.', '@count sections match. Use the arrow keys to choose, then press Enter.')
              : Drupal.formatPlural(shown.length, '1 agency matches. Use the arrow keys to choose, then press Enter.', '@count agencies match. Use the arrow keys to choose, then press Enter.'))
            : (sec ? Drupal.t('No sections match.') : Drupal.t('No agencies match.'));
        };
        const go = (o) => {
          input.value = o.name;
          close();
          window.location.href = o.url;
        };
        input.addEventListener('input', render);
        input.addEventListener('focus', () => { if (input.value) { render(); } });
        input.addEventListener('click', () => { if (lb.hidden) { render(); } });
        input.addEventListener('blur', () => setTimeout(close, 100));
        input.addEventListener('keydown', (e) => {
          if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (lb.hidden) { render(); }
            if (!shown.length) { return; }
            const d = e.key === 'ArrowDown' ? 1 : -1;
            setActive(active < 0 ? (d > 0 ? 0 : shown.length - 1) : (active + d + shown.length) % shown.length);
          }
          else if (e.key === 'Enter') {
            const o = active >= 0 ? shown[active] : (shown.length === 1 ? shown[0] : null);
            if (o) { e.preventDefault(); go(o); }
          }
          else if (e.key === 'Escape') {
            if (!lb.hidden) { e.preventDefault(); close(); }
            else if (input.value) { e.preventDefault(); input.value = ''; clear.hidden = true; }
          }
        });
        clear.addEventListener('click', () => { input.value = ''; clear.hidden = true; close(); input.focus(); });
        form.addEventListener('submit', (e) => {
          const t = norm(input.value.trim());
          const hits = opts.filter((o) => norm(o.name).includes(t));
          const exact = opts.find((o) => norm(o.name) === t);
          const o = exact || (t && hits.length === 1 ? hits[0] : null);
          if (o) { e.preventDefault(); go(o); }
        });
      });
    },
  };
})(Drupal, once);
