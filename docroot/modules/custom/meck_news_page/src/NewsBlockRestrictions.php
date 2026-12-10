<?php

declare(strict_types=1);

namespace Drupal\meck_news_page;

/**
 * Layout Builder block restrictions for County News pages (1.5.2).
 *
 * Mike, Dec. 10, 2026: editors can add the Responsive Table Builder block
 * on Meck News pages, as on Basic pages. The Meck News display's Layout
 * Builder Restrictions settings were saved before the "Mecklenburg
 * Components" category existed, so the whole category was blocked; and its
 * two allowed content fields still named the old "news" bundle.
 */
final class NewsBlockRestrictions {

  /**
   * The Layout Builder category of the Meck components.
   */
  public const CATEGORY = 'Mecklenburg Components';

  /**
   * The Responsive Table Builder block.
   */
  public const TABLE_BLOCK = 'responsive_table_builder';

  /**
   * Allows the table block in layout_builder_restrictions settings.
   *
   * Only the table block is added: if the category was blocked it becomes
   * allowed with just that block; if it has an allowlist the block joins
   * it; if every block of the category is already allowed nothing changes.
   * Field blocks still naming the old "news" bundle are renamed to
   * "meck_news".
   *
   * @param array $settings
   *   The display's layout_builder_restrictions third-party settings.
   *
   * @return array
   *   The settings, changed or not.
   */
  public static function allowTableBuilder(array $settings): array {
    $mode = $settings['entity_view_mode_restriction'] ?? [];
    $known = array_values((array) ($settings['allowed_block_categories'] ?? []));
    $restricted = array_values((array) ($mode['restricted_categories'] ?? []));
    $allow = (array) ($mode['allowlisted_blocks'] ?? []);

    $blocked = in_array(self::CATEGORY, $restricted, TRUE) || ($known !== [] && !in_array(self::CATEGORY, $known, TRUE));
    if ($blocked) {
      $restricted = array_values(array_diff($restricted, [self::CATEGORY]));
      if ($known !== [] && !in_array(self::CATEGORY, $known, TRUE)) {
        $known[] = self::CATEGORY;
        sort($known);
      }
      $allow[self::CATEGORY] = array_values(array_unique(array_merge((array) ($allow[self::CATEGORY] ?? []), [self::TABLE_BLOCK])));
    }
    elseif (isset($allow[self::CATEGORY]) && !in_array(self::TABLE_BLOCK, (array) $allow[self::CATEGORY], TRUE)) {
      $allow[self::CATEGORY][] = self::TABLE_BLOCK;
    }

    // The old bundle name in allowed field blocks.
    foreach ($allow as $category => $ids) {
      $allow[$category] = array_values(array_unique(array_map(static fn($id) => is_string($id) ? preg_replace('/^field_block:node:news:/', 'field_block:node:meck_news:', $id) : $id, (array) $ids)));
    }

    if ($known !== []) {
      $settings['allowed_block_categories'] = $known;
    }
    $mode['restricted_categories'] = $restricted;
    $mode['allowlisted_blocks'] = $allow;
    $settings['entity_view_mode_restriction'] = $mode;
    return $settings;
  }

}
