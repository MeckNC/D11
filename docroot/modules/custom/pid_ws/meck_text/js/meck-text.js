/**
 * @file
 * Meck Text tables: a tab stop and a region only while a table is wider
 * than its box.
 *
 * The server prints every table inside a focusable, labelled region
 * (src/TableRegions.php), so it works without this script. Here the tab
 * stop and the region role are taken away while the table fits, and put back
 * when it no longer fits (narrow screens, 200% zoom, larger text).
 */
((Drupal, once) => {
  'use strict';

  function update(box) {
    const scrolls = box.scrollWidth > box.clientWidth + 1;
    if (scrolls) {
      box.setAttribute('tabindex', '0');
      box.setAttribute('role', 'region');
    }
    else {
      box.removeAttribute('tabindex');
      box.removeAttribute('role');
    }
  }

  Drupal.behaviors.meckTextTables = {
    attach(context) {
      once('meck-text-table', '.meck-text__table', context).forEach((box) => {
        update(box);
        if (typeof ResizeObserver === 'function') {
          const observer = new ResizeObserver(() => update(box));
          observer.observe(box);
          // The table, not box.firstElementChild: the theme may have
          // wrapped it in its own div already.
          const table = box.querySelector('table');
          if (table) {
            observer.observe(table);
          }
        }
        else {
          window.addEventListener('resize', () => update(box));
        }
      });
    },
  };
})(Drupal, once);
