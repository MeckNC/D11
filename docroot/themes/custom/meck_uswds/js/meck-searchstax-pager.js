/**
 * @file
 * The SearchStax search page's pager, as on the Service Finder (1.0.120).
 *
 * Mike, Dec. 8, 2026: the search page's pager looks and works like the
 * Service Finder's: First, Back, page numbers, Next and Last as bordered
 * buttons (.meck-pager, meck-content.css), and on a phone one line with
 * arrows (‹ 1 … 4 5 6 … 10 ›).
 *
 * This sits beside the SearchStax search UI (mecknc-search*), it does not
 * change it: it reads the UI's own pager ("1 - 10 of 340"), hides it, and
 * prints ours. A page link is a real link to the UI's own address for that
 * page (searchstax[page]=N); a click moves the address there and tells the
 * UI with a popstate event, which the UI already listens to (Back and
 * Forward). If this script fails, the UI's own pager stays.
 */
(function (Drupal, once) {
  'use strict';

  const ROUTE = 'searchstax';
  const PAGE = `${ROUTE}[page]`;
  const PER_PAGE = `${ROUTE}[itemsPerPage]`;

  /**
   * Full pager: First, Back, current ±2 with page 1 and the last, Next, Last.
   * Same rules as meck_listing_filter's Pager::links() (one missing page is
   * shown as its number; more as a gap).
   */
  function fullLinks(page, pages) {
    const out = [
      { type: 'first', page: 1, label: Drupal.t('First'), disabled: page === 1 },
      { type: 'back', page: Math.max(1, page - 1), label: Drupal.t('Back'), disabled: page === 1 },
    ];
    numbers(page, pages, 2).forEach((link) => out.push(link));
    out.push({ type: 'next', page: Math.min(pages, page + 1), label: Drupal.t('Next'), disabled: page === pages });
    out.push({ type: 'last', page: pages, label: Drupal.t('Last'), disabled: page === pages });
    return out;
  }

  /**
   * Phone pager (Pager::compact()): arrows, current ±1, page 1 and the last.
   */
  function compactLinks(page, pages) {
    return [
      { type: 'back', page: Math.max(1, page - 1), label: Drupal.t('Back'), disabled: page === 1, arrow: '‹' },
      ...numbers(page, pages, 1),
      { type: 'next', page: Math.min(pages, page + 1), label: Drupal.t('Next'), disabled: page === pages, arrow: '›' },
    ];
  }

  function numbers(page, pages, around) {
    const set = new Set([1, pages]);
    for (let p = page - around; p <= page + around; p++) {
      if (p >= 1 && p <= pages) {
        set.add(p);
      }
    }
    const list = [...set].sort((a, b) => a - b);
    const out = [];
    let previous = null;
    list.forEach((p) => {
      if (previous !== null && p - previous > 1) {
        out.push(p - previous === 2
          ? { type: 'page', page: p - 1, label: String(p - 1) }
          : { type: 'gap' });
      }
      out.push({ type: 'page', page: p, label: String(p), current: p === page });
      previous = p;
    });
    return out;
  }

  function pageUrl(page) {
    const url = new URL(window.location.href);
    url.searchParams.set(PAGE, String(page));
    // The UI reads the search words from its own address parameter; before
    // its first address update the words are only in the search box.
    if (!url.searchParams.get(`${ROUTE}[query]`)) {
      const input = document.querySelector('#searchstax-input-container input');
      if (input && input.value.trim() !== '') {
        url.searchParams.set(`${ROUTE}[query]`, input.value.trim());
      }
    }
    return url.toString();
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) {
      node.className = className;
    }
    if (text !== undefined) {
      node.textContent = text;
    }
    return node;
  }

  function hidden(text) {
    return el('span', 'visually-hidden', text);
  }

  function item(link, variant) {
    const li = el('li', `meck-pager__item meck-pager__item--${link.type}`);
    if (link.type === 'gap') {
      const gap = el('span', 'meck-pager__gap', '…');
      gap.setAttribute('aria-hidden', 'true');
      li.append(gap);
      return li;
    }
    const label = [];
    if (variant === 'compact' && link.arrow) {
      const arrow = el('span', 'meck-pager__arrow', link.arrow);
      arrow.setAttribute('aria-hidden', 'true');
      label.push(arrow, hidden(link.label));
    }
    else if (link.type === 'page') {
      label.push(hidden(`${Drupal.t('Page')} `), document.createTextNode(link.label));
    }
    else {
      label.push(document.createTextNode(link.label));
    }
    let node;
    if (link.current) {
      node = el('span', 'meck-pager__link meck-pager__link--current');
      node.setAttribute('aria-current', 'page');
    }
    else if (link.disabled) {
      node = el('span', 'meck-pager__link meck-pager__link--disabled');
      node.setAttribute('aria-disabled', 'true');
    }
    else {
      node = el('a', 'meck-pager__link');
      node.href = pageUrl(link.page);
      node.dataset.meckPage = String(link.page);
      if (link.type === 'back') {
        node.rel = 'prev';
      }
      else if (link.type === 'next') {
        node.rel = 'next';
      }
    }
    node.append(...label);
    li.append(node);
    return li;
  }

  /**
   * Page and page count from the UI's own pager text, "11 - 20 of 340".
   */
  function state(container) {
    const details = container.querySelector('.searchstax-pagination-details');
    const match = details ? details.textContent.replace(/[\s,]+/g, ' ').match(/(\d+) - (\d+) of (\d+)/) : null;
    if (!match) {
      return null;
    }
    const [start, end, total] = match.slice(1).map(Number);
    const fromUrl = parseInt(new URL(window.location.href).searchParams.get(PER_PAGE) || '', 10);
    const isLast = !!container.querySelector('.searchstax-pagination-next.disabled');
    // A full page shows how many results a page holds; the last page may
    // be short, so it uses the address, or 10 (the UI's default).
    const perPage = !isLast ? end - start + 1 : (fromUrl > 0 ? fromUrl : Math.max(10, end - start + 1));
    if (perPage < 1 || total < 1) {
      return null;
    }
    const pages = Math.ceil(total / perPage);
    const page = Math.min(pages, Math.floor((start - 1) / perPage) + 1);
    return { page, pages };
  }

  function render(container, nav) {
    const current = state(container);
    if (!current || current.pages <= 1) {
      nav.hidden = true;
      container.classList.remove('meck-searchstax-pager--on');
      return;
    }
    const key = `${current.page}/${current.pages}`;
    // The UI may reset its container's classes when it redraws.
    container.classList.add('meck-searchstax-pager--on');
    if (nav.dataset.state === key && !nav.hidden) {
      return;
    }
    nav.dataset.state = key;
    nav.hidden = false;
    nav.replaceChildren(hidden(Drupal.t('Pages of results')));
    nav.firstChild.id = `${nav.id}-label`;
    [['full', fullLinks], ['compact', compactLinks]].forEach(([variant, build]) => {
      const ul = el('ul', `meck-pager__list meck-pager__list--${variant}`);
      build(current.page, current.pages).forEach((link) => ul.append(item(link, variant)));
      nav.append(ul);
    });
    container.classList.add('meck-searchstax-pager--on');
  }

  Drupal.behaviors.meckSearchstaxPager = {
    attach(context) {
      once('meck-searchstax-pager', '#searchstax-pagination-container', context).forEach((container) => {
        const nav = el('nav', 'meck-pager meck-searchstax-pager');
        nav.id = 'meck-searchstax-pager';
        nav.setAttribute('aria-labelledby', 'meck-searchstax-pager-label');
        nav.hidden = true;
        container.after(nav);

        let waiting = 0;
        const update = () => {
          window.cancelAnimationFrame(waiting);
          waiting = window.requestAnimationFrame(() => render(container, nav));
        };
        new MutationObserver(update).observe(container, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['class'] });
        update();

        nav.addEventListener('click', (event) => {
          const link = event.target.closest('a[data-meck-page]');
          if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
          }
          event.preventDefault();
          window.history.pushState(window.history.state, '', link.href);
          window.dispatchEvent(new PopStateEvent('popstate', { state: window.history.state }));
          // Take keyboard and screen reader users to the new results.
          const results = document.getElementById('searchstax-results-container');
          if (results) {
            results.setAttribute('tabindex', '-1');
            results.focus({ preventScroll: true });
            results.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
          }
        });
      });
    },
  };
})(Drupal, once);
