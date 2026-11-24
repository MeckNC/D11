/**
 * @file
 * Meck Accordion: progressive enhancement.
 *
 * The HTML has every panel open (aria-expanded="true", no hidden), so all
 * content is reachable without JavaScript. This behavior:
 * - closes the panels not marked data-start-open (several may stay open);
 * - toggles a panel on its button (Enter/Space are native to <button>);
 * - moves focus between headers with Up/Down (wrapping), Home and End;
 * - opens the panel named by the URL hash and scrolls to it, on load, on
 *   hashchange and on in-page links to the same hash;
 * - shows the optional Expand all / Collapse all button;
 * - uses hidden="until-found" where supported, so browser find opens panels.
 * Motion is skipped when the visitor prefers reduced motion.
 *
 * 1.0.1: the behavior is meckAccordionPanels (the meck theme's Datum/USWDS
 * accordion owns Drupal.behaviors.meckAccordion). Selectors stay on
 * [data-meck-accordion] and .meck-accordion__* only.
 */
((Drupal, once) => {
  const untilFound = 'onbeforematch' in document.body;
  const reduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  const prefersReduced = () => !!(reduce && reduce.matches);

  const reveals = new WeakMap();
  // Allow the 250 ms CSS reveal to finish before falling back.
  const revealTimeout = 300;

  function reveal(panel) {
    // Apply the previous cleanup before restarting the CSS animation.
    // eslint-disable-next-line no-unused-expressions
    panel.offsetWidth;
    const finish = (event) => {
      if (event && (event.target !== panel || event.pseudoElement)) {
        return;
      }
      window.clearTimeout(timer);
      panel.removeEventListener('animationend', finish);
      panel.removeEventListener('transitionend', finish);
      panel.classList.remove('is-opening');
      reveals.delete(panel);
    };
    const timer = window.setTimeout(finish, revealTimeout);
    reveals.set(panel, finish);
    panel.addEventListener('animationend', finish);
    panel.addEventListener('transitionend', finish);
    panel.classList.add('is-opening');
  }

  function panelOf(button) {
    return document.getElementById(button.getAttribute('aria-controls'));
  }

  function setOpen(button, open, animate) {
    const panel = panelOf(button);
    if (!panel) {
      return;
    }
    const finish = reveals.get(panel);
    if (finish) {
      finish();
    }
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      panel.removeAttribute('hidden');
      if (animate && !prefersReduced()) {
        reveal(panel);
      }
    }
    else if (untilFound) {
      panel.setAttribute('hidden', 'until-found');
    }
    else {
      panel.hidden = true;
    }
    const item = button.closest('.meck-accordion__item');
    if (item) {
      item.classList.toggle('is-open', open);
    }
    const root = button.closest('[data-meck-accordion]');
    if (root && root.meckAccordionPanelsSync) {
      root.meckAccordionPanelsSync();
    }
  }

  /**
   * The button of the panel an ID points at (item, button or panel ID).
   */
  function buttonFor(id) {
    if (!id) {
      return null;
    }
    let target = null;
    try {
      target = document.getElementById(decodeURIComponent(id));
    }
    catch (e) {
      target = document.getElementById(id);
    }
    if (!target) {
      return null;
    }
    const item = target.closest('.meck-accordion__item');
    if (!item || !item.closest('.meck-accordion.is-enhanced')) {
      return null;
    }
    return item.querySelector('.meck-accordion__button');
  }

  function openFromHash(hash, focus) {
    const button = buttonFor((hash || '').replace(/^#/, ''));
    if (!button) {
      return false;
    }
    setOpen(button, true, false);
    const item = button.closest('.meck-accordion__item');
    item.scrollIntoView({ block: 'start', behavior: prefersReduced() ? 'auto' : 'smooth' });
    if (focus) {
      button.focus({ preventScroll: true });
    }
    return true;
  }

  Drupal.behaviors.meckAccordionPanels = {
    attach(context) {
      once('meck-accordion-panels', '[data-meck-accordion]', context).forEach((root) => {
        // Only this accordion's own headers (not those of an accordion placed
        // inside one of its panels).
        const own = (el) => el.closest('[data-meck-accordion]') === root;
        const buttons = Array.from(root.querySelectorAll('.meck-accordion__button')).filter(own);
        const toggle = Array.from(root.querySelectorAll('.meck-accordion__toggle-all')).find(own) || null;
        const allOpen = () => buttons.every((b) => b.getAttribute('aria-expanded') === 'true');
        root.meckAccordionPanelsSync = () => {
          if (toggle) {
            toggle.textContent = allOpen() ? Drupal.t('Collapse all') : Drupal.t('Expand all');
          }
        };
        root.classList.add('is-enhanced');
        buttons.forEach((button) => {
          setOpen(button, button.hasAttribute('data-start-open'), false);
          button.addEventListener('click', () => {
            setOpen(button, button.getAttribute('aria-expanded') !== 'true', true);
          });
          button.addEventListener('keydown', (e) => {
            const i = buttons.indexOf(button);
            let next = null;
            if (e.key === 'ArrowDown') {
              next = buttons[(i + 1) % buttons.length];
            }
            else if (e.key === 'ArrowUp') {
              next = buttons[(i - 1 + buttons.length) % buttons.length];
            }
            else if (e.key === 'Home') {
              [next] = buttons;
            }
            else if (e.key === 'End') {
              next = buttons[buttons.length - 1];
            }
            if (next) {
              e.preventDefault();
              next.focus();
            }
          });
          const panel = panelOf(button);
          if (panel) {
            panel.addEventListener('beforematch', () => setOpen(button, true, false));
          }
        });
        if (toggle) {
          toggle.closest('.meck-accordion__toolbar').hidden = false;
          toggle.addEventListener('click', () => {
            const open = !allOpen();
            buttons.forEach((b) => setOpen(b, open, false));
          });
        }
        root.meckAccordionPanelsSync();
        window.requestAnimationFrame(() => window.requestAnimationFrame(() => root.classList.add('is-ready')));
        if (window.location.hash) {
          openFromHash(window.location.hash, false);
        }
      });

      once('meck-accordion-panels-hash', 'html', context).forEach(() => {
        window.addEventListener('hashchange', () => openFromHash(window.location.hash, true));
        // A link to the hash already in the address bar fires no hashchange.
        document.addEventListener('click', (e) => {
          const link = e.target.closest ? e.target.closest('a[href*="#"]') : null;
          if (!link || link.hash === '' || link.hash !== window.location.hash) {
            return;
          }
          if (link.pathname === window.location.pathname && link.host === window.location.host && openFromHash(link.hash, true)) {
            e.preventDefault();
          }
        });
      });
    },
  };
})(Drupal, once);
