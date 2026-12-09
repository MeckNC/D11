/**
 * @file
 * County sign-up forms from go.mecknc.gov (#375, #405).
 *
 * The form service writes its own markup, so this fixes it after it loads:
 * - a checkbox group's heading label points at a box that doesn't exist; it
 *   becomes the group's name (role=group, aria-labelledby) instead;
 * - starred (required) fields get required and aria-required, and a
 *   "* Required field" note goes above the form.
 */
(function (Drupal, once) {
  'use strict';

  const fix = (form) => {
    form.querySelectorAll('.mauticform-helpmessage').forEach((help) => {
      if (/^\s*required\s*$/i.test(help.textContent || '')) {
        help.hidden = true;
      }
    });
    form.querySelectorAll('button.mauticform-button, button.mecknc-btn').forEach((button) => {
      button.classList.add('meck-button', 'meck-button--solid', 'meck-button--blue');
    });
    form.querySelectorAll('.mauticform-row').forEach((row) => {
      const label = row.querySelector(':scope > label');
      const required = row.classList.contains('mauticform-required')
        || (label && /\*/.test(label.textContent));
      if (label && label.htmlFor && !document.getElementById(label.htmlFor)) {
        label.id = label.id || `${label.htmlFor}-group-label`;
        label.removeAttribute('for');
        row.setAttribute('role', 'group');
        row.setAttribute('aria-labelledby', label.id);
        // 1.0.98 (#523): aria-required isn't allowed on role=group; the
        // label's star and the "* Required field" note say it instead.
        row.removeAttribute('aria-required');
        if (required) {
          row.setAttribute('data-meck-required', 'true');
        }
        return;
      }
      if (required) {
        row.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea').forEach((field) => {
          field.required = true;
          field.setAttribute('aria-required', 'true');
        });
      }
    });
    if (form.querySelector('[aria-required="true"], [data-meck-required]') && !form.querySelector('.meck-form-required-note')) {
      const note = document.createElement('p');
      note.className = 'meck-form-required-note';
      note.textContent = Drupal.t('* Required field');
      form.prepend(note);
    }
  };

  Drupal.behaviors.meckMauticForms = {
    attach(context) {
      once('meck-mautic-form', 'form[action*="go.mecknc.gov/form/submit"]', context).forEach(fix);
      // The form service adds its form after page load.
      once('meck-mautic-watch', 'main', context).forEach((main) => {
        if (!('MutationObserver' in window)) {
          return;
        }
        const observer = new MutationObserver(() => {
          once('meck-mautic-form', 'form[action*="go.mecknc.gov/form/submit"]', main).forEach(fix);
        });
        observer.observe(main, { childList: true, subtree: true });
        setTimeout(() => observer.disconnect(), 30000);
      });
    },
  };
})(Drupal, once);
