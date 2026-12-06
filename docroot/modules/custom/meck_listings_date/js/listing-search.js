/**
 * @file
 * Meck listing search row: the clear (✕) button, Sort by, focus after a
 * search, and the keyword box after Back.
 *
 * Without JavaScript the row still works: Search submits the keywords and
 * the Sort by choice together.
 */
((Drupal, once) => {
  const FLAG = 'meckListingSearchSubmitted';

  Drupal.behaviors.meckListingSearch = {
    attach(context) {
      once('meck-listing-search', '[data-meck-listing-search]', context).forEach((form) => {
        const input = form.querySelector('[data-meck-listing-keys]');
        const clear = form.querySelector('[data-meck-listing-clear]');
        const sort = form.querySelector('[data-meck-listing-sort]');
        const count = form.parentElement ? form.parentElement.querySelector('[data-meck-listing-count]') : null;
        const remember = () => {
          try {
            window.sessionStorage.setItem(FLAG, form.getAttribute('action') || window.location.pathname);
          }
          catch (e) {
            // Storage blocked: the results just don't take focus.
          }
        };
        const submit = () => {
          remember();
          if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
          }
          else {
            form.submit();
          }
        };
        const sync = () => {
          if (input && clear) {
            clear.hidden = input.value === '';
          }
        };
        form.addEventListener('submit', remember);
        if (input && clear) {
          sync();
          input.addEventListener('input', sync);
          // ✕ empties the box. When the page is showing a search, it then
          // shows every item again (focus goes to the new count); with no
          // search showing it just keeps focus in the box.
          clear.addEventListener('click', () => {
            const searched = input.defaultValue !== '';
            input.value = '';
            sync();
            if (searched) {
              submit();
            }
            else {
              input.focus();
            }
          });
        }
        if (sort) {
          sort.addEventListener('change', submit);
        }
        // Back/Forward from the page cache: show the keywords this page
        // was searched with, not what was typed or cleared before leaving.
        window.addEventListener('pageshow', (event) => {
          if (event.persisted && input) {
            input.value = input.defaultValue;
            if (sort) {
              Array.prototype.forEach.call(sort.options, (o) => {
                o.selected = o.defaultSelected;
              });
            }
            sync();
          }
        });
        // Just searched (or sorted): move focus to the results count so
        // screen readers announce it.
        let pending = null;
        try {
          pending = window.sessionStorage.getItem(FLAG);
          window.sessionStorage.removeItem(FLAG);
        }
        catch (e) {
          pending = null;
        }
        if (pending && count) {
          count.focus({preventScroll: false});
        }
      });
    },
  };
})(Drupal, once);
