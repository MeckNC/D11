/**
 * @file
 * Meck budget book 1.13.0: the Introduction carousel on /budget.
 *
 * Turns the list of sections and their previews (mbb-intro.html.twig) into
 * a carousel (WAI-ARIA APG carousel pattern, no auto-rotation): one preview
 * shown, Previous and Next buttons (small Meck Buttons, wrapping round),
 * the section list as numbered dots between them, and a "2 of 6" count.
 * Keys, anywhere in the carousel: Left and Right arrows step, Home and End
 * go to the first and last. Swipe steps on touch screens. The shown slide
 * is announced (aria-live polite); a link to #<section id> opens that
 * slide. Without this file every preview shows and the list links to them.
 */
(function (Drupal, once) {
  'use strict';

  const ARROW = (d) => '<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="' + (d < 0 ? 'M10.5 2.5 5 8l5.5 5.5' : 'M5.5 2.5 11 8l-5.5 5.5') + '" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  Drupal.behaviors.mbbIntro = {
    attach(context) {
      once('mbb-intro', '[data-mbb-intro]', context).forEach((root) => {
        const list = root.querySelector('.mbb-intro-pick__list');
        const box = root.querySelector('.mbb-intro-pick__panels');
        const dots = Array.from(root.querySelectorAll('.mbb-intro-pick__tab'));
        const slides = dots.map((t) => document.getElementById(t.getAttribute('href').slice(1)));
        const n = slides.length;
        if (!list || !box || !n || slides.some((p) => !p)) {
          return;
        }
        const titles = slides.map((p) => (p.querySelector('.mbb-intro-pick__h') || p).textContent.trim());
        root.classList.add('is-carousel');
        root.setAttribute('role', 'region');
        root.setAttribute('aria-roledescription', Drupal.t('carousel'));
        root.setAttribute('aria-label', Drupal.t('Introduction sections'));
        box.setAttribute('aria-live', 'polite');
        slides.forEach((p, i) => {
          p.setAttribute('role', 'group');
          p.setAttribute('aria-roledescription', Drupal.t('slide'));
          p.removeAttribute('aria-labelledby');
          p.setAttribute('aria-label', Drupal.t('@i of @n: @t', { '@i': i + 1, '@n': n, '@t': titles[i] }));
        });

        // Controls: Previous, the dots, the count, Next.
        const bar = document.createElement('div');
        bar.className = 'mbb-intro-pick__ctl';
        const mk = (d) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'meck-button meck-button--white meck-button--purple meck-button--small mbb-intro-pick__step';
          b.innerHTML = d < 0
            ? ARROW(-1) + '<span class="mbb-intro-pick__step-t">' + Drupal.t('Previous') + '</span><span class="mbb-vh"></span>'
            : '<span class="mbb-intro-pick__step-t">' + Drupal.t('Next') + '</span><span class="mbb-vh"></span>' + ARROW(1);
          return b;
        };
        const prev = mk(-1);
        const next = mk(1);
        const count = document.createElement('p');
        count.className = 'mbb-intro-pick__count';
        count.setAttribute('aria-hidden', 'true');
        list.setAttribute('aria-label', Drupal.t('Choose a section'));
        bar.append(prev, list, next);
        root.append(bar);
        box.prepend(count);

        let cur = 0;
        const show = (i, focusDot) => {
          cur = (i + n) % n;
          slides.forEach((p, j) => { p.hidden = j !== cur; });
          dots.forEach((t, j) => {
            if (j === cur) {
              t.setAttribute('aria-current', 'true');
            }
            else {
              t.removeAttribute('aria-current');
            }
          });
          count.textContent = Drupal.t('@i of @n', { '@i': cur + 1, '@n': n });
          prev.querySelector('.mbb-vh').textContent = ': ' + titles[(cur - 1 + n) % n];
          next.querySelector('.mbb-vh').textContent = ': ' + titles[(cur + 1) % n];
          if (focusDot) {
            dots[cur].focus();
          }
        };
        prev.addEventListener('click', () => show(cur - 1, false));
        next.addEventListener('click', () => show(cur + 1, false));
        dots.forEach((t, i) => {
          t.setAttribute('aria-label', Drupal.t('Section @i: @t', { '@i': i + 1, '@t': titles[i] }));
          t.addEventListener('click', (e) => {
            e.preventDefault();
            show(i, false);
          });
        });
        root.addEventListener('keydown', (e) => {
          if (e.altKey || e.ctrlKey || e.metaKey || e.target.closest('input, textarea, select, [contenteditable]')) {
            return;
          }
          const to = { ArrowLeft: cur - 1, ArrowRight: cur + 1, Home: 0, End: n - 1 }[e.key];
          if (to === undefined) {
            return;
          }
          e.preventDefault();
          show(to, e.target.classList.contains('mbb-intro-pick__tab'));
        });
        // Swipe (touch): a mostly sideways move of 40px or more.
        let x0 = null;
        let y0 = null;
        box.addEventListener('touchstart', (e) => {
          x0 = e.touches[0].clientX;
          y0 = e.touches[0].clientY;
        }, { passive: true });
        box.addEventListener('touchend', (e) => {
          if (x0 === null) {
            return;
          }
          const dx = e.changedTouches[0].clientX - x0;
          const dy = e.changedTouches[0].clientY - y0;
          x0 = null;
          if (Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy) * 1.5) {
            show(cur + (dx < 0 ? 1 : -1), false);
          }
        }, { passive: true });

        const hash = decodeURIComponent(location.hash.slice(1));
        show(Math.max(0, slides.findIndex((p) => p.id === hash)), false);
        window.addEventListener('hashchange', () => {
          const k = slides.findIndex((p) => p.id === decodeURIComponent(location.hash.slice(1)));
          if (k >= 0) {
            show(k, false);
          }
        });
      });
    },
  };

})(Drupal, once);
