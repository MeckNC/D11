/**
 * @file
 * Paste from spreadsheet: keep only the clipboard's plain text.
 *
 * Excel and Google Sheets put HTML with inline styles on the clipboard next
 * to tab-separated text. A plain textarea already ignores the HTML; this makes
 * sure only 'text/plain' is ever inserted (for example when a browser
 * extension or rich-text paste handler is involved). The server cleans every
 * cell again, so this is only a convenience.
 */
((Drupal, once) => {
  Drupal.behaviors.responsiveTableBuilderPaste = {
    attach(context) {
      once('rtb-paste', 'textarea[data-rtb-paste]', context).forEach((area) => {
        area.addEventListener('paste', (event) => {
          const data = event.clipboardData;
          if (!data || typeof area.setRangeText !== 'function') {
            return;
          }
          event.preventDefault();
          const text = data.getData('text/plain') || '';
          area.setRangeText(text, area.selectionStart, area.selectionEnd, 'end');
          area.dispatchEvent(new Event('input', { bubbles: true }));
        });
      });
    },
  };
})(Drupal, once);
