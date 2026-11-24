<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Exchange;

use Drupal\meck_layouts\Spacing;

/**
 * Exchanges spacing without site-specific feed or workflow settings.
 */
final class SpacingExchange extends JsonExchangeBase {

  public function module(): string {
    return 'meck_layouts';
  }

  public function schemaId(): string {
    return 'meck_layouts.export';
  }

  public function title(): string {
    return 'Meck Layouts';
  }

  public function filePrefix(): string {
    return 'meck-layouts-spacing';
  }

  public function overviewRoute(): string {
    return 'meck_layouts.settings';
  }

  public function sections(): array {
    return [];
  }

  public function settingsName(): string {
    return Spacing::CONFIG;
  }

  public function settingsFields(): array {
    $scales = [];
    foreach (Spacing::SIZES as $scale => $sizes) {
      $scales[$scale] = ['fields' => array_fill_keys($sizes, [
        'fields' => array_fill_keys(Spacing::DEVICES, 'int'),
      ])];
    }
    return ['spacing' => ['fields' => $scales]];
  }

  public function validate(array $data, bool $remove = FALSE): array {
    $errors = parent::validate($data, $remove);
    if (!$errors && Spacing::normalize($data['settings']['spacing'] ?? NULL) === NULL) {
      $errors[] = (string) $this->t('Include every spacing value as zero or a positive whole number of pixels.');
    }
    return $errors;
  }

  protected function domainErrors(array $data, array $merged): array {
    return [];
  }

  /**
   * Includes the old and incoming value for each changed cell.
   */
  public function diff(array $data, bool $remove = FALSE): array {
    $diff = parent::diff($data, $remove);
    $diff['spacing_changes'] = [];
    $old = $this->currentSettings()['spacing'];
    foreach ($data['settings']['spacing'] as $scale => $sizes) {
      foreach ($sizes as $size => $pair) {
        foreach ($pair as $device => $new) {
          $previous = $old[$scale][$size][$device];
          if ($previous !== $new) {
            $diff['spacing_changes'][] = compact('scale', 'size', 'device', 'previous', 'new');
          }
        }
      }
    }
    return $diff;
  }

}
