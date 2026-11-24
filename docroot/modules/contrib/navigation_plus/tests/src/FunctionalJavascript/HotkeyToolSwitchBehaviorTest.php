<?php

declare(strict_types=1);

namespace Drupal\Tests\navigation_plus\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use Drupal\FunctionalTests\Core\Recipe\RecipeTestTrait;
use Drupal\Tests\navigation_plus\Traits\EditModeTrait;
use Drupal\node\Entity\Node;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Drives navigation_plus's hotkey-driven tool switching on a real page.
 *
 * navigation_plus is the UI framework the rest of the Plus Suite plugs into:
 * a mode system, a tool system, and the chrome (toolbar, sidebars, top bar) that
 * hosts them. The suite-wide PlusSuiteBehaviorTest already exercises a lot of
 * that framework from the recipe namespace, namely the Edit Mode toggle's
 * enable/persist/disable cycle and the server-rendered registration of a
 * contributed tool into the toolbar. What nothing exercises is the hotkey system
 * (a headline feature: per-tool keyboard shortcuts) or tool *switching* between
 * an already-registered set of tools. That is the gap this test fills.
 *
 * The scenario is deliberately cross-module: it switches by hotkey between
 * navigation_plus's own 'pointer' tool ('p') and edit_plus's 'edit_plus' tool
 * ('c'). A keypress dispatching to a tool owned by a different module, with the
 * active-tool cookie and the toolbar's active button both following, is exactly
 * what navigation_plus exists to provide: a framework that routes input to
 * whichever module contributed the tool. (Those two are the tools the JS-entry
 * path registers; lb_plus's tools need the server-rendered cookie path, which
 * does not reliably activate Edit Mode in the JS runtime on a cold load, so it
 * is unsuitable for a hotkey test that must drive live JS.)
 *
 * To get the real content model and the inline-editing surface it applies the
 * drupal/plus_suite base recipe as its fixture, the same composition a real site
 * receives. navigation_plus pulls the recipe in through its require-dev, the
 * point of the per-module test harness: a contributor's merge request can apply
 * the real recipe and exercise the real edit_plus_non_lb_node bundle (whose
 * toolbar registers the edit_plus tool) instead of a synthetic fixture.
 * navigation_plus is a page-builder module, so it requires the base plus_suite,
 * not the AI superset.
 *
 * One fixture, one scenario. A full site install plus a recipe apply in setUp()
 * is by far the most expensive part of a run (the framework installs and tears
 * down per method), so all behavior lives in the single test method.
 *
 * @group navigation_plus
 */
#[Group('navigation_plus')]
#[RunTestsInSeparateProcesses]
class HotkeyToolSwitchBehaviorTest extends WebDriverTestBase {

  use RecipeTestTrait;
  use EditModeTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   *
   * The Plus Suite is designed to be applied on top of a standard Drupal site,
   * not a barebones one (e.g. edit_plus relies on the standard node Body field
   * storage already existing). The 'standard' profile is the faithful fixture,
   * the same starting point a real site gives the recipe.
   */
  protected $profile = 'standard';

  /**
   * {@inheritdoc}
   *
   * Inherited from the Plus Suite base recipe: its config was exported from a
   * real site where Drupal coerces scalars at runtime, so a few values are
   * stored with a type that does not match their config schema. These are
   * harmless in production (the schema checker is off there) but abort recipe
   * application under the checker that tests enable by default. This is a
   * behavior test, not a config schema audit, so the checker is disabled here,
   * matching the Plus Suite recipe tests.
   */
  // phpcs:ignore DrupalPractice.Objects.StrictSchemaDisabled.StrictConfigSchema
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // The drupal/plus_suite recipe is a require-dev dependency, so Composer
    // installs it as a sibling of the Drupal root: <project>/recipes/. Its
    // recipe.yml includes resolve from web/ to that same recipes/ directory, so
    // applying it here is the exact composition a real `drush recipe
    // recipes/plus_suite` runs. (A successful apply is itself the first
    // assertion: the whole stack installs cleanly on a fresh standard site.)
    $recipe = dirname(\Drupal::root()) . '/recipes/plus_suite';
    $this->assertDirectoryExists(
      $recipe,
      'The plus_suite recipe must be installed (require-dev) to run this test.',
    );
    $this->applyRecipe($recipe);
  }

  /**
   * A tool hotkey switches the active tool, across module boundaries.
   *
   * One fixture (the applied base recipe) drives navigation_plus's hotkey and
   * tool systems end to end:
   * - Edit Mode + hotkeys: a node is opened in Edit Mode through the mode
   *   manager (the JS-entry path, which reliably activates Edit Mode in the JS
   *   runtime and enables the keydown hotkey listener). The hotkey map
   *   (drupalSettings.navigationPlus.hotKeys) is populated from each applicable
   *   tool's hot_key attribute.
   * - Baseline: the Change tool (edit_plus) is activated, so it is the active
   *   tool and its toolbar button carries the active state.
   * - Hotkey to navigation_plus's own tool: pressing 'p' (pointer's hot_key)
   *   routes through navigation_plus's keydown handler to changeTool, so the
   *   active-tool cookie becomes pointer and the pointer toolbar button becomes
   *   active while edit_plus's clears.
   * - Hotkey to a contributed tool: pressing 'c' (edit_plus's hot_key) switches
   *   to a tool owned by a different module, proving the handler is general and
   *   routes across module boundaries, not a one-way jump.
   */
  public function testHotkeySwitchesActiveTool(): void {
    $account = $this->drupalCreateUser([], NULL, TRUE);
    $this->drupalLogin($account);

    $assert_session = $this->assertSession();

    // The edit_plus_non_lb_node 'node' type registers both navigation_plus's
    // pointer tool and edit_plus's Change tool in its Edit Mode toolbar: the
    // two-tool surface this hotkey test switches between.
    $node = Node::create([
      'type' => 'node',
      'title' => 'Hotkey tool-switching test node',
      'body' => [
        'value' => 'Body text.',
        'format' => 'full_html',
      ],
    ]);
    $node->save();

    $this->drupalGet($node->toUrl());
    $this->enterEditMode();

    // The keydown listener is attached when Edit Mode enables hotkeys (via the
    // Redux store). Wait for the live handler before dispatching, so the single
    // synthetic keypress is not lost to a race with the deferred bundle.
    $this->assertJsCondition(
      "window.Drupal && Drupal.behaviors.Hotkeys && typeof Drupal.behaviors.Hotkeys.onKeyDown === 'function'",
      20000,
    );

    // The hotkey map is rendered server-side from the applicable tools' hot_key
    // attributes. Asserting it carries both keys confirms both tools registered
    // (and gives the keypresses below something to match); a missing key would
    // mean the toolbar did not register the tool, not a hotkey bug.
    $this->assertJsCondition(
      "drupalSettings.navigationPlus && drupalSettings.navigationPlus.hotKeys && drupalSettings.navigationPlus.hotKeys.pointer === 'p' && drupalSettings.navigationPlus.hotKeys.edit_plus === 'c'",
      20000,
    );

    // Baseline: activate the Change tool through the mode manager (the proven,
    // deterministic path), so the starting active tool is known.
    $this->activateTool('edit_plus');
    $this->assertTrue(
      $assert_session->elementExists('css', '#navigation-plus-edit [data-tool="edit_plus"]')->hasClass('active'),
      'The Change tool button is active before any hotkey is pressed.',
    );

    // Press 'p': navigation_plus's keydown handler matches it to its own pointer
    // tool and routes through changeTool, switching the active tool.
    $this->pressHotkey('p');
    $this->assertJsCondition("Drupal.NavigationPlus.getCookieValue('activeTool') === 'pointer'", 20000);
    $this->assertTrue(
      $assert_session->elementExists('css', '#navigation-plus-edit [data-tool="pointer"]')->hasClass('active'),
      'Pressing the pointer hotkey activated the pointer tool.',
    );
    $this->assertFalse(
      $assert_session->elementExists('css', '#navigation-plus-edit [data-tool="edit_plus"]')->hasClass('active'),
      'Switching tools cleared the Change tool button\'s active state.',
    );

    // Press 'c': the same handler switches to edit_plus's Change tool, a tool
    // owned by a different module, proving the routing crosses module boundaries
    // rather than being a one-way jump.
    $this->pressHotkey('c');
    $this->assertJsCondition("Drupal.NavigationPlus.getCookieValue('activeTool') === 'edit_plus'", 20000);
    $this->assertTrue(
      $assert_session->elementExists('css', '#navigation-plus-edit [data-tool="edit_plus"]')->hasClass('active'),
      'Pressing the Change tool hotkey switched the active tool back to edit_plus.',
    );
  }

}
