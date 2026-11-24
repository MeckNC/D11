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

  public function __construct(private readonly Palette $palette) {}

  public function resolve(string $ref): ?array {
    if ($ref === '') {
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
