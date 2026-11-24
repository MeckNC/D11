<?php

declare(strict_types=1);

namespace Drupal\Tests\ravnur_live_stream\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\block\Entity\Block;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\ravnur_live_stream\StreamData;
use Drupal\ravnur_live_stream\StreamStyles;
use PHPUnit\Framework\Attributes\Group;

/**
 * Card colors as MeckNC Colors pickers (1.3.12) and their post update.
 *
 * Uses real block configurations saved by 1.3.11 (fixture): every card
 * style, two 1.0.x keys and an unknown style. Saved blocks must render the
 * same HTML after the post update, which must change nothing on a second
 * run.
 *
 * @group ravnur_live_stream
 */
#[Group('ravnur_live_stream')]
class RavnurLiveStreamCardColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block'];

  /**
   * The 1.3.11 block configurations, keyed by case.
   *
   * @var array<string, array<string, mixed>>
   */
  protected array $fixture;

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
    $hosts = ['mecknc.ravnur.com', 'mecklenburg-embed.ravnur.com'];
    $this->config('ravnur_live_stream.settings')->set('allowed_hosts', $hosts)->save();
    $this->fixture = Yaml::decode(file_get_contents(__DIR__ . '/../../fixtures/blocks-1.3.11.yml'));
    // 1.4.1 removed autostart_muted and try_sound from the config schema
    // (RavnurLiveStreamClickSoundTest covers their post update with these
    // same blocks); this test saves the blocks as 1.3.12 to 1.4.0 leave them.
    foreach ($this->fixture as &$configuration) {
      unset($configuration['stream']['autostart_muted'], $configuration['stream']['try_sound']);
    }
    unset($configuration);
  }

  /**
   * Renders a block configuration to HTML.
   */
  protected function renderCard(array $configuration): string {
    // Each render is a page of its own (no "--2" ID suffixes).
    Html::resetSeenIds();
    $plugin = \Drupal::service('plugin.manager.block')->createInstance('ravnur_live_stream', $configuration);
    $build = $plugin->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * The post update maps every saved card; the HTML stays the same.
   */
  public function testPostUpdateKeepsSavedCards(): void {
    $before = $stored = [];
    foreach ($this->fixture as $case => $configuration) {
      Block::create([
        'id' => str_replace('-', '_', $case),
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'ravnur_live_stream',
        'settings' => $configuration,
      ])->save();
      $before[$case] = $this->renderCard(Block::load(str_replace('-', '_', $case))->get('settings'));
      $stored[$case] = Block::load(str_replace('-', '_', $case))->get('settings');
      $this->assertStringContainsString('class="rls ', $before[$case], $case);
    }
    require_once \Drupal::service('extension.list.module')->getPath('ravnur_live_stream') . '/ravnur_live_stream.post_update.php';
    $sandbox = [];
    do {
      ravnur_live_stream_post_update_card_color_pickers($sandbox);
    } while (($sandbox['#finished'] ?? 1) < 1);
    $saved = [];
    foreach (array_keys($this->fixture) as $case) {
      $saved[$case] = Block::load(str_replace('-', '_', $case))->get('settings');
    }
    // Second run: nothing changes.
    $sandbox = [];
    do {
      ravnur_live_stream_post_update_card_color_pickers($sandbox);
    } while (($sandbox['#finished'] ?? 1) < 1);
    $expected_style = [
      'style_none' => '',
      'style_color-faded-purple' => 'color-faded-purple',
      'style_color-overlay-gray' => 'color-overlay-gray',
      'style_primary-color-purple' => 'primary-color-purple',
      'style_secondary-color-logo-blue' => 'secondary-color-logo-blue',
      'style_primary-color-teal' => 'primary-color-teal',
      'style_meck_teal' => 'primary-color-teal',
      'style_meck_faded_purple' => 'color-faded-purple',
      'style_bogus' => '',
    ];
    foreach ($this->fixture as $case => $configuration) {
      $settings = Block::load(str_replace('-', '_', $case))->get('settings');
      $this->assertSame($saved[$case], $settings, "$case: second run changes nothing");
      $stream = $settings['stream'];
      $this->assertSame($expected_style[$case], $stream['style'], $case);
      $this->assertSame('', $stream['text_color'], $case);
      $this->assertSame('', $stream['accent_color'], $case);
      // Everything else in the block is unchanged.
      $old = $stored[$case]['stream'];
      unset($old['style'], $old['text_color'], $old['accent_color'], $stream['style'], $stream['text_color'], $stream['accent_color']);
      // (Saving may sort the keys by the config schema.)
      ksort($old);
      ksort($stream);
      $this->assertSame($old, $stream, $case);
      $after = $this->renderCard($settings);
      if ($configuration['stream']['style'] === $expected_style[$case]) {
        $this->assertSame($before[$case], $after, $case);
      }
      else {
        // A 1.0.x or unknown key is now saved as the key it rendered as, so
        // only the HTML ID (seeded from the saved values) differs.
        $strip = static fn (string $html): string => preg_replace('/rls-[0-9a-f]{8,}/', 'rls-ID', $html);
        $this->assertSame($strip($before[$case]), $strip($after), $case);
      }
      // No inline card colors on the card itself.
      $this->assertDoesNotMatchRegularExpression('/data-rls-title="[^"]*" style=/', $after, $case);
    }
  }

  /**
   * The three pickers open on the colors each card shows today.
   */
  public function testPickersPreloadCurrentColors(): void {
    $expected = [
      // Background ref, text ref, accent ref.
      'style_none' => ['', '', 'county_2020/teal'],
      'style_color-faded-purple' => ['county_2020/faded_purple', '', 'county_2020/teal'],
      'style_color-overlay-gray' => ['county_2020/overlay_gray', '', 'county_2020/teal'],
      'style_primary-color-purple' => ['county_2020/purple', 'county_2020/white', 'county_2020/blue'],
      'style_secondary-color-logo-blue' => ['county_2020/logo_blue', 'county_2020/white', 'county_2020/blue'],
      'style_primary-color-teal' => ['county_2020/teal', 'county_2020/white', 'county_2020/white'],
      'style_meck_teal' => ['county_2020/teal', 'county_2020/white', 'county_2020/white'],
    ];
    foreach ($expected as $case => [$background, $text, $accent]) {
      $built = \Drupal::formBuilder()->getForm(new class($this->fixture[$case]['stream']) extends FormBase {

        /**
         * Keeps the saved stream values.
         */
        public function __construct(protected array $stream) {}

        /**
         * {@inheritdoc}
         */
        public function getFormId() {
          return 'rls_card_colors_test';
        }

        /**
         * {@inheritdoc}
         */
        public function buildForm(array $form, FormStateInterface $form_state) {
          $form['stream'] = [
            '#type' => 'ravnur_live_stream',
            '#title' => 'Live stream',
            '#default_value' => $this->stream,
          ];
          return $form;
        }

        /**
         * {@inheritdoc}
         */
        public function submitForm(array &$form, FormStateInterface $form_state) {}

      });
      $card = $built['stream']['card'];
      foreach (['style' => $background, 'text_color' => $text, 'accent_color' => $accent] as $field => $value) {
        $this->assertSame('meck_color_picker', $card[$field]['#type'], "$case $field");
        $this->assertSame($value, (string) $card[$field]['#default_value'], "$case $field");
      }
      $this->assertContains('county_2020/purple', $card['style']['#refs']);
      $this->assertSame(StreamStyles::TEXT_REFS, $card['text_color']['#refs']);
    }
  }

  /**
   * Cleaning, contrast checks and the inline custom properties.
   */
  public function testChosenColors(): void {
    // The picker ref is saved as the theme name, as before.
    $this->assertSame('primary-color-purple', StreamStyles::key('county_2020/purple'));
    $this->assertSame('color-faded-purple', StreamData::normalize(['style' => 'county_2020/faded_purple'])['style']);
    $this->assertSame('', StreamStyles::key('county_2020/gold'));
    // The style's own colors are saved as ''.
    $this->assertSame('', StreamStyles::textColor('county_2020/white', 'primary-color-purple'));
    $this->assertSame('', StreamStyles::accentColor('county_2020/teal', ''));
    // Readable choices are kept; unreadable ones are not saved.
    $this->assertSame('county_2020/black', StreamStyles::textColor('county_2020/black', 'color-faded-purple'));
    $this->assertSame('', StreamStyles::textColor('county_2020/black', 'primary-color-purple'));
    $this->assertNotNull(StreamStyles::textFailure('county_2020/purple', 'secondary-color-logo-blue'));
    $this->assertSame('county_2020/gold', StreamStyles::accentColor('county_2020/gold', 'primary-color-purple'));
    // Gold is only 2.7:1 on faded purple: not a usable accent bar there.
    $this->assertSame('', StreamStyles::accentColor('county_2020/gold', 'color-faded-purple'));
    $this->assertSame('', StreamStyles::accentColor('county_2020/teal', 'primary-color-teal'));
    $this->assertSame('', StreamStyles::textColor('county_2020/gold', ''), 'not offered for text');
    // Inline custom properties use the palette token with the hex fallback.
    $this->assertSame('', StreamStyles::colorStyle('color-faded-purple', '', 'county_2020/teal'));
    $this->assertSame(
      '--rls-text: var(--meck-county-2020-black, #333333); --rls-heading: var(--meck-county-2020-black, #333333); --rls-link: var(--meck-county-2020-black, #333333); --rls-accent: var(--meck-county-2020-purple, #211746)',
      StreamStyles::colorStyle('color-faded-purple', 'county_2020/black', 'county_2020/purple'),
    );
    $this->assertSame('--rls-accent: var(--meck-county-2020-gold, #c1962e)', StreamStyles::colorStyle('primary-color-purple', '', 'county_2020/gold'));
    // A card with chosen colors prints them on the card.
    $configuration = $this->fixture['style_color-faded-purple'];
    $configuration['stream']['text_color'] = 'county_2020/black';
    $configuration['stream']['accent_color'] = 'county_2020/purple';
    $html = $this->renderCard($configuration);
    $this->assertStringContainsString('style="--rls-text: var(--meck-county-2020-black, #333333);', $html);
    $this->assertStringContainsString('--rls-accent: var(--meck-county-2020-purple, #211746)"', $html);
  }

}
