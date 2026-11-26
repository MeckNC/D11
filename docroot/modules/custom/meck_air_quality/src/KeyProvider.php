<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality;

use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Drupal\meck_keys\KeyStore;

/**
 * Resolves the private AirNow API key at runtime (never exported config).
 *
 * Order: settings.php, environment variable, Configuration > Meck Components >
 * Keys and settings (1.1.0), then a key entered on this module's page before
 * 1.1.0 (State) until update 10003 moves it.
 */
final class KeyProvider {

  public const SETTING = 'meck_air_quality.airnow_api_key';
  public const ENV = 'MECK_AIRNOW_API_KEY';
  public const STATE = 'meck_air_quality.airnow_api_key';
  public const STORE_ID = 'meck_air_quality.airnow_api_key';

  public function __construct(
    private readonly StateInterface $state,
    private readonly ?KeyStore $keyStore = NULL,
  ) {}

  /**
   * The key, or NULL when none is configured.
   */
  public function __invoke(): ?string {
    $candidates = [
      Settings::get(self::SETTING),
      getenv(self::ENV),
      $this->keyStore?->get(self::STORE_ID),
      $this->state->get(self::STATE),
    ];
    foreach ($candidates as $v) {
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
      $this->keyStore?->fromEnvironment(self::STORE_ID) === TRUE => 'secrets.settings.php',
      $this->keyStore?->has(self::STORE_ID) === TRUE => 'Keys and settings',
      is_string($this->state->get(self::STATE)) && $this->state->get(self::STATE) !== '' => 'admin form (site state)',
      default => NULL,
    };
  }

  /**
   * Validate callback for the Keys and settings entry (never quotes it).
   */
  public static function validate(string $value): ?string {
    return preg_match('/^[A-Za-z0-9-]{8,64}$/', trim($value)) ? NULL : (string) t('That does not look like an AirNow API key.');
  }

  /**
   * Moves a key entered on this module's page (State) to Keys and settings.
   *
   * @return string
   *   'moved', 'kept' (Keys and settings already had one) or 'none'.
   */
  public function moveLegacyKey(): string {
    $old = $this->state->get(self::STATE);
    if (!is_string($old) || trim($old) === '' || !$this->keyStore) {
      return 'none';
    }
    $result = 'kept';
    if (!$this->keyStore->has(self::STORE_ID)) {
      $this->keyStore->set(self::STORE_ID, trim($old));
      $result = 'moved';
    }
    $this->state->delete(self::STATE);
    return $result;
  }

}
