<?php

declare(strict_types=1);

namespace Drupal\park_rec_athletics;

use Drupal\Core\Database\Connection;

/**
 * Per-person scorekeeper limits shared by tournaments and leagues.
 *
 * A person can score a record (tournament, league) when their row says "all",
 * or when the record's sport term is in their sports AND its age-group term is
 * in their age groups. No row, or no boxes checked, means nothing. Each
 * program module adds its own permission check on top
 * (for example "manage tournament scores").
 */
class ScorekeeperAccess {

  public const TABLE = 'parks_rec_scorekeeper_access';

  /**
   * Role that scores games, within each person's limits.
   *
   * 1.4.0 (Mike, Dec. 8, 2026): the existing Content Contributor role; the
   * separate Parks & Rec scorekeeper role was removed.
   */
  public const ROLE = 'content_contributor';

  /**
   * Static cache of limits by user ID.
   *
   * @var array<int, array>
   */
  protected array $cache = [];

  public function __construct(protected Connection $database) {}

  /**
   * Limits for a user.
   *
   * @return array
   *   all (bool), sports (int[] term IDs), age_groups (int[] term IDs),
   *   changed (int), changed_by (int), exists (bool).
   */
  public function limits(int $uid): array {
    if (isset($this->cache[$uid])) {
      return $this->cache[$uid];
    }
    $row = $this->database->select(self::TABLE, 'a')->fields('a')->condition('uid', $uid)->execute()->fetchAssoc();
    $limits = [
      'exists' => (bool) $row,
      'all' => $row ? (bool) $row['all_access'] : FALSE,
      'sports' => $row ? self::decode((string) $row['sports']) : [],
      'age_groups' => $row ? self::decode((string) $row['age_groups']) : [],
      'changed' => $row ? (int) $row['changed'] : 0,
      'changed_by' => $row ? (int) $row['changed_by'] : 0,
    ];
    return $this->cache[$uid] = $limits;
  }

  /**
   * Decodes a JSON list of term IDs.
   *
   * @return int[]
   *   Term IDs.
   */
  protected static function decode(string $json): array {
    $list = json_decode($json, TRUE);
    return is_array($list) ? array_values(array_unique(array_filter(array_map('intval', $list)))) : [];
  }

  /**
   * Saves limits for a user.
   *
   * @param int $uid
   *   User ID.
   * @param bool $all
   *   Whether the person may score everything.
   * @param int[] $sports
   *   Sport term IDs.
   * @param int[] $ageGroups
   *   Age-group term IDs.
   * @param int $changedBy
   *   User ID of the person making the change.
   * @param int $time
   *   Timestamp.
   */
  public function setLimits(int $uid, bool $all, array $sports, array $ageGroups, int $changedBy, int $time): void {
    $clean = static fn(array $ids) => json_encode(array_values(array_unique(array_filter(array_map('intval', $ids)))));
    $this->database->merge(self::TABLE)
      ->key('uid', $uid)
      ->fields([
        'all_access' => (int) $all,
        'sports' => $clean($sports),
        'age_groups' => $clean($ageGroups),
        'changed' => $time,
        'changed_by' => $changedBy,
      ])
      ->execute();
    unset($this->cache[$uid]);
  }

  /**
   * Removes a user's limits.
   */
  public function deleteLimits(int $uid): void {
    $this->database->delete(self::TABLE)->condition('uid', $uid)->execute();
    unset($this->cache[$uid]);
  }

  /**
   * All access rows, by user ID.
   *
   * @return array<int, array>
   *   Limits keyed by user ID.
   */
  public function allLimits(): array {
    $out = [];
    foreach ($this->database->select(self::TABLE, 'a')->fields('a', ['uid'])->execute()->fetchCol() as $uid) {
      $out[(int) $uid] = $this->limits((int) $uid);
    }
    return $out;
  }

  /**
   * Whether limits allow a sport and age group.
   */
  public static function limitsAllow(array $limits, int $sportTid, int $ageGroupTid): bool {
    if ($limits['all']) {
      return TRUE;
    }
    return in_array($sportTid, $limits['sports'], TRUE) && in_array($ageGroupTid, $limits['age_groups'], TRUE);
  }

  /**
   * Whether a user's limits allow a sport and age group (any program).
   */
  public function allowsScope(int $uid, int $sportTid, int $ageGroupTid): bool {
    return self::limitsAllow($this->limits($uid), $sportTid, $ageGroupTid);
  }

  /**
   * How many people's limits name each term (for delete protection).
   *
   * @return array<int, int>
   *   Count keyed by term ID.
   */
  public function termUsage(array $tids): array {
    $counts = array_fill_keys(array_map('intval', $tids), 0);
    foreach ($this->allLimits() as $l) {
      foreach (array_merge($l['sports'], $l['age_groups']) as $tid) {
        if (isset($counts[$tid])) {
          $counts[$tid]++;
        }
      }
    }
    return $counts;
  }

}
