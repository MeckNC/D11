<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_text\Kernel;

use Drupal\Core\Plugin\Context\ContextDefinition;
use Drupal\Core\Plugin\Context\Context;
use Drupal\Core\Plugin\Context\EntityContext;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Form\FormState;
use Drupal\Core\Form\FormInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\meck_text\WidthUpdater;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;

/**
 * Saved Text blocks go to 100% everywhere except on news (1.3.0).
 *
 * @group meck_text
 */
#[Group('meck_text')]
class WidthUpdaterTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'filter', 'block'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'filter', 'node', 'user']);
    \Drupal::service('theme_installer')->install(['stark']);
    \Drupal::service('module_installer')->install(['meck_text']);
    $this->container = \Drupal::getContainer();
    foreach (['page', 'news', 'meck_news'] as $type) {
      NodeType::create(['type' => $type, 'name' => $type])->save();
      EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => $type, 'mode' => 'default', 'status' => TRUE])
        ->enableLayoutBuilder()->setOverridable()->save();
    }
  }

  /**
   * A section with one block per width ('' saves none).
   */
  private function section(): Section {
    $section = new Section('layout_onecol');
    foreach (['', 'reading', '100', '75', '50'] as $width) {
      $data = ['text' => ['value' => '<p>x</p>', 'format' => 'plain_text']] + ($width === '' ? [] : ['width' => $width]);
      $section->appendComponent(new SectionComponent("w$width", 'content', ['id' => 'meck_text', 'provider' => 'meck_text', 'data' => $data]));
    }
    $section->appendComponent(new SectionComponent('other', 'content', ['id' => 'system_powered_by_block']));
    return $section;
  }

  /**
   * The saved widths of a list of sections.
   */
  private function widths(array $sections): array {
    $widths = [];
    foreach ($sections[0]->getComponents() as $uuid => $component) {
      $configuration = $component->get('configuration');
      if ($configuration['id'] === 'meck_text') {
        $widths[$uuid] = $configuration['data']['width'] ?? '';
      }
    }
    return $widths;
  }

  /**
   * Pages, drafts and default layouts change; news does not.
   */
  public function testUpdate(): void {
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $nodes = [];
    foreach (['page', 'news', 'meck_news'] as $type) {
      $nodes[$type] = Node::create(['type' => $type, 'title' => $type, 'changed' => 1000, 'layout_builder__layout' => [$this->section()]]);
      $nodes[$type]->save();
    }
    $display = EntityViewDisplay::load('node.page.default');
    $display->removeAllSections()->appendSection($this->section())->save();
    // A draft newer than the published page.
    $draft = $storage->createRevision($nodes['page'], FALSE);
    $draft->set('layout_builder__layout', [$this->section()]);
    $draft->save();
    $revisions = (int) $storage->getQuery()->allRevisions()->accessCheck(FALSE)->count()->execute();

    $sandbox = [];
    do {
      WidthUpdater::run($sandbox);
    } while ($sandbox['#finished'] < 1);
    $storage->resetCache();

    $full = ['w' => '100', 'wreading' => '100', 'w100' => '100', 'w75' => '100', 'w50' => '100'];
    $kept = ['w' => 'reading', 'wreading' => 'reading', 'w100' => '100', 'w75' => '75', 'w50' => '50'];
    $page = $storage->load($nodes['page']->id());
    $this->assertSame($full, $this->widths($page->get('layout_builder__layout')->getSections()));
    $this->assertSame('1000', (string) $page->getChangedTime());
    $this->assertSame($full, $this->widths($storage->loadRevision($draft->getRevisionId())->get('layout_builder__layout')->getSections()));
    $this->assertSame($full, $this->widths(EntityViewDisplay::load('node.page.default')->getSections()));
    foreach (['news', 'meck_news'] as $type) {
      $this->assertSame($kept, $this->widths($storage->load($nodes[$type]->id())->get('layout_builder__layout')->getSections()), $type);
    }
    // No new revisions, the draft is still a draft, old widths are kept.
    $this->assertSame($revisions, (int) $storage->getQuery()->allRevisions()->accessCheck(FALSE)->count()->execute());
    $this->assertNotEquals($draft->getRevisionId(), $page->getRevisionId());
    $record = \Drupal::keyValue(WidthUpdater::RECORD)->get('node:' . $page->id() . ':' . $page->getRevisionId());
    $this->assertSame(['w' => '', 'wreading' => 'reading', 'w75' => '75', 'w50' => '50'], $record);
    // Running again changes nothing.
    $sandbox = [];
    $this->assertStringContainsString(' 0 saved', WidthUpdater::run($sandbox));
  }

  /**
   * A new block starts at 100%, on news at 75%.
   */
  public function testNewBlock(): void {
    $manager = \Drupal::service('plugin.manager.layout_builder.section_storage');
    foreach (['page' => '100', 'news' => '75', 'meck_news' => '75'] as $type => $width) {
      $node = Node::create(['type' => $type, 'title' => $type]);
      $node->save();
      $contexts = [
        'entity' => EntityContext::fromEntity($node),
        'view_mode' => new Context(new ContextDefinition('string'), 'default'),
      ];
      $storage = $manager->load('overrides', $contexts);
      $form_state = (new FormState())->setFormObject(new TestLayoutForm($storage));
      $block = \Drupal::service('plugin.manager.block')->createInstance('meck_text', []);
      $this->assertSame($width, $block->blockForm([], $form_state)['layout']['width']['#default_value'], $type);
    }
  }

}

/**
 * A form that edits a layout.
 */
class TestLayoutForm implements FormInterface {

  public function __construct(private readonly SectionStorageInterface $storage) {}

  /**
   * The layout edited.
   */
  public function getSectionStorage(): SectionStorageInterface {
    return $this->storage;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_text_test_layout_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {}

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {}

}
