/**
 * @file
 * Volunteer opportunities: category filter buttons and the announced count.
 *
 * Each filter is a toggle button (aria-pressed); one is pressed at a time.
 * The count line is role="status", so "Showing 2 of 6 opportunities" is
 * read after each choice without moving focus. Cards whose last day has
 * passed (on a cached page) are removed.
 */
((Drupal, once) => {
  Drupal.behaviors.volunteerOpportunities = {
    attach(context) {
      once('volunteer-opportunities', '[data-vol]', context).forEach((root) => {
        const count = root.querySelector('[data-vol-count]');
        const none = root.querySelector('[data-vol-none]');
        const cards = () => [...root.querySelectorAll('[data-vol-cat]')];
        if (root.hasAttribute('data-vol-hide-past')) {
          const now = new Date();
          const pad = (n) => String(n).padStart(2, '0');
          const today = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
          cards().forEach((card) => {
            const last = card.getAttribute('data-vol-last');
            if (last && last < today) {
              card.remove();
            }
          });
        }
        const filter = root.querySelector('[data-vol-filter]');
        const say = (shown, total) => {
          if (!count) {
            return;
          }
          count.textContent = shown === total
            ? Drupal.formatPlural(total, 'Showing 1 opportunity', 'Showing all @count opportunities')
            : Drupal.t('Showing @shown of @total opportunities', { '@shown': shown, '@total': total });
        };
        if (count) {
          // Quietly fix the count if cards were removed above.
          const n = cards().length;
          count.textContent = Drupal.formatPlural(n, '1 opportunity', '@count opportunities');
        }
        if (!filter) {
          return;
        }
        const chips = [...filter.querySelectorAll('[data-vol-chip]')];
        // Hide filter buttons whose cards were all removed.
        chips.forEach((chip) => {
          const key = chip.getAttribute('data-vol-chip');
          if (key && !cards().some((c) => c.getAttribute('data-vol-cat') === key)) {
            chip.closest('li').remove();
          }
        });
        if (filter.querySelectorAll('[data-vol-chip]').length < 3) {
          return;
        }
        filter.hidden = false;
        filter.addEventListener('click', (event) => {
          const chip = event.target.closest('[data-vol-chip]');
          if (!chip || !filter.contains(chip)) {
            return;
          }
          const key = chip.getAttribute('data-vol-chip');
          filter.querySelectorAll('[data-vol-chip]').forEach((b) => b.setAttribute('aria-pressed', b === chip ? 'true' : 'false'));
          let shown = 0;
          const all = cards();
          all.forEach((card) => {
            const match = key === '' || card.getAttribute('data-vol-cat') === key;
            card.hidden = !match;
            shown += match ? 1 : 0;
          });
          if (none) {
            none.hidden = shown > 0;
          }
          say(shown, all.length);
        });
      });
    },
  };
})(Drupal, once);
