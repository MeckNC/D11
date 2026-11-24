/* eslint-disable */
Drupal.behaviors.meckPopularServices = {
  attach: function (context, settings) {
    const containers = context.querySelectorAll('.popular-services .meckco-show-more-wrapper');

    containers.forEach((container) => {
      const mediaQuery = window.matchMedia('(max-width: 767px)');
      const buttonWrapper = container.querySelector('.meckco-show-more');
      const button = container.querySelector('.meckco-show-more-button');
      const items = container.querySelectorAll('.meckco-show-more-item');
      const visibleItems = Number(container.dataset.drupalCollapseShow || 3);

      if (!buttonWrapper || !button || items.length <= visibleItems) {
        return;
      }

      /**
       * Sync the mobile state based on media query.
       * Shows/hides the button and items based on screen size.
       */
      const syncMobileState = ({ matches }) => {
        if (matches) {
          // Mobile: collapse and show button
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
          // Desktop: expand and hide button
          container.removeAttribute('data-drupal-collapsed');
          items.forEach((item) => {
            item.hidden = false;
          });
          buttonWrapper.style.display = 'none';
        }
      };

      /**
       * Handle button click to toggle expand/collapse.
       */
      button.addEventListener('click', (event) => {
        event.stopImmediatePropagation();

        const isCollapsed = container.hasAttribute('data-drupal-collapsed');
        const buttonTop = button.getBoundingClientRect().top;

        // Toggle the collapsed state
        container.toggleAttribute('data-drupal-collapsed', !isCollapsed);
        items.forEach((item, index) => {
          item.hidden = isCollapsed ? false : index >= visibleItems;
        });

        // Update button appearance and aria attributes
        button.classList.toggle('collapsed', !isCollapsed);
        button.classList.toggle('expanded', isCollapsed);
        button.setAttribute('aria-expanded', String(isCollapsed));
        button.innerHTML = isCollapsed ? button.dataset.collapseText : button.dataset.expandText;

        // Scroll to button and focus if expanding
        if (!isCollapsed) {
          requestAnimationFrame(() => {
            window.scrollBy(0, button.getBoundingClientRect().top - buttonTop);
            button.focus({ preventScroll: true });
          });
        }
      }, true);

      // Initialize state and listen for media query changes
      syncMobileState(mediaQuery);
      mediaQuery.addEventListener('change', syncMobileState);
    });
  },
};
