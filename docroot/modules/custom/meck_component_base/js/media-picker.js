/**
 * @file
 * The shared image picker (meck_component_base 1.5.7): focus goes back to
 * the "Choose image" / "Replace image" button that opened the Media Library
 * dialog when the dialog closes (Escape, the X button or "Cancel").
 *
 * Before 1.5.7, closing the dialog without a pick left focus on the page
 * body, so keyboard and screen reader users lost their place (WCAG 2.4.3).
 * After a pick the picker's own refresh already focuses the button.
 * A component's own picker button can join with data-mmp-dialog-return=KEY.
 */
((Drupal, once) => {
  let opener = null;

  Drupal.behaviors.meckMediaPickerFocus = {
    attach(context) {
      once('mmp-picker-open', '[data-mmp-picker-open], [data-mmp-dialog-return]', context).forEach((button) => {
        const remember = () => {
          opener = button.hasAttribute('data-mmp-picker-open') ? `[data-mmp-picker-open="${CSS.escape(button.getAttribute('data-mmp-picker-open'))}"]` : `[data-mmp-dialog-return="${CSS.escape(button.getAttribute('data-mmp-dialog-return'))}"]`;
        };
        button.addEventListener('mousedown', remember);
        button.addEventListener('keydown', remember);
        button.addEventListener('click', remember);
      });
      once('mmp-picker-dialog', 'body', context).forEach((body) => {
        body.ownerDocument.addEventListener('dialog:afterclose', () => {
          const key = opener;
          if (!key) {
            return;
          }
          // Wait for the dialog's own focus handling (and a picker refresh).
          window.setTimeout(() => {
            const active = document.activeElement;
            const lost = !active || active === document.body || !active.isConnected;
            const button = document.querySelector(key);
            if (lost && button) {
              button.focus();
            }
            opener = null;
          }, 0);
        });
      });
    },
  };
})(Drupal, once);
