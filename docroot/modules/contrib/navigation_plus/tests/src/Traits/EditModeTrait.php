<?php

declare(strict_types=1);

namespace Drupal\Tests\navigation_plus\Traits;

use Drupal\Core\Url;

/**
 * Drives navigation_plus's Edit Mode, tools, and hotkeys in a browser test.
 *
 * navigation_plus is the UI framework the rest of the Plus Suite plugs into, so
 * almost every page-builder behavior test first has to get a page into Edit
 * Mode and activate a tool. This trait gathers those shared moves so each test
 * does not re-copy them. It is meant for a WebDriverTestBase: the methods rely
 * on getSession(), assertJsCondition(), and drupalGet() from the using class.
 *
 * There are two ways into Edit Mode and they are NOT equivalent in the JS they
 * load, so both are provided:
 * - enterEditMode() drives the mode manager in the live JS runtime (EnableMode).
 *   It reliably activates Edit Mode and the keydown hotkey listener, but the
 *   toolbar it renders registers only the pointer and edit_plus tools; lb_plus's
 *   tools are absent, so flows that need a tool's JS library (e.g. the Layout
 *   tool's LBPlusEditLayout callbacks) cannot use it.
 * - enterEditModeViaCookies() reproduces the server-rendered cookie path a real
 *   landing_page takes (navigation_plus's InitialMode subscriber). It renders the
 *   full Edit Mode toolbar, which is what attaches every applicable tool's JS
 *   library, but does not reliably activate Edit Mode in the JS runtime on a
 *   cold load. Tool-library-dependent flows need this entry; live-JS flows (like
 *   the hotkey listener) need the other.
 */
trait EditModeTrait {

  /**
   * Waits for the page-builder JS to load, then drives Edit Mode on.
   *
   * The editing UI is delivered as deferred ES modules and a bundled edit-mode
   * app that load after Drupal's first attachBehaviors(), so a fresh page load
   * is not yet "in" Edit Mode even with the cookie set. This waits for the mode
   * manager to register, then drives Edit Mode on through it (the deterministic
   * equivalent of a user clicking the Edit Mode toggle). EnableMode() calls the
   * mode's enable(), which AJAX-reloads the entity with editing attribution
   * applied and, once that reload resolves, adds the html.edit_mode class and
   * enables hotkeys. Waiting on that class is therefore the signal that Edit
   * Mode is fully entered and the editing markup is in place.
   */
  protected function enterEditMode(): void {
    $session = $this->getSession();

    // Wait for the deferred modules to register the navigation_plus managers.
    $session->wait(20000, "window.Drupal && Drupal.NavigationPlus && Drupal.NavigationPlus.ModeManager && typeof Drupal.NavigationPlus.ModeManager.getPlugin === 'function'");

    // Enter Edit Mode through the mode manager (reveals the chrome, sets the
    // cookie, and AJAX-reloads the entity with editing attribution).
    $session->executeScript("Drupal.behaviors.NavigationPlusModes.EnableMode(Drupal.NavigationPlus.ModeManager.getPlugin('edit'));");

    // The edit_mode class is added only after the reload resolves, so it is the
    // signal that Edit Mode is fully entered and the editing markup is in place.
    $this->assertJsCondition("document.documentElement.classList.contains('edit_mode')", 20000);
  }

  /**
   * Enters Edit Mode via the server-rendered cookie path.
   *
   * Reproduces how navigation_plus's InitialMode subscriber starts a real
   * landing_page: it writes path-scoped navigationMode=edit and activeTool
   * cookies onto the post-creation redirect, and the next render of the page
   * builds the full Edit Mode chrome server-side. Setting those cookies and
   * re-requesting the page is the faithful equivalent.
   *
   * Unlike enterEditMode(), this renders the full Edit Mode toolbar, which is
   * what attaches each applicable tool's JS library (Edit::buildToolbar() calls
   * every applicable tool's addAttachments()). Flows that depend on a tool's JS
   * library, such as lb_plus's Layout tool callbacks, must enter this way.
   *
   * The session must already be on the site's domain (e.g. after drupalLogin()
   * or a prior drupalGet()) so the cookies can be set; the caller is expected to
   * have navigated at least once before calling this.
   *
   * @param \Drupal\Core\Url|string $url
   *   The page to render in Edit Mode.
   * @param string $tool
   *   The navigation_plus tool plugin id to start active (e.g. 'place_block').
   */
  protected function enterEditModeViaCookies(Url|string $url, string $tool): void {
    $session = $this->getSession();
    $session->setCookie('navigationMode', 'edit');
    $session->setCookie('activeTool', $tool);
    $this->drupalGet($url);
  }

  /**
   * Activates a navigation_plus tool in the current Edit Mode session.
   *
   * @param string $tool
   *   The navigation_plus tool plugin id to activate (e.g. 'edit_plus').
   */
  protected function activateTool(string $tool): void {
    $session = $this->getSession();
    $session->executeScript("Drupal.NavigationPlus.ModeManager.getPlugin('edit').activateTool('" . $tool . "');");
    $this->assertJsCondition("Drupal.NavigationPlus.getCookieValue('activeTool') === '" . $tool . "'");
  }

  /**
   * Dispatches a single keydown for a tool hotkey.
   *
   * Fires the exact event navigation_plus's hotkey behavior listens for
   * (a modifier-free keydown on document, matched by e.key against
   * drupalSettings.navigationPlus.hotKeys), which is the real input path a
   * user's keypress runs. WebDriver's own key synthesis depends on element focus
   * and does not reliably reach a document-level listener, so the event is
   * dispatched directly.
   *
   * @param string $key
   *   The key to press (e.g. 'p' for pointer, 'c' for edit_plus).
   */
  protected function pressHotkey(string $key): void {
    $this->getSession()->executeScript(
      "document.dispatchEvent(new KeyboardEvent('keydown', { key: '$key', bubbles: true, cancelable: true }));"
    );
  }

}
