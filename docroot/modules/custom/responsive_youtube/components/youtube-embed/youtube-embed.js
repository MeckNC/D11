/**
 * @file
 * Click-to-load YouTube facade.
 *
 * Reveals the Play button (the no-JavaScript link is hidden), and on
 * activation (click, Enter or Space: it is a native <button>) replaces the
 * poster with the iframe, inside the click, and moves focus into it.
 * autoplay=1 is only in the src used here, because the visitor has just asked
 * for the video to play. The YouTube IFrame API (loaded after the first
 * press) makes sure it plays, muted with a message if the browser blocks
 * sound.
 */
((Drupal, once) => {
  const SRC = /^https:\/\/www\.youtube(-nocookie)?\.com\/embed\/[A-Za-z0-9_-]+\?/;

  const ALLOW =
    'autoplay; encrypted-media; picture-in-picture; fullscreen; accelerometer; clipboard-write; gyroscope; web-share';

  const API_SRC = 'https://www.youtube.com/iframe_api';

  let apiPromise = null;

  /**
   * Loads the YouTube IFrame API once, after the first Play press.
   *
   * @return {Promise}
   *   Resolves with window.YT. Rejects when the script cannot load (for
   *   example a Content Security Policy); the player still autoplays from
   *   its autoplay=1 src, only the fallbacks are missing.
   */
  function loadApi() {
    if (window.YT && typeof window.YT.Player === 'function') {
      return Promise.resolve(window.YT);
    }
    if (!apiPromise) {
      apiPromise = new Promise((resolve, reject) => {
        if (window.YT && typeof window.YT.ready === 'function') {
          window.YT.ready(() => resolve(window.YT));
          return;
        }
        const previous = window.onYouTubeIframeAPIReady;
        window.onYouTubeIframeAPIReady = () => {
          if (typeof previous === 'function') {
            previous();
          }
          resolve(window.YT);
        };
        const script = document.createElement('script');
        script.src = API_SRC;
        script.async = true;
        script.onerror = () => {
          apiPromise = null;
          reject(new Error('The YouTube IFrame API did not load.'));
        };
        document.head.appendChild(script);
      });
    }
    return apiPromise;
  }

  /**
   * Adds the parameters for one-click play and the IFrame API to a src.
   */
  function playSrc(embed) {
    try {
      const url = new URL(embed);
      url.searchParams.set('autoplay', '1');
      url.searchParams.set('playsinline', '1');
      url.searchParams.set('enablejsapi', '1');
      url.searchParams.set('origin', window.location.origin);
      return url.toString();
    }
    catch (e) {
      return embed;
    }
  }

  /**
   * Makes sure a just-inserted player plays, and can be torn down.
   *
   * The iframe already asks to autoplay with sound (the visitor pressed
   * Play). Some browsers (Safari, and Chrome or Firefox with stricter
   * settings) only allow sound after a press inside the player itself. The
   * IFrame API then calls playVideo() and, if that is blocked too, mutes and
   * plays, and tells the visitor how to turn the sound on.
   *
   * @param {HTMLIFrameElement} iframe
   *   The player iframe, already in the document.
   * @param {HTMLElement|null} notice
   *   A polite live region for the "playing muted" message.
   *
   * @return {{destroy: function}}
   *   Stops and removes the player.
   */
  function control(iframe, notice) {
    let yt = null;
    let destroyed = false;
    const timers = [];
    const say = (text) => {
      if (notice) {
        notice.textContent = text;
      }
    };
    say('');
    const handle = {
      destroy() {
        destroyed = true;
        timers.forEach((t) => clearTimeout(t));
        if (yt) {
          try {
            yt.stopVideo();
            yt.destroy();
          }
          catch (e) {
            // The player was already gone.
          }
        }
        yt = null;
        iframe.remove();
        say('');
      },
    };
    loadApi().then((YT) => {
      if (destroyed || !iframe.isConnected) {
        return;
      }
      const PLAYING = YT.PlayerState.PLAYING;
      const BUFFERING = YT.PlayerState.BUFFERING;
      let muted = false;
      const later = (fn, ms) => timers.push(setTimeout(() => !destroyed && yt && fn(), ms));
      const watchUnmute = () => {
        if (yt.isMuted && !yt.isMuted()) {
          say('');
          return;
        }
        later(watchUnmute, 1000);
      };
      const muteAndPlay = () => {
        if (muted) {
          return;
        }
        muted = true;
        yt.mute();
        yt.playVideo();
        say(Drupal.t("Playing muted, use the player's volume to unmute"));
        later(watchUnmute, 1000);
      };
      const check = (tries) => {
        const state = yt.getPlayerState();
        if (state === PLAYING) {
          return;
        }
        if (state === BUFFERING && tries > 0) {
          later(() => check(tries - 1), 1500);
          return;
        }
        muteAndPlay();
      };
      yt = new YT.Player(iframe, {
        events: {
          onReady: () => {
            if (yt.getPlayerState() !== PLAYING) {
              yt.playVideo();
            }
            later(() => check(3), 2000);
          },
          onAutoplayBlocked: () => muteAndPlay(),
          onStateChange: (event) => {
            iframe.dataset.rytState = String(event.data);
          },
        },
      });
    }).catch(() => {});
    return handle;
  }

  Drupal.behaviors.responsiveYoutube = {
    attach(context) {
      once('responsive-youtube', '[data-ryt-src]', context).forEach((wrapper) => {
        const src = wrapper.getAttribute('data-ryt-src');
        const button = wrapper.querySelector('[data-ryt-play]');
        const link = wrapper.querySelector('[data-ryt-nojs]');
        const frame = wrapper.querySelector('.ryt__frame');
        const notice = wrapper.querySelector('[data-ryt-notice]');
        if (!button || !frame || !SRC.test(src)) {
          return;
        }
        if (link) {
          link.hidden = true;
        }
        button.hidden = false;
        button.addEventListener('click', () => {
          // Synchronous: the iframe is created within the visitor's click.
          const iframe = document.createElement('iframe');
          iframe.className = 'ryt__iframe';
          iframe.src = playSrc(src);
          iframe.title = wrapper.getAttribute('data-ryt-title') || '';
          iframe.setAttribute('allow', ALLOW);
          iframe.referrerPolicy = 'strict-origin-when-cross-origin';
          iframe.allowFullscreen = true;
          iframe.setAttribute('allowfullscreen', '');
          frame.replaceChildren(iframe);
          wrapper.classList.add('ryt--loaded');
          iframe.focus();
          control(iframe, notice);
        });
      });
    },
  };
})(Drupal, once);
