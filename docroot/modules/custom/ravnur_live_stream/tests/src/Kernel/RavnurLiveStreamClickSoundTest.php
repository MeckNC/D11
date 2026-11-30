<?php

declare(strict_types=1);

namespace Drupal\Tests\ravnur_live_stream\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\block\Entity\Block;
use Drupal\Core\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\ravnur_live_stream\RavnurUrl;
use Drupal\ravnur_live_stream\StreamData;
use PHPUnit\Framework\Attributes\Group;

/**
 * Click to play with sound (1.4.1) and its post update.
 *
 * Uses the real block configurations saved by 1.3.11 (they store
 * autostart_muted and try_sound), with the two settings turned on in some
 * cards. Those keys are not in the 1.4.1 schema, so saving the old blocks
 * needs the relaxed schema check that an existing site has.
 *
 * @group ravnur_live_stream
 */
#[Group('ravnur_live_stream')]
class RavnurLiveStreamClickSoundTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   *
   * The blocks are saved as 1.4.0 left them, with the two keys the 1.4.1
   * schema dropped, so the post update has something to remove.
   *
   * @var bool
   */
  // phpcs:ignore DrupalPractice.Objects.StrictSchemaDisabled.StrictConfigSchema
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['ravnur_live_stream']);
    $this->container = \Drupal::getContainer();
    \Drupal::service('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
    $this->config('ravnur_live_stream.settings')
      ->set('allowed_hosts', ['mecknc.ravnur.com', 'mecklenburg-embed.ravnur.com'])
      ->save();
  }

  /**
   * Renders a block configuration to HTML.
   *
   * @param array<string, mixed> $configuration
   *   Block plugin configuration.
   */
  protected function renderCard(array $configuration): string {
    Html::resetSeenIds();
    $plugin = \Drupal::service('plugin.manager.block')->createInstance('ravnur_live_stream', $configuration);
    $build = $plugin->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * The 1.3.11 blocks plus variants with the two old settings on.
   *
   * @return array<string, array<string, mixed>>
   *   Block configurations keyed by block ID.
   */
  protected function blocks(): array {
    $fixture = Yaml::decode(file_get_contents(__DIR__ . '/../../fixtures/blocks-1.3.11.yml'));
    $blocks = [];
    foreach ($fixture as $case => $configuration) {
      $blocks[str_replace('-', '_', $case)] = $configuration;
    }
    $base = $fixture['style_none'];
    $blocks['autostart_on'] = $base;
    $blocks['autostart_on']['stream']['autostart_muted'] = TRUE;
    $blocks['sound_on'] = $base;
    $blocks['sound_on']['stream']['try_sound'] = TRUE;
    $blocks['video_dialog'] = $base;
    $blocks['video_dialog']['stream'] = [
      'kind' => 'media',
      'stream_id' => 'dAEN1Z',
      'host' => 'mecklenburg-embed.ravnur.com',
      'player' => 'dialog',
      'try_sound' => TRUE,
      'autostart_muted' => TRUE,
    ] + $base['stream'];
    $blocks['event'] = $base;
    $blocks['event']['stream'] = [
      'kind' => 'event',
      'stream_id' => 'pK5rMR',
      'host' => 'mecklenburg-embed.ravnur.com',
      'player' => 'dialog',
    ] + $base['stream'];
    return $blocks;
  }

  /**
   * The embed URL never carries mute, whatever is asked.
   */
  public function testNoMuteParameter(): void {
    $url = RavnurUrl::embedUrl('mecknc.ravnur.com', 'live', 'sample', [
      'autostart' => TRUE,
      'mute' => TRUE,
      'countdown' => TRUE,
    ]);
    $this->assertSame('https://mecknc.ravnur.com/embed/live/sample?autostart=1&countdown=1', $url);
    $defaults = StreamData::defaults();
    $this->assertArrayNotHasKey('autostart_muted', $defaults);
    $this->assertArrayNotHasKey('try_sound', $defaults);
    $normalized = StreamData::normalize([
      'autostart_muted' => TRUE,
      'try_sound' => TRUE,
      'options' => ['autostart_muted' => TRUE],
    ]);
    $this->assertArrayNotHasKey('autostart_muted', $normalized);
    $this->assertArrayNotHasKey('try_sound', $normalized);
    $item = StreamData::toFieldItem(['autostart_muted' => TRUE, 'try_sound' => TRUE]);
    $this->assertArrayNotHasKey('autostart_muted', $item['options']);
    $this->assertArrayNotHasKey('try_sound', $item['options']);
  }

  /**
   * Every card: click to play with sound, no autoplay, the live note.
   */
  public function testMarkup(): void {
    foreach ($this->blocks() as $id => $configuration) {
      $html = $this->renderCard($configuration);
      $this->assertStringContainsString('class="rls ', $html, $id);
      $this->assertStringNotContainsString('mute=', $html, $id);
      $this->assertStringNotContainsStringIgnoringCase('autoplay', $html, $id);
      $this->assertStringNotContainsString('<iframe', $html, $id);
      $this->assertStringNotContainsString('data-rls-auto', $html, $id);
      $this->assertStringNotContainsString('data-rls-src-muted', $html, $id);
      $this->assertStringNotContainsString('data-rls-src-sound', $html, $id);
      $this->assertStringNotContainsString('rls--autostart', $html, $id);
      $this->assertStringNotContainsString('(starts muted)', $html, $id);
      $this->assertStringNotContainsString('Playing muted', $html, $id);
      $this->assertStringNotContainsString('data-rls-muted-hint', $html, $id);
      $this->assertMatchesRegularExpression('/data-rls-src="https:\/\/[^"]+\?autostart=1[^"]*"/', $html, $id);
      $this->assertStringContainsString('rls--click', $html, $id);
      $live = ($configuration['stream']['kind'] ?? 'live') !== 'media';
      // 1.4.9: the volume button needs a wide player (full screen on small
      // screens).
      $note = 'Live meetings may start muted. Use the player’s volume button (on a small screen, open the player full screen first)';
      if ($live) {
        $this->assertStringContainsString($note, $html, $id);
        $this->assertMatchesRegularExpression('/aria-describedby="(rls-[0-9a-f]+)-live-note"[^>]*>.*id="\1-live-note"/s', $html, $id);
      }
      else {
        $this->assertStringNotContainsString($note, $html, $id);
        $this->assertStringNotContainsString('-live-note', $html, $id);
      }
      if (($configuration['stream']['player'] ?? 'inline') === 'dialog') {
        $this->assertStringContainsString('data-rls-mode="dialog"', $html, $id);
        $this->assertSame($live ? 2 : 0, substr_count($html, $note), $id);
      }
    }
  }

  /**
   * The post update removes the two keys, nothing else; IDs kept.
   */
  public function testPostUpdate(): void {
    $blocks = $this->blocks();
    $before = $stored = [];
    foreach ($blocks as $id => $configuration) {
      Block::create([
        'id' => $id,
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'ravnur_live_stream',
        'settings' => $configuration,
      ])->save();
      // Store the settings the way 1.4.0 saved them: sorted by the schema,
      // which had autostart_muted and try_sound right after skip_link (the
      // 1.4.1 schema no longer knows the two keys).
      $raw = \Drupal::service('config.storage')->read("block.block.$id");
      $stream = [];
      foreach ($raw['settings']['stream'] as $key => $value) {
        if ($key === 'autostart_muted' || $key === 'try_sound') {
          continue;
        }
        $stream[$key] = $value;
        if ($key === 'skip_link') {
          $stream['autostart_muted'] = $configuration['stream']['autostart_muted'];
          $stream['try_sound'] = $configuration['stream']['try_sound'];
        }
      }
      $raw['settings']['stream'] = $stream;
      $configuration = $raw['settings'];
      \Drupal::service('config.storage')->write("block.block.$id", $raw);
      \Drupal::configFactory()->reset("block.block.$id");
      \Drupal::entityTypeManager()->getStorage('block')->resetCache([$id]);
      $stored[$id] = Block::load($id)->get('settings');
      $this->assertSame($configuration, $stored[$id], $id);
      $this->assertArrayHasKey('autostart_muted', $stored[$id]['stream'], $id);
      $before[$id] = $this->renderCard($stored[$id]);
    }
    require_once \Drupal::service('extension.list.module')->getPath('ravnur_live_stream') . '/ravnur_live_stream.post_update.php';
    $sandbox = [];
    do {
      $message = ravnur_live_stream_post_update_click_play_with_sound($sandbox);
    } while (($sandbox['#finished'] ?? 1) < 1);
    $this->assertStringContainsString(sprintf('Updated %d block layout block(s)', count($blocks)), $message);
    $saved = [];
    foreach ($blocks as $id => $configuration) {
      $saved[$id] = Block::load($id)->get('settings');
      $stream = $saved[$id]['stream'];
      $this->assertArrayNotHasKey('autostart_muted', $stream, $id);
      $this->assertArrayNotHasKey('try_sound', $stream, $id);
      $old = $stored[$id];
      unset($old['stream']['autostart_muted'], $old['stream']['try_sound']);
      // (Saving may sort the keys by the config schema.)
      ksort($stream);
      $kept = $saved[$id];
      unset($old['stream'], $kept['stream']);
      $this->assertSame($old, $kept, "$id: block settings outside the stream unchanged");
      $old_stream = $stored[$id]['stream'];
      unset($old_stream['autostart_muted'], $old_stream['try_sound']);
      // Saving a block merges the plugin defaults in (here the 1.3.12
      // text_color and accent_color, '' = the card style's colors, which
      // the 1.3.11 fixture predates).
      $old_stream += StreamData::defaults();
      ksort($old_stream);
      $this->assertSame($old_stream, $stream, "$id: only the two keys are removed");
      $after = $this->renderCard($saved[$id]);
      if (empty($configuration['stream']['autostart_muted']) && empty($configuration['stream']['try_sound'])) {
        // Both were off: same HTML, same ID.
        $this->assertSame($before[$id], $after, $id);
      }
      else {
        // One was on: the card gets a new HTML ID once; same HTML otherwise.
        $strip = static fn (string $html): string => preg_replace('/rls-[0-9a-f]{8,}/', 'rls-ID', $html);
        $this->assertNotSame($before[$id], $after, $id);
        $this->assertSame($strip($before[$id]), $strip($after), $id);
      }
    }
    // Second run: nothing changes.
    $sandbox = [];
    do {
      $message = ravnur_live_stream_post_update_click_play_with_sound($sandbox);
    } while (($sandbox['#finished'] ?? 1) < 1);
    $this->assertStringContainsString('Updated 0 block layout block(s)', $message);
    foreach (array_keys($blocks) as $id) {
      $this->assertSame($saved[$id], Block::load($id)->get('settings'), "$id: second run changes nothing");
    }
  }

  /**
   * Layout Builder sections keep the stored order: IDs stay when both were off.
   */
  public function testSectionIdsKept(): void {
    require_once \Drupal::service('extension.list.module')->getPath('ravnur_live_stream') . '/ravnur_live_stream.post_update.php';
    foreach ($this->blocks() as $id => $configuration) {
      $new = _ravnur_live_stream_click_play_with_sound($configuration);
      $this->assertIsArray($new, $id);
      $this->assertNull(_ravnur_live_stream_click_play_with_sound($new), "$id: second run changes nothing");
      $expected = $configuration;
      unset($expected['stream']['autostart_muted'], $expected['stream']['try_sound']);
      $this->assertSame($expected, $new, $id);
      $before = $this->renderCard($configuration);
      $after = $this->renderCard($new);
      if (empty($configuration['stream']['autostart_muted']) && empty($configuration['stream']['try_sound'])) {
        $this->assertSame($before, $after, "$id: same HTML and ID");
      }
      else {
        $strip = static fn (string $html): string => preg_replace('/rls-[0-9a-f]{8,}/', 'rls-ID', $html);
        $this->assertNotSame($before, $after, "$id: new ID once");
        $this->assertSame($strip($before), $strip($after), $id);
      }
    }
  }

  /**
   * 1.4.8: the note says full screen, and names the past-meetings button.
   */
  public function testLiveNoteNamesWatchButton(): void {
    $renderer = $this->container->get('ravnur_live_stream.renderer');
    $method = new \ReflectionMethod($renderer, 'liveNoteText');
    $this->assertSame('Live meetings may start muted. Use the player’s volume button (on a small screen, open the player full screen first), or use “Watch on MeckTV.”', $method->invoke($renderer, ['past_label' => 'Watch on MeckTV'], 'https://watch.mecknc.gov'));
    $this->assertSame('Live meetings may start muted. Use the player’s volume button (on a small screen, open the player full screen first).', $method->invoke($renderer, ['past_label' => ''], ''));
  }

}
