/**
 * @file
 * Location and map card: Embedded Google map.
 *
 * - Click to load: shows the "Load interactive map" button and, on click,
 *   replaces the placeholder with the Google map and moves focus to it.
 * - Skip map: moves focus to the map description (the link's target has
 *   tabindex="-1", so this also works without JavaScript in most browsers).
 */
((Drupal, once) => {
  Drupal.behaviors.locationMapCardMap = {
    attach(context) {
      once('lmc-map', '.lmc__map--google', context).forEach((figure) => {
        const frame = figure.querySelector('.lmc__frame[data-lmc-src]');
        const button = frame ? frame.querySelector('.lmc__load') : null;
        if (button) {
          button.hidden = false;
          button.addEventListener('click', () => {
            const iframe = document.createElement('iframe');
            iframe.className = 'lmc__iframe';
            iframe.src = frame.dataset.lmcSrc;
            iframe.title = frame.dataset.lmcTitle;
            iframe.width = '600';
            iframe.height = '450';
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            iframe.allowFullscreen = true;
            frame.replaceChildren(iframe);
            frame.removeAttribute('data-lmc-src');
            iframe.focus();
          });
        }
        const skip = figure.querySelector('.lmc__skip');
        if (skip) {
          skip.addEventListener('click', (event) => {
            const target = document.getElementById(skip.getAttribute('href').slice(1));
            if (target) {
              event.preventDefault();
              target.focus();
            }
          });
        }
      });
    },
  };
})(Drupal, once);
