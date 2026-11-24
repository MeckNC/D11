/**
 * @file
 * Meck Tabbed block form (1.2.0): focus goes back to the Edit link that
 * opened a component's edit dialog when the dialog closes (Save, Cancel, X
 * or Esc). If that link was replaced meanwhile, focus goes to the same
 * row's Edit link (or its content select).
 */
((Drupal, once) => {
  let opener = null;

  Drupal.behaviors.meckTabsBuilder = {
    attach(context) {
      once('meck-tabs-edit', '.meck-tabs-form__edit', context).forEach((link) => {
        const remember = () => {
          opener = link.dataset.meckTabsOp;
        };
        link.addEventListener('click', remember);
        link.addEventListener('keydown', (e) => {
          if (e.key === 'Enter') {
            remember();
          }
        });
      });
    },
  };

  window.addEventListener('dialog:afterclose', () => {
    if (!opener) {
      return;
    }
    const op = opener;
    opener = null;
    // After jQuery UI's own focus handling.
    window.setTimeout(() => {
      const target = document.querySelector(`[data-meck-tabs-op="${op}"]`) ||
        document.querySelector(`[data-meck-tabs-op="${op.replace(/^edit-/, 'ref-')}"]`);
      if (target) {
        target.focus();
      }
    }, 0);
  });
})(Drupal, once);
