/**
 * @file
 * Tournament Bracket: score entry helpers.
 *
 * - Adds large − / + buttons next to each score box.
 * - Says who wins "by score" as the numbers are typed.
 * - When a correction would change who advances, shows the server-written
 *   warning (in a polite live region) before the scorekeeper saves.
 *
 * The form works without JavaScript; the server checks everything again.
 */
((Drupal, once) => {
  Drupal.behaviors.tournamentScore = {
    attach(context) {
      once('tb-score', 'form.tb-score', context).forEach((form) => {
        const inputs = Array.from(form.querySelectorAll('[data-tb-score]'));
        const warn = form.querySelector('.tb-warn');
        const byScore = form.querySelector('[data-tb-byscore]');
        const byScoreDefault = byScore ? byScore.textContent : '';
        const max = 999;
        let lastWarning = '';

        function value(input) {
          const v = input.value.trim();
          return /^\d+$/.test(v) ? parseInt(v, 10) : null;
        }

        function scoreWinner() {
          if (inputs.length !== 2) {
            return null;
          }
          const a = value(inputs[0]);
          const b = value(inputs[1]);
          if (a === null || b === null || a === b) {
            return null;
          }
          return a > b ? 1 : 2;
        }

        function choice() {
          const checked = form.querySelector('input[name="result"]:checked');
          return checked ? checked.value : 'score';
        }

        function winner() {
          switch (choice()) {
            case 'ff2':
              return 1;
            case 'ff1':
              return 2;
            case 'clear':
              return 0;
            default:
              return scoreWinner();
          }
        }

        function update() {
          if (byScore && inputs.length === 2) {
            const a = value(inputs[0]);
            const b = value(inputs[1]);
            const w = scoreWinner();
            if (w) {
              const hi = Math.max(a, b);
              const lo = Math.min(a, b);
              byScore.textContent = Drupal.t('(@team wins @hi–@lo)', {
                '@team': inputs[w - 1].dataset.tbTeam,
                '@hi': hi,
                '@lo': lo,
              });
            } else if (a !== null && b !== null) {
              byScore.textContent = Drupal.t(
                '(tied: a game cannot end in a tie)',
              );
            } else {
              byScore.textContent = byScoreDefault;
            }
          }
          if (!warn) {
            return;
          }
          const current = parseInt(warn.dataset.tbCurrent || '0', 10);
          const w = winner();
          let text = '';
          // Only a change to an existing result needs a warning.
          if (current && w !== null && w !== current) {
            text = warn.getAttribute(`data-tb-effect-${w}`) || '';
          }
          if (text !== lastWarning) {
            lastWarning = text;
            warn.textContent = text;
            warn.classList.toggle('is-shown', text !== '');
          }
        }

        inputs.forEach((input) => {
          const team = input.dataset.tbTeam || '';
          const make = (step, label, sign) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `tb-step tb-step--${step > 0 ? 'up' : 'down'}`;
            button.setAttribute('aria-label', label);
            button.textContent = sign;
            button.addEventListener('click', () => {
              const v = value(input) ?? 0;
              input.value = String(Math.min(max, Math.max(0, v + step)));
              input.dispatchEvent(new Event('input', { bubbles: true }));
              input.dispatchEvent(new Event('change', { bubbles: true }));
            });
            return button;
          };
          const wrap = document.createElement('span');
          wrap.className = 'tb-stepper';
          input.parentNode.insertBefore(wrap, input);
          wrap.appendChild(
            make(-1, Drupal.t('Subtract 1 from @team', { '@team': team }), '−'),
          );
          wrap.appendChild(input);
          wrap.appendChild(
            make(1, Drupal.t('Add 1 to @team', { '@team': team }), '+'),
          );
        });

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
      });
    },
  };
})(Drupal, once);
