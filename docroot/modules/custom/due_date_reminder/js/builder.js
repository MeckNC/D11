/**
 * @file
 * Due date reminder editor form: keeps rich text fields safe across AJAX rebuilds.
 *
 * Core already copies CKEditor 5 content into its textarea when an AJAX
 * request serializes the form (Drupal.detachBehaviors(form, settings,
 * 'serialize')), and Drupal.behaviors.editor attaches CKEditor 5 to the
 * Details and "If you are late" fields in rows added by "Add another deadline" or rebuilt by Move or Remove.
 * This is a belt-and-braces copy for the Add, Remove, Move and Layout
 * Builder "Update" buttons: right before any submit button in the form is
 * used (pointer or keyboard), every CKEditor 5 instance in the form writes
 * its data back to its textarea. Nothing else changes.
 */
((Drupal, once) => {
  const sync = (form) => {
    const instances = Drupal.CKEditor5Instances;
    if (!instances || typeof instances.forEach !== 'function') {
      return;
    }
    instances.forEach((editor) => {
      const source = editor && editor.sourceElement;
      if (source && form.contains(source) && typeof editor.updateSourceElement === 'function') {
        try {
          editor.updateSourceElement();
        } catch (e) {
          // A destroyed editor has nothing to copy.
        }
      }
    });
  };
  const isSubmit = (el) => el && el.closest && el.closest('input[type="submit"], button[type="submit"], button:not([type])');

  Drupal.behaviors.dueDateReminderBuilder = {
    attach(context) {
      once('ddr-builder-sync', '.ddr-builder', context).forEach((builder) => {
        const form = builder.closest('form');
        if (!form || form.dataset.ddrSync) {
          return;
        }
        form.dataset.ddrSync = '1';
        // Capture phase, so this runs before Drupal.ajax's own mousedown and
        // keypress handlers serialize the form.
        ['mousedown', 'touchstart', 'keydown', 'click'].forEach((type) => {
          form.addEventListener(type, (event) => {
            if (type === 'keydown' && event.key !== 'Enter' && event.key !== ' ') {
              return;
            }
            if (isSubmit(event.target)) {
              sync(form);
            }
          }, true);
        });
        form.addEventListener('submit', () => sync(form), true);
      });
    },
  };
})(Drupal, once);
