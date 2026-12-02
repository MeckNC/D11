<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Unit;

use Drupal\Core\Layout\LayoutDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_layouts\EligibleComponents;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Block choices for Meck and stored Datum sections.
 *
 * @group meck_layouts
 */
final class EligibleComponentsTest extends TestCase {

  #[DataProvider('sectionRegions')]
  public function testEligibleComponents(string $layout_id, string $region, array $expected): void {
    $definitions = [
      'meck_icon_card' => ['provider' => 'meck_icon_card'],
      'inline_block:icon_card' => ['provider' => 'layout_builder'],
      'office_hours_card' => ['provider' => 'office_hours'],
      'weather' => ['provider' => 'weather_card'],
      'reusable_tile' => ['category' => new TranslatableMarkup('Datum Cards')],
      'custom_tile' => ['provider' => 'custom'],
      'meck_hero' => ['provider' => 'meck_hero'],
      'inline_block:discard_notice' => ['provider' => 'layout_builder'],
      'tabs' => ['category' => new TranslatableMarkup('Datum Components')],
      'feature' => ['provider' => 'county_feature'],
      'system_menu_block:main' => ['category' => 'Meck'],
      'county_header' => ['provider' => 'meck_regions'],
    ];
    EligibleComponents::filter($definitions, $layout_id, $region, NULL, ['custom_tile'], [
      'county_feature' => ['package' => 'Mecklenburg Components'],
    ]);
    self::assertSame($expected, array_keys($definitions));
  }

  public static function sectionRegions(): iterable {
    $cards = ['meck_icon_card', 'inline_block:icon_card', 'office_hours_card', 'weather', 'reusable_tile', 'custom_tile'];
    // Card components that are Meck content blocks go in any content region.
    $content = ['meck_icon_card', 'inline_block:icon_card', 'meck_hero', 'inline_block:discard_notice', 'tabs', 'feature'];
    yield 'full width' => ['meck_full_width', 'column_one', $content];
    yield 'columns' => ['meck_two_column', 'column_two', $content];
    yield 'Datum grid' => ['datum_section:grid', 'column_one', $content];
    foreach (['meck_card_container', 'datum_section:card_container'] as $layout_id) {
      yield $layout_id . ' header' => [$layout_id, 'row_one', $content];
      yield $layout_id . ' cards' => [$layout_id, 'row_two', $cards];
      yield $layout_id . ' footer' => [$layout_id, 'row_three', $content];
    }
    yield 'non-Meck layout' => ['layout_onecol', 'content', array_keys(array_flip([...$cards, ...$content, 'system_menu_block:main', 'county_header']))];
  }

  public function testDefinitionDeclaresMeckKind(): void {
    $definitions = [
      'some_card' => ['provider' => 'custom'],
      'meck_hero' => ['provider' => 'meck_hero'],
    ];
    $layout = new LayoutDefinition(['provider' => 'custom', 'meck_kind' => 'card_container']);
    EligibleComponents::filter($definitions, 'custom_layout', 'row_two', $layout);
    self::assertSame(['some_card'], array_keys($definitions));
  }

}
