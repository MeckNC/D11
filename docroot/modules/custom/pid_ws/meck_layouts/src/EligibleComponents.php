<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\Layout\LayoutDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Narrows Layout Builder's existing block choices for Meck sections.
 */
final class EligibleComponents {

  /**
   * Filters definitions without restoring any choices removed by other modules.
   */
  public static function filter(array &$definitions, string $layout_id, string $region, ?LayoutDefinition $layout = NULL, array $card_ids = [], array $module_info = []): void {
    $kind = DatumSectionSettings::ALIASES[$layout_id] ?? $layout?->get('meck_kind');
    if (str_starts_with($layout_id, 'meck_')) {
      $kind ??= substr($layout_id, strlen('meck_'));
    }
    if ($layout?->getProvider() !== 'meck_layouts' && !$layout?->get('meck_kind') && !isset(SectionSettings::KINDS[$kind])) {
      return;
    }

    $cards_only = $kind === 'card_container' && $region === 'row_two';
    $content_categories = ['meck', 'meck components', 'mecklenburg components', 'datum components'];
    foreach ($definitions as $id => $definition) {
      $provider = strtolower((string) ($definition['provider'] ?? ''));
      $package = strtolower((string) ($module_info[$provider]['package'] ?? ''));
      $category = $definition['category'] ?? '';
      $category = $category instanceof TranslatableMarkup ? $category->getUntranslatedString() : (string) $category;
      $category = strtolower(trim($category));
      $card = in_array($id, $card_ids, TRUE) || preg_match('/(?:^|[^a-z0-9])cards?(?:$|[^a-z0-9])/i', "$id $provider $category");
      $chrome = $provider === 'meck_regions'
        || preg_match('/^(?:meck_regions(?:[:_]|$)|(?:meck|county)_(?:site_)?(?:header|footer)(?:[:_]|$)|system_menu_block|system_(?:branding|breadcrumb|powered_by)_block$|(?:local_tasks|local_actions|page_title)_block$)/', $id);
      $content = str_starts_with($provider, 'meck_')
        || in_array($provider, $content_categories, TRUE)
        || in_array($package, $content_categories, TRUE)
        || in_array($category, $content_categories, TRUE)
        || preg_match('/^(?:inline_block:|views_block:|views_exposed_filter_block:|(?:extra_)?field_block:|webform_block(?:$|:)|meck_page_title$)/', $id);
      // 2.0.31: card components (Icon card, CTA cards, ...) lay out their own
      // grid, so they may go in any content region, not only a Card
      // container's card row. That row still takes only cards.
      if ($chrome || ($cards_only ? !$card : !$content)) {
        unset($definitions[$id]);
      }
    }
  }

}
