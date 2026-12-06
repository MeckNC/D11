/**
 * @file
 * Tables in page text stack on phones (#347).
 *
 * A table with one header row gets each column's header as a data-label on
 * its cells; under 40em the CSS shows each row as a card of "Header: value"
 * lines, so no column is hidden off to the side.
 */
(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.meckStackTables = {
    attach(context) {
      once('meck-stack-table', 'main .meck-text table', context).forEach((table) => {
        const rows = table.tHead ? table.tHead.rows : [];
        if (rows.length !== 1) {
          return;
        }
        const labels = [...rows[0].cells].map((cell) => cell.textContent.trim());
        if (labels.some((label) => label === '') || [...rows[0].cells].some((cell) => cell.colSpan > 1)) {
          return;
        }
        [...table.tBodies].forEach((body) => {
          [...body.rows].forEach((row) => {
            if (row.cells.length !== labels.length) {
              return;
            }
            [...row.cells].forEach((cell, i) => cell.setAttribute('data-label', labels[i]));
          });
        });
        table.classList.add('meck-table--stack');
      });
    },
  };
})(Drupal, once);
