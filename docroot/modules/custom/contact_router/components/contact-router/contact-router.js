/**
 * @file
 * Contact router: shows the topic picker and then the chosen topic's
 * contacts. Nothing is sent; there is no form. Focus stays on the radio
 * button; a status message says which department is shown.
 */
((Drupal, once) => {
  Drupal.behaviors.contactRouter = {
    attach(context) {
      once('contact-router', '[data-crt]', context).forEach((root) => {
        const picker = root.querySelector('[data-crt-picker]');
        const empty = root.querySelector('[data-crt-empty]');
        const status = root.querySelector('[data-crt-status]');
        const panels = [...root.querySelectorAll('[data-crt-panel]')];
        const radios = [...root.querySelectorAll('[data-crt-radio]')];
        if (!picker || !radios.length) {
          return;
        }
        const show = (value, announce) => {
          let dept = '';
          panels.forEach((p) => {
            const on = p.dataset.crtPanel === value;
            p.hidden = !on;
            if (on) {
              dept = p.dataset.crtDept;
            }
          });
          empty.hidden = value !== '';
          if (announce && dept) {
            status.textContent = '';
            window.setTimeout(() => {
              status.textContent = Drupal.t('Showing who to contact: @dept. It is after the topics.', { '@dept': dept });
            }, 100);
          }
        };
        root.classList.add('crt--js');
        picker.hidden = false;
        radios.forEach((r) => r.addEventListener('change', () => show(r.value, true)));
        // A choice the browser restored (back button).
        const checked = radios.find((r) => r.checked);
        show(checked ? checked.value : '', false);
      });
    },
  };
})(Drupal, once);
