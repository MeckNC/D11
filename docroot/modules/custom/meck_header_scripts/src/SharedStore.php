<?php

declare(strict_types=1);

namespace Drupal\meck_header_scripts;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Site\Settings;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Header scripts kept where every site in the environment can read them.
 *
 * On Acquia every site of an environment shares
 * /mnt/files/<group>.<env>/, so the scripts live in
 * /mnt/files/<group>.<env>/meck-shared/header-scripts/ as small JSON files:
 * - global.json: scripts for every site,
 * - site.<key>.json: one site's own scripts and whether it uses Global,
 * - registry.json: the sites that have this module, for the www page.
 * Elsewhere (local) the folder is public://meck-shared/header-scripts, which
 * only that site sees. $settings['meck_shared_files'] overrides the base.
 *
 * Nothing here is a secret, and nothing is exported with configuration.
 */
final class SharedStore {

  /**
   * Where a script goes.
   */
  public const PLACEMENTS = ['head', 'body'];

  /**
   * Longest script (characters).
   */
  public const MAX_CODE = 20000;

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected RequestStack $requestStack,
    protected FileSystemInterface $fileSystem,
    protected TimeInterface $time,
  ) {}

  /**
   * The folder the files are in (created when missing).
   */
  public function dir(): string {
    $base = Settings::get('meck_shared_files');
    if (!is_string($base) || $base === '') {
      $group = getenv('AH_SITE_GROUP') ?: ($_ENV['AH_SITE_GROUP'] ?? '');
      $env = getenv('AH_SITE_ENVIRONMENT') ?: ($_ENV['AH_SITE_ENVIRONMENT'] ?? '');
      $base = $group && $env && is_dir("/mnt/files/$group.$env") ? "/mnt/files/$group.$env/meck-shared" : 'public://meck-shared';
    }
    $dir = rtrim($base, '/') . '/header-scripts';
    $this->fileSystem->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
    return $dir;
  }

  /**
   * TRUE when the folder is shared by every site of the environment.
   */
  public function isShared(): bool {
    return !str_starts_with($this->dir(), 'public://');
  }

  /**
   * This site's key: its setting, else the first part of its address.
   *
   * The MEO site key when the site has one (County is "www", Parks
   * "parkandrec", HLC "hl" on Stage and Prod), else the first part of the
   * address.
   */
  public function siteKey(): string {
    $key = (string) $this->configFactory->get('meck_header_scripts.settings')->get('site_key');
    if ($key === '') {
      $host = (string) ($this->requestStack->getCurrentRequest()?->getHost() ?? 'default');
      // The MEO site key (www, parkandrec, hl...), the same on Stage and
      // Prod, from factory-hooks/post-settings-php/meo-splits.php.
      if (function_exists('meck_meo_site_key')) {
        $key = (string) meck_meo_site_key($host);
      }
      else {
        $key = explode('.', $host)[0];
        $key = (string) preg_replace('/-mecklenburgmeo[a-z0-9]*$/', '', $key);
      }
    }
    return self::cleanKey($key) ?: 'default';
  }

  /**
   * A key safe for a file name.
   */
  public static function cleanKey(string $key): string {
    return trim((string) preg_replace('/[^a-z0-9_-]+/', '-', strtolower($key)), '-');
  }

  /**
   * One set: 'global' or a site key.
   *
   * @return array{scripts: array<int, array{label: string, code: string, placement: string, admin: bool, enabled: bool}>, use_global: bool, updated: int, by: string}
   *   The set, with defaults.
   */
  public function load(string $target): array {
    $data = $this->read($this->file($target));
    $scripts = [];
    foreach ((array) ($data['scripts'] ?? []) as $script) {
      $clean = self::cleanScript((array) $script);
      if ($clean) {
        $scripts[] = $clean;
      }
    }
    return [
      'scripts' => $scripts,
      'use_global' => (bool) ($data['use_global'] ?? TRUE),
      'updated' => (int) ($data['updated'] ?? 0),
      'by' => (string) ($data['by'] ?? ''),
    ];
  }

  /**
   * Saves one set.
   */
  public function save(string $target, array $scripts, bool $use_global, string $by): void {
    $clean = [];
    foreach ($scripts as $script) {
      $script = self::cleanScript((array) $script);
      if ($script) {
        $clean[] = $script;
      }
    }
    $this->write($this->file($target), [
      'scripts' => $clean,
      'use_global' => $use_global,
      'updated' => $this->time->getRequestTime(),
      'by' => $by,
    ]);
  }

  /**
   * The scripts a page gets, in order: Global first, then the site's own.
   *
   * @return string[]
   *   Code snippets.
   */
  public function active(string $placement, bool $admin): array {
    $site = $this->load($this->siteKey());
    $sets = $site['use_global'] ? [$this->load('global'), $site] : [$site];
    $out = [];
    foreach ($sets as $set) {
      foreach ($set['scripts'] as $script) {
        if ($script['enabled'] && $script['placement'] === $placement && (!$admin || $script['admin'])) {
          $out[] = $script['code'];
        }
      }
    }
    return $out;
  }

  /**
   * Notes this site in the registry (for the www page).
   */
  public function register(string $name): void {
    $file = $this->dir() . '/registry.json';
    $registry = $this->read($file);
    $key = $this->siteKey();
    $host = (string) ($this->requestStack->getCurrentRequest()?->getHost() ?? '');
    $entry = ['name' => $name, 'host' => $host];
    if (array_intersect_key((array) ($registry[$key] ?? []), $entry) !== $entry) {
      $registry[$key] = $entry + ['seen' => $this->time->getRequestTime()];
      ksort($registry);
      $this->write($file, $registry);
    }
  }

  /**
   * The registered sites: key => name.
   *
   * @return array<string, string>
   *   Sorted by key.
   */
  public function sites(): array {
    $out = [];
    foreach ($this->read($this->dir() . '/registry.json') as $key => $entry) {
      $key = self::cleanKey((string) $key);
      if ($key !== '') {
        $out[$key] = (string) (($entry['name'] ?? '') ?: $key);
      }
    }
    ksort($out);
    return $out;
  }

  /**
   * A tidy script, or NULL when it has no code.
   */
  public static function cleanScript(array $script): ?array {
    $code = trim(str_replace("\r\n", "\n", (string) ($script['code'] ?? '')));
    if ($code === '') {
      return NULL;
    }
    $placement = (string) ($script['placement'] ?? 'head');
    return [
      'label' => mb_substr(trim((string) ($script['label'] ?? '')), 0, 120),
      'code' => mb_substr($code, 0, self::MAX_CODE),
      'placement' => in_array($placement, self::PLACEMENTS, TRUE) ? $placement : 'head',
      'admin' => (bool) ($script['admin'] ?? FALSE),
      'enabled' => (bool) ($script['enabled'] ?? TRUE),
    ];
  }

  /**
   * The file of a set.
   */
  protected function file(string $target): string {
    $target = $target === 'global' ? 'global' : 'site.' . (self::cleanKey($target) ?: 'default');
    return $this->dir() . '/' . $target . '.json';
  }

  /**
   * Reads a JSON file ([] when missing or unreadable).
   */
  protected function read(string $file): array {
    if (!is_file($file)) {
      return [];
    }
    $data = json_decode((string) @file_get_contents($file), TRUE);
    return is_array($data) ? $data : [];
  }

  /**
   * Writes a JSON file whole (temporary file, then rename).
   */
  protected function write(string $file, array $data): void {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $real = $this->fileSystem->realpath($file) ?: $file;
    $tmp = $real . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $json, LOCK_EX) === FALSE || !@rename($tmp, $real)) {
      @unlink($tmp);
      throw new \RuntimeException('Could not save ' . basename($file) . ' in the shared files folder.');
    }
    @chmod($real, 0664);
  }

}
