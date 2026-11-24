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

      once('meck-search-count', 'main header > .meckco-search-result--count', context).forEach((count) => {
        const form = count.closest('main')?.querySelector('#views-exposed-form-search-page-2');
        form?.after(count);
      });
    },
  };
})(Drupal, once);
