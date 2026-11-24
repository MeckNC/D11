<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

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
class FormattedText {

  /**
   * Formats already reported during this request.
   *
   * @var array<string, bool>
   */
  protected static array $logged = [];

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
   * The preferred format when it exists, is enabled and the user may use it.
   *
   * @param mixed $format
   *   The preferred format ID (for details and late text: full_html).
   *
   * @return string|null
   *   The format ID, or NULL so Drupal selects the user's first allowed one.
   */
  public static function preferredFormat(mixed $format): ?string {
    $id = static::usable($format);
    if ($id === NULL) {
      return NULL;
    }
    $entity = \Drupal::entityTypeManager()->getStorage('filter_format')->load($id);
    return $entity instanceof FilterFormatInterface && $entity->access('use') ? $id : NULL;
  }

  /**
   * The first format the current user may use (what text_format selects).
   */
  public static function firstAllowed(): ?string {
    // Drupal 11.4+ has the filter format repository; ^10.3 has the function.
    $formats = \Drupal::hasService('Drupal\filter\FilterFormatRepositoryInterface')
      ? \Drupal::service('Drupal\filter\FilterFormatRepositoryInterface')->getFormatsForAccount(\Drupal::currentUser())
      : filter_formats(\Drupal::currentUser());
    $first = array_key_first($formats);
    return $first === NULL ? NULL : (string) $first;
  }

  /**
   * TRUE when a format is the site's plain text fallback format (or none).
   */
  public static function isFallback(?string $format): bool {
    if ($format === NULL) {
      return TRUE;
    }
    $fallback = \Drupal::hasService('Drupal\filter\FilterFormatRepositoryInterface')
      ? \Drupal::service('Drupal\filter\FilterFormatRepositoryInterface')->getFallbackFormatId()
      : filter_fallback_format();
    return $format === $fallback;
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
      \Drupal::logger(static::channel())->error('Could not filter @context: @message', [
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
   * Logger channel: the module of the calling class.
   *
   * A component's FormattedText subclass logs under its own module name.
   */
  protected static function channel(): string {
    return explode('\\', static::class)[1] ?? 'meck_component_base';
  }

  /**
   * Escaped plain text with paragraphs, for when no format can be used.
   */
  protected static function escaped(string $plain): MarkupInterface {
    $paragraphs = array_filter(array_map('trim', preg_split("/\n{2,}/", $plain) ?: []), static fn(string $p): bool => $p !== '');
    $html = implode('', array_map(static fn(string $p): string => '<p>' . nl2br(Html::escape($p)) . '</p>', $paragraphs));
    return Markup::create($html);
  }

  /**
   * Logs a missing or disabled format, once a day per format.
   */
  protected static function logMissing(string $format, string $context): void {
    if (isset(static::$logged[$format])) {
      return;
    }
    static::$logged[$format] = TRUE;
    try {
      $store = \Drupal::keyValueExpirable(static::channel() . '.missing_format');
      if ($store->get($format)) {
        return;
      }
      $store->setWithExpire($format, TRUE, 86400);
    }
    catch (\Throwable) {
      // Still log when the key/value store is not available.
    }
    \Drupal::logger(static::channel())->warning('Text format %format does not exist or is disabled, so @context is shown as plain text. Edit the block and choose an available text format.', [
      '%format' => $format,
      '@context' => $context !== '' ? $context : 'formatted text',
    ]);
  }

}
