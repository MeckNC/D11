/**
 * @file
 * Meck Event Share dialog: opens, closes and copies the address.
 */
((Drupal, once) => {
  Drupal.behaviors.meckEventShare = {
    attach(context) {
      once('meck-event-share', '.meck-event-share__open', context).forEach((button) => {
        const dialog = document.getElementById(button.getAttribute('aria-controls'));
        if (!dialog || typeof dialog.showModal !== 'function') {
          return;
        }
        const status = dialog.querySelector('.meck-event-share__status');
        button.addEventListener('click', () => {
          status.textContent = '';
          dialog.showModal();
          button.setAttribute('aria-expanded', 'true');
        });
        dialog.addEventListener('close', () => {
          button.setAttribute('aria-expanded', 'false');
          button.focus();
        });
        dialog.addEventListener('click', (event) => {
          if (event.target === dialog) {
            dialog.close();
          }
        });
        dialog.querySelector('.meck-event-share__close').addEventListener('click', () => dialog.close());
        const input = dialog.querySelector('.meck-event-share__url');
        dialog.querySelector('.meck-event-share__copy-button').addEventListener('click', async () => {
          try {
            await navigator.clipboard.writeText(input.value);
          }
          catch (e) {
            input.select();
            document.execCommand('copy');
          }
          status.textContent = Drupal.t('Address copied.');
        });
      });
    },
  };
})(Drupal, once);
