/**
 * @file
 * The Meck tools in Layout Builder Plus's editing toolbar.
 *
 * - Move up/down: keeps every Meck section bar shown while the tool is on.
 * - Export sections, Import from file: open the export or import screen
 *   for this page (the same links as the top bar buttons). The pointer tool
 *   is made the active tool first, so coming back does not reopen them.
 * - Duplicate: Layout Builder Plus's Duplicate tool also gets a section
 *   indicator, "Duplicate section", using the Meck section bar's signed link.
 */
(($, Drupal, drupalSettings) => {
  const register = () => {
    const NP = Drupal.NavigationPlus;
    if (!NP || !NP.ToolPluginBase || !NP.ToolManager) {
      return false;
    }

    class MeckMoveToolPlugin extends NP.ToolPluginBase {
      id = 'meck_move';

      enable() {
        document.body.classList.add('meck-lb-pin-bars');
        return super.enable();
      }

      disable(editModeDisabled = false) {
        document.body.classList.remove('meck-lb-pin-bars');
        return super.disable(editModeDisabled);
      }
    }

    const open = (linkId) => {
      const link = document.getElementById(linkId);
      if (!link || !link.href) {
        return Promise.resolve();
      }
      document.cookie = 'activeTool=pointer; path=/';
      window.location.assign(link.href);
      return Promise.resolve();
    };

    class MeckExportToolPlugin extends NP.ToolPluginBase {
      id = 'meck_export';

      enable() {
        return open('meck-layouts-export');
      }

      disable() {
        return Promise.resolve();
      }
    }

    class MeckImportToolPlugin extends NP.ToolPluginBase {
      id = 'meck_import';

      enable() {
        return open('meck-layouts-import');
      }

      disable() {
        return Promise.resolve();
      }
    }

    NP.ToolManager.registerPlugin(new MeckMoveToolPlugin());
    NP.ToolManager.registerPlugin(new MeckExportToolPlugin());
    NP.ToolManager.registerPlugin(new MeckImportToolPlugin());
    return true;
  };

  const addDuplicateSection = () => {
    if (typeof window.getToolIndicatorConfigs !== 'function' || typeof window.registerToolIndicatorConfig !== 'function') {
      return false;
    }
    const configs = (window.getToolIndicatorConfigs('duplicate') || []).filter((c) => c.type !== 'section');
    const icon = drupalSettings.navigationPlus?.toolIndicators?.icons?.duplicate ?? null;
    configs.push({
      type: 'section',
      icon: icon ? { section: icon.block ?? icon.section ?? null } : null,
      handlers: {
        onClick: (event) => {
          const section = event.target.closest('.layout-builder__section');
          const button = section?.querySelector(':scope > [data-meck-lb-secbar] [data-meck-lb-action="duplicate"]');
          if (button) {
            button.click();
          }
        },
      },
    });
    window.registerToolIndicatorConfig('duplicate', configs);
    return true;
  };

  const start = () => {
    register();
    addDuplicateSection();
  };
  if (Drupal.NavigationPlus?.ToolManager) {
    start();
  }
  else {
    window.addEventListener('NavigationPlus.RegisterToolPlugin', start, { once: true });
  }
})(jQuery, Drupal, drupalSettings);
