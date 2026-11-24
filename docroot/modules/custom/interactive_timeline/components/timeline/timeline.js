/**
 * @file
 * Interactive timeline enhancements.
 *
 * Vertical: Read more toggles, scroll reveal, line fill and a one-time dot
 * pulse. Horizontal: a year picker (roving tabindex, arrow keys, Home/End,
 * previous/next, swipe) showing one entry at a time when the timeline is at
 * least 640px wide; a stacked list otherwise. Motion is skipped when the
 * visitor prefers reduced motion or the editor turned motion off.
 */
((Drupal, once) => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  const WIDE = 640;

  function vertical(root) {
    const wrap = root.querySelector('.itl-v');
    const fill = root.querySelector('.itl-v__fill');
    const items = Array.from(root.querySelectorAll('.itl-v__item'));
    // Read more: content stays in the DOM; collapsed only once JS runs.
    const fa = root.querySelector('.itl__fa');
    if (fa) {
      const before = window.getComputedStyle(fa, '::before');
      if (before.content && before.content !== 'none' && before.content !== 'normal' && /awesome/i.test(before.fontFamily)) {
        root.classList.add('itl--fa');
      }
    }
    root.querySelectorAll('.itl-v__more-btn').forEach((btn) => {
      const more = document.getElementById(btn.getAttribute('aria-controls'));
      if (!more) {
        return;
      }
      const foot = btn.closest('.itl-v__foot');
      const label = btn.querySelector('.itl-v__more-label');
      const readMore = label ? label.textContent : '';
      if (foot) {
        foot.hidden = false;
      }
      btn.hidden = false;
      btn.setAttribute('aria-expanded', 'false');
      more.hidden = true;
      btn.addEventListener('click', () => {
        const open = btn.getAttribute('aria-expanded') !== 'true';
        btn.setAttribute('aria-expanded', String(open));
        more.hidden = !open;
        if (label) {
          label.textContent = open ? (btn.dataset.itlLess || readMore) : readMore;
        }
        more.classList.toggle('is-opening', open && !reduce.matches);
      });
    });
    const motion = root.classList.contains('itl--motion');
    const showAll = () => {
      items.forEach((li) => li.classList.add('is-in', 'is-reached'));
      fill.style.setProperty('--p', 1);
    };
    if (!motion || reduce.matches || !('IntersectionObserver' in window)) {
      showAll();
      return;
    }
    root.classList.add('itl--ready');
    const io = new IntersectionObserver((entries) => {
      entries.forEach((e) => {
        if (e.isIntersecting) {
          e.target.classList.add('is-in');
          io.unobserve(e.target);
        }
      });
    }, { rootMargin: '0px 0px -12% 0px', threshold: 0.15 });
    items.forEach((li) => io.observe(li));
    // Keyboard and find-in-page: anything focused inside is revealed at once.
    root.addEventListener('focusin', (e) => {
      const li = e.target.closest('.itl-v__item');
      if (li) {
        li.classList.add('is-in');
      }
    });
    let ticking = false;
    const update = () => {
      ticking = false;
      if (reduce.matches) {
        showAll();
        return;
      }
      const r = wrap.getBoundingClientRect();
      const mark = window.innerHeight * 0.6;
      const p = Math.max(0, Math.min(1, (mark - r.top) / (r.height || 1)));
      fill.style.setProperty('--p', p.toFixed(4));
      items.forEach((li) => {
        const d = li.querySelector('.itl-v__dot').getBoundingClientRect();
        const hit = d.top + d.height / 2 <= mark;
        li.classList.toggle('is-reached', hit);
        if (hit && !li.dataset.pulsed) {
          li.dataset.pulsed = '1';
          li.classList.add('is-pulse');
          setTimeout(() => li.classList.remove('is-pulse'), 1200);
        }
      });
    };
    const onScroll = () => {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(update);
      }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    update();
    if (reduce.addEventListener) {
      reduce.addEventListener('change', (e) => {
        if (e.matches) {
          root.classList.remove('itl--ready');
          showAll();
        }
      });
    }
  }

  function horizontal(root) {
    const controls = root.querySelector('.itl-h__controls');
    const pos = root.querySelector('.itl-h__pos');
    const track = root.querySelector('.itl-h__track');
    const fill = root.querySelector('.itl-h__fill');
    const live = root.querySelector('.itl-h__live');
    const btns = Array.from(root.querySelectorAll('.itl-h__yr'));
    const slides = Array.from(root.querySelectorAll('.itl-h__slide'));
    const list = root.querySelector('.itl-h__slides');
    const prev = root.querySelector('.itl-h__prev');
    const next = root.querySelector('.itl-h__next');
    const motion = root.classList.contains('itl--motion');
    // 1.0.13: data-itl-start (the "Open on entry" setting) picks the entry
    // shown first; the first entry when it is missing or not a number.
    const start = parseInt(root.getAttribute('data-itl-start') || '', 10);
    let cur = Number.isNaN(start) ? 0 : Math.max(0, Math.min(btns.length - 1, start));
    let on = false;
    let syncing = false;
    let syncTimer;
    let scrollTimer;
    const behavior = () => (reduce.matches || !motion ? 'auto' : 'smooth');

    const select = (index, o = {}) => {
      const i = Math.max(0, Math.min(btns.length - 1, index));
      const changed = i !== cur;
      cur = i;
      btns.forEach((b, k) => {
        if (k === i) {
          b.setAttribute('aria-current', 'true');
        }
        else {
          b.removeAttribute('aria-current');
        }
        b.tabIndex = k === i ? 0 : -1;
        b.classList.toggle('is-past', k < i);
      });
      slides.forEach((s, k) => {
        s.inert = k !== i;
        s.classList.toggle('is-active', k === i && changed);
      });
      prev.setAttribute('aria-disabled', String(i === 0));
      next.setAttribute('aria-disabled', String(i === btns.length - 1));
      pos.textContent = Drupal.t('Entry @i of @n', { '@i': i + 1, '@n': btns.length });
      const b = btns[i].getBoundingClientRect();
      const inner = fill.parentNode.getBoundingClientRect();
      fill.style.width = `${Math.max(0, b.left + b.width / 2 - inner.left)}px`;
      if (o.scroll !== false) {
        syncing = true;
        // 1.0.13: measured from the strip's own box. offsetLeft is relative
        // to the nearest positioned ancestor, which is not the strip when the
        // timeline sits in a column (the budget book), so it underscrolled
        // and showed the previous entry's text.
        const left = slides[i].getBoundingClientRect().left - list.getBoundingClientRect().left + list.scrollLeft;
        list.scrollTo({ left, behavior: o.instant ? 'auto' : behavior() });
        clearTimeout(syncTimer);
        syncTimer = setTimeout(() => { syncing = false; }, 700);
      }
      const li = btns[i].parentNode;
      track.scrollTo({ left: li.offsetLeft - (track.clientWidth - li.offsetWidth) / 2, behavior: o.instant ? 'auto' : behavior() });
      if (o.focus) {
        btns[i].focus({ preventScroll: true });
      }
      if (o.announce !== false && changed) {
        const title = slides[i].querySelector('.itl__title').textContent.trim();
        const label = btns[i].querySelector('.itl-h__yr-label').textContent.trim();
        live.textContent = Drupal.t('@date: @title. Entry @i of @n.', { '@date': label, '@title': title, '@i': i + 1, '@n': btns.length });
      }
    };

    btns.forEach((b, k) => b.addEventListener('click', () => select(k)));
    prev.addEventListener('click', () => { if (cur > 0) { select(cur - 1); } });
    next.addEventListener('click', () => { if (cur < btns.length - 1) { select(cur + 1); } });
    root.querySelector('.itl-h__years').addEventListener('keydown', (e) => {
      const map = { ArrowRight: cur + 1, ArrowDown: cur + 1, ArrowLeft: cur - 1, ArrowUp: cur - 1, Home: 0, End: btns.length - 1 };
      if (!(e.key in map)) {
        return;
      }
      e.preventDefault();
      select(map[e.key], { focus: true });
    });
    // Swipe or trackpad: when the slide strip settles, select the slide in view.
    list.addEventListener('scroll', () => {
      if (!on) {
        return;
      }
      clearTimeout(scrollTimer);
      scrollTimer = setTimeout(() => {
        if (syncing) {
          return;
        }
        const i = Math.round(list.scrollLeft / (list.clientWidth || 1));
        if (i !== cur) {
          select(i, { scroll: false });
        }
      }, 140);
    }, { passive: true });

    const mode = () => {
      const wide = root.clientWidth >= WIDE;
      if (wide === on) {
        // 1.0.13: a resize changes the slide width, so scroll the strip to
        // the selected entry again (at once, not animated).
        if (on) {
          select(cur, { announce: false, scroll: true, instant: true });
        }
        return;
      }
      on = wide;
      root.classList.toggle('is-enhanced', on);
      controls.hidden = !on;
      pos.hidden = !on;
      // The strip scrolls sideways when enhanced, so keyboard users can reach
      // it (WCAG 2.1.1); stacked mode is a plain list again.
      if (on) {
        list.tabIndex = 0;
        list.setAttribute('aria-label', Drupal.t('@label: entry details', { '@label': root.querySelector('.itl__heading').textContent.trim() }));
      }
      else {
        list.removeAttribute('tabindex');
        list.removeAttribute('aria-label');
      }
      if (on) {
        const c = cur;
        cur = -1;
        select(c, { announce: false, instant: true });
        slides.forEach((s) => s.classList.remove('is-active'));
      }
      else {
        slides.forEach((s) => {
          s.inert = false;
          s.classList.remove('is-active');
        });
        btns.forEach((b) => { b.tabIndex = 0; });
      }
    };
    if ('ResizeObserver' in window) {
      new ResizeObserver(() => mode()).observe(root);
    }
    else {
      window.addEventListener('resize', mode);
    }
    mode();
    // 1.0.13: select again after the first layout (fonts, images and the
    // page grid can still change the slide width after attach).
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        if (on) {
          select(cur, { announce: false, scroll: true, instant: true });
        }
      });
    });
  }

  Drupal.behaviors.interactiveTimeline = {
    attach(context) {
      once('itl', '.itl', context).forEach((root) => {
        if (root.dataset.itlLayout === 'horizontal') {
          if (root.querySelectorAll('.itl-h__yr').length) {
            horizontal(root);
          }
        }
        else {
          vertical(root);
        }
      });
    },
  };
})(Drupal, once);
