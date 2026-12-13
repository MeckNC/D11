/**
 * @file
 * Grid / list icons on Meck Services Cards and Meck Facility Listing (1.7.0).
 *
 * Swaps the list between the grid (regular cards) and the list (wide cards)
 * in the page, as Park Search does; nothing is reloaded or saved.
 */
(function (Drupal, once) {
  'use strict';

  const set = (root, view) => {
    const list = view === 'list';
    root.classList.toggle('meck-services-cards--list', list);
    root.classList.toggle('meck-services-cards--cards', !list);
    root.querySelectorAll('.msc-list').forEach((ul) => {
      ul.classList.toggle('msc-list--list', list);
      ul.classList.toggle('msc-list--cards', !list);
    });
    root.querySelectorAll('.msc-card').forEach((card) => {
      card.classList.toggle('msc-card--wide', list);
      card.classList.toggle('msc-card--regular', !list);
    });
    root.querySelectorAll('[data-msc-view]').forEach((button) => {
      button.setAttribute('aria-pressed', button.dataset.mscView === view ? 'true' : 'false');
    });
  };

  Drupal.behaviors.meckServicesCardsViews = {
    attach(context) {
      once('msc-views', '[data-msc-views]', context).forEach((group) => {
        const root = group.closest('.meck-services-cards');
        if (!root) {
          return;
        }
        group.hidden = false;
        group.addEventListener('click', (event) => {
          const button = event.target.closest('[data-msc-view]');
          if (button && button.getAttribute('aria-pressed') !== 'true') {
            set(root, button.dataset.mscView);
          }
        });
      });
    },
  };
})(Drupal, once);
