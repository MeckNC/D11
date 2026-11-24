<?php

/**
 * @file
 * Post update hooks for responsive_table_builder.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\meck_component_base\Heading;
use Drupal\responsive_table_builder\TableSettings;

/**
 * Moves saved headings onto the shared meck_component_base heading settings.
 *
 * The nested heading (title, level, display, highlight, align_center) and
 * heading_none become the six shared keys: same text, level, highlight and
 * alignment. The meckco-heading-N class the old heading always printed is
 * kept by saving "Same as heading level" as that level. A saved title with
 * "No heading" checked kept printing before, so "No heading" is turned off
 * for it. Covers the block layout, Layout Builder defaults and
 * overrides, and field formatter settings (view displays and Layout Builder field blocks).
 */
function responsive_table_builder_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'responsive_table_builder', static function (array $configuration): ?array {
    if (!is_array($configuration['heading'] ?? NULL)) {
      return NULL;
    }
    $new = Heading::migrateNested($configuration);
    return $new;
  }, ['responsive_table'], static function (array $settings): ?array {
    if (!is_array($settings['heading'] ?? NULL)) {
      return NULL;
    }
    return Heading::migrateNested($settings);
  });
}

/**
 * Links the header color styles to MeckNC Colors palette pairs (1.5.3).
 *
 * A style whose background and text hex are exactly palette colors gets
 * background_ref/text_ref (1.5.3 also linked the theme text color #1b1b1b
 * as "ink"; 1.5.4 relinks those to Black: post_update_ink_to_black).
 * Nothing else changes, so tables render exactly as before. A style with a
 * custom hex keeps it and is listed (with the nearest palette pair) in the
 * message and in the state key responsive_table_builder.unmatched_hex.
 * Running it again changes nothing.
 */
function responsive_table_builder_post_update_palette_pairs(): string {
  $config = \Drupal::configFactory()->getEditable(TableSettings::CONFIG);
  $styles = $config->get('header_styles');
  if (!is_array($styles)) {
    return (string) t('No header color styles saved: nothing to link.');
  }
  $linked = [];
  $unmatched = [];
  foreach ($styles as $key => $style) {
    if (!is_array($style)) {
      continue;
    }
    $bg = (string) ($style['background'] ?? '');
    $text = (string) ($style['text'] ?? '');
    $bg_ref = (string) ($style['background_ref'] ?? '') ?: TableSettings::exactRef($bg);
    $text_ref = (string) ($style['text_ref'] ?? '') ?: TableSettings::exactRef($text, TRUE);
    if ($bg_ref !== '' && $text_ref !== '' && TableSettings::refHex($bg_ref) === TableSettings::normalizeHex($bg) && TableSettings::refHex($text_ref) === TableSettings::normalizeHex($text)) {
      if (($style['background_ref'] ?? NULL) !== $bg_ref || ($style['text_ref'] ?? NULL) !== $text_ref) {
        $styles[$key]['background_ref'] = $bg_ref;
        $styles[$key]['text_ref'] = $text_ref;
        $linked[] = (string) $key;
      }
      continue;
    }
    $near_bg = TableSettings::nearestRef($bg);
    $near_text = TableSettings::nearestRef($text, TRUE);
    $unmatched[(string) $key] = [
      'background' => $bg,
      'text' => $text,
      'nearest_background' => $near_bg['ref'] . ' ' . $near_bg['hex'],
      'nearest_text' => $near_text['ref'] . ' ' . $near_text['hex'],
    ];
  }
  if ($linked) {
    $config->set('header_styles', $styles)->save();
  }
  \Drupal::state()->set('responsive_table_builder.unmatched_hex', $unmatched);
  $list = [];
  foreach ($unmatched as $key => $row) {
    $list[] = sprintf('%s (%s on %s; nearest %s on %s)', $key, $row['text'], $row['background'], $row['nearest_text'], $row['nearest_background']);
  }
  return (string) t('Header color styles linked to palette pairs: @linked. Custom colors kept (not in the palette): @unmatched.', [
    '@linked' => $linked ? implode(', ', $linked) : 'none',
    '@unmatched' => $list ? implode('; ', $list) : 'none',
  ]);
}

/**
 * Relinks "ink" header text (#1b1b1b) to palette Black #333333 (1.5.4).
 *
 * Every header style saved with text_ref "ink", or with #1b1b1b text, gets
 * text #333333 and text_ref county_2020/black (and background_ref when its
 * background is exactly a palette color). A visible change, approved for
 * 1.5.4: the dark header text goes from #1b1b1b to #333333. A style where
 * Black would give less than 4.5:1 keeps #1b1b1b as a custom hex and is
 * listed. Running it again changes nothing.
 */
function responsive_table_builder_post_update_ink_to_black(): string {
  $config = \Drupal::configFactory()->getEditable(TableSettings::CONFIG);
  $styles = $config->get('header_styles');
  if (!is_array($styles)) {
    return (string) t('No header color styles saved: nothing to relink.');
  }
  $relinked = [];
  $kept = [];
  $changed = FALSE;
  foreach ($styles as $key => $style) {
    if (!is_array($style) || !TableSettings::usesInk($style)) {
      continue;
    }
    $before = $style;
    if (($style['background_ref'] ?? '') === '') {
      $bg_ref = TableSettings::exactRef((string) ($style['background'] ?? ''));
      if ($bg_ref !== '') {
        $style['background_ref'] = $bg_ref;
      }
    }
    $new = TableSettings::inkToBlack($style);
    if ($new === NULL) {
      $new = TableSettings::keepInk($before);
      $kept[] = sprintf('%s (%s on %s)', $key, TableSettings::INK, (string) ($style['background'] ?? ''));
    }
    else {
      // Background hex follows its ref (same value on a site that ran
      // post_update_palette_pairs).
      if (($new['background_ref'] ?? '') !== '') {
        $new['background'] = TableSettings::refHex((string) $new['background_ref']);
      }
      else {
        unset($new['background_ref'], $new['text_ref']);
      }
      $relinked[] = sprintf('%s (%s on %s, %.2f:1 before, %.2f:1 now)', $key, $new['text'], $new['background'], TableSettings::contrast((string) $new['background'], TableSettings::INK), TableSettings::contrast((string) $new['background'], (string) $new['text']));
    }
    if ($new !== $before) {
      $styles[$key] = $new;
      $changed = TRUE;
    }
  }
  if ($changed) {
    $config->set('header_styles', $styles)->save();
  }
  // Styles relinked here are no longer custom colors.
  $state = \Drupal::state();
  $unmatched = $state->get('responsive_table_builder.unmatched_hex');
  if (is_array($unmatched)) {
    foreach (array_keys($unmatched) as $key) {
      $style = $styles[$key] ?? NULL;
      if (is_array($style) && ($style['background_ref'] ?? '') !== '' && ($style['text_ref'] ?? '') !== '') {
        unset($unmatched[$key]);
      }
    }
    $state->set('responsive_table_builder.unmatched_hex', $unmatched);
  }
  return (string) t('Header text "ink" (#1b1b1b) relinked to palette Black (#333333): @relinked. Kept #1b1b1b (Black under 4.5:1): @kept.', [
    '@relinked' => $relinked ? implode('; ', $relinked) : 'none',
    '@kept' => $kept ? implode('; ', $kept) : 'none',
  ]);
}
