<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_style_checker\Kernel;

use Drupal\editor\Entity\Editor;
use Drupal\filter\Entity\FilterFormat;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_style_checker\Toolbar;
use PHPUnit\Framework\Attributes\Group;

/**
 * Exercises Check style discovery in the existing CKEditor 5 toolbar.
 *
 * @group meck_style_checker
 */
#[Group('meck_style_checker')]
final class CheckStyleKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'filter', 'editor', 'ckeditor5'];

  /**
   * Check style loads only where configured, with neither legacy AP item.
   */
  public function testCheckStyleToolbar(): void {
    foreach (['full_html', 'other_html'] as $id) {
      FilterFormat::create(['format' => $id, 'name' => $id])->save();
      Editor::create([
        'format' => $id,
        'editor' => 'ckeditor5',
        'image_upload' => ['status' => FALSE],
        'settings' => ['toolbar' => ['items' => ['bold']], 'plugins' => []],
      ])->save();
    }
    $this->container->get('module_installer')->install(['meck_style_checker']);
    $this->container = \Drupal::getContainer();
    $manager = $this->container->get('plugin.manager.ckeditor5.plugin');
    $definition = $manager->getDefinition('meck_style_checker_checkStyle');
    $this->assertSame('Check style', $definition->getToolbarItems()[Toolbar::ITEM]['label']);
    foreach (Editor::loadMultiple() as $editor) {
      $items = $editor->getSettings()['toolbar']['items'];
      $this->assertNotContains('meckApStyle', $items, $editor->id());
      $this->assertNotContains('AP style', $items, $editor->id());
      $libraries = $manager->getEnabledLibraries($editor);
      if ($editor->id() === 'full_html') {
        $this->assertContains(Toolbar::ITEM, $items);
        $this->assertContains('meck_style_checker/checker', $libraries);
      }
      else {
        $this->assertNotContains(Toolbar::ITEM, $items);
        $this->assertNotContains('meck_style_checker/checker', $libraries);
      }
    }
    $library = $this->container->get('library.discovery')->getLibraryByName('meck_style_checker', 'checker');
    $scripts = array_column($library['js'], 'data');
    $this->assertSame(['ap-style.js', 'style-checker.js'], array_map('basename', $scripts));
  }

}
