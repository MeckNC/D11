<?php

declare(strict_types=1);

namespace Drupal\meck_ordinance;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * "In plain words" points and the editor-only reading grade note.
 *
 * The grade uses the same Flesch-Kincaid approach as the plain_language
 * module (copied, no dependency). The note is a lazy builder, so the page
 * stays cacheable for visitors and only editors who can edit the ordinance
 * see it.
 */
final class OrdinancePlainWords implements TrustedCallbackInterface {

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks(): array {
    return ['gradeNote'];
  }

  /**
   * Plain points, one per line; leading bullet characters are dropped.
   *
   * @return string[]
   */
  public static function points(string $value): array {
    $out = [];
    foreach (preg_split('/\R/u', strip_tags($value)) ?: [] as $line) {
      $line = trim((string) preg_replace('/^\s*(?:[-*•–]|\d+[.)])\s+/u', '', $line));
      if ($line !== '') {
        $out[] = $line;
      }
    }
    return $out;
  }

  /**
   * Approximate Flesch-Kincaid grade of plain text points, or NULL if short.
   */
  public static function readingGrade(array $points): ?float {
    $text = implode(' ', array_map(static fn ($p) => preg_match('/[.!?]$/', $p) ? $p : $p . '.', $points));
    preg_match_all("/[A-Za-z][A-Za-z']*/", $text, $m);
    $words = $m[0];
    if (count($words) < 12) {
      return NULL;
    }
    $sentences = max(1, preg_match_all('/[.!?]+(\s|$)/', $text));
    $syllables = 0;
    foreach ($words as $w) {
      $w = strtolower($w);
      $w = preg_replace('/(?:[^laeiouy]es|ed|[^laeiouy]e)$/', '', $w);
      $w = preg_replace('/^y/', '', $w);
      $syllables += max(1, preg_match_all('/[aeiouy]{1,2}/', $w));
    }
    $grade = 0.39 * (count($words) / $sentences) + 11.8 * ($syllables / count($words)) - 15.59;
    return round(max(0, $grade), 1);
  }

  /**
   * Lazy builder: the reading grade note for people who can edit the node.
   */
  public static function gradeNote(int|string $nid): array {
    $build = [];
    $cache = new CacheableMetadata();
    $node = \Drupal::entityTypeManager()->getStorage('node')->load($nid);
    if ($node && $node->hasField('field_ord_plain')) {
      $cache->addCacheableDependency($node);
      $access = $node->access('update', NULL, TRUE);
      $cache->addCacheableDependency($access);
      $grade = $access->isAllowed() ? self::readingGrade(self::points((string) $node->get('field_ord_plain')->value)) : NULL;
      if ($grade !== NULL) {
        $g = $grade > 16 ? '16+' : (string) $grade;
        $msg = ($g === '16+' || $grade > 8)
          ? new TranslatableMarkup('Editor note: this summary reads at about grade @g. Aim for grade 8 or lower: shorter sentences and everyday words. Visitors do not see this note.', ['@g' => $g])
          : new TranslatableMarkup('Editor note: this summary reads at about grade @g. Good. Visitors do not see this note.', ['@g' => $g]);
        $build = [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#attributes' => ['class' => ['meck-ord__plain-grade']],
          '#value' => $msg,
        ];
      }
    }
    $cache->applyTo($build);
    return $build;
  }

}
