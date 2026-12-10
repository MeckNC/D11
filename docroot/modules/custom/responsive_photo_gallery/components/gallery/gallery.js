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
   * Overlay (lightbox) in a native modal <dialog>, styled like the
   * responsive_youtube_gallery 1.4.0 player.
   */
  function initLightbox(root) {
    const dialog = root.querySelector('.rpg-lightbox');
    if (!dialog || typeof dialog.showModal !== 'function') {
      // No <dialog> support: the links open the full-size photo instead.
      return;
    }
    const links = Array.from(root.querySelectorAll('.rpg__open'));
    const thumbs = Array.from(root.querySelectorAll('.rpg-feat__thumb'));
    // The photos the overlay steps through, in order.
    const entries = thumbs.length ? thumbs : links;
    const q = (selector) => dialog.querySelector(selector);
    const img = q('[data-rpg-img]');
    const caption = q('[data-rpg-caption]');
    const credit = q('[data-rpg-credit]');
    const counter = q('[data-rpg-counter]');
    const status = q('[data-rpg-status]');
    const closeButton = q('[data-rpg-close]');
    const lbPrev = q('[data-rpg-lb-prev]');
    const lbNext = q('[data-rpg-lb-next]');
    const peekPrev = q('[data-rpg-peek-prev]');
    const peekNext = q('[data-rpg-peek-next]');
    const tools = q('[data-rpg-tools]');
    const download = q('[data-rpg-download-link]');
    const downloadMeta = q('[data-rpg-download-meta-text]');
    const downloadFor = q('[data-rpg-download-for]');
    let current = 0;
    let opener = null;
    const name = (data) => data.rpgCaption || data.rpgAlt || '';

    const show = (i, announce) => {
      const total = entries.length;
      current = (i + total) % total;
      const data = entries[current].dataset;
      img.removeAttribute('srcset');
      img.src = data.rpgFull;
      if (data.rpgSrcset) {
        img.srcset = data.rpgSrcset;
        img.sizes = '100vw';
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
      // Named while open; a decorative placeholder (role="presentation") while closed.
      if (img.alt) {
        img.removeAttribute('role');
      }
      else {
        img.setAttribute('role', 'presentation');
      }
      caption.textContent = data.rpgCaption || '';
      if (credit) {
        credit.textContent = data.rpgCredit
          ? fill(credit.dataset.rpgTemplate, { credit: data.rpgCredit })
          : '';
      }
      const values = { n: current + 1, count: total, alt: img.alt };
      counter.textContent = fill(counter.dataset.rpgTemplate, values);
      if (peekPrev && peekNext) {
        peekPrev.textContent = name(entries[(current - 1 + total) % total].dataset);
        peekNext.textContent = name(entries[(current + 1) % total].dataset);
      }
      if (tools) {
        tools.hidden = !data.rpgDownload;
        if (data.rpgDownload) {
          download.href = data.rpgDownload;
          downloadMeta.textContent = data.rpgDownloadMeta ? ` (${data.rpgDownloadMeta})` : '';
          downloadFor.textContent = fill(downloadFor.dataset.rpgTemplate, { n: current + 1, name: name(data) });
        }
      }
      status.textContent = announce ? fill(status.dataset.rpgTemplate, values) : '';
    };

    const close = () => {
      if (dialog.open) {
        dialog.close();
      }
    };

    links.forEach((link) => {
      link.setAttribute('aria-haspopup', 'dialog');
      link.addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.button > 0) {
          return;
        }
        event.preventDefault();
        opener = link;
        show(parseInt(link.dataset.rpgIndex, 10) || 0, false);
        document.documentElement.classList.add('rpg-scroll-lock');
        dialog.showModal();
        closeButton.focus();
      });
    });

    dialog.addEventListener('close', () => {
      document.documentElement.classList.remove('rpg-scroll-lock');
      img.setAttribute('role', 'presentation');
      status.textContent = '';
      // Featured: the large photo follows the photo the overlay ended on.
      if (thumbs.length && root.rpgFeaturedSelect) {
        root.rpgFeaturedSelect(current);
      }
      if (opener) {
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
      lbPrev.addEventListener('click', () => show(current - 1, true));
      lbNext.addEventListener('click', () => show(current + 1, true));
    }

    dialog.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowLeft' && lbPrev) {
        event.preventDefault();
        show(current - 1, true);
      }
      else if (event.key === 'ArrowRight' && lbNext) {
        event.preventDefault();
        show(current + 1, true);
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
      if (startX === null || !lbNext) {
        startX = null;
        return;
      }
      const dx = event.clientX - startX;
      const dy = event.clientY - startY;
      startX = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
        show(current + (dx < 0 ? 1 : -1), true);
      }
    });
    img.addEventListener('pointercancel', () => {
      startX = null;
    });
  }

  // Lazy images that are not loaded yet would print as blanks.
  window.addEventListener('beforeprint', () => {
    document.querySelectorAll('.rpg img[loading="lazy"]').forEach((img) => {
      img.loading = 'eager';
    });
  });

  Drupal.behaviors.responsivePhotoGallery = {
    attach(context) {
      once('rpg', '.rpg', context).forEach((root) => {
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
