<?php

declare(strict_types=1);

namespace Drupal\due_date_reminder;

use Drupal\Component\Utility\Html;
use Drupal\Component\Render\MarkupInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the due date reminder render array.
 */
final class DueDateRenderer {

  use HeadingSettingsTrait;

  /**
   * Banner and tile colors (white text passes 4.5:1 on each).
   */
  public const COLORS = [
    'purple' => '#211746',
    'logo-blue' => '#001e62',
    'teal' => '#00768a',
  ];

  /**
   * Accent colors offered (theme names, 1.1.4), in list order.
   */
  public const ACCENTS = [
    'primary-color-purple',
    'secondary-color-logo-blue',
    'primary-color-teal',
  ];

  /**
   * Theme name => the CSS modifier (ddr--c-*) and COLORS key.
   *
   * The modifiers keep their 1.1.3 names, so the markup is unchanged.
   */
  public const ACCENT_CLASSES = [
    'primary-color-purple' => 'purple',
    'secondary-color-logo-blue' => 'logo-blue',
    'primary-color-teal' => 'teal',
  ];

  /**
   * The COLORS key for a saved accent (theme name, ref or 1.1.3 name).
   */
  public static function accentKey(mixed $value): string {
    // 1.2.0: a palette ref (4.5:1 under white text) is the "block" modifier;
    // its color is --meck-block-accent on the root.
    if (ComponentColors::refPickFor($value, 'accent', self::ACCENTS, TRUE) !== '') {
      return 'block';
    }
    $name = ComponentColors::key($value, 'accent', TRUE, self::ACCENTS);
    return self::ACCENT_CLASSES[$name] ?? 'purple';
  }

  /**
   * Background setting => hex, for button contrast.
   */
  public const BACKGROUNDS = [
    '' => '#ffffff',
    'color-white' => '#ffffff',
    'color-faded-purple' => '#f5f5fa',
    'color-overlay-gray' => '#f5f5f6',
  ];

  /**
   * Today in the site (or user) time zone.
   */
  public static function today(): \DateTimeImmutable {
    return new \DateTimeImmutable('today', new \DateTimeZone(date_default_timezone_get()));
  }

  /**
   * Builds the block.
   *
   * @param array $section
   *   Normalized settings.
   * @param string $seed
   *   Seed for the HTML ID.
   * @param \DateTimeImmutable|null $today
   *   Today (for tests); defaults to today in the site time zone.
   */
  public static function build(array $section, string $seed, ?\DateTimeImmutable $today = NULL): array {
    // Bubbleable, so the rich text fields' format cache tags and any assets
    // their filters attach reach the page.
    $cacheability = new BubbleableMetadata();
    $today ??= static::today();
    // The countdown changes at midnight: cache the render until then. The
    // browser also recounts (see due-date-reminder.js), so pages kept longer
    // by a page cache still show the right number of days.
    $cacheability->setCacheMaxAge(max(60, $today->modify('+1 day')->getTimestamp() - \Drupal::time()->getRequestTime()));
    $cacheability->addCacheContexts(['timezone']);
    $tz = $today->getTimezone();
    $items = [];
    foreach ($section['deadlines'] ?? [] as $d) {
      if (DueDateData::isEmptyItem('deadlines', $d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date'])) {
        continue;
      }
      $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $d['date'], $tz);
      if (!$date || $date < $today) {
        continue;
      }
      $d['_date'] = $date;
      $items[] = $d;
    }
    usort($items, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
    if (!$items && trim($section['empty_text']) === '') {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $heading = static::headingProps($section);
    $color = static::accentKey($section['color']);
    $layout = $section['layout'] === 'banner' ? 'banner' : 'card';
    $bg = static::BACKGROUNDS[$section['background']] ?? ComponentColors::hex((string) $section['background']) ?? '#ffffff';
    $next = $items ? static::deadline(array_shift($items), $today, $section, $layout === 'banner' ? (static::COLORS[$color] ?? ComponentColors::hex((string) $section['color']) ?? '#211746') : '#ffffff', $layout, $cacheability) : NULL;
    $upcoming = [];
    if ($layout === 'card' && $section['show_list']) {
      $max = (int) ($section['list_max'] ?: 4);
      foreach (array_slice($items, 0, max(1, min(12, $max))) as $d) {
        $upcoming[] = static::deadline($d, $today, $section, $bg, 'list');
      }
    }
    $build = [
      '#type' => 'component',
      '#component' => 'due_date_reminder:due-date-reminder',
      '#props' => [
        'id' => Html::getUniqueId('ddr-' . substr(hash('sha256', $seed), 0, 8)),
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'intro' => $section['intro'],
        'layout' => $layout,
        'color' => $color,
        'background_class' => static::backgroundClass($section['background']),
        // Theme-independent root picks (palette background, heading
        // highlight): inline --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section, ['accent' => ComponentColors::refPickFor($section['color'], 'accent', self::ACCENTS, TRUE)]),
        'next' => $next,
        'upcoming' => $upcoming,
        'list_heading' => $section['list_heading'] ?: (string) new TranslatableMarkup('Coming up'),
        'late_label' => $section['late_label'] ?: (string) new TranslatableMarkup("What if I'm late?"),
        'empty_text' => $section['empty_text'],
        'today' => $today->format('Y-m-d'),
        'strings' => [
          'one' => (string) new TranslatableMarkup('day left'),
          'many' => (string) new TranslatableMarkup('days left'),
          'today' => (string) new TranslatableMarkup('Due today'),
          'past' => (string) new TranslatableMarkup('This due date has passed'),
        ],
      ],
      '#attached' => static::headingAttached(),
    ];
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'due_date_reminder/button_fallback';
    }
    $cacheability->addCacheTags(['config:system.theme']);
    // applyTo() replaces #attached, so merge the block's own assets first.
    $cacheability->addAttachments($build['#attached']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Template data for one deadline.
   */
  public static function deadline(array $d, \DateTimeImmutable $today, array $section, string $bg, string $mode, ?BubbleableMetadata $metadata = NULL): array {
    $metadata ??= new BubbleableMetadata();
    /** @var \DateTimeImmutable $date */
    $date = $d['_date'];
    $days = (int) $today->diff($date)->format('%r%a');
    $out = [
      'label' => $d['label'],
      'iso' => $d['date'],
      'date_text' => ApDate::date($date, TRUE),
      'short' => ApDate::date($date, FALSE, FALSE),
      'month' => ApDate::monthShort($date),
      'day' => $date->format('j'),
      'year' => $date->format('Y'),
      'days' => $days,
      'num' => $days > 0 ? (string) $days : '',
      'unit' => (string) match (TRUE) {
        $days === 0 => new TranslatableMarkup('Due today'),
        $days === 1 => new TranslatableMarkup('day left'),
        default => new TranslatableMarkup('days left'),
      },
    ];
    if ($mode === 'list') {
      return $out;
    }
    // Rich text (1.1.0+) is filtered with its saved format; plain text saved
    // before 1.1.0 renders exactly as it did (escaped paragraphs and lists).
    $out['description'] = static::richHtml($d['description'], FALSE, $metadata, 'the deadline details');
    $out['late'] = static::richHtml($d['late'], TRUE, $metadata, 'the "If you are late" text');
    $out['buttons'] = [];
    foreach (['pay' => $mode === 'banner' ? 'secondary_dark_bg' : 'primary', 'more' => 'secondary'] as $k => $style) {
      $url = DueDateData::safeUrl($d[$k . '_url']);
      if ($url === NULL || $d[$k . '_text'] === '') {
        continue;
      }
      if ($mode === 'banner' && $k === 'more') {
        // On the dark banner the second link is a plain white link.
        $out['link'] = ['text' => $d[$k . '_text'], 'url' => $url];
        continue;
      }
      $b = ButtonStyles::build($style, $section['button_color'], 'ddr', $bg);
      $out['buttons'][] = ['text' => $d[$k . '_text'], 'url' => $url, 'classes' => implode(' ', $b['classes']), 'style' => $b['style']];
    }
    return $out;
  }

  /**
   * Formats a date with translated month and day names.
   */
  public static function format(\DateTimeImmutable $date, string $format): string {
    return \Drupal::service('date.formatter')->format($date->getTimestamp(), 'custom', $format, $date->getTimezone()->getName());
  }

  /**
   * HTML for a Details or If you are late value.
   *
   * @param mixed $value
   *   ['value' => HTML, 'format' => ID] (1.1.0+), or a plain string saved
   *   before 1.1.0.
   * @param bool $lists
   *   Plain text only: turn lines starting with "-" into a bulleted list (the
   *   If you are late field did this before 1.1.0; Details did not).
   * @param \Drupal\Core\Render\BubbleableMetadata $metadata
   *   Collects cache metadata and attachments from the text format filters.
   * @param string $context
   *   What the text is, for log messages.
   *
   * @return \Drupal\Component\Render\MarkupInterface|null
   *   Safe markup, or NULL when empty.
   */
  public static function richHtml(mixed $value, bool $lists, BubbleableMetadata $metadata, string $context): ?MarkupInterface {
    if (DueDateData::formattedIsEmpty($value)) {
      return NULL;
    }
    if (is_string($value)) {
      return static::markup(static::legacyHtml($value, $lists, 'ddr__desc'));
    }
    $element = FormattedText::build((string) $value['value'], $value['format'] ?? NULL, $context);
    try {
      $html = (string) \Drupal::service('renderer')->renderInIsolation($element);
      $metadata->addCacheableDependency(BubbleableMetadata::createFromRenderArray($element));
      $metadata->addAttachments($element['#attached'] ?? []);
    }
    catch (\Throwable $e) {
      \Drupal::logger('due_date_reminder')->error('Could not filter @context: @message', ['@context' => $context, '@message' => $e->getMessage()]);
      $html = static::legacyHtml(FormattedText::toPlainText((string) $value['value']), TRUE);
    }
    return static::markup($html);
  }

  /**
   * Wraps already-safe HTML as markup, or NULL when it is empty.
   */
  protected static function markup(string $html): ?MarkupInterface {
    if (trim($html) === '') {
      return NULL;
    }
    $markup = Markup::create($html);
    return $markup instanceof MarkupInterface ? $markup : NULL;
  }

  /**
   * Escaped HTML for plain text saved before 1.1.0.
   *
   * The same markup the 1.0.x template printed: a blank line starts a new
   * paragraph, single line breaks become <br />, and (when $lists is TRUE)
   * lines starting with "-", "*" or "•" become a bulleted list. Also used to
   * prefill the rich text editor when such a block is edited.
   */
  public static function legacyHtml(string $text, bool $lists, string $p_class = ''): string {
    $p = $p_class !== '' ? '<p class="' . $p_class . '">' : '<p>';
    $out = '';
    if (!$lists) {
      foreach (static::paragraphs($text) as $para) {
        $out .= $p . nl2br(Html::escape($para)) . '</p>';
      }
      return $out;
    }
    foreach (static::blocks($text) as $blk) {
      if ($blk['type'] === 'ul') {
        $out .= '<ul>' . implode('', array_map(static fn (string $li): string => '<li>' . Html::escape($li) . '</li>', $blk['items'])) . '</ul>';
      }
      else {
        $out .= '<p>' . nl2br(Html::escape($blk['text'])) . '</p>';
      }
    }
    return $out;
  }

  /**
   * Plain text split into paragraphs on blank lines.
   *
   * @return string[]
   *   Paragraphs (single line breaks kept as "\n" for nl2br).
   */
  public static function paragraphs(string $text): array {
    $text = trim(str_replace("\r\n", "\n", $text));
    if ($text === '') {
      return [];
    }
    return array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text) ?: [])));
  }

  /**
   * Plain text as blocks: paragraphs, and bulleted lists for "-" lines.
   *
   * @return array<int, array{type: string, text?: string, items?: string[]}>
   *   Blocks for the template.
   */
  public static function blocks(string $text): array {
    $out = [];
    foreach (static::paragraphs($text) as $para) {
      $lines = array_map('trim', explode("\n", $para));
      $buffer = [];
      $list = [];
      foreach ($lines as $line) {
        if (preg_match('/^[-•*]\s*(.+)$/u', $line, $m)) {
          if ($buffer) {
            $out[] = ['type' => 'p', 'text' => implode("\n", $buffer)];
            $buffer = [];
          }
          $list[] = $m[1];
        }
        else {
          if ($list) {
            $out[] = ['type' => 'ul', 'items' => $list];
            $list = [];
          }
          $buffer[] = $line;
        }
      }
      if ($buffer) {
        $out[] = ['type' => 'p', 'text' => implode("\n", $buffer)];
      }
      if ($list) {
        $out[] = ['type' => 'ul', 'items' => $list];
      }
    }
    return $out;
  }

}
