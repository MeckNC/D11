/**
 * @file
 * Search suggest combobox (meck_search_suggest 1.0.1).
 *
 * Enhances any input marked data-meck-suggest into an ARIA 1.2 combobox
 * with list autocomplete and no automatic selection. Markup without
 * JavaScript is unchanged: the form still submits on its own (GET, the
 * form's action and the input's name), and no combobox roles exist until
 * this script runs. Suggestions come only from this site's route
 * (drupalSettings.meckSearchSuggest.url); they are written with textContent.
 * Focus never leaves the input; the active option is set with
 * aria-activedescendant. Typing never submits; only Enter or a click does.
 */
((Drupal, drupalSettings, once) => {
  const MIN = 2;
  const DEBOUNCE = 250;
  let counter = 0;

  /**
   * One combobox.
   */
  function Combobox(input) {
    const form = input.form;
    const url = (drupalSettings.meckSearchSuggest || {}).url;
    if (!form || !url || !input.id) {
      return;
    }
    counter += 1;
    const base = `${input.id}-mss${counter}`;
    const label = form.querySelector(`label[for="${CSS.escape(input.id)}"]`);
    if (label && !label.id) {
      label.id = `${base}-label`;
    }

    const wrap = document.createElement('div');
    wrap.className = 'meck-suggest';
    const list = document.createElement('ul');
    list.id = `${base}-list`;
    list.className = 'meck-suggest__list';
    list.setAttribute('role', 'listbox');
    if (label) {
      list.setAttribute('aria-labelledby', label.id);
    }
    else if (input.getAttribute('aria-label')) {
      list.setAttribute('aria-label', input.getAttribute('aria-label'));
    }
    list.hidden = true;
    wrap.appendChild(list);
    const status = document.createElement('div');
    status.className = 'visually-hidden';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    status.setAttribute('aria-atomic', 'true');

    const anchor = input.parentElement && input.parentElement !== form ? input.parentElement : input;
    anchor.insertAdjacentElement('afterend', wrap);
    form.appendChild(status);
    form.classList.add('meck-suggest-host');

    input.setAttribute('autocomplete', 'off');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', list.id);

    let items = [];
    let active = -1;
    let timer = 0;
    let controller = null;
    let lastCount = 0;

    const isOpen = () => !list.hidden;

    function announce(text) {
      status.textContent = '';
      window.setTimeout(() => {
        status.textContent = text;
      }, 50);
    }

    function setActive(index) {
      const options = list.children;
      if (active >= 0 && options[active]) {
        options[active].setAttribute('aria-selected', 'false');
        options[active].classList.remove('is-active');
      }
      active = index;
      if (active >= 0 && options[active]) {
        options[active].setAttribute('aria-selected', 'true');
        options[active].classList.add('is-active');
        input.setAttribute('aria-activedescendant', options[active].id);
        options[active].scrollIntoView({ block: 'nearest' });
      }
      else {
        input.removeAttribute('aria-activedescendant');
      }
    }

    function close() {
      setActive(-1);
      list.hidden = true;
      input.setAttribute('aria-expanded', 'false');
    }

    function open() {
      if (items.length) {
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
      }
    }

    function render(terms) {
      setActive(-1);
      list.textContent = '';
      items = terms;
      terms.forEach((term, i) => {
        const option = document.createElement('li');
        option.id = `${base}-opt${i}`;
        option.className = 'meck-suggest__option';
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        option.textContent = term;
        list.appendChild(option);
      });
      if (terms.length && document.activeElement === input) {
        open();
      }
      else {
        close();
      }
    }

    function choose(index) {
      if (index < 0 || index >= items.length) {
        return;
      }
      input.value = items[index];
      close();
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      }
      else {
        form.submit();
      }
    }

    // AP style: spell out one through nine; numerals from 10 up. Each full string
    // is a literal Drupal.t() call so locale extraction picks it up.
    function countMessage(n) {
      switch (n) {
        case 1: return Drupal.t('One suggestion. Use up and down arrows to review.');
        case 2: return Drupal.t('Two suggestions. Use up and down arrows to review.');
        case 3: return Drupal.t('Three suggestions. Use up and down arrows to review.');
        case 4: return Drupal.t('Four suggestions. Use up and down arrows to review.');
        case 5: return Drupal.t('Five suggestions. Use up and down arrows to review.');
        case 6: return Drupal.t('Six suggestions. Use up and down arrows to review.');
        case 7: return Drupal.t('Seven suggestions. Use up and down arrows to review.');
        case 8: return Drupal.t('Eight suggestions. Use up and down arrows to review.');
        case 9: return Drupal.t('Nine suggestions. Use up and down arrows to review.');
        default: return Drupal.formatPlural(n, '1 suggestion. Use up and down arrows to review.', '@count suggestions. Use up and down arrows to review.');
      }
    }

    function settle(q, terms) {
      render(terms);
      if (terms.length && terms.length !== lastCount) {
        announce(countMessage(terms.length));
      }
      else if (!terms.length && lastCount > 0) {
        announce(Drupal.t('No suggestions.'));
      }
      lastCount = terms.length;
    }

    function load() {
      const q = input.value.trim().replace(/\s+/g, ' ').slice(0, 128);
      if (controller) {
        controller.abort();
        controller = null;
      }
      if (q.length < MIN) {
        // Silent under 2 characters.
        render([]);
        lastCount = 0;
        return;
      }
      controller = typeof AbortController === 'function' ? new AbortController() : null;
      const sep = url.indexOf('?') === -1 ? '?' : '&';
      fetch(`${url}${sep}q=${encodeURIComponent(q)}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        signal: controller ? controller.signal : undefined,
      })
        .then((response) => (response.ok ? response.json() : null))
        .then((data) => {
          if (input.value.trim().replace(/\s+/g, ' ').slice(0, 128) !== q) {
            return;
          }
          if (!data || !Array.isArray(data.suggestions)) {
            // 429 or an error: silent, nothing shown.
            render([]);
            return;
          }
          settle(q, data.suggestions.filter((t) => typeof t === 'string' && t !== '').slice(0, 8));
        })
        .catch(() => {
          // Network error, abort or bad JSON: silent, nothing shown.
        });
    }

    input.addEventListener('input', () => {
      setActive(-1);
      window.clearTimeout(timer);
      timer = window.setTimeout(load, DEBOUNCE);
    });

    input.addEventListener('keydown', (event) => {
      if (event.isComposing) {
        return;
      }
      const count = items.length;
      switch (event.key) {
        case 'ArrowDown':
        case 'Down':
          if (!count) {
            return;
          }
          event.preventDefault();
          if (!isOpen()) {
            open();
            if (!event.altKey) {
              setActive(0);
            }
          }
          else if (!event.altKey) {
            setActive(active + 1 >= count ? 0 : active + 1);
          }
          break;

        case 'ArrowUp':
        case 'Up':
          if (!count) {
            return;
          }
          event.preventDefault();
          if (!isOpen()) {
            open();
            setActive(count - 1);
          }
          else {
            setActive(active <= 0 ? count - 1 : active - 1);
          }
          break;

        case 'Enter':
          if (isOpen() && active >= 0) {
            event.preventDefault();
            choose(active);
          }
          break;

        case 'Escape':
        case 'Esc':
          if (isOpen()) {
            event.preventDefault();
            close();
          }
          else if (input.value !== '') {
            // Same as the native search box in every browser.
            event.preventDefault();
            input.value = '';
            window.clearTimeout(timer);
            load();
          }
          break;

        case 'Tab':
          close();
          break;

        default:
          break;
      }
    });

    input.addEventListener('blur', () => {
      close();
    });

    // Keep focus in the input while an option is pressed.
    list.addEventListener('mousedown', (event) => {
      event.preventDefault();
    });
    list.addEventListener('click', (event) => {
      const option = event.target.closest('[role="option"]');
      if (option && list.contains(option)) {
        choose(Array.prototype.indexOf.call(list.children, option));
      }
    });

    document.addEventListener('pointerdown', (event) => {
      if (isOpen() && event.target !== input && !wrap.contains(event.target)) {
        close();
      }
    });
  }

  /**
   * Attaches the combobox to inputs marked data-meck-suggest.
   */
  Drupal.behaviors.meckSearchSuggest = {
    attach(context) {
      once('meck-suggest', 'input[data-meck-suggest]', context).forEach((input) => {
        Combobox(input);
      });
    },
  };
})(Drupal, drupalSettings, once);
