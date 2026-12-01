/**
 * @file
 * The one-page budget book (/budget, 1.2.0) and agency pages: the
 * meck_ordinance 1.1.6 Contents
 * pattern (1.1.6). Contents toggles (since 1.1.5 every list starts
 * collapsed; a list opens when the reader scrolls into its sections and
 * closes when they scroll out, and a list opened by hand stays open until
 * the reader moves into another list), the phone Contents bar (pinned to the
 * top of the screen, or under a site header or toolbar that is fixed or
 * sticky at that moment) whose button opens Contents as a panel over the
 * page, current-section highlight, and smooth in-page links that move focus
 * to the heading (no animation with prefers-reduced-motion). Without this
 * file every Contents list shows, in the page on phones.
 */
(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.mbbNav = {
    attach(context) {
      once('mbb-nav', '.mbb-wrap--nav', context).forEach((page) => {
        document.documentElement.classList.add('mbb-js');
        const side = page.querySelector('.mbb__side');
        if (!side) { return; }
        const togs = [...side.querySelectorAll('.mbb__tog')];
        const setOpen = (b, open) => {
          const ul = document.getElementById(b.getAttribute('aria-controls'));
          // Focus inside a list that closes goes to its toggle, not lost.
          if (!open && ul && !ul.hidden && ul.contains(document.activeElement)) { b.focus({ preventScroll: true }); }
          b.setAttribute('aria-expanded', open ? 'true' : 'false');
          if (ul) { ul.hidden = !open; }
        };
        // Nothing is expanded on load (the markup has every list open for
        // readers without JavaScript); the scroll spy below opens lists.
        togs.forEach((b) => {
          setOpen(b, false);
          b.addEventListener('click', () => setOpen(b, b.getAttribute('aria-expanded') !== 'true'));
        });
        // The toggles whose lists hold a link, innermost first.
        const togsFor = (a) => {
          const out = [];
          let ul = a.closest('ul[id]');
          while (ul && side.contains(ul)) {
            const t = side.querySelector('[aria-controls="' + ul.id + '"]');
            if (t) { out.push(t); }
            ul = ul.parentElement.closest('ul[id]');
          }
          return out;
        };

        const mq = window.matchMedia('(max-width: 900px)');
        const mbar = page.querySelector('.mbb__mbar');
        // Phone bar offset: the bottom of a fixed or sticky site header or
        // the admin toolbar on screen right now, else 0. 1.1.6: the
        // candidates are collected once, but their position is checked on
        // every measure. The meck theme's header is static at the top of the
        // page and turns position: fixed (class "sticky") once the reader
        // scrolls; 1.1.5 kept only elements that were fixed or sticky at
        // load, so it never saw that header and the bar stuck at the top of
        // the screen, under it.
        if (mbar) {
          const sel = 'header, [role="banner"], .usa-header, .region-header, #meckco-header, .meckco-header, .usa-site-alert, #toolbar-bar, .toolbar-tray-horizontal, #gin-toolbar-bar, .gin-secondary-toolbar, body > *, body > * > *, body > * > * > *';
          let cands = null;
          let pinned = 0;
          const measure = () => {
            if (!cands) {
              cands = [...new Set(document.querySelectorAll(sel))].filter((el) => !el.closest('.mbb') && !el.contains(page) && !el.matches('script, style, link, noscript, template'));
            }
            let bottom = 0;
            const w = window.innerWidth;
            cands.forEach((el) => {
              const cs = getComputedStyle(el);
              if (!['fixed', 'sticky'].includes(cs.position) || cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) === 0) { return; }
              const r = el.getBoundingClientRect();
              if (r.height < 1 || r.height > window.innerHeight * 0.4 || r.width < w * 0.6 || r.top > 1 || r.bottom <= 0) { return; }
              bottom = Math.max(bottom, r.bottom);
            });
            // 1.2.1: the space in-page jump targets keep clear (--mbb-hdr),
            // at every width. The mecknc.gov header is static at the top of
            // the page and pins (fixed, 74px on phones) once the reader
            // scrolls, so a jump from the top would otherwise measure 0 and
            // land headings and their focus outline under it. Count that
            // header while it is still static at the top, and keep the
            // tallest pinned header seen.
            const hd = document.querySelector('.meckco-header, #meckco-header');
            let hdr = bottom;
            if (hd && !hd.closest('.mbb')) {
              const r = hd.getBoundingClientRect();
              if (getComputedStyle(hd).display !== 'none' && r.height < window.innerHeight * 0.4) {
                if (['fixed', 'sticky'].includes(getComputedStyle(hd).position) && r.top <= 1) { pinned = Math.max(pinned, r.bottom); }
                hdr = Math.max(hdr, pinned, r.height);
              }
            }
            page.style.setProperty('--mbb-hdr', Math.round(hdr) + 'px');
            if (!mq.matches) { return; }
            if (document.getElementById('toolbar-administration')) {
              bottom = Math.max(bottom, parseFloat(getComputedStyle(document.body).getPropertyValue('--drupal-displace-offset-top')) || parseFloat(document.body.style.paddingTop) || 0);
            }
            page.style.setProperty('--mbb-top', Math.round(bottom) + 'px');
            page.style.setProperty('--mbb-mbar', Math.round(mbar.offsetHeight) + 'px');
          };
          let mt = false;
          const onScroll = () => { if (!mt) { mt = true; requestAnimationFrame(() => { mt = false; measure(); }); } };
          window.addEventListener('scroll', onScroll, { passive: true });
          window.addEventListener('resize', () => { cands = null; pinned = 0; onScroll(); });
          document.addEventListener('drupalViewportOffsetChange', () => { cands = null; onScroll(); });
          measure();
        }

        // Phone Contents button: opens the list as a panel over the page,
        // right where the reader is, over a dimmed backdrop.
        const mb = page.querySelector('.mbb__mtoggle');
        const closeBtn = side.querySelector('.mbb__close');
        const scrim = document.createElement('div');
        scrim.className = 'mbb__scrim';
        scrim.setAttribute('aria-hidden', 'true');
        side.after(scrim);
        const isOpen = () => side.classList.contains('is-open');
        const focusables = () => [...side.querySelectorAll('a[href], button')].filter((x) => x.offsetParent !== null && !x.closest('[hidden]'));
        const onKey = (e) => {
          if (!isOpen()) { return; }
          if (e.key === 'Escape') { e.preventDefault(); closePanel(true); return; }
          if (e.key === 'Tab') {
            const f = focusables();
            if (!f.length) { return; }
            const first = f[0];
            const last = f[f.length - 1];
            if (e.shiftKey && (document.activeElement === first || !side.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && (document.activeElement === last || !side.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
          }
        };
        function closePanel(returnFocus) {
          if (!isOpen()) { return; }
          side.classList.remove('is-open');
          scrim.classList.remove('is-open');
          side.removeAttribute('role');
          side.removeAttribute('aria-modal');
          document.body.classList.remove('mbb-lock');
          lifted.forEach(([el, z]) => { el.style.zIndex = z; });
          lifted = [];
          if (mb) { mb.setAttribute('aria-expanded', 'false'); }
          document.removeEventListener('keydown', onKey);
          if (returnFocus && mb) { mb.focus(); }
        }
        // A theme wrapper with its own z-index (Olivero's
        // .layout-main-wrapper) would keep the panel and backdrop under the
        // site header. Lift such wrappers while the panel is open.
        let lifted = [];
        function openPanel() {
          side.classList.add('is-open');
          scrim.classList.add('is-open');
          for (let el = side.parentElement; el && el !== document.body; el = el.parentElement) {
            const cs = getComputedStyle(el);
            if (cs.position !== 'static' && cs.zIndex !== 'auto') { lifted.push([el, el.style.zIndex]); el.style.zIndex = '1000'; }
          }
          document.body.classList.add('mbb-lock');
          mb.setAttribute('aria-expanded', 'true');
          document.addEventListener('keydown', onKey);
          // The current section, else the page link, else the marked
          // toggle that holds it (its list may be collapsed).
          const on = [side.querySelector('a.is-on'), side.querySelector('a[aria-current="page"]'), ...[...side.querySelectorAll('.mbb__tog.is-cur')].reverse()].find((x) => x && x.offsetParent !== null && !x.closest('[hidden]'));
          side.scrollTop = 0;
          if (on) {
            const top = on.getBoundingClientRect().top - side.getBoundingClientRect().top + side.scrollTop;
            side.scrollTop = Math.max(0, top - side.clientHeight / 3);
          }
          (closeBtn && closeBtn.offsetParent !== null ? closeBtn : side.querySelector('a, button')).focus({ preventScroll: true });
        }
        if (mb) {
          mb.addEventListener('click', () => (isOpen() ? closePanel(true) : openPanel()));
          if (closeBtn) { closeBtn.addEventListener('click', () => closePanel(true)); }
          scrim.addEventListener('click', () => closePanel(true));
          side.addEventListener('click', (e) => { if (e.target.closest('a') && isOpen()) { closePanel(false); } });
          const onMq = () => { if (!mq.matches) { closePanel(false); } };
          if (mq.addEventListener) { mq.addEventListener('change', onMq); }
          window.addEventListener('beforeprint', () => closePanel(false));
        }

        // Current section in Contents.
        const links = [...side.querySelectorAll('a[href^="#"]')];
        const where = page.querySelector('.mbb__where');
        const byId = new Map(links.map((a) => [a.getAttribute('href').slice(1), a]));
        const secs = [...page.querySelectorAll('.mbb__main section[id]')].filter((s) => byId.has(s.id));
        let curId = null;
        let spyOff = false;
        // Nothing is marked (and no list open) until the first listed
        // section is reached, or after the reader scrolls past the last one;
        // the phone bar then shows the page name.
        const where0 = where ? where.textContent : '';
        let curKey = '';
        const setCur = (id) => {
          if (id === curId) { return; }
          curId = id;
          // Open only the lists that hold the current section (like
          // meck_ordinance, a list opened by hand stays open until the
          // current list changes).
          const want = id && byId.get(id) ? togsFor(byId.get(id)) : [];
          const key = want.map((t) => t.getAttribute('aria-controls')).join(' ');
          if (key !== curKey) {
            curKey = key;
            // The marked toggle (.is-cur, as in meck_ordinance): the lists
            // that hold the reader's place, else those that hold the page.
            togs.forEach((t) => { setOpen(t, want.includes(t)); t.classList.toggle('is-cur', want.length ? want.includes(t) : t.classList.contains('is-page')); });
          }
          links.forEach((a) => {
            const on = a.getAttribute('href') === '#' + id;
            a.classList.toggle('is-on', on);
            if (on) {
              a.setAttribute('aria-current', 'location');
              if (side.scrollHeight > side.clientHeight && getComputedStyle(side).position === 'sticky') {
                const top = a.offsetTop;
                if (top < side.scrollTop || top + a.offsetHeight > side.scrollTop + side.clientHeight) {
                  side.scrollTop = Math.max(0, top - side.clientHeight / 3);
                }
              }
              if (where) { where.textContent = a.textContent; }
            }
            else { a.removeAttribute('aria-current'); }
          });
          if (id === null && where) { where.textContent = where0; }
        };
        const spy = () => {
          if (spyOff || !secs.length) { return; }
          const off = (parseFloat(getComputedStyle(secs[0]).scrollMarginTop) || 140) + 8;
          let cur = null;
          let end = -Infinity;
          for (const s of secs) {
            const r = s.getBoundingClientRect();
            end = Math.max(end, r.bottom);
            if (r.top < off) { cur = s; }
          }
          // Scrolled out past the last section: close again.
          if (end < off) { cur = null; }
          setCur(cur ? cur.id : null);
        };
        if (secs.length) {
          let ticking = false;
          window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(() => { ticking = false; spy(); }); } }, { passive: true });
          spy();
        }

        // Smooth in-page links.
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
        let resume;
        const resumeSpy = () => { clearTimeout(resume); spyOff = false; spy(); };
        page.addEventListener('click', (e) => {
          const a = e.target.closest('a[href^="#"]');
          if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
          let id;
          try { id = decodeURIComponent(a.getAttribute('href').slice(1)); } catch (err) { return; }
          const el = id && document.getElementById(id);
          if (!el || !page.contains(el)) { return; }
          e.preventDefault();
          const smooth = !reduce.matches;
          if (smooth) {
            spyOff = true;
            clearTimeout(resume);
            window.addEventListener('scrollend', resumeSpy, { once: true });
            resume = setTimeout(resumeSpy, 1200);
          }
          // Back to top (1.2.1) goes to the very top of the page, above the
          // site header, as on meck_ordinance pages; every other link
          // lands its target below the header and the phone Contents bar.
          if (id === 'mbb-top') { window.scrollTo({ top: 0, behavior: smooth ? 'smooth' : 'auto' }); }
          else { el.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'start' }); }
          if (location.hash !== '#' + id) { history.pushState(null, '', '#' + id); }
          // Back to top (1.2.0, as on meck_ordinance pages) focuses the H1,
          // without scrolling (1.2.1: the page stays at the top).
          // 1.10.0: on the public routes the H1 is in the title band, just
          // above the wrap.
          const h = (id === 'mbb-top' && (page.querySelector('.mbb-title') || document.querySelector('.mbb-band .mbb-title')))
            || (el.matches('h1, h2, h3, h4, h5, h6') ? el : el.querySelector('h1, h2, h3, h4, h5, h6')) || el;
          if (!h.hasAttribute('tabindex')) { h.setAttribute('tabindex', '-1'); }
          h.focus({ preventScroll: true });
          setCur(id);
          if (!smooth) { resumeSpy(); }
        });
      });
    },
  };
})(Drupal, once);
