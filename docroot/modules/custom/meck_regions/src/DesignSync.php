<?php

declare(strict_types=1);

namespace Drupal\meck_regions;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;

/**
 * Copies the parent site's Meck design settings onto a department site.
 *
 * 1.0.11: one source for Meck Colors (groups, colors and gradients) and Meck
 * Typography. The parent site (Meck regions) publishes them at
 * /meck-regions/settings/{colors,typography}; each department site applies
 * them on cron through the modules' own import (validate, then write only
 * what changed). Items the parent no longer has are removed, so every site
 * matches the parent exactly. A failed or invalid read changes nothing.
 *
 * Config Ignore keeps meck_colors.* and meck_typography.* out of `drush cim`
 * (config/default/config_ignore.settings.yml), so a deploy never overwrites
 * these settings on any site: they live on the parent and follow it.
 */
final class DesignSync {

  /**
   * Feeds this class applies, with the exchange service of each.
   */
  public const FEEDS = [
    'colors' => 'meck_colors.exchange',
    'typography' => 'meck_typography.exchange',
  ];

  /**
   * Allowed characters in a gradient's CSS (it is written into a stylesheet).
   */
  private const GRADIENT_CSS = '/^[a-zA-Z0-9#%(),. \-]{1,2000}$/';

  public function __construct(
    private readonly CountySource $source,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly StateInterface $state,
    private readonly LoggerChannelFactoryInterface $loggers,
  ) {}

  /**
   * Applies every feed. Returns feed => 'applied' | 'same' | 'skipped' | error.
   *
   * @return array<string, string>
   *   What happened per feed.
   */
  public function syncAll(): array {
    $out = [];
    if ($this->source->role() === 'county') {
      return ['all' => 'skipped: this is the parent site'];
    }
    foreach (self::FEEDS as $name => $service) {
      $out[$name] = $this->sync($name, $service);
    }
    return $out;
  }

  /**
   * Fetches one feed from the parent and applies it.
   */
  public function sync(string $name, string $service): string {
    $module = 'meck_' . $name;
    if (!$this->moduleHandler->moduleExists($module) || !\Drupal::hasService($service)) {
      return 'skipped';
    }
    $data = $this->source->fetch("/meck-regions/settings/$name");
    if (!is_array($data) || $data === []) {
      return 'skipped: the parent did not answer';
    }
    $gradients = NULL;
    if ($name === 'colors' && array_key_exists('gradients', $data)) {
      $gradients = $data['gradients'];
      unset($data['gradients']);
    }
    $hash = hash('sha256', serialize([$this->source->baseUrl(), $data, $gradients]));
    $key = 'meck_regions.design_hash.' . $name;
    if ($this->state->get($key) === $hash) {
      return 'same';
    }
    try {
      $exchange = \Drupal::service($service);
      $exchange->apply($data, TRUE);
      if ($gradients !== NULL) {
        $this->applyGradients($gradients);
      }
    }
    catch (\InvalidArgumentException $e) {
      $this->loggers->get('meck_regions')->warning('Meck @name from the parent site was not applied: @error', [
        '@name' => $name,
        '@error' => $e->getMessage(),
      ]);
      return 'error: ' . $e->getMessage();
    }
    $this->state->set($key, $hash);
    \Drupal::service('cache_tags.invalidator')->invalidateTags(['library_info', 'config:' . $module . '.settings']);
    return 'applied';
  }

  /**
   * The parent's gradients, as published in the colors feed.
   *
   * @return array<int, array<string, mixed>>
   *   One row per gradient.
   */
  public function exportGradients(): array {
    if (!$this->entityTypeManager->hasDefinition('meck_gradient')) {
      return [];
    }
    $rows = [];
    foreach ($this->entityTypeManager->getStorage('meck_gradient')->loadMultiple() as $gradient) {
      $rows[] = [
        'id' => (string) $gradient->id(),
        'label' => (string) $gradient->label(),
        'css' => (string) $gradient->get('css'),
        'weight' => (int) $gradient->get('weight'),
        'hidden' => (bool) $gradient->get('hidden'),
        'note' => (string) $gradient->get('note'),
      ];
    }
    return $rows;
  }

  /**
   * Makes this site's gradients match the parent's list exactly.
   *
   * @throws \InvalidArgumentException
   *   When a row is not valid; nothing is written then.
   */
  public function applyGradients(mixed $rows): void {
    if (!$this->entityTypeManager->hasDefinition('meck_gradient')) {
      return;
    }
    if (!is_array($rows) || !array_is_list($rows) || count($rows) > 100) {
      throw new \InvalidArgumentException('"gradients" must be a list of at most 100 items.');
    }
    $clean = [];
    foreach ($rows as $i => $row) {
      $id = is_array($row) ? ($row['id'] ?? NULL) : NULL;
      $css = is_array($row) ? ($row['css'] ?? NULL) : NULL;
      if (!is_string($id) || !preg_match('/^[a-z0-9_]{1,64}$/', $id) || !is_string($css) || !preg_match(self::GRADIENT_CSS, $css)) {
        throw new \InvalidArgumentException(sprintf('gradients[%d] is not valid.', $i));
      }
      $clean[$id] = [
        'label' => mb_substr((string) ($row['label'] ?? $id), 0, 128),
        'css' => $css,
        'weight' => (int) ($row['weight'] ?? 0),
        'hidden' => (bool) ($row['hidden'] ?? FALSE),
        'note' => mb_substr((string) ($row['note'] ?? ''), 0, 1000),
      ];
    }
    $storage = $this->entityTypeManager->getStorage('meck_gradient');
    $existing = $storage->loadMultiple();
    foreach ($clean as $id => $values) {
      $entity = $existing[$id] ?? $storage->create(['id' => $id]);
      $changed = $entity->isNew();
      foreach ($values as $field => $value) {
        if ($entity->get($field) !== $value) {
          $entity->set($field, $value);
          $changed = TRUE;
        }
      }
      if ($changed) {
        $entity->save();
      }
    }
    foreach (array_diff_key($existing, $clean) as $entity) {
      $entity->delete();
    }
  }

}
