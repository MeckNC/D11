<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use PHPUnit\Framework\Attributes\Group;

/**
 * The shared colors with the MeckNC Colors palette installed.
 *
 * @group meck_component_base
 */
#[Group('meck_component_base')]
class ComponentColorsKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_colors'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_colors']);
  }

  /**
   * Every theme name resolves in the palette to the theme's own hex.
   *
   * This is what keeps saved values rendering exactly the same.
   */
  public function testEveryThemeNameHasTheSameHexInThePalette(): void {
    $this->assertTrue(ComponentColors::available());
    $palette = $this->container->get('meck_colors.palette');
    foreach (ComponentColors::COLORS as $name => $info) {
      $this->assertNotNull($palette->resolve($info['ref']), $name);
      $this->assertSame($info['hex'], strtolower((string) $palette->hex($info['ref'])), $name);
      $this->assertSame($info['hex'], ComponentColors::hex($name), $name);
    }
    foreach (ButtonStyles::COLORS as $name => $info) {
      $this->assertSame($info['hex'], ButtonStyles::hex($name), $name);
    }
  }

  /**
   * The picker element offers exactly the role's colors.
   */
  public function testPickerElement(): void {
    $bg = ComponentColors::element('background', 'color-faded-purple');
    $this->assertSame('meck_color_picker', $bg['#type']);
    $this->assertSame('county_2020/faded_purple', $bg['#default_value']);
    // 1.5.0: the theme backgrounds first, then every visible palette color
    // that keeps body text and links at 4.5:1.
    $this->assertSame(['county_2020/white', 'county_2020/faded_purple', 'county_2020/overlay_gray'], array_slice($bg['#refs'], 0, 3));
    $this->assertContains('park_and_rec/light_turquoise_50', $bg['#refs']);
    // 1.5.1: the 7 mid-tone tints pass with darker muted text; dark
    // backgrounds are still dropped.
    foreach (ComponentColors::BACKGROUND_TINTS as $ref) {
      $this->assertContains($ref, $bg['#refs'], $ref);
    }
    $this->assertNotContains('county_2027/navy', $bg['#refs']);
    foreach ($bg['#refs'] as $ref) {
      $this->assertTrue(ComponentColors::roleColorOk('background', (string) ComponentColors::hex($ref)), $ref);
    }
    $this->assertFalse($bg['#shades']);
    $this->assertSame('None (use the section background)', (string) $bg['#empty_option']);
    $hl = ComponentColors::element('highlight', 'text-color-black');
    // The 12 theme highlights first, then palette colors at 3:1 on white.
    $this->assertSame(array_map(fn($n) => ComponentColors::COLORS[$n]['ref'], ComponentColors::names('highlight')), array_slice($hl['#refs'], 0, count(ComponentColors::names('highlight'))));
    $this->assertCount(12, ComponentColors::names('highlight'));
    $this->assertContains('park_and_rec/park_green', $hl['#refs']);
    $this->assertSame('county_2020/black', $hl['#default_value']);
    // Buttons: the 10 theme colors plus other palette colors with readable
    // text, never plain poppy red.
    $btn = ComponentColors::element('button', '');
    $this->assertSame('', $btn['#default_value']);
    $this->assertSame(array_map(fn($n) => ComponentColors::COLORS[$n]['ref'], ComponentColors::names('button')), array_slice($btn['#refs'], 0, 10));
    $this->assertGreaterThan(10, count($btn['#refs']));
    $this->assertNotContains('county_2020/poppy_red', $btn['#refs']);
    $this->assertNotContains('county_2020/faded_purple', $btn['#refs']);
    $this->assertNotContains('county_2020/white', $btn['#refs']);
    // Narrowed accent without the empty choice.
    $acc = ComponentColors::element('accent', 'teal', [], FALSE, ['primary-color-purple', 'primary-color-teal']);
    $this->assertSame('county_2020/teal', $acc['#default_value']);
    $this->assertFalse($acc['#empty_option']);
    // 1.5.0: the two theme names first, then other palette accents.
    $this->assertSame(['county_2020/purple', 'county_2020/teal'], array_slice($acc['#refs'], 0, 2));
    $this->assertNotContains('county_2020/gold', array_slice($acc['#refs'], 2));
    // Closed: only the theme names (the tournament bracket's Poppy list).
    $closed = ComponentColors::element('accent', 'teal', [], FALSE, ['primary-color-purple', 'primary-color-teal'], FALSE);
    $this->assertSame(['county_2020/purple', 'county_2020/teal'], $closed['#refs']);
  }

  /**
   * The picker element builds and offers only the allowed swatches.
   */
  public function testPickerRenders(): void {
    $form_object = new class() extends FormBase {

      /**
       * {@inheritdoc}
       */
      public function getFormId() {
        return 'meck_component_base_colors_test';
      }

      /**
       * {@inheritdoc}
       */
      public function buildForm(array $form, FormStateInterface $form_state) {
        $form['c'] = ComponentColors::element('background', 'color-white', ['#title' => 'Background']);
        return $form;
      }

      /**
       * {@inheritdoc}
       */
      public function submitForm(array &$form, FormStateInterface $form_state) {}

    };
    $built = $this->container->get('form_builder')->getForm($form_object);
    $html = (string) $this->container->get('renderer')->renderInIsolation($built);
    $this->assertStringContainsString('county_2020/white', $html);
    $this->assertStringContainsString('county_2020/faded_purple', $html);
    $this->assertStringNotContainsString('county_2020/purple"', $html);
    // 1.5.0: light palette backgrounds are offered, dark ones are not.
    $this->assertStringContainsString('park_and_rec/light_turquoise_50', $html);
    $this->assertStringContainsString('county_2027/periwinkle"', $html);
    $this->assertStringNotContainsString('county_2027/navy"', $html);
    // meck_colors 1.1.0: the dialog button is rendered (hidden until the
    // picker script runs).
    $this->assertStringContainsString('class="mcp__trigger"', $html);
    $this->assertStringContainsString('aria-haspopup="dialog"', $html);
  }

  /**
   * Palette refs save as theme names; other refs only for buttons.
   */
  public function testRefsAndButtons(): void {
    $this->assertSame('color-faded-purple', DisplayOptions::background('county_2020/faded_purple'));
    // 1.5.1: a light palette background and the mid-tone tints are kept as
    // refs; a dark one (body text would fail 4.5:1) is still dropped.
    $this->assertSame('park_and_rec/light_turquoise_50', DisplayOptions::background('park_and_rec/light_turquoise_50'));
    $this->assertSame('county_2027/periwinkle', DisplayOptions::background('county_2027/periwinkle'));
    $this->assertSame('', DisplayOptions::background('county_2027/navy'));
    $this->assertSame('primary-color-teal', ButtonStyles::color('county_2020/teal'));
    $this->assertSame('primary-color-poppy-red-adjusted', ButtonStyles::color('county_2020/poppy_red'));
    // An existing palette color with readable text works on a button.
    $palette = $this->container->get('meck_colors.palette');
    $ok = NULL;
    foreach ($palette->colors('county_2027') as $key => $color) {
      if (ButtonStyles::textOn(strtolower($color->getHex())) !== NULL) {
        $ok = 'county_2027/' . $key;
        break;
      }
    }
    $this->assertNotNull($ok);
    $this->assertSame($ok, ButtonStyles::color($ok));
    $b = ButtonStyles::build('primary', $ok, 'x');
    $this->assertStringContainsString('--x-btn-bg:' . strtolower($palette->hex($ok)), $b['style']);
    // A missing palette color is dropped.
    $this->assertSame('', ButtonStyles::color('county_2027/no_such_color'));
    // Heading highlight with a ref.
    $props = Heading::props(['heading' => 'Hi', 'heading_highlight' => 'county_2020/teal']);
    $this->assertSame(['meckco-highlight', 'primary-color-teal'], $props['class_list']);
  }

  /**
   * The button output for every saved color is the same as in 1.4.1.
   */
  public function testButtonOutputUnchanged(): void {
    // 1.4.1 output for Teal, Primary and Secondary, on white.
    $p = ButtonStyles::build('primary', 'primary-color-teal', 'ddr');
    $this->assertSame([
      'usa-button',
      ButtonStyles::STYLES['primary'],
      'ddr__button--custom',
      'ddr__button--primary-color-teal',
    ], $p['classes']);
    $this->assertSame('--ddr-btn-bg:#00768a;--ddr-btn-fg:#ffffff;--ddr-btn-border:#00768a;--ddr-btn-hover-bg:#ffffff;--ddr-btn-hover-fg:#00768a;--ddr-btn-hover-border:#00768a;', $p['style']);
    $s = ButtonStyles::build('secondary', 'primary-color-teal', 'ddr');
    $this->assertSame('--ddr-btn-bg:transparent;--ddr-btn-fg:#00768a;--ddr-btn-border:#00768a;--ddr-btn-hover-bg:#00768a;--ddr-btn-hover-fg:#ffffff;--ddr-btn-hover-border:#00768a;', $s['style']);
    $this->assertSame('', ButtonStyles::build('primary', '', 'ddr')['style']);
  }

}
