/**
 * @file
 * Meck Listing Search: small helpers. Without JavaScript the form still
 * works (every option is shown and Sort has its own button).
 *
 * Nothing here searches: results change only when the form is sent (Search,
 * or a new Sort order, which only reorders the saved results).
 */
((Drupal, once) => {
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
