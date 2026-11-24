/**
 * @file
 * Trash lookup: loads results in place and announces them.
 *
 * Without this script the form is an ordinary GET search and the page
 * reloads with the results, so nothing depends on JavaScript.
 */
((Drupal, once) => {
  'use strict';

  Drupal.behaviors.trashLookup = {
    attach(context) {
      if (!window.fetch || !window.DOMParser || !window.history || !window.history.pushState) {
        return;
      }
      once('trash-lookup', '[data-trl-form]', context).forEach((form) => {
        const root = form.closest('[data-trl-key]');
        const input = form.querySelector('input[name]');
        const live = root.querySelector('[data-trl-live]');
        const error = root.querySelector('[data-trl-error]');
        const result = root.querySelector('[data-trl-result]');
        let busy = false;
        let shown = window.location.search;

        const announce = (text) => {
          live.textContent = '';
          window.setTimeout(() => {
            live.textContent = text || '';
          }, 150);
        };

        form.addEventListener('submit', (event) => {
          event.preventDefault();
          if (busy) {
            return;
          }
          const url = new URL(form.getAttribute('action'), window.location.href);
          url.hash = '';
          url.searchParams.set(input.name, input.value);
          busy = true;
          form.setAttribute('aria-busy', 'true');
          announce(Drupal.t('Looking up pickup days…'));
          fetch(url.toString(), { credentials: 'same-origin' })
            .then((response) => {
              if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
              }
              return response.text();
            })
            .then((html) => {
              const doc = new DOMParser().parseFromString(html, 'text/html');
              const fresh = doc.querySelector(`[data-trl-key="${root.dataset.trlKey}"]`);
              if (!fresh) {
                throw new Error('Lookup block missing from the response.');
              }
              const freshResult = fresh.querySelector('[data-trl-result]');
              const freshError = fresh.querySelector('[data-trl-error]');
              const freshInput = fresh.querySelector('input[name]');
              result.innerHTML = freshResult.innerHTML;
              result.className = freshResult.className;
              result.dataset.trlState = freshResult.dataset.trlState;
              result.dataset.trlAnnounce = freshResult.dataset.trlAnnounce;
              error.innerHTML = freshError.innerHTML;
              if (freshInput.getAttribute('aria-invalid') === 'true') {
                input.setAttribute('aria-invalid', 'true');
              }
              else {
                input.removeAttribute('aria-invalid');
              }
              window.history.pushState({ trashLookup: true }, '', url.toString());
              shown = url.search;
              announce(result.dataset.trlAnnounce);
              if (input.getAttribute('aria-invalid') === 'true') {
                input.focus();
              }
            })
            .catch(() => {
              // Fall back to an ordinary page load.
              form.submit();
            })
            .finally(() => {
              busy = false;
              form.removeAttribute('aria-busy');
            });
        });

        // Back and Forward between lookups: reload so the page matches the URL.
        window.addEventListener('popstate', () => {
          if (window.location.search !== shown) {
            window.location.reload();
          }
        });
      });
    },
  };
})(Drupal, once);
