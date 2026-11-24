/**
 * @file
 * Keeps the media library selection order in sync with drag and drop and
 * the weight fields, so the order survives adding more images.
 *
 * The media library element replaces its whole wrapper after every AJAX
 * update, so this works from delegated events and looks the elements up
 * each time instead of holding on to them.
 */
((Drupal, once) => {
  const sync = (wrapper) => {
    const hidden = wrapper.querySelector('[data-media-library-form-element-value]');
    const selection = wrapper.querySelector('.js-media-library-selection');
    if (!hidden || !selection) {
      return;
    }
    const order = Array.from(selection.querySelectorAll('.js-media-library-item'))
      .map((item, position) => {
        const weight = item.querySelector('.js-media-library-item-weight');
        const id = item.querySelector('input[type="hidden"][name$="[target_id]"]');
        const value = weight && weight.value !== '' ? Number(weight.value) : NaN;
        return {
          id: id ? id.value : '',
          weight: Number.isFinite(value) ? value : position,
          position,
        };
      })
      .filter((entry) => entry.id !== '')
      .sort((a, b) => a.weight - b.weight || a.position - b.position)
      .map((entry) => entry.id);
    if (order.length) {
      hidden.value = order.join(',');
    }
  };

  Drupal.behaviors.responsivePhotoGalleryBlockForm = {
    attach(context) {
      // Weights typed by keyboard users.
      once('rpg-order', 'html').forEach(() => {
        const handler = (event) => {
          const wrapper = event.target.closest && event.target.closest('.rpg-media-order');
          if (wrapper && event.target.matches('.js-media-library-item-weight')) {
            sync(wrapper);
          }
        };
        document.addEventListener('change', handler);
        document.addEventListener('input', handler);
      });
      // Drag and drop (Sortable) moves the items and sets weights without
      // a change event, so watch the selection list.
      const wrappers = Array.from(context.querySelectorAll ? context.querySelectorAll('.rpg-media-order') : []);
      if (context.matches && context.matches('.rpg-media-order')) {
        wrappers.push(context);
      }
      once('rpg-order-observe', wrappers).forEach((wrapper) => {
        const selection = wrapper.querySelector('.js-media-library-selection');
        if (selection) {
          new MutationObserver(() => window.setTimeout(() => sync(wrapper), 0)).observe(selection, { childList: true });
        }
      });
    },
  };
})(Drupal, once);
