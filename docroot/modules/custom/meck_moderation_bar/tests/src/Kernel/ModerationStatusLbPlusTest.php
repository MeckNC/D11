<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_moderation_bar\Kernel;

use Drupal\Core\Plugin\Context\EntityContext;
use Drupal\layout_builder\Entity\LayoutBuilderEntityViewDisplay;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\lb_plus\SectionStorage\NestedAwareOverridesSectionStorage;
use Drupal\node\Entity\Node;
use PHPUnit\Framework\Attributes\Group;

/**
 * The same checks with Layout Builder Plus on, as on the Meck sites (1.1.2).
 *
 * Layout Builder Plus swaps in NestedAwareOverridesSectionStorage, which is
 * not core's OverridesSectionStorage class; 1.1.1 then said "Unsaved layout
 * changes" whenever Layout Builder was open.
 *
 * @group meck_moderation_bar
 */
#[Group('meck_moderation_bar')]
class ModerationStatusLbPlusTest extends ModerationStatusTest {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'node', 'field', 'text', 'filter', 'file', 'block',
    'workflows', 'content_moderation', 'layout_discovery', 'layout_builder',
    'navigation', 'moderation_sidebar', 'meck_moderation_bar',
    'twig_events', 'tempstore_plus', 'navigation_plus', 'lb_plus',
  ];

  /**
   * Opening a saved layout is not an unsaved change; an edit is.
   */
  public function testOpenSavedLayout(): void {
    $this->installConfig(['layout_builder']);
    $display = LayoutBuilderEntityViewDisplay::load('node.page.default') ?? LayoutBuilderEntityViewDisplay::create([
      'targetEntityType' => 'node',
      'bundle' => 'page',
      'mode' => 'default',
      'status' => TRUE,
    ]);
    $display->enableLayoutBuilder()->setOverridable()->save();
    \Drupal::service('router.builder')->rebuild();

    // A page whose layout was saved before Layout Builder Plus gave its
    // sections ids.
    $node = Node::create([
      'type' => 'page',
      'title' => 'Home',
      'moderation_state' => 'published',
      OverridesSectionStorage::FIELD_NAME => [['section' => new Section('layout_onecol')], ['section' => new Section('layout_twocol_section')]],
    ]);
    $node->save();
    $permissions = ['access content', 'use moderation sidebar', 'configure any layout', 'configure editable page node layout overrides'];

    // Open it as Layout Builder Plus does: copy it to the tempstore (core's
    // PrepareLayout), read it back (Layout Builder Plus wraps it there, and
    // that is what the route holds), give its sections ids and keep them.
    $tempstore = \Drupal::service('layout_builder.tempstore_repository');
    $tempstore->set(\Drupal::service('plugin.manager.layout_builder.section_storage')->load('overrides', [
      'entity' => EntityContext::fromEntity($node),
    ]));
    $storage = $tempstore->get(\Drupal::service('plugin.manager.layout_builder.section_storage')->load('overrides', [
      'entity' => EntityContext::fromEntity($node),
    ]));
    $this->assertInstanceOf(NestedAwareOverridesSectionStorage::class, $storage);
    $this->assertNotInstanceOf(OverridesSectionStorage::class, $storage, 'Why 1.1.1 missed it.');
    $storage->getTreeIndex();
    $this->assertNotEmpty($storage->getSection(0)->getThirdPartySetting('lb_plus', 'uuid'));
    $tempstore->set($storage);

    $html = $this->renderItem('/node/' . $node->id() . '/layout', $permissions);
    $this->assertStringContainsString('State: Published', $html);
    $this->assertStringNotContainsString('Unsaved layout changes', $html);

    // A real edit is.
    $storage->removeSection(1);
    $tempstore->set($storage);
    $html = $this->renderItem('/node/' . $node->id() . '/layout', $permissions);
    $this->assertStringContainsString('Unsaved layout changes', $html);
  }

}
