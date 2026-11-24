<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality;

use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;

/**
 * Resolves the private AirNow API key at runtime (never exported config).
 *
 * Order: settings.php, environment variable, admin-entered State value.
 */
final class KeyProvider {

  public const SETTING = 'meck_air_quality.airnow_api_key';
  public const ENV = 'MECK_AIRNOW_API_KEY';
  public const STATE = 'meck_air_quality.airnow_api_key';

  public function __construct(private readonly StateInterface $state) {}

  /**
   * The key, or NULL when none is configured.
   */
  public function __invoke(): ?string {
    foreach ([Settings::get(self::SETTING), getenv(self::ENV), $this->state->get(self::STATE)] as $v) {
      if (is_string($v) && trim($v) !== '') {
        return trim($v);
      }
    }
    return NULL;
  }

  /**
   * Where the key comes from (for the admin form; never the value).
   */
  public function source(): ?string {
    return match (TRUE) {
      is_string(Settings::get(self::SETTING)) && Settings::get(self::SETTING) !== '' => 'settings.php',
      is_string(getenv(self::ENV)) && getenv(self::ENV) !== '' => 'environment variable',
      is_string($this->state->get(self::STATE)) && $this->state->get(self::STATE) !== '' => 'admin form (site state)',
      default => NULL,
    };
  }

}
