/**
 * @file
 * Google map component: skip link focus and the click-to-load placeholder.
 *
 * Without JavaScript the skip link still works (native fragment link to a
 * tabindex="-1" target) and the placeholder's button stays hidden; the
 * "Open in Google Maps" link below the map remains available.
 */
((Drupal, once) => {
  Drupal.behaviors.responsiveGoogleMap = {
    attach(context) {
      once('rgm', '[data-rgm]', context).forEach((map) => {
        const skip = map.querySelector('[data-rgm-skip]');
        // The text after the map; with the location above the map (1.3.0), the
        // "End of map" marker.
        const target = map.querySelector('[data-rgm-after]');
        if (skip && target) {
          // Move focus explicitly (some browsers only scroll on fragment
          // links) and keep the URL unchanged.
          skip.addEventListener('click', (event) => {
            event.preventDefault();
            target.focus();
          });
        }

        const button = map.querySelector('[data-rgm-load]');
        const template = map.querySelector('[data-rgm-template]');
        if (!button || !template) {
          return;
        }
        button.hidden = false;
        button.addEventListener('click', () => {
          const facade = button.closest('.rgm__facade');
          const iframe = template.content.querySelector('iframe').cloneNode(true);
          // Loaded on request: no need to wait for lazy loading.
          iframe.removeAttribute('loading');
          facade.replaceWith(iframe);
          map.classList.remove('rgm--facade');
          map.dataset.rgm = 'map';
          // Focus the map frame the user asked for; screen readers announce
          // its title. Tab continues into Google's map controls.
          iframe.focus();
          Drupal.announce(
            Drupal.t('@title loaded.', { '@title': iframe.title }),
          );
        });
      });
    },
  };
})(Drupal, once);
