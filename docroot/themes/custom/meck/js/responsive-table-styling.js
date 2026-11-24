
/**
 * @file
 * Behaviors for the responsive table styling.
 */

(function ($, Drupal, once) {
  Drupal.behaviors.responsiveTableStyling = {
    attach: (context, settings) => {
      $(once('article', 'table')).wrap( "<div class='text-editor-table-responsive'></div>");
    }
  };
})(jQuery, Drupal, once);
