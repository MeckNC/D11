(($, Drupal) => {

  const SidebarPluginBase = Drupal.NavigationPlus.SidebarPluginBase;

  /**
   * Default Sidebar Plugin
   *
   * Base class for simple sidebars that may have multiple instances.
   * Provides common functionality for opening, closing, and managing
   * sidebar elements with cookie support and button state management.
   */
  class DefaultSidebar extends SidebarPluginBase {
    type = 'default';

    /**
     * Get a specific sidebar element by ID.
     *
     * The DOM is the source of truth for sidebar presence and state, so this
     * resolves the element by id directly rather than from a separate registry.
     *
     * @param {string|null} id
     *   The unique sidebar ID (its DOM id).
     * @returns {Element|null}
     */
    getElement(id = null) {
      return id ? document.getElementById(id) : null;
    }

    /**
     * Show a sidebar element
     *
     * Helper method that handles common DOM operations for showing a sidebar.
     * Does NOT handle button state - that's for simple default sidebars only.
     *
     * @param {Element} element
     *   The sidebar element to show.
     */
    showSidebarElement(element) {
      if (!element) {
        return;
      }

      element.classList.remove('navigation-plus-hidden');
      const side = element.classList.contains('left-sidebar') ? 'left' : 'right';
      element.setAttribute(`data-offset-${side}`, '');

      // Record this panel as the one open on its side, for server-side
      // rendering. One cookie per side, valued with the open panel's id.
      document.cookie = `${side}_sidebar=${element.id}; path=/`;

      Drupal.displace();
    }

    /**
     * Hide a sidebar element
     *
     * Helper method that handles common DOM operations for hiding a sidebar.
     * Does NOT handle button state - that's for simple default sidebars only.
     *
     * @param {Element} element
     *   The sidebar element to hide.
     */
    hideSidebarElement(element) {
      if (!element) {
        return;
      }

      element.classList.add('navigation-plus-hidden');
      const side = element.classList.contains('left-sidebar') ? 'left' : 'right';
      element.removeAttribute(`data-offset-${side}`);

      // Empty this side's open-panel cookie: nothing is open here now.
      document.cookie = `${side}_sidebar=; path=/`;

      Drupal.displace();
    }

    /**
     * Open the sidebar
     *
     * Manages cookies, button states, and DOM for server-side rendering.
     *
     * @param {string|null} id
     *   The specific sidebar instance ID to open
     *
     * @returns {Promise}
     *   Resolves when the sidebar is opened.
     */
    open(id = null) {
      return new Promise((resolve) => {
        const sidebar = this.getElement(id);
        if (sidebar) {
          // Common show operations
          this.showSidebarElement(sidebar);

          // Reflect the open state on the panel's toggle button. The button
          // owns the only link between the two (data-right-sidebar-button-for),
          // so we resolve it from there -- the same element the click listener
          // binds and the server stamps "active" on.
          const button = document.querySelector(`[data-right-sidebar-button-for="#${sidebar.id}"]`);
          if (button) {
            button.classList.add('active');
          }
        }
        resolve();
      });
    }

    /**
     * Close the sidebar
     *
     * Manages cookies, button states, and DOM for server-side rendering.
     *
     * @param {string|null} id
     *   The specific sidebar instance ID to close
     *
     * @returns {Promise}
     *   Resolves when the sidebar is closed.
     */
    close(id = null) {
      return new Promise((resolve) => {
        const sidebar = this.getElement(id);
        if (sidebar) {
          // Common hide operations
          this.hideSidebarElement(sidebar);

          // Mirror the closed state on the panel's toggle button, resolved via
          // the button-owned link (see open()).
          const button = document.querySelector(`[data-right-sidebar-button-for="#${sidebar.id}"]`);
          if (button) {
            button.classList.remove('active');
          }
        }
        resolve();
      });
    }
  }

  // Make DefaultSidebar available globally
  Drupal.NavigationPlus.DefaultSidebar = DefaultSidebar;

  // Register the default sidebar plugin
  const sidebarManager = Drupal.NavigationPlus.SidebarManager;
  sidebarManager.registerPlugin(new DefaultSidebar());

})(jQuery, Drupal);
