// eslint-disable-next-line func-names
(function (Drupal) {
  // eslint-disable-next-line no-param-reassign
  Drupal.behaviors.tabsComponent = {
    attach(context) {
      const components = context.querySelectorAll(
        '.tabs-component:not(.tabs-component-processed)',
      );
      components.forEach((component) => {
        component.classList.add('tabs-component-processed');

        const tabs = Array.from(
          component.querySelectorAll('.tabs-component__tab'),
        );

        const panels = Array.from(
          component.querySelectorAll('.tabs-component__panel'),
        );

        if (!tabs.length || !panels.length) {
          return;
        }

        function activateTab(tab) {
          const selectedIndex = tab.dataset.tab;

          tabs.forEach((t) => {
            const isActive = t.dataset.tab === selectedIndex;

            t.classList.toggle('is-active', isActive);
            t.setAttribute('aria-selected', isActive ? 'true' : 'false');
            t.setAttribute('tabindex', isActive ? '0' : '-1');
          });

          panels.forEach((panel) => {
            const isActive = panel.dataset.panel === selectedIndex;

            panel.classList.toggle('is-active', isActive);
            // eslint-disable-next-line no-param-reassign
            panel.hidden = !isActive;
          });

          tab.focus();
        }

        tabs.forEach((tab) => {
          tab.addEventListener('click', () => {
            activateTab(tab);
          });

          tab.addEventListener('keydown', (event) => {
            const currentIndex = tabs.indexOf(tab);

            switch (event.key) {
              case 'ArrowRight':
                event.preventDefault();
                activateTab(tabs[(currentIndex + 1) % tabs.length]);
                break;

              case 'ArrowLeft':
                event.preventDefault();
                activateTab(
                  tabs[(currentIndex - 1 + tabs.length) % tabs.length],
                );
                break;

              case 'Home':
                event.preventDefault();
                activateTab(tabs[0]);
                break;

              case 'End':
                event.preventDefault();
                activateTab(tabs[tabs.length - 1]);
                break;

              default:
                // No action needed for other keys
                break;
            }
          });
        });
      });
    },
  };
})(Drupal);
