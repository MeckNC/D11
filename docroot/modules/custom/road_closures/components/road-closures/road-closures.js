/**
 * @file
 * Road closures: the Show/Hide map button, and hiding closures that ended
 * after the page was cached.
 *
 * The button is a plain button whose words say what it does ("Hide map",
 * "Show map"); it controls the map figure. Without JavaScript the button
 * stays hidden and the map is shown.
 */
((Drupal, once) => {
  Drupal.behaviors.roadClosures = {
    attach(context) {
      once('road-closures', '[data-rdc]', context).forEach((root) => {
        const count = root.querySelector('[data-rdc-count]');
        if (root.hasAttribute('data-rdc-hide-ended')) {
          const now = new Date();
          const pad = (n) => String(n).padStart(2, '0');
          const today = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
          let removed = 0;
          root.querySelectorAll('[data-rdc-item][data-rdc-end]').forEach((li) => {
            if (li.dataset.rdcEnd < today) {
              root.querySelector(`[data-rdc-pin="${li.dataset.rdcNum}"]`)?.remove();
              li.remove();
              removed += 1;
            }
          });
          if (removed && count) {
            const n = root.querySelectorAll('[data-rdc-item]').length;
            count.textContent = n === 0 ? root.dataset.rdcNone : (n === 1 ? root.dataset.rdcOne : root.dataset.rdcMany.replace('@count', n));
          }
          if (removed) {
            // Keep the legend to the statuses still shown.
            root.querySelectorAll('[data-rdc-legend]').forEach((li) => {
              if (!root.querySelector(`.rdc__item--${li.dataset.rdcLegend}`)) {
                li.remove();
              }
            });
            const legend = root.querySelector('.rdc__legend');
            if (legend && !legend.children.length) {
              legend.remove();
            }
          }
        }
        const btn = root.querySelector('[data-rdc-toggle]');
        const map = root.querySelector('[data-rdc-map]');
        if (!btn || !map) {
          return;
        }
        const layout = map.closest('.rdc__layout');
        const text = btn.querySelector('[data-rdc-toggle-text]');
        const set = (shown) => {
          map.hidden = !shown;
          layout.classList.toggle('rdc__layout--map', shown);
          text.textContent = shown ? btn.dataset.rdcHide : btn.dataset.rdcShow;
        };
        set(btn.dataset.rdcStart !== 'hidden');
        btn.hidden = false;
        btn.addEventListener('click', () => set(map.hidden));
      });
    },
  };
})(Drupal, once);
