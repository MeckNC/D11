(function (Drupal, once) {
  'use strict';

  const enabledClass = 'glb-preview-regions--enable';

  Drupal.behaviors.meckLbPreviewRegions = {
    attach() {
      once('meck-lb-preview-regions', '#glb-toolbar-preview-regions').forEach((toggle) => {
        const sync = () => {
          document.body.classList.toggle(enabledClass, toggle.checked);
        };

        // Gin can render the page with Preview Regions already enabled.
        toggle.checked = toggle.checked || document.body.classList.contains(enabledClass);
        sync();
        toggle.addEventListener('change', sync);
      });
    },
  };
})(Drupal, once);
