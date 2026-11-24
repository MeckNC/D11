/**
 * @file
 * Responsive YouTube gallery: click-to-load players, featured list, APG
 * carousel and a dialog player.
 *
 * Vanilla JavaScript, no dependencies beyond Drupal.behaviors and once.
 * Only one video plays at a time on the whole page.
 */
((Drupal, once) => {
  const fill = (template, values) =>
    Object.keys(values).reduce(
      (text, key) => text.split(`@${key}`).join(values[key]),
      template || '',
    );

  // autoplay is delegated to the player because the visitor pressed Play.
  const ALLOW =
    'autoplay; encrypted-media; picture-in-picture; fullscreen; accelerometer; clipboard-write; gyroscope';

  const API_SRC = 'https://www.youtube.com/iframe_api';

  /**
   * The player that is playing now, if any: { stop(restoreFocus) }.
   */
  let active = null;

  const stopActive = (restoreFocus) => {
    if (active) {
      const player = active;
      active = null;
      player.stop(restoreFocus);
    }
  };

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
   * Creates a youtube-nocookie iframe with a required title.
   */
  function createIframe(embed, title) {
    const iframe = document.createElement('iframe');
    iframe.className = 'ryg__iframe';
    iframe.src = playSrc(embed);
    iframe.title = title;
    iframe.setAttribute('allow', ALLOW);
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    iframe.allowFullscreen = true;
    iframe.setAttribute('allowfullscreen', '');
    return iframe;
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
            iframe.dataset.rygState = String(event.data);
          },
        },
      });
    }).catch(() => {});
    return handle;
  }

  /**
   * Swaps the no-JavaScript YouTube links for Play buttons.
   */
  function enhanceVideo(video) {
    const link = video.querySelector('[data-ryg-nojs]');
    const play = video.querySelector('[data-ryg-play]');
    if (link && play) {
      link.hidden = true;
      play.hidden = false;
    }
  }

  /**
   * Plays a video in place, replacing its facade with the player.
   *
   * @param {HTMLElement} video
   *   The [data-ryg-video] element.
   * @param {HTMLElement} opener
   *   Where focus returns when the video is stopped.
   */
  function playInline(video, opener) {
    stopActive(false);
    const media = video.querySelector('[data-ryg-media]');
    const facade = video.querySelector('[data-ryg-facade]');
    const stopButton = video.querySelector('[data-ryg-stop]');
    // Created and inserted in the click handler, so the press counts as
    // permission to play.
    const iframe = createIframe(video.dataset.rygEmbed, video.dataset.rygTitle);
    facade.hidden = true;
    media.appendChild(iframe);
    const handle = control(iframe, video.querySelector('[data-ryg-notice]'));
    video.classList.add('is-playing');
    stopButton.hidden = false;
    const player = {
      video,
      stop(restoreFocus) {
        handle.destroy();
        facade.hidden = false;
        stopButton.hidden = true;
        video.classList.remove('is-playing');
        if (active === player) {
          active = null;
        }
        if (restoreFocus && opener && opener.isConnected) {
          opener.focus();
        }
      },
    };
    stopButton.onclick = () => player.stop(true);
    active = player;
    iframe.focus();
  }

  /**
   * Featured layout: a list of buttons that show a video in the stage.
   */
  function initFeatured(root) {
    const stageItems = Array.from(root.querySelectorAll('[data-ryg-stage-item]'));
    const picklist = root.querySelector('.ryg__picklist');
    const picks = Array.from(root.querySelectorAll('[data-ryg-pick]'));
    root.classList.add('ryg--enhanced');
    if (picklist) {
      picklist.hidden = false;
    }
    const select = (i) => {
      stageItems.forEach((item, n) => item.classList.toggle('is-current', n === i));
      picks.forEach((pick, n) => {
        if (n === i) {
          pick.setAttribute('aria-current', 'true');
        }
        else {
          pick.removeAttribute('aria-current');
        }
      });
    };
    stageItems.forEach((item) => {
      const video = item.querySelector('[data-ryg-video]');
      const play = video.querySelector('[data-ryg-play]');
      play.addEventListener('click', () => playInline(video, play));
    });
    picks.forEach((pick, i) => {
      pick.addEventListener('click', () => {
        const video = stageItems[i].querySelector('[data-ryg-video]');
        if (active && active.video === video) {
          active.video.querySelector('iframe').focus();
          return;
        }
        stopActive(false);
        select(i);
        // Stopping returns focus to this list button.
        playInline(video, pick);
      });
    });
  }

  /**
   * Plain inline players (grid, or carousel slides).
   */
  function initInline(root) {
    root.querySelectorAll('[data-ryg-video]').forEach((video) => {
      const play = video.querySelector('[data-ryg-play]');
      play.addEventListener('click', () => playInline(video, play));
    });
  }

  /**
   * Carousel following the WAI-ARIA APG carousel pattern (no rotation).
   */
  function initCarousel(root) {
    const carousel = root.querySelector('.ryg__carousel');
    if (!carousel) {
      return;
    }
    const track = carousel.querySelector('.ryg__track');
    const viewport = carousel.querySelector('.ryg__viewport');
    const slides = Array.from(carousel.querySelectorAll('.ryg__slide'));
    const controls = carousel.querySelector('.ryg__controls');
    const picker = carousel.querySelector('.ryg__picker');
    const prev = carousel.querySelector('[data-ryg-prev]');
    const next = carousel.querySelector('[data-ryg-next]');
    const dots = picker ? Array.from(picker.querySelectorAll('[data-ryg-goto]')) : [];
    const loop = carousel.dataset.rygLoop === 'true';
    let index = 0;

    if (slides.length < 2) {
      return;
    }
    root.classList.add('ryg--enhanced');
    controls.hidden = false;
    if (picker) {
      picker.hidden = false;
    }

    const perView = () => {
      const value = parseInt(getComputedStyle(carousel).getPropertyValue('--ryg-per-view'), 10);
      return Math.min(Math.max(value || 1, 1), slides.length);
    };
    const maxIndex = () => Math.max(0, slides.length - perView());

    const render = () => {
      const visible = perView();
      index = Math.min(index, maxIndex());
      track.style.setProperty('--ryg-index', String(index));
      slides.forEach((slide, i) => {
        const shown = i >= index && i < index + visible;
        slide.toggleAttribute('inert', !shown);
        if (shown) {
          slide.removeAttribute('aria-hidden');
        }
        else {
          slide.setAttribute('aria-hidden', 'true');
          // A video scrolled out of view stops.
          if (active && slide.contains(active.video)) {
            stopActive(false);
          }
        }
        if (i < index + visible * 2) {
          const img = slide.querySelector('img[loading="lazy"]');
          if (img) {
            img.loading = 'eager';
          }
        }
      });
      dots.forEach((dot, i) => {
        if (i >= index && i < index + visible) {
          dot.setAttribute('aria-current', 'true');
        }
        else {
          dot.removeAttribute('aria-current');
        }
      });
      prev.setAttribute('aria-disabled', !loop && index === 0 ? 'true' : 'false');
      next.setAttribute('aria-disabled', !loop && index >= maxIndex() ? 'true' : 'false');
    };

    const goTo = (target) => {
      const max = maxIndex();
      if (target < 0) {
        target = loop ? max : 0;
      }
      else if (target > max) {
        target = loop ? 0 : max;
      }
      index = target;
      render();
    };

    prev.addEventListener('click', () => {
      if (prev.getAttribute('aria-disabled') !== 'true') {
        goTo(index - 1);
      }
    });
    next.addEventListener('click', () => {
      if (next.getAttribute('aria-disabled') !== 'true') {
        goTo(index + 1);
      }
    });
    dots.forEach((dot) => {
      dot.addEventListener('click', () => goTo(parseInt(dot.dataset.rygGoto, 10)));
    });
    carousel.addEventListener('keydown', (event) => {
      if (!event.target.closest('.ryg__controls, .ryg__picker')) {
        return;
      }
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        goTo(index + (event.key === 'ArrowRight' ? 1 : -1));
      }
    });

    // Swipe on touch screens; Previous/Next are the alternative.
    let startX = null;
    let startY = null;
    viewport.addEventListener('pointerdown', (event) => {
      if (event.pointerType !== 'mouse') {
        startX = event.clientX;
        startY = event.clientY;
      }
    });
    viewport.addEventListener('pointerup', (event) => {
      if (startX === null) {
        return;
      }
      const dx = event.clientX - startX;
      const dy = event.clientY - startY;
      startX = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
        goTo(index + (dx < 0 ? 1 : -1));
      }
    });
    viewport.addEventListener('pointercancel', () => {
      startX = null;
    });

    if ('ResizeObserver' in window) {
      new ResizeObserver(() => render()).observe(carousel);
    }
    render();
  }

  /**
   * Dialog player in a native modal <dialog>.
   *
   * Returns FALSE when <dialog> is not supported (players then load in place).
   */
  function initDialog(root) {
    const dialog = root.querySelector('.ryg-player');
    if (!dialog || typeof dialog.showModal !== 'function') {
      return false;
    }
    const videos = Array.from(root.querySelectorAll('[data-ryg-video]'));
    const frame = dialog.querySelector('[data-ryg-frame]');
    const title = dialog.querySelector('[data-ryg-player-title]');
    const counter = dialog.querySelector('[data-ryg-counter]');
    const description = dialog.querySelector('[data-ryg-player-description]');
    const extra = dialog.querySelector('[data-ryg-player-extra]');
    const transcript = dialog.querySelector('[data-ryg-player-transcript]');
    const transcriptFor = dialog.querySelector('[data-ryg-player-transcript-for]');
    const status = dialog.querySelector('[data-ryg-status]');
    const notice = dialog.querySelector('[data-ryg-notice]');
    const closeButton = dialog.querySelector('[data-ryg-close]');
    const prevButton = dialog.querySelector('[data-ryg-player-prev]');
    const nextButton = dialog.querySelector('[data-ryg-player-next]');
    const ccChip = dialog.querySelector('[data-ryg-player-cc]');
    const lengthChip = dialog.querySelector('[data-ryg-player-length]');
    const lengthText = dialog.querySelector('[data-ryg-player-length-text]');
    const peekPrev = dialog.querySelector('[data-ryg-peek-prev]');
    const peekNext = dialog.querySelector('[data-ryg-peek-next]');
    let current = 0;
    let opener = null;
    let handle = null;

    const unload = () => {
      if (handle) {
        handle.destroy();
        handle = null;
      }
      frame.replaceChildren();
    };

    const player = {
      video: null,
      stop() {
        if (dialog.open) {
          dialog.close();
        }
      },
    };

    const show = (i, announce) => {
      current = (i + videos.length) % videos.length;
      const data = videos[current].dataset;
      player.video = videos[current];
      // Stop and destroy the previous player before the next one loads.
      unload();
      const iframe = createIframe(data.rygEmbed, data.rygTitle);
      frame.appendChild(iframe);
      handle = control(iframe, notice);
      title.textContent = data.rygTitle;
      description.textContent = data.rygDescription || '';
      if (data.rygTranscript) {
        transcript.href = data.rygTranscript;
        transcriptFor.textContent = ` ${fill(transcriptFor.dataset.rygTemplate, { title: data.rygTitle })}`;
        extra.hidden = false;
      }
      else {
        extra.hidden = true;
      }
      // Captions and length tags (1.4.0), from the thumbnail's data.
      if (ccChip) {
        ccChip.hidden = !('rygCc' in data);
      }
      if (lengthChip && lengthText) {
        lengthText.textContent = data.rygLength || '';
        lengthChip.hidden = !data.rygLength;
      }
      // Previous/Next show the title of the video they go to.
      if (peekPrev && peekNext) {
        const count = videos.length;
        peekPrev.textContent = videos[(current - 1 + count) % count].dataset.rygTitle || '';
        peekNext.textContent = videos[(current + 1) % count].dataset.rygTitle || '';
      }
      const values = { n: current + 1, count: videos.length, title: data.rygTitle };
      counter.textContent = fill(counter.dataset.rygTemplate, values);
      status.textContent = announce ? fill(status.dataset.rygTemplate, values) : '';
    };

    videos.forEach((video, i) => {
      const play = video.querySelector('[data-ryg-play]');
      play.addEventListener('click', () => {
        stopActive(false);
        opener = play;
        // Open the dialog first, then insert the player, both inside this
        // click handler: the player starts visible and at full size, with
        // the press as its permission to play with sound.
        document.documentElement.classList.add('ryg-scroll-lock');
        dialog.showModal();
        show(i, false);
        active = player;
        // Focus starts on Close, not in the cross-origin player, so Escape
        // and Tab keep working until the user moves into the player.
        closeButton.focus();
      });
    });

    dialog.addEventListener('close', () => {
      unload();
      document.documentElement.classList.remove('ryg-scroll-lock');
      status.textContent = '';
      if (active === player) {
        active = null;
      }
      if (opener && opener.isConnected) {
        opener.focus();
      }
    });
    closeButton.addEventListener('click', () => player.stop());
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) {
        const r = dialog.getBoundingClientRect();
        const inside = event.clientX >= r.left && event.clientX <= r.right && event.clientY >= r.top && event.clientY <= r.bottom;
        if (!inside) {
          player.stop();
        }
      }
    });
    if (prevButton && nextButton) {
      prevButton.addEventListener('click', () => show(current - 1, true));
      nextButton.addEventListener('click', () => show(current + 1, true));
    }
    dialog.addEventListener('keydown', (event) => {
      if ((event.key === 'ArrowLeft' || event.key === 'ArrowRight') && prevButton && nextButton) {
        // Left/Right change videos while focus is on the overlay's own
        // buttons and links. Inside the YouTube player the arrows keep
        // YouTube's meaning (skip 5 seconds), so they are left alone there.
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey || !event.target || event.target.tagName === 'IFRAME') {
          return;
        }
        event.preventDefault();
        show(current + (event.key === 'ArrowLeft' ? -1 : 1), true);
        return;
      }
      if (event.key !== 'Tab') {
        return;
      }
      // Keep Tab and Shift+Tab inside the dialog.
      const focusable = Array.from(dialog.querySelectorAll('button, [href], iframe, [tabindex]:not([tabindex="-1"])'))
        .filter((el) => !el.disabled && el.offsetParent !== null);
      if (!focusable.length) {
        return;
      }
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      }
      else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });
    return true;
  }

  Drupal.behaviors.responsiveYouTubeGallery = {
    attach(context) {
      once('ryg', '.ryg', context).forEach((root) => {
        root.querySelectorAll('[data-ryg-video]').forEach(enhanceVideo);
        const layout = root.dataset.rygLayout;
        if (layout === 'featured') {
          initFeatured(root);
          return;
        }
        if (layout === 'carousel') {
          initCarousel(root);
        }
        if (root.dataset.rygPlayer !== 'dialog' || !initDialog(root)) {
          root.querySelectorAll('[data-ryg-play]').forEach((play) => play.removeAttribute('aria-haspopup'));
          initInline(root);
        }
      });
    },
  };
})(Drupal, once);
