/**
 * @file
 * Filter box in Layout Builder's "Choose a block" panel.
 *
 * Layout Builder+ does not load core's layout-builder.js, which holds the
 * filter (Drupal.behaviors.layoutBuilderBlockFilter), so typing in the box
 * did nothing. Same rules as core: from two characters, open every
 * category, show only blocks whose name contains the text and hide empty
 * categories; clearing the box restores the categories as they were.
 */
((Drupal, once) => {
  Drupal.behaviors.meckLayoutsBlockFilter = {
    attach(context) {
      if (Drupal.behaviors.layoutBuilderBlockFilter) {
        return;
      }
      once('meck-lb-block-filter', '.js-layout-builder-filter', context).forEach((input) => {
        const root = input.closest('.ui-dialog-content, #drupal-off-canvas, form, body') || document;
        const list = root.querySelector('.js-layout-builder-categories');
        if (!list) {
          return;
        }
        const categories = () => Array.from(list.querySelectorAll('.js-layout-builder-category'));
        // Inline display, not the hidden attribute: Gin Layout Builder's
        // list-item and details styles override [hidden].
        const show = (el, on) => {
          el.style.display = on ? '' : 'none';
          el.toggleAttribute('data-meck-filtered-out', !on);
        };
        const shownIn = (cat) => Array.from(cat.querySelectorAll('.js-layout-builder-block-link'))
          .filter((link) => !(link.closest('li') || link).hasAttribute('data-meck-filtered-out')).length;
        const filter = () => {
          const query = input.value.trim().toLowerCase();
          if (query.length >= 2) {
            categories().forEach((cat) => {
              if (!cat.hasAttribute('data-meck-was-open')) {
                cat.setAttribute('data-meck-was-open', cat.open ? '1' : '0');
              }
              cat.open = true;
              let shown = 0;
              cat.querySelectorAll('.js-layout-builder-block-link').forEach((link) => {
                const match = link.textContent.toLowerCase().includes(query);
                show(link.closest('li') || link, match);
                shown += match ? 1 : 0;
              });
              show(cat, shown > 0);
            });
            const visible = categories().reduce((n, cat) => n + shownIn(cat), 0);
            Drupal.announce(Drupal.formatPlural(
              visible,
              '1 block is available in the modified list.',
              '@count blocks are available in the modified list.',
            ));
          }
          else {
            categories().forEach((cat) => {
              show(cat, true);
              cat.querySelectorAll('.js-layout-builder-block-link').forEach((link) => {
                show(link.closest('li') || link, true);
              });
              if (cat.hasAttribute('data-meck-was-open')) {
                cat.open = cat.getAttribute('data-meck-was-open') === '1';
                cat.removeAttribute('data-meck-was-open');
              }
            });
          }
        };
        input.addEventListener('input', Drupal.debounce(filter, 200));
        input.addEventListener('keyup', Drupal.debounce(filter, 200));
      });
    },
  };
})(Drupal, once);
