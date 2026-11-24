/**
 * @file
 * "Show key" toggles the API key field between hidden and shown.
 */
((Drupal, once) => {
  Drupal.behaviors.rygSettingsForm = {
    attach(context) {
      once('ryg-show-key', '.ryg-show-key', context).forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) {
          return;
        }
        button.hidden = false;
        button.addEventListener('click', () => {
          const show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          button.setAttribute('aria-pressed', show ? 'true' : 'false');
          button.textContent = show ? button.dataset.rygHide : button.dataset.rygShow;
        });
      });
    },
  };
})(Drupal, once);
