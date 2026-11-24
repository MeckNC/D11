Drupal.behaviors.meckPopularLinks = {
  attach: function (context, settings) {
    const containers = context.querySelectorAll('.popular-links .meckco-show-more-wrapper');

    containers.forEach((container) => {
      const mediaQuery = window.matchMedia('(max-width: 1024px)');
      const buttonWrapper = container.querySelector('.meckco-show-more');
      const button = container.querySelector('.meckco-show-more-button');
      const items = container.querySelectorAll('.meckco-show-more-item');
      const visibleItems = Number(container.dataset.drupalCollapseShow || 3);

      if (!buttonWrapper || !button || items.length <= visibleItems) {
        return;
      }

      const syncMobileState = ({ matches }) => {
        if (matches) {
          container.setAttribute('data-drupal-collapsed', '');
          items.forEach((item, index) => {
            item.hidden = index >= visibleItems;
          });
          buttonWrapper.style.display = 'flex';
          button.classList.add('collapsed');
          button.classList.remove('expanded');
          button.setAttribute('aria-expanded', 'false');
          button.innerHTML = button.dataset.expandText;
        } else {
          container.removeAttribute('data-drupal-collapsed');
          items.forEach((item) => {
            item.hidden = false;
          });
          buttonWrapper.style.display = 'none';
        }
      };

      button.addEventListener('click', (event) => {
        event.stopImmediatePropagation();

        const isCollapsed = container.hasAttribute('data-drupal-collapsed');
        const buttonTop = button.getBoundingClientRect().top;
        container.toggleAttribute('data-drupal-collapsed', !isCollapsed);
        items.forEach((item, index) => {
          item.hidden = isCollapsed ? false : index >= visibleItems;
        });

        button.classList.toggle('collapsed', !isCollapsed);
        button.classList.toggle('expanded', isCollapsed);
        button.setAttribute('aria-expanded', String(isCollapsed));
        button.innerHTML = isCollapsed ? button.dataset.collapseText : button.dataset.expandText;

        if (!isCollapsed) {
          requestAnimationFrame(() => {
            window.scrollBy(0, button.getBoundingClientRect().top - buttonTop);
            button.focus({ preventScroll: true });
          });
        }
      }, true);

      syncMobileState(mediaQuery);
      mediaQuery.addEventListener('change', syncMobileState);
    });
  },
};
