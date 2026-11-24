/**
 * @file
 * Click-to-load Ravnur player with a Stop button.
 *
 * Reveals the Play button (the no-JavaScript link is hidden); both are the
 * site's Primary button. A click anywhere on the poster also plays. Pressing
 * Play (click, Enter or Space: it is a native <button>) replaces the poster
 * with the Ravnur iframe and moves focus into it. "Stop" removes the iframe,
 * which is the only reliable way to stop a cross-origin player, and puts the
 * poster and the focus back on Play.
 *
 * 1.4.1, click to play with sound: nothing plays and no iframe exists
 * before Play. Play creates the iframe inside the visitor's click (or
 * Enter/Space) with data-rls-src (autostart=1, never mute=1) and
 * allow="autoplay; fullscreen; picture-in-picture", so the press is the
 * permission for the player to start with sound. The "(starts muted)" hint,
 * the "Playing muted" notice, "Try to start with sound" and the muted
 * autostart mode were removed. Ravnur's own live page still starts a
 * meeting that is on air muted (its play() forces muted); live cards say
 * so in a visible note under the player.
 *
 * iPhone, iPad and iPod: the overlay window is not used; the stream plays in
 * place, as in 1.3.2. On phones (iPhone, iPod, iPad and Android user agents)
 * Ravnur's own player creates its <video> without playsinline
 * (disableAutoFullScreenOnIOS is not set), so iPhone Safari may not start
 * it by itself. There the notice says "If the stream has not started, use
 * the player's play button."
 *
 * Overlay window (data-rls-mode="dialog", 1.3.3): Play opens a native modal
 * <dialog> (the Responsive YouTube Gallery pattern), loads the player there
 * and puts focus on Close. Close, Escape or a click on the dark backdrop
 * remove the player, close the window and return focus to Play. Without
 * <dialog> support, and on iOS/iPadOS, the stream plays in place.
 *
 * Live status (only when the card turns it on): polls this site's status
 * route every 60 seconds while the page is visible and shows "Live" or
 * "Recorded" (nothing when the channel list cannot be read). Items marked
 * data-rls-live-only (the meeting agenda, "Ver en español") show only while
 * Live. Changes after the first answer are announced once.
 *
 * 1.3.3 removed the English | Español switch, Pop out player and Theater
 * mode.
 */
((Drupal, once) => {
  const SRC =
    /^https:\/\/([a-z0-9-]+\.)+ravnur\.com\/embed\/(live\/(event\/)?|media\/)[A-Za-z0-9_-]+(\?[a-z0-9=&]*)?$/;
  const STATUS = /^\/[A-Za-z0-9_\-/.]*ravnur-live-stream\/status\/[A-Za-z0-9_-]{1,64}$/;
  const ALLOW = 'autoplay; fullscreen; picture-in-picture';

  /**
   * iPhone, iPod and iPad (iPadOS reports itself as a Mac with touch).
   */
  const isIos = () => {
    const ua = navigator.userAgent || '';
    return /iP(hone|ad|od)/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  };

  Drupal.behaviors.ravnurLiveStream = {
    attach(context) {
      once('ravnur-live-stream', '[data-rls]', context).forEach((card) => {
        // data-rls-src: the address loaded on Play (autostart=1, with
        // sound). A mute parameter is never used, even if one was added.
        const src = (card.getAttribute('data-rls-src') || '').replace(/([?&])mute=[^&]*(&|$)/i, (m, p, e) => (e ? p : '')).replace(/[?&]$/, '');
        const title = card.getAttribute('data-rls-title') || '';
        const frame = card.querySelector('[data-rls-frame]');
        const play = card.querySelector('[data-rls-play]');
        const stop = card.querySelector('[data-rls-stop]');
        const status = card.querySelector('[data-rls-status]');
        const notice = card.querySelector('[data-rls-notice]');
        if (!frame || !play || !stop || !SRC.test(src)) {
          return;
        }
        card.querySelectorAll('[data-rls-nojs]').forEach((link) => {
          link.hidden = true;
        });
        play.hidden = false;
        card.setAttribute('data-rls-ready', '');
        const facade = Array.from(frame.childNodes);
        const ios = isIos();
        // Ravnur's mobile mode (its own user agent test).
        const ravnurMobile = /Android|iPhone|iPad|iPod|IEMobile|Windows Phone/i.test(navigator.userAgent || '');

        const say = (text) => {
          if (status) {
            status.textContent = text;
          }
        };
        const TAP = Drupal.t("If the stream has not started, use the player's play button.");
        const noticeText = () => (ravnurMobile ? TAP : '');

        const makeIframe = (url) => {
          const iframe = document.createElement('iframe');
          iframe.className = 'rls__iframe';
          iframe.src = url;
          iframe.title = title;
          iframe.allow = ALLOW;
          iframe.allowFullscreen = true;
          iframe.referrerPolicy = 'strict-origin-when-cross-origin';
          return iframe;
        };
        // In place.
        const loadInPlace = (url, focus) => {
          const iframe = makeIframe(url);
          frame.replaceChildren(iframe);
          card.classList.add('rls--loaded');
          stop.hidden = false;
          if (focus) {
            iframe.focus();
          }
        };
        const playInPlace = () => {
          loadInPlace(src, true);
          say('');
          if (notice) {
            notice.textContent = noticeText();
          }
        };
        stop.addEventListener('click', () => {
          say('');
          if (notice) {
            notice.textContent = '';
          }
          frame.replaceChildren(...facade);
          card.classList.remove('rls--loaded');
          stop.hidden = true;
          play.hidden = false;
          play.focus();
        });

        // Overlay window.
        let playNow = playInPlace;
        const dialog = card.querySelector('[data-rls-dialog]');
        // iOS/iPadOS: in place (see above), like 1.3.2.
        if (!ios && card.getAttribute('data-rls-mode') === 'dialog' && dialog && typeof dialog.showModal === 'function') {
          const dFrame = dialog.querySelector('[data-rls-dialog-frame]');
          const dNotice = dialog.querySelector('[data-rls-dialog-notice]');
          const close = dialog.querySelector('[data-rls-close]');
          playNow = () => {
            // Open first, then insert the player, both inside the click:
            // it starts at full size with the press as permission to play.
            document.documentElement.classList.add('rls-scroll-lock');
            dialog.showModal();
            dFrame.replaceChildren(makeIframe(src));
            if (dNotice) {
              dNotice.textContent = noticeText();
            }
            say('');
            // Focus starts on Close, not in the cross-origin player, so
            // Escape and Tab keep working until the visitor moves in.
            close.focus();
          };
          const shut = () => {
            if (dialog.open) {
              dialog.close();
            }
          };
          dialog.addEventListener('close', () => {
            dFrame.replaceChildren();
            if (dNotice) {
              dNotice.textContent = '';
            }
            document.documentElement.classList.remove('rls-scroll-lock');
            if (play.isConnected) {
              play.focus();
            }
          });
          close.addEventListener('click', shut);
          dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
              const r = dialog.getBoundingClientRect();
              const inside = event.clientX >= r.left && event.clientX <= r.right && event.clientY >= r.top && event.clientY <= r.bottom;
              if (!inside) {
                shut();
              }
            }
          });
          dialog.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab') {
              return;
            }
            // Keep Tab and Shift+Tab inside the window.
            const focusable = Array.from(dialog.querySelectorAll('button, [href], iframe'))
              .filter((el) => !el.disabled && el.offsetParent !== null);
            if (!focusable.length) {
              return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
              event.preventDefault();
              last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
              event.preventDefault();
              first.focus();
            }
          });
        } else {
          play.removeAttribute('aria-haspopup');
        }

        play.addEventListener('click', () => playNow());

        // Mouse and touch: a click anywhere on the poster plays too. The
        // Play button stays the keyboard and screen reader control.
        frame.addEventListener('click', (event) => {
          if (
            !play.hidden &&
            frame.contains(play) &&
            !event.target.closest('a, button')
          ) {
            play.click();
          }
        });

        // Automatic live status.
        const statusUrl = card.getAttribute('data-rls-status-url') || '';
        const onairs = Array.from(card.querySelectorAll('[data-rls-onair]'));
        if (onairs.length && STATUS.test(statusUrl) && window.fetch) {
          // Live-only items (agenda, "Ver en español"): hidden until the
          // status says Live. Without JavaScript they stay visible.
          const liveOnly = Array.from(card.querySelectorAll('[data-rls-live-only]'));
          const hasAgenda = liveOnly.some((item) => !item.querySelector('[lang="es"]') && !item.matches('.rls-player__es'));
          let last = null;
          let first = true;
          const showLiveOnly = (on) => {
            liveOnly.forEach((item) => {
              if (!on && item.contains(document.activeElement)) {
                // Keep keyboard focus nearby when the item goes.
                const next = dialog && dialog.contains(item)
                  ? dialog.querySelector('[data-rls-close]')
                  : card.querySelector('.rls__buttons li:not([hidden]):not([data-rls-live-only]) a');
                (next || play).focus();
              }
              item.hidden = !on;
            });
          };
          const showStatus = (live) => {
            onairs.forEach((onair) => {
              onair.hidden = live === null;
              onair.classList.toggle('rls__onair--live', live === true);
              onair.classList.toggle('rls__onair--recorded', live === false);
              const text = onair.querySelector('[data-rls-onair-text]');
              if (text && live !== null) {
                text.textContent = live ? Drupal.t('Live') : Drupal.t('Recorded');
              }
            });
          };
          showLiveOnly(false);
          let timer = 0;
          const check = () => {
            window
              .fetch(statusUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
              })
              .then((r) => (r.ok ? r.json() : { live: null }))
              .then((data) => {
                const live = data && typeof data.live === 'boolean' ? data.live : null;
                showStatus(live);
                showLiveOnly(live === true);
                // Announce changes only (not the first answer on page load,
                // which the visible tag already shows), once per change.
                if (!first && live !== null && live !== last) {
                  if (live) {
                    say(hasAgenda ? Drupal.t('Meeting is live. Meeting agenda available.') : Drupal.t('Meeting is live.'));
                  } else if (last === true) {
                    say(Drupal.t('The live meeting has ended. Showing recorded programming.'));
                  }
                }
                if (live !== null) {
                  last = live;
                }
                first = false;
              })
              .catch(() => {
                showStatus(null);
                showLiveOnly(false);
              });
          };
          const schedule = () => {
            window.clearInterval(timer);
            if (document.visibilityState === 'visible') {
              check();
              timer = window.setInterval(check, 60000);
            }
          };
          document.addEventListener('visibilitychange', schedule);
          schedule();
        }
      });
    },
  };
})(Drupal, once);
