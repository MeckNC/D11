<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder;

use Drupal\Component\Render\MarkupInterface;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Render\Markup;
use Drupal\filter\FilterFormatInterface;

/**
 * Renders formatted text with the text format saved alongside it.
 *
 * No text format machine name is ever assumed: sites do not all have
 * basic_html. When the saved format no longer exists or is disabled, the text
 * is shown as plain text through the site's fallback format and a warning is
 * logged (once a day per format) instead of core's processed_text element
 * rendering nothing. A failure in one text never blanks the whole component.
 */
final class FormattedText {

  /**
   * Formats already reported during this request.
   *
   * @var array<string, bool>
   */
  private static array $logged = [];

  /**
   * Cleans a format ID read from settings.
   *
   * @return string|null
   *   A machine name, or NULL (no format chosen yet).
   */
  public static function clean(mixed $format): ?string {
    return is_string($format) && preg_match('/^[a-z0-9_]{1,255}$/', $format) ? $format : NULL;
  }

  /**
   * Returns the format ID when it exists and is enabled, otherwise NULL.
   */
  public static function usable(mixed $format): ?string {
    $format = static::clean($format);
    if ($format === NULL) {
      return NULL;
    }
    try {
      $entity = \Drupal::entityTypeManager()->getStorage('filter_format')->load($format);
    }
    catch (\Throwable) {
      return NULL;
    }
    return $entity instanceof FilterFormatInterface && $entity->status() ? $format : NULL;
  }

  /**
   * The #format for a text_format form element.
   *
   * @return string|null
   *   The saved format when it is still available. NULL otherwise, so Drupal
   *   selects the editor's first allowed format.
   */
  public static function formFormat(mixed $format): ?string {
    return static::usable($format);
  }

  /**
   * Builds a render array for formatted text.
   *
   * @param string $text
   *   The HTML source as entered.
   * @param mixed $format
   *   The format ID saved with the text.
   * @param string $context
   *   What the text is, for the log message (for example "the summary").
   */
  public static function build(string $text, mixed $format, string $context = ''): array {
    $id = static::usable($format);
    if ($id !== NULL) {
      return ['#type' => 'processed_text', '#text' => $text, '#format' => $id];
    }
    if (static::clean($format) !== NULL) {
      static::logMissing((string) $format, $context);
    }
    // Re-render when a format is added, changed or the fallback changes.
    $cache = ['tags' => ['config:filter_format_list', 'config:filter.settings']];
    $plain = static::toPlainText($text);
    $fallback = static::usable(\Drupal::config('filter.settings')->get('fallback_format'));
    if ($fallback !== NULL) {
      return ['#type' => 'processed_text', '#text' => $plain, '#format' => $fallback, '#cache' => $cache];
    }
    return ['#markup' => static::escaped($plain), '#cache' => $cache];
  }

  /**
   * Renders formatted text to markup, keeping its cache metadata.
   */
  public static function render(string $text, mixed $format, CacheableMetadata $cacheability, string $context = ''): string {
    $element = static::build($text, $format, $context);
    try {
      $markup = (string) \Drupal::service('renderer')->renderInIsolation($element);
    }
    catch (\Throwable $e) {
      \Drupal::logger('responsive_table_builder')->error('Could not filter @context: @message', [
        '@context' => $context !== '' ? $context : 'formatted text',
        '@message' => $e->getMessage(),
      ]);
      $element = ['#markup' => static::escaped(static::toPlainText($text))];
      $markup = (string) $element['#markup'];
    }
    $cacheability->addCacheableDependency(CacheableMetadata::createFromRenderArray($element));
    return $markup;
  }

  /**
   * Converts HTML source to readable plain text (block tags become breaks).
   */
  public static function toPlainText(string $html): string {
    $text = preg_replace('#<br\s*/?>#i', "\n", $html) ?? $html;
    $text = preg_replace('#<li[^>]*>#i', "\n- ", $text) ?? $text;
    $text = preg_replace('#</(p|div|h[1-6]|ul|ol|table|tr|blockquote|pre|section|figure|dl)>#i', "\n\n", $text) ?? $text;
    $text = Html::decodeEntities(strip_tags($text));
    $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
    $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
    return trim($text);
  }

  /**
   * Escaped plain text with paragraphs, for when no format can be used.
   */
  private static function escaped(string $plain): MarkupInterface {
    $paragraphs = array_filter(array_map('trim', preg_split("/\n{2,}/", $plain) ?: []), static fn(string $p): bool => $p !== '');
    $html = implode('', array_map(static fn(string $p): string => '<p>' . nl2br(Html::escape($p)) . '</p>', $paragraphs));
    return Markup::create($html);
  }

  /**
   * Logs a missing or disabled format, once a day per format.
   */
  private static function logMissing(string $format, string $context): void {
    if (isset(self::$logged[$format])) {
      return;
    }
    self::$logged[$format] = TRUE;
    try {
      $store = \Drupal::keyValueExpirable('responsive_table_builder.missing_format');
      if ($store->get($format)) {
        return;
      }
      $store->setWithExpire($format, TRUE, 86400);
    }
    catch (\Throwable) {
      // Still log when the key/value store is not available.
    }
    \Drupal::logger('responsive_table_builder')->warning('Text format %format does not exist or is disabled, so @context is shown as plain text. Edit the block and choose an available text format.', [
      '%format' => $format,
      '@context' => $context !== '' ? $context : 'formatted text',
    ]);
  }

}
