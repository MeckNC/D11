/**
 * @file
 * Meck Tabbed: ARIA tabs.
 *
 * - Roving tabindex: Tab moves into the selected tab, then into its panel.
 * - Left/Right (and Up/Down) move to the previous/next tab, Home/End to the
 *   first/last; the tab opens as it gets focus (automatic activation).
 * - Click opens a tab without reloading (modifier clicks still open the
 *   ?tab= link in a new tab/window) and updates ?tab= in the address bar,
 *   so the address can be shared.
 * - ?tab=<slug> opens that tab (the server already does this; this also
 *   covers cached pages).
 * - Phone Swipe layout: fade + arrow cue where more tabs are hidden.
 * - Phone Stack layout: the tab list is vertical (aria-orientation).
 * - 1.2.0: the View all link on the tab row follows the open tab (one link
 *   per tab, only the open tab's link is shown; none for a tab without a
 *   link).
 */
((Drupal, once) => {
  const PHONE = '(max-width: 600px)';

  function init(root) {
    const list = root.querySelector('[role="tablist"]');
    const bar = root.querySelector('.meck-tabs__bar');
    const tabs = Array.from(root.querySelectorAll('[role="tab"]'));
    if (!list || !tabs.length) {
      return;
    }
    const panelOf = (tab) => document.getElementById(tab.getAttribute('aria-controls'));
    const more = Array.from(root.querySelectorAll('.meck-tabs__more[data-for]'));

    function cue() {
      if (!bar) {
        return;
      }
      const max = list.scrollWidth - list.clientWidth;
      bar.toggleAttribute('data-more-left', list.scrollLeft > 2);
      bar.toggleAttribute('data-more-right', max - list.scrollLeft > 2);
    }

    function select(tab, focus, updateUrl) {
      tabs.forEach((t) => {
        const on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        const panel = panelOf(t);
        if (panel) {
          panel.hidden = !on;
        }
      });
      more.forEach((a) => {
        a.hidden = a.dataset.for !== tab.dataset.slug;
      });
      if (focus) {
        tab.focus({ preventScroll: true });
      }
      // Keep the tab visible in a scrolling row without moving the page.
      if (list.scrollWidth > list.clientWidth) {
        const l = tab.offsetLeft - list.offsetLeft;
        if (l < list.scrollLeft) {
          list.scrollLeft = l - 8;
        }
        else if (l + tab.offsetWidth > list.scrollLeft + list.clientWidth) {
          list.scrollLeft = l + tab.offsetWidth - list.clientWidth + 8;
        }
      }
      if (updateUrl && window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab.dataset.slug);
        window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
      }
      cue();
    }

    tabs.forEach((tab, i) => {
      tab.addEventListener('click', (e) => {
        if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
          return;
        }
        e.preventDefault();
        select(tab, true, true);
      });
      tab.addEventListener('keydown', (e) => {
        let next = null;
        switch (e.key) {
          case 'ArrowRight':
          case 'ArrowDown':
            next = tabs[(i + 1) % tabs.length];
            break;

          case 'ArrowLeft':
          case 'ArrowUp':
            next = tabs[(i - 1 + tabs.length) % tabs.length];
            break;

          case 'Home':
            next = tabs[0];
            break;

          case 'End':
            next = tabs[tabs.length - 1];
            break;

          case ' ':
            next = tab;
            break;

          default:
            return;
        }
        e.preventDefault();
        select(next, true, true);
      });
    });

    if (root.dataset.phone === 'stack' && window.matchMedia) {
      const mq = window.matchMedia(PHONE);
      const orient = () => {
        if (mq.matches) {
          list.setAttribute('aria-orientation', 'vertical');
        }
        else {
          list.removeAttribute('aria-orientation');
        }
      };
      orient();
      if (mq.addEventListener) {
        mq.addEventListener('change', orient);
      }
    }

    const wanted = new URLSearchParams(window.location.search).get('tab');
    const deep = wanted && tabs.find((t) => t.dataset.slug === wanted.toLowerCase());
    if (deep && deep.getAttribute('aria-selected') !== 'true') {
      select(deep, false, false);
    }
    else {
      const current = tabs.find((t) => t.getAttribute('aria-selected') === 'true');
      if (current) {
        select(current, false, false);
      }
    }

    list.addEventListener('scroll', cue, { passive: true });
    window.addEventListener('resize', cue);
    cue();
  }

  Drupal.behaviors.meckTabs = {
    attach(context) {
      once('meck-tabs', '[data-meck-tabs]', context).forEach(init);
    },
  };
})(Drupal, once);
