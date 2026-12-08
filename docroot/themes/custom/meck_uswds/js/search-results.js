((Drupal, once) => {
  Drupal.behaviors.meckSearch = {
    attach(context) {
      once('meck-search-facets', '[data-meck-search-facets-toggle]', context).forEach((toggle) => {
        const facets = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!facets) {
          return;
        }

        const setOpen = (open) => {
          toggle.setAttribute('aria-expanded', String(open));
          facets.hidden = !open;
        };
        if (window.matchMedia('(max-width: 1023px)').matches) {
          facets.querySelectorAll('.collapsiblock').forEach((facet) => {
            facet.classList.add('collapsiblockCollapsed');
          });
          setOpen(false);
        }
        toggle.addEventListener('click', () => setOpen(facets.hidden));
      });

      // 1.0.107: a clear (×) button in the /search box.
      once('meck-search-clear', 'form[data-drupal-selector^="views-exposed-form-search-page"] input[name="keyword"]', context).forEach((input) => {
        const wrap = document.createElement('div');
        wrap.className = 'meck-search-clear-wrap';
        input.before(wrap);
        wrap.append(input);
        const clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'meck-search-clear';
        clear.setAttribute('aria-label', Drupal.t('Clear search'));
        clear.innerHTML = '<span aria-hidden="true">&times;</span>';
        const sync = () => { clear.hidden = input.value === ''; };
        clear.addEventListener('click', () => {
          input.value = '';
          sync();
          input.focus();
        });
        input.addEventListener('input', sync);
        wrap.append(clear);
        sync();
      });

      once('meck-search-count', 'main header > .meckco-search-result--count', context).forEach((count) => {
        const form = count.closest('main')?.querySelector('#views-exposed-form-search-page-2');
        form?.after(count);
      });
    },
  };
})(Drupal, once);
