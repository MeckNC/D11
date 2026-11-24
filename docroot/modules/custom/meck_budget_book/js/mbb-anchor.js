/**
 * @file
 * Keeps in-page jumps on budget pages below the site's sticky header.
 *
 * The meck theme pins its header (position: fixed) only after the page
 * scrolls. That pulls the page up by the header height just after the
 * browser has jumped to an anchor, so the target ends up under the header
 * and logo. Charts and phone table cards can also change the page height
 * after a direct link loads. Once the scroll settles, this lines the target
 * up with its CSS scroll-margin-top again (css/mbb.css, --mbb-header-h).
 * It stops as soon as the visitor scrolls, types or touches the page.
 */
(function (Drupal, once) {
  'use strict';

  let run = 0;
  const stop = () => { run += 1; };
  ['wheel', 'touchstart', 'keydown', 'mousedown'].forEach((t) => window.addEventListener(t, stop, { passive: true, capture: true }));

  const find = (hash) => {
    if (!hash || hash.length < 2) { return null; }
    let el = null;
    try { el = document.getElementById(decodeURIComponent(hash.slice(1))); }
    catch (e) { return null; }
    return el && el.closest('.mbb-wrap, .mbb') ? el : null;
  };

  const align = (el, id, tries) => {
    if (id !== run || !el.isConnected) { return; }
    // Back to top (#mbb-top, 1.2.1) belongs at the very top of the page.
    const want = parseFloat(getComputedStyle(el).scrollMarginTop) || 0;
    const d = el.id === 'mbb-top' ? -Math.round(window.scrollY) : Math.round(el.getBoundingClientRect().top - want);
    const max = document.documentElement.scrollHeight - window.innerHeight;
    if (Math.abs(d) > 2 && !(d > 0 && window.scrollY >= max - 1)) {
      window.scrollBy({ top: d, left: 0, behavior: 'instant' });
    }
    if (tries > 0) { setTimeout(() => align(el, id, tries - 1), 300); }
  };

  const settle = (el) => {
    if (!el) { return; }
    // A click or keypress that started this jump must not cancel it.
    setTimeout(() => {
      const id = ++run;
      let done = false;
      const go = () => {
        if (done) { return; }
        done = true;
        window.removeEventListener('scrollend', go);
        requestAnimationFrame(() => align(el, id, 3));
      };
      if ('onscrollend' in window) {
        window.addEventListener('scrollend', go);
        setTimeout(go, 1500);
      }
      else {
        setTimeout(go, 700);
      }
    }, 0);
  };

  Drupal.behaviors.mbbAnchor = {
    attach(context) {
      once('mbb-anchor', 'html', context).forEach(() => {
        document.addEventListener('click', (e) => {
          const a = e.target.closest && e.target.closest('a[href*="#"]');
          if (!a || a.origin !== location.origin || a.pathname !== location.pathname) { return; }
          settle(find(a.hash));
        });
        window.addEventListener('hashchange', () => settle(find(location.hash)));
        if (location.hash) {
          const el = find(location.hash);
          if (document.readyState === 'complete') { settle(el); }
          else { window.addEventListener('load', () => settle(el), { once: true }); }
        }
      });
    },
  };
})(Drupal, once);
