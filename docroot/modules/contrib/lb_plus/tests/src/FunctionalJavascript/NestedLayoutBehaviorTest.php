<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use Drupal\FunctionalTests\Core\Recipe\RecipeTestTrait;
use Drupal\Tests\lb_plus\Traits\PlaceBlockTrait;
use Drupal\Tests\navigation_plus\Traits\EditModeTrait;
use Drupal\node\Entity\Node;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Drives lb_plus's nested-layout pipeline on a real, page-built page.
 *
 * The defining capability of lb_plus is nested layouts: layouts inside layouts,
 * via "layout blocks" (block_content entities whose own display runs Layout
 * Builder). The module's large Unit/Kernel suite already proves the nesting
 * data model in isolation, but it builds the tree synthetically
 * (createLayoutBlockComponent(...) hands the storage pre-made sections). What
 * nothing exercises is the real end-to-end pipeline in a browser: a user places
 * a layout block on a real page, drops into its inner layout, and places a
 * block one level deep, with the whole nested structure round-tripping through
 * the placement controllers, the NestedAwareSectionStorage, and tempstore_plus.
 * That is the gap this test fills, and it is lb_plus-specific: the suite-wide
 * PlusSuiteBehaviorTest only ever places at the root level.
 *
 * To get the real content model it applies the drupal/plus_suite base recipe as
 * its fixture, the same composition a real site receives. lb_plus pulls the
 * recipe in through its require-dev, which is the point of the per-module test
 * harness: a contributor's merge request can apply the real recipe and exercise
 * the real layout_block bundle (LB-enabled, allow_custom) instead of a synthetic
 * fixture. lb_plus is a page-builder module, so it requires the base
 * plus_suite, not the AI superset.
 *
 * One fixture, one scenario. A full site install plus a recipe apply in setUp()
 * is by far the most expensive part of a run (the framework installs and tears
 * down per method), so all behavior lives in the single test method.
 *
 * @group lb_plus
 */
#[Group('lb_plus')]
#[RunTestsInSeparateProcesses]
class NestedLayoutBehaviorTest extends WebDriverTestBase {

  use RecipeTestTrait;
  use EditModeTrait;
  use PlaceBlockTrait;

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
   * Building a layout inside a layout block round-trips through the real stack.
   *
   * One fixture (the applied base recipe) drives lb_plus's nested-layout pipeline
   * end to end:
   * - Page builder: a landing_page is opened in Edit Mode (the server-rendered
   *   cookie path, how the recipe starts a landing_page) and lb_plus places a
   *   layout block at the root, the recipe's LB-enabled layout_block bundle.
   * - Enter nested layout: because it is a layout block, placing it auto-opens
   *   the block's own inner layout for editing (an LBPlusEditLayout command), so
   *   editing focus moves one level deep. lb_plus resolves the block by UUID
   *   through the TreeIndex and renders its nested layout into its own container,
   *   keyed by the layout block's UUID.
   * - Nested placement: placing a block while the nested layout is active routes
   *   through the same placement controller with the layout block UUID in the
   *   destination, so the block lands inside the layout block, not at the root.
   *   The placed block renders inside the nested container, the visible proof
   *   that NestedAwareSectionStorage resolved the nested section list and the
   *   block bubbled into the layout block's configuration.
   * - tempstore_plus: the entire nested structure is staged in tempstore, not
   *   committed; the saved node, reloaded from storage, still has no layout
   *   override. (tempstore_plus owns bubbling-to-root on write, so a committed
   *   node would have carried the nested block; an empty override proves the
   *   work is staged, exactly as a real edit session leaves it before save.)
   */
  public function testBlockPlacedInsideLayoutBlock(): void {
    $account = $this->drupalCreateUser([], NULL, TRUE);
    $this->drupalLogin($account);

    $session = $this->getSession();
    $assert_session = $this->assertSession();

    // A real Layout Builder page, the surface lb_plus operates on.
    $node = Node::create([
      'type' => 'landing_page',
      'title' => 'Nested layout proof-of-concept landing page',
    ]);
    $node->save();
    $nid = (int) $node->id();

    // Enter Edit Mode the way the recipe starts a real landing_page: the
    // server-rendered cookie path (enterEditModeViaCookies). This path is
    // required for nested-layout editing, not just convenient: it renders the
    // full Edit Mode toolbar, which is what attaches each lb_plus tool's JS
    // library. The Layout tool library defines the LBPlusEditLayout /
    // LBPlusSetLayoutBuilderInactive callbacks that the nested-edit AJAX
    // responses invoke; the JS-entry path (enterEditMode) registers only the
    // pointer and edit_plus tools, so those callbacks would be undefined and the
    // nested-edit commands would abort. The first drupalGet establishes the
    // domain so the cookies can be set; the helper then sets them and re-renders.
    $this->drupalGet($node->toUrl());
    $this->enterEditModeViaCookies($node->toUrl(), 'place_block');

    // The layout-editing element publishes the tempstore section storage once it
    // has rendered in Edit Mode; the placement endpoint is keyed by it.
    $this->assertJsCondition(
      "typeof drupalSettings !== 'undefined' && drupalSettings['LB+'] && !!drupalSettings['LB+'].sectionStorage",
      20000,
    );

    // The landing page's layout is empty, so lb_plus renders its blank-page
    // prompt before anything is placed.
    $assert_session->waitForElement('css', '#lb-plus-blank-page');

    // Place a layout block at the root. Because it is a layout block, lb_plus's
    // placement response auto-opens the block's own inner layout for editing (an
    // LBPlusEditLayout command), so editing focus moves one level deep and the
    // edited layout block's UUID is published as drupalSettings['LB+'].active.
    // With the Layout tool library loaded (SSR toolbar), that chained command
    // runs for real: this is the genuine "place a layout block, drop into
    // editing it" UX, not a simulation. Waiting on .active is the deterministic
    // signal the nested edit context is live, and the way to learn the layout
    // block's UUID without racing the DOM swap.
    $this->placeBlockViaTool('inline_block:layout_block');
    $this->assertJsCondition(
      "drupalSettings['LB+'] && typeof drupalSettings['LB+'].active === 'string' && drupalSettings['LB+'].active.length > 0",
      20000,
    );
    $layout_block_uuid = $session->evaluateScript("drupalSettings['LB+'].active");
    $this->assertNotEmpty(
      $layout_block_uuid,
      'Placing a layout block opened its nested layout for editing.',
    );

    // The nested layout builder UI renders into its own container, keyed by the
    // layout block's UUID. Its presence is lb_plus resolving the layout block's
    // nested section storage and rendering an editable layout one level deep.
    $nested = $assert_session->waitForElement('css', "[data-nested-storage-uuid='$layout_block_uuid']");
    $this->assertNotNull(
      $nested,
      'lb_plus rendered the nested layout builder UI for the layout block.',
    );

    // Place a basic block INSIDE the layout block. The destination carries the
    // layout block UUID, so the placement controller resolves the layout
    // block's own (empty) section list, creates a section there, and inserts
    // the block one level deep, rather than at the root.
    $this->placeBlockViaTool('inline_block:basic', $layout_block_uuid);

    // The headline: a block rendered inside the layout block's nested layout.
    // It appears within the nested container (not at the root), which only
    // happens if NestedAwareSectionStorage resolved the nested section list and
    // the placement bubbled into the layout block's configuration.
    $nested_block = $assert_session->waitForElement(
      'css',
      "[data-nested-storage-uuid='$layout_block_uuid'] [data-block-uuid]",
    );
    $this->assertNotNull(
      $nested_block,
      'lb_plus rendered the placed block inside the layout block, building a layout within a layout.',
    );

    // tempstore_plus: the whole nested structure is staged in tempstore, not
    // committed. The saved node, loaded fresh from storage, still has no layout
    // override, so nothing leaked to the persisted entity before an explicit
    // save.
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $storage->resetCache([$nid]);
    $saved = $storage->load($nid);
    $this->assertTrue(
      $saved->get('layout_builder__layout')->isEmpty(),
      'The nested layout is staged in tempstore, not committed to the node.',
    );
  }

}
