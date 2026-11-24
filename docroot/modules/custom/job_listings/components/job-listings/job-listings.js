/**
 * @file
 * Job openings: filters the list in place and updates the announced count.
 *
 * Without this script the filters are a plain GET form handled on the server.
 */
((Drupal, once) => {
  Drupal.behaviors.jobListings = {
    attach(context) {
      once('job-listings', '[data-job-form]', context).forEach((form) => {
        const root = form.closest('[data-job]');
        const select = form.querySelector('[data-job-dept-select]');
        const input = form.querySelector('[data-job-q]');
        const items = root.querySelectorAll('[data-job-item]');
        const count = root.querySelector('[data-job-count]');
        const none = root.querySelector('[data-job-none]');
        let timer = 0;

        const apply = (reannounce) => {
          const dept = select ? select.value : '';
          const words = input.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
          let shown = 0;
          items.forEach((li) => {
            const text = li.dataset.jobText || '';
            const match = (!dept || li.dataset.jobDept === dept) && words.every((w) => text.includes(w));
            li.hidden = !match;
            shown += match ? 1 : 0;
          });
          const message = Drupal.formatPlural(shown, '1 job found', '@count jobs found');
          if (reannounce && count.textContent === message) {
            // Same result: clear first so screen readers hear it again.
            count.textContent = '';
            setTimeout(() => { count.textContent = message; }, 100);
          }
          else {
            count.textContent = message;
          }
          if (none) {
            none.hidden = shown > 0;
          }
          const url = new URL(window.location.href);
          [[select, dept], [input, input.value.trim()]].forEach(([el, value]) => {
            if (el) {
              if (value) {
                url.searchParams.set(el.name, value);
              }
              else {
                url.searchParams.delete(el.name);
              }
            }
          });
          window.history.replaceState(window.history.state, '', url.pathname + url.search);
        };

        form.addEventListener('submit', (event) => {
          event.preventDefault();
          clearTimeout(timer);
          apply(true);
        });
        if (select) {
          select.addEventListener('change', () => apply(false));
        }
        input.addEventListener('input', () => {
          clearTimeout(timer);
          timer = setTimeout(() => apply(false), 500);
        });
      });
    },
  };
})(Drupal, once);
