<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Kernel;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;

/**
 * Discovery, render, schema-valid saving and the Meck page title.
 *
 * @group meck_layouts
 */
#[Group('meck_layouts')]
class MeckLayoutsKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'filter', 'block'];

  /**
   * The six Meck sections and their Datum region names.
   */
  const LAYOUTS = [
    'meck_full_width' => ['column_one'],
    'meck_one_column' => ['column_one'],
    'meck_two_column' => ['column_one', 'column_two'],
    'meck_three_column' => ['column_one', 'column_two', 'column_three'],
    'meck_four_column' => ['column_one', 'column_two', 'column_three', 'column_four'],
    'meck_card_container' => ['row_one', 'row_two', 'row_three'],
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installConfig(['system', 'filter', 'node']);
    \Drupal::service('module_installer')->install(['meck_layouts']);
    $this->container = \Drupal::getContainer();
    NodeType::create(['type' => 'article', 'name' => 'Article'])->save();
  }

  /**
   * Six layouts, category, regions, icon maps; no card layouts.
   */
  public function testDiscovery(): void {
    $all = array_filter(\Drupal::service('plugin.manager.core.layout')->getDefinitions(), fn($d) => $d->getProvider() === 'meck_layouts');
    // Aliases for layout IDs stored by Datum sections (meck_layouts_layout_alter()):
    // each is a copy of the Meck layout it stands for.
    $aliases = array_intersect_key($all, \Drupal\meck_layouts\DatumSectionSettings::ALIASES);
    $this->assertSame(array_keys(\Drupal\meck_layouts\DatumSectionSettings::ALIASES), array_keys($aliases));
    foreach ($aliases as $id => $def) {
      $this->assertSame(self::LAYOUTS['meck_' . \Drupal\meck_layouts\DatumSectionSettings::ALIASES[$id]], $def->getRegionNames(), $id);
    }
    $defs = array_diff_key($all, $aliases);
    $this->assertSame(array_keys(self::LAYOUTS), array_keys($defs));
    foreach ($defs as $id => $def) {
      $this->assertSame('Meck sections', (string) $def->getCategory());
      $this->assertSame(self::LAYOUTS[$id], $def->getRegionNames(), $id);
      $this->assertNotEmpty($def->getIconMap(), $id);
    }
  }

  /**
   * The content types are optional config: a site without the www fields
   * installs meck_layouts cleanly and gets no half-built types.
   */
  public function testTypesAreOptional(): void {
    $this->assertNull(NodeType::load('meck_page'));
  }

  /**
   * Build output: classes, palette background with readable text, splits.
   */
  public function testBuild(): void {
    $m = \Drupal::service('plugin.manager.core.layout');
    $two = $m->createInstance('meck_two_column', ['columns' => '33/67', 'gap' => 'lg', 'bg_color' => 'county_2020/purple', 'spacing_outer' => 'lg', 'spacing_inner' => 'sm']);
    $b = $two->build(['column_one' => ['#markup' => 'A'], 'column_two' => ['#markup' => 'B']]);
    foreach (['meck-section', 'meck-section--two-column', 'meck-section--outer-lg', 'meck-section--inner-sm', 'meck-section--cols-33-67', 'meck-section--gap-lg', 'meck-section--has-bg'] as $c) {
      $this->assertContains($c, $b['#attributes']['class']);
    }
    $this->assertStringContainsString('--meck-section-bg:', $b['#attributes']['style']);
    $this->assertStringContainsString('--meck-section-text: #ffffff', $b['#attributes']['style']);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($b);
    $this->assertStringContainsString('meck-section__inner', $html);
    $this->assertStringNotContainsString('<section', $html, 'Sections are not landmarks.');
    $this->assertStringNotContainsString('<script', $html);
    $this->assertStringNotContainsString('meck-section--empty-column-two', $html);

    // 2.0.43: a second column that renders nothing marks the section.
    $html = (string) \Drupal::service('renderer')->renderInIsolation($two->build(['column_one' => ['#markup' => 'A'], 'column_two' => []]));
    $this->assertStringContainsString('meck-section--empty-column-two', $html);

    // A background that is not in the palette is dropped, not printed.
    $bad = $m->createInstance('meck_one_column', ['bg_color' => 'nope/none']);
    $b = $bad->build(['column_one' => ['#markup' => 'A']]);
    $this->assertNotContains('meck-section--has-bg', $b['#attributes']['class']);
    $this->assertStringNotContainsString('nope', (string) ($b['#attributes']['style'] ?? ''));

    $cards = $m->createInstance('meck_card_container', []);
    $b = $cards->build(['row_one' => ['#markup' => 'H'], 'row_two' => ['#markup' => 'C'], 'row_three' => ['#markup' => 'F']]);
    $this->assertContains('meck-section--card-container', $b['#attributes']['class']);
  }

  /**
   * Every layout's settings save on a Layout Builder default (strict schema)
   * and the Meck page title renders the node title as the only h1.
   */
  public function testSchemaAndTitle(): void {
    $display = EntityViewDisplay::load('node.article.default') ?? EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => 'article', 'mode' => 'default', 'status' => TRUE]);
    $display->save();
    $display = EntityViewDisplay::load('node.article.default');
    $display->enableLayoutBuilder()->setOverridable()->save();
    $display = EntityViewDisplay::load('node.article.default');
    $display->removeAllSections();
    $m = \Drupal::service('plugin.manager.core.layout');
    foreach (array_keys(self::LAYOUTS) as $i => $id) {
      $settings = $m->createInstance($id, [])->getConfiguration();
      $section = new Section($id, $settings);
      if ($i === 0) {
        $section->appendComponent(new SectionComponent('0b4f8b0e-1111-4c8a-9d0e-000000000001', 'column_one', [
          'id' => 'meck_layouts_page_title',
          'label' => 'Title',
          'label_display' => '0',
          'provider' => 'meck_layouts',
          'context_mapping' => ['entity' => 'layout_builder.entity'],
        ]));
      }
      $display->appendSection($section);
    }
    $display->save();
    $this->assertCount(6, EntityViewDisplay::load('node.article.default')->getSections());

    $node = Node::create(['type' => 'article', 'title' => 'Parks & <Rec>']);
    $node->save();
    $build = \Drupal::entityTypeManager()->getViewBuilder('node')->view($node, 'full');
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertSame(1, substr_count($html, '<h1'));
    $heading = '<h1 class="meck-page-title">Parks &amp; &lt;Rec&gt;</h1>';
    $this->assertStringContainsString($heading, $html);

    $renderer = \Drupal::service('renderer');
    $title = [
      '#type' => 'component',
      '#component' => 'meck_layouts:meck_page_title',
      '#props' => ['title' => (string) $node->label()],
    ];
    $standalone = $title;
    $this->assertSame($heading, (string) $renderer->renderInIsolation($standalone));

    $header = $title;
    $header['#props'] += ['show_header' => TRUE, 'summary' => 'Parks & trails'];
    $html = (string) $renderer->renderInIsolation($header);
    $this->assertSame(
      '<header class="meck-node-title">' . $heading . '<p class="meck-node-title__summary">Parks &amp; trails</p></header>',
      preg_replace('/>\s+</', '><', $html),
    );

    $title['#props'] += ['show_header' => TRUE, 'hide_title' => TRUE];
    $this->assertSame('', (string) $renderer->renderInIsolation($title));
  }

}
