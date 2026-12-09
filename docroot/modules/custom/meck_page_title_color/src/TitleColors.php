<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color;

use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\Palette;
use Drupal\meck_colors\TokenBuilder;

/**
 * Supplies palette backgrounds with their recommended foregrounds.
 */
final class TitleColors {

  /**
   * Title-band colors on the theme palette: teal, orange, navy and blue,
   * plus the two bands already used as defaults (poppy red, indigo).
   *
   * A stored ref outside this list does not resolve, so the page uses the
   * site default band instead.
   */
  public const BAND_REFS = [
    'county_2020/teal',
    'county_2027/teal',
    'county_2027/dark_teal',
    'park_and_rec/blue_50',
    'park_and_rec/light_orange_darker',
    'county_2027/light_orange',
    'county_2020/poppy_red',
    'county_2020/poppy_red_adjusted',
    'park_and_rec/county_dark_blue_200',
    'county_2027/midnight_navy',
    'county_2027/navy',
    'county_2020/logo_blue',
    'county_2027/county_dark_blue',
    'county_2027/county_blue',
    'park_and_rec/county_blue_50',
    'county_2027/bright_blue',
    'park_and_rec/bright_blue_300',
    'county_2020/purple',
  ];

  public function __construct(private readonly Palette $palette) {}

  public function resolve(string $ref): ?array {
    if ($ref === '' || !in_array($ref, self::BAND_REFS, TRUE)) {
      return NULL;
    }
    $color = $this->palette->resolve($ref);
    if (!$color || $color['hidden'] || !isset($this->palette->groups()[$color['group']])) {
      return NULL;
    }
    $foreground = $this->palette->aa($color['hex']);
    return $foreground['ratio'] >= ColorMath::AA ? $color + ['foreground' => $foreground] : NULL;
  }

  public function allowedRefs(): array {
    $refs = [];
    foreach ($this->palette->groups() as $group_id => $group) {
      foreach ($this->palette->colors($group_id) as $key => $color) {
        $base = "$group_id/$key";
        $candidates = [$base];
        if ($group->hasShades()) {
          foreach (TokenBuilder::variants() as $variant) {
            $candidates[] = "$base:$variant";
          }
        }
        foreach ($candidates as $ref) {
          if ($this->resolve($ref)) {
            $refs[] = $ref;
          }
        }
      }
    }
    return $refs;
  }

}
