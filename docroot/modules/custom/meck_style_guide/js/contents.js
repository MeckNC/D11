/**
 * @file
 * Meck Style Guide 1.0.0: the Contents box.
 *
 * Groups open and close with their buttons. On wide screens the box keeps
 * its closed height in the page (--sg-h), so an open group drops down over
 * the content below instead of pushing it down; a click outside, Escape or
 * following a link closes the groups. On phones and tablets the bar's
 * Contents button opens the box as a panel (Escape, the close button, the
 * backdrop or a link closes it), and the bar sticks to the top once the
 * page scrolls past it. The part on screen is marked in the box and named
 * in the bar.
 */
((Drupal, once) => {
  const WIDE = '(min-width: 64em)';

  function init(root) {
    const side = root.querySelector('.sg__side');
    const togs = [...root.querySelectorAll('.sg__tog')];
    const links = [...root.querySelectorAll('.sg__link')];
    const mbar = root.querySelector('.sg__mbar');
    const mtoggle = root.querySelector('.sg__mtoggle');
    const where = root.querySelector('.sg__where');
    const scrim = root.querySelector('.sg__scrim');
    const close = root.querySelector('.sg__close');
    const wide = window.matchMedia(WIDE);
    const targets = links
      .map((link) => [link, document.getElementById(decodeURIComponent(link.hash.slice(1)))])
      .filter(([, target]) => target);
    let lastTog = null;
    // 1.1.0: the group opened for the part on screen (wide screens).
    let autoGroup = null;

    const subOf = (tog) => document.getElementById(tog.getAttribute('aria-controls'));
    const anyOpen = () => togs.some((tog) => tog.getAttribute('aria-expanded') === 'true');

    function setGroup(tog, open) {
      tog.setAttribute('aria-expanded', open ? 'true' : 'false');
      const sub = subOf(tog);
      if (sub) {
        sub.hidden = !open;
      }
    }

    // The box's height with every group closed: the room it keeps.
    function measure() {
      const openHeight = togs
        .filter((tog) => tog.getAttribute('aria-expanded') === 'true')
        .reduce((sum, tog) => sum + (subOf(tog)?.offsetHeight || 0), 0);
      root.style.setProperty('--sg-h', `${side.offsetHeight - openHeight}px`);
      if (mbar) {
        root.style.setProperty('--sg-mbar-h', `${mbar.offsetHeight}px`);
      }
    }

    function sync() {
      root.classList.toggle('sg--open', anyOpen());
    }

    function closeGroups() {
      togs.forEach((tog) => setGroup(tog, false));
      sync();
    }

    function isPanelOpen() {
      return root.classList.contains('is-open');
    }

    function openPanel() {
      // Show the current part's group.
      const cur = root.querySelector('.sg__link.is-cur');
      const group = cur?.closest('.sg__group')?.querySelector('.sg__tog');
      if (group) {
        setGroup(group, true);
        sync();
      }
      root.classList.add('is-open');
      mtoggle?.setAttribute('aria-expanded', 'true');
      if (scrim) {
        scrim.hidden = false;
      }
      document.documentElement.style.overflow = 'hidden';
      side.focus();
    }

    function closePanel(returnFocus = true) {
      if (!isPanelOpen()) {
        return;
      }
      root.classList.remove('is-open');
      mtoggle?.setAttribute('aria-expanded', 'false');
      if (scrim) {
        scrim.hidden = true;
      }
      document.documentElement.style.overflow = '';
      if (returnFocus) {
        mtoggle?.focus();
      }
    }

    // The part on screen: the last heading above the top of the window.
    let ticking = false;
    function spy() {
      ticking = false;
      const offset = (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--drupal-displace-offset-top')) || 0) + (wide.matches ? 24 : (mbar?.offsetHeight || 0) + 24);
      let current = null;
      targets.forEach(([link, target]) => {
        if (target.getBoundingClientRect().top - offset <= 0) {
          current = link;
        }
      });
      links.forEach((link) => {
        const on = link === current;
        link.classList.toggle('is-cur', on);
        if (on) {
          link.setAttribute('aria-current', 'location');
        }
        else {
          link.removeAttribute('aria-current');
        }
      });
      togs.forEach((tog) => tog.classList.toggle('is-on', !!current && !!subOf(tog)?.contains(current)));
      if (wide.matches) {
        // 1.1.0 (Mike, Dec. 11, 2026): the box floats in view once the page
        // scrolls past it, at the same place and width.
        const top = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--drupal-displace-offset-top')) || 0;
        const rect = root.getBoundingClientRect();
        const pinned = rect.top < top + 16;
        root.classList.toggle('is-pinned', pinned);
        root.style.setProperty('--sg-left', `${rect.left}px`);
        root.style.setProperty('--sg-width', `${rect.width}px`);
        // The part on screen: its group opens (the others close) and its
        // link stays in view inside the box.
        const group = current?.closest('.sg__group')?.querySelector('.sg__tog') || null;
        if (group !== autoGroup) {
          autoGroup = group;
          togs.forEach((tog) => setGroup(tog, tog === group));
          sync();
        }
        if (pinned && current) {
          const linkTop = current.offsetTop;
          if (linkTop < side.scrollTop || linkTop + current.offsetHeight > side.scrollTop + side.clientHeight) {
            side.scrollTop = Math.max(0, linkTop - side.clientHeight / 2);
          }
        }
      }
      else {
        root.classList.remove('is-pinned');
      }
      if (where) {
        where.textContent = current ? current.textContent.trim() : '';
      }
      if (!wide.matches) {
        const top = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--drupal-displace-offset-top')) || 0;
        root.classList.toggle('is-stuck', root.getBoundingClientRect().top < top);
      }
      else {
        root.classList.remove('is-stuck');
      }
    }
    function onScroll() {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(spy);
      }
    }

    togs.forEach((tog) => {
      tog.addEventListener('click', () => {
        const open = tog.getAttribute('aria-expanded') !== 'true';
        setGroup(tog, open);
        lastTog = tog;
        sync();
      });
    });

    links.forEach((link) => {
      link.addEventListener('click', () => {
        if (wide.matches) {
          closeGroups();
        }
        else {
          closePanel(false);
        }
      });
    });

    mtoggle?.addEventListener('click', () => (isPanelOpen() ? closePanel() : openPanel()));
    close?.addEventListener('click', () => closePanel());
    scrim?.addEventListener('click', () => closePanel());

    document.addEventListener('click', (event) => {
      if (wide.matches && anyOpen() && !side.contains(event.target)) {
        closeGroups();
      }
    });

    root.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        if (isPanelOpen()) {
          closePanel();
        }
        else if (anyOpen()) {
          closeGroups();
          (lastTog || togs[0])?.focus();
        }
        return;
      }
      // Keep focus inside the open panel.
      if (event.key === 'Tab' && isPanelOpen()) {
        const focusable = [...side.querySelectorAll('a[href], button')].filter((el) => el.offsetParent !== null);
        if (!focusable.length) {
          return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || document.activeElement === side)) {
          event.preventDefault();
          last.focus();
        }
        else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    });

    wide.addEventListener('change', () => {
      closePanel(false);
      measure();
      spy();
    });
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', () => {
      measure();
      onScroll();
    });

    // JavaScript is on: groups start closed and the box keeps its room.
    togs.forEach((tog) => setGroup(tog, false));
    root.classList.add('sg-js');
    measure();
    spy();
    // Fonts or a narrower column can change the closed height later.
    if ('ResizeObserver' in window) {
      new ResizeObserver(() => {
        if (!anyOpen()) {
          measure();
        }
      }).observe(side);
    }
  }

  Drupal.behaviors.meckStyleGuideContents = {
    attach(context) {
      once('meck-sg', '[data-meck-sg]', context).forEach(init);
    },
  };
})(Drupal, once);
