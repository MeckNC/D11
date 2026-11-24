/**
 * @file
 * Rammer Jammer Panorammer: progressive enhancement of the panorama figure
 * into an accessible Pannellum viewer.
 */
((Drupal, once) => {
  'use strict';

  const MOTION_QUERY = '(prefers-reduced-motion: reduce)';
  const YAW_STEP = 30;
  const PITCH_STEP = 15;
  const HFOV_STEP = 15;

  const prefersReducedMotion = () =>
    !!(window.matchMedia && window.matchMedia(MOTION_QUERY).matches);

  /**
   * One enhanced panorama instance.
   */
  class Panorammer {
    constructor(el) {
      this.el = el;
      this.config = JSON.parse(el.getAttribute('data-panorammer-config') || '{}');
      this.viewport = el.querySelector('.rjp__viewport');
      this.fallback = el.querySelector('.rjp__fallback');
      this.loadButton = el.querySelector('.rjp__load');
      this.toolbar = el.querySelector('.rjp__toolbar');
      this.help = el.querySelector('.rjp__help');
      this.status = el.querySelector('.rjp__status');
      this.figure = el.querySelector('.rjp__figure');
      this.rotateButton = el.querySelector('[data-rjp-action="rotate"]');
      this.fullscreenButton = el.querySelector('[data-rjp-action="fullscreen"]');
      this.viewer = null;
      this.playing = false;
      this.listeners = [];

      if (!window.pannellum || !this.viewport || !this.config.src) {
        // Leave the static fallback image in place.
        return;
      }
      el.classList.add('rjp--enhanced');

      if (this.config.autoLoad === false && this.loadButton) {
        this.loadButton.hidden = false;
        this.on(this.loadButton, 'click', () => {
          this.loadButton.hidden = true;
          this.start(true);
        });
      }
      else {
        this.start(false);
      }
    }

    on(target, type, handler, options) {
      target.addEventListener(type, handler, options);
      this.listeners.push([target, type, handler, options]);
    }

    announce(message) {
      if (!this.status) {
        return;
      }
      // Clear first so repeated identical messages are still announced.
      this.status.textContent = '';
      window.setTimeout(() => {
        this.status.textContent = message;
      }, 50);
    }

    animDuration() {
      return prefersReducedMotion() ? false : 600;
    }

    start(userInitiated) {
      const c = this.config;
      const vp = this.viewport;
      const describedBy = [];

      vp.hidden = false;
      vp.setAttribute('role', 'application');
      vp.setAttribute('aria-roledescription', Drupal.t('360-degree panorama'));
      vp.setAttribute('aria-label', Drupal.t('Interactive view: @alt', {
        '@alt': this.el.getAttribute('aria-label') || (this.fallback ? this.fallback.getAttribute('alt') : ''),
      }));
      if (this.help) {
        this.help.hidden = false;
        describedBy.push(this.help.id);
      }
      const desc = this.el.querySelector('.rjp__description');
      if (desc && desc.id) {
        describedBy.push(desc.id);
      }
      if (describedBy.length) {
        vp.setAttribute('aria-describedby', describedBy.join(' '));
      }

      const reduce = prefersReducedMotion();
      const autoRotate = Number(c.autoRotate) || 0;
      const partial = c.type === 'partial';

      this.viewer = window.pannellum.viewer(vp, {
        type: 'equirectangular',
        panorama: c.src,
        // DAM embed images are served from the Widen CDN with ACAO *.
        crossOrigin: 'anonymous',
        autoLoad: true,
        showControls: false,
        showZoomCtrl: false,
        showFullscreenCtrl: false,
        compass: false,
        keyboardZoom: true,
        // Do not hijack page scrolling with the mouse wheel; zoom is
        // available from the toolbar, the keyboard and pinch gestures.
        mouseZoom: 'fullscreenonly',
        haov: partial ? Number(c.haov) || 360 : 360,
        vaov: partial ? Number(c.vaov) || 180 : 180,
        vOffset: partial ? Number(c.vOffset) || 0 : 0,
        avoidShowingBackground: partial,
        yaw: Number(c.yaw) || 0,
        pitch: Number(c.pitch) || 0,
        hfov: Number(c.hfov) || 100,
        // WCAG 2.2.2 / 2.3.3: never start motion for reduced-motion users.
        autoRotate: autoRotate && !reduce ? autoRotate : false,
        autoRotateInactivityDelay: -1,
        strings: {
          loadButtonLabel: Drupal.t('Load panorama'),
          loadingLabel: Drupal.t('Loading…'),
          bylineLabel: Drupal.t('by %s'),
          noPanoramaError: Drupal.t('No panorama image was specified.'),
          fileAccessError: Drupal.t('The file %s could not be accessed.'),
          malformedURLError: Drupal.t('There is something wrong with the panorama URL.'),
          iOS8WebGLError: Drupal.t("Due to iOS 8's broken WebGL implementation, only progressive encoded JPEGs work for your device (this panorama uses standard encoding)."),
          genericWebGLError: Drupal.t('Your browser does not have the necessary WebGL support to display this panorama.'),
          textureSizeError: Drupal.t('This panorama is too big for your device! It\'s %spx wide, but your device only supports images up to %spx wide. Try another device. (If you\'re the author, try scaling down the image.)'),
          unknownError: Drupal.t('Unknown error. Check developer console.'),
        },
      });
      this.playing = !!(autoRotate && !reduce);

      this.viewer.on('load', () => {
        if (this.fallback) {
          this.fallback.hidden = true;
        }
        this.el.classList.add('rjp--loaded');
        this.el.dispatchEvent(new CustomEvent('panorammer:load', { bubbles: true }));
        if (userInitiated) {
          this.announce(Drupal.t('Panorama loaded.'));
          vp.focus();
        }
      });
      this.viewer.on('error', (message) => this.fail(message));

      if (this.toolbar && this.toolbar.querySelector('button')) {
        this.toolbar.hidden = false;
        this.on(this.toolbar, 'click', (e) => {
          const btn = e.target.closest('[data-rjp-action]');
          if (btn) {
            this.action(btn.getAttribute('data-rjp-action'));
          }
        });
      }
      if (this.fullscreenButton) {
        const fsSupported = document.fullscreenEnabled && this.figure.requestFullscreen;
        if (!fsSupported) {
          this.fullscreenButton.hidden = true;
        }
        this.on(document, 'fullscreenchange', () => this.syncFullscreen());
      }
      if (autoRotate && reduce && this.rotateButton) {
        this.announce(Drupal.t('Auto-rotation is off because your device is set to reduce motion. Use the play button to start it.'));
      }
      this.syncRotate();

      // Home resets; any user interaction stops auto-rotation in Pannellum,
      // so resync the pause/play button afterwards.
      this.on(vp, 'keydown', (e) => {
        if (e.key === 'Home') {
          e.preventDefault();
          // Pannellum's own keydown handler (attached after load) cancels
          // running animations, so start the reset after it has run.
          window.setTimeout(() => this.action('reset'), 0);
        }
        this.deferSync();
      });
      ['mousedown', 'touchstart', 'pointerdown', 'wheel'].forEach((type) =>
        this.on(vp, type, () => this.deferSync(), { passive: true }),
      );

      if (window.matchMedia) {
        const mq = window.matchMedia(MOTION_QUERY);
        this.on(mq, 'change', () => {
          if (mq.matches && this.playing) {
            this.viewer.stopAutoRotate();
            this.syncRotate();
          }
        });
      }

      if (window.ResizeObserver) {
        this.resizeObserver = new ResizeObserver(() => {
          if (this.viewer) {
            this.viewer.resize();
          }
        });
        this.resizeObserver.observe(vp);
      }
    }

    deferSync() {
      window.setTimeout(() => this.syncRotate(), 0);
    }

    syncRotate() {
      if (this.viewer) {
        this.playing = !!this.viewer.getConfig().autoRotate;
      }
      const btn = this.rotateButton;
      if (!btn) {
        return;
      }
      btn.classList.toggle('is-playing', this.playing);
      const label = btn.getAttribute(this.playing ? 'data-label-pause' : 'data-label-play');
      btn.querySelector('.rjp__rotate-label').textContent = label;
    }

    syncFullscreen() {
      const active = document.fullscreenElement === this.figure;
      const btn = this.fullscreenButton;
      btn.querySelector('.rjp__fullscreen-label').textContent =
        btn.getAttribute(active ? 'data-label-exit' : 'data-label-enter');
      if (this.viewer) {
        window.setTimeout(() => this.viewer.resize(), 50);
      }
    }

    stopRotation() {
      if (this.playing) {
        this.viewer.stopAutoRotate();
        this.playing = false;
        this.syncRotate();
      }
      // Cancel inertia left over from rotation, dragging or held keys.
      this.viewer.stopMovement();
    }

    describeView() {
      let yaw = Math.round(this.viewer.getYaw()) % 360;
      if (yaw < 0) {
        yaw += 360;
      }
      return Drupal.t('Heading @yaw°, tilt @pitch°, zoom @zoom°.', {
        '@yaw': yaw,
        '@pitch': Math.round(this.viewer.getPitch()),
        '@zoom': Math.round(this.viewer.getHfov()),
      });
    }

    action(name) {
      const v = this.viewer;
      const c = this.config;
      const d = this.animDuration();
      if (!v) {
        return;
      }
      switch (name) {
        case 'left':
        case 'right':
          this.stopRotation();
          v.setYaw(v.getYaw() + (name === 'left' ? -YAW_STEP : YAW_STEP), d);
          break;

        case 'up':
        case 'down':
          this.stopRotation();
          v.setPitch(v.getPitch() + (name === 'up' ? PITCH_STEP : -PITCH_STEP), d);
          break;

        case 'zoom-in':
        case 'zoom-out':
          v.stopMovement();
          v.setHfov(v.getHfov() + (name === 'zoom-in' ? -HFOV_STEP : HFOV_STEP), d);
          break;

        case 'reset':
          this.stopRotation();
          v.setPitch(Number(c.pitch) || 0, d);
          v.setYaw(Number(c.yaw) || 0, d);
          v.setHfov(Number(c.hfov) || 100, d);
          window.setTimeout(() => this.announce(Drupal.t('View reset.')), d || 0);
          return;

        case 'rotate':
          if (this.playing) {
            v.stopAutoRotate();
            v.stopMovement();
            this.playing = false;
            this.announce(Drupal.t('Auto-rotation paused.'));
          }
          else {
            v.startAutoRotate(Number(c.autoRotate) || -2);
            this.playing = true;
            this.announce(Drupal.t('Auto-rotation playing.'));
          }
          this.syncRotate();
          return;

        case 'fullscreen':
          if (document.fullscreenElement) {
            document.exitFullscreen();
          }
          else if (this.figure.requestFullscreen) {
            this.figure.requestFullscreen();
          }
          return;

        default:
          return;
      }
      window.setTimeout(() => this.announce(this.describeView()), (d || 0) + 50);
    }

    fail(message) {
      if (this.viewer) {
        try {
          this.viewer.destroy();
        }
        catch (e) {
          // Ignore.
        }
        this.viewer = null;
      }
      this.viewport.hidden = true;
      ['role', 'aria-roledescription', 'aria-label', 'aria-describedby', 'tabindex'].forEach(
        (a) => this.viewport.removeAttribute(a),
      );
      if (this.toolbar) {
        this.toolbar.hidden = true;
      }
      if (this.help) {
        this.help.hidden = true;
      }
      if (this.fallback) {
        this.fallback.hidden = false;
      }
      this.el.classList.remove('rjp--enhanced', 'rjp--loaded');
      this.el.classList.add('rjp--failed');
      this.announce(Drupal.t('The interactive panorama could not be displayed. Showing a flat image instead.'));
      if (window.console && message) {
        window.console.warn('Rammer Jammer Panorammer:', message);
      }
    }

    destroy() {
      this.listeners.forEach(([t, type, h, o]) => t.removeEventListener(type, h, o));
      this.listeners = [];
      if (this.resizeObserver) {
        this.resizeObserver.disconnect();
      }
      if (this.viewer) {
        this.viewer.destroy();
        this.viewer = null;
      }
    }
  }

  const instances = new WeakMap();

  /**
   * Gives each viewer region on the page a unique accessible name.
   *
   * Two viewers showing the same panorama (for example two blocks) would
   * otherwise be two region landmarks with the same name. Later duplicates
   * get a number appended: "Alt text (2)". The original name is kept in
   * data-panorammer-label so re-running this is stable.
   */
  function uniqueRegionLabels() {
    const seen = new Map();
    document.querySelectorAll('[data-panorammer][role="region"]').forEach((el) => {
      if (!el.hasAttribute('data-panorammer-label')) {
        el.setAttribute('data-panorammer-label', el.getAttribute('aria-label') || '');
      }
      const base = el.getAttribute('data-panorammer-label');
      const count = (seen.get(base) || 0) + 1;
      seen.set(base, count);
      el.setAttribute('aria-label', count === 1 ? base : Drupal.t('@label (@number)', { '@label': base, '@number': count }));
    });
  }

  /**
   * Attaches the Rammer Jammer Panorammer viewer.
   *
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.rammerJammerPanorammer = {
    attach(context) {
      uniqueRegionLabels();
      once('rammer-jammer-panorammer', '[data-panorammer]', context).forEach((el) => {
        instances.set(el, new Panorammer(el));
      });
    },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') {
        return;
      }
      once.remove('rammer-jammer-panorammer', '[data-panorammer]', context).forEach((el) => {
        const instance = instances.get(el);
        if (instance) {
          instance.destroy();
          instances.delete(el);
        }
      });
    },
  };

  /**
   * Returns the instance for a [data-panorammer] element (for integrations).
   */
  Panorammer.get = (el) => instances.get(el);
  Drupal.Panorammer = Panorammer;
})(Drupal, once);
