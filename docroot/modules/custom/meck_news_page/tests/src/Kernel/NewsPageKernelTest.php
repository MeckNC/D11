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

  /**
   * 1.4.0: the Figma news page blocks (title band, story).
   */
  public function testNewsPageBlocks(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['node', 'filter']);
    NodeType::create(['type' => 'meck_news', 'name' => 'Meck News'])->save();
    \Drupal::service('module_installer')->install(['meck_news_page']);
    $node = Node::create([
      'type' => 'meck_news',
      'title' => 'Capital Group To Establish <Hub>',
      'created' => strtotime('2026-04-02T12:00:00'),
      FieldSetup::BUTTONS => [
        ['uri' => 'https://example.org/sign', 'title' => 'Sign Up'],
        ['uri' => 'tel:311', 'title' => 'Call 311'],
        ['uri' => 'https://example.org/x', 'title' => ''],
      ],
    ]);
    $node->save();
    $manager = \Drupal::service('plugin.manager.block');
    $renderer = \Drupal::service('renderer');

    $header = $manager->createInstance('meck_news_header');
    $header->setContextValue('entity', $node);
    $html = (string) $renderer->renderInIsolation($header->build());
    $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), 'One H1: the story title.');
    $this->assertStringContainsString('Capital Group To Establish &lt;Hub&gt;</h1>', $html);
    $this->assertStringContainsString('<time datetime="2026-04-02">Thursday, Apr 2, 2026</time>', $html);
    $this->assertStringContainsString('>Sign Up</a>', $html);
    $this->assertStringContainsString('href="tel:3-1-1"', $html, 'Short numbers work (tel:311).');
    $this->assertSame(2, substr_count($html, 'meck-news-header__button'), 'A button without a label is skipped.');
    // Share uses the Meck Event page dialog when that module is here.
    $this->assertStringNotContainsString('meck-event-share__open', $html, 'No Meck Event page: no Share dialog.');

    $story = $manager->createInstance('meck_news_story');
    $story->setContextValue('entity', $node);
    $html = (string) $renderer->renderInIsolation($story->build());
    $this->assertStringContainsString('aria-label="Breadcrumb"', $html);
    $this->assertStringContainsString('<li aria-current="page">Capital Group To Establish &lt;Hub&gt;</li>', $html);
    $this->assertStringNotContainsString('<h1', $html);
    $this->assertStringNotContainsString('meck-news-story--has-image', $html, 'No featured image: one column.');
  }

  /**
   * 1.4.0: the Figma news page becomes the Meck News default layout.
   */
  public function testDefaultLayout(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['node', 'filter']);
    NodeType::create(['type' => 'meck_news', 'name' => 'Meck News'])->save();
    \Drupal::service('module_installer')->install(['layout_discovery', 'layout_builder', 'meck_news_page']);
    $display = \Drupal::service('entity_display.repository')->getViewDisplay('node', 'meck_news', 'default');
    $display->enableLayoutBuilder()->save();
    $this->assertSame('Meck News default layout: title band and story (Figma).', FieldSetup::defaultLayout());
    $display = \Drupal::entityTypeManager()->getStorage('entity_view_display')->loadUnchanged('node.meck_news.default');
    $plugins = [];
    foreach ($display->getSections() as $section) {
      foreach ($section->getComponents() as $component) {
        $plugins[] = $component->getPluginId();
      }
    }
    $this->assertSame(['meck_news_header', 'meck_news_story'], $plugins);
    // Safe to run again.
    FieldSetup::defaultLayout();
    $this->assertCount(2, \Drupal::entityTypeManager()->getStorage('entity_view_display')->loadUnchanged('node.meck_news.default')->getSections());
  }

  /**
   * 1.4.1: Share opens the same dialog as events (Meck Event page).
   */
  public function testShareDialog(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['node', 'filter']);
    NodeType::create(['type' => 'meck_news', 'name' => 'Meck News'])->save();
    \Drupal::service('module_installer')->install(['meck_news_page', 'meck_event_page']);
    $node = Node::create(['type' => 'meck_news', 'title' => 'Story']);
    $node->save();
    $header = \Drupal::service('plugin.manager.block')->createInstance('meck_news_header');
    $header->setContextValue('entity', $node);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($header->build());
    $id = 'meck-news-share-' . $node->id();
    $this->assertStringContainsString('meck-event-share__open', $html);
    $this->assertStringContainsString('aria-controls="' . $id . '"', $html);
    $this->assertStringContainsString('<dialog id="' . $id . '"', $html);
    $this->assertStringContainsString('>Share this story</h2>', $html);
    $this->assertStringContainsString('(opens in a new tab)', $html);
    $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
  }

  /**
   * Embedded players get a title and lose the fixed size (#399).
   */
  public function testTitleFrames(): void {
    $out = \Drupal\meck_news_page\Plugin\Block\NewsStoryBlock::titleFrames('<p>Hi</p><iframe src="https://www.youtube.com/embed/abcdefghijk" width="300" height="150"></iframe><iframe title="Board meeting" src="x"></iframe>', 'Budget & you');
    $this->assertStringContainsString('title="Video: Budget &amp; you"', $out);
    $this->assertStringContainsString('title="Board meeting"', $out, 'A title already there is kept.');
    $this->assertStringNotContainsString('width="300"', $out);
    $this->assertSame(2, substr_count($out, 'meck-news-story__frame'));
    $this->assertSame('<p>No video</p>', \Drupal\meck_news_page\Plugin\Block\NewsStoryBlock::titleFrames('<p>No video</p>', 'x'));
  }

  /**
   * YouTube iframes in story text become the YouTube component (Dec. 6).
   */
  public function testYouTubeInText(): void {
    $this->installConfig(['filter']);
    \Drupal::service('module_installer')->install(['responsive_youtube', 'meck_news_page']);
    $html = '<p>Intro</p><p><iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="YouTube video player" width="560" height="315"></iframe></p><p>After</p>';
    $parts = \Drupal\meck_news_page\Plugin\Block\NewsStoryBlock::bodyParts($html, 'plain_text', 'en', 'Budget news', 'news:1');
    $out = (string) \Drupal::service('renderer')->renderInIsolation($parts);
    $this->assertStringNotContainsString('<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"', $out, 'The raw iframe is gone.');
    $this->assertStringContainsString('meck-news-story__video', $out);
    $this->assertStringContainsString('Video: Budget news', $out, 'A generic title gets the story title.');
    $this->assertLessThan(strpos($out, 'meck-news-story__video'), strpos($out, 'Intro'));
    $this->assertGreaterThan(strpos($out, 'meck-news-story__video'), strpos($out, 'After'), 'The player sits where the iframe was.');
  }

}
