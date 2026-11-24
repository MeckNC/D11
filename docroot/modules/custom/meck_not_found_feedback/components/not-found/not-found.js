/**
 * @file
 * Page not found (404) block behavior.
 *
 * On a real 404 the server has already logged the hit and put a signed
 * marker in the Server-Timing header (meck404). This script reads it from
 * the Navigation Timing API and calls /meck-404/submit once ("hit"); the
 * server confirms the hit (or, when the page came from a CDN cache and has
 * no fresh marker, records it) and answers with a token. The optional
 * comment box is shown right away on a real 404 (1.0.2); the comment is
 * sent with that token, or, when there is none (hit refused by the flood
 * limit, call failed, token expired), with the address, and the server
 * saves the hit together with the comment.
 * JSON with the X-CSRF-Token header from /session/token. No cookies, no
 * storage, nothing about the visitor.
 */
((Drupal, drupalSettings, once) => {
  const MAX = 500;
  let csrf = null;

  function csrfToken(url) {
    if (!csrf) {
      csrf = fetch(url, { credentials: 'same-origin', cache: 'no-store' })
        .then((r) => (r.ok ? r.text() : ''))
        .catch(() => '');
    }
    return csrf;
  }

  function marker() {
    try {
      const nav = performance.getEntriesByType('navigation')[0];
      const timing = (nav && nav.serverTiming) || [];
      const entry = timing.find((t) => t.name === 'meck404');
      return entry ? entry.description : '';
    } catch (e) {
      return '';
    }
  }

  // The path as Drupal sees it (without a sub-folder base path).
  function drupalPath() {
    const base = (drupalSettings.path && drupalSettings.path.baseUrl) || '/';
    let path = window.location.pathname;
    if (base !== '/' && path.indexOf(base) === 0) {
      path = `/${path.slice(base.length)}`;
    }
    return path + window.location.search;
  }

  function send(el, body) {
    return csrfToken(el.dataset.mnfToken).then((token) =>
      fetch(el.dataset.mnfEndpoint, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-Token': token,
        },
        body: JSON.stringify(body),
      }).then((r) =>
        r
          .json()
          .catch(() => ({}))
          .then((data) => {
            if (!r.ok || data.status !== 'ok') {
              const err = new Error(data.message || 'error');
              err.code = r.status;
              throw err;
            }
            return data;
          }),
      ),
    );
  }

  function setup(el) {
    // A preview (Layout Builder, or the 404 page opened directly) never
    // sends anything.
    const live = el.dataset.mnfLive === '1' && !el.hasAttribute('data-mnf-preview');
    const box = el.querySelector('[data-mnf-fb]');
    if (!box) {
      if (live) {
        // No comment box (turned off): still confirm the hit.
        send(el, { action: 'hit', marker: marker(), path: drupalPath(), referrer: document.referrer }).catch(() => {});
      }
      return;
    }
    const form = box.querySelector('[data-mnf-form]');
    const textarea = form.querySelector('textarea');
    const counter = form.querySelector('.mnf__counter');
    const error = form.querySelector('[data-mnf-error]');
    const thanks = box.querySelector('[data-mnf-thanks]');
    const status = el.querySelector('[data-mnf-status]');
    let hit = null;
    let hitCall = Promise.resolve(null);

    textarea.addEventListener('input', () => {
      const left = Math.max(0, MAX - textarea.value.length);
      counter.textContent = Drupal.formatPlural(left, '1 character left', '@count characters left');
    });

    function showThanks() {
      form.hidden = true;
      thanks.hidden = false;
      thanks.querySelector('[tabindex="-1"]').focus();
      status.textContent = el.hasAttribute('data-mnf-preview')
        ? Drupal.t('Thank you. This is a preview, so nothing was sent or saved.')
        : Drupal.t('Thank you. We got your note.');
    }

    function fail(message) {
      error.textContent = message || Drupal.t('Sorry, we could not send your note. Please try again later.');
      error.hidden = false;
      status.textContent = error.textContent;
    }

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      error.hidden = true;
      if (!textarea.value.trim()) {
        fail(Drupal.t('Please type what you were looking for.'));
        textarea.focus();
        return;
      }
      if (!live) {
        // Preview: show the thank-you, send nothing.
        showThanks();
        return;
      }
      if (el.dataset.mnfBusy) {
        return;
      }
      el.dataset.mnfBusy = '1';
      const hp = form.querySelector('input[name="website"]');
      hitCall
        .then(() =>
          send(el, {
            action: 'comment',
            token: hit ? hit.token : '',
            path: drupalPath(),
            referrer: document.referrer,
            comment: textarea.value.slice(0, MAX),
            website: hp ? hp.value : '',
          }),
        )
        .then(showThanks)
        .catch((e) => {
          // 409: a note was already saved for this visit.
          if (e.code === 409) {
            showThanks();
            return;
          }
          fail(e.message !== 'error' ? e.message : '');
        })
        .finally(() => {
          delete el.dataset.mnfBusy;
        });
    });

    // Shown at once, also on a repeat visit or when the hit call gets no
    // token: the comment then carries the address instead.
    box.hidden = false;
    if (!live) {
      return;
    }
    hitCall = send(el, { action: 'hit', marker: marker(), path: drupalPath(), referrer: document.referrer })
      .then((data) => {
        if (data.token) {
          hit = data;
        }
      })
      .catch(() => {});
  }

  Drupal.behaviors.meckNotFoundFeedback = {
    attach(context) {
      // One hit per page: only the first block on the page is live.
      once('mnf', '[data-mnf]', context).forEach((el) => {
        const first = document.querySelector('[data-mnf]') === el;
        if (!first && el.dataset.mnfLive === '1') {
          el.dataset.mnfLive = '0';
          const box = el.querySelector('[data-mnf-fb]');
          if (box) {
            box.remove();
          }
        }
        setup(el);
      });
    },
  };
})(Drupal, drupalSettings, once);
