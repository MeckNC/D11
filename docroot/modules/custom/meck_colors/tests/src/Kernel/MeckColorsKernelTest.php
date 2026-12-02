<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_colors\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Form\FormStateInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use Drupal\meck_colors\Element\ColorPicker;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_colors\Entity\MeckColorGroup;
use Drupal\meck_colors\Form\ColorsOverviewForm;
use Drupal\meck_colors\Form\PickerPreviewForm;
use Drupal\meck_colors\Palette;

/**
 * Seed install, CRUD, token output, contrast, hidden colors and the picker.
 *
 * @group meck_colors
 */
#[Group('meck_colors')]
class MeckColorsKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_colors'];

  /**
   * The palette service.
   *
   * @var \Drupal\meck_colors\Palette
   */
  protected $palette;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_colors']);
    $this->palette = $this->container->get('meck_colors.palette');
  }

  /**
   * Seed config installs without config:import.
   */
  public function testSeedInstalled(): void {
    $this->assertCount(3, MeckColorGroup::loadMultiple());
    $this->assertCount(46, MeckColor::loadMultiple());
    $this->assertSame('county_2027', $this->palette->defaultGroupId());
    $this->assertSame(['county_2027', 'park_and_rec', 'county_2020'], array_keys($this->palette->groups()));
    $this->assertCount(19, $this->palette->colors('county_2027'));
    $this->assertCount(13, $this->palette->colors('park_and_rec'));
    $this->assertCount(14, $this->palette->colors('county_2020'));
    $this->assertSame('#709FAB', $this->palette->hex('county_2027/teal:light-3'));
    $this->assertSame('var(--meck-county-2027-teal)', $this->palette->cssVar('county_2027/teal'));
    $this->assertSame('var(--meck-color-button-bg)', $this->palette->semanticVar('button-bg'));
    $this->assertNull($this->palette->hex('county_2020/teal:dark-1'));
    // Every seeded entity validates against the schema (KernelTestBase
    // enables strict schema checking on save, too).
    $color = MeckColor::load('county_2027__navy');
    $this->assertSame('generated', $color->getShadeSource());
    $this->assertSame(['config' => ['meck_colors.group.county_2027']], $color->getDependencies());
  }

  /**
   * Create, read, update; shades filled; solid groups store none.
   */
  public function testCrud(): void {
    $c = MeckColor::create(['group' => 'county_2027', 'color_key' => 'coral', 'label' => 'Coral', 'hex' => 'ff7f50', 'weight' => 50]);
    $c->save();
    $this->assertSame('county_2027__coral', $c->id());
    $c = MeckColor::load('county_2027__coral');
    $this->assertSame('#FF7F50', $c->getHex());
    $this->assertSame('#E67248', $c->getShades()['dark'][0]);
    $this->assertCount(6, $c->getShades()['light']);
    $c->set('hex', '#337687')->save();
    $this->assertSame('#337687', MeckColor::load('county_2027__coral')->getHex());

    $solid = MeckColor::create(['group' => 'county_2020', 'color_key' => 'navy', 'label' => 'Navy', 'hex' => '#001E62', 'shades' => ['dark' => ['#000000'], 'light' => []]]);
    $solid->save();
    $this->assertSame(['dark' => [], 'light' => []], MeckColor::load('county_2020__navy')->getShades());
    $this->assertSame('none', MeckColor::load('county_2020__navy')->getShadeSource());

    $g = MeckColorGroup::create(['id' => 'test', 'label' => 'Test', 'weight' => 9, 'sites' => ['*'], 'shades' => TRUE, 'semantic' => ['primary' => 'county_2027/teal']]);
    $g->save();
    $this->assertSame(['county_2027', 'park_and_rec', 'county_2020', 'test'], array_keys($this->palette->groups()));
  }

  /**
   * Generated CSS and the stylesheet follow saves (cache tags).
   */
  public function testTokenOutputAndInvalidation(): void {
    $before = $this->palette->css();
    $this->assertStringContainsString('--meck-color-primary: var(--meck-county-2027-teal);', $before['css']);
    $uri = $this->palette->cssUri();
    $this->assertNotNull($uri);
    $this->assertFileExists($uri);
    $this->assertSame($before['css'], file_get_contents($uri));

    MeckColor::create(['group' => 'county_2027', 'color_key' => 'coral', 'label' => 'Coral', 'hex' => '#FF7F50'])->save();
    $after = $this->palette->css();
    $this->assertNotSame($before['hash'], $after['hash']);
    $this->assertStringContainsString('--meck-county-2027-coral-light-6: #FFCCB9;', $after['css']);
    $this->assertStringContainsString($after['hash'], (string) $this->palette->cssUri());

    // Site default group (layer 3).
    $this->config('meck_colors.settings')->set('default_group', 'park_and_rec')->save();
    $this->assertStringContainsString('--meck-color-primary: var(--meck-park-and-rec-park-green);', $this->palette->css()['css']);
    $this->assertSame('#1B3A10', $this->palette->semanticMap()['primary']['hex']);
    // Per-site override.
    $this->config('meck_colors.settings')->set('semantic_overrides', ['link' => 'county_2027/navy'])->save();
    $this->assertSame('#001E62', $this->palette->semanticMap()['link']['hex']);
    // Automatic: the group that lists this site wins.
    $site = $this->palette->siteName();
    $this->config('meck_colors.settings')->set('default_group', '')->save();
    $this->assertSame('county_2027', $this->palette->defaultGroupId());
    MeckColorGroup::load('county_2020')->set('sites', [$site])->save();
    $this->assertSame('county_2020', $this->palette->defaultGroupId());

    // The library points at the generated file.
    $libs = meck_colors_library_info_build();
    $this->assertArrayHasKey($this->palette->cssUri(), $libs['tokens']['css']['base']);
  }

  /**
   * The "Aa" contrast check.
   */
  public function testContrast(): void {
    $this->assertSame('white text 5.1:1', $this->palette->aa('#337687')['label']);
    $this->assertSame('black text 6.1:1', $this->palette->aa('#DF663D')['label']);
    foreach ($this->palette->groups() as $gid => $g) {
      foreach ($this->palette->builder()->contrastReport($gid) as $r) {
        $this->assertTrue($r['pass'], "$gid {$r['fg']}/{$r['bg']}");
      }
    }
  }

  /**
   * Hidden colors leave pickers but keep their tokens.
   */
  public function testHidden(): void {
    MeckColor::load('county_2027__blush')->setHidden(TRUE)->save();
    $this->assertArrayNotHasKey('blush', $this->palette->colors('county_2027'));
    $this->assertArrayHasKey('blush', $this->palette->colors('county_2027', TRUE));
    $this->assertStringContainsString('--meck-county-2027-blush: #F1C0B4;', $this->palette->css()['css']);
    $this->assertArrayNotHasKey('county_2027/blush', $this->palette->options()['County 2027']);
    $this->assertSame('#F1C0B4', $this->palette->hex('county_2027/blush'));
    $this->assertTrue($this->palette->resolve('county_2027/blush')['hidden']);
  }

  /**
   * The meck_color_picker element: radios, shades, validation.
   */
  public function testPickerElement(): void {
    MeckColor::load('county_2027__blush')->setHidden(TRUE)->save();
    $form_builder = $this->container->get('form_builder');
    $form = $form_builder->getForm(PickerPreviewForm::class);
    $el = $form['button_color'];
    $this->assertSame('radiogroup', $el['#attributes']['role']);
    $radios = [];
    $walk = function ($e) use (&$walk, &$radios) {
      foreach ($e as $k => $child) {
        if (is_array($child) && str_starts_with((string) $k, '#') === FALSE) {
          if (($child['#type'] ?? '') === 'radio') {
            $radios[] = $child['#return_value'];
          }
          $walk($child);
        }
      }
    };
    $walk($el);
    $this->assertContains('county_2027/teal', $radios);
    $this->assertContains('county_2027/teal:dark-2', $radios);
    $this->assertContains('park_and_rec/park_green:light-1', $radios);
    $this->assertContains('county_2020/purple', $radios);
    $this->assertNotContains('county_2020/purple:dark-1', $radios);
    $this->assertNotContains('county_2027/blush', $radios);
    // Black darker and White lighter repeat the base, so they are skipped.
    $this->assertNotContains('county_2027/black:dark-1', $radios);
    $this->assertContains('county_2027/black:light-1', $radios);
    // 19 + 13 + 14 bases (Blush hidden: 18), shades for 2027 and Park and Rec.
    $this->assertSame(18 + 13 + 14, count(array_filter($radios, static fn($r) => !str_contains($r, ':'))));

    foreach (['county_2027/teal:dark-2' => TRUE, 'county_2020/teal' => TRUE, 'county_2020/teal:dark-2' => FALSE, 'county_2027/blush' => FALSE, 'nope' => FALSE, '' => FALSE] as $value => $valid) {
      $state = new FormState();
      $state->setValues(['button_color' => $value, 'op' => 'Try it']);
      $form_builder->submitForm(PickerPreviewForm::class, $state);
      $this->assertSame($valid, !$state->getErrors(), "value '$value'");
    }
  }

  /**
   * The group count label is derived from the colors listed in that group.
   *
   * Park and Rec has 13 seeded colors (not a stale 14). Adding a color
   * updates the label to match the new list length.
   */
  public function testGroupColorCountMatchesList(): void {
    $form = \Drupal::formBuilder()->getForm(ColorsOverviewForm::class);
    foreach (['county_2027' => 19, 'park_and_rec' => 13, 'county_2020' => 14] as $gid => $expected) {
      $this->assertSame((string) $expected, $form['group_' . $gid]['#attributes']['data-meck-color-count'], $gid . ' data-count');
      $meta = strip_tags((string) ($form['group_' . $gid]['meta']['#markup'] ?? ''));
      $this->assertStringContainsString($expected . ' colors', $meta, $gid . ' meta: ' . $meta);
      if ($gid === 'park_and_rec') {
        $this->assertStringNotContainsString('14 colors', $meta);
      }
      $rows = 0;
      foreach ($form['group_' . $gid]['colors_' . $gid] as $key => $row) {
        if (is_string($key) && $key !== '' && $key[0] !== '#') {
          $rows++;
        }
      }
      $this->assertSame($expected, $rows, $gid . ' table rows match the count label');
    }

    MeckColor::create([
      'group' => 'park_and_rec',
      'color_key' => 'test_extra',
      'label' => 'Test Extra',
      'hex' => '#123456',
      'weight' => 99,
    ])->save();
    $this->palette->reset();
    $form = \Drupal::formBuilder()->getForm(ColorsOverviewForm::class);
    $this->assertSame('14', $form['group_park_and_rec']['#attributes']['data-meck-color-count']);
    $meta = strip_tags((string) $form['group_park_and_rec']['meta']['#markup']);
    $this->assertStringContainsString('14 colors', $meta);
    $rows = 0;
    foreach ($form['group_park_and_rec']['colors_park_and_rec'] as $key => $row) {
      if (is_string($key) && $key !== '' && $key[0] !== '#') {
        $rows++;
      }
    }
    $this->assertSame(14, $rows);
  }

  /**
   * The six current theme colors are in County 2020 with their hex (1.0.2).
   */
  public function testThemeColorsSeeded(): void {
    $expected = [
      'poppy_red_adjusted' => '#D93838',
      'logo_blue' => '#001E62',
      'black' => '#333333',
      'white' => '#FFFFFF',
      'faded_purple' => '#F5F5FA',
      'overlay_gray' => '#F5F5F6',
    ];
    $this->assertSame(array_keys($expected), Palette::THEME_COLORS);
    foreach ($expected as $key => $hex) {
      $this->assertSame($hex, $this->palette->hex('county_2020/' . $key), $key);
    }
    // The 2020 brand colors keep their order in front of the theme colors.
    $this->assertSame(['teal', 'poppy_red', 'purple', 'dark_grey', 'cool_grey', 'gold', 'blue', 'green'], array_slice(array_keys($this->palette->colors('county_2020')), 0, 8));
  }

  /**
   * The post update adds missing theme colors once and keeps edited ones.
   */
  public function testThemeColorsPostUpdate(): void {
    MeckColor::load('county_2020__faded_purple')->delete();
    MeckColor::load('county_2020__black')->set('hex', '#222222')->save();
    \Drupal::moduleHandler()->loadInclude('meck_colors', 'php', 'meck_colors.post_update');
    $message = meck_colors_post_update_county_2020_theme_colors();
    $this->assertStringContainsString('Faded Purple', $message);
    $this->palette->reset();
    $this->assertSame('#F5F5FA', $this->palette->hex('county_2020/faded_purple'));
    // An existing color is not overwritten.
    $this->assertSame('#222222', $this->palette->hex('county_2020/black'));
    $this->assertStringContainsString('already', meck_colors_post_update_county_2020_theme_colors());
  }

  /**
   * The #refs property limits the picker to a list, keeping the current value.
   */
  public function testPickerRefsAllowList(): void {
    $base = [
      '#type' => 'meck_color_picker',
      '#title' => 'Background',
      '#shades' => FALSE,
      '#refs' => ['county_2020/white', 'county_2020/faded_purple', 'county_2020/overlay_gray'],
      '#parents' => ['bg'],
    ] + $this->container->get('element_info')->getInfo('meck_color_picker');
    $allowed = ColorPicker::allowedRefs($base);
    sort($allowed);
    $this->assertSame(['county_2020/faded_purple', 'county_2020/overlay_gray', 'county_2020/white'], $allowed);
    // A saved value outside the list stays allowed so it is never lost.
    $allowed = ColorPicker::allowedRefs(['#default_value' => 'county_2027/teal'] + $base);
    $this->assertContains('county_2027/teal', $allowed);
    $this->assertNotContains('county_2027/navy', $allowed);

    $element = $base + ['#value' => 'county_2020/white', '#default_value' => '', '#id' => 'edit-bg'];
    $form = [];
    $state = new FormState();
    $element = ColorPicker::processPicker($element, $state, $form);
    $radios = [];
    array_walk_recursive($element, static function ($v, $k) use (&$radios) {
      if ($k === '#return_value') {
        $radios[] = $v;
      }
    });
    sort($radios);
    $this->assertSame(['county_2020/faded_purple', 'county_2020/overlay_gray', 'county_2020/white'], $radios);
    // Only the County 2020 group is printed.
    $this->assertArrayHasKey('group_county_2020', $element);
    $this->assertArrayNotHasKey('group_county_2027', $element);
    $this->assertArrayNotHasKey('group_park_and_rec', $element);
  }

  /**
   * Gradient choices (1.1.6): the swatch and input carry the gradient.
   */
  public function testPickerGradientExtra(): void {
    $gradient = 'linear-gradient(84deg,#213F7D 17.22%,rgba(33,63,125,0) 71.49%)';
    $form = new class($gradient) implements \Drupal\Core\Form\FormInterface {

      public function __construct(private string $gradient) {}

      public function getFormId() {
        return 'meck_colors_gradient_extra_test';
      }

      public function buildForm(array $form, FormStateInterface $form_state) {
        $form['g'] = [
          '#type' => 'meck_color_picker',
          '#title' => 'Gradient color',
          '#groups' => [],
          '#extra' => [
            'dark_blue' => ['label' => 'Dark Blue', 'hex' => '#213F7D', 'gradient' => $this->gradient, 'text' => '#FFFFFF'],
            'bad' => ['label' => 'Bad', 'hex' => '#000000', 'gradient' => 'url(x)'],
          ],
          '#shades' => FALSE,
          '#default_value' => 'dark_blue',
        ];
        return $form;
      }

      public function validateForm(array &$form, FormStateInterface $form_state) {}

      public function submitForm(array &$form, FormStateInterface $form_state) {}

    };
    $built = $this->container->get('form_builder')->getForm($form);
    $html = (string) $this->container->get('renderer')->renderInIsolation($built);
    $this->assertStringContainsString('data-gradient="' . $gradient . '"', $html);
    $this->assertStringContainsString('background-image:' . $gradient, html_entity_decode($html));
    // An unsafe value is never printed.
    $this->assertStringNotContainsString('url(x)', $html);
  }

}
