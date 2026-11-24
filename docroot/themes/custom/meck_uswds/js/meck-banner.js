/**
 * @file
 * Official website banner: "Here's how you know" disclosure.
 *
 * Static library meck_uswds/banner (no hook_library_info_build). A real
 * button with aria-expanded toggles the panel's hidden attribute.
 */
((Drupal, once) => {
  Drupal.behaviors.meckOfficialBanner = {
    attach(context) {
      once('meck-official', '[data-meck-official-toggle]', context).forEach((toggle) => {
        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!panel) {
          return;
        }
        toggle.addEventListener('click', () => {
          const open = toggle.getAttribute('aria-expanded') === 'true';
          toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
          panel.hidden = open;
          document.dispatchEvent(new CustomEvent('meck:header-resize'));
        });
      });
    },
  };
})(Drupal, once);
