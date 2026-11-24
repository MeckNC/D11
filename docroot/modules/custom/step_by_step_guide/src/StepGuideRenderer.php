<?php

declare(strict_types=1);

namespace Drupal\step_by_step_guide;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the step-by-step guide component render array from block settings.
 */
final class StepGuideRenderer {

  use HeadingSettingsTrait;

  /**
   * Builds the render array.
   *
   * @param array $section
   *   Normalized settings.
   * @param string $seed
   *   Seed for the HTML ID.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $steps = [];
    foreach ($section['steps'] ?? [] as $step) {
      if (!StepGuideData::isEmptyItem('steps', $step) && $step['title'] !== '') {
        $steps[] = $step;
      }
    }
    if (!$steps) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $hash = substr(hash('sha256', $seed), 0, 8);
    $id = Html::getUniqueId('sbs-' . $hash);
    $heading = static::headingProps($section);
    $meck = ButtonStyles::themeHasMeckButtons();
    $background = static::backgroundHex((string) $section['background']);

    $number = ButtonStyles::color($section['number_color']) ?: 'primary-color-purple';
    // 1.2.0: a palette ref (any visible group) has no COLORS entry.
    $number_hex = ButtonStyles::hex($number);
    $number_fg = ButtonStyles::textOn($number_hex) ?? ButtonStyles::LIGHT_TEXT;

    $props_steps = [];
    foreach ($steps as $i => $step) {
      $button = NULL;
      $url = StepGuideData::safeUrl($step['button_url']);
      if ($url !== NULL && $step['button_text'] !== '') {
        $b = ButtonStyles::build($step['button_style'], (string) ($section['button_color'] ?? ''), 'sbs', $background);
        $button = [
          'text' => $step['button_text'],
          'url' => $url,
          'classes' => implode(' ', $b['classes']),
          'style' => $b['style'],
        ];
      }
      $facts = [];
      foreach (['time' => t('Time'), 'where' => t('Where'), 'fee' => t('Fee')] as $key => $label) {
        $fact = $key === 'where' ? static::location($step) : ($step[$key] !== '' ? ['value' => $step[$key]] : NULL);
        if ($fact) {
          $facts[] = ['key' => $key, 'label' => (string) $label] + $fact;
        }
      }
      $props_steps[] = [
        'id' => $id . '-s' . ($i + 1),
        'title' => $step['title'],
        'paragraphs' => static::paragraphs($step['body']),
        'checklist' => static::lines($step['checklist']),
        'facts' => $facts,
        'button' => $button,
      ];
    }

    $meta = [];
    foreach (['meta_time' => t('Total time'), 'meta_cost' => t('Cost'), 'meta_who' => t("Who it's for")] as $key => $label) {
      if ($section[$key] !== '') {
        $meta[] = ['key' => substr($key, 5), 'label' => (string) $label, 'value' => $section[$key]];
      }
    }

    // A stable key for remembered checkboxes: the title and step titles, so
    // fixing a typo in a step body does not clear what visitors checked.
    $key = '';
    if ($section['show_done'] && $section['remember_done']) {
      $key = 'sbs:' . substr(hash('sha256', $section['heading'] . '|' . implode('|', array_column($steps, 'title'))), 0, 16);
    }

    $build = [
      '#type' => 'component',
      '#component' => 'step_by_step_guide:step-guide',
      '#attached' => static::headingAttached(),
      '#props' => [
        'id' => $id,
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'sub2_level' => $heading['sub2_level'],
        'intro' => static::paragraphs($section['intro']),
        'meta' => $meta,
        'layout' => $section['layout'] === 'expandable' ? 'expandable' : 'stepper',
        'number_bg' => $number_hex,
        'number_fg' => $number_fg,
        'show_done' => (bool) $section['show_done'],
        'storage_key' => $key,
        // 1.2.0: a palette background is the "palette" modifier.
        'background' => ComponentColors::refPick((string) $section['background']) !== '' ? 'palette' : (string) $section['background'],
        'background_class' => static::backgroundClass((string) $section['background']),
        // Theme-independent root picks (palette background, heading
        // highlight): inline --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section),
        'expand_button' => static::expandButton($background),
        'steps' => $props_steps,
        'labels' => [
          'need' => (string) t("What you'll need"),
          'step' => (string) t('Step'),
          'done' => (string) t('Mark step @n done'),
          'count' => (string) t('@done of @total steps done'),
          'expand_all' => (string) t('Expand all steps'),
          'collapse_all' => (string) t('Collapse all steps'),
          'completed' => (string) t('done'),
          'maps_new_tab' => (string) t('(opens Google Maps in a new tab)'),
        ],
      ],
    ];
    if (!$meck) {
      $build['#attached']['library'][] = 'step_by_step_guide/button_fallback';
    }
    $cacheability->addCacheContexts(['theme']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * The Where fact: a Google Maps link and address, an online link, or the
   * 1.0.x plain-text location.
   *
   * @return array|null
   *   value, and optionally url, new_tab and address. NULL for none.
   */
  public static function location(array $step): ?array {
    $type = $step['location_type'] ?? 'none';
    $name = $step['place_name'] ?? '';
    $address = $step['place_address'] ?? '';
    if ($type === 'physical' && $name !== '') {
      $query = $address !== '' ? "$name, $address" : $name;
      return [
        'value' => $name,
        'url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query),
        'new_tab' => TRUE,
        'address' => $address,
      ];
    }
    $text = $step['online_text'] ?? '';
    $url = StepGuideData::safeUrl((string) ($step['online_url'] ?? ''));
    if ($type === 'online' && $text !== '' && $url !== NULL) {
      return ['value' => $text, 'url' => $url, 'new_tab' => FALSE, 'address' => ''];
    }
    $legacy = $step['where'] ?? '';
    return $legacy !== '' ? ['value' => $legacy] : NULL;
  }

  /**
   * Splits plain text into paragraphs (a blank line starts a new one).
   *
   * @return list<string>
   *   Paragraph text; single line breaks are kept for nl2br.
   */
  public static function paragraphs(string $text): array {
    $parts = preg_split("/\n[ \t]*\n+/", trim($text)) ?: [];
    return array_values(array_filter(array_map('trim', $parts), static fn (string $p): bool => $p !== ''));
  }

  /**
   * Splits plain text into non-empty lines, without list markers.
   *
   * @return list<string>
   *   Lines.
   */
  public static function lines(string $text): array {
    $out = [];
    foreach (preg_split('/\n/', $text) ?: [] as $line) {
      $line = trim(preg_replace('/^\s*(?:[-*•▪◦·]|\d+[.)]|\[\s?[xX]?\s?\])\s+/u', '', $line) ?? '');
      if ($line !== '') {
        $out[] = $line;
      }
    }
    return $out;
  }

  /**
   * The Expand all button: the theme's outline (Secondary) button, with its
   * own colors when the theme red would fall below 4.5:1 on the background.
   *
   * @return array{classes: string, style: string}
   *   Classes and inline variables.
   */
  public static function expandButton(string $background): array {
    $b = ButtonStyles::build('secondary', '', 'sbs', $background);
    return ['classes' => implode(' ', $b['classes']), 'style' => $b['style']];
  }

  /**
   * The background color behind the buttons, for contrast checks.
   */
  public static function backgroundHex(string $background): string {
    return match ($background) {
      'color-faded-purple' => '#f5f5fa',
      'color-overlay-gray' => '#f5f5f6',
      default => ComponentColors::hex($background) ?? '#ffffff',
    };
  }

}
