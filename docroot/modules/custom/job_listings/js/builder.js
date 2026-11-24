/**
 * @file
 * Editor form: live "N characters left" count for limited text areas.
 *
 * The count sits in the field's description, which the field is described
 * by. The last 20 characters are also announced, at 20, 10 and 0 left, so
 * screen reader users are not interrupted on every key press.
 */
((Drupal, once) => {
  Drupal.behaviors.jobListingsBuilderCount = {
    attach(context) {
      once('mk-count', 'textarea[data-mk-count]', context).forEach((field) => {
        const max = parseInt(field.dataset.mkCount, 10) || 0;
        const describedBy = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        let out = null;
        describedBy.some((id) => {
          const box = document.getElementById(id);
          out = box ? box.querySelector('[data-mk-count-out]') : null;
          return out;
        });
        if (!out && field.parentElement) {
          out = field.parentElement.parentElement.querySelector('[data-mk-count-out]');
        }
        if (!out || !max) {
          return;
        }
        let last = null;
        const update = () => {
          const left = max - field.value.length;
          out.textContent = left >= 0
            ? Drupal.formatPlural(left, '1 character left', '@count characters left')
            : Drupal.formatPlural(-left, '1 character too many', '@count characters too many');
          out.classList.toggle('mk-count--over', left < 0);
          if (last !== null && left !== last && [20, 10, 0].includes(left)) {
            Drupal.announce(out.textContent);
          }
          last = left;
        };
        field.addEventListener('input', update);
        update();
      });
    },
  };
})(Drupal, once);
