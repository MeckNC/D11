<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_news_page\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_news_page\FieldSetup;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use PHPUnit\Framework\Attributes\Group;

/**
 * Meck News page: the fields on news and events.
 */
#[Group('meck_news_page')]
class NewsPageKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'link', 'taxonomy', 'filter', 'options'];

  public function testFields(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['node', 'filter']);
    NodeType::create(['type' => 'meck_news', 'name' => 'Meck News'])->save();
    NodeType::create(['type' => 'meck_event', 'name' => 'Meck Event'])->save();
    Vocabulary::create(['vid' => 'department', 'name' => 'Department'])->save();
    \Drupal::service('module_installer')->install(['meck_news_page']);

    foreach (['meck_news', 'meck_event'] as $bundle) {
      $this->assertNotNull(FieldConfig::loadByName('node', $bundle, FieldSetup::DEPARTMENT), $bundle);
    }
    foreach ([FieldSetup::BUTTONS, FieldSetup::IMAGE_TITLE, FieldSetup::IMAGE_CAPTION] as $name) {
      $this->assertNotNull(FieldConfig::loadByName('node', 'meck_news', $name), $name);
    }
    $this->assertSame('Nothing to add.', FieldSetup::ensure());

    $parent = Term::create(['vid' => 'department', 'name' => 'Public Health']);
    $parent->save();
    $program = Term::create(['vid' => 'department', 'name' => 'HIV/STI', 'parent' => $parent->id()]);
    $program->save();
    // A program brings its department.
    $solo = Node::create(['type' => 'meck_event', 'title' => 'Event', FieldSetup::DEPARTMENT => [$program->id()]]);
    $solo->save();
    $this->assertSame([(int) $program->id(), (int) $parent->id()], array_map('intval', array_column($solo->get(FieldSetup::DEPARTMENT)->getValue(), 'target_id')));
    $node = Node::create(['type' => 'meck_news', 'title' => 'Story', FieldSetup::DEPARTMENT => [$program->id(), $parent->id()], FieldSetup::BUTTONS => [['uri' => 'https://example.org/a', 'title' => 'Sign Up'], ['uri' => 'https://example.org/b', 'title' => 'View Flyer']]]);
    $node->save();
    $this->assertSame([(int) $program->id(), (int) $parent->id()], array_map('intval', array_column($node->get(FieldSetup::DEPARTMENT)->getValue(), 'target_id')));
    $this->assertSame(2, $node->get(FieldSetup::BUTTONS)->count());
    // No Meck Regions here: no site department to fill in.
    $this->assertNull(FieldSetup::siteDepartment());
  }

}
