<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_style_guide\Kernel;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_style_guide\PageMove;
use Drupal\meck_style_guide\TypeSetup;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\path_alias\Entity\PathAlias;
use Drupal\user\Entity\Role;

/**
 * Sets up the type, moves the old page and renders the Contents box.
 *
 * @group meck_style_guide
 */
class StyleGuideKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'node', 'field', 'text', 'filter', 'block', 'path', 'path_alias',
    'layout_discovery', 'layout_builder', 'contextual',
    'meck_colors', 'meck_component_base', 'meck_heading', 'meck_fontawesome', 'meck_buttons', 'meck_embed_code',
    'meck_style_guide',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'meck_colors']);

    // A Meck Page type like the site's: a field and Layout Builder.
    NodeType::create(['type' => TypeSetup::SOURCE, 'name' => 'Meck Page'])->save();
    FieldStorageConfig::create(['field_name' => 'field_summary', 'entity_type' => 'node', 'type' => 'string_long'])->save();
    FieldConfig::create(['field_name' => 'field_summary', 'entity_type' => 'node', 'bundle' => TypeSetup::SOURCE, 'label' => 'Summary'])->save();
    EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => TypeSetup::SOURCE, 'mode' => 'default', 'status' => TRUE])
      ->enableLayoutBuilder()->setOverridable()->save();
    Role::create(['id' => 'editor', 'label' => 'Editor'])->grantPermission('create meck_page content')->grantPermission('edit any meck_page content')->save();
  }

  /**
   * A section with these components in its regions.
   */
  protected function section(string $layout, array $regions): Section {
    $section = new Section($layout);
    foreach ($regions as $region => $blocks) {
      foreach ($blocks as $config) {
        $section->appendComponent(new SectionComponent(\Drupal::service('uuid')->generate(), $region, $config + ['label_display' => '0']));
      }
    }
    return $section;
  }

  /**
   * The whole path: type, move, box.
   */
  public function testStyleGuide(): void {
    $this->assertStringContainsString('content type', TypeSetup::ensure());
    $this->assertNotNull(NodeType::load(TypeSetup::BUNDLE));
    $this->assertNotNull(FieldConfig::loadByName('node', TypeSetup::BUNDLE, 'field_summary'));
    $this->assertNotNull(FieldConfig::loadByName('node', TypeSetup::BUNDLE, TypeSetup::GROUPS));
    $display = EntityViewDisplay::load('node.' . TypeSetup::BUNDLE . '.default');
    $this->assertTrue($display->isLayoutBuilderEnabled());
    $this->assertTrue($display->isOverridable());
    $this->assertTrue(Role::load('editor')->hasPermission('create meck_style_guide content'));
    $this->assertSame('Meck Style Guide is already set up.', TypeSetup::ensure());

    $embed = '<style>.sg__side{}</style><div class="sg-nav-root"><nav class="sg__side"><ul>'
      . '<li><a href="#sg-top">1. Overview</a></li>'
      . '<li><button class="sg__tog" aria-controls="sg-nav-a">Design Foundations</button><ul id="sg-nav-a" hidden><li><a href="#colors">2. Colors</a></li><li><a href="#type">3. Typography</a></li></ul></li>'
      . '</ul></nav></div><script>/* box */</script>';
    $old = Node::create([
      'type' => TypeSetup::SOURCE,
      'title' => 'Mecklenburg County Style Guide',
      'status' => 1,
      'field_summary' => 'Public showcase.',
      'path' => ['alias' => '/style-guide'],
      'layout_builder__layout' => [
        $this->section('layout_onecol', ['content' => [['id' => 'meck_heading', 'heading' => 'Title band']]]),
        $this->section('layout_twocol_section', [
          'first' => [['id' => 'meck_heading', 'heading' => 'Welcome', 'heading_level' => '3']],
          'second' => [['id' => 'meck_embed_code', 'code' => $embed]],
        ]),
        $this->section('layout_onecol', ['content' => [
          ['id' => 'meck_heading', 'heading' => '1. Overview – page-level components'],
          ['id' => 'meck_heading', 'heading' => '1.1 Quick Links', 'heading_level' => '3'],
          ['id' => 'meck_heading', 'heading' => '2. Colors', 'anchor' => 'colors'],
          ['id' => 'meck_heading', 'heading' => 'Serving Mecklenburg County Residents'],
          ['id' => 'meck_heading', 'heading' => '3. Typography', 'anchor' => 'type'],
        ]]),
      ],
    ]);
    $old->save();
    $this->assertSame('/style-guide', \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $old->id()));

    $this->assertStringContainsString('"Mecklenburg County Style Guide"', PageMove::run());
    $this->assertSame('No pages to move.', PageMove::run());

    $moved = \Drupal::state()->get(PageMove::STATE);
    $new = Node::load($moved[$old->id()]);
    $this->assertSame(TypeSetup::BUNDLE, $new->bundle());
    $this->assertSame('Mecklenburg County Style Guide', $new->label());
    $this->assertTrue($new->isPublished());
    $this->assertSame('Public showcase.', $new->get('field_summary')->value);
    $this->assertSame('Design Foundations | 2', $new->get(TypeSetup::GROUPS)->value);
    $sections = $new->get('layout_builder__layout')->getSections();
    $this->assertCount(3, $sections);
    $this->assertSame([], $sections[1]->getComponentsByRegion('second'));

    \Drupal::service('path_alias.manager')->cacheClear();
    $this->assertSame('/style-guide', \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $new->id()));
    $this->assertCount(1, \Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['alias' => '/style-guide']));
    $old = Node::load($old->id());
    $this->assertFalse($old->isPublished());
    // The old page keeps its layout as it was.
    $this->assertCount(1, $old->get('layout_builder__layout')->getSections()[1]->getComponentsByRegion('second'));

    // The full view: the box in the empty column, anchors on the parts.
    \Drupal::currentUser()->setAccount($this->createUserWithAccess());
    $build = \Drupal::entityTypeManager()->getViewBuilder('node')->view($new, 'full');
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('data-meck-sg', $html);
    $this->assertStringContainsString('href="#sg-overview">1. Overview</a>', $html);
    $this->assertStringContainsString('id="sg-overview"', $html);
    $this->assertStringContainsString('aria-controls="sg-nav-2"', $html);
    $this->assertStringContainsString('Design Foundations', $html);
    $this->assertStringContainsString('href="#colors">2. Colors</a>', $html);
    $this->assertStringContainsString('href="#type">3. Typography</a>', $html);
    $this->assertStringNotContainsString('1.1 Quick Links</a>', $html);
    // A demo H2 inside a part is not a part.
    $this->assertStringNotContainsString('Serving Mecklenburg County Residents</a>', $html);
    // The box sits in the second column of the first section after the band.
    $this->assertMatchesRegularExpression('/layout__region--second[^>]*>\s*<div class="sg-nav-root"/s', $html);
    $this->assertStringNotContainsString('<script>/* box */', $html);
  }

  /**
   * A user who can see published content.
   */
  protected function createUserWithAccess() {
    $role = Role::create(['id' => 'viewer', 'label' => 'Viewer']);
    $role->grantPermission('access content')->save();
    $user = \Drupal\user\Entity\User::create(['name' => 'viewer', 'status' => 1, 'roles' => ['viewer']]);
    $user->save();
    return $user;
  }

}
