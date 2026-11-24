/**
 * @file
 * Tournament Bracket: one round at a time on phones.
 *
 * Under 768px, when the block is set to "tabs", the rounds become tab
 * panels with a row of round buttons (arrow keys, Home and End move between
 * them). The champion card stays visible. Without JavaScript, or on wider
 * screens, every round is shown.
 */
((Drupal, once) => {
  const query = window.matchMedia('(max-width: 767px)');

  function setup(root) {
    const rounds = Array.from(
      root.querySelectorAll('.tb-round:not(.tb-round--champ)'),
    );
    const scroll = root.querySelector('.tb-scroll');
    if (rounds.length < 2 || !scroll) {
      return;
    }
    const list = document.createElement('div');
    list.className = 'tb-tabs';
    list.setAttribute('role', 'tablist');
    list.setAttribute('aria-label', Drupal.t('Rounds'));
    const tabs = rounds.map((round) => {
      const title = round.querySelector('.tb-round__title');
      const button = document.createElement('button');
      button.type = 'button';
      button.id = `${round.id}-tab`;
      button.setAttribute('role', 'tab');
      button.setAttribute('aria-controls', round.id);
      button.textContent = title.firstChild
        ? title.firstChild.textContent.trim()
        : round.id;
      list.appendChild(button);
      return button;
    });
    scroll.parentNode.insertBefore(list, scroll);

    let current = Math.max(
      0,
      rounds.findIndex((r) => r.classList.contains('is-current')),
    );

    function select(index, focus) {
      current = index;
      tabs.forEach((tab, i) => {
        const on = i === index;
        tab.setAttribute('aria-selected', on ? 'true' : 'false');
        tab.tabIndex = on ? 0 : -1;
        rounds[i].hidden = !on;
      });
      if (focus) {
        tabs[index].focus();
      }
    }

    function apply() {
      if (query.matches) {
        root.classList.add('is-tabbed');
        rounds.forEach((round, i) => {
          round.setAttribute('role', 'tabpanel');
          round.setAttribute('aria-labelledby', tabs[i].id);
        });
        // The region only scrolls sideways on wide screens.
        scroll.removeAttribute('tabindex');
        select(current, false);
      } else {
        root.classList.remove('is-tabbed');
        rounds.forEach((round) => {
          round.hidden = false;
          round.removeAttribute('role');
          round.setAttribute('aria-labelledby', `${round.id}-h`);
        });
        scroll.setAttribute('tabindex', '0');
      }
    }

    tabs.forEach((tab, i) => {
      tab.addEventListener('click', () => select(i, false));
      tab.addEventListener('keydown', (event) => {
        const last = tabs.length - 1;
        const keys = {
          ArrowRight: i === last ? 0 : i + 1,
          ArrowLeft: i === 0 ? last : i - 1,
          Home: 0,
          End: last,
        };
        if (event.key in keys) {
          event.preventDefault();
          select(keys[event.key], true);
        }
      });
    });

    // "See this game in the bracket": open the round that holds the game.
    root.addEventListener('click', (event) => {
      const link = event.target.closest('a[href^="#"]');
      if (!link) {
        return;
      }
      const target = root.querySelector(
        `#${CSS.escape(link.getAttribute('href').slice(1))}`,
      );
      if (!target) {
        return;
      }
      const round = target.closest('.tb-round');
      const index = rounds.indexOf(round);
      if (query.matches && index > -1) {
        select(index, false);
      }
      event.preventDefault();
      target.scrollIntoView({ block: 'center' });
      target.focus({ preventScroll: true });
    });

    query.addEventListener('change', apply);
    apply();
  }

  Drupal.behaviors.tournamentBracket = {
    attach(context) {
      once('tb-bracket', '.tb[data-tb-mobile="tabs"]', context).forEach(
        setup,
      );
      once('tb-bracket-links', '.tb[data-tb-mobile="list"]', context).forEach(
        (root) => {
          root.addEventListener('click', (event) => {
            const link = event.target.closest('a[href^="#"]');
            const target =
              link &&
              root.querySelector(
                `#${CSS.escape(link.getAttribute('href').slice(1))}`,
              );
            if (target) {
              event.preventDefault();
              target.scrollIntoView({ block: 'center' });
              target.focus({ preventScroll: true });
            }
          });
        },
      );
    },
  };
})(Drupal, once);
