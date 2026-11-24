/**
 * @file
 * Meck Tabs settings (1.3.0, www only): Select all / Clear all.
 *
 * The two buttons are in the page but hidden until this runs, so without
 * JavaScript they are not shown (the checkboxes still work one by one).
 * They only tick or untick the boxes; nothing is saved until Save. The
 * result is announced: "All 14 selected. Not saved yet." / "None selected.
 * Not saved yet."
 */
((Drupal, once) => {
  Drupal.behaviors.meckTabsSettings = {
    attach(context) {
      once('meck-tabs-select', '[data-meck-tabs-select]', context).forEach((tools) => {
        const form = tools.closest('form');
        const boxes = () => Array.from(form.querySelectorAll('[data-meck-tabs-allow] input[type="checkbox"]:not(:disabled)'));
        const set = (checked) => {
          const list = boxes();
          list.forEach((box) => {
            if (box.checked !== checked) {
              box.checked = checked;
              box.dispatchEvent(new Event('change', { bubbles: true }));
            }
          });
          Drupal.announce(checked
            ? Drupal.formatPlural(list.length, '1 selected. Not saved yet.', 'All @count selected. Not saved yet.')
            : Drupal.t('None selected. Not saved yet.'));
        };
        tools.querySelector('[data-meck-tabs-select-all]').addEventListener('click', () => set(true));
        tools.querySelector('[data-meck-tabs-clear-all]').addEventListener('click', () => set(false));
        tools.hidden = false;
      });
    },
  };
})(Drupal, once);
