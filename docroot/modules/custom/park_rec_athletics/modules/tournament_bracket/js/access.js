/**
 * @file
 * Tournament Bracket: live "can score N tournaments" summary.
 */
((Drupal, once) => {
  Drupal.behaviors.tournamentAccess = {
    attach(context) {
      once('tb-access', 'form.tb-access', context).forEach((form) => {
        const summary = form.querySelector('[data-tb-summary]');
        if (!summary) {
          return;
        }
        let counts = {};
        try {
          counts = JSON.parse(form.dataset.tbCounts || '{}');
        } catch (e) {
          counts = {};
        }
        const name = summary.dataset.tbName || '';
        const checked = (selector) =>
          Array.from(form.querySelectorAll(`${selector} input:checked`)).map(
            (input) => input.value,
          );

        function update() {
          const scope = form.querySelector('input[name="scope"]:checked');
          const all = scope && scope.value === 'all';
          const sports = checked('[data-drupal-selector="edit-sports"]');
          const ages = checked('[data-drupal-selector="edit-age-groups"]');
          let n = 0;
          Object.keys(counts).forEach((key) => {
            const [sport, age] = key.split('|');
            if (all || (sports.includes(sport) && ages.includes(age))) {
              n += counts[key];
            }
          });
          const text = Drupal.formatPlural(
            n,
            '@name can score 1 open tournament right now.',
            '@name can score @count open tournaments right now.',
            { '@name': name },
          );
          if (summary.textContent !== text) {
            summary.textContent = text;
          }
        }

        form.addEventListener('change', update);
      });
    },
  };
})(Drupal, once);
