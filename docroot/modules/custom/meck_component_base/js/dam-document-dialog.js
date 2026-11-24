/**
 * @file
 * Filters the DAM document list and hands selections to the opening picker.
 */
(($, Drupal, once) => {
  Drupal.behaviors.meckDamDocumentDialog = {
    attach(context) {
      const selector = '[data-meck-dam-documents]';
      const dialogs = context.matches?.(selector) ? [context] : context.querySelectorAll(selector);
      once('meck-dam-documents', dialogs).forEach((dialog) => {
        const filter = dialog.querySelector('[data-document-filter]');
        const status = dialog.querySelector('[data-document-count]');
        const documents = [...dialog.querySelectorAll('[data-document-type]')];
        const updateResults = () => {
          let count = 0;
          documents.forEach((row) => {
            row.hidden = filter.value !== 'all' && row.dataset.documentType !== filter.value;
            count += Number(!row.hidden);
          });
          status.textContent = count === 0
            ? Drupal.t('No documents found.')
            : Drupal.formatPlural(count, '1 document found.', '@count documents found.');
        };
        updateResults();
        filter.addEventListener('change', updateResults);

        dialog.addEventListener('click', (event) => {
          const button = event.target.closest('[data-document-id]');
          if (!button) {
            return;
          }
          const { picker, widget } = dialog.dataset;
          const value = document.querySelector(`[data-${picker}-picker-value="${CSS.escape(widget)}"]`);
          const update = document.querySelector(`[data-${picker}-picker-update="${CSS.escape(widget)}"]`);
          if (value && update) {
            value.value = `media:${button.dataset.documentId}`;
            Drupal.dialog(dialog.closest('.ui-dialog-content')).close();
            $(update).trigger('mousedown');
          }
        });
      });
    },
  };
})(jQuery, Drupal, once);
