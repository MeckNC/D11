(($, Drupal) => {

  const SidebarPluginBase = Drupal.NavigationPlus.SidebarPluginBase;

  /**
   * Sidebar Manager
   *
   * The single owner of sidebar open/close. At most one panel is open PER SIDE
   * (left and right are independent), so a left-rail tool palette and a
   * right-rail panel coexist while panels on the SAME side are mutually
   * exclusive. Every opener -- toggle buttons, the chat FAB, tools, edit_plus
   * forms -- routes through here; there is no other open/close path.
   *
   * There is no in-memory record of "what's open". The DOM is the single source
   * of truth: the open panel on a side is the one without the
   * "navigation-plus-hidden" class, and the server renders that same state from
   * the per-side "{side}_sidebar" cookie (written alongside the DOM by
   * DefaultSidebar). State cannot drift because nothing stores it twice.
   */
  class SidebarManager {
    /**
     * Registered sidebar plugins, keyed by type.
     * @type {Map<string, SidebarPluginBase>}
     */
    plugins = new Map();

    /**
     * Register a sidebar plugin.
     *
     * @param {SidebarPluginBase} plugin
     *   The sidebar plugin to register.
     */
    registerPlugin(plugin) {
      if (!(plugin instanceof SidebarPluginBase)) {
        throw new Error('Plugin must extend SidebarPluginBase');
      }
      this.plugins.set(plugin.type, plugin);
    }

    /**
     * Get a sidebar plugin by type.
     *
     * @param {string} type
     *   The sidebar plugin type.
     *
     * @returns {SidebarPluginBase}
     *   The sidebar plugin.
     *
     * @throws {Error}
     *   If the plugin is not found.
     */
    getPlugin(type) {
      if (!this.plugins.has(type)) {
        throw new Error(`Sidebar plugin "${type}" not found`);
      }
      return this.plugins.get(type);
    }

    /**
     * Resolve which side a panel sits on from its DOM element.
     *
     * The plugin id is the verbatim DOM id (identity rule) and the side is
     * carried as the "{side}-sidebar" class, so the element is the single
     * source of truth for a panel's side.
     *
     * @param {string} id
     *   The panel id (== its DOM id).
     *
     * @returns {?string}
     *   'left' or 'right', or null when the panel is not present on this page.
     */
    sideOf(id) {
      const element = document.getElementById(id);
      if (!element) {
        return null;
      }
      return element.classList.contains('left-sidebar') ? 'left' : 'right';
    }

    /**
     * The panel currently open on a side, derived from the DOM.
     *
     * The open panel is the one element on that side not carrying
     * "navigation-plus-hidden". This is the single source of truth -- there is
     * no parallel in-memory record to fall out of sync with.
     *
     * @param {string} side
     *   'left' or 'right'.
     *
     * @returns {?{element: Element, plugin: SidebarPluginBase, id: string}}
     *   The open panel descriptor, or null when that side is empty.
     */
    getOpenPanel(side) {
      const element = document.querySelector(`.${side}-sidebar:not(.navigation-plus-hidden)`);
      if (!element) {
        return null;
      }
      return {
        element,
        plugin: this.getPlugin(element.dataset.sidebarType),
        id: element.id,
      };
    }

    /**
     * Open a sidebar, closing whatever currently holds its side.
     *
     * The plugin type is read from the element's data-sidebar-type, so callers
     * pass only the id. A no-op when the panel is not present (e.g. a tool
     * whose sidebar did not render on this page) or already open.
     *
     * @param {string} id
     *   The panel id to open.
     *
     * @returns {Promise}
     *   Resolves when open; rejects if the same-side panel refused to close
     *   (e.g. an invalid edit_plus form), in which case nothing is opened.
     */
    async openSidebar(id) {
      const element = document.getElementById(id);
      if (!element) {
        return;
      }
      // Already the open panel on this side (the DOM says so).
      if (!element.classList.contains('navigation-plus-hidden')) {
        return;
      }
      const side = element.classList.contains('left-sidebar') ? 'left' : 'right';

      // Free the side first. A rejected close (invalid form) aborts the open.
      const current = this.getOpenPanel(side);
      if (current && current.id !== id) {
        await current.plugin.close(current.id);
      }

      await this.getPlugin(element.dataset.sidebarType).open(id);
      Drupal.displace();
    }

    /**
     * Close a specific panel by id.
     *
     * Used by a panel's own close control and by a toggle button switching off.
     * Only acts when that panel is actually open (visible in the DOM).
     *
     * @param {string} id
     *   The panel id to close.
     *
     * @returns {Promise}
     *   Resolves when closed; rejects if the panel refused to close.
     */
    async closeSidebar(id) {
      const element = document.getElementById(id);
      if (!element || element.classList.contains('navigation-plus-hidden')) {
        return;
      }
      await this.getPlugin(element.dataset.sidebarType).close(id);
      Drupal.displace();
    }

    /**
     * Close whatever panel is open on a side.
     *
     * @param {string} side
     *   'left' or 'right'.
     *
     * @returns {Promise}
     *   Resolves when closed; rejects if the panel refused to close.
     */
    async closeSide(side) {
      const current = this.getOpenPanel(side);
      if (!current) {
        return;
      }
      await current.plugin.close(current.id);
      Drupal.displace();
    }

    /**
     * Close the open panel on both sides.
     *
     * @returns {Promise}
     *   Resolves when both sides are closed.
     */
    async closeAll() {
      await this.closeSide('left');
      await this.closeSide('right');
    }

    /**
     * Close the open panel on both sides, except always-on (persistent) ones.
     *
     * Used when leaving Edit Mode: the mode-bound panels (settings, palettes,
     * edit forms) close, while a panel marked data-sidebar-persistent -- the
     * always-on chat -- stays in place and becomes user-owned again.
     *
     * @returns {Promise}
     *   Resolves when the ephemeral panels are closed.
     */
    async closeEphemeral() {
      for (const side of ['left', 'right']) {
        const current = this.getOpenPanel(side);
        if (!current) {
          continue;
        }
        if (current.element.hasAttribute('data-sidebar-persistent')) {
          continue;
        }
        await current.plugin.close(current.id);
      }
      Drupal.displace();
    }
  }

  // Initialize global instance.
  Drupal.NavigationPlus = Drupal.NavigationPlus || {};
  Drupal.NavigationPlus.SidebarManager = new SidebarManager();

})(jQuery, Drupal);
