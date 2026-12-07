/**
 * @file
 * Paste cells: tab-separated text, or the HTML table when it has links.
 *
 * Excel and Google Sheets put HTML with inline styles on the clipboard next
 * to tab-separated text. A plain spreadsheet paste keeps inserting only the
 * 'text/plain' part, exactly as before.
 *
 * 1.7.1 (Mike, Dec. 7, 2026): when the clipboard's HTML holds a <table>
 * whose cells have links, bold, italics, line breaks or lists (copied from a
 * web page or a document), the box gets that table's HTML instead, so the
 * import keeps them. The server reads each cell of the table and filters it
 * (TablePaste::parse(), the same parser the file import uses): only links,
 * bold, italics, line breaks and lists survive; scripts, event handlers and
 * styles never do.
 */
((Drupal, once) => {
  const RICH = ['a[href]', 'strong', 'b', 'em', 'i', 'br', 'ul', 'ol', 'li'];
  const RICH_IN_CELL = RICH.map((tag) => `td ${tag}, th ${tag}`).join(', ');

  /**
   * The pasted HTML's first table, when its cells carry formatting.
   */
  function richTable(html) {
    if (!html || !/<table[\s>]/i.test(html) || typeof DOMParser === 'undefined') {
      return '';
    }
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const table = doc.querySelector('table');
    if (!table || !table.querySelector(RICH_IN_CELL)) {
      return '';
    }
    // Nothing runs here: the parsed document is inert. Drop what the server
    // would drop anyway, so the box stays readable.
    table.querySelectorAll('script, style, meta, link, colgroup, col').forEach((el) => el.remove());
    table.querySelectorAll('*').forEach((el) => {
      [...el.attributes].forEach((attr) => {
        const keep = (el.tagName === 'A' && ['href', 'title'].includes(attr.name))
          || (['TD', 'TH'].includes(el.tagName) && attr.name === 'colspan');
        if (!keep) {
          el.removeAttribute(attr.name);
        }
      });
    });
    return table.outerHTML;
  }

  Drupal.behaviors.responsiveTableBuilderPaste = {
    attach(context) {
      once('rtb-paste', 'textarea[data-rtb-paste]', context).forEach((area) => {
        area.addEventListener('paste', (event) => {
          const data = event.clipboardData;
          if (!data || typeof area.setRangeText !== 'function') {
            return;
          }
          event.preventDefault();
          const table = richTable(data.getData('text/html') || '');
          const text = table || data.getData('text/plain') || '';
          area.setRangeText(text, area.selectionStart, area.selectionEnd, 'end');
          area.dispatchEvent(new Event('input', { bubbles: true }));
          if (table) {
            Drupal.announce(Drupal.t('Pasted a table with links or formatting. Links, bold, italics, line breaks and lists are kept when you import.'));
          }
        });
      });
    },
  };
})(Drupal, once);
