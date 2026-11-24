(function (Drupal, once) {
  'use strict';

  const root = document.documentElement;
  const selector = '[data-meck-page-tasks]';
  const id = 'meck-page-tasks';
  const cleanups = new WeakMap();
  const fixedControls = [
    '.meck-tool--a11y',
    '.admin-toolbar__footer',
    '#toolbar-item-announcement',
    '.toolbar-icon-announcement',
    '.toolbar-icon-help',
    '.js-tour-start-toolbar',
    '.tour-button',
  ].join(', ');
  let menuNumber = 0;

  function measure() {
    const bars = document.querySelectorAll(`${selector}[data-once~="${id}"]`);
    root.classList.toggle('meck-has-page-tasks', bars.length > 0);

    let height = 0;
    bars.forEach((bar) => {
      const barHeight = Math.ceil(bar.getBoundingClientRect().height);
      bar.setAttribute('data-offset-bottom', barHeight);
      height = Math.max(height, barHeight);
    });

    const previousHeight = parseFloat(root.style.getPropertyValue('--meck-page-tasks-height')) || 0;
    root.style.setProperty('--meck-page-tasks-height', `${height}px`);
    document.querySelectorAll(fixedControls).forEach((control) => {
      const rect = control.getBoundingClientRect();
      const offset = control.classList.contains('meck-page-tasks-offset') ? height : 0;
      control.classList.toggle('meck-page-tasks-offset',
        height > 0 && getComputedStyle(control).position === 'fixed'
        && (control.matches('.meck-tool--a11y')
          || rect.bottom + offset > root.clientHeight - height));
    });
    Drupal.displace(previousHeight !== height);
  }

  function placeOverflow(bar, menu) {
    const bounds = menu.getBoundingClientRect();
    const barTop = bar.getBoundingClientRect().top;
    let clearance = 0;
    document.querySelectorAll([
      '.navigation-plus-sidebar-fabs',
      '.meck-page-tasks-offset',
      '.reciteme-button',
      'ed11y-element-panel',
      '.meck-page-tasks ed11y-element-result',
      'ed11y-element-result:has(+ .meck-page-tasks)',
    ].join(', ')).forEach((control) => {
      if (menu.contains(control)) {
        return;
      }
      // Editoria11y renders the visible control in the host's shadow tree.
      const widget = control.shadowRoot?.querySelector('.ed11y-buttonbar, .ed11y-result-wrapper > .toggle') || control;
      const rect = widget.getBoundingClientRect();
      if (rect.height && rect.right > bounds.left && rect.left < bounds.right && rect.top < barTop) {
        clearance = Math.max(clearance, Math.ceil(barTop - rect.top) + 4);
      }
    });
    menu.style.setProperty('--meck-page-tasks-overflow-clearance', `${clearance}px`);
  }

  function keepFocusVisible(event) {
    if (!root.classList.contains('meck-has-page-tasks')
      || !event.target.matches(':focus-visible')
      || !event.target.closest('.meck-main, .meck-footer')
      || event.target.closest(`${selector}, [role="dialog"]`)) {
      return;
    }

    const bar = document.querySelector(selector);
    const overlap = event.target.getBoundingClientRect().bottom - bar.getBoundingClientRect().top + 4;
    if (overlap > 0) {
      window.scrollBy({ top: overlap, behavior: 'instant' });
    }
  }

  function findBars(context) {
    return context.matches?.(selector) ? [context] : context.querySelectorAll(selector);
  }

  function setupDisclosure(bar) {
    const list = bar.querySelector('.meck-page-tasks__list');
    const more = document.createElement('li');
    const button = document.createElement('button');
    const menu = document.createElement('ul');
    do {
      menu.id = `meck-page-tasks-more-${++menuNumber}`;
    } while (document.getElementById(menu.id));

    more.className = 'meck-page-tasks__more';
    button.type = 'button';
    button.textContent = Drupal.t('More');
    button.setAttribute('aria-controls', menu.id);
    menu.className = 'meck-page-tasks__overflow';
    more.append(button, menu);
    more.hidden = true;
    list.append(more);

    let fitting = false;
    function setOpen(open) {
      button.setAttribute('aria-expanded', String(open));
      menu.hidden = !open;
    }
    setOpen(false);

    function fit() {
      const focused = document.activeElement;
      const wasOpen = !menu.hidden;
      const hadMenuFocus = menu.contains(focused);
      // Merge the two lists in their original order before measuring their items.
      const items = Array.from(list.children).filter((item) => item !== more);
      Array.from(menu.children).forEach((item) => {
        items.splice(itemOrder.get(item), 0, item);
      });

      fitting = true;
      items.forEach((item, index) => {
        if (list.children[index] !== item) {
          list.insertBefore(item, list.children[index]);
        }
        itemOrder.set(item, index);
      });
      more.hidden = false;
      const available = list.getBoundingClientRect().width;
      const widths = items.map((item) => item.getBoundingClientRect().width);
      const visible = new Set(items);

      if (widths.reduce((total, width) => total + width, 0) > available) {
        visible.clear();
        let remaining = available - more.getBoundingClientRect().width;
        const current = items.findIndex((item) =>
          item.matches('[aria-current]:not([aria-current="false"])') ||
          item.querySelector('[aria-current]:not([aria-current="false"])'));
        if (current >= 0 && widths[current] <= remaining) {
          visible.add(items[current]);
          remaining -= widths[current];
        }
        for (const [index, item] of items.entries()) {
          if (visible.has(item)) {
            continue;
          }
          if (widths[index] > remaining) {
            break;
          }
          visible.add(item);
          remaining -= widths[index];
        }
        items.filter((item) => !visible.has(item)).forEach((item) => menu.append(item));
      }

      more.hidden = menu.children.length === 0;
      const hasMenuFocus = menu.contains(focused);
      setOpen(!more.hidden && (hasMenuFocus || (wasOpen && !hadMenuFocus)));
      if (more.hidden && focused === button) {
        const links = list.querySelectorAll('a[href], button:not([disabled])');
        Array.from(links).filter((link) => !more.contains(link)).at(-1)?.focus({ preventScroll: true });
      }
      else if (bar.contains(focused) && document.activeElement !== focused) {
        focused.focus({ preventScroll: !hasMenuFocus });
      }
      fitting = false;
    }

    const itemOrder = new WeakMap();
    button.addEventListener('click', () => {
      setOpen(menu.hidden);
      if (!menu.hidden) {
        placeOverflow(bar, menu);
      }
    });
    more.addEventListener('focusout', (event) => {
      if (!fitting && !more.contains(event.relatedTarget)) {
        setOpen(false);
      }
    });
    more.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !menu.hidden) {
        event.preventDefault();
        event.stopPropagation();
        button.focus();
        setOpen(false);
      }
    });

    function update() {
      fit();
      measure();
      if (!menu.hidden) {
        placeOverflow(bar, menu);
      }
    }

    list.classList.add('meck-page-tasks__list--fitted');
    update();
    const observer = new ResizeObserver(update);
    observer.observe(bar, { box: 'border-box' });
    window.addEventListener('resize', update);
    document.fonts?.addEventListener('loadingdone', update);

    return () => {
      observer.disconnect();
      window.removeEventListener('resize', update);
      document.fonts?.removeEventListener('loadingdone', update);
      Array.from(menu.children).forEach((item) => {
        list.insertBefore(item, list.children[itemOrder.get(item)]);
      });
      more.remove();
      list.classList.remove('meck-page-tasks__list--fitted');
    };
  }

  Drupal.behaviors.meckPageTasks = {
    attach(context) {
      once('meck-page-tasks-focus', root).forEach(() => {
        document.addEventListener('focusin', keepFocusVisible);
      });
      once(id, findBars(context)).forEach((bar) => {
        cleanups.set(bar, setupDisclosure(bar));
      });
      measure();
    },
    detach(context, settings, trigger) {
      if (trigger === 'unload') {
        once.remove(id, findBars(context)).forEach((bar) => {
          bar.removeAttribute('data-offset-bottom');
          cleanups.get(bar)?.();
          cleanups.delete(bar);
        });
        measure();
      }
    },
  };
})(Drupal, once);
