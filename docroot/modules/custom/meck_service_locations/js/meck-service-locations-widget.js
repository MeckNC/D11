/**
 * @file
 * Location checklist: narrow the facility list, and show a note box only
 * beside ticked places. Without JavaScript every row and note shows.
 */
((Drupal, once) => {
  Drupal.behaviors.meckServiceLocations = {
    attach(context) {
      once('msl-widget', '.msl-widget', context).forEach((widget) => {
        const rows = [...widget.querySelectorAll('[data-msl-row]')];
        const sync = (row) => {
          const box = row.querySelector('input[type="checkbox"]');
          const note = row.querySelector('.msl-widget__note');
          if (box && note) {
            note.closest('.form-item, .js-form-item').hidden = !box.checked;
          }
        };
        rows.forEach((row) => {
          sync(row);
          row.addEventListener('change', () => sync(row));
        });
        const filter = widget.querySelector('[data-msl-filter]');
        if (filter) {
          filter.addEventListener('input', () => {
            const q = filter.value.trim().toLowerCase();
            rows.forEach((row) => {
              if (!row.dataset.mslText) {
                return;
              }
              const box = row.querySelector('input[type="checkbox"]');
              row.hidden = q !== '' && !row.dataset.mslText.includes(q) && !(box && box.checked);
            });
          });
          // Enter in the filter box must not send the whole edit form.
          filter.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
              event.preventDefault();
            }
          });
        }
      });
    },
  };
})(Drupal, once);
