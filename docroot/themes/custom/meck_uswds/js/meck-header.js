/**
 * @file
 * Meck header: navy bar, phone accordions, search panel, department mega,
 * phone menu, and sticky bar.
 *
 * Rebuilt from the old meck theme header.js (meckHeader sticky,
 * nestedStickyHover, meckMergeMobileMenus) and the approved child-mega and
 * phone-menu script in /workspace/mockups/new-theme-header/child.html.
 * Replaces the missing header-megamenu.js; no USWDS 2 navigation import.
 *
 * - Header chrome switches at 1024px (locked Q3).
 * - Every toggle is a real <button> with aria-expanded / aria-controls.
 * - Escape closes the open mega, search, or phone menu and returns
 *   focus to the button that opened it.
 * - Under 1024px the department links and primary navigation move into the
 *   phone menu, and move back at 1024px and up.
 * - Works on WWW-rendered markup and on meck_regions remote markup (the
 *   pushed HTML is in the DOM before behaviors attach).
 */
((Drupal, once) => {
  const DESKTOP = '(min-width: 1024px)';
  const FILTER_PARENT = '[data-meck-nav-toggle], [data-meck-dept-parent], [data-meck-dept-bar]';

  /**
   * Sets a toggle button and its controlled panel open or closed.
   */
  function setOpen(button, open) {
    if (!button) {
      return;
    }
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    const panel = document.getElementById(button.getAttribute('aria-controls'));
    if (panel) {
      panel.hidden = !open;
    }
  }

  function isOpen(button) {
    return !!button && button.getAttribute('aria-expanded') === 'true';
  }

  function initHeader(header) {
    const body = document.body;
    const mq = window.matchMedia(DESKTOP);
    const official = header.querySelector('[data-meck-official]');
    const navbar = header.querySelector('[data-meck-navbar]');

    const searchToggle = header.querySelector('[data-meck-search-toggle]');
    const searchPanel = header.querySelector('[data-meck-search-panel]');
    const searchLabel = header.querySelector('[data-meck-search-label]');

    const menuToggle = header.querySelector('[data-meck-menu-toggle]');
    const mobileMenu = header.querySelector('[data-meck-mobile-menu]');
    const filter = mobileMenu?.querySelector('[data-meck-menu-filter]');
    const filterInput = filter?.querySelector('input');
    const filterCount = filter?.querySelector('[data-meck-menu-filter-count]');
    const filterEmpty = filter?.querySelector('[data-meck-menu-filter-empty]');
    const filterParents = new Map();

    const navHome = header.querySelector('[data-meck-nav-home]');
    const baseNav = navHome?.querySelector('.usa-nav__primary');
    const phoneNav = navHome?.querySelector('[data-meck-nav-phone]') || baseNav;
    const navSlot = header.querySelector('[data-meck-nav-slot]');

    const deptToggle = header.querySelector('[data-meck-dept-toggle]');
    const deptMega = header.querySelector('[data-meck-dept-mega]');
    const deptHome = header.querySelector('[data-meck-dept]');
    const megaSlot = header.querySelector('[data-meck-mega-slot]');
    const deptPhoneSlot = header.querySelector('[data-meck-dept-slot="phone"]');
    const deptBar = deptMega ? deptMega.querySelector('[data-meck-dept-bar]') : null;
    const deptParents = deptMega
      ? Array.from(deptMega.querySelectorAll('[data-meck-dept-parent]'))
      : [];

    // 1.0.163 (Mike, Dec. 15, 2026): on desktop no branch is open until the
    // visitor clicks one, like the main menu.
    // 1.0.166: one branch can be open on each level (one column a level).
    const desktopParents = new Set();
    const phoneParents = new Set(deptParents.filter(isOpen));

    // Remote menus can arrive with the base theme's accordion markup.
    const basePanels = [];
    baseNav?.querySelectorAll(':scope > li > button.usa-nav__link[aria-controls]').forEach((toggle) => {
      const panel = document.getElementById(toggle.getAttribute('aria-controls'));
      if (panel?.parentElement === toggle.parentElement) {
        basePanels.push({ panel, item: panel.parentElement });
        // Let one behavior own the expanded state and panel visibility.
        toggle.classList.remove('usa-accordion__button');
        toggle.setAttribute('data-meck-nav-toggle', '');
      }
    });
    const navToggles = Array.from(header.querySelectorAll('[data-meck-nav-toggle]'));
    const countyMegas = Array.from(header.querySelectorAll('[data-meck-county-mega]'));
    countyMegas.forEach((panel) => megaSlot.appendChild(panel));
    // Use locally attached icons even when WWW pushed the menu HTML.
    const chevrons = header.querySelector('[data-meck-header-chevrons]');
    if (chevrons) {
      navToggles.forEach((toggle) => {
        const icon = toggle.querySelector('.meck-nav__chevron');
        if (icon) {
          icon.replaceWith(chevrons.content.cloneNode(true));
        }
        else if (baseNav?.contains(toggle)) {
          toggle.appendChild(chevrons.content.cloneNode(true));
        }
      });
    }
    const desktop = () => mq.matches;

    /* ---------- Sticky bar (old meckHeader behavior) ---------- */

    function measure() {
      const root = document.documentElement;
      root.style.setProperty('--meck-official-h', `${official ? official.offsetHeight : 0}px`);
      root.style.setProperty('--meck-navbar-h', `${navbar ? navbar.offsetHeight : 0}px`);
    }

    /* ---------- Search ---------- */

    function closeSearch() {
      if (!isOpen(searchToggle)) {
        return;
      }
      setOpen(searchToggle, false);
      if (searchLabel) {
        searchLabel.textContent = Drupal.t('Open search');
      }
    }

    function openSearch() {
      closeMenu();
      closeMega();
      closeNav();
      setOpen(searchToggle, true);
      if (searchLabel) {
        searchLabel.textContent = Drupal.t('Close search');
      }
      const input = searchPanel ? searchPanel.querySelector('input[type="search"]') : null;
      if (input) {
        input.focus();
      }
    }

    /* ---------- Phone menu ---------- */

    function closeMenu() {
      if (!isOpen(menuToggle)) {
        return;
      }
      if (filterInput?.value) {
        clearFilter();
      }
      setOpen(menuToggle, false);
      body.classList.remove('meck-menu-open');
      closeNav();
    }

    function openMenu() {
      closeSearch();
      closeMega();
      setOpen(menuToggle, true);
      body.classList.add('meck-menu-open');
      if (filterInput) {
        updateFilter();
      }
    }

    /* ---------- Phone menu filter ---------- */

    function filterQuery() {
      return filterInput?.value.replace(/\s+/g, ' ').trim().toLowerCase() || '';
    }

    function setFilterParent(toggle, open) {
      if (toggle.matches('[data-meck-dept-parent]')) {
        setParent(toggle, open);
      }
      else {
        setOpen(toggle, open);
      }
    }

    function updateFilter() {
      const query = filterQuery();
      // Promo cards are desktop-only.
      const links = Array.from(mobileMenu.querySelectorAll('a[href]'))
        .filter((link) => !link.closest('.meck-promo'));
      const matches = query ? links.filter((link) => {
        const label = link.cloneNode(true);
        label.querySelectorAll('.visually-hidden, [aria-hidden="true"]').forEach((node) => node.remove());
        return label.textContent.replace(/\s+/g, ' ').trim().toLowerCase().includes(query);
      }) : links;
      const visible = new Set();

      if (query) {
        matches.forEach((link) => {
          for (let element = link; element !== mobileMenu; element = element.parentElement) {
            visible.add(element);
            // Keep a nested list's parent link as context for its matches.
            if (element.matches('li')) {
              const parentLink = element.querySelector(':scope > a[href]');
              if (parentLink) {
                visible.add(parentLink);
              }
            }
          }
        });
        mobileMenu.querySelectorAll(FILTER_PARENT).forEach((toggle) => {
          const panel = document.getElementById(toggle.getAttribute('aria-controls'));
          if (panel && mobileMenu.contains(panel)) {
            if (!filterParents.has(toggle)) {
              filterParents.set(toggle, isOpen(toggle));
            }
            const hasMatch = visible.has(panel);
            setFilterParent(toggle, hasMatch);
            if (hasMatch) {
              visible.add(toggle);
            }
          }
        });
      }
      else {
        filterParents.forEach((open, toggle) => setFilterParent(toggle, open));
        filterParents.clear();
      }

      mobileMenu.querySelectorAll(
        `a[href], li, .meck-nav__toggle, ${FILTER_PARENT}`,
      ).forEach((element) => {
        element.toggleAttribute('data-meck-filtered-out', Boolean(query) && !visible.has(element));
      });

      const announcement = matches.length === 0
        ? Drupal.t('No links match')
        : Drupal.formatPlural(matches.length, '1 link matches', '@count links match');
      if (filterCount.textContent !== announcement) {
        filterCount.textContent = announcement;
      }
      filterEmpty.hidden = !query || matches.length > 0;
    }

    function clearFilter() {
      filterInput.value = '';
      updateFilter();
    }

    /* ---------- Phone accordions ---------- */

    function closeNav() {
      navToggles.forEach((toggle) => {
        if (isOpen(toggle)) {
          setOpen(toggle, false);
        }
      });
      if (!isOpen(deptToggle)) {
        body.classList.remove('meck-mega-open');
      }
    }

    /* ---------- Department mega (old nestedStickyHover + child mockup) ---------- */

    function fitMegaGrid(panel) {
      const grid = panel?.querySelector('[data-meck-dept-grid]');
      if (!grid) {
        return;
      }
      grid.style.minHeight = '';
      grid.style.removeProperty('--meck-dept-column-h');
      if (!desktop() || panel.hidden) {
        return;
      }
      // Every open column is as tall as the tallest one.
      let height = 0;
      grid.querySelectorAll('[data-meck-dept-parent][aria-expanded="true"]').forEach((parent) => {
        const branch = document.getElementById(parent.getAttribute('aria-controls'));
        height = Math.max(height, branch.offsetHeight);
      });
      if (height) {
        grid.style.minHeight = `${height}px`;
        grid.style.setProperty('--meck-dept-column-h', `${grid.offsetHeight}px`);
      }
    }

    function setParent(parent, open) {
      setOpen(parent, open);
      parent.classList.toggle('is-current', open);
    }

    /**
     * The buttons whose branch holds an element (the levels above it).
     */
    function ancestorsOf(parent, parents) {
      return parents.filter((other) => other !== parent &&
        document.getElementById(other.getAttribute('aria-controls'))?.contains(parent));
    }

    function activateParent(parent, parents, panel) {
      if (desktop() && !panel.hidden) {
        // A second click on the open branch closes it. The levels above stay
        // open; everything else closes.
        const open = !isOpen(parent);
        const above = ancestorsOf(parent, parents);
        parents.forEach((other) => {
          if (!above.includes(other)) {
            setParent(other, open && other === parent);
          }
        });
        if (panel === deptMega) {
          desktopParents.clear();
          parents.filter(isOpen).forEach((other) => desktopParents.add(other));
        }
        fitMegaGrid(panel);
      }
    }

    /**
     * Closes every branch of a mega panel (desktop), so it opens collapsed.
     */
    function collapseBranches(panel) {
      if (!panel) {
        return;
      }
      panel.querySelectorAll('[data-meck-dept-parent]').forEach((parent) => setParent(parent, false));
      if (panel === deptMega) {
        desktopParents.clear();
      }
    }

    function closeMega() {
      if (!deptToggle || !isOpen(deptToggle) || !desktop()) {
        return;
      }
      setOpen(deptToggle, false);
      body.classList.remove('meck-mega-open');
    }

    function openMega() {
      closeSearch();
      closeMenu();
      closeNav();
      collapseBranches(deptMega);
      setOpen(deptToggle, true);
      body.classList.add('meck-mega-open');
      fitMegaGrid(deptMega);
    }

    /* ---------- Layout switch at 1024px (old meckMergeMobileMenus) ---------- */

    function applyPhone() {
      closeNav();
      basePanels.forEach(({ panel, item }) => item.appendChild(panel));
      if (deptToggle && isOpen(deptToggle)) {
        setOpen(deptToggle, false);
        body.classList.remove('meck-mega-open');
      }
      if (phoneNav && navSlot) {
        navSlot.appendChild(phoneNav);
      }
      if (deptMega && deptPhoneSlot) {
        deptPhoneSlot.appendChild(deptMega);
        deptMega.hidden = false;
        deptParents.forEach((parent) => setParent(parent, phoneParents.has(parent)));
      }
      fitMegaGrid(deptMega);
    }

    function applyDesktop() {
      closeMenu();
      closeNav();
      basePanels.forEach(({ panel }) => megaSlot.appendChild(panel));
      if (phoneNav && navHome) {
        navHome.appendChild(phoneNav);
      }
      if (deptMega) {
        (megaSlot || deptHome).appendChild(deptMega);
        deptMega.hidden = !isOpen(deptToggle);
      }
      if (deptBar) {
        setOpen(deptBar, true);
      }
      deptParents.forEach((parent) => setParent(parent, desktopParents.has(parent)));
      countyMegas.forEach(collapseBranches);
      fitMegaGrid(deptMega);
    }

    function applyLayout() {
      if (desktop()) {
        applyDesktop();
      }
      else {
        applyPhone();
      }
      measure();
    }

    /* ---------- Wiring ---------- */

    if (searchToggle) {
      searchToggle.addEventListener('click', () => {
        if (isOpen(searchToggle)) {
          closeSearch();
        }
        else {
          openSearch();
        }
      });
    }

    if (menuToggle) {
      menuToggle.addEventListener('click', () => {
        if (isOpen(menuToggle)) {
          closeMenu();
        }
        else {
          openMenu();
        }
      });
    }

    if (deptToggle) {
      deptToggle.addEventListener('click', () => {
        if (!desktop()) {
          return;
        }
        if (isOpen(deptToggle)) {
          closeMega();
        }
        else {
          openMega();
        }
      });
    }

    if (deptBar) {
      deptBar.addEventListener('click', () => setOpen(deptBar, !isOpen(deptBar)));
    }

    /**
     * Scrolls so an element is back at the screen position it had before
     * sections above it closed (and never above the top of the screen).
     */
    function keepInView(element, before) {
      const shift = element.getBoundingClientRect().top - before;
      if (Math.abs(shift) < 1) {
        return;
      }
      let scroller = element.parentElement;
      while (scroller && scroller !== document.body) {
        const style = window.getComputedStyle(scroller);
        if (/(auto|scroll)/.test(style.overflowY) && scroller.scrollHeight > scroller.clientHeight) {
          break;
        }
        scroller = scroller.parentElement;
      }
      if (!scroller || scroller === document.body) {
        window.scrollBy({ top: shift, behavior: 'instant' });
      }
      else {
        scroller.scrollTop += shift;
      }
      const top = element.getBoundingClientRect().top;
      if (top < 0) {
        element.scrollIntoView({ block: 'start', behavior: 'instant' });
      }
    }

    function wireBranches(panel, parents) {
      parents.forEach((parent) => {
        parent.addEventListener('click', () => {
          if (desktop()) {
            activateParent(parent, parents, panel);
          }
          else {
            const open = !isOpen(parent);
            // 1.0.108 (Mike, Dec. 8, 2026): one section open at a time on
            // phones. Closing the others updates each button's
            // aria-expanded; the tapped one stays where it was on screen.
            const before = parent.getBoundingClientRect().top;
            if (open && !filterQuery()) {
              const above = ancestorsOf(parent, parents);
              parents.forEach((other) => {
                if (other !== parent && !above.includes(other) && isOpen(other)) {
                  setParent(other, false);
                  phoneParents.delete(other);
                }
              });
            }
            setParent(parent, open);
            keepInView(parent, before);
            if (filterQuery()) {
              return;
            }
            if (open) {
              phoneParents.add(parent);
            }
            else {
              phoneParents.delete(parent);
            }
          }
        });
        // 1.0.163: no hover. Branches open and close on click (Enter or
        // Space) only, so moving the pointer never changes the menu.
      });
    }

    wireBranches(deptMega, deptParents);
    countyMegas.forEach((panel) => {
      wireBranches(panel, Array.from(panel.querySelectorAll('[data-meck-dept-parent]')));
    });

    header.addEventListener('click', (event) => {
      const toggle = event.target.closest('[data-meck-nav-toggle]');
      if (toggle && header.contains(toggle)) {
        const open = !isOpen(toggle);
        if (filterQuery() && mobileMenu.contains(toggle)) {
          setOpen(toggle, open);
          return;
        }
        closeNav();
        if (open) {
          if (desktop()) {
            closeSearch();
            closeMega();
          }
          if (desktop()) {
            collapseBranches(document.getElementById(toggle.getAttribute('aria-controls')));
          }
          setOpen(toggle, true);
          if (desktop()) {
            body.classList.add('meck-mega-open');
            fitMegaGrid(document.getElementById(toggle.getAttribute('aria-controls')));
          }
        }
      }
    });

    if (filterInput) {
      filterInput.addEventListener('input', updateFilter);
      filter.querySelector('[data-meck-menu-filter-clear]').addEventListener('click', () => {
        clearFilter();
        filterInput.focus();
      });
      mobileMenu.addEventListener('keydown', (event) => {
        if ((event.key === 'Escape' || event.key === 'Esc') && filterInput.value) {
          event.preventDefault();
          filterInput.focus();
          clearFilter();
        }
      });
    }

    // Desktop: clicking or focusing outside the header closes open panels.
    document.addEventListener('click', (event) => {
      if (desktop() && !header.contains(event.target)) {
        closeSearch();
        closeMega();
        closeNav();
      }
    });

    // Desktop: focus leaving the header closes open panels.
    header.addEventListener('focusout', (event) => {
      if (desktop() && event.relatedTarget && !header.contains(event.relatedTarget)) {
        closeSearch();
        closeMega();
        closeNav();
      }
    });

    // Follow the search disclosure's logical tab order while the panel is open.
    header.addEventListener('keydown', (event) => {
      if (event.key !== 'Tab' || event.defaultPrevented || !desktop()) {
        return;
      }
      const toggle = isOpen(deptToggle) ? deptToggle : navToggles.find(isOpen);
      if (!toggle) {
        return;
      }
      const panel = document.getElementById(toggle.getAttribute('aria-controls'));
      const controls = Array.from(panel.querySelectorAll('a[href], button:not([disabled])'))
        .filter((control) => control.tabIndex >= 0 && control.getClientRects().length);
      const first = controls[0];
      if (event.target === toggle && !event.shiftKey && first) {
        event.preventDefault();
        first.focus();
      }
      else if (event.target === first && event.shiftKey) {
        event.preventDefault();
        toggle.focus();
      }
      else if (event.target === controls[controls.length - 1] && !event.shiftKey) {
        const next = Array.from(navbar.querySelectorAll('a[href], button:not([disabled])'))
          .find((control) => control.getClientRects().length &&
            (toggle.compareDocumentPosition(control) & Node.DOCUMENT_POSITION_FOLLOWING));
        if (next) {
          event.preventDefault();
          next.focus();
          closeMega();
          closeNav();
        }
      }
    });

    // Escape closes the innermost open layer and returns focus to its
    // button. The search combobox handles its own Escape first
    // (defaultPrevented) so a list close does not also close the panel.
    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape' && event.key !== 'Esc') {
        return;
      }
      if (event.defaultPrevented) {
        return;
      }
      if (deptToggle && isOpen(deptToggle) && desktop()) {
        event.preventDefault();
        closeMega();
        deptToggle.focus();
        return;
      }
      if (isOpen(searchToggle)) {
        closeSearch();
        searchToggle.focus();
        return;
      }
      const openNav = navToggles.find(isOpen);
      if (openNav && desktop()) {
        event.preventDefault();
        closeNav();
        openNav.focus();
        return;
      }
      if (isOpen(menuToggle)) {
        event.preventDefault();
        closeMenu();
        menuToggle.focus();
      }
    });

    mq.addEventListener('change', applyLayout);
    window.addEventListener('resize', () => {
      measure();
      fitMegaGrid(deptMega);
      countyMegas.forEach((panel) => fitMegaGrid(panel));
    });
    document.addEventListener('meck:header-resize', measure);
    if ('ResizeObserver' in window && official) {
      new ResizeObserver(measure).observe(official);
    }

    applyLayout();
    header.classList.add('meck-header--ready');
  }

  Drupal.behaviors.meckHeader = {
    attach(context) {
      once('meck-header', '[data-meck-header]', context).forEach(initHeader);
    },
  };

  /* ---------- External site links in the menus ---------- */

  // Drupal extlink can place its icon before or after the link as a sibling,
  // which shows it on its own line in the stacked phone menu.
  const EXT_ICON = 'svg.ext, span.ext, span.fa-ext';
  const EXT_SCOPE = '.usa-nav__submenu, .meck-nav__panel, .meck-dept-mega';

  /**
   * Returns the link that an extlink icon belongs to.
   */
  function iconLink(icon) {
    const inside = icon.closest('a');
    if (inside) {
      return inside;
    }
    const placement = icon.getAttribute('data-extlink-placement')
      || icon.querySelector('[data-extlink-placement]')?.getAttribute('data-extlink-placement');
    const sibling = placement === 'after' ? icon.previousElementSibling : icon.nextElementSibling;
    return sibling?.matches('a[href]') ? sibling : null;
  }

  /**
   * Wraps the last word of the link text with the icon so they never split.
   */
  function keepWithLastWord(link, icon) {
    const walker = document.createTreeWalker(link, NodeFilter.SHOW_TEXT);
    let last = null;
    while (walker.nextNode()) {
      if (walker.currentNode.textContent.trim() && !walker.currentNode.parentElement.closest('.visually-hidden')) {
        last = walker.currentNode;
      }
    }
    const text = last ? last.textContent.replace(/\s+$/, '') : '';
    const word = text.match(/\S+$/);
    if (!word) {
      link.appendChild(icon);
      return;
    }
    const nobreak = document.createElement('span');
    nobreak.className = 'meck-ext-nobreak';
    nobreak.textContent = word[0];
    last.textContent = text.slice(0, text.length - word[0].length);
    last.after(nobreak);
    nobreak.appendChild(icon);
  }

  /**
   * Moves each external icon to the end of its link, hides it from assistive
   * technology and adds visually hidden text inside the link once.
   */
  function normalizeExternal(header) {
    header.querySelectorAll(EXT_ICON).forEach((icon) => {
      const link = iconLink(icon);
      if (!link || !link.closest(EXT_SCOPE) || !header.contains(link)) {
        return;
      }
      // Normalize the icon itself: decorative only.
      icon.setAttribute('aria-hidden', 'true');
      icon.removeAttribute('role');
      icon.removeAttribute('aria-label');
      icon.setAttribute('focusable', 'false');
      icon.querySelector('title')?.remove();
      icon.classList.add('meck-ext-icon');
      if (!icon.parentElement.classList.contains('meck-ext-nobreak')) {
        keepWithLastWord(link, icon);
      }
      once('meck-ext', link).forEach((item) => {
        const label = document.createElement('span');
        label.className = 'visually-hidden';
        label.textContent = ` ${Drupal.t('(opens external site)')}`;
        item.appendChild(label);
      });
    });
  }

  Drupal.behaviors.meckHeaderExternal = {
    attach(context) {
      const headers = context.matches?.('[data-meck-header]')
        ? [context]
        : Array.from((context.querySelectorAll ? context : document).querySelectorAll('[data-meck-header]'));
      const fallback = context.closest?.('[data-meck-header]');
      if (!headers.length && fallback) {
        headers.push(fallback);
      }
      headers.forEach((header) => {
        normalizeExternal(header);
        // extlink may attach after this behavior; run again once it has.
        window.setTimeout(() => normalizeExternal(header), 0);
      });
    },
  };
})(Drupal, once);
