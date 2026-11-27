/**
 * @file
 * Meck Listing Search: small helpers. Without JavaScript the form still
 * works (every option is shown and Sort has its own button).
 *
 * Nothing here searches: results change only when the form is sent (Search,
 * or a new Sort order, which only reorders the saved results).
 */
((Drupal, once) => {
  const MIN = 2;
  const MAX = 8;
  const ORDER = { item: 0, option: 1, word: 2 };
  const lists = {};

  /**
   * Lower case, no accents or punctuation, single spaces.
   */
  const normalize = (text) =>
    String(text)
      .toLowerCase()
      .normalize('NFD')
      .replace(/[̀-ͯ]/g, '')
      .replace(/&/g, ' and ')
      .replace(/['’]/g, '')
      .replace(/[^\p{L}\p{N}]+/gu, ' ')
      .trim();

  /**
   * The suggestion list for a listing, loaded once per page.
   */
  const load = (url) => {
    if (!lists[url]) {
      lists[url] = fetch(url, { headers: { Accept: 'application/json' } })
        .then((response) => (response.ok ? response.json() : { suggestions: [] }))
        .then((data) =>
          (Array.isArray(data.suggestions) ? data.suggestions : []).map((s) => ({
            ...s,
            norm: normalize(s.label),
          })),
        )
        .catch(() => []);
    }
    return lists[url];
  };

  /**
   * The best matches: every typed word must start a word of the label.
   */
  const match = (list, query) => {
    const q = normalize(query);
    if (q.length < MIN) {
      return [];
    }
    const words = q.split(' ');
    const found = [];
    list.forEach((s) => {
      const labelWords = s.norm.split(' ');
      if (!words.every((w) => labelWords.some((lw) => lw.startsWith(w)))) {
        return;
      }
      let score = 1;
      if (s.norm === q) {
        score = 4;
      } else if (s.norm.startsWith(q)) {
        score = 3;
      } else if (labelWords[0].startsWith(words[0])) {
        score = 2;
      }
      found.push({ s, score });
    });
    found.sort(
      (a, b) =>
        b.score - a.score ||
        (ORDER[a.s.type] ?? 9) - (ORDER[b.s.type] ?? 9) ||
        a.s.label.localeCompare(b.s.label),
    );
    return found.slice(0, MAX).map((f) => f.s);
  };

  /**
   * The Keyword box suggestions: an ARIA combobox.
   */
  const suggest = (root, input) => {
    const listbox = root.querySelector('[data-mls-suggestions]');
    const status = root.querySelector('[data-mls-suggest-status]');
    if (!listbox) {
      return;
    }
    let shown = [];
    let active = -1;

    const close = () => {
      listbox.hidden = true;
      listbox.replaceChildren();
      input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
      shown = [];
      active = -1;
    };

    const highlight = (index) => {
      active = index;
      [...listbox.children].forEach((li, i) => {
        li.setAttribute('aria-selected', i === index ? 'true' : 'false');
      });
      if (index >= 0 && listbox.children[index]) {
        input.setAttribute('aria-activedescendant', listbox.children[index].id);
        listbox.children[index].scrollIntoView({ block: 'nearest' });
      } else {
        input.removeAttribute('aria-activedescendant');
      }
    };

    const choose = (s) => {
      close();
      if (s.type === 'item' && s.url) {
        window.location.assign(s.url);
        return;
      }
      if (s.type === 'option') {
        const box = [...root.querySelectorAll('input[type="checkbox"]')].find(
          (el) => el.name === `f[${s.group}][]` && el.value === s.key,
        );
        if (box) {
          box.checked = true;
          const group = box.closest('details');
          if (group) {
            group.open = true;
          }
          const list = box.closest('.mls__options');
          if (list && box.closest('.mls__option--more')) {
            list.classList.add('is-expanded');
          }
          input.value = '';
          input.dispatchEvent(new Event('input'));
          if (status) {
            status.textContent = Drupal.t('@label ticked under @group. Press Search to see the results.', {
              '@label': s.label,
              '@group': s.group_label,
            });
          }
          return;
        }
      }
      input.value = s.label;
      input.dispatchEvent(new Event('input'));
    };

    const render = (items) => {
      listbox.replaceChildren();
      shown = items;
      active = -1;
      items.forEach((s, i) => {
        const li = document.createElement('li');
        li.id = `${listbox.id}-${i}`;
        li.className = `mls__suggestion mls__suggestion--${s.type}`;
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', 'false');
        const label = document.createElement('span');
        label.className = 'mls__suggestion-label';
        label.textContent = s.label;
        li.append(label);
        const hint = document.createElement('span');
        hint.className = 'mls__suggestion-hint';
        if (s.type === 'item') {
          hint.textContent = Drupal.t('Open page');
        } else if (s.type === 'option') {
          hint.textContent = s.group_label;
        } else {
          hint.textContent = Drupal.t('Search for this');
        }
        li.append(hint);
        li.addEventListener('mousedown', (event) => {
          // Keep focus in the box until the choice is made.
          event.preventDefault();
        });
        li.addEventListener('click', () => choose(s));
        listbox.append(li);
      });
      const open = items.length > 0;
      listbox.hidden = !open;
      input.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (status) {
        status.textContent = open
          ? Drupal.formatPlural(items.length, '1 suggestion.', '@count suggestions.')
          : '';
      }
    };

    let timer = 0;
    input.addEventListener('input', () => {
      window.clearTimeout(timer);
      const value = input.value;
      if (normalize(value).length < MIN) {
        close();
        return;
      }
      timer = window.setTimeout(() => {
        load(input.dataset.mlsSuggest).then((list) => {
          if (input.value === value && document.activeElement === input) {
            render(match(list, value));
          }
        });
      }, 120);
    });
    // Start loading when the box is first used, not on page load.
    input.addEventListener('focus', () => load(input.dataset.mlsSuggest), { once: true });
    input.addEventListener('keydown', (event) => {
      if (listbox.hidden || !shown.length) {
        return;
      }
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        highlight(active < shown.length - 1 ? active + 1 : 0);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        highlight(active > 0 ? active - 1 : shown.length - 1);
      } else if (event.key === 'Enter' && active >= 0) {
        event.preventDefault();
        choose(shown[active]);
      } else if (event.key === 'Escape') {
        event.preventDefault();
        close();
      }
    });
    input.addEventListener('blur', () => window.setTimeout(close, 150));
  };

  Drupal.behaviors.meckListingSearch = {
    attach(context) {
      once('meck-listing-search', '[data-mls]', context).forEach((root) => {
        const form = root.querySelector('form');

        // Keyword box: the × button empties it.
        const input = root.querySelector('input[name="keys"]');
        const clear = root.querySelector('[data-mls-clear-keys]');
        if (input && clear) {
          const sync = () => {
            clear.hidden = input.value === '';
          };
          input.addEventListener('input', sync);
          clear.addEventListener('click', () => {
            input.value = '';
            sync();
            input.focus();
          });
          sync();
        }
        if (input && input.dataset.mlsSuggest && window.fetch) {
          suggest(root, input);
        }

        // Show more / Show less in long groups.
        root.querySelectorAll('[data-mls-more]').forEach((button) => {
          const list = root.querySelector(`#${button.getAttribute('aria-controls')}`);
          if (!list) {
            return;
          }
          button.hidden = false;
          button.addEventListener('click', () => {
            const open = list.classList.toggle('is-expanded');
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            button.textContent = open ? button.dataset.less : button.dataset.more;
          });
        });

        // A new Sort order is applied at once.
        const sort = root.querySelector('[data-mls-sort]');
        if (sort && form) {
          sort.addEventListener('change', () => form.requestSubmit ? form.requestSubmit() : form.submit());
        }

        // Phones: filters behind a "Show filters" button.
        const toggle = root.querySelector('[data-mls-toggle]');
        const filters = root.querySelector('.mls__filters');
        if (toggle && filters) {
          const narrow = window.matchMedia('(max-width: 47.99em)');
          const label = (open) => {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.textContent = open ? Drupal.t('Hide filters') : Drupal.t('Show filters');
          };
          toggle.hidden = false;
          if (narrow.matches) {
            filters.classList.add('is-collapsed');
          }
          label(!filters.classList.contains('is-collapsed'));
          toggle.addEventListener('click', () => {
            label(!filters.classList.toggle('is-collapsed'));
          });
        }
      });
    },
  };
})(Drupal, once);
