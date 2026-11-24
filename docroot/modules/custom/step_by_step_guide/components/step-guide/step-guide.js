/**
 * @file
 * Step-by-step guide: expandable steps, "Expand all steps" and the
 * "mark step done" progress count. Without this script every step is open.
 */
((Drupal, once) => {
  const CHEVRON = '<svg class="sbs__chev" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  function read(key) {
    try {
      const v = JSON.parse(window.localStorage.getItem(key) || '[]');
      return Array.isArray(v) ? v.map(String) : [];
    } catch (e) {
      return [];
    }
  }

  function write(key, values) {
    try {
      window.localStorage.setItem(key, JSON.stringify(values));
    } catch (e) {
      // Storage is full or blocked: checking still works for this visit.
    }
  }

  function setupProgress(root) {
    const boxes = [...root.querySelectorAll('[data-sbs-done]')];
    const progress = root.querySelector('[data-sbs-progress]');
    if (!boxes.length || !progress) {
      return;
    }
    const count = root.querySelector('[data-sbs-count]');
    const bar = root.querySelector('[data-sbs-bar]');
    const template = root.dataset.sbsCountText || '@done of @total steps done';
    const key = root.dataset.sbsKey || '';
    if (key) {
      const saved = read(key);
      boxes.forEach((b) => { b.checked = saved.includes(b.value); });
    }
    const update = (save) => {
      let done = 0;
      boxes.forEach((b) => {
        const step = b.closest('[data-sbs-step]');
        step.classList.toggle('is-done', b.checked);
        const state = step.querySelector('[data-sbs-state]');
        if (state) {
          state.hidden = !b.checked;
        }
        if (b.checked) {
          done += 1;
        }
      });
      count.textContent = template.replace('@done', done).replace('@total', boxes.length);
      if (bar) {
        bar.style.width = `${(done / boxes.length) * 100}%`;
      }
      if (save && key) {
        write(key, boxes.filter((b) => b.checked).map((b) => b.value));
      }
    };
    root.querySelectorAll('[data-sbs-done-wrap]').forEach((w) => { w.hidden = false; });
    progress.hidden = false;
    boxes.forEach((b) => b.addEventListener('change', () => update(true)));
    update(false);
  }

  function setupExpandable(root) {
    const toggles = [];
    root.querySelectorAll('[data-sbs-step]').forEach((step) => {
      const heading = step.querySelector('.sbs__step-title');
      const panel = step.querySelector('[data-sbs-panel]');
      if (!heading || !panel) {
        return;
      }
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'sbs__toggle';
      button.setAttribute('aria-expanded', 'false');
      button.setAttribute('aria-controls', panel.id);
      const label = document.createElement('span');
      label.className = 'sbs__toggle-text';
      while (heading.firstChild) {
        label.appendChild(heading.firstChild);
      }
      button.appendChild(label);
      button.insertAdjacentHTML('beforeend', CHEVRON);
      heading.appendChild(button);
      panel.hidden = true;
      toggles.push([button, panel]);
    });
    const all = root.querySelector('[data-sbs-all]');
    const tools = root.querySelector('[data-sbs-tools]');
    const syncAll = () => {
      if (!all) {
        return;
      }
      const open = toggles.every(([b]) => b.getAttribute('aria-expanded') === 'true');
      all.textContent = open ? root.dataset.sbsCollapseText : root.dataset.sbsExpandText;
      all.dataset.open = open ? '1' : '';
    };
    const set = (button, panel, open) => {
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      panel.hidden = !open;
    };
    toggles.forEach(([button, panel]) => {
      button.addEventListener('click', () => {
        set(button, panel, button.getAttribute('aria-expanded') !== 'true');
        syncAll();
      });
    });
    // Opening a link to a step (#id) opens that step.
    const hash = window.location.hash.slice(1);
    toggles.forEach(([button, panel]) => {
      if (hash && (panel.closest('[data-sbs-step]').id === hash || panel.id === hash)) {
        set(button, panel, true);
      }
    });
    if (all && tools) {
      tools.hidden = false;
      all.addEventListener('click', () => {
        const open = all.dataset.open !== '1';
        toggles.forEach(([button, panel]) => set(button, panel, open));
        syncAll();
      });
    }
    syncAll();
    root.classList.add('is-enhanced');
  }

  Drupal.behaviors.stepByStepGuide = {
    attach(context) {
      once('sbs', '[data-sbs]', context).forEach((root) => {
        if (root.dataset.sbsLayout === 'expandable') {
          setupExpandable(root);
        }
        setupProgress(root);
      });
    },
  };
})(Drupal, once);
