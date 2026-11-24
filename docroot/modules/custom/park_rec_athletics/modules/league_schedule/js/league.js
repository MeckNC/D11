/**
 * @file
 * Team filter for the league schedule.
 *
 * Without JavaScript the filter form reloads the page with ?ls_team=ID.
 * With JavaScript it filters in place, announces the result in its status
 * line and keeps the address bar in step.
 *
 * Weeks: each week title becomes a disclosure button (aria-expanded,
 * aria-controls) that shows or hides the week's panel. Past weeks start
 * folded, this week and upcoming weeks start open. Without JavaScript the
 * titles stay plain headings and every week is open.
 */
((Drupal, once) => {
  'use strict';

  function setWeek(week, open) {
    const button = week.querySelector('.ls-week__toggle');
    const panel = week.querySelector('[data-ls-panel]');
    if (!button || !panel) {
      return;
    }
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    panel.hidden = !open;
    week.classList.toggle('is-open', open);
  }

  function initWeeks(root) {
    const filter = root.querySelector('[data-ls-filter]');
    // A page rendered for one team keeps every week open.
    const serverTeam = filter ? filter.getAttribute('data-ls-server-team') : '0';
    root.querySelectorAll('[data-ls-week]').forEach((week) => {
      const span = week.querySelector('[data-ls-toggle]');
      if (!span) {
        return;
      }
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'ls-week__toggle';
      button.setAttribute('aria-controls', span.getAttribute('data-ls-controls'));
      while (span.firstChild) {
        button.appendChild(span.firstChild);
      }
      span.replaceWith(button);
      button.addEventListener('click', () => {
        setWeek(week, button.getAttribute('aria-expanded') !== 'true');
      });
      setWeek(week, !(week.hasAttribute('data-ls-collapsed') && (!serverTeam || serverTeam === '0')));
    });
    root.classList.add('ls--js');
  }

  function apply(form) {
    const root = form.closest('[data-league-schedule]');
    const select = form.querySelector('select');
    const status = form.querySelector('[data-ls-status]');
    const team = select.value;
    const name = select.options[select.selectedIndex].text;
    let shown = 0;
    root.querySelectorAll('.ls-game').forEach((game) => {
      const ids = (game.getAttribute('data-ls-teams') || '').split(' ');
      const show = team === '0' || ids.includes(team);
      game.hidden = !show;
      if (show) {
        shown += 1;
      }
    });
    root.querySelectorAll('[data-ls-day]').forEach((day) => {
      const games = day.querySelectorAll('.ls-game');
      const visible = day.querySelectorAll('.ls-game:not([hidden])');
      day.hidden = games.length > 0 && visible.length === 0 && !day.querySelector('.ls-day__skip');
    });
    root.querySelectorAll('[data-ls-week]').forEach((week) => {
      week.hidden = week.querySelectorAll('[data-ls-day]:not([hidden])').length === 0;
      // Open folded weeks that hold the chosen team's games so they can be
      // reached; "All teams" leaves weeks as they are.
      if (team !== '0' && !week.hidden) {
        setWeek(week, true);
      }
    });
    const none = root.querySelector('[data-ls-none]');
    if (none) {
      none.hidden = shown > 0;
    }
    status.textContent = team === '0'
      ? Drupal.formatPlural(shown, 'Showing 1 game for all teams.', 'Showing @count games for all teams.')
      : Drupal.formatPlural(shown, 'Showing 1 game for @team.', 'Showing @count games for @team.', { '@team': name });
    if (window.history && window.history.replaceState) {
      const url = new URL(window.location.href);
      if (team === '0') {
        url.searchParams.delete('ls_team');
      }
      else {
        url.searchParams.set('ls_team', team);
      }
      window.history.replaceState(null, '', url.toString());
    }
  }

  Drupal.behaviors.leagueScheduleWeeks = {
    attach(context) {
      once('ls-weeks', '[data-league-schedule]', context).forEach(initWeeks);
    },
  };

  Drupal.behaviors.leagueScheduleFilter = {
    attach(context) {
      once('ls-filter', '[data-ls-filter]', context).forEach((form) => {
        form.addEventListener('submit', (event) => {
          // Pages rendered for one team only list that team's games, so let
          // the browser reload them; otherwise filter in place.
          if (form.getAttribute('data-ls-server-team') === '0') {
            event.preventDefault();
            apply(form);
          }
        });
      });
    },
  };
})(Drupal, once);
