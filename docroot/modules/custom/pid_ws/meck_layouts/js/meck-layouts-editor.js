/**
 * @file
 * Canvas section and block dragging, and block settings tabs.
 *
 * The block form keeps every field in one form (one Update button saves
 * both). With JavaScript, the Meck part becomes the second tab, as on the
 * approved mockup. ARIA tabs: arrow keys, Home and End move between them.
 * If a field in a hidden tab has an error, that tab opens.
 */
((Drupal, once) => {
  const canvasSelector = '#layout-builder, .layout-builder';
  const regionSelector = '.js-layout-builder-region';
  const regionOnce = 'meck-lb-block-drag';

  Drupal.behaviors.meckLayoutShadeRows = {
    attach() {
      once('meck-lb-shade-rows', document.body).forEach((body) => {
        const shadeNames = [Drupal.t('Darker'), Drupal.t('Lighter')];
        const dialogSelector = 'dialog, [role="dialog"]';
        const swatchSelector = 'button, [role="radio"], input[type="radio"]';

        function fitShades(dialog) {
          const text = document.createTreeWalker(dialog, NodeFilter.SHOW_TEXT);
          const labels = new Map();
          while (text.nextNode()) {
            const label = text.currentNode.textContent.trim().replace(/:$/, '');
            if (shadeNames.includes(label)) {
              labels.set(label, text.currentNode.parentElement);
            }
          }

          if (!shadeNames.every((name) => labels.has(name))) {
            return;
          }

          // The shared picker owns the swatches and their values. Identify
          // the shade rows from the labels and existing interactive controls.
          labels.forEach((label) => {
            let branch = label;
            while (branch !== dialog && branch.parentElement !== dialog) {
              const row = branch.parentElement;
              if (row.querySelectorAll(swatchSelector).length > 1) {
                row.classList.add('meck-lb-shade-row');
                branch.classList.add('meck-lb-shade-label');
                break;
              }
              branch = row;
            }
          });
        }

        body.querySelectorAll(dialogSelector).forEach(fitShades);
        new MutationObserver((records) => {
          const dialogs = new Set();
          records.forEach(({ addedNodes, target }) => {
            if (!addedNodes.length) {
              return;
            }
            const parent = target.closest?.(dialogSelector);
            if (parent) {
              dialogs.add(parent);
            }
            addedNodes.forEach((node) => {
              if (node.matches?.(dialogSelector)) {
                dialogs.add(node);
              }
              node.querySelectorAll?.(dialogSelector).forEach((dialog) => dialogs.add(dialog));
            });
          });
          dialogs.forEach(fitShades);
        }).observe(body, { childList: true, subtree: true });
      });
    },
  };

  function canvasRegions(context) {
    const regions = Array.from(context.querySelectorAll(regionSelector));
    if (context.matches?.(regionSelector)) {
      regions.unshift(context);
    }
    return regions;
  }

  function moveBlock({ item, from, to, oldDraggableIndex, newDraggableIndex }) {
    const canvas = to.closest(canvasSelector);
    if (!to.matches(regionSelector) || item.parentElement !== to ||
        !canvas?.dataset.meckMoveUrl || from.closest(canvasSelector) !== canvas ||
        (from === to && oldDraggableIndex === newDraggableIndex)) {
      return;
    }

    const deltaFrom = from.closest('[data-layout-delta]')?.dataset.layoutDelta;
    const deltaTo = to.closest('[data-layout-delta]')?.dataset.layoutDelta;
    const parts = [deltaFrom, deltaTo, to.dataset.region, item.dataset.layoutBlockUuid];
    if (parts.some((part) => part === undefined || part === '')) {
      return;
    }

    let preceding = item.previousElementSibling;
    while (preceding && !preceding.hasAttribute('data-layout-block-uuid')) {
      preceding = preceding.previousElementSibling;
    }
    if (preceding) {
      parts.push(preceding.dataset.layoutBlockUuid);
    }

    const url = new URL(canvas.dataset.meckMoveUrl, document.baseURI);
    url.pathname = [url.pathname.replace(/\/$/, ''), ...parts.map(encodeURIComponent)].join('/');
    Drupal.ajax({ url: url.href }).execute();
  }

  Drupal.behaviors.meckLayoutsBlockDrag = {
    attach(context) {
      if (typeof Sortable === 'undefined') {
        return;
      }
      const regions = canvasRegions(context).filter((region) => {
        const canvas = region.closest(canvasSelector);
        const section = region.closest('[data-layout-update-url]');
        const blocks = region.querySelectorAll(':scope > .js-layout-builder-block');
        if (Drupal.behaviors.layoutBuilderBlockDrag &&
            region.hasAttribute('data-region') &&
            /\/layout_builder\/move\/block\//.test(section?.dataset.layoutUpdateUrl ?? '') &&
            Array.from(blocks).every((block) => block.hasAttribute('data-layout-block-uuid'))) {
          return false;
        }
        return Boolean(canvas?.dataset.meckMoveUrl && section &&
          section.closest(canvasSelector) === canvas && region.hasAttribute('data-region'));
      });
      once(regionOnce, regions).forEach((region) => {
        Sortable.create(region, {
          draggable: '.js-layout-builder-block',
          ghostClass: 'ui-state-drop',
          chosenClass: 'meck-lb-drag-chosen',
          group: 'builder-region',
          handle: '.meck-lb-drag-handle',
          filter: '.contextual, .meck-lb-editor-link, .layout-builder__link, a, button:not(.meck-lb-drag-handle)',
          preventOnFilter: false,
          onEnd: moveBlock,
        });
      });
    },
    detach(context, settings, trigger) {
      if (trigger === 'unload' && typeof Sortable !== 'undefined') {
        once.remove(regionOnce, canvasRegions(context)).forEach((region) => {
          Sortable.get(region)?.destroy();
        });
      }
    },
  };

  const sectionCanvasSelector = '[data-meck-section-move-url]';
  const sectionDraggable = '> [data-meck-lb-section]';
  const sectionSortables = new WeakMap();

  function sectionCanvases(context) {
    return context.matches?.(sectionCanvasSelector)
      ? [context]
      : context.querySelectorAll(sectionCanvasSelector);
  }

  Drupal.behaviors.meckLayoutsSectionDrag = {
    attach(context) {
      if (typeof Sortable === 'undefined') {
        return;
      }
      once('meck-lb-section-drag', sectionCanvases(context)).forEach((canvas) => {
        let nextSibling;
        let deltas;
        const sortable = Sortable.create(canvas, {
          draggable: sectionDraggable,
          handle: '.meck-lb-section-handle',
          direction: 'vertical',
          onChoose({ item }) {
            nextSibling = item.nextSibling;
            deltas = Array.from(canvas.querySelectorAll(`:scope ${sectionDraggable}`),
              (section) => section.dataset.layoutDelta);
          },
          onEnd({ item, oldDraggableIndex, newDraggableIndex }) {
            const delta = item.dataset.layoutDelta;
            const target = deltas[newDraggableIndex];
            // The server rebuild moves the section and its Add section slots
            // together. Keep the current canvas valid if the request fails.
            if (item.nextSibling !== nextSibling) {
              canvas.insertBefore(item, nextSibling);
            }
            if (oldDraggableIndex === newDraggableIndex || delta === undefined || target === undefined) {
              return;
            }
            sortable.option('disabled', true);
            Drupal.ajax({
              url: canvas.dataset.meckSectionMoveUrl,
              httpMethod: 'POST',
              submit: { delta, target },
              progress: { type: 'fullscreen', message: Drupal.t('Updating the layout...') },
            }).execute().always(() => {
              if (sectionSortables.get(canvas) === sortable) {
                sortable.option('disabled', false);
              }
            });
          },
        });
        sectionSortables.set(canvas, sortable);
        canvas.classList.add('meck-lb-section-sortable');
      });
    },
    detach(context, settings, trigger) {
      if (trigger === 'unload') {
        once.remove('meck-lb-section-drag', sectionCanvases(context)).forEach((canvas) => {
          sectionSortables.get(canvas)?.destroy();
          sectionSortables.delete(canvas);
          canvas.classList.remove('meck-lb-section-sortable');
        });
      }
    },
  };

  Drupal.behaviors.meckLayoutsBlockTabs = {
    attach(context) {
      once('meck-lb-tabs', '.meck-lb-block-form', context).forEach((form) => {
        const style = form.querySelector(':scope .meck-lb-block-style');
        if (!style) {
          return;
        }
        const parent = style.parentElement;
        const content = document.createElement('div');
        const uid = `meck-lb-tabs-${Math.random().toString(36).slice(2, 9)}`;
        content.id = `${uid}-content`;
        content.className = 'meck-lb-tabs__panel';
        // Everything before the Meck part, except the form's own buttons and
        // hidden fields, goes into the Content panel.
        Array.from(parent.children).forEach((child) => {
          if (child === style || child.matches('.form-actions, [data-drupal-selector="edit-actions"], input[type="hidden"]')) {
            return;
          }
          content.appendChild(child);
        });
        parent.insertBefore(content, style);
        style.id = style.id || `${uid}-style`;
        style.classList.add('meck-lb-tabs__panel');

        const list = document.createElement('div');
        list.className = 'meck-lb-tabs';
        list.setAttribute('role', 'tablist');
        const panels = [content, style];
        const names = [
          style.dataset.meckLbTabContent || Drupal.t('Content'),
          style.dataset.meckLbTab || Drupal.t('Padding and background'),
        ];
        const tabs = panels.map((panel, i) => {
          const tab = document.createElement('button');
          tab.type = 'button';
          tab.className = 'meck-lb-tabs__tab';
          tab.id = `${uid}-tab-${i}`;
          tab.textContent = names[i];
          tab.setAttribute('role', 'tab');
          tab.setAttribute('aria-controls', panel.id);
          panel.setAttribute('role', 'tabpanel');
          panel.setAttribute('aria-labelledby', tab.id);
          list.appendChild(tab);
          return tab;
        });
        parent.insertBefore(list, content);
        form.classList.add('meck-lb-tabs-ready');

        const select = (index, focus) => {
          tabs.forEach((tab, i) => {
            const on = i === index;
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.tabIndex = on ? 0 : -1;
            panels[i].hidden = !on;
          });
          if (focus) {
            tabs[index].focus();
          }
        };
        tabs.forEach((tab, i) => {
          tab.addEventListener('click', () => select(i, false));
          tab.addEventListener('keydown', (event) => {
            const last = tabs.length - 1;
            const next = {
              ArrowRight: i === last ? 0 : i + 1,
              ArrowLeft: i === 0 ? last : i - 1,
              Home: 0,
              End: last,
            }[event.key];
            if (next !== undefined) {
              event.preventDefault();
              select(next, true);
            }
          });
        });
        // Open the tab with an error, else Content.
        const error = panels.findIndex((panel) => panel.querySelector('.error, [aria-invalid="true"]'));
        select(error === -1 ? 0 : error, false);
      });
    },
  };
})(Drupal, once);

((Drupal, once) => {
  const selector = '#gin_sidebar.glb-sidebar, #gin_sidebar';
  const ginTrigger = '.meta-sidebar__trigger';
  const mobile = window.matchMedia('(width < 1024px)');
  const drawers = new WeakMap();

  Drupal.behaviors.meckLayoutSettings = {
    attach() {
      const sidebar = document.querySelector(selector);
      const form = document.querySelector('form.layout-builder-form');
      if (!sidebar || !once('meck-lb-settings', sidebar).length) {
        return;
      }

      const label = Drupal.t('Layout settings');
      const toggle = document.createElement('button');
      toggle.type = 'button';
      toggle.className = 'meck-lb-settings-toggle';
      toggle.textContent = label;
      toggle.setAttribute('aria-controls', sidebar.id);
      toggle.setAttribute('aria-expanded', 'false');

      const close = document.createElement('button');
      close.type = 'button';
      close.className = 'meck-lb-settings-close';
      close.textContent = '×';
      close.setAttribute('aria-label', Drupal.t('Close layout settings'));

      const canvas = [...document.querySelectorAll('.meck-layout-builder-canvas, #layout-builder')]
        .find((candidate) => !sidebar.contains(candidate));
      if (canvas) {
        canvas.before(toggle);
      }
      else if (form && !sidebar.contains(form)) {
        form.prepend(toggle);
      }
      else {
        const main = sidebar.parentElement.closest('.meck-main, main, [role="main"], .region-content');
        const bar = document.createElement('div');
        bar.className = 'meck-lb-settings-bar';
        bar.append(toggle);
        (main || sidebar).before(bar);
      }

      const originalAttributes = ['role', 'aria-label', 'tabindex']
        .map((name) => [name, sidebar.getAttribute(name)]);
      sidebar.classList.add('meck-lb-settings-drawer');
      sidebar.setAttribute('role', 'region');
      sidebar.setAttribute('aria-label', label);
      sidebar.tabIndex = -1;
      sidebar.prepend(close);

      const showLabel = Drupal.t('Show sidebar panel');
      const hideLabel = Drupal.t('Hide sidebar panel');
      let opener;

      function syncControls(open) {
        sidebar.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        const title = open ? hideLabel : showLabel;
        document.querySelectorAll(ginTrigger).forEach((trigger) => {
          trigger.classList.toggle('is-active', open);
          trigger.setAttribute('aria-expanded', String(open));
          trigger.setAttribute('title', title);
          const text = trigger.querySelector('.visually-hidden');
          if (text) {
            text.textContent = title;
          }
        });
      }

      function setOpen(open, returnFocus = true) {
        syncControls(open);
        document.body.dataset.metaSidebar = open ? 'open' : 'closed';
        if (open) {
          close.focus();
        }
        else {
          if (returnFocus) {
            (opener?.isConnected ? opener : toggle).focus();
          }
          opener = null;
        }
      }

      function getOpener(event) {
        return event.target.closest?.('.meck-lb-settings-toggle, ' + ginTrigger);
      }

      function onPointerDown(event) {
        // Keep focus inside until the click can close the drawer and return focus.
        if (mobile.matches && sidebar.classList.contains('is-open') && getOpener(event)) {
          event.preventDefault();
        }
      }

      function onClick(event) {
        const control = getOpener(event);
        if (!mobile.matches || !control) {
          return;
        }
        // On mobile, handle the click before Gin can toggle the same panel.
        event.preventDefault();
        event.stopPropagation();
        if (sidebar.classList.contains('is-open')) {
          setOpen(false);
        }
        else {
          opener = control;
          setOpen(true);
        }
      }

      function onKeyDown(event) {
        if (!mobile.matches || event.defaultPrevented) {
          return;
        }
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
          event.preventDefault();
          setOpen(false);
        }
        else if (event.key === ' ' && event.target.matches?.('a' + ginTrigger)) {
          onClick(event);
        }
      }

      function onResize() {
        const active = document.activeElement;
        if (mobile.matches) {
          setOpen(false, sidebar.contains(active));
        }
        else {
          sidebar.classList.remove('is-open');
          toggle.setAttribute('aria-expanded', 'false');
          opener = null;
          if (active === close || active === toggle) {
            sidebar.focus();
          }
        }
      }

      function onFocusIn(event) {
        if (mobile.matches && sidebar.classList.contains('is-open') && !sidebar.contains(event.target)) {
          // Let Tab leave the drawer without leaving focus behind the overlay.
          setOpen(false, false);
        }
      }

      // Gin can also change the body state from its keyboard shortcut.
      const ginState = new MutationObserver(() => {
        const open = document.body.dataset.metaSidebar === 'open';
        if (mobile.matches && open !== sidebar.classList.contains('is-open')) {
          if (open) {
            opener = document.activeElement;
          }
          setOpen(open);
        }
      });
      ginState.observe(document.body, { attributes: true, attributeFilter: ['data-meta-sidebar'] });
      if (mobile.matches) {
        syncControls(document.body.dataset.metaSidebar === 'open');
      }

      close.addEventListener('click', () => setOpen(false));
      document.addEventListener('pointerdown', onPointerDown, true);
      document.addEventListener('click', onClick, true);
      document.addEventListener('keydown', onKeyDown);
      document.addEventListener('focusin', onFocusIn);
      mobile.addEventListener('change', onResize);
      drawers.set(sidebar, () => {
        ginState.disconnect();
        document.removeEventListener('pointerdown', onPointerDown, true);
        document.removeEventListener('click', onClick, true);
        document.removeEventListener('keydown', onKeyDown);
        document.removeEventListener('focusin', onFocusIn);
        mobile.removeEventListener('change', onResize);
        if (mobile.matches && sidebar.classList.contains('is-open')) {
          setOpen(false, false);
        }
        sidebar.classList.remove('meck-lb-settings-drawer', 'is-open');
        originalAttributes.forEach(([name, value]) => {
          if (value === null) {
            sidebar.removeAttribute(name);
          }
          else {
            sidebar.setAttribute(name, value);
          }
        });
        const bar = toggle.closest('.meck-lb-settings-bar');
        (bar || toggle).remove();
        close.remove();
      });
    },

    detach(context, settings, trigger) {
      if (trigger !== 'unload') {
        return;
      }
      const sidebar = context.matches?.(selector) ? context : context.querySelector(selector);
      if (sidebar && drawers.has(sidebar)) {
        drawers.get(sidebar)();
        drawers.delete(sidebar);
        once.remove('meck-lb-settings', sidebar);
      }
    },
  };
})(Drupal, once);
