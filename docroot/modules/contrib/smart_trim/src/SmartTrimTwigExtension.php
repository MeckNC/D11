<?php

namespace Drupal\smart_trim;

use Drupal\Component\Render\MarkupInterface;
use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\Xss;
use Twig\Extension\AbstractExtension;
use Twig\Markup as TwigMarkup;
use Twig\TwigFilter;

/**
 * Twig extension.
 */
class SmartTrimTwigExtension extends AbstractExtension {

  /**
   * The truncate HTML service.
   *
   * @var \Drupal\smart_trim\TruncateHTML
   */
  protected TruncateHTML $truncateHtml;

  /**
   * Constructs \Drupal\Core\Template\TwigExtension.
   *
   * @param \Drupal\smart_trim\TruncateHTML $truncate_html
   *   The truncate HTML service.
   */
  public function __construct(TruncateHTML $truncate_html) {
    $this->truncateHtml = $truncate_html;
  }

  /**
   * {@inheritdoc}
   */
  public function getFilters() {
    return [
      new TwigFilter('smart_trim_chars', $this->smartTrimChars(...), ['is_safe' => ['html']]),
      new TwigFilter('smart_trim_words', $this->smartTrimWords(...), ['is_safe' => ['html']]),
    ];
  }

  /**
   * Applies a smart trim to the specified number of characters.
   *
   * @param \Stringable|string|null $value
   *   The string to trim.
   * @param int $length
   *   The number of characters to trim to.
   * @param string $suffix
   *   Character to append to the end of trimmed content.
   * @param bool $strip_html
   *   If true, strip HTML before trimming.
   *
   * @return string
   *   The trimmed content.
   */
  public function smartTrimChars(\Stringable|string|null $value, int $length, string $suffix = '', bool $strip_html = TRUE) {
    return $this->truncateHtml->truncateChars(
      $this->smartTrimFilterOrEscape($value, $strip_html),
      $length,
      $suffix,
    );
  }

  /**
   * Applies a smart trim to the specified number of words.
   *
   * @param \Stringable|string|null $value
   *   The string to trim.
   * @param int $length
   *   The number of characters to trim to.
   * @param string $suffix
   *   Character to append to the end of trimmed content.
   * @param bool $strip_html
   *   If true, strip HTML before trimming.
   *
   * @return string
   *   The trimmed content.
   */
  public function smartTrimWords(\Stringable|string|null $value, int $length, string $suffix = '', bool $strip_html = TRUE) {
    return $this->truncateHtml->truncateWords(
      $this->smartTrimFilterOrEscape($value, $strip_html),
      $length,
      $suffix,
    );
  }

  /**
   * Filter or escape string to be trimmed.
   *
   * @param \Stringable|string|null $value
   *   The string to trim.
   * @param bool $strip_html
   *   If true, strip HTML before trimming.
   *
   * @return string
   *   The stripped/escaped content.
   */
  protected function smartTrimFilterOrEscape(\Stringable|string|null $value, bool $strip_html): string {
    if ($strip_html) {
      return trim(Xss::filter($value));
    }
    if ($value instanceof MarkupInterface || $value instanceof TwigMarkup) {
      // Trusted markup, such as |render or {% set %}.
      return (string) $value;
    }
    // Plain string, handle as Twig autoescape would.
    return Html::escape((string) $value);
  }

}
