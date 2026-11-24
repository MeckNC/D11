<?php

declare(strict_types=1);

namespace Drupal\image_long_description;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the image with long description component from block settings.
 */
final class ImageLongDescriptionRenderer {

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
    $image = $section['image'] !== ''
      ? ImageLongDescriptionMedia::image($section['image'], $cacheability, 'wide', $section['alt_mode'] === 'custom' ? trim($section['alt']) : '')
      : NULL;
    if ($section['image'] !== '' && !$image && !ImageLongDescriptionData::loadMedia($section['image'])) {
      // A deleted media item: show the description without it and log once
      // per render (the result is render cached).
      \Drupal::logger('image_long_description')->warning('Image with long description: media @uuid no longer exists; showing the description without the image.', ['@uuid' => $section['image']]);
    }
    $description = static::html($section['description'], $cacheability);
    if (!$image && $description === '') {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }

    $heading = static::headingProps($section);
    $id = Html::getUniqueId('ild-' . substr(hash('sha256', $seed), 0, 8));
    $table = static::table($section);
    $build = [
      '#type' => 'component',
      '#component' => 'image_long_description:image-long-description',
      '#props' => [
        'id' => $id,
        'heading' => $section['heading'],
        'heading_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'tag' => $section['tag'],
        'summary' => static::html($section['summary'], $cacheability),
        'figure_title' => $section['figure_title'],
        'image' => $image,
        'caption' => $section['caption'],
        'desc_label' => $section['desc_label'],
        'description' => $description,
        'open' => (bool) $section['open'],
        'table' => $table,
        'note' => $section['note'],
        'background_class' => static::backgroundClass($section['background']),
        // Theme-independent root picks (palette background, heading
        // highlight): inline --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section, ['accent' => ComponentColors::refPick($section['accent'])]),
        // 1.2.0: a palette ref is the "block" accent (--meck-block-accent).
        'accent' => ComponentColors::refPick($section['accent']) !== '' ? 'block' : static::accentColor($section['accent']),
      ],
      '#attached' => static::headingAttached(),
    ];
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Turns the table settings into template data, or NULL when there is none.
   *
   * @return array|null
   *   Keys: caption, head (cells), rows (lists of cells), numeric (one
   *   boolean per column; TRUE right-aligns it).
   */
  public static function table(array $section): ?array {
    $rows = ImageLongDescriptionSpec::parseTable($section['table_data']);
    $caption = trim($section['table_caption']);
    if (count($rows) < 2 || $caption === '') {
      return NULL;
    }
    $head = array_shift($rows);
    $cols = count($head);
    // Pad or trim rows so a hand-edited config never breaks the table.
    $rows = array_map(fn($r) => array_slice(array_pad($r, $cols, ''), 0, $cols), $rows);
    $numeric = [];
    foreach (array_keys($head) as $c) {
      $values = array_filter(array_column($rows, $c), fn($v) => $v !== '' && !preg_match('/^[-\x{2013}\x{2014}]$/u', $v));
      $numeric[$c] = $c > 0 && $values && count(array_filter($values, fn($v) => (bool) preg_match('/^(?:up |down )?[(+\-\x{2212}]?\s?[$\x{20AC}\x{00A3}]?\s?\d[\d,.\s]*%?\)?$/iu', $v))) === count($values);
    }
    return [
      'caption' => $caption,
      'head' => $head,
      'rows' => $rows,
      'numeric' => $numeric,
    ];
  }

  /**
   * Renders formatted text to markup, keeping its cache metadata.
   */
  public static function html(array $text, CacheableMetadata $cacheability): string {
    if (trim(strip_tags($text['value'] ?? '', '<img>')) === '') {
      return '';
    }
    // Filtered with the format saved with the text; a missing or disabled
    // format falls back to plain text instead of rendering nothing.
    return FormattedText::render((string) $text['value'], $text['format'] ?? NULL, $cacheability, 'text in the "Image with long description" block');
  }

}
