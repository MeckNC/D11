<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Unit;

use Drupal\Core\Form\FormState;
use Drupal\Core\Layout\LayoutDefinition;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\meck_layouts\DatumSectionSettings;
use Drupal\meck_layouts\Plugin\Layout\DatumSection;
use Drupal\meck_layouts\SectionSettings;
use PHPUnit\Framework\TestCase;

/**
 * Stored Datum layout aliases and settings.
 *
 * @group meck_layouts
 * @coversDefaultClass \Drupal\meck_layouts\DatumSectionSettings
 */
final class DatumSectionSettingsTest extends TestCase {

  /**
   * Only missing Datum section IDs are added.
   */
  public function testAliases(): void {
    require_once dirname(__DIR__, 3) . '/meck_layouts.module';
    $definitions = [];
    foreach (SectionSettings::KINDS as $kind => $definition) {
      $definitions['meck_' . $kind] = new LayoutDefinition([
        'label' => $definition['label'],
        'meck_kind' => $kind,
        'regions' => $definition['regions'],
      ]);
    }
    $expected = [
      'datum_section:full-width' => ['column_one'],
      'datum_section:one_column' => ['column_one'],
      'datum_section:two_column' => ['column_one', 'column_two'],
      'datum_section:three_column' => ['column_one', 'column_two', 'column_three'],
      'datum_section:four_column' => ['column_one', 'column_two', 'column_three', 'column_four'],
      'datum_section:card_container' => ['row_one', 'row_two', 'row_three'],
      'datum_section:grid' => ['column_one'],
    ];
    $original = $definitions;
    meck_layouts_layout_alter($definitions);
    $aliases = array_diff_key($definitions, $original);
    $this->assertSame(array_keys($expected), array_keys($aliases));
    foreach ($expected as $id => $regions) {
      $this->assertSame($id, $aliases[$id]->id());
      $this->assertSame(DatumSection::class, $aliases[$id]->getClass());
      $this->assertSame($regions, $aliases[$id]->getRegionNames());
    }

    $datum = new LayoutDefinition(['id' => 'datum_section:full-width', 'provider' => 'datum_connector']);
    $definitions = $original + ['datum_section:full-width' => $datum];
    meck_layouts_layout_alter($definitions);
    $this->assertSame($datum, $definitions['datum_section:full-width']);
    $this->assertArrayHasKey('datum_section:grid', $definitions);
  }

  /**
   * Full-width settings render the same across the stored formats.
   */
  public function testFullWidthMapping(): void {
    $values = ['bgColor' => 'none', 'outerSpacing' => 'xl', 'innerSpacing' => 'sm'];
    $expected = ['bg_color' => '', 'spacing_outer' => 'xl', 'spacing_inner' => 'sm'];
    foreach ([$values, ['__json__' => $values], json_encode($values, JSON_THROW_ON_ERROR)] as $stored) {
      $this->assertSame($expected, DatumSectionSettings::normalize('full_width', $stored));
    }

    $this->assertSame('remove', DatumSectionSettings::normalize('full_width', [])['spacing_outer']);
    $this->assertSame('25/50/25', DatumSectionSettings::normalize('three_column', ['columnSplit' => '25/50/25'])['columns']);
    $this->assertSame('none', DatumSectionSettings::normalize('two_column', ['gutter' => ''])['gap']);
    $this->assertSame('lg', DatumSectionSettings::normalize('four_column', ['gutter' => 'grid-gap-lg'])['gap']);
    $card = DatumSectionSettings::normalize('card_container', [
      'header' => 'left',
      'mainContainer' => ['width' => 8],
      'desktopDisplay' => ['numberOfColumns' => 4],
    ]);
    $this->assertSame(['left', '8', '4'], [$card['header_align'], $card['width'], $card['cards_per_row']]);
  }

  /**
   * Layout Builder submits only edited settings back into Datum values.
   */
  public function testConfigurationRoundTrip(): void {
    $values = [
      'bgColor' => 'unknown-legacy-color',
      'outerSpacing' => 'md',
      'innerSpacing' => 'xs',
      'additionalClasses' => ['example-class'],
      'mobileDisplay' => ['customFlag' => TRUE],
    ];
    $top = ['legacy' => 42, 'context_mapping' => ['original' => '@datum:context'], 'label' => 'Lead'];
    $definition = new LayoutDefinition(['meck_kind' => 'full_width']);
    $translation = $this->createMock(TranslationInterface::class);
    $translation->method('translateString')->willReturnCallback(static fn($markup): string => $markup->getUntranslatedString());
    $json = json_encode($values, JSON_THROW_ON_ERROR);
    $expectedChanges = array_replace($values, ['outerSpacing' => 'lg']);
    $editedJson = json_encode($expectedChanges, JSON_THROW_ON_ERROR);

    foreach ([
      [$values, $expectedChanges],
      [['__json__' => $values, 'other' => 'keep'], ['__json__' => $expectedChanges, 'other' => 'keep']],
      [$json, $editedJson],
      [['__json__' => $json], ['__json__' => $editedJson]],
    ] as [$stored, $edited]) {
      $configuration = $top + ['values' => $stored];
      $plugin = new DatumSection($configuration, 'datum_section:full-width', $definition);
      $this->assertSame($configuration, $plugin->getConfiguration());

      $plugin->setStringTranslation($translation);
      $state = new FormState();
      $form = $plugin->buildConfigurationForm([], $state);
      $state->setValues([
        'label' => $form['label']['#default_value'],
        'bg_color' => $form['bg_color']['#default_value'],
        'spacing_outer' => $form['spacing_outer']['#default_value'],
        'spacing_inner' => $form['spacing_inner']['#default_value'],
      ]);
      $plugin->submitConfigurationForm($form, $state);
      $plugin->setContextMapping([]);
      $this->assertSame($configuration, $plugin->getConfiguration());

      $state->setValue('spacing_outer', 'lg');
      $plugin->submitConfigurationForm($form, $state);
      $this->assertSame($top + ['values' => $edited], $plugin->getConfiguration());
    }

    $displayed = DatumSectionSettings::normalize('full_width', $values);
    $this->assertSame(['values' => ['bgColor' => 'county_2020/poppy'] + $values], DatumSectionSettings::update(
      ['values' => $values],
      ['bg_color' => 'county_2020/poppy'] + $displayed,
      $displayed,
    ));
  }

}
