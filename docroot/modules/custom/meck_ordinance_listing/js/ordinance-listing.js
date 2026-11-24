/**
 * @file
 * Ordinance listing: results update in place (1.0.6).
 *
 * The block is a plain GET form with pager links, so it works without
 * JavaScript (the page reloads and lands on #<id>-results). With this
 * script, Search, Apply, the pager links and "Clear search and filters"
 * fetch the same URL, take this block's results region out of the answer
 * and swap it in, so the page does not reload or jump to the top.
 *
 * - The address bar follows with history.replaceState (shareable, and a
 *   reload shows the same results).
 * - The count line is a polite live region: "Showing 1 to 2 of 2 ordinances
 *   for “air”" is announced after each update.
 * - Focus: Search and Apply keep focus where it was. After a pager link the
 *   results region gets focus (the clicked link is gone); after "Clear" the
 *   search box does. The page only scrolls when the start of the results is
 *   above the window (after a pager link at the bottom).
 * - If the request fails, the browser simply goes to the URL (a normal
 *   reload), so nothing is ever lost.
 *
 * 1.0.15: a click on Search or Apply (the button, its icon or its label)
 * always submits this listing, even if an ancestor click listener would
 * have canceled the native submit. Enter in the search box is unchanged.
 */

((Drupal, once) => {
  'use strict';

  /**
   * The block (section) for an element's id in a fetched page.
   */
  const findSection = (doc, id) => {
    const el = doc.getElementById(id);
    return el && el.matches('[data-meck-ol]') ? el : null;
  };

  /**
   * Copies the form state (search text, topic, sort) from the answer.
   */
  const syncForm = (form, fresh) => {
    ['q', 'topic', 'sort'].forEach((name) => {
      const mine = form.elements.namedItem(name);
      const theirs = fresh.elements.namedItem(name);
      if (mine && theirs && mine.value !== theirs.value) {
        mine.value = theirs.value;
      }
    });
    // "Clear search and filters" next to Apply shows only while something
    // is active. Swap just the link, never the Apply button (it may have
    // focus).
    const actions = form.querySelector('.meck-ol__actions');
    const freshActions = fresh.querySelector('.meck-ol__actions');
    if (actions && freshActions) {
      const link = actions.querySelector('[data-meck-ol-nav="clear"]');
      const freshLink = freshActions.querySelector('[data-meck-ol-nav="clear"]');
      if (link && !freshLink) {
        link.remove();
      }
      else if (!link && freshLink) {
        actions.appendChild(document.importNode(freshLink, true));
      }
      else if (link && freshLink) {
        link.setAttribute('href', freshLink.getAttribute('href'));
      }
    }
  };

  Drupal.behaviors.meckOrdinanceListing = {
    attach(context) {
      // 1.0.12: summary text can be selected. CSS lifts the summary above
      // the card's stretched title link (only when this class is set, so
      // without JS the whole card stays a plain link). A click on the card
      // that does not land on the link or another control opens the card,
      // unless text in the card is selected (a mouse drag or a long press).
      once('meck-ol-card', '.meck-ol__card', context).forEach((card) => {
        const link = card.querySelector('.meck-ol__title a[href]');
        if (!link) {
          return;
        }
        // A press that moved more than 8px is a drag (selecting text), not a
        // click, even if it ended up selecting nothing.
        let down = null;
        card.addEventListener('pointerdown', (event) => {
          down = event.isPrimary ? [event.clientX, event.clientY] : null;
        });
        card.addEventListener('click', (event) => {
          if (event.defaultPrevented || event.button !== 0 || event.altKey) {
            return;
          }
          if (down && event.detail > 0 && Math.hypot(event.clientX - down[0], event.clientY - down[1]) > 8) {
            return;
          }
          if (event.target.closest('a[href], button, input, select, textarea, label, summary, [contenteditable], [tabindex]:not([tabindex="-1"])')) {
            return;
          }
          const selection = window.getSelection();
          if (selection && !selection.isCollapsed && String(selection).trim() !== '' && (card.contains(selection.anchorNode) || card.contains(selection.focusNode))) {
            return;
          }
          if (event.ctrlKey || event.metaKey || event.shiftKey) {
            window.open(link.href, '_blank', 'noopener');
            return;
          }
          link.click();
        });
        // 1.0.13: a middle click on the summary opens the card in a new
        // tab again (it lands on the summary, above the link, since 1.0.12).
        card.addEventListener('auxclick', (event) => {
          if (event.button !== 1 || event.defaultPrevented || event.target.closest('a[href], button, input, select, textarea, label, summary, [contenteditable]')) {
            return;
          }
          window.open(link.href, '_blank', 'noopener');
        });
      });

      once('meck-ol', '[data-meck-ol]', context).forEach((section) => {
        section.classList.add('meck-ol--js');
        const id = section.id;
        const form = section.querySelector('form.meck-ol__form');
        const region = section.querySelector('[data-meck-ol-region]');
        const count = section.querySelector('[data-meck-ol-count]');
        const body = section.querySelector('[data-meck-ol-body]');
        if (!id || !form || !region || !count || !body || !window.fetch || !window.DOMParser || !window.history.replaceState) {
          return;
        }
        let controller = null;
        let announceTimer = null;

        const go = async (url, how) => {
          const target = new URL(url, window.location.href);
          target.hash = '';
          if (controller) {
            controller.abort();
          }
          controller = new AbortController();
          const mine = controller;
          region.setAttribute('aria-busy', 'true');
          section.classList.add('meck-ol--loading');
          let doc;
          try {
            const response = await fetch(target.toString(), {
              credentials: 'same-origin',
              headers: { Accept: 'text/html' },
              signal: mine.signal,
            });
            if (!response.ok) {
              throw new Error('HTTP ' + response.status);
            }
            doc = new DOMParser().parseFromString(await response.text(), 'text/html');
          }
          catch (e) {
            if (e && e.name === 'AbortError') {
              return;
            }
            // Plain navigation, exactly as without JavaScript.
            window.location.assign(target.toString() + '#' + region.id);
            return;
          }
          if (mine !== controller) {
            return;
          }
          const fresh = findSection(doc, id);
          const freshBody = fresh && fresh.querySelector('[data-meck-ol-body]');
          const freshCount = fresh && fresh.querySelector('[data-meck-ol-count]');
          const freshForm = fresh && fresh.querySelector('form.meck-ol__form');
          if (!freshBody || !freshCount || !freshForm) {
            window.location.assign(target.toString() + '#' + region.id);
            return;
          }

          const before = region.getBoundingClientRect().top;
          Drupal.detachBehaviors(body);
          body.replaceChildren(...Array.from(freshBody.childNodes, (n) => document.importNode(n, true)));
          syncForm(form, freshForm);
          Drupal.attachBehaviors(body);

          // Announce: blank the live region first so the same text is still
          // read when it hasn't changed (for example the same search twice).
          // A no-break space keeps the line's height, so nothing below moves.
          const html = freshCount.innerHTML;
          count.textContent = '\u00a0';
          window.clearTimeout(announceTimer);
          announceTimer = window.setTimeout(() => {
            count.innerHTML = html;
          }, 120);

          window.history.replaceState(window.history.state, '', target.pathname + target.search + '#' + region.id);
          region.removeAttribute('aria-busy');
          section.classList.remove('meck-ol--loading');

          if (how === 'page') {
            region.focus({ preventScroll: true });
            if (before < 0) {
              region.scrollIntoView({ block: 'start' });
            }
          }
          else if (how === 'clear') {
            const input = form.elements.namedItem('q');
            (input || region).focus({ preventScroll: true });
          }
        };

        form.addEventListener('submit', (event) => {
          if (event.defaultPrevented) {
            return;
          }
          event.preventDefault();
          const url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
          url.search = new URLSearchParams(new FormData(form)).toString();
          go(url.toString(), 'submit');
        });

        // 1.0.15: clicking Search or Apply (the button, its icon or its
        // label) must submit this listing. A native submit-button click
        // can be canceled by an ancestor click listener (the default
        // action is then skipped), while Enter still works because it
        // fires submit on the form directly. Handle the click in the
        // capture phase and requestSubmit so the submit listener above
        // always runs. stopPropagation keeps a later ancestor from
        // canceling it; it does not affect card or pager clicks.
        form.querySelectorAll('button[type="submit"]').forEach((btn) => {
          btn.addEventListener('click', (event) => {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
              return;
            }
            event.preventDefault();
            event.stopPropagation();
            if (typeof form.requestSubmit === 'function') {
              form.requestSubmit(btn);
            }
            else {
              form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            }
          }, true);
        });

        // 1.0.11: iOS Safari only applies :active (the card press style)
        // when a touch listener is registered. Passive, does nothing else.
        section.addEventListener('touchstart', () => {}, { passive: true });

        section.addEventListener('click', (event) => {
          if (event.target.closest('button, input, select, textarea')) {
            return;
          }
          const link = event.target.closest('a[data-meck-ol-nav]');
          if (!link || !section.contains(link) || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
          }
          event.preventDefault();
          go(link.href, link.getAttribute('data-meck-ol-nav'));
        });
      });
    },
  };
})(Drupal, once);
