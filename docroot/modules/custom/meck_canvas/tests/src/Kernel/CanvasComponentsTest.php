<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_canvas\Kernel;

use Drupal\Core\Render\Markup;
use Drupal\Core\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The Drupal Canvas components show the Layout Builder blocks' templates.
 *
 * Drupal Canvas itself is not needed here. The News story component's photo
 * uses a definition from Canvas, so its output is tested through its Twig
 * function.
 */
#[Group('meck_canvas')]
#[RunTestsInSeparateProcesses]
class CanvasComponentsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'link', 'taxonomy', 'filter', 'options'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // The County's time zone, as on the sites.
    $this->config('system.date')->set('timezone.default', 'America/New_York')->save();
    date_default_timezone_set('America/New_York');
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['node', 'filter']);
    \Drupal::service('module_installer')->install(['meck_colors', 'meck_text', 'meck_news_page']);
    $this->enableModules(['meck_canvas']);
  }

  /**
   * Renders a component by its machine name.
   */
  private function component(string $name, array $props): string {
    $build = ['#type' => 'component', '#component' => 'meck_canvas:' . $name, '#props' => $props];
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Renders a Twig snippet.
   */
  private function twig(string $template, array $context): string {
    $build = ['#type' => 'inline_template', '#template' => $template, '#context' => $context];
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Canvas's rules for component settings.
   */
  public function testSettingsFollowCanvasRules(): void {
    $files = glob(dirname(__DIR__, 3) . '/components/*/*.component.yml');
    $this->assertCount(3, $files);
    foreach ($files as $file) {
      $props = Yaml::decode((string) file_get_contents($file))['props'];
      foreach ($props['properties'] as $name => $prop) {
        $where = basename($file) . ' ' . $name;
        $this->assertNotEmpty($prop['title'] ?? '', $where);
        if (in_array($name, $props['required'], TRUE)) {
          $this->assertNotEmpty($prop['examples'] ?? [], $where);
        }
        if (isset($prop['enum'])) {
          $this->assertNotContains('', $prop['enum'], $where);
          $this->assertSame(array_map('strval', $prop['enum']), array_map('strval', array_keys($prop['meta:enum'])), $where);
          $this->assertContains($prop['default'], $prop['enum'], $where);
        }
      }
    }
  }

  /**
   * The News title band.
   */
  public function testNewsHeader(): void {
    $html = $this->component('news_header', [
      'title' => 'Library <opens>',
      'date' => '2025-04-02',
      'button_1_label' => 'Sign up',
      'button_1_url' => 'https://example.org/a',
      'button_2_label' => 'No link',
      'button_3_label' => 'Bad',
      'button_3_url' => 'javascript:alert(1)',
    ]);
    $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
    $this->assertStringContainsString('Library &lt;opens&gt;', $html);
    $this->assertStringContainsString('datetime="2025-04-02"', $html);
    $this->assertStringContainsString('Wednesday, April 2, 2025', $html);
    $this->assertStringContainsString('href="https://example.org/a"', $html);
    $this->assertStringNotContainsString('No link', $html);
    $this->assertStringNotContainsString('alert(1)', $html);
    $this->assertStringNotContainsString('<time', $this->component('news_header', ['title' => 'Evergreen']));
  }

  /**
   * The Share button needs Meck Event Page and can be turned off.
   */
  public function testShare(): void {
    $this->assertStringNotContainsString('meck-event-share__open', $this->component('news_header', ['title' => 'Story']));
    \Drupal::service('module_installer')->install(['meck_event_page']);
    $this->enableModules(['meck_canvas']);
    $html = $this->component('news_header', ['title' => 'Story']);
    $this->assertMatchesRegularExpression('/aria-controls="(meck-news-share-[\w-]+)".*<dialog id="\1"/s', $html);
    $this->assertStringNotContainsString('meck-event-share__open', $this->component('news_header', ['title' => 'Story', 'show_share' => FALSE]));
  }

  /**
   * The News story.
   */
  public function testNewsStory(): void {
    $html = $this->twig('{{ meck_canvas_news_story(p) }}', ['p' => [
      'title' => 'Library opens',
      'body' => Markup::create('<p>Hello</p><iframe src="https://example.org/v" width="300"></iframe>'),
      'image' => ['src' => '/files/a.jpg?w=10', 'alt' => 'A "new" branch', 'width' => 800, 'height' => 600],
      'image_title' => 'The branch',
      'image_caption' => 'Photo by the County',
    ]]);
    $this->assertStringContainsString('<p>Hello</p>', $html);
    $this->assertStringContainsString('title="Video: Library opens"', $html);
    $this->assertStringContainsString('src="/files/a.jpg?w=10"', $html);
    $this->assertStringContainsString('alt="A &quot;new&quot; branch"', $html);
    $this->assertStringContainsString('The branch', $html);
    $this->assertStringContainsString('Photo by the County', $html);

    // No photo: no photo title or caption. Plain strings are filtered.
    $html = $this->twig('{{ meck_canvas_news_story(p) }}', ['p' => [
      'title' => 'Library opens',
      'body' => '<p>Hi</p><script>alert(1)</script>',
      'image_caption' => 'Lost caption',
    ]]);
    $this->assertStringContainsString('<p>Hi</p>', $html);
    $this->assertStringNotContainsString('<script', $html);
    $this->assertStringNotContainsString('Lost caption', $html);
    $this->assertStringNotContainsString('<img', $html);
  }

  /**
   * The Text component.
   */
  public function testText(): void {
    $html = $this->component('text', [
      'text' => '<h2>Records</h2><table><caption>Fees</caption><tr><td>1</td></tr></table>',
      'width' => '67',
      'align' => 'center',
      'background' => 'county_2027/navy',
    ]);
    $this->assertStringContainsString('<h2>Records</h2>', $html);
    $this->assertStringContainsString('meck-text--w-67', $html);
    $this->assertStringContainsString('meck-text--place-center', $html);
    $this->assertStringContainsString('meck-text--has-bg', $html);
    $this->assertStringContainsString('--meck-text-bg: var(--meck-', $html);
    $this->assertStringContainsString('--meck-text-color:', $html);
    $this->assertStringContainsString('meck-text__table', $html);

    $plain = $this->component('text', ['text' => '<p>Hi</p>']);
    $this->assertStringContainsString('<p>Hi</p>', $plain);
    $this->assertStringNotContainsString('meck-text--has-bg', $plain);

    // Every background on offer is in the palette.
    $file = dirname(__DIR__, 3) . '/components/text/text.component.yml';
    foreach (Yaml::decode((string) file_get_contents($file))['props']['properties']['background']['enum'] as $ref) {
      if ($ref !== 'none') {
        $this->assertStringContainsString('meck-text--has-bg', $this->component('text', ['text' => '<p>Hi</p>', 'background' => $ref]), $ref);
      }
    }
  }

}
