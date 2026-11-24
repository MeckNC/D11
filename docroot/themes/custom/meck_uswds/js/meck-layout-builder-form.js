/**
 * @file
 * Keeps Layout Builder form controls owned by the layout form.
 *
 * HTML does not allow nested forms. A block preview in the canvas can contain
 * its own <form> (for example the hero search form). The parser treats that
 * inner </form> as the end of the layout form, so controls printed after it
 * have no form owner and Save submits nothing. The template prints
 * #gin_sidebar first to avoid this. This behavior is a safety net for other
 * previews or later DOM moves: any sidebar control that is not owned by the
 * layout form gets a form attribute that points back to it.
 */
((Drupal) => {
  const formSelector = 'form.layout-builder-form[id], form[id$="layout-builder-form"]';
  const controlSelector = [
    '#gin_sidebar input',
    '#gin_sidebar select',
    '#gin_sidebar textarea',
    '#gin_sidebar button[type="submit"]',
    '#gin_sidebar button:not([type])',
  ].join(', ');
  const proxyTarget = '#gin_sidebar .form-actions .js-glb-button--primary';

  function own(control, form) {
    if (control.form !== form) {
      control.setAttribute('form', form.id);
    }
  }

  Drupal.behaviors.meckLayoutBuilderFormOwner = {
    attach() {
      const form = document.querySelector(formSelector);
      if (!form) {
        return;
      }
      document.querySelectorAll(controlSelector).forEach((control) => {
        own(control, form);
      });
      // The top-bar Save is a gin_lb proxy that sits outside the form on
      // purpose and clicks the sidebar Save. Give it the form only when that
      // target is missing, so one click never submits the form twice.
      if (!document.querySelector(proxyTarget)) {
        document.querySelectorAll('.js-glb-primary-save').forEach((control) => {
          own(control, form);
        });
      }
    },
  };
})(Drupal);
