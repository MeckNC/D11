<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_moderation_bar\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_moderation_bar\Plugin\TopBarItem\MeckPageContext;
use Drupal\meck_moderation_bar\Plugin\TopBarItem\ModerationStatus;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\content_moderation\Traits\ContentModerationTestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * The Meck moderation bar top bar item.
 *
 * @group meck_moderation_bar
 */
#[Group('meck_moderation_bar')]
#[RunTestsInSeparateProcesses]
class ModerationStatusTest extends KernelTestBase {

  use ContentModerationTestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'node', 'field', 'text', 'filter', 'file', 'block',
    'workflows', 'content_moderation', 'layout_discovery', 'layout_builder',
    'navigation', 'moderation_sidebar', 'meck_moderation_bar',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('content_moderation_state');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'filter', 'node', 'content_moderation']);
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $workflow = $this->createEditorialWorkflow();
    $workflow->getTypePlugin()->addEntityTypeAndBundle('node', 'page');
    $workflow->save();
    // User 1 is created first so the test user is a normal editor.
    $this->createUser();
  }

  /**
   * Renders the item for a path as a user with the given permissions.
   */
  protected function renderItem(string $path, array $permissions, string $plugin_id = 'meck_moderation_status'): string {
    $this->setCurrentUser($this->createUser($permissions));
    $request = Request::create($path);
    $attributes = \Drupal::service('router.no_access_checks')->matchRequest($request);
    $request->attributes->add($attributes);
    \Drupal::requestStack()->push($request);
    \Drupal::service('current_route_match')->resetRouteMatch();
    $plugin = \Drupal::service('plugin.manager.top_bar_item')->createInstance($plugin_id);
    $this->assertInstanceOf($plugin_id === 'page_context' ? MeckPageContext::class : ModerationStatus::class, $plugin);
    $build = $plugin->build();
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    \Drupal::requestStack()->pop();
    return $html;
  }

  /**
   * Published page with a newer draft: draft link, state, sidebar link.
   */
  public function testDraftAvailable(): void {
    $node = Node::create(['type' => 'page', 'title' => 'Home', 'moderation_state' => 'published']);
    $node->save();
    $node->set('moderation_state', 'draft');
    $node->setNewRevision(TRUE);
    $node->save();

    $permissions = ['access content', 'view latest version', 'view any unpublished content', 'use moderation sidebar', 'use editorial transition publish'];
    $html = $this->renderItem('/node/' . $node->id(), $permissions);
    $this->assertStringNotContainsString('Draft available', $html, 'Now the red badge beside the status.');
    $this->assertStringContainsString('State: Draft', $html);

    // 1.1.0: green "Published" and a red "Draft available" linking to it.
    $context = $this->renderItem('/node/' . $node->id(), $permissions, 'page_context');
    $this->assertMatchesRegularExpression('/>\s*Published\s*</', $context);
    $this->assertStringNotContainsString('(Draft available)', $context);
    $this->assertStringContainsString('class="meck-draft-badge"', $context);
    $this->assertStringContainsString('/node/' . $node->id() . '/latest', $context);
    // Without permission to see drafts: no red badge.
    $context = $this->renderItem('/node/' . $node->id(), ['access content'], 'page_context');
    $this->assertStringNotContainsString('meck-draft-badge', $context);
    $this->assertStringContainsString('/moderation-sidebar/node/' . $node->id() . '/latest', $html);
    $this->assertStringContainsString('data-dialog-renderer="off_canvas"', $html);

    $html = $this->renderItem('/node/' . $node->id() . '/latest', $permissions);
    $this->assertStringContainsString('View published', $html);
    $this->assertStringNotContainsString('Draft available', $html);
  }

  /**
   * No draft: state only. No sidebar permission: no state button.
   */
  public function testNoDraftAndPermissions(): void {
    $node = Node::create(['type' => 'page', 'title' => 'About', 'moderation_state' => 'published']);
    $node->save();

    $html = $this->renderItem('/node/' . $node->id(), ['access content', 'use moderation sidebar']);
    $this->assertStringNotContainsString('Draft available', $html);
    $this->assertStringNotContainsString('meck-draft-badge', $this->renderItem('/node/' . $node->id(), ['access content', 'view latest version'], 'page_context'));
    $this->assertStringContainsString('State: Published', $html);

    $html = $this->renderItem('/node/' . $node->id(), ['access content']);
    $this->assertStringNotContainsString('State:', $html);
  }

  /**
   * Layout Builder: state shown, and the unsaved badge while edits are pending.
   */
  public function testLayoutBuilderUnsavedChanges(): void {
    $this->installConfig(['layout_builder']);
    \Drupal\layout_builder\Entity\LayoutBuilderEntityViewDisplay::load('node.page.default')
      ?? \Drupal\layout_builder\Entity\LayoutBuilderEntityViewDisplay::create([
        'targetEntityType' => 'node',
        'bundle' => 'page',
        'mode' => 'default',
        'status' => TRUE,
      ])->save();
    $display = \Drupal\layout_builder\Entity\LayoutBuilderEntityViewDisplay::load('node.page.default');
    $display->enableLayoutBuilder()->setOverridable()->save();
    \Drupal::service('router.builder')->rebuild();

    $node = Node::create(['type' => 'page', 'title' => 'Home', 'moderation_state' => 'published']);
    $node->save();
    $permissions = ['access content', 'use moderation sidebar', 'configure any layout', 'configure editable page node layout overrides'];

    $html = $this->renderItem('/node/' . $node->id() . '/layout', $permissions);
    $this->assertStringContainsString('State: Published', $html);
    $this->assertStringContainsString('Save the layout first', $html);
    $this->assertStringNotContainsString('Unsaved layout changes', $html);

    // Put the layout into the tempstore, as an edit in the UI does.
    $storage = \Drupal::service('plugin.manager.layout_builder.section_storage')->load('overrides', [
      'entity' => \Drupal\Core\Plugin\Context\EntityContext::fromEntity($node),
    ]);
    foreach ($storage->getDefaultSectionStorage()->getSections() as $section) {
      $storage->appendSection($section);
    }
    \Drupal::service('layout_builder.tempstore_repository')->set($storage);

    // 1.1.1: an unchanged copy (what opening Layout Builder makes) is not
    // an unsaved change.
    $html = $this->renderItem('/node/' . $node->id() . '/layout', $permissions);
    $this->assertStringNotContainsString('Unsaved layout changes', $html);

    // A real edit is.
    $storage->appendSection(new \Drupal\layout_builder\Section('layout_onecol'));
    \Drupal::service('layout_builder.tempstore_repository')->set($storage);
    $html = $this->renderItem('/node/' . $node->id() . '/layout', $permissions);
    $this->assertStringContainsString('Unsaved layout changes', $html);
  }

}
