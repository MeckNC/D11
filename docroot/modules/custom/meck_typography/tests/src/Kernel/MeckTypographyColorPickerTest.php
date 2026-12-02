<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_colors\Element\ColorPicker;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use Drupal\meck_typography\Form\OverviewForm;
use Drupal\meck_typography\PaletteColor;
use PHPUnit\Framework\Attributes\Group;

/**
 * Style Color fields use the MeckNC Colors picker, still save hex (1.0.9).
 *
 * 1.0.10: the Form help and Form input seeds are County 2020 Dark Grey.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyColorPickerTest extends KernelTestBase {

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
   * Seed hex => the palette ref it shows as (NULL = not in the palette).
   */
  public const SEED_MAP = [
    '#213F7D' => 'county_2027/county_dark_blue',
    '#211746' => 'county_2020/purple',
    '#1B3B3B' => 'county_2027/dark_teal',
    '#333333' => 'county_2020/black',
    '#000000' => 'county_2027/black',
    '#FFFFFF' => 'county_2027/white',
    '#5D594D' => 'county_2020/dark_grey',
    // 1.0.14: Component heading.
    '#00768A' => 'county_2020/teal',
    // 1.0.11: visited link, Mike's override, not a palette color.
    '#54278F' => NULL,
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_colors', 'meck_typography']);
    $this->installEntitySchema('user');
    $this->container->get('router.builder')->rebuild();
  }

  /**
   * Every seed hex maps to the palette color with the same hex, or none.
   */
  public function testSeedMapping(): void {
    $this->assertTrue(PaletteColor::available());
    $seen = [];
    foreach (MeckTypeStyle::loadMultiple() as $style) {
      $seen[(string) $style->get('color')] = TRUE;
    }
    // Only these 8 colors are seeded, so the table covers every style.
    $this->assertEqualsCanonicalizing(array_keys(self::SEED_MAP), array_keys($seen));
    foreach (self::SEED_MAP as $hex => $ref) {
      $this->assertSame($ref, PaletteColor::refForHex($hex), $hex);
      $this->assertSame($ref, PaletteColor::refForHex(strtolower($hex)), $hex . ' lower case');
      if ($ref !== NULL) {
        $this->assertSame($hex, strtoupper((string) $this->container->get('meck_colors.palette')->hex($ref)));
      }
    }
    // Site default group first, then County 2020.
    $this->assertSame(['county_2027', 'county_2020', 'park_and_rec'], PaletteColor::groupOrder());
    // A shade matches only after every base color.
    $this->assertSame('county_2027/teal:dark-2', PaletteColor::refForHex((string) $this->container->get('meck_colors.palette')->hex('county_2027/teal:dark-2')));
    $this->assertNull(PaletteColor::refForHex((string) $this->container->get('meck_colors.palette')->hex('county_2027/teal:dark-2'), FALSE));
    $this->assertNull(PaletteColor::refForHex('not a color'));
    // A hidden color is not matched.
    \Drupal::entityTypeManager()->getStorage('meck_color')->load('county_2020__purple')->setHidden(TRUE)->save();
    $this->container->get('meck_colors.palette')->reset();
    $this->assertNull(PaletteColor::refForHex('#211746', FALSE));
  }

  /**
   * Submitted values become the hex; unchanged values keep their string.
   */
  public function testHexForValue(): void {
    $this->assertSame('#337687', PaletteColor::hexForValue('county_2027/teal', '#211746'));
    $this->assertSame('', PaletteColor::hexForValue('', '#211746'));
    // Same color as saved: the saved string is kept (case too).
    $this->assertSame('#00768a', PaletteColor::hexForValue('county_2020/teal', '#00768a'));
    // The kept non-palette value.
    $this->assertSame('#565C65', PaletteColor::hexForValue('#565C65', '#565C65'));
    // Not a color, or a hex that was not the saved one.
    $this->assertNull(PaletteColor::hexForValue('county_2027/nope', '#211746'));
    $this->assertNull(PaletteColor::hexForValue('#123456', '#565C65'));
  }

  /**
   * The element: picker, mapped default, kept extra, base colors only.
   */
  public function testElement(): void {
    $info = $this->container->get('element_info')->getInfo('meck_color_picker');
    $el = PaletteColor::element('#211746', 'H1', FALSE);
    $this->assertSame('meck_color_picker', $el['#type']);
    $this->assertSame('county_2020/purple', $el['#default_value']);
    $this->assertSame([], $el['#extra']);
    $allowed = ColorPicker::allowedRefs(['#parents' => ['c']] + $el + $info);
    $this->assertContains('county_2027/teal', $allowed);
    $this->assertNotContains('county_2027/teal:dark-2', $allowed);
    // The edit form offers shades.
    $allowed = ColorPicker::allowedRefs(['#parents' => ['c']] + PaletteColor::element('#211746', 'H1', TRUE) + $info);
    $this->assertContains('county_2027/teal:dark-2', $allowed);
    // A saved shade still shows on the overview.
    $shade = (string) $this->container->get('meck_colors.palette')->hex('county_2027/teal:dark-2');
    $el = PaletteColor::element($shade, 'H1', FALSE);
    $this->assertSame('county_2027/teal:dark-2', $el['#default_value']);
    $this->assertContains('county_2027/teal:dark-2', ColorPicker::allowedRefs(['#parents' => ['c']] + $el + $info));
    // Not in the palette: kept as its own choice.
    $el = PaletteColor::element('#565C65', 'Form help text', FALSE);
    $this->assertSame('#565C65', $el['#default_value']);
    $this->assertArrayHasKey('#565C65', $el['#extra']);
    $this->assertSame('#565C65', $el['#extra']['#565C65']['hex']);
    $this->assertContains('#565C65', ColorPicker::allowedRefs(['#parents' => ['c']] + $el + $info));
    // Empty = None (inherit).
    $this->assertSame('', PaletteColor::element('', 'H1')['#default_value']);
  }

  /**
   * The Typography page: a picker per style; saving keeps or maps hex.
   */
  public function testOverviewFormSaves(): void {
    $before = array_map(static fn($s) => $s->get('color'), MeckTypeStyle::loadMultiple());
    $form = $this->container->get('form_builder')->getForm(OverviewForm::class);
    $paths = [];
    foreach ($form['styles'] as $gid => $group) {
      if (is_array($group) && isset($group['cards'])) {
        foreach ($group['cards'] as $id => $card) {
          if (is_array($card) && isset($card['fields']['color'])) {
            $paths[$id] = $gid;
            $this->assertSame('meck_color_picker', $card['fields']['color']['#type'], $id);
          }
        }
      }
    }
    $this->assertCount(35, $paths);
    $this->assertSame('county_2027/county_dark_blue', $form['styles'][$paths['h1']]['cards']['h1']['fields']['color']['#value']);
    // Form help is #5D594D, so it shows as County 2020 Dark Grey.
    $this->assertSame('county_2020/dark_grey', $form['styles'][$paths['form_help']]['cards']['form_help']['fields']['color']['#value']);

    $state = new FormState();
    $values = ['op' => 'Save styles'];
    $values['styles'][$paths['h1']]['cards']['h1']['fields']['color'] = 'county_2027/teal';
    $values['styles'][$paths['h2']]['cards']['h2']['fields']['color'] = '';
    $state->setValues($values);
    $this->container->get('form_builder')->submitForm(OverviewForm::class, $state);
    $this->assertSame([], $state->getErrors());
    \Drupal::entityTypeManager()->getStorage('meck_type_style')->resetCache();
    $after = array_map(static fn($s) => $s->get('color'), MeckTypeStyle::loadMultiple());
    $this->assertSame('#337687', $after['h1']);
    $this->assertSame('', $after['h2']);
    unset($before['h1'], $before['h2'], $after['h1'], $after['h2']);
    // Every other style keeps its saved string, incl. #54278F.
    $this->assertSame($before, $after);

    // A value the picker does not offer is refused.
    $state = new FormState();
    $state->setValues([
      'styles' => [$paths['h3'] => ['cards' => ['h3' => ['fields' => ['color' => '#123456']]]]],
      'op' => 'Save styles',
    ]);
    $this->container->get('form_builder')->submitForm(OverviewForm::class, $state);
    $this->assertNotEmpty($state->getErrors());
    \Drupal::entityTypeManager()->getStorage('meck_type_style')->resetCache();
    $this->assertSame('#213F7D', MeckTypeStyle::load('h3')->get('color'));
  }

  /**
   * The style edit form: shades, saved as hex, contrast note kept.
   */
  public function testEditFormSaves(): void {
    $style = MeckTypeStyle::load('h4');
    $form_object = \Drupal::entityTypeManager()->getFormObject('meck_type_style', 'edit')->setEntity($style);
    $form = $this->container->get('form_builder')->getForm($form_object);
    $this->assertSame('meck_color_picker', $form['color']['#type']);
    $this->assertSame('county_2027/county_dark_blue', $form['color']['#value']);

    $state = new FormState();
    $state->setValues(['color' => 'county_2027/periwinkle', 'op' => 'Save']);
    $form_object = \Drupal::entityTypeManager()->getFormObject('meck_type_style', 'edit')->setEntity(MeckTypeStyle::load('h4'));
    $this->container->get('form_builder')->submitForm($form_object, $state);
    $this->assertSame([], $state->getErrors());
    \Drupal::entityTypeManager()->getStorage('meck_type_style')->resetCache();
    $this->assertSame('#C0CFE9', MeckTypeStyle::load('h4')->get('color'));
    // The WCAG contrast warning is still raised for the saved hex.
    $warnings = \Drupal::messenger()->messagesByType('warning');
    $this->assertNotEmpty($warnings);
    $this->assertStringContainsString('Text contrast is', (string) end($warnings));
  }

}
