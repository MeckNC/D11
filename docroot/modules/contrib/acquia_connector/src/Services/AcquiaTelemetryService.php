<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Services;

use Composer\InstalledVersions;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Utility\Crypt;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\Exception\UnknownExtensionException;
use Drupal\Core\Extension\ExtensionList;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ProfileExtensionList;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;

/**
 * Acquia Telemetry Service.
 *
 * Logs an anonymized inventory of the enabled extensions on a site so Acquia
 * can see which modules and versions are in use. The data is written through
 * the Drupal logger, so on Acquia Cloud it lands in syslog where it is
 * collected downstream.
 *
 * Each report is written as one compact JSON line per category (core,
 * contrib, themes, profiles, unmanaged). Every line repeats the site identity
 * and a shared batch id so the lines can be joined again. A category whose
 * line would exceed the Acquia watchdog line limit is split into numbered
 * parts.
 *
 * The 'unmanaged' category repeats the non-core extensions that Composer did
 * not install, as reported by the Composer runtime API, and the envelope
 * names the Composer root package. Together these show whether a site is
 * Composer-built and which packages fall outside of it.
 *
 * @package Drupal\acquia_connector
 */
final class AcquiaTelemetryService {

  /**
   * The event type of the daily extension report.
   */
  public const DEFAULT_EVENT = 'Drupal Module Statistics';

  /**
   * Minimum number of seconds between two automatic sends of an event type.
   */
  public const SEND_INTERVAL = 86400;

  /**
   * Maximum length of one JSON line.
   *
   * Acquia truncates drupal-watchdog.log messages at 15,384 characters, and
   * syslog prepends the site, timestamp, type, IP, URI, referer, user and link
   * fields to the message, so stay well below that.
   */
  public const LINE_BUDGET = 12000;

  /**
   * The categories of the daily extension report, in output order.
   */
  public const CATEGORIES = ['core', 'contrib', 'themes', 'profiles', 'unmanaged'];

  /**
   * Prefix of every State key written by this service.
   */
  public const STATE_PREFIX = 'acquia_connector.telemetry.';

  /**
   * State key that makes send failures throw instead of being swallowed.
   */
  public const STATE_LOUD = 'acquia_connector.telemetry.loud';

  /**
   * Prefix of the lock name used to serialize sends of one event type.
   */
  private const LOCK_PREFIX = 'acquia_connector_telemetry_';

  /**
   * Envelope keys that callers cannot override through the 'extra' option.
   */
  private const RESERVED_KEYS = [
    'batch',
    'site',
    'ah_site',
    'ah_env',
    'drupal',
    'php',
    'composer',
    'category',
    'part',
    'parts',
    'items',
  ];

  /**
   * Flags used for every json_encode() call.
   */
  private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

  /**
   * The module extension list.
   *
   * @var \Drupal\Core\Extension\ModuleExtensionList
   */
  private ModuleExtensionList $moduleList;

  /**
   * The theme extension list.
   *
   * @var \Drupal\Core\Extension\ThemeExtensionList
   */
  private ThemeExtensionList $themeList;

  /**
   * The profile extension list.
   *
   * @var \Drupal\Core\Extension\ProfileExtensionList
   */
  private ProfileExtensionList $profileList;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  private ConfigFactoryInterface $configFactory;

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  private StateInterface $state;

  /**
   * The logger channel factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  private LoggerChannelFactoryInterface $loggerFactory;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  private TimeInterface $time;

  /**
   * The lock backend.
   *
   * @var \Drupal\Core\Lock\LockBackendInterface
   */
  private LockBackendInterface $lock;

  /**
   * Event types already sent during this request, keyed by machine name.
   *
   * @var array<string, true>
   */
  private array $sent = [];

  /**
   * Constructs a telemetry service.
   *
   * @param \Drupal\Core\Extension\ModuleExtensionList $module_list
   *   The extension.list.module service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config.factory service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger
   *   The logger factory.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   * @param \Drupal\Core\Extension\ThemeExtensionList|null $theme_list
   *   The extension.list.theme service.
   * @param \Drupal\Core\Extension\ProfileExtensionList|null $profile_list
   *   The extension.list.profile service.
   * @param \Drupal\Core\Lock\LockBackendInterface|null $lock
   *   The lock service.
   */
  public function __construct(
    ModuleExtensionList $module_list,
    ConfigFactoryInterface $config_factory,
    StateInterface $state,
    LoggerChannelFactoryInterface $logger,
    TimeInterface $time,
    ?ThemeExtensionList $theme_list = NULL,
    ?ProfileExtensionList $profile_list = NULL,
    ?LockBackendInterface $lock = NULL,
  ) {
    $this->moduleList = $module_list;
    $this->configFactory = $config_factory;
    $this->state = $state;
    $this->loggerFactory = $logger;
    $this->time = $time;
    if ($theme_list === NULL || $profile_list === NULL || $lock === NULL) {
      @trigger_error('Constructing ' . __CLASS__ . ' without the $theme_list, $profile_list and $lock arguments is deprecated in acquia_connector:4.2.0 and they are required in acquia_connector:5.0.0. See https://www.drupal.org/project/acquia_connector/issues/3630737', E_USER_DEPRECATED);
    }
    $this->themeList = $theme_list ?? \Drupal::service('extension.list.theme');
    $this->profileList = $profile_list ?? \Drupal::service('extension.list.profile');
    $this->lock = $lock ?? \Drupal::service('lock');
  }

  /**
   * Sends the daily extension report.
   *
   * Without $force this only sends on Acquia production environments and at
   * most once per SEND_INTERVAL, and the inventory is not even collected when
   * one of those gates is closed.
   *
   * @param bool $force
   *   TRUE to bypass the environment and interval gates (used by Drush).
   *
   * @return string[]
   *   The JSON lines that were logged, or an empty array when nothing was.
   */
  public function sendModuleStatistics(bool $force = FALSE): array {
    if (!$force && !$this->passesGates(self::getEventMachineName(self::DEFAULT_EVENT), self::SEND_INTERVAL)) {
      return [];
    }
    return $this->send(self::DEFAULT_EVENT, $this->collectExtensions(), ['force' => $force]);
  }

  /**
   * Logs a telemetry event as one JSON line per category.
   *
   * This is the public entry point for other Acquia modules. The event type
   * becomes the logger channel (see ::getEventMachineName()), the lock name
   * and the State key, so unrelated events never throttle each other.
   *
   * @param string $event_type
   *   A human readable event type, e.g. 'Drupal Module Statistics'.
   * @param array<string, array<string, string>> $items_by_category
   *   Name => version maps keyed by category.
   * @param array $options
   *   Optional behavior overrides:
   *   - interval: (int) minimum seconds between sends of this event type.
   *     Defaults to SEND_INTERVAL; 0 disables throttling.
   *   - force: (bool) bypass the environment gate, the per-request guard and
   *     the interval, and still record the send time. Defaults to FALSE.
   *   - extra: (array) additional keys merged into every line's envelope.
   *     Reserved envelope keys cannot be overridden.
   *
   * @return string[]
   *   The JSON lines that were logged, or an empty array when nothing was.
   *
   * @throws \Throwable
   *   Rethrown only when the State key STATE_LOUD is TRUE.
   */
  public function send(string $event_type, array $items_by_category, array $options = []): array {
    $machine = self::getEventMachineName($event_type);
    $interval = (int) ($options['interval'] ?? self::SEND_INTERVAL);
    $force = (bool) ($options['force'] ?? FALSE);
    $extra = (array) ($options['extra'] ?? []);

    if (!$force && !$this->passesGates($machine, $interval)) {
      return [];
    }

    $lock_name = self::LOCK_PREFIX . $machine;
    if (!$this->lock->acquire($lock_name, 30.0)) {
      return [];
    }

    try {
      if (!$force && $interval > 0) {
        // Another process may have sent this event between our first check
        // and acquiring the lock, so re-read State from storage.
        $this->state->resetCache();
        if (!$this->isDue($machine, $interval)) {
          return [];
        }
      }

      // Record the send before logging, so a logging failure costs one report
      // instead of causing every concurrent request to retry.
      $this->state->set(self::STATE_PREFIX . "$machine.timestamp", $this->time->getCurrentTime());
      $this->state->delete(self::STATE_PREFIX . "$machine.hash");

      $lines = $this->buildLines($event_type, $items_by_category, $extra);
      $channel = $this->loggerFactory->get($machine);
      foreach ($lines as $line) {
        $channel->info('@message', ['@message' => $line]);
      }
      $this->sent[$machine] = TRUE;
      return $lines;
    }
    catch (\Throwable $e) {
      if ($this->state->get(self::STATE_LOUD)) {
        throw $e;
      }
      return [];
    }
    finally {
      $this->lock->release($lock_name);
    }
  }

  /**
   * Creates and logs an event with the full extension inventory.
   *
   * @param string $event_type
   *   The event type.
   * @param array $event_properties
   *   (optional) Extra keys added to every logged line.
   *
   * @throws \Throwable
   *   Thrown if the State key acquia_connector.telemetry.loud is TRUE and
   *   the send fails.
   *
   * @deprecated in acquia_connector:4.2.0 and is removed from
   *   acquia_connector:5.0.0. Use ::send() with name => version maps, or
   *   ::sendModuleStatistics() for the daily report, instead.
   *
   * @see https://www.drupal.org/project/acquia_connector/issues/3630737
   */
  public function sendTelemetry(string $event_type, array $event_properties = []): void {
    @trigger_error(__METHOD__ . '() is deprecated in acquia_connector:4.2.0 and is removed from acquia_connector:5.0.0. Use send() or sendModuleStatistics() instead. See https://www.drupal.org/project/acquia_connector/issues/3630737', E_USER_DEPRECATED);
    $this->send($event_type, $this->collectExtensions(), ['extra' => $event_properties]);
  }

  /**
   * Builds the JSON lines for an event without logging or touching State.
   *
   * @param string $event_type
   *   The event type.
   * @param array<string, array<string, string>> $items_by_category
   *   Name => version maps keyed by category.
   * @param array $extra
   *   Additional envelope keys; reserved keys are ignored.
   *
   * @return string[]
   *   One JSON line per category part, categories and items sorted by key.
   */
  public function buildLines(string $event_type, array $items_by_category, array $extra = []): array {
    $envelope = $this->getEnvelope() + array_diff_key($extra, array_flip(self::RESERVED_KEYS));
    ksort($items_by_category);

    $lines = [];
    foreach ($items_by_category as $category => $items) {
      $category = (string) $category;
      $items = array_map('strval', $items);
      ksort($items);
      // Measure the line with no items and three-digit part numbers, so the
      // budget left for items is known before splitting.
      $overhead = strlen($this->encodeLine($envelope, $category, 999, 999, []));
      $chunks = $this->splitItems($items, $overhead);
      $parts = count($chunks);
      foreach ($chunks as $index => $chunk) {
        $lines[] = $this->encodeLine($envelope, $category, $index + 1, $parts, $chunk);
      }
    }
    return $lines;
  }

  /**
   * Collects the enabled, non-custom extensions grouped by category.
   *
   * Non-core extensions that Composer did not install are listed under
   * 'unmanaged' in addition to their own category, so the other categories
   * always hold the complete inventory.
   *
   * @return array<string, array<string, string>>
   *   Name => version maps keyed by 'core', 'contrib', 'themes', 'profiles'
   *   and 'unmanaged', each sorted by name.
   */
  public function collectExtensions(): array {
    $result = array_fill_keys(self::CATEGORIES, []);
    $profile = $this->configFactory->get('core.extension')->get('profile') ?: NULL;

    foreach ($this->moduleList->getAllInstalledInfo() as $name => $info) {
      if ($name === $profile) {
        continue;
      }
      $path = $this->getExtensionPath($this->moduleList, $name);
      if ($path === NULL || ($name !== 'acquia_connector' && self::isCustomPath($path))) {
        continue;
      }
      $category = str_starts_with($path, 'core/modules/') ? 'core' : 'contrib';
      $result[$category][$name] = self::getVersion($info);
      $this->addIfUnmanaged($result, $name, $info, $path);
    }

    foreach ($this->themeList->getAllInstalledInfo() as $name => $info) {
      $path = $this->getExtensionPath($this->themeList, $name);
      if ($path === NULL || self::isCustomPath($path)) {
        continue;
      }
      $result['themes'][$name] = self::getVersion($info);
      $this->addIfUnmanaged($result, $name, $info, $path);
    }

    if ($profile !== NULL) {
      $path = $this->getExtensionPath($this->profileList, $profile);
      if ($path !== NULL && !self::isCustomPath($path)) {
        try {
          $info = $this->profileList->getExtensionInfo($profile);
        }
        catch (UnknownExtensionException) {
          $info = [];
        }
        $result['profiles'][$profile] = self::getVersion($info);
        $this->addIfUnmanaged($result, $profile, $info, $path);
      }
    }

    foreach ($result as &$items) {
      ksort($items);
    }
    unset($items);

    return $result;
  }

  /**
   * Gets the versions of the given modules, whether installed or not.
   *
   * @param string[] $names
   *   Module machine names.
   *
   * @return array<string, string>
   *   Name => version, sorted by name. Unknown modules report 'dev'.
   */
  public function getExtensionVersions(array $names): array {
    $versions = [];
    foreach ($names as $name) {
      try {
        $info = $this->moduleList->getExtensionInfo($name);
      }
      catch (UnknownExtensionException) {
        $info = [];
      }
      $versions[$name] = self::getVersion($info);
    }
    ksort($versions);
    return $versions;
  }

  /**
   * Gets the names of all available Acquia Drupal extensions.
   *
   * @return string[]
   *   A flat array of module machine names.
   */
  public function getAcquiaExtensionNames(): array {
    $module_names = array_keys($this->moduleList->getAllAvailableInfo());

    return array_values(array_filter($module_names, static function (string $name): bool {
      return $name === 'cohesion'
        || str_contains($name, 'acquia')
        || str_contains($name, 'lightning_')
        || str_contains($name, 'sitestudio');
    }));
  }

  /**
   * Whether this is an Acquia production environment.
   *
   * @return bool
   *   TRUE on Acquia Cloud 'prod' and Site Factory '*live' environments.
   */
  public function isProductionEnvironment(): bool {
    $env = (string) getenv('AH_SITE_ENVIRONMENT');
    // phpcs:disable
    // ACSF sites should use the pre-configured env and db roles instead.
    if (isset($GLOBALS['gardens_site_settings']['env'])) {
      $env = (string) $GLOBALS['gardens_site_settings']['env'];
    }
    // phpcs:enable
    $env = preg_replace('/[^a-zA-Z0-9]+/', '', $env);

    return $env === 'prod' || preg_match('/^\d*live$/', $env) === 1;
  }

  /**
   * Gets the name of the Composer root package this site was built from.
   *
   * Typical values are 'drupal/recommended-project', 'drupal/legacy-project'
   * or a project-specific name. The drupal.org tarball and a core git clone
   * report 'drupal/drupal'. The root package alone does not say whether the
   * extensions were installed by Composer; see ::isComposerManaged().
   *
   * @return string|null
   *   The package name, or NULL when the Composer runtime API is unavailable.
   */
  public function getComposerRootPackage(): ?string {
    if (!class_exists(InstalledVersions::class)) {
      return NULL;
    }
    try {
      $name = InstalledVersions::getRootPackage()['name'] ?? NULL;
    }
    catch (\Throwable) {
      return NULL;
    }
    return is_string($name) && $name !== '' ? $name : NULL;
  }

  /**
   * Whether Composer installed the package that provides an extension.
   *
   * The 'project' key that drupal.org packaging writes into info.yml names
   * the Composer package drupal/<project>, so submodules resolve to their
   * parent package. Extensions without a 'project' key fall back to their own
   * machine name. Core extensions are provided by drupal/core and should not
   * be passed here.
   *
   * @param string $name
   *   The extension machine name.
   * @param array $info
   *   The parsed info.yml data.
   *
   * @return bool|null
   *   TRUE when the package is installed, FALSE when it is not, or NULL when
   *   the Composer runtime API is unavailable.
   */
  public function isComposerManaged(string $name, array $info): ?bool {
    if (!class_exists(InstalledVersions::class)) {
      return NULL;
    }
    $project = !empty($info['project']) ? (string) $info['project'] : $name;
    try {
      return InstalledVersions::isInstalled('drupal/' . $project);
    }
    catch (\Throwable) {
      return NULL;
    }
  }

  /**
   * Converts an event type to the machine name used for channel and keys.
   *
   * @param string $event_type
   *   The human readable event type.
   *
   * @return string
   *   Lower case, with runs of characters outside [a-z0-9-] replaced by '_'.
   */
  public static function getEventMachineName(string $event_type): string {
    return preg_replace('@[^a-z0-9-]+@', '_', strtolower($event_type));
  }

  /**
   * Checks the cheap gates that apply to automatic sends.
   *
   * @param string $machine
   *   The event machine name.
   * @param int $interval
   *   The minimum interval in seconds; 0 or less disables throttling.
   *
   * @return bool
   *   TRUE when the event may be sent.
   */
  private function passesGates(string $machine, int $interval): bool {
    if (!$this->isProductionEnvironment()) {
      return FALSE;
    }
    if ($interval <= 0) {
      return TRUE;
    }
    if (isset($this->sent[$machine])) {
      return FALSE;
    }
    return $this->isDue($machine, $interval);
  }

  /**
   * Whether enough time has passed since the last send of an event type.
   *
   * @param string $machine
   *   The event machine name.
   * @param int $interval
   *   The minimum interval in seconds.
   *
   * @return bool
   *   TRUE when the last send is at least $interval seconds old.
   */
  private function isDue(string $machine, int $interval): bool {
    $last_sent = (int) $this->state->get(self::STATE_PREFIX . "$machine.timestamp", 0);
    return ($this->time->getCurrentTime() - $last_sent) >= $interval;
  }

  /**
   * Builds the keys shared by every line of a batch.
   *
   * @return array<string, mixed>
   *   The envelope.
   */
  private function getEnvelope(): array {
    return [
      'batch' => gmdate('Y-m-d\TH:i:s\Z', $this->time->getCurrentTime()),
      'site' => Crypt::hashBase64($this->configFactory->get('system.site')->get('uuid') ?: 'UNKNOWN'),
      'ah_site' => getenv('AH_SITE_GROUP') ?: NULL,
      'ah_env' => getenv('AH_SITE_ENVIRONMENT') ?: NULL,
      'drupal' => \Drupal::VERSION,
      'php' => phpversion(),
      'composer' => $this->getComposerRootPackage(),
    ];
  }

  /**
   * Adds a non-core extension to the 'unmanaged' category when it applies.
   *
   * @param array<string, array<string, string>> $result
   *   The categories being collected, modified in place.
   * @param string $name
   *   The extension machine name.
   * @param array $info
   *   The parsed info.yml data.
   * @param string $path
   *   The extension path relative to the Drupal root.
   */
  private function addIfUnmanaged(array &$result, string $name, array $info, string $path): void {
    // Everything under core/ ships with drupal/core.
    if (str_starts_with($path, 'core/')) {
      return;
    }
    if ($this->isComposerManaged($name, $info) === FALSE) {
      $result['unmanaged'][$name] = self::getVersion($info);
    }
  }

  /**
   * Encodes one line.
   *
   * @param array<string, mixed> $envelope
   *   The shared envelope.
   * @param string $category
   *   The category name.
   * @param int $part
   *   The 1-based part number.
   * @param int $parts
   *   The total number of parts for this category.
   * @param array<string, string> $items
   *   The items of this part.
   *
   * @return string
   *   The JSON line. An empty item set encodes as an object, never a list.
   */
  private function encodeLine(array $envelope, string $category, int $part, int $parts, array $items): string {
    $line = $envelope;
    $line['category'] = $category;
    $line['part'] = $part;
    $line['parts'] = $parts;
    $line['items'] = (object) $items;
    return json_encode($line, self::JSON_FLAGS);
  }

  /**
   * Splits items into chunks that fit the line budget.
   *
   * @param array<string, string> $items
   *   The sorted items.
   * @param int $overhead
   *   The length of a line with no items.
   *
   * @return array<int, array<string, string>>
   *   At least one chunk, in the original order.
   */
  private function splitItems(array $items, int $overhead): array {
    $chunks = [];
    $current = [];
    $length = 0;
    foreach ($items as $name => $version) {
      // The entry as it appears inside the items object, plus its separator.
      $entry = strlen(json_encode((object) [$name => $version], self::JSON_FLAGS)) - 2 + 1;
      if ($current !== [] && $overhead + $length + $entry > self::LINE_BUDGET) {
        $chunks[] = $current;
        $current = [];
        $length = 0;
      }
      $current[$name] = $version;
      $length += $entry;
    }
    $chunks[] = $current;
    return $chunks;
  }

  /**
   * Gets the path of an extension, or NULL when it is unknown.
   *
   * @param \Drupal\Core\Extension\ExtensionList $list
   *   The extension list to ask.
   * @param string $name
   *   The extension machine name.
   *
   * @return string|null
   *   The path relative to the Drupal root, or NULL.
   */
  private function getExtensionPath(ExtensionList $list, string $name): ?string {
    try {
      return $list->getPath($name);
    }
    catch (UnknownExtensionException) {
      return NULL;
    }
  }

  /**
   * Whether an extension path points at custom code.
   *
   * @param string $path
   *   The extension path relative to the Drupal root.
   *
   * @return bool
   *   TRUE when a directory named 'custom' is part of the path.
   */
  private static function isCustomPath(string $path): bool {
    return str_contains('/' . trim($path, '/') . '/', '/custom/');
  }

  /**
   * Gets the reportable version of an extension.
   *
   * @param array $info
   *   The parsed info.yml data.
   *
   * @return string
   *   The version, or 'dev' when none is declared.
   */
  private static function getVersion(array $info): string {
    return !empty($info['version']) ? (string) $info['version'] : 'dev';
  }

}
