/**
 * @file
 * Recounts the days left in the visitor's browser.
 *
 * The server renders the count for today in the site time zone and caches it
 * until midnight. A page cache can keep the page longer, so this recounts from
 * the visitor's date: "12 days left", "1 day left", "Due today". Upcoming list
 * items that have passed are removed; a passed main deadline says so. Nothing
 * is announced: the text is static, not a live region.
 */
((Drupal, once) => {
  const parse = (ymd) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(ymd || '');
    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
  };
  Drupal.behaviors.dueDateReminder = {
    attach(context) {
      once('due-date-reminder', '[data-ddr]', context).forEach((root) => {
        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        const s = root.dataset;
        root.querySelectorAll('[data-ddr-count]').forEach((el) => {
          const due = parse(el.getAttribute('data-ddr-date'));
          if (!due) {
            return;
          }
          const days = Math.round((due - today) / 86400000);
          const num = el.querySelector('[data-ddr-num]');
          const unit = el.querySelector('[data-ddr-unit]');
          if (days < 0) {
            const item = el.closest('[data-ddr-item]');
            if (item) {
              item.remove();
              return;
            }
          }
          let n = '';
          let u = s.ddrPast;
          if (days > 1) { n = String(days); u = s.ddrMany; }
          else if (days === 1) { n = '1'; u = s.ddrOne; }
          else if (days === 0) { u = s.ddrDueToday; }
          if (num.textContent !== n || unit.textContent !== u) {
            num.textContent = n;
            unit.textContent = u;
            // Keep the space between number and words only when there is a number.
            if (num.nextSibling && num.nextSibling.nodeType === 3) { num.nextSibling.textContent = n ? ' ' : ''; }
            else if (n) { num.after(document.createTextNode(' ')); }
          }
          el.classList.toggle('ddr__count--today', days === 0);
          el.classList.toggle('ddr__count--past', days < 0);
        });
        const list = root.querySelector('.ddr__list');
        if (list && !list.children.length) {
          list.previousElementSibling?.remove();
          list.remove();
        }
      });
    },
  };
})(Drupal, once);
