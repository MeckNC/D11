/**
 * @file
 * Adds an overflow wrapper to tables, including tables delivered by AJAX.
 */

(function (Drupal, once) {
  Drupal.behaviors.responsiveTableStyling = {
    attach(context) {
      once('article', 'table', context).forEach((table) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'text-editor-table-responsive';
        table.before(wrapper);
        wrapper.append(table);
      });
    },
  };
})(Drupal, once);
