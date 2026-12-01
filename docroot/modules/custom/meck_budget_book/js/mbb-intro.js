/**
 * @file
 * Meck budget book 1.9.0: the Introduction section picker on /budget.
 *
 * Turns the list of sections and their previews (mbb-intro.html.twig) into
 * an ARIA tabs widget: a vertical tablist (horizontal on phones), one
 * preview shown, arrow keys, Home and End, roving tabindex. Without this
 * file every preview shows and the list links to them.
 */
(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.mbbIntro = {
    attach(context) {
      once('mbb-intro', '[data-mbb-intro]', context).forEach((root) => {
        const list = root.querySelector('.mbb-intro-pick__list');
        const tabs = Array.from(root.querySelectorAll('.mbb-intro-pick__tab'));
        const panels = tabs.map((t) => document.getElementById(t.getAttribute('href').slice(1)));
        if (!list || !tabs.length || panels.some((p) => !p)) {
          return;
        }
        root.classList.add('is-tabs');
        list.setAttribute('role', 'tablist');
        list.setAttribute('aria-label', Drupal.t('Introduction sections'));
        const wide = () => getComputedStyle(list).flexDirection !== 'row';
        const setOrientation = () => list.setAttribute('aria-orientation', wide() ? 'vertical' : 'horizontal');
        setOrientation();
        window.addEventListener('resize', setOrientation);
        list.querySelectorAll(':scope > li').forEach((li) => li.setAttribute('role', 'presentation'));
        tabs.forEach((t, i) => {
          t.setAttribute('role', 'tab');
          t.setAttribute('aria-controls', panels[i].id);
          panels[i].setAttribute('role', 'tabpanel');
          panels[i].setAttribute('aria-labelledby', t.id);
          panels[i].tabIndex = 0;
        });
        const show = (i, focus) => {
          tabs.forEach((t, j) => {
            const on = j === i;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            panels[j].hidden = !on;
          });
          if (focus) {
            tabs[i].focus();
            tabs[i].scrollIntoView({ block: 'nearest', inline: 'nearest' });
          }
        };
        tabs.forEach((t, i) => {
          t.addEventListener('click', (e) => {
            e.preventDefault();
            show(i, false);
          });
          t.addEventListener('keydown', (e) => {
            const n = tabs.length;
            const next = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
            let to = null;
            if (next) {
              to = (i + next + n) % n;
            }
            else if (e.key === 'Home') {
              to = 0;
            }
            else if (e.key === 'End') {
              to = n - 1;
            }
            if (to !== null) {
              e.preventDefault();
              show(to, true);
            }
          });
        });
        const hash = decodeURIComponent(location.hash.slice(1));
        const start = Math.max(0, panels.findIndex((p) => p.id === hash));
        show(start, false);
      });
    },
  };

})(Drupal, once);
