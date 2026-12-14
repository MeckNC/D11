/**
 * @file
 * Responsive photo gallery: masonry spans, featured thumbnails, APG carousel
 * and the dialog overlay.
 *
 * Vanilla JavaScript, no dependencies beyond Drupal.behaviors and once.
 */
((Drupal, once) => {
  const reducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  // Replaces @placeholders in one pass, so "@n" never eats part of "@name".
  const fill = (template, values) =>
    (template || '').replace(/@([a-z_]+)/gi, (match, key) =>
      Object.prototype.hasOwnProperty.call(values, key)
        ? String(values[key])
        : match,
    );

  /**
   * Masonry: sets each item's grid-row span from its rendered height so the
   * items flow row by row (reading order = visual order = focus order).
   */
  function initMasonry(root) {
    const list = root.querySelector('.rpg__list');
    if (!list) {
      return;
    }
    root.classList.add('rpg--enhanced');
    const layout = () => {
      list.querySelectorAll('.rpg__item').forEach((item) => {
        const figure = item.querySelector('.rpg__figure');
        const gap = parseFloat(getComputedStyle(item).paddingBottom) || 0;
        const height = figure.getBoundingClientRect().height + gap;
        item.style.setProperty('--rpg-span', String(Math.ceil(height / 4)));
      });
    };
    if ('ResizeObserver' in window) {
      const observer = new ResizeObserver(() => window.requestAnimationFrame(layout));
      list.querySelectorAll('.rpg__figure').forEach((figure) => observer.observe(figure));
    }
    list.querySelectorAll('img').forEach((img) => img.addEventListener('load', layout));
    layout();
  }

  /**
   * Carousel following the WAI-ARIA APG carousel pattern.
   */
  function initCarousel(root) {
    const carousel = root.querySelector('.rpg__carousel');
    if (!carousel) {
      return;
    }
    const track = carousel.querySelector('.rpg__track');
    const viewport = carousel.querySelector('.rpg__viewport');
    const slides = Array.from(carousel.querySelectorAll('.rpg__slide'));
    const controls = carousel.querySelector('.rpg__controls');
    const picker = carousel.querySelector('.rpg__picker');
    const prev = carousel.querySelector('[data-rpg-prev]');
    const next = carousel.querySelector('[data-rpg-next]');
    const rotation = carousel.querySelector('[data-rpg-rotation]');
    const dots = picker ? Array.from(picker.querySelectorAll('[data-rpg-goto]')) : [];
    const loop = carousel.dataset.rpgLoop === 'true';
    const interval = Math.max(5, parseInt(carousel.dataset.rpgInterval, 10) || 7) * 1000;
    let index = 0;
    let timer = null;
    let rotating = false;

    if (slides.length < 2) {
      // Nothing to rotate: show the single slide as a plain figure.
      return;
    }
    root.classList.add('rpg--enhanced');
    controls.hidden = false;
    if (picker) {
      picker.hidden = false;
    }

    const perView = () => {
      const value = parseInt(getComputedStyle(carousel).getPropertyValue('--rpg-per-view'), 10);
      return Math.min(Math.max(value || 1, 1), slides.length);
    };
    const maxIndex = () => Math.max(0, slides.length - perView());

    const render = () => {
      const visible = perView();
      index = Math.min(index, maxIndex());
      track.style.setProperty('--rpg-index', String(index));
      slides.forEach((slide, i) => {
        const shown = i >= index && i < index + visible;
        slide.toggleAttribute('inert', !shown);
        if (shown) {
          slide.removeAttribute('aria-hidden');
        }
        else {
          slide.setAttribute('aria-hidden', 'true');
        }
        // Visible slides load now; the next ones are prefetched.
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
      const atStart = !loop && index === 0;
      const atEnd = !loop && index >= maxIndex();
      prev.setAttribute('aria-disabled', atStart ? 'true' : 'false');
      next.setAttribute('aria-disabled', atEnd ? 'true' : 'false');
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

    const setRotation = (on) => {
      rotating = on;
      window.clearInterval(timer);
      timer = null;
      if (on) {
        timer = window.setInterval(() => goTo(index >= maxIndex() ? 0 : index + 1), interval);
      }
      // Announce slide changes only when the user moves the carousel.
      track.setAttribute('aria-live', on ? 'off' : 'polite');
      if (rotation) {
        const text = rotation.querySelector('[data-rpg-rotation-text]');
        rotation.dataset.rpgState = on ? 'playing' : 'paused';
        text.textContent = on ? text.dataset.rpgPause : text.dataset.rpgPlay;
      }
    };
    // Stops rotation for good: it only restarts from the play button.
    const stop = () => {
      if (rotating) {
        setRotation(false);
      }
    };

    prev.addEventListener('click', () => {
      if (prev.getAttribute('aria-disabled') !== 'true') {
        stop();
        goTo(index - 1);
      }
    });
    next.addEventListener('click', () => {
      if (next.getAttribute('aria-disabled') !== 'true') {
        stop();
        goTo(index + 1);
      }
    });
    dots.forEach((dot) => {
      dot.addEventListener('click', () => {
        stop();
        goTo(parseInt(dot.dataset.rpgGoto, 10));
      });
    });
    if (rotation) {
      rotation.addEventListener('click', () => setRotation(!rotating));
      // Keyboard focus or a mouse pointer entering the carousel stops
      // rotation (WCAG 2.2.2). The rotation button itself does not, so the
      // user can press play while it has focus.
      carousel.addEventListener('focusin', (event) => {
        if (event.target !== rotation) {
          stop();
        }
      });
      carousel.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse') {
          stop();
        }
      });
    }

    // Optional arrow keys while focus is on the carousel buttons.
    carousel.addEventListener('keydown', (event) => {
      if (!event.target.closest('.rpg__controls, .rpg__picker')) {
        return;
      }
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        stop();
        goTo(index + (event.key === 'ArrowRight' ? 1 : -1));
      }
    });

    // Swipe on touch screens; the Previous/Next buttons are the alternative.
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
        stop();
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
    if (rotation) {
      // Autorotation is opt-in and never starts with reduced motion.
      setRotation(carousel.dataset.rpgAutoplay === 'true' && !reducedMotion());
    }
  }

  /**
   * Copies the data-rpg-* attributes the overlay reads from one element to
   * another (featured thumbnails to the large photo link).
   */
  const DATA_KEYS = ['rpgIndex', 'rpgFull', 'rpgSrcset', 'rpgWidth', 'rpgHeight', 'rpgAlt', 'rpgCaption', 'rpgCredit', 'rpgDownload', 'rpgDownloadMeta'];
  const copyData = (from, to) => {
    DATA_KEYS.forEach((key) => {
      if (from.dataset[key] !== undefined) {
        to.dataset[key] = from.dataset[key];
      }
      else {
        delete to.dataset[key];
      }
    });
  };

  /**
   * Featured (large photo with thumbnails): thumbnail buttons put a photo in
   * the large spot; the large photo opens the overlay.
   */
  function initFeatured(root) {
    const group = root.querySelector('[data-rpg-thumbs]');
    const stage = root.querySelector('[data-rpg-stage]');
    if (!group || !stage) {
      return;
    }
    const nojs = root.querySelector('[data-rpg-nojs]');
    if (nojs) {
      nojs.remove();
    }
    group.hidden = false;
    const thumbs = Array.from(group.querySelectorAll('.rpg-feat__thumb'));
    const status = root.querySelector('[data-rpg-feat-status]');
    const figure = stage.querySelector('.rpg__figure');
    const img = stage.querySelector('.rpg__img');
    const link = stage.querySelector('.rpg__open');
    const media = stage.querySelector('.rpg__media');
    const showCaptions = root.dataset.rpgCaptions === 'true';
    const showCredit = root.dataset.rpgCredits === 'both';
    const flag = stage.querySelector('.rpg-alt-flag');
    const flagTemplate = flag ? flag.cloneNode(true) : null;
    const creditTemplate = root.querySelector('[data-rpg-credit]');

    const select = (i, announce) => {
      const thumb = thumbs[i];
      const data = thumb.dataset;
      img.removeAttribute('srcset');
      img.src = data.rpgFull;
      if (data.rpgSrcset) {
        img.srcset = data.rpgSrcset;
      }
      if (data.rpgWidth && data.rpgHeight) {
        img.width = parseInt(data.rpgWidth, 10);
        img.height = parseInt(data.rpgHeight, 10);
      }
      else {
        img.removeAttribute('width');
        img.removeAttribute('height');
      }
      img.alt = data.rpgAlt || '';
      if (link) {
        link.href = data.rpgFull;
        copyData(thumb, link);
        const hidden = link.querySelector('.visually-hidden');
        if (hidden) {
          hidden.textContent = hidden.textContent.replace(/\d+(\D+\d+)\s*$/, `${i + 1}$1`);
        }
      }
      // The caption and credit under the large photo.
      let caption = figure.querySelector('.rpg__caption');
      const text = showCaptions ? data.rpgCaption || '' : '';
      const credit = showCredit ? data.rpgCredit || '' : '';
      if (!text && !credit) {
        if (caption) {
          caption.remove();
        }
      }
      else {
        if (!caption) {
          caption = document.createElement('figcaption');
          caption.className = 'rpg__caption';
          figure.appendChild(caption);
        }
        caption.textContent = '';
        if (text) {
          const span = document.createElement('span');
          span.className = 'rpg__caption-text';
          span.textContent = text;
          caption.appendChild(span);
        }
        if (credit) {
          const span = document.createElement('span');
          span.className = 'rpg__credit';
          const template = creditTemplate ? creditTemplate.dataset.rpgTemplate : 'Photo: @credit';
          span.textContent = fill(template || 'Photo: @credit', { credit });
          caption.append(text ? ' ' : '', span);
        }
      }
      // The editor-only "No alt text" flag.
      const current = media.querySelector('.rpg-alt-flag');
      if (current) {
        current.remove();
      }
      if (flagTemplate && thumb.hasAttribute('data-rpg-flag')) {
        media.prepend(flagTemplate.cloneNode(true));
      }
      thumbs.forEach((button, j) => {
        button.setAttribute('aria-pressed', j === i ? 'true' : 'false');
        const now = button.querySelector('.rpg-feat__now');
        if (now) {
          now.hidden = j !== i;
        }
      });
      if (status && announce) {
        status.textContent = fill(status.dataset.rpgTemplate, { n: i + 1, count: thumbs.length });
      }
    };
    thumbs.forEach((thumb, i) => {
      thumb.addEventListener('click', () => select(i, true));
    });
    root.rpgFeaturedSelect = (i) => select(i, false);
  }

  /**
   * A photo for the overlay, from the data-rpg-* attributes of a gallery
   * link or featured thumbnail.
   */
  // The widest candidate in a srcset ("url 2400w, …"), else the fallback.
  const widest = (srcset, fallback) => {
    let best = fallback;
    let max = 0;
    (srcset || '').split(',').forEach((part) => {
      const [url, size] = part.trim().split(/\s+/);
      const w = parseInt(size, 10) || 0;
      if (url && w > max) {
        max = w;
        best = url;
      }
    });
    return best;
  };

  const entryFromData = (data) => ({
    full: data.rpgFull,
    srcset: data.rpgSrcset || '',
    width: data.rpgWidth || '',
    height: data.rpgHeight || '',
    alt: data.rpgAlt || '',
    caption: data.rpgCaption || '',
    credit: data.rpgCredit || '',
    download: data.rpgDownload || '',
    zoom: data.rpgDownload || widest(data.rpgSrcset, data.rpgFull),
    downloadMeta: data.rpgDownloadMeta || '',
    thumb: data.rpgThumb || '',
  });

  /**
   * The overlay (lightbox): a native modal <dialog>, styled like the
   * responsive_youtube_gallery 1.4.0 player. Shared by the gallery and the
   * Photo collection grid (1.7.0), which hands it a different list of
   * photos each time it opens.
   *
   * @param {HTMLDialogElement} dialog
   *   The .rpg-lightbox dialog.
   * @param {object} options
   *   onShow(index), onClose(index): called after a photo shows and after
   *   the dialog closes.
   *
   * @return {object|null}
   *   open(entries, index, opener, title), show(index, announce), close();
   *   null without <dialog> support.
   */
  function createLightbox(dialog, options = {}) {
    if (!dialog || typeof dialog.showModal !== 'function') {
      return null;
    }
    const q = (selector) => dialog.querySelector(selector);
    const img = q('[data-rpg-img]');
    const title = q('.rpg-lightbox__title');
    const caption = q('[data-rpg-caption]');
    const credit = q('[data-rpg-credit]');
    const counter = q('[data-rpg-counter]');
    const status = q('[data-rpg-status]');
    const closeButton = q('[data-rpg-close]');
    const nav = q('.rpg-lightbox__nav');
    const swipe = q('.rpg-lightbox__swipe');
    const lbPrev = q('[data-rpg-lb-prev]');
    const lbNext = q('[data-rpg-lb-next]');
    const peekPrev = q('[data-rpg-peek-prev]');
    const peekNext = q('[data-rpg-peek-next]');
    const tools = q('[data-rpg-tools]');
    const download = q('[data-rpg-download-link]');
    const downloadMeta = q('[data-rpg-download-meta-text]');
    const downloadFor = q('[data-rpg-download-for]');
    const thumbs = q('[data-rpg-lb-thumbs]');
    let entries = [];
    let current = 0;
    let opener = null;
    const name = (entry) => entry.caption || entry.alt || '';
    const several = () => entries.length > 1;
    const figure = img.closest('figure') || img.parentElement;

    // 1.7.1: loading progress. While the photo (and, for a collection, its
    // thumbnails) load, a progress ring shows how many are in, and the photo
    // controls are inactive (aria-disabled, still focusable, so focus never
    // drops). Close and Esc always work. After WAIT ms the controls come back
    // even if some images are still on their way.
    const WAIT = 30000;
    const loader = document.createElement('div');
    loader.className = 'rpg-lightbox__loading';
    loader.hidden = true;
    loader.innerHTML = '<span class="rpg-lightbox__ring" aria-hidden="true"><span class="rpg-lightbox__ring-spin"></span></span><span class="rpg-lightbox__loading-text" aria-hidden="true"></span><span class="visually-hidden" role="status"></span>';
    const loaderText = loader.querySelector('.rpg-lightbox__loading-text');
    const loaderStatus = loader.querySelector('[role="status"]');
    figure.appendChild(loader);
    let busy = false;
    let waiting = new Set();
    let loadTotal = 0;
    let giveUp = null;
    const controls = () => [lbPrev, lbNext, download, zoomButton, ...(thumbs ? thumbs.querySelectorAll('button') : [])].filter(Boolean);
    const setBusy = (on) => {
      busy = on;
      dialog.classList.toggle('rpg-lightbox--busy', on);
      dialog.setAttribute('aria-busy', on ? 'true' : 'false');
      controls().forEach((el) => {
        if (on) {
          el.setAttribute('aria-disabled', 'true');
        }
        else {
          el.removeAttribute('aria-disabled');
        }
      });
      loader.hidden = !on;
      if (!on) {
        window.clearTimeout(giveUp);
        loaderStatus.textContent = '';
      }
    };
    const progress = () => {
      const done = loadTotal - waiting.size;
      loader.style.setProperty('--rpg-progress', loadTotal ? String(done / loadTotal) : '0');
      loaderText.textContent = loadTotal > 1
        ? Drupal.t('Loading photos: @done of @total', { '@done': done, '@total': loadTotal })
        : Drupal.t('Loading photo…');
      if (!waiting.size) {
        setBusy(false);
      }
    };
    // Waits for these images (those not loaded yet) before the controls work.
    const waitFor = (images) => {
      if (!busy) {
        // A new round of downloads: count from zero again.
        loadTotal = 0;
      }
      images.forEach((el) => {
        if (el.complete && el.naturalWidth) {
          return;
        }
        if (!waiting.has(el)) {
          waiting.add(el);
          loadTotal += 1;
          const done = () => {
            el.removeEventListener('load', done);
            el.removeEventListener('error', done);
            if (waiting.delete(el)) {
              progress();
            }
          };
          el.addEventListener('load', done);
          el.addEventListener('error', done);
        }
      });
      if (waiting.size) {
        if (!busy) {
          setBusy(true);
          loaderStatus.textContent = loadTotal > 1 ? Drupal.t('Loading photos, please wait.') : Drupal.t('Loading photo, please wait.');
          window.clearTimeout(giveUp);
          giveUp = window.setTimeout(() => {
            waiting = new Set();
            setBusy(false);
          }, WAIT);
        }
        progress();
      }
    };
    const resetLoading = () => {
      waiting = new Set();
      loadTotal = 0;
      setBusy(false);
    };

    // 1.7.1: click (or the Zoom button) to zoom in. Zoomed, the photo shows at
    // the size of its largest file inside a scrollable frame: drag, scroll or
    // use the arrow keys to move around; click again, the button or Esc to
    // zoom out.
    const ZOOM = 2.5;
    let zoomed = false;
    const zoomButton = document.createElement('button');
    zoomButton.type = 'button';
    zoomButton.className = `${closeButton.className.replace('rpg-lightbox__close', '')} rpg-lightbox__zoom`.trim();
    zoomButton.setAttribute('aria-pressed', 'false');
    zoomButton.innerHTML = '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M10 3a7 7 0 0 1 5.6 11.2l5.1 5.1-1.4 1.4-5.1-5.1A7 7 0 1 1 10 3zm0 2a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm-1 2h2v2h2v2h-2v2H9v-2H7V9h2z"/></svg><span></span>';
    const zoomLabel = zoomButton.querySelector('span');
    closeButton.parentNode.insertBefore(zoomButton, closeButton);
    const setZoom = (on, x, y) => {
      if (on === zoomed) {
        return;
      }
      if (on) {
        const box = img.getBoundingClientRect();
        if (!box.width) {
          return;
        }
        const fx = x === undefined ? 0.5 : (x - box.left) / box.width;
        const fy = y === undefined ? 0.5 : (y - box.top) / box.height;
        figure.style.height = `${figure.getBoundingClientRect().height}px`;
        const entry = entries[current] || {};
        const big = entry.zoom || entry.download || widest(entry.srcset, entry.full);
        if (big && img.currentSrc !== big) {
          img.removeAttribute('srcset');
          img.src = big;
          waitFor([img]);
        }
        img.style.width = `${Math.round(box.width * ZOOM)}px`;
        img.style.maxWidth = 'none';
        img.style.maxHeight = 'none';
        zoomed = true;
        dialog.classList.add('rpg-lightbox--zoomed');
        figure.tabIndex = 0;
        figure.scrollLeft = fx * img.offsetWidth - figure.clientWidth / 2;
        figure.scrollTop = fy * img.offsetHeight - figure.clientHeight / 2;
      }
      else {
        zoomed = false;
        dialog.classList.remove('rpg-lightbox--zoomed');
        figure.removeAttribute('tabindex');
        figure.style.height = '';
        img.style.width = '';
        img.style.maxWidth = '';
        img.style.maxHeight = '';
      }
      zoomButton.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
      zoomLabel.textContent = zoomed ? Drupal.t('Zoom out') : Drupal.t('Zoom in');
      img.title = zoomed ? Drupal.t('Click to zoom out') : Drupal.t('Click to zoom in');
    };
    zoomButton.addEventListener('click', () => {
      if (!busy) {
        setZoom(!zoomed);
      }
    });
    // Drag to move around a zoomed photo with a mouse; a click without a
    // drag zooms in or out.
    let drag = null;
    img.addEventListener('pointerdown', (event) => {
      if (event.pointerType === 'mouse' && event.button === 0) {
        drag = { x: event.clientX, y: event.clientY, left: figure.scrollLeft, top: figure.scrollTop, moved: false };
        if (zoomed) {
          event.preventDefault();
        }
      }
    });
    window.addEventListener('pointermove', (event) => {
      if (!drag || !zoomed) {
        return;
      }
      const dx = event.clientX - drag.x;
      const dy = event.clientY - drag.y;
      if (Math.abs(dx) + Math.abs(dy) > 4) {
        drag.moved = true;
      }
      figure.scrollLeft = drag.left - dx;
      figure.scrollTop = drag.top - dy;
    });
    window.addEventListener('pointerup', () => {
      window.setTimeout(() => {
        drag = null;
      }, 0);
    });
    img.addEventListener('click', (event) => {
      if (busy || (drag && drag.moved)) {
        return;
      }
      setZoom(!zoomed, event.clientX, event.clientY);
    });
    img.addEventListener('dragstart', (event) => event.preventDefault());

    const markThumb = () => {
      if (!thumbs) {
        return;
      }
      thumbs.querySelectorAll('button').forEach((button, i) => {
        if (i === current) {
          button.setAttribute('aria-current', 'true');
          if (button.scrollIntoView && dialog.open) {
            button.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reducedMotion() ? 'auto' : 'smooth' });
          }
        }
        else {
          button.removeAttribute('aria-current');
        }
      });
    };

    const show = (i, announce) => {
      const total = entries.length;
      if (!total) {
        return;
      }
      current = (i + total) % total;
      const entry = entries[current];
      setZoom(false);
      img.removeAttribute('srcset');
      img.src = entry.full;
      if (entry.srcset) {
        img.srcset = entry.srcset;
        img.sizes = '100vw';
      }
      if (entry.width && entry.height) {
        img.width = parseInt(entry.width, 10);
        img.height = parseInt(entry.height, 10);
      }
      else {
        img.removeAttribute('width');
        img.removeAttribute('height');
      }
      img.alt = entry.alt || '';
      // Named while open; a decorative placeholder (role="presentation") while closed.
      if (img.alt) {
        img.removeAttribute('role');
      }
      else {
        img.setAttribute('role', 'presentation');
      }
      caption.textContent = entry.caption || '';
      if (credit) {
        credit.textContent = entry.credit
          ? fill(credit.dataset.rpgTemplate, { credit: entry.credit })
          : '';
      }
      const values = { n: current + 1, count: total, alt: img.alt };
      counter.textContent = fill(counter.dataset.rpgTemplate, values);
      if (peekPrev && peekNext) {
        peekPrev.textContent = name(entries[(current - 1 + total) % total]);
        peekNext.textContent = name(entries[(current + 1) % total]);
      }
      if (tools) {
        tools.hidden = !entry.download;
        if (entry.download) {
          download.href = entry.download;
          downloadMeta.textContent = entry.downloadMeta ? ` (${entry.downloadMeta})` : '';
          downloadFor.textContent = fill(downloadFor.dataset.rpgTemplate, { n: current + 1, name: name(entry) });
        }
      }
      status.textContent = announce ? fill(status.dataset.rpgTemplate, values) : '';
      zoomLabel.textContent = Drupal.t('Zoom in');
      img.title = Drupal.t('Click to zoom in');
      waitFor([img]);
      markThumb();
      prefetchAround();
      if (options.onShow) {
        options.onShow(current);
      }
    };

    // 1.7.2: the previous and next photos load in the background once the
    // current one is in, so Previous and Next show them at once.
    const prefetched = new Set();
    const prefetchAround = () => {
      if (several() && !(img.complete && img.naturalWidth)) {
        img.addEventListener('load', prefetchAround, { once: true });
        return;
      }
      const total = entries.length;
      [current + 1, current - 1].forEach((j) => {
        const entry = entries[(j + total) % total];
        const key = entry && (entry.srcset || entry.full);
        if (!key || prefetched.has(key)) {
          return;
        }
        prefetched.add(key);
        const pre = new Image();
        pre.decoding = 'async';
        if (entry.srcset) {
          pre.sizes = '100vw';
          pre.srcset = entry.srcset;
        }
        pre.src = entry.full;
      });
    };

    // Thumbnails (Photo collection grid): built when the dialog opens, so
    // no thumbnail loads before then.
    const buildThumbs = () => {
      if (!thumbs) {
        return;
      }
      thumbs.textContent = '';
      thumbs.hidden = !several();
      if (!several()) {
        return;
      }
      const template = thumbs.dataset.rpgTemplate || '@n of @count';
      entries.forEach((entry, i) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'rpg-lightbox__thumb';
        const label = fill(template, { n: i + 1, count: entries.length });
        button.setAttribute('aria-label', entry.alt ? `${label}: ${entry.alt}` : label);
        const thumb = document.createElement('img');
        // 1.7.2: lazy, so only the thumbnails in view of the strip load
        // (loading is set before src, or the browser starts right away).
        thumb.loading = 'lazy';
        thumb.decoding = 'async';
        thumb.width = 96;
        thumb.height = 72;
        thumb.src = entry.thumb || entry.full;
        thumb.alt = '';
        button.appendChild(thumb);
        button.addEventListener('click', () => go(i));
        thumbs.appendChild(button);
      });
    };

    // Photo changes wait until the current downloads are in.
    const go = (i) => {
      if (!busy) {
        show(i, true);
      }
    };

    const close = () => {
      if (dialog.open) {
        dialog.close();
      }
    };

    const open = (list, index, from, heading) => {
      entries = list;
      opener = from || null;
      if (title && typeof heading === 'string') {
        title.textContent = heading;
      }
      if (nav) {
        nav.hidden = !several();
      }
      if (swipe) {
        swipe.hidden = !several();
      }
      resetLoading();
      buildThumbs();
      // 1.7.2: only the photo itself holds the viewer busy; the lazy
      // thumbnails fill in as the strip scrolls.
      show(index || 0, false);
      document.documentElement.classList.add('rpg-scroll-lock');
      if (!dialog.open) {
        dialog.showModal();
      }
      closeButton.focus();
      markThumb();
    };

    // Esc on a zoomed photo zooms out first; the next Esc closes.
    dialog.addEventListener('cancel', (event) => {
      if (zoomed) {
        event.preventDefault();
        setZoom(false);
        zoomButton.focus();
      }
    });
    dialog.addEventListener('close', () => {
      setZoom(false);
      resetLoading();
      document.documentElement.classList.remove('rpg-scroll-lock');
      img.setAttribute('role', 'presentation');
      status.textContent = '';
      if (options.onClose) {
        options.onClose(current);
      }
      if (opener && document.contains(opener)) {
        opener.focus();
      }
    });
    closeButton.addEventListener('click', close);
    // A click on the backdrop (outside the dialog box) closes it too.
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) {
        const r = dialog.getBoundingClientRect();
        const inside = event.clientX >= r.left && event.clientX <= r.right && event.clientY >= r.top && event.clientY <= r.bottom;
        if (!inside) {
          close();
        }
      }
    });
    if (lbPrev && lbNext) {
      lbPrev.addEventListener('click', () => go(current - 1));
      lbNext.addEventListener('click', () => go(current + 1));
    }

    if (download) {
      download.addEventListener('click', (event) => {
        if (busy) {
          event.preventDefault();
        }
      });
    }

    const PAN = { ArrowLeft: [-80, 0], ArrowRight: [80, 0], ArrowUp: [0, -80], ArrowDown: [0, 80] };
    dialog.addEventListener('keydown', (event) => {
      if (zoomed && PAN[event.key] && !event.altKey && !event.ctrlKey && !event.metaKey) {
        // Zoomed: the arrow keys move around the photo.
        event.preventDefault();
        figure.scrollBy(PAN[event.key][0], PAN[event.key][1]);
      }
      else if (event.key === 'ArrowLeft' && lbPrev && several()) {
        event.preventDefault();
        go(current - 1);
      }
      else if (event.key === 'ArrowRight' && lbNext && several()) {
        event.preventDefault();
        go(current + 1);
      }
      else if (event.key === 'Tab') {
        // Keep Tab and Shift+Tab inside the dialog.
        const focusable = Array.from(dialog.querySelectorAll('button, [href], [tabindex]:not([tabindex="-1"])'))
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
      }
    });

    // Swipe between photos on touch screens; Previous/Next are the
    // single-pointer alternative.
    let startX = null;
    let startY = null;
    img.addEventListener('pointerdown', (event) => {
      if (event.pointerType !== 'mouse' && event.isPrimary) {
        startX = event.clientX;
        startY = event.clientY;
      }
    });
    img.addEventListener('pointerup', (event) => {
      if (startX === null || !lbNext || !several() || zoomed) {
        startX = null;
        return;
      }
      const dx = event.clientX - startX;
      const dy = event.clientY - startY;
      startX = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
        go(current + (dx < 0 ? 1 : -1));
      }
    });
    img.addEventListener('pointercancel', () => {
      startX = null;
    });

    return { open, show, close, current: () => current };
  }

  /**
   * The gallery's overlay, opened from its photo links.
   */
  function initLightbox(root) {
    const dialog = root.querySelector('.rpg-lightbox');
    const links = Array.from(root.querySelectorAll('.rpg__open'));
    const thumbs = Array.from(root.querySelectorAll('.rpg-feat__thumb'));
    // The photos the overlay steps through, in order.
    const sources = thumbs.length ? thumbs : links;
    const lightbox = createLightbox(dialog, {
      // Featured: the large photo follows the photo the overlay ended on.
      onClose: (current) => {
        if (thumbs.length && root.rpgFeaturedSelect) {
          root.rpgFeaturedSelect(current);
        }
      },
    });
    if (!lightbox) {
      // No <dialog> support: the links open the full-size photo instead.
      return;
    }
    const entries = sources.map((el) => entryFromData(el.dataset));
    links.forEach((link) => {
      link.setAttribute('aria-haspopup', 'dialog');
      link.addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.button > 0) {
          return;
        }
        event.preventDefault();
        lightbox.open(entries, parseInt(link.dataset.rpgIndex, 10) || 0, link);
      });
    });
  }

  // Shared with the Photo collection grid (collection_grid.js, 1.7.0).
  Drupal.responsivePhotoGallery = { createLightbox, entryFromData, fill, reducedMotion };

  // Lazy images that are not loaded yet would print as blanks.
  window.addEventListener('beforeprint', () => {
    document.querySelectorAll('.rpg img[loading="lazy"]').forEach((img) => {
      img.loading = 'eager';
    });
  });

  Drupal.behaviors.responsivePhotoGallery = {
    attach(context) {
      once('rpg', '.rpg', context).forEach((root) => {
        // The Photo collection grid runs its own script (collection_grid.js).
        if (root.hasAttribute('data-rpg-cg')) {
          return;
        }
        const layout = root.dataset.rpgLayout;
        if (layout === 'carousel') {
          initCarousel(root);
        }
        else {
          if (layout === 'masonry') {
            initMasonry(root);
          }
          if (layout === 'featured_strip') {
            initFeatured(root);
          }
          initLightbox(root);
        }
      });
    },
  };
})(Drupal, once);
