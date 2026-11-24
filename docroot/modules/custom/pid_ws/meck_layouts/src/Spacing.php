<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Provides the validated numeric values for Meck layouts.
 */
final class Spacing {

  public const CONFIG = 'meck_layouts.settings';
  public const SIZES = [
    'section_outer' => ['xs', 'sm', 'md', 'lg', 'xl'],
    'section_inner' => ['xs', 'sm', 'md', 'lg', 'xl'],
    'block_outer' => ['xs', 'sm', 'md', 'lg', 'xl'],
    'block_inner' => ['xs', 'sm', 'md', 'lg', 'xl'],
    'column_gap' => ['sm', 'md', 'lg'],
  ];
  public const DEVICES = ['desktop', 'mobile'];

  public function __construct(private readonly ConfigFactoryInterface $configFactory) {}

  public function values(): array {
    return self::normalize($this->configFactory->get(self::CONFIG)->get('spacing')) ?? [];
  }

  /**
   * Accepts a complete matrix with integer pixels and returns it in UI order.
   */
  public static function normalize(mixed $spacing): ?array {
    if (!is_array($spacing) || count($spacing) !== count(self::SIZES)) {
      return NULL;
    }
    $out = [];
    foreach (self::SIZES as $scale => $sizes) {
      if (!is_array($spacing[$scale] ?? NULL) || count($spacing[$scale]) !== count($sizes)) {
        return NULL;
      }
      foreach ($sizes as $size) {
        $pair = $spacing[$scale][$size] ?? NULL;
        if (!is_array($pair) || count($pair) !== count(self::DEVICES)) {
          return NULL;
        }
        foreach (self::DEVICES as $device) {
          $pixels = $pair[$device] ?? NULL;
          if (!is_int($pixels) || $pixels < 0) {
            return NULL;
          }
          $out[$scale][$size][$device] = $pixels;
        }
      }
    }
    return $out;
  }

  public function save(array $spacing): void {
    $spacing = self::normalize($spacing) ?? throw new \InvalidArgumentException('Invalid responsive spacing.');
    $config = $this->configFactory->getEditable(self::CONFIG);
    if ($config->get('spacing') !== $spacing) {
      $config->set('spacing', $spacing)->save();
    }
  }

  /**
   * Provides a custom property for each setting, with a pixel unit.
   */
  public function cssProperties(): array {
    $properties = [];
    foreach ($this->values() as $scale => $sizes) {
      $scale = str_replace('_', '-', $scale);
      foreach ($sizes as $size => $pair) {
        foreach ($pair as $device => $pixels) {
          $properties["--meck-$scale-$size-$device"] = $pixels . 'px';
        }
      }
    }
    return $properties;
  }

}
