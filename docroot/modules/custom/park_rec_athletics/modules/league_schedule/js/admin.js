/**
 * @file
 * League form: fills standings settings and game length from the sport.
 */
((Drupal, drupalSettings, once) => {
  'use strict';

  Drupal.behaviors.leagueScheduleSport = {
    attach(context) {
      const sports = (drupalSettings.leagueSchedule || {}).sports || {};
      once('ls-sport', 'select[data-ls-sport="add"]', context).forEach((select) => {
        const form = select.form;
        const live = form.querySelector('[data-ls-live]');
        select.addEventListener('change', () => {
          const s = sports[select.value];
          if (!s) {
            return;
          }
          const style = form.querySelector(`input[name="standings_style"][value="${s.style}"]`);
          if (style) {
            style.checked = true;
          }
          const ties = form.querySelector('input[name="ties_allowed"]');
          if (ties) {
            ties.checked = !!s.ties;
          }
          const rule = form.querySelector('select[name="tiebreak"]');
          if (rule) {
            rule.value = s.tiebreak;
          }
          const length = form.querySelector('input[data-ls-game-length]');
          if (length && s.gameLength) {
            length.value = s.gameLength;
          }
          if (live) {
            const styleLabel = style ? style.labels[0].textContent.trim() : '';
            live.textContent = Drupal.t('Settings changed to the @sport defaults: @style. Ties @ties. Game length @length minutes.', {
              '@sport': s.name,
              '@style': styleLabel,
              '@ties': s.ties ? Drupal.t('allowed') : Drupal.t('not allowed'),
              '@length': s.gameLength || 60,
            });
          }
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
