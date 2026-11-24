<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * A read-only Store built from remote feed payloads (1.6.0).
 *
 * In remote mode the Department budget block hands this to the same Builder
 * the budget site uses, so the block's markup is the same as in local mode.
 * It only knows the department payloads it was given; the years list comes
 * from the newest payload ("years").
 */
final class SnapshotStore extends Store {

  /**
   * Year rows by fiscal year, newest first.
   */
  private array $yearRows = [];

  /**
   * Department payloads by fiscal year.
   */
  private array $payloads = [];

  /**
   * Fiscal years (newest first) that the remote site has for the department.
   */
  private array $advertised = [];

  /**
   * @param array $payloads
   *   Department payloads (schema 1) by fiscal year; the newest one first.
   */
  public function __construct(array $payloads) {
    krsort($payloads);
    $newest = reset($payloads) ?: [];
    foreach ((array) ($newest['years'] ?? []) as $y) {
      $fy = (int) ($y['fy'] ?? 0);
      if ($fy) {
        $this->advertised[] = $fy;
        $this->yearRows[$fy] = ['fy' => $fy, 'stage' => (string) ($y['stage'] ?? ''), 'status' => 'published', 'departments' => [], 'texts' => [], 'published' => NULL];
      }
    }
    foreach ($payloads as $fy => $p) {
      $fy = (int) $fy;
      $this->payloads[$fy] = $p;
      $this->yearRows[$fy] = ['fy' => $fy, 'stage' => (string) ($p['stage'] ?? ''), 'status' => 'published', 'departments' => [(array) $p['record']], 'texts' => [], 'published' => NULL];
      if (!in_array($fy, $this->advertised, TRUE)) {
        $this->advertised[] = $fy;
      }
    }
    rsort($this->advertised);
    krsort($this->yearRows);
  }

  /**
   * Fiscal years that have a loaded payload.
   */
  public function loaded(): array {
    return array_keys($this->payloads);
  }

  /**
   * {@inheritdoc}
   */
  public function years(?string $status = NULL): array {
    return $status === NULL || $status === 'published' ? $this->yearRows : [];
  }

  /**
   * {@inheritdoc}
   */
  public function year(int $fy): ?array {
    return $this->yearRows[$fy] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function newestPublished(): ?int {
    return $this->advertised[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function items(int $fy): array {
    $p = $this->payloads[$fy] ?? NULL;
    return $p ? ['agency:' . $p['department']['slug'] => ['fy' => $fy, 'item' => 'agency:' . $p['department']['slug']]] : [];
  }

  /**
   * {@inheritdoc}
   */
  public function get(int $fy, string $item): ?array {
    $p = $this->payloads[$fy] ?? NULL;
    if (!$p || $item !== 'agency:' . $p['department']['slug']) {
      return NULL;
    }
    return ['fy' => $fy, 'item' => $item, 'data' => ['tables' => (array) $p['tables']], 'example' => (int) !empty($p['example']), 'imported' => 0];
  }

  /**
   * {@inheritdoc}
   */
  public function yearsWith(string $item, bool $published_only = TRUE): array {
    // Only the years whose payload is loaded, so every year the picker
    // offers can be shown (the block loads every year the budget site has
    // for the department; see DepartmentBudgetBlock::remoteBody()).
    $out = [];
    foreach ($this->payloads as $fy => $p) {
      if ($item === 'agency:' . $p['department']['slug']) {
        $out[] = (int) $fy;
      }
    }
    rsort($out);
    return $out;
  }

  /**
   * Fiscal years the budget site has for the department, newest first.
   */
  public function advertised(): array {
    return $this->advertised;
  }

  /**
   * {@inheritdoc}
   */
  public function department(string $slug, ?int $fy = NULL): ?array {
    if ($fy !== NULL) {
      $p = $this->payloads[$fy] ?? NULL;
      return $p && $p['department']['slug'] === $slug ? (array) $p['record'] : NULL;
    }
    foreach ($this->payloads as $p) {
      if ($p['department']['slug'] === $slug) {
        return (array) $p['record'];
      }
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function agencyIndex(bool $retired = FALSE): array {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function retired(): array {
    return [];
  }

}
