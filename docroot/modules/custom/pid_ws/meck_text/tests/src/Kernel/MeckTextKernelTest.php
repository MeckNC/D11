<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_text\Kernel;

use Drupal\ckeditor5\Plugin\Editor\CKEditor5;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Form\FormState;
use Drupal\Core\Plugin\Context\EntityContext;
use Drupal\editor\Entity\Editor;
use Drupal\filter\Entity\FilterFormat;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_text\DatumText;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\Entity\Role;
use PHPUnit\Framework\Attributes\Group;

/**
 * Install, the Safe embed format, render with colors, reading Datum blocks.
 *
 * @group meck_text
 */
#[Group('meck_text')]
class MeckTextKernelTest extends KernelTestBase {

  use UserCreationTrait;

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
    $this->installConfig(['system', 'filter', 'node', 'user']);
    \Drupal::service('theme_installer')->install(['stark']);
    \Drupal::service('module_installer')->install(['meck_text']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * The Safe embed format: valid CKEditor 5 pair, nobody but admins can use it.
   */
  public function testFormat(): void {
    $format = FilterFormat::load('meck_safe_embed');
    $editor = Editor::load('meck_safe_embed');
    $this->assertNotNull($format);
    $this->assertNotNull($editor);
    $this->assertCount(0, CKEditor5::validatePair($editor, $format));
    $this->assertFalse(\Drupal::config('meck_text.settings')->get('datum_import'));
    foreach (Role::loadMultiple() as $role) {
      if (!$role->isAdmin()) {
        $this->assertFalse($role->hasPermission($format->getPermissionName()), $role->id());
      }
    }
    $html = (string) check_markup('<p>Map</p><iframe src="https://maps.arcgis.com/apps/x" title="Parks map"></iframe><iframe src="https://evil.example/x"></iframe><script>alert(1)</script><a href="javascript:alert(2)">x</a>', 'meck_safe_embed');
    $this->assertStringContainsString('src="https://maps.arcgis.com/apps/x"', $html);
    $this->assertStringContainsString('sandbox=', $html);
    $this->assertStringNotContainsString('evil.example', $html);
    // filter_html already drops the script tag and the javascript: scheme;
    // the leftover words are plain text.
    $this->assertStringNotContainsString('<script', $html);
    $this->assertStringNotContainsString('javascript:', $html);
    // The host list is config.
    $this->config('meck_text.settings')->set('embed_hosts', ['player.vimeo.com'])->save();
    $this->assertStringNotContainsString('<iframe', (string) check_markup('<iframe src="https://maps.arcgis.com/apps/x"></iframe>', 'meck_safe_embed'));
  }

  /**
   * Render: text through its format, palette colors with readable text.
   */
  public function testRender(): void {
    $make = fn(array $data) => \Drupal::service('plugin.manager.block')->createInstance('meck_text', ['data' => $data]);
    $render = function ($block): string {
      $build = $block->build();
      return (string) \Drupal::service('renderer')->renderInIsolation($build);
    };
    $html = $render($make(['text' => ['value' => '<h2>Hours</h2><p>Open <strong>daily</strong>.</p>', 'format' => 'meck_safe_embed'], 'bg_color' => 'county_2020/purple', 'text_color' => '']));
    // 1.2.3 (#1020): the width select of a new block starts at 75%.
    $this->assertSame('75', \Drupal\meck_text\TextData::NEW_BLOCK_WIDTH);
    // 1.2.1: a block saved with no width gets Reading width (placed left).
    $this->assertStringContainsString('meck-text meck-text--w-reading meck-text--place-left meck-text--has-bg meck-text--has-color', $html);
    $this->assertStringContainsString('--meck-text-bg: var(', $html);
    $this->assertStringContainsString('--meck-text-color: #ffffff', $html);
    $this->assertStringContainsString('<h2>Hours</h2>', $html);

    // An unreadable pick prints no colors; empty text prints nothing.
    $html = $render($make(['text' => ['value' => '<p>x</p>', 'format' => 'meck_safe_embed'], 'bg_color' => 'county_2020/purple', 'text_color' => 'county_2020/black']));
    $this->assertStringNotContainsString('has-bg', $html);
    $this->assertStringNotContainsString('style=', $html);
    $this->assertSame('', trim($render($make(['text' => ['value' => '<p> </p>', 'format' => 'meck_safe_embed']]))));
  }

  /**
   * Full HTML is the default and wide tables get a labelled region.
   */
  public function testFullHtmlAndTables(): void {
    FilterFormat::create([
      'format' => 'full_html',
      'name' => 'Full HTML',
      'weight' => 1,
      'filters' => [],
    ])->save();
    Editor::create([
      'format' => 'full_html',
      'editor' => 'ckeditor5',
      'image_upload' => ['status' => FALSE],
      'settings' => ['toolbar' => ['items' => ['bold', 'italic']], 'plugins' => []],
    ])->save();
    $before = Editor::load('full_html')->getSettings();
    $this->setUpCurrentUser([], [], TRUE);

    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_text', []);
    $form = $block->blockForm([], new FormState());
    $this->assertSame('full_html', $form['text']['#format']);
    $this->assertNotContains('meck_text/ap_style', $form['#attached']['library']);
    $this->assertStringNotContainsString('data-meck-ap-style', $form['#prefix']);
    $this->assertFalse($form['colors']['use_palette_colors']['#default_value']);
    // A saved format is kept.
    $saved = \Drupal::service('plugin.manager.block')->createInstance('meck_text', [
      'data' => ['text' => ['value' => '<p>x</p>', 'format' => 'meck_safe_embed']],
    ]);
    $this->assertSame('meck_safe_embed', $saved->blockForm([], new FormState())['text']['#format']);

    $this->assertSame($before, Editor::load('full_html')->getSettings());
    $libraries = \Drupal::service('library.discovery')->getLibrariesByExtension('meck_text');
    $this->assertArrayNotHasKey('ap_style', $libraries);

    $palette = \Drupal::service('plugin.manager.block')->createInstance('meck_text', [
      'data' => ['text' => ['value' => '<p>Palette</p>', 'format' => 'full_html'], 'use_palette_colors' => TRUE],
    ]);
    $this->assertContains('meck-text--palette', $palette->build()['content']['#attributes']['class']);
    $this->assertTrue($palette->blockForm([], new FormState())['colors']['use_palette_colors']['#default_value']);

    $table = '<table><caption>Sites</caption><tr><th scope="col">Site</th></tr></table>';
    $build = \Drupal::service('plugin.manager.block')->createInstance('meck_text', [
      'data' => ['text' => ['value' => $table, 'format' => 'full_html']],
    ])->build();
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertMatchesRegularExpression('/<div class="meck-text__table" role="region" tabindex="0" aria-labelledby="(meck-text-caption-[0-9a-f]{8}-1)"><table>\s*<caption id="\1">Sites/', $html);
    $this->assertStringContainsString('<th scope="col">Site</th>', $html);
  }

  /**
   * The import reads Datum text blocks from a layout override, and only reads.
   */
  public function testDatumCandidates(): void {
    \Drupal::service('module_installer')->install(['layout_builder']);
    $this->container = \Drupal::getContainer();
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $display = EntityViewDisplay::load('node.page.default') ?? EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => 'page', 'mode' => 'default', 'status' => TRUE]);
    $display->save();
    EntityViewDisplay::load('node.page.default')->enableLayoutBuilder()->setOverridable()->save();
    $text = static fn(string $v, string $f) => ['id' => DatumText::PLUGIN, 'label' => 'Text', 'label_display' => FALSE, 'provider' => 'datum_connector', 'values' => json_encode(['text' => ['value' => $v, 'format' => $f]])];
    $one = new Section('layout_onecol', [], [
      new SectionComponent('aaaaaaaa-0000-4000-8000-000000000001', 'content', $text('<p>Watch MeckTV</p>', 'full_html')),
      new SectionComponent('aaaaaaaa-0000-4000-8000-000000000002', 'content', $text('   ', 'simple')),
    ]);
    $two = new Section('layout_onecol', [], [
      new SectionComponent('aaaaaaaa-0000-4000-8000-000000000003', 'content', ['id' => 'datum_block:hero', 'label' => 'Hero', 'provider' => 'datum_connector']),
      new SectionComponent('aaaaaaaa-0000-4000-8000-000000000004', 'content', $text('<h2>Board</h2><p>Meets monthly.</p>', 'simple')),
    ]);
    $node = Node::create(['type' => 'page', 'title' => 'Home', 'layout_builder__layout' => [['section' => $one], ['section' => $two]]]);
    $node->save();
    $before = serialize($node->get('layout_builder__layout')->getValue());
    $storage = \Drupal::service('plugin.manager.layout_builder.section_storage')->load('overrides', ['entity' => EntityContext::fromEntity($node)]);
    $c = DatumText::candidates($storage);
    $this->assertSame(['aaaaaaaa-0000-4000-8000-000000000001', 'aaaaaaaa-0000-4000-8000-000000000004'], array_keys($c));
    $this->assertSame(['value' => '<p>Watch MeckTV</p>', 'format' => 'full_html', 'section' => 1, 'region' => 'content', 'snippet' => 'Watch MeckTV'], $c['aaaaaaaa-0000-4000-8000-000000000001']);
    $this->assertSame(2, $c['aaaaaaaa-0000-4000-8000-000000000004']['section']);
    $this->assertSame($before, serialize(Node::load($node->id())->get('layout_builder__layout')->getValue()));
  }

}
