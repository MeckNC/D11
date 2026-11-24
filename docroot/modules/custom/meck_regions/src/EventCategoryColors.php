<?php

namespace Drupal\meck_regions;

use Drupal\Component\Uuid\Uuid;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\Palette;

/**
 * County-managed palette choices for Event listing cards.
 */
final class EventCategoryColors {

  public const CONFIG = 'meck_regions.event_category_colors';
  public const REGION = 'event_category_colors';
  public const MAX_AGE = 1800;

  public static function terms(): array {
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    return $storage->loadTree('events_category', 0, NULL, TRUE);
  }

  public static function export(): array {
    $map = \Drupal::config(self::CONFIG)->get('colors') ?? [];
    $categories = [];
    foreach (self::terms() as $term) {
      $uuid = $term->uuid();
      $categories[$uuid] = ['name' => $term->label(), 'color' => $map[$uuid] ?? ''];
    }
    return $categories;
  }

  public static function categories(): array {
    $categories = &drupal_static(__METHOD__);
    if (isset($categories)) {
      return $categories;
    }
    if (CountySite::isCounty()) {
      return $categories = self::export();
    }

    $payload = \Drupal::service('meck_regions.county_source')
      ->fetch('/meck_regions/get-region/' . self::REGION, self::MAX_AGE);
    $categories = [];
    foreach ((array) ($payload['categories'] ?? []) as $uuid => $entry) {
      if (is_string($uuid) && Uuid::isValid($uuid) && isset($entry['name'], $entry['color']) && is_string($entry['name']) && is_string($entry['color'])) {
        $categories[$uuid] = $entry;
      }
    }
    return $categories;
  }

  private static function normalizeName(string $name): string {
    $name = preg_replace('/(*UCP)\s+/u', ' ', $name) ?? $name;
    return mb_convert_case(trim($name), MB_CASE_FOLD, 'UTF-8');
  }

  /**
   * Indexes names once per request, keeping the first entry in map order.
   */
  private static function categoriesByName(): array {
    $by_name = &drupal_static(__METHOD__);
    if (!isset($by_name)) {
      $by_name = [];
      foreach (self::categories() as $entry) {
        $name = self::normalizeName($entry['name']);
        if ($name !== '') {
          $by_name[$name] ??= $entry;
        }
      }
    }
    return $by_name;
  }

  /**
   * Returns a bar label and CSS values resolved from the local palette.
   */
  public static function card(string $uuid, string $name): array {
    $entry = $uuid !== '' ? (self::categories()[$uuid] ?? NULL) : NULL;
    if ($entry === NULL && $name !== '') {
      $entry = self::categoriesByName()[self::normalizeName($name)] ?? NULL;
    }
    $name = $name !== '' ? $name : ($entry['name'] ?? '');
    if ($name === '') {
      return [];
    }

    /** @var \Drupal\meck_colors\Palette $palette */
    $palette = \Drupal::service('meck_colors.palette');
    $accent = $palette->resolve($entry['color'] ?? '') ?? $palette->resolve('county_2020/black');
    $white = $palette->resolve('county_2027/white');
    $dark = $palette->resolve('county_2027/black');
    $title = $palette->hex('county_2027/county_dark_blue');
    if (!$accent || !$white || !$dark || !$title) {
      return ['name' => $name];
    }
    $styles = &drupal_static(__METHOD__, []);
    $ref = $accent['ref'];
    if (isset($styles[$ref])) {
      return ['name' => $name, 'style' => $styles[$ref]];
    }

    $label = ColorMath::contrast($accent['hex'], $white['hex']) >= 4.5 ? $white : $dark;
    $meta = $accent;
    // Light accents can still color the bar, border and icons. Use the
    // first accessible darker shade for small metadata on the light body.
    $tint = self::hoverTint($palette, $accent['hex'], $title, $white);
    $refs = [$accent['ref']];
    if ($group = $palette->groups(TRUE)[$accent['group']] ?? NULL) {
      if ($group->hasShades()) {
        $base = $accent['group'] . '/' . $accent['key'];
        for ($step = 1; $step <= 6; $step++) {
          $refs[] = $base . ':dark-' . $step;
        }
      }
    }
    foreach ([...$refs, $dark['ref']] as $candidate_ref) {
      $candidate = $palette->resolve($candidate_ref);
      if ($candidate && ColorMath::contrast($candidate['hex'], $white['hex']) >= 4.5 && ColorMath::contrast($candidate['hex'], $tint['hex']) >= 4.5) {
        $meta = $candidate;
        break;
      }
    }

    $properties = [];
    foreach (['accent' => $accent, 'label' => $label, 'tint' => $tint, 'meta' => $meta] as $key => $color) {
      $properties[] = "--event-$key:var({$color['token']}, {$color['hex']})";
    }
    $styles[$ref] = implode('; ', $properties);
    return ['name' => $name, 'style' => $styles[$ref]];
  }

  /**
   * Finds the nearest accessible palette color to a pale tint of the accent.
   */
  private static function hoverTint(Palette $palette, string $accent, string $title, array $white): array {
    $candidates = &drupal_static(__METHOD__);
    if (!isset($candidates)) {
      $candidates = [];
      foreach ($palette->options(TRUE) as $options) {
        foreach (array_keys($options) as $ref) {
          $color = $palette->resolve($ref);
          if ($color && ColorMath::contrast($title, $color['hex']) >= 4.5) {
            $candidates[] = $color;
          }
        }
      }
    }
    // Match the pale reference tints. The mixed RGB is only a search target.
    $target = array_map(static fn (int $channel): float => $channel + (255 - $channel) * 0.9, ColorMath::toRgb($accent));
    $closest = $white;
    $distance = INF;
    foreach ($candidates as $candidate) {
      [$r, $g, $b] = ColorMath::toRgb($candidate['hex']);
      $delta = ($r - $target[0]) ** 2 + ($g - $target[1]) ** 2 + ($b - $target[2]) ** 2;
      if ($delta < $distance) {
        $distance = $delta;
        $closest = $candidate;
      }
    }
    return $closest;
  }

  public static function cache(): array {
    return [
      '#cache' => [
        'tags' => array_merge(Palette::TAGS, [
          'config:' . self::CONFIG,
          ...CountySource::ROLE_TAGS,
          'taxonomy_term_list',
        ]),
        'max-age' => CountySite::isCounty() ? -1 : self::MAX_AGE,
      ],
    ];
  }

}
