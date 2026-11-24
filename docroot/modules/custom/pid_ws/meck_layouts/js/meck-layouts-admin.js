/**
 * @file
 * Keeps wide admin tables within a keyboard-scrollable wrapper.
 */
((Drupal, once) => {
  const tableSelector = ':is(.region-content, #block-gin-content) table:not(.sticky-header, .ck-content table, table table)';

  const observers = new WeakMap();

  function adminTables(context) {
    const tables = [...context.querySelectorAll(tableSelector)];
    if (context.matches?.(tableSelector)) {
      tables.unshift(context);
    }
    return tables;
  }

  Drupal.behaviors.meckAdminTables = {
    attach(context) {
      once('meck-admin-table', adminTables(context)).forEach((table) => {
        if (table.closest('#layout-builder, .meck-layout-builder-canvas')) {
          return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'meck-admin-table-scroll';
        table.before(wrapper);
        wrapper.append(table);

        const resize = new ResizeObserver(() => {
          const scrollable = wrapper.scrollWidth > wrapper.clientWidth;
          if (scrollable) {
            wrapper.tabIndex = 0;
            wrapper.setAttribute('role', 'region');
            wrapper.setAttribute('aria-label', table.caption?.textContent.trim() || Drupal.t('Scrollable table'));
          }
          else {
            wrapper.removeAttribute('tabindex');
            wrapper.removeAttribute('role');
            wrapper.removeAttribute('aria-label');
          }
        });
        resize.observe(wrapper);
        resize.observe(table);
        observers.set(table, resize);
      });
    },

    detach(context, settings, trigger) {
      if (trigger === 'unload') {
        adminTables(context).forEach((table) => {
          observers.get(table)?.disconnect();
          observers.delete(table);
        });
      }
    },
  };
})(Drupal, once);
