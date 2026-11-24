/**
 * @file
 * Page feedback widget behavior.
 *
 * Sends the vote with fetch() as JSON to /meck-page-feedback/submit, with
 * the X-CSRF-Token header from /session/token (checked for signed-in users,
 * like core REST). The page HTML holds no per-visitor data, so it stays in
 * the page cache and Cloudflare. One response per page per browser session
 * (sessionStorage); no cookies.
 */
((Drupal, once) => {
  const MAX = 500;
  let tokenPromise = null;

  function token(url) {
    if (!tokenPromise) {
      tokenPromise = fetch(url, { credentials: 'same-origin', cache: 'no-store' })
        .then((r) => (r.ok ? r.text() : ''))
        .catch(() => '');
    }
    return tokenPromise;
  }

  function storageKey(el) {
    return `mpf:${el.dataset.mpfType || ''}:${el.dataset.mpfEid || ''}:${el.dataset.mpfPath || ''}`;
  }

  function remember(el, value) {
    try {
      window.sessionStorage.setItem(storageKey(el), value);
    } catch (e) {
      // Private mode: no memory, still works.
    }
  }

  function recalled(el) {
    try {
      return window.sessionStorage.getItem(storageKey(el));
    } catch (e) {
      return null;
    }
  }

  function send(el, payload) {
    const hp = el.querySelector('input[name="website"]');
    const body = Object.assign(
      {
        entity_type: el.dataset.mpfType || '',
        entity_id: el.dataset.mpfEid || '',
        path: el.dataset.mpfPath || window.location.pathname,
        website: hp ? hp.value : '',
      },
      payload,
    );
    return token(el.dataset.mpfToken).then((csrf) =>
      fetch(el.dataset.mpfEndpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-Token': csrf,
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
    const steps = el.querySelectorAll('[data-mpf-step]');
    const status = el.querySelector('[data-mpf-status]');
    const error = el.querySelector('[data-mpf-error]');
    const form = el.querySelector('form[data-mpf-step="2"]');
    const textarea = form.querySelector('textarea');
    const counter = el.querySelector('.mpf__counter');
    const heading = form.querySelector('.mpf__title');
    const reasonsBox = form.querySelector('[data-mpf-reasons]');
    let vote = null;
    let voted = '';

    function show(n, focus) {
      steps.forEach((s) => {
        s.hidden = s.dataset.mpfStep !== String(n);
      });
      if (focus) {
        const h = el.querySelector(`[data-mpf-step="${n}"] .mpf__title`);
        if (h) {
          h.focus();
        }
      }
    }

    function fail(message) {
      error.textContent =
        message ||
        Drupal.t('Sorry, we could not send your feedback. Please try again later.');
      error.hidden = false;
      status.textContent = error.textContent;
    }

    // Too many responses (429) means we already have this visitor's
    // feedback, so thank them instead of showing an error.
    function failed(e) {
      if (e && e.code === 429) {
        remember(el, 'limit');
        thanks(e.message, true);
        return;
      }
      fail(e && e.message !== 'error' ? e.message : '');
    }

    function thanks(extra, focus) {
      error.hidden = true;
      el.querySelector('[data-mpf-extra]').textContent = extra || '';
      show(3, focus);
      status.textContent = Drupal.t('Thank you for your feedback.');
    }

    el.hidden = false;
    if (recalled(el)) {
      thanks(Drupal.t('You already told us about this page.'), false);
      status.textContent = '';
      return;
    }

    el.querySelectorAll('[data-mpf-vote]').forEach((button) => {
      button.addEventListener('click', () => {
        if (el.dataset.mpfBusy) {
          return;
        }
        error.hidden = true;
        const yes = button.dataset.mpfVote === '1';
        // Record the vote now, then offer the optional follow-up: after Yes
        // a comment only, after No the reasons and a comment.
        vote = send(el, { action: 'vote', helpful: yes ? 1 : 0 }).then((data) => {
          remember(el, yes ? 'yes' : 'no');
          return data;
        });
        vote
          .then(() => {
            status.textContent = Drupal.t('Thanks, your answer was saved.');
          })
          .catch(() => {});
        followUp(yes);
      });
    });

    function followUp(yes) {
      voted = yes ? 'yes' : 'no';
      heading.textContent = yes ? heading.dataset.mpfYes : heading.dataset.mpfNo;
      if (reasonsBox) {
        reasonsBox.hidden = yes;
        reasonsBox.querySelectorAll('input').forEach((c) => {
          c.checked = false;
          c.disabled = yes;
        });
      }
      show(2, true);
    }

    function done() {
      thanks(voted === 'yes' ? Drupal.t('Glad it helped.') : '', true);
    }

    textarea.addEventListener('input', () => {
      const left = Math.max(0, MAX - textarea.value.length);
      counter.textContent = Drupal.formatPlural(
        left,
        '1 character left',
        '@count characters left',
      );
    });

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      if (el.dataset.mpfBusy || !vote) {
        return;
      }
      el.dataset.mpfBusy = '1';
      const reasons = Array.from(
        form.querySelectorAll('input[name="reasons"]:checked:not(:disabled)'),
      ).map((c) => c.value);
      const comment = textarea.value.slice(0, MAX);
      vote
        .then((data) =>
          reasons.length || comment.trim()
            ? send(el, {
                action: 'details',
                id: data.id,
                token: data.token,
                reasons,
                comment,
              })
            : data,
        )
        .then(done)
        .catch(failed)
        .finally(() => {
          delete el.dataset.mpfBusy;
        });
    });

    form.querySelector('[data-mpf-skip]').addEventListener('click', () => {
      // The vote is already saved; Skip only leaves out the details.
      (vote || Promise.resolve())
        .then(done)
        .catch(failed);
    });
  }

  Drupal.behaviors.meckPageFeedback = {
    attach(context) {
      const all = once('mpf', '[data-mpf]', context);
      if (!all.length) {
        return;
      }
      // Never show two widgets: a hand-placed block wins over the automatic
      // one, and only the first of several is kept.
      // Layout Builder preview: show it, but do not send anything.
      all
        .filter((el) => el.closest('.layout-builder'))
        .forEach((el) => {
          el.hidden = false;
        });
      const onPage = Array.from(
        document.querySelectorAll('[data-mpf]'),
      ).filter((el) => !el.closest('.layout-builder'));
      if (!onPage.length) {
        return;
      }
      const manual = onPage.filter((el) => el.dataset.mpfAuto !== '1');
      const keep = manual.length ? manual[0] : onPage[0];
      onPage.forEach((el) => {
        if (el !== keep) {
          el.remove();
        }
      });
      if (all.includes(keep) && document.body.contains(keep)) {
        setup(keep);
      }
    },
  };
})(Drupal, once);
