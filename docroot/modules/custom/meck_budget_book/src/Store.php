<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;

/**
 * Budget years and imported data sets, in the module's own tables.
 */
class Store {

  public const TAG = 'meck_budget_book';

  private array $memo = [];

  public function __construct(private readonly Connection $db) {}

  /**
   * All years, newest fiscal year first (never by upload date).
   */
  public function years(?string $status = NULL): array {
    $q = $this->db->select('meck_budget_year', 'y')->fields('y');
    if ($status) {
      $q->condition('status', $status);
    }
    $out = [];
    foreach ($q->orderBy('fy', 'DESC')->execute()->fetchAllAssoc('fy', \PDO::FETCH_ASSOC) as $fy => $r) {
      $out[(int) $fy] = $this->decodeYear($r);
    }
    krsort($out);
    return $out;
  }

  /**
   * One year, or NULL.
   */
  public function year(int $fy): ?array {
    $r = $this->db->select('meck_budget_year', 'y')->fields('y')->condition('fy', $fy)->execute()->fetchAssoc();
    return $r ? $this->decodeYear($r) : NULL;
  }

  /**
   * Decodes the JSON columns of a year row.
   */
  private function decodeYear(array $r): array {
    $r['fy'] = (int) $r['fy'];
    $r['departments'] = json_decode($r['departments'] ?: '[]', TRUE);
    $r['texts'] = json_decode($r['texts'] ?: '{}', TRUE);
    return $r;
  }

  /**
   * Newest published fiscal year, or NULL.
   */
  public function newestPublished(): ?int {
    $fy = $this->db->query("SELECT MAX(fy) FROM {meck_budget_year} WHERE status = 'published'")->fetchField();
    return $fy ? (int) $fy : NULL;
  }

  /**
   * Inserts or updates a year.
   */
  public function saveYear(array $y): void {
    $now = \Drupal::time()->getRequestTime();
    $fields = [
      'stage' => $y['stage'] ?? 'Adopted',
      'status' => $y['status'] ?? 'draft',
      'departments' => json_encode(array_values($y['departments'] ?? [])),
      'texts' => json_encode($y['texts'] ?? new \stdClass()),
      'source_fy' => $y['source_fy'] ?? NULL,
      'changed' => $now,
      'published' => $y['published'] ?? NULL,
    ];
    $this->db->merge('meck_budget_year')->key('fy', $y['fy'])
      ->insertFields(['fy' => $y['fy'], 'created' => $now] + $fields)
      ->updateFields($fields)->execute();
    Cache::invalidateTags([self::TAG]);
  }

  /**
   * Deletes a year and all its data.
   */
  public function deleteYear(int $fy): void {
    $this->db->delete('meck_budget_data')->condition('fy', $fy)->execute();
    $this->db->delete('meck_budget_year')->condition('fy', $fy)->execute();
    Cache::invalidateTags([self::TAG]);
  }

  /**
   * Data set info for a year: item => row without the data blob.
   */
  public function items(int $fy): array {
    return $this->db->select('meck_budget_data', 'd')
      ->fields('d', ['fy', 'item', 'filename', 'imported', 'uid', 'example', 'warnings'])
      ->condition('fy', $fy)->execute()->fetchAllAssoc('item', \PDO::FETCH_ASSOC);
  }

  /**
   * One data set: ['data' => ..., 'imported' => ..., ...] or NULL.
   */
  public function get(int $fy, string $item): ?array {
    $memo = &$this->memo;
    $k = "$fy|$item";
    if (!array_key_exists($k, $memo)) {
      $r = $this->db->select('meck_budget_data', 'd')->fields('d')
        ->condition('fy', $fy)->condition('item', $item)->execute()->fetchAssoc();
      if ($r) {
        $r['data'] = json_decode($r['data'], TRUE);
      }
      $memo[$k] = $r ?: NULL;
    }
    return $memo[$k];
  }

  /**
   * Fiscal years (newest first) that have data for an item.
   */
  public function yearsWith(string $item, bool $published_only = TRUE): array {
    $q = $this->db->select('meck_budget_data', 'd');
    $q->join('meck_budget_year', 'y', 'y.fy = d.fy');
    $q->fields('d', ['fy'])->condition('d.item', $item);
    if ($published_only) {
      $q->condition('y.status', 'published');
    }
    $fys = array_map('intval', $q->execute()->fetchCol());
    rsort($fys);
    return $fys;
  }

  /**
   * Saves an imported data set (replaces any earlier one).
   */
  public function put(int $fy, string $item, array $data, string $filename, int $uid): void {
    $example = str_contains(strtoupper((string) ($data['settings']['Prepared by'] ?? '')), 'EXAMPLE') || str_contains(strtoupper($filename), 'EXAMPLE');
    $this->db->merge('meck_budget_data')->keys(['fy' => $fy, 'item' => $item])->fields([
      'data' => json_encode($data),
      'filename' => mb_substr($filename, 0, 255),
      'imported' => \Drupal::time()->getRequestTime(),
      'uid' => $uid,
      'example' => (int) $example,
      'warnings' => count($data['warnings'] ?? []),
    ])->execute();
    $this->memo = [];
    $this->db->update('meck_budget_year')->fields(['changed' => \Drupal::time()->getRequestTime()])->condition('fy', $fy)->execute();
    // Agency workbooks may say which focus area the agency belongs to
    // (optional Settings row "Focus area", added in 1.1.0). It is stored on
    // the year's department record; a Manage agencies override still wins.
    if (str_starts_with($item, 'agency:') && ($focus = Spec::focusValue($data['settings']['Focus area'] ?? NULL)) !== '') {
      $this->setFocus($fy, substr($item, 7), $focus);
    }
    Cache::invalidateTags([self::TAG]);
  }

  /**
   * Sets a department's focus area for one year.
   *
   * @param string|null $focus
   *   The workbook (automatic) value, or NULL to leave it.
   * @param string|null $override
   *   The Manage agencies override ('' clears it), or NULL to leave it.
   */
  public function setFocus(int $fy, string $slug, ?string $focus, ?string $override = NULL): bool {
    $y = $this->year($fy);
    if (!$y) {
      return FALSE;
    }
    $hit = FALSE;
    foreach ($y['departments'] as &$d) {
      if ($d['slug'] === $slug) {
        if ($focus !== NULL) {
          $d['focus'] = Spec::focusValue($focus);
        }
        if ($override !== NULL) {
          $d['focus_override'] = Spec::focusValue($override);
        }
        $hit = TRUE;
      }
    }
    unset($d);
    if ($hit) {
      $this->db->update('meck_budget_year')->fields(['departments' => json_encode(array_values($y['departments']))])->condition('fy', $fy)->execute();
      Cache::invalidateTags([self::TAG]);
    }
    return $hit;
  }

  /**
   * Removes one data set.
   */
  public function remove(int $fy, string $item): void {
    $this->db->delete('meck_budget_data')->condition('fy', $fy)->condition('item', $item)->execute();
    Cache::invalidateTags([self::TAG]);
  }

  /**
   * Every item a year expects: chapter workbooks, then departments.
   */
  public function expected(array $year): array {
    $out = [];
    foreach (Spec::chapters() as $k) {
      $out[$k] = ['item' => $k, 'name' => Spec::NAMES[$k], 'wb' => $k];
    }
    foreach ($year['departments'] as $d) {
      $out['agency:' . $d['slug']] = ['item' => 'agency:' . $d['slug'], 'name' => $d['name'], 'wb' => 'agency', 'kind' => $d['kind'] ?? 'agency'];
    }
    return $out;
  }

  /**
   * Every agency in every year, keyed by slug (1.3.0, for AgencyMatcher).
   *
   * @return array
   *   slug => ['slug', 'name' (newest year's name), 'kind', 'names' (every
   *   name and recorded alias, newest first), 'years' (fiscal years, newest
   *   first), 'record' (the newest department record)].
   */
  public function agencyIndex(bool $retired = FALSE): array {
    $out = [];
    foreach ($this->years() as $fy => $y) {
      foreach ($y['departments'] as $d) {
        $slug = (string) $d['slug'];
        if (!isset($out[$slug])) {
          $out[$slug] = ['slug' => $slug, 'name' => $d['name'], 'kind' => $d['kind'] ?? 'agency', 'names' => [], 'years' => [], 'record' => $d];
        }
        $out[$slug]['years'][] = (int) $fy;
        foreach (array_merge([$d['name']], (array) ($d['aliases'] ?? [])) as $n) {
          if (!in_array($n, $out[$slug]['names'], TRUE)) {
            $out[$slug]['names'][] = $n;
          }
        }
      }
    }
    // 1.4.0: agencies removed from the only year that listed them are kept
    // (slug, name, aliases) so adding them back links up again.
    if ($retired) {
      foreach ($this->retired() as $slug => $d) {
        $slug = (string) $slug;
        $out[$slug] ??= ['slug' => $slug, 'name' => $d['name'], 'kind' => $d['kind'] ?? 'agency', 'names' => [], 'years' => [], 'record' => $d, 'retired' => TRUE];
        foreach (array_merge([$d['name']], (array) ($d['aliases'] ?? [])) as $n) {
          if (!in_array($n, $out[$slug]['names'], TRUE)) {
            $out[$slug]['names'][] = $n;
          }
        }
      }
    }
    return $out;
  }

  /**
   * State key for removed agency records (1.4.0, no table change).
   */
  public const RETIRED = 'meck_budget_book.retired_agencies';

  /**
   * Removed agency records: slug => department record.
   */
  public function retired(): array {
    return (array) \Drupal::state()->get(self::RETIRED, []);
  }

  /**
   * Sorts a department list: alphabetical, Non-Departmental last.
   */
  public static function sortDepartments(array $deps): array {
    $deps = array_values($deps);
    usort($deps, function ($a, $b) {
      $na = ($a['kind'] ?? '') === 'nondept';
      $nb = ($b['kind'] ?? '') === 'nondept';
      return $na === $nb ? strcasecmp((string) $a['name'], (string) $b['name']) : ($na ? 1 : -1);
    });
    return $deps;
  }

  /**
   * Writes one year's department list (sorted) and clears caches.
   */
  private function writeDepartments(int $fy, array $deps): void {
    $this->db->update('meck_budget_year')->fields([
      'departments' => json_encode(self::sortDepartments($deps)),
      'changed' => \Drupal::time()->getRequestTime(),
    ])->condition('fy', $fy)->execute();
    $this->memo = [];
    Cache::invalidateTags([self::TAG]);
  }

  /**
   * Aliases for a record: every name in $names except its current name,
   * one per exact key, in order.
   */
  public static function aliasesFor(string $current, array $names): array {
    $out = [];
    $keys = [AgencyMatcher::key($current)];
    foreach ($names as $n) {
      $n = trim((string) $n);
      $k = AgencyMatcher::key($n);
      if ($n !== '' && !in_array($k, $keys, TRUE)) {
        $out[] = $n;
        $keys[] = $k;
      }
    }
    return $out;
  }

  /**
   * Adds a department to one year (1.4.0). Replaces nothing: returns FALSE
   * when the slug is already on that year's list.
   */
  public function addDepartment(int $fy, array $d): bool {
    $y = $this->year($fy);
    if (!$y || in_array($d['slug'], array_column($y['departments'], 'slug'), TRUE)) {
      return FALSE;
    }
    if (empty($d['aliases'])) {
      unset($d['aliases']);
    }
    $y['departments'][] = $d;
    $this->writeDepartments($fy, $y['departments']);
    $r = $this->retired();
    if (isset($r[$d['slug']])) {
      unset($r[$d['slug']]);
      \Drupal::state()->set(self::RETIRED, $r);
    }
    return TRUE;
  }

  /**
   * Renames a department in one year (1.4.0). The slug never changes; the
   * old name is saved in that year's "aliases". With $earlier, years before
   * $fy that list the agency show the new name too (their own printed name
   * is saved as an alias there).
   *
   * @return int[]
   *   Fiscal years whose record changed.
   */
  public function renameDepartment(int $fy, string $slug, string $name, bool $earlier = FALSE): array {
    $name = trim($name);
    $changed = [];
    foreach ($this->years() as $k => $y) {
      if ($k !== $fy && !($earlier && $k < $fy)) {
        continue;
      }
      $hit = FALSE;
      foreach ($y['departments'] as &$d) {
        if ($d['slug'] === $slug && $d['name'] !== $name) {
          $d['aliases'] = self::aliasesFor($name, array_merge((array) ($d['aliases'] ?? []), [$d['name']]));
          $d['name'] = $name;
          if (!$d['aliases']) {
            unset($d['aliases']);
          }
          $hit = TRUE;
        }
      }
      unset($d);
      if ($hit) {
        $this->writeDepartments($k, $y['departments']);
        $changed[] = $k;
      }
    }
    return $changed;
  }

  /**
   * Removes a department from one year (1.4.0): deletes only that year's
   * agency:SLUG data set and its row on that year's list. Other years are
   * not touched. The record (slug, name, aliases) is kept in state so the
   * name still matches when it is added back.
   */
  public function removeDepartment(int $fy, string $slug): ?array {
    $y = $this->year($fy);
    if (!$y) {
      return NULL;
    }
    $gone = NULL;
    $keep = [];
    foreach ($y['departments'] as $d) {
      if ($d['slug'] === $slug && ($d['kind'] ?? '') !== 'nondept') {
        $gone = $d;
      }
      else {
        $keep[] = $d;
      }
    }
    if (!$gone) {
      return NULL;
    }
    $this->remove($fy, 'agency:' . $slug);
    $this->writeDepartments($fy, $keep);
    $r = $this->retired();
    $prev = $r[$slug] ?? NULL;
    if ($prev) {
      $gone['aliases'] = self::aliasesFor($gone['name'], array_merge((array) ($gone['aliases'] ?? []), [$prev['name']], (array) ($prev['aliases'] ?? [])));
    }
    $r[$slug] = $gone;
    \Drupal::state()->set(self::RETIRED, $r);
    return $gone;
  }

  /**
   * Records another name for an agency in one year (1.3.0).
   *
   * Aliases live on the year's department record ("aliases" in the JSON
   * list), so no table changes. Later imports match them exactly.
   */
  public function addAlias(int $fy, string $slug, string $alias): bool {
    $y = $this->year($fy);
    $alias = trim($alias);
    if (!$y || $alias === '') {
      return FALSE;
    }
    $hit = FALSE;
    foreach ($y['departments'] as &$d) {
      if ($d['slug'] === $slug) {
        $hit = TRUE;
        $have = array_map([AgencyMatcher::class, 'key'], array_merge([$d['name']], (array) ($d['aliases'] ?? [])));
        if (!in_array(AgencyMatcher::key($alias), $have, TRUE)) {
          $d['aliases'] = array_values(array_merge((array) ($d['aliases'] ?? []), [$alias]));
        }
      }
    }
    unset($d);
    if ($hit) {
      $this->db->update('meck_budget_year')->fields(['departments' => json_encode(array_values($y['departments']))])->condition('fy', $fy)->execute();
      Cache::invalidateTags([self::TAG]);
    }
    return $hit;
  }

  /**
   * Department record by slug.
   *
   * With $fy, that year's record (so each year shows the name printed in
   * its own book after a rename, 1.4.0). Otherwise the newest published
   * year that lists it, then the newest draft.
   */
  public function department(string $slug, ?int $fy = NULL): ?array {
    $draft = NULL;
    foreach ($this->years() as $k => $y) {
      foreach ($y['departments'] as $d) {
        if ($d['slug'] === $slug) {
          if ($fy !== NULL && (int) $k === $fy) {
            return $d;
          }
          if ($fy === NULL && $y['status'] === 'published') {
            return $d;
          }
          $draft ??= $d;
        }
      }
    }
    return $draft;
  }

}
