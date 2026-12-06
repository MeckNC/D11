/**
 * @file
 * Meck listing search row: the clear (✕) button and Sort by.
 *
 * Without JavaScript the row still works: Search submits the keywords and
 * the Sort by choice together.
 */
((Drupal, once) => {
  Drupal.behaviors.meckListingSearch = {
    attach(context) {
      once('meck-listing-search', '[data-meck-listing-search]', context).forEach((form) => {
        const input = form.querySelector('[data-meck-listing-keys]');
        const clear = form.querySelector('[data-meck-listing-clear]');
        const sort = form.querySelector('[data-meck-listing-sort]');
        const submit = () => {
          if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
          }
          else {
            form.submit();
          }
        };
        if (input && clear) {
          const sync = () => {
            clear.hidden = input.value === '';
          };
          sync();
          input.addEventListener('input', sync);
          clear.addEventListener('click', () => {
            const hadResults = input.defaultValue !== '';
            input.value = '';
            sync();
            input.focus();
            // A search is showing: clearing it shows every item again.
            if (hadResults) {
              submit();
            }
          });
        }
        if (sort) {
          sort.addEventListener('change', submit);
        }
      });
    },
  };
})(Drupal, once);
