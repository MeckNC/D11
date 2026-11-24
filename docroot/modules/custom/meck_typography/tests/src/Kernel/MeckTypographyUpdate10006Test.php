<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\Component\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Accessibility;
use Drupal\meck_typography\PaletteColor;
use PHPUnit\Framework\Attributes\Group;

/**
 * Update 10006: Form help / Form input #565C65 -> Dark Grey #5D594D (1.0.10).
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyUpdate10006Test extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'meck_component_base',
    'meck_colors',
    'meck_typography',
  ];

  /**
   * The 1.0.9 seed values that update 10006 changes.
   */
  public const SEED_109 = [
    'form_help' => [
      'color' => '#565C65',
      'color_token' => 'text-muted',
      'note' => "meck theme .usa-hint color is #a1a1a4, which is 2.58:1 on white and fails 4.5:1, so the seed uses the MeckNC muted gray #565C65 (6.74:1, 1.0.7). .usa-checkbox__label-description is 0.98rem.",
    ],
    'form_input' => [
      'color' => '#565C65',
      'color_token' => 'text-muted',
      'border' => '1px solid #565C65',
      'note' => "meck theme .usa-input and related: Merriweather 1.1rem / 1.4, color #565c65, padding 0.5rem, max-width 20rem. Line height 1.4 will warn. Color #565C65 on white should be checked for contrast.",
    ],
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_colors', 'meck_typography']);
    $this->installEntitySchema('user');
    \Drupal::moduleHandler()->loadInclude('meck_typography', 'install');
  }

  /**
   * Puts the two styles back to their 1.0.9 seed values.
   */
  protected function seed109(array $override = []): void {
    foreach (array_replace_recursive(self::SEED_109, $override) as $id => $values) {
      $c = $this->config('meck_typography.style.' . $id);
      foreach ($values as $k => $v) {
        $c->set($k, $v);
      }
      $c->save();
    }
  }

  /**
   * All meck_typography configs except the two form styles.
   */
  protected function others(): array {
    $out = [];
    $factory = \Drupal::configFactory();
    foreach ($factory->listAll('meck_typography.') as $name) {
      if (!in_array($name, ['meck_typography.style.form_help', 'meck_typography.style.form_input'], TRUE)) {
        $out[$name] = $factory->get($name)->getRawData();
      }
    }
    return $out;
  }

  /**
   * The new color is a base palette color, passes 4.5:1, and is the role.
   */
  public function testNewColorIsThePaletteColor(): void {
    $this->assertSame('county_2020/dark_grey', PaletteColor::refForHex('#5D594D', FALSE));
    $this->assertNull(PaletteColor::refForHex('#565C65'));
    $this->assertGreaterThanOrEqual(7.0, round(Accessibility::contrast('#5D594D', '#FFFFFF'), 2));
    // County 2020 (the meck theme's group): the "text-muted" role (the
    // styles' color_token) and "border-strong" are Dark Grey too.
    $semantic = $this->config('meck_colors.group.county_2020')->get('semantic');
    $this->assertSame('dark_grey', $semantic['text-muted']);
    $this->assertSame('dark_grey', $semantic['border-strong']);
  }

  /**
   * A fresh install: Form input Dark Grey; Form help Dark Grey #5D594D too.
   */
  public function testNewInstallSeed(): void {
    $help = $this->config('meck_typography.style.form_help');
    $input = $this->config('meck_typography.style.form_input');
    // 1.0.11 (Round 1 item 4): Form help keeps Dark Grey #5D594D, the
    // closest passing palette gray; so does Form input.
    $this->assertSame('#5D594D', $help->get('color'));
    $this->assertSame('county_2020/dark_grey', $help->get('color_token'));
    $this->assertSame('#5D594D', $input->get('color'));
    $this->assertSame('1px solid #5D594D', $input->get('border'));
    $this->assertSame('county_2020/dark_grey', $input->get('color_token'));
    $this->assertStringNotContainsString('1.4, color #565c65', $input->get('note'));
    $this->assertStringContainsString('#5D594D', $help->get('note'));
  }

  /**
   * A 1.0.9 site: both styles move to Dark Grey, nothing else changes.
   */
  public function testSeedIsUpdated(): void {
    $this->seed109();
    $before = $this->others();
    $message = (string) meck_typography_update_10006();
    $this->assertStringContainsString('form_help.color #565C65 to #5D594D', $message);
    $this->assertStringContainsString('form_input.color #565C65 to #5D594D', $message);
    $this->assertStringContainsString('form_input.border 1px solid #565C65 to 1px solid #5D594D', $message);
    foreach (['form_help', 'form_input'] as $id) {
      $c = $this->config('meck_typography.style.' . $id);
      $this->assertSame('#5D594D', $c->get('color'), $id);
      $this->assertSame('text-muted', $c->get('color_token'), $id);
      // The note is the 1.0.10 seed note.
      $this->assertSame($this->seedNote($id), $c->get('note'), $id);
    }
    $this->assertSame('1px solid #5D594D', $this->config('meck_typography.style.form_input')->get('border'));
    $this->assertSame($before, $this->others());
    // The tokens carry the new color, and the old gray is gone from them.
    $typography = $this->container->get('meck_typography.typography');
    $typography->invalidate();
    $css = $typography->css()['css'];
    $this->assertStringContainsString('#5D594D', $css);
    $this->assertStringNotContainsStringIgnoringCase('#565C65', $css);
    // Running it again changes nothing.
    $snapshot = \Drupal::configFactory()->get('meck_typography.style.form_input')->getRawData();
    $this->assertStringContainsString('Nothing was still #565C65', (string) meck_typography_update_10006());
    $this->assertSame($snapshot, \Drupal::configFactory()->get('meck_typography.style.form_input')->getRawData());
  }

  /**
   * The 1.0.10 seed note of a style (config/install; Form help fixed).
   */
  protected function seedNote(string $id): string {
    if ($id === 'form_help') {
      // 1.0.11 changed the Form help seed note; 10006 writes the 1.0.10 one.
      return "meck theme .usa-hint color is #a1a1a4, which is 2.58:1 on white and fails 4.5:1, so the seed uses MeckNC Colors County 2020 Dark Grey #5D594D (7.00:1, 1.0.10; #565C65 in 1.0.7-1.0.9 was not a palette color). .usa-checkbox__label-description is 0.98rem.";
    }
    $path = \Drupal::service('extension.list.module')->getPath('meck_typography');
    $data = Yaml::decode(file_get_contents($path . "/config/install/meck_typography.style.$id.yml"));
    return $data['note'];
  }

  /**
   * Lower case and extra spaces are the same seed.
   */
  public function testSeedVariantsAreUpdated(): void {
    $this->seed109([
      'form_help' => ['color' => '#565c65'],
      'form_input' => ['color' => ' #565c65 ', 'border' => '1px  solid  #565c65'],
    ]);
    meck_typography_update_10006();
    $this->assertSame('#5D594D', $this->config('meck_typography.style.form_help')->get('color'));
    $this->assertSame('#5D594D', $this->config('meck_typography.style.form_input')->get('color'));
    $this->assertSame('1px solid #5D594D', $this->config('meck_typography.style.form_input')->get('border'));
  }

  /**
   * A site's own color, border, token or note is kept, field by field.
   */
  public function testCustomisedValuesAreKept(): void {
    $this->seed109([
      'form_help' => ['color' => '#211746', 'note' => 'Our note'],
      'form_input' => ['border' => '2px solid #565C65'],
    ]);
    $this->config('meck_typography.style.form_input')->set('color_token', 'our-token')->save();
    $message = (string) meck_typography_update_10006();
    $help = $this->config('meck_typography.style.form_help');
    $input = $this->config('meck_typography.style.form_input');
    $this->assertSame('#211746', $help->get('color'));
    $this->assertSame('Our note', $help->get('note'));
    $this->assertSame('text-muted', $help->get('color_token'));
    // Input: the color was still the seed, so it moves; its own border and
    // token are kept.
    $this->assertSame('#5D594D', $input->get('color'));
    $this->assertSame('2px solid #565C65', $input->get('border'));
    $this->assertSame('our-token', $input->get('color_token'));
    $this->assertStringContainsString('Kept: form_help.color (#211746); form_input.border (2px solid #565C65)', $message);
    // Empty values (inherit) are kept too.
    $this->seed109([
      'form_help' => ['color' => ''],
      'form_input' => ['color' => '', 'border' => ''],
    ]);
    meck_typography_update_10006();
    $this->assertSame('', $this->config('meck_typography.style.form_help')->get('color'));
    $this->assertSame('', $this->config('meck_typography.style.form_input')->get('color'));
    $this->assertSame('', $this->config('meck_typography.style.form_input')->get('border'));
  }

  /**
   * If a site's palette has no #5D594D, nothing changes (palette only).
   */
  public function testNotInPaletteChangesNothing(): void {
    $this->seed109();
    $this->config('meck_colors.color.county_2020__dark_grey')->set('hex', '#5A5A5A')->save();
    \Drupal::entityTypeManager()->getStorage('meck_color')->resetCache();
    $this->container->get('meck_colors.palette')->reset();
    $message = (string) meck_typography_update_10006();
    $this->assertStringContainsString('is not in this site', $message);
    $this->assertSame('#565C65', $this->config('meck_typography.style.form_help')->get('color'));
    $this->assertSame('1px solid #565C65', $this->config('meck_typography.style.form_input')->get('border'));
  }

  /**
   * A site that deleted a style is left alone.
   */
  public function testDeletedStyleIsLeftAlone(): void {
    $this->seed109();
    $this->config('meck_typography.style.form_help')->delete();
    $message = (string) meck_typography_update_10006();
    $this->assertStringContainsString('form_help (style does not exist)', $message);
    $this->assertTrue($this->config('meck_typography.style.form_help')->isNew());
    $this->assertSame('#5D594D', $this->config('meck_typography.style.form_input')->get('color'));
  }

}
