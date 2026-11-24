/**
 * Mode plugin base.
 *
 * A base class for Navigation+ mode plugins.
 */
export class ModePluginBase {

  /**
   * Initialize the plugin.
   */
  init() {}

  /**
   * Enable the mode.
   *
   * @returns {Promise}
   */
  enable() {
    const topBar = document.querySelector('#' + this.id + '-top-bar');
    if (topBar) {
      topBar.classList.remove('navigation-plus-hidden');
    }
    return Promise.resolve();
  }

  /**
   * Disable the mode.
   *
   * @param modesDisabled
   *   False if we are just disabling the mode to switch to another mode.
   *   True if we are just exiting the current mode.
   * @returns {Promise}
   */
  disable(modesDisabled = false) {
    const topBar = document.querySelector('#' + this.id + '-top-bar');
    if (topBar) {
      topBar.classList.add('navigation-plus-hidden');
    }
    return Promise.resolve();
  }

  /**
   * Ajax.
   *
   * Wraps Drupal.ajax in order to pass along navigation+ state.
   *
   * @param settings
   *   Settings for Drupal.ajax.
   *
   * @returns {Drupal.Ajax}
   *   An instance of Drupal.ajax with query parameters appended to the URL.
   */
  static ajax = (settings) => {
    settings.url = this.url(settings.url).toString();
    return Drupal.ajax(settings);
  }

  /**
   * Url.
   *
   * Add Navigation+ state parameters.
   *
   * navigationMode: The current mode. This is normally used as a cookie, but we
   * also include it here because the current path of the page e.g. /node/1 may
   * have a navigationMode cookie set for it, but the JS path we are calling e.g.
   * /place/block does not.
   * _wrapper_format: drupal_ajax
   * edit_mode_use_path: Normally rendering the Content Entity after updates is
   * straight forward, but in the case of config wrapping an entity as when
   * editing a block plugin we need to specify a path for rendering.
   *
   * @param path
   *   The URL path segment.
   * @param params
   *   (optional) Query string parameters to include. Query string parameters in
   *   the path string are preserved as well.
   *
   * @returns {string}
   *   The URL path.
   */
  static url = (path, params = {}) => {
    const url = new URL(window.location.origin + path);

    url.searchParams.set('navigationMode', Drupal.NavigationPlus.getCookieValue('navigationMode') ?? 'none');
    url.searchParams.set('_wrapper_format', 'drupal_ajax');
    for (let key in params) {
      if (params[key] !== undefined && params[key] !== null) {
        url.searchParams.set(key, params[key]);
      }
    }

    const reusePath = document.querySelector('[data-edit-mode-use-path]');
    if (reusePath) {
      url.searchParams.set('edit_mode_use_path', window.location.pathname);
    }

    // Drupal.url() prepends the base path (and any language path prefix), so the
    // path passed to it must not already contain one. Callers normally pass a
    // base-path-less route path (e.g. /lb-plus/place-block/...), but a
    // server-generated URL (Url::toString()) already includes the base path
    // (e.g. /web/lb-plus/edit/...). Strip a leading occurrence of whatever
    // Drupal.url() would prepend so it is never doubled (e.g. /web/web/...).
    const basePath = Drupal.url('');
    const relativePath = url.pathname.startsWith(basePath)
      ? url.pathname.slice(basePath.length)
      : url.pathname.slice(1);
    return Drupal.url(`${relativePath}${url.search}`);
  }

  static dialog = (settings) => {

    const ajaxConfig = {
      url: settings.url,
      event: 'click',
      progress: {
        type: 'fullscreen',
        message: settings.message ?? Drupal.t('Loading...'),
      },
      dialogType: 'dialog',
      dialog: {
        width: settings.width ?? 600,
        height: 'auto',
        target: 'layout-builder-modal',
        autoResize: true,
        modal: true,
      }
    };

    let ajax = Drupal.NavigationPlus.ModePluginBase.ajax(ajaxConfig);
    ajax.execute();
  }

}

Drupal.NavigationPlus = Drupal.NavigationPlus || {};
Drupal.NavigationPlus.ModePluginBase = ModePluginBase;
