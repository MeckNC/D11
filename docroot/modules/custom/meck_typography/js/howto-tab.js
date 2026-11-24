/**
 * @file
 * Keeps aria-expanded on the "Watch how-to video" panel summary in step
 * with the panel.
 *
 * Core's details-aria.js sets aria-expanded on summary click from the
 * open attribute's value ("open"); after the browser opens a details
 * element itself the attribute is empty, so closing it with Enter or
 * Space left aria-expanded="true". The native toggle event is the source
 * of truth here.
 */
((Drupal, once) => {
  'use strict';

  Drupal.behaviors.meckHowtoTabAria = {
    attach(context) {
      once('meck-howto-tab', 'details.meck-howto-tab', context).forEach((details) => {
        const summary = details.querySelector(':scope > summary');
        if (!summary) {
          return;
        }
        const sync = () => summary.setAttribute('aria-expanded', details.open ? 'true' : 'false');
        details.addEventListener('toggle', sync);
        sync();
      });
    },
  };
})(Drupal, once);
