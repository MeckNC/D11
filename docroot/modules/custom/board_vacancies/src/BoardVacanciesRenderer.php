<?php

declare(strict_types=1);

namespace Drupal\board_vacancies;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\PluralTranslatableMarkup;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Builds the board vacancies component render array from block settings.
 */
final class BoardVacanciesRenderer {

  use HeadingSettingsTrait;

  /**
   * Builds the render array.
   *
   * @param array $section
   *   Normalized settings.
   * @param string $seed
   *   Seed for the HTML ID.
   * @param string|null $today
   *   Today as Y-m-d (for tests); defaults to the site's current date.
   */
  public static function build(array $section, string $seed, ?string $today = NULL): array {
    $cacheability = new CacheableMetadata();
    $tz = new \DateTimeZone(date_default_timezone_get());
    $now = new \DateTimeImmutable('now', $tz);
    $today = $today ?? $now->format('Y-m-d');
    $formatter = \Drupal::service('date.formatter');

    $boards = array_values(array_filter($section['boards'], fn($b) => !BoardVacanciesData::isEmptyItem('boards', $b) && $b['name'] !== ''));
    if ($section['sort'] === 'deadline') {
      // Soonest deadline first; "open until filled" last; ties keep order.
      // Closed (past) boards go last.
      $keyed = [];
      foreach ($boards as $i => $b) {
        $past = $b['deadline'] !== '' && $b['deadline'] < $today;
        $keyed[] = [$past ? 1 : 0, $b['deadline'] === '' ? '9999-99-99' : $b['deadline'], $i, $b];
      }
      usort($keyed, fn($a, $b) => array_slice($a, 0, 3) <=> array_slice($b, 0, 3));
      $boards = array_column($keyed, 3);
    }
    $has_deadline = FALSE;
    $items = [];
    $heading = static::headingProps($section);
    $id = Html::getUniqueId('brd-' . substr(hash('sha256', $seed), 0, 8));
    foreach ($boards as $n => $b) {
      $closed = FALSE;
      if ($b['deadline'] !== '') {
        $has_deadline = TRUE;
        if ($b['deadline'] < $today) {
          if ($section['past'] === 'hide') {
            continue;
          }
          $closed = TRUE;
        }
      }
      $requirements = array_values(array_filter(array_map('trim', explode("\n", $b['requirements'])), static fn(string $s): bool => $s !== ''));
      $deadline_text = '';
      if ($b['deadline'] !== '') {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $b['deadline'], $tz);
        $deadline_text = $d ? ApDate::date($d) : $b['deadline'];
      }
      $apply = $closed ? NULL : BoardVacanciesData::safeUrl($b['apply_url']);
      $learn = BoardVacanciesData::safeUrl($b['learn_url']);
      $apply_text = $b['apply_text'] ?: (string) new TranslatableMarkup('Apply');
      $learn_text = $b['learn_text'] ?: (string) new TranslatableMarkup('Learn more');
      $items[] = [
        'hid' => $id . '-b' . ($n + 1),
        'name' => $b['name'],
        'seats' => $b['seats'] === '' ? '' : (string) new PluralTranslatableMarkup((int) $b['seats'], '1 seat open', '@count seats open'),
        'description' => $b['description'],
        'requirements' => $requirements,
        'term' => $b['term'],
        'meets' => $b['meets'],
        'deadline' => $b['deadline'],
        'deadline_text' => $deadline_text,
        'closed' => $closed,
        'apply_url' => $apply ?? '',
        'apply_text' => $apply_text,
        'apply_suffix' => static::suffix($apply_text, 'Apply', 'to', $b['name']),
        'learn_url' => $learn ?? '',
        'learn_text' => $learn_text,
        'learn_suffix' => static::suffix($learn_text, 'Learn more', 'about', $b['name']),
      ];
    }
    if ($has_deadline) {
      // Re-render after midnight so a passed deadline drops off or closes.
      $midnight = $now->modify('tomorrow');
      $cacheability->setCacheMaxAge(max(60, $midnight->getTimestamp() - $now->getTimestamp()));
    }

    $phone = trim($section['contact_phone']);
    $email = trim($section['contact_email']);
    $build = [
      '#type' => 'component',
      '#component' => 'board_vacancies:board-vacancies',
      '#props' => [
        'id' => $id,
        'heading' => $section['heading'],
        'heading_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'tag' => $section['tag'],
        'summary' => static::html($section['summary'], $cacheability),
        'boards' => $items,
        'empty_text' => $section['empty_text'] ?: (string) new TranslatableMarkup('No seats are open right now. Please check back later.'),
        'contact_text' => ($email !== '' || $phone !== '') ? $section['contact_text'] : '',
        'contact_email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
        'contact_phone' => $phone,
        'contact_tel' => $phone !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', $phone) : '',
        'note' => $section['note'],
        'background_class' => static::backgroundClass($section['background']),
        'accent' => static::accentColor($section['accent']),
      ],
      '#attached' => static::headingAttached(),
    ];
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Hidden link text that names the board, e.g. "to Parks Council".
   *
   * The template prints it after a space, inside a visually hidden span.
   */
  public static function suffix(string $text, string $default, string $word, string $name): string {
    $is_default = $default === 'Apply'
      ? $text === (string) new TranslatableMarkup('Apply')
      : $text === (string) new TranslatableMarkup('Learn more');
    if (!$is_default) {
      return (string) new TranslatableMarkup('(@name)', ['@name' => $name]);
    }
    return $word === 'to'
      ? (string) new TranslatableMarkup('to @name', ['@name' => $name])
      : (string) new TranslatableMarkup('about @name', ['@name' => $name]);
  }

  /**
   * Renders formatted text to markup, keeping its cache metadata.
   */
  public static function html(array $text, CacheableMetadata $cacheability): string {
    if (trim(strip_tags($text['value'] ?? '', '<img>')) === '') {
      return '';
    }
    // Filtered with the format saved with the text; a missing or disabled
    // format falls back to plain text instead of rendering nothing.
    return FormattedText::render((string) $text['value'], $text['format'] ?? NULL, $cacheability, 'text in the "Board and commission vacancies" block');
  }

}
