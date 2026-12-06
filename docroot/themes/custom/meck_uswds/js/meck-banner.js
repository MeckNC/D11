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
        const set = (open) => {
          toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
          panel.hidden = !open;
          document.dispatchEvent(new CustomEvent('meck:header-resize'));
        };
        toggle.addEventListener('click', () => {
          set(toggle.getAttribute('aria-expanded') !== 'true');
        });
        // Escape closes the open panel and keeps focus on the button (#407).
        document.addEventListener('keydown', (event) => {
          if (event.key !== 'Escape' || toggle.getAttribute('aria-expanded') !== 'true') {
            return;
          }
          const inside = panel.contains(document.activeElement) || toggle === document.activeElement;
          set(false);
          if (inside) {
            toggle.focus();
          }
        });
      });
    },
  };
})(Drupal, once);
