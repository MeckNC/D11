(($, Drupal, once) => {

  /**
   * Right sidebar buttons.
   *
   * @type {{attach(*, *): void}}
   */
  Drupal.behaviors.NpRightSideBarButtons = {
    attach(context, settings) {
      once('np-right-sidebar-buttons', '[data-right-sidebar-button-for]', context).forEach(button => {

        button.addEventListener('click', (e) => {
          const sidebar = document.querySelector(e.currentTarget.dataset.rightSidebarButtonFor);
          if (!sidebar) {
            return;
          }
          const id = sidebar.id;
          const manager = Drupal.NavigationPlus.SidebarManager;
          const action = sidebar.classList.contains('navigation-plus-hidden')
            ? manager.openSidebar(id)
            : manager.closeSidebar(id);
          action.catch((error) => {
            // Sidebar couldn't be toggled (e.g. validation error preventing
            // close). Validation errors are expected and already shown to user.
            if (error !== Drupal.NavigationPlus.SidebarPluginBase.CLOSE_BLOCKED) {
              console.error('Cannot toggle sidebar:', error);
            }
          });
        });

      });
    }
  };

})(jQuery, Drupal, once);
