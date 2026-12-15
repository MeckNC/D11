<?php

declare(strict_types=1);

namespace Drupal\staff_directory;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the staff directory render array.
 */
final class StaffDirectoryRenderer {

  /**
   * Largest small directory (1.7.0).
   *
   * At most this many people: no A to Z bar, and organized by division when
   * there are divisions.
   */
  public const SMALL = 12;


  use HeadingSettingsTrait;

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $people = [];
    $divisions = [];
    // 1.6.0: every photo in one query, not one per person.
    StaffDirectoryData::preloadMedia(array_column(array_filter((array) ($section['people'] ?? []), 'is_array'), 'photo'));
    foreach (array_values($section['people'] ?? []) as $i => $d) {
      if (StaffDirectoryData::isEmptyItem('people', $d)) {
        continue;
      }
      $first = trim((string) $d['first']);
      $last = trim((string) $d['last']);
      $name = trim($first . ' ' . $last);
      if ($name === '') {
        continue;
      }
      $photo = NULL;
      if ($d['photo'] !== '') {
        $photo = StaffDirectoryMedia::image($d['photo'], $cacheability, 'medium');
        if ($photo !== NULL) {
          // 1.4.0: the shared "Alternative text" choice. New people default
          // to the image's own alt text (1.4.2); saved choices are kept.
          $photo['alt'] = AltText::resolve((string) $d['photo_alt'], (string) ($d['photo_alt_text'] ?? ''), (string) ($photo['media_alt'] ?? ''), (string) $photo['alt']);
        }
        if ($photo !== NULL) {
          // 1.1.9: single-image lightbox. The full image is only fetched
          // when the lightbox opens. In the dialog the image is not
          // decorative: the media alt text, else "Photo of NAME".
          $photo['zoom'] = [
            'src' => $photo['full']['src'] ?? $photo['src'],
            'width' => $photo['full']['width'] ?? $photo['width'],
            'height' => $photo['full']['height'] ?? $photo['height'],
            'alt' => $d['photo_alt'] === 'custom' && trim((string) ($d['photo_alt_text'] ?? '')) !== ''
              ? trim((string) $d['photo_alt_text'])
              : (($photo['media_alt'] ?? '') !== '' ? $photo['media_alt'] : (string) new TranslatableMarkup('Photo of @name', ['@name' => $name])),
          ];
          unset($photo['full'], $photo['media_alt']);
          // 1.2.0: the round crop centers on the photo focus point when the
          // editor set one (face detection or by hand), else the stylesheet
          // default (center 20%) applies.
          // 1.7.2: with no focus of their own, people use the image's focal point.
          $photo['position'] = StaffDirectoryData::focusPosition($d) ?: ($photo['position'] ?? '');
        }
      }
      $title = trim((string) $d['title']);
      $division = trim((string) $d['division']);
      $phone = trim((string) $d['phone']);
      $phone = StaffDirectoryPhone::format($phone) ?? $phone;
      $email = trim((string) $d['email']);
      $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
      // 1.1.7: optional LinkedIn profile (only clean linkedin.com links).
      $linkedin = StaffDirectoryLinkedIn::normalize((string) ($d['linkedin'] ?? '')) ?? '';
      if ($division !== '') {
        $divisions[static::key($division)] ??= $division;
      }
      $hay = [$name, $title, $division, $d['department'], $d['location']];
      if (!empty($section['match_contact'])) {
        $hay[] = $phone;
        $hay[] = preg_replace('/\D+/', '', $phone);
        $hay[] = $email;
      }
      $people[] = [
        'id' => substr(hash('sha256', $seed . '|' . $i . '|' . $name), 0, 8),
        'i' => $i,
        'name' => $name,
        'sort' => static::fold($last . ' ' . $first),
        'letter' => static::letter($last !== '' ? $last : $first),
        'initials' => mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1)),
        'title' => $title,
        'title_key' => static::key($title),
        'division' => $division,
        'division_key' => static::key($division),
        'department' => trim((string) $d['department']),
        'location' => trim((string) $d['location']),
        'phone' => $phone,
        // 1.1.0 phones are 10 digits; older values keep the 1.0.0 link.
        // 1.6.1 (Mike, Dec. 7, 2026): only a valid phone number is a tel:
        // link (digits only); anything else stays plain text.
        'tel' => StaffDirectoryPhone::tel($phone) ?? '',
        'email' => $email,
        // 1.1.2: "Save contact" vCard when there is a phone or email.
        // 1.1.6: a signed link to the vCard route (iOS can't save data: URLs).
        'vcard' => ($phone !== '' || $email !== '') ? StaffDirectoryVcard::url($first, $last, $title, $division, $phone, $email, $linkedin, $cacheability) : '',
        'linkedin' => $linkedin,
        'vcf' => StaffDirectoryVcard::filename($name),
        'photo' => $photo,
        'text' => implode(' ', array_filter(array_map('strval', $hay), static fn (string $s): bool => trim($s) !== '')),
      ];
    }
    if (!$people) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    usort($people, static fn (array $a, array $b): int => [$a['sort'], $a['i']] <=> [$b['sort'], $b['i']]);
    $id = Html::getUniqueId('sdir-' . substr(hash('sha256', $seed), 0, 8));
    $org = in_array($section['organize'], ['name', 'title', 'division'], TRUE) ? $section['organize'] : 'name';
    // 1.7.0 (visual round 2): a small directory (SMALL people or fewer)
    // with two or more divisions opens organized by division, not A to Z
    // (letter groups of one card each), and shows no A to Z bar.
    $small = count($people) <= static::SMALL;
    if ($small && $org === 'name' && count($divisions) > 1) {
      $org = 'division';
    }
    $groups = static::groups($people, $org, $id);
    $by_name = $org === 'name' ? $groups : static::groups($people, 'name', $id);
    $used = array_column($by_name, 'anchor', 'key');
    $letters = [];
    foreach (range('A', 'Z') as $l) {
      $letters[] = ['letter' => $l, 'label' => $l, 'anchor' => $id . '-az-' . strtolower($l), 'on' => isset($used[$l])];
    }
    if (isset($used['#'])) {
      $letters[] = ['letter' => '#', 'label' => (string) new TranslatableMarkup('Other'), 'anchor' => $id . '-az-other', 'on' => TRUE];
    }
    asort($divisions, SORT_NATURAL | SORT_FLAG_CASE);
    $heading = static::headingProps($section);
    $total = count($people);
    $bg = ['color-white' => '#ffffff', 'color-faded-purple' => '#f5f5fa', 'color-overlay-gray' => '#f5f5f6'][$section['background']] ?? ComponentColors::hex((string) $section['background']) ?? '#ffffff';
    $more = NULL;
    if (($u = StaffDirectoryData::safeUrl($section['more_url'])) !== NULL && trim($section['more_text']) !== '') {
      $more = ['text' => $section['more_text'], 'url' => $u] + ButtonStyles::build($section['button_style'] === 'primary' ? 'primary' : 'secondary', $section['button_color'], 'sdir', $bg);
    }
    $build = [
      '#type' => 'component',
      '#component' => 'staff_directory:staff-directory',
      '#props' => [
        // 1.4.5: '' for the default bar color (same HTML as before).
        // CardBar color plus the theme-independent root picks (palette
        // background, heading highlight); '' for defaults.
        'bar_style' => implode('; ', array_filter([
          CardBar::style($section[CardBar::KEY] ?? ''),
          static::rootStyle($section),
        ])),
        'id' => $id,
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'sub2_level' => $heading['sub2_level'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        'display' => $section['display'] === 'list' ? 'list' : 'cards',
        'org' => $org,
        'groups' => $groups,
        'letters' => $section['show_az'] && !$small ? $letters : [],
        'show_filter' => (bool) $section['show_filter'] && $total > 1,
        'filter_label' => trim($section['filter_label']) !== '' ? $section['filter_label'] : (string) new TranslatableMarkup('Filter people'),
        'filter_hint' => $section['filter_hint'],
        'show_org' => (bool) $section['show_org'] && $total > 1,
        'divisions' => $section['show_division'] && count($divisions) > 1 ? $divisions : [],
        'total' => $total,
        'count_text' => (string) \Drupal::translation()->formatPlural($total, '1 person', '@count people'),
        'no_match' => trim($section['no_match']) !== '' ? $section['no_match'] : (string) new TranslatableMarkup('No people match.'),
        'more' => $more,
        'has_linkedin' => $has_linkedin = (bool) array_filter(array_column($people, 'linkedin')),
        'fa_icons' => $fa_icons = ButtonStyles::themeHasMeckButtons() && FontAwesome::themeLibraryExists(),
        'has_photos' => $has_photos = (bool) array_filter(array_column($people, 'photo')),
      ],
      '#attached' => static::headingAttached(),
    ];
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'staff_directory/button_fallback';
    }
    if (($has_linkedin || $has_photos) && $fa_icons) {
      // 1.1.8: the LinkedIn mark is fa-brands fa-linkedin from meck/icon-fa.
      // 1.1.9: the lightbox Close button uses fa-solid fa-xmark.
      $build['#attached']['library'][] = 'staff_directory/fontawesome';
    }
    $cacheability->addCacheTags(['config:system.theme']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Groups sorted people by letter, job title or division.
   *
   * The browser regroups with the same rules (staff-directory.js).
   *
   * @return list<array{key: string, label: string, anchor: string, people: array}>
   *   The groups in order.
   */
  public static function groups(array $people, string $org, string $id): array {
    $groups = [];
    foreach ($people as $p) {
      if ($org === 'name') {
        $k = $p['letter'];
        $label = $k === '#' ? (string) new TranslatableMarkup('Other') : $k;
      }
      else {
        $k = $p[$org . '_key'];
        $label = $k === '' ? (string) ($org === 'title' ? new TranslatableMarkup('No job title listed') : new TranslatableMarkup('No division listed')) : $p[$org];
      }
      $groups[$k] ??= ['key' => $k, 'label' => $label, 'anchor' => '', 'people' => []];
      $groups[$k]['people'][] = $p;
    }
    uasort($groups, static function (array $a, array $b) use ($org): int {
      if ($org === 'name') {
        return ($a['key'] === '#' ? '~' : $a['key']) <=> ($b['key'] === '#' ? '~' : $b['key']);
      }
      return [$a['key'] === '' ? 1 : 0, $a['key']] <=> [$b['key'] === '' ? 1 : 0, $b['key']];
    });
    $out = [];
    foreach (array_values($groups) as $n => $g) {
      $g['anchor'] = $org === 'name'
        ? $id . '-az-' . ($g['key'] === '#' ? 'other' : strtolower($g['key']))
        : $id . '-' . ($org === 'title' ? 't' : 'v') . '-' . $n;
      $out[] = $g;
    }
    return $out;
  }

  /**
   * Lowercase ASCII text for sorting and matching ("José" → "jose").
   */
  public static function fold(string $text): string {
    $t = \Drupal::transliteration()->transliterate($text, 'en', '');
    return trim((string) preg_replace('/\s+/', ' ', mb_strtolower($t)));
  }

  /**
   * A grouping key: the folded label.
   */
  public static function key(string $text): string {
    return static::fold($text);
  }

  /**
   * The A to Z letter of a last name, or "#" for anything else.
   */
  public static function letter(string $name): string {
    $l = strtoupper(substr(static::fold($name), 0, 1));
    return preg_match('/^[A-Z]$/', $l) ? $l : '#';
  }

  /**
   * A tel: number: +1 and 10 digits for US numbers, extension after a comma.
   */
  public static function tel(string $phone): string {
    $parts = preg_split('/\s*(?:x|ext\.?|extension)\s*/i', trim($phone), 2) ?: [$phone];
    $digits = (string) preg_replace('/\D+/', '', $parts[0]);
    if ($digits === '') {
      return '';
    }
    if (str_starts_with(ltrim($parts[0]), '+')) {
      $tel = '+' . $digits;
    }
    elseif (strlen($digits) === 10) {
      $tel = '+1' . $digits;
    }
    elseif (strlen($digits) === 11 && $digits[0] === '1') {
      $tel = '+' . $digits;
    }
    else {
      $tel = $digits;
    }
    $ext = isset($parts[1]) ? (string) preg_replace('/\D+/', '', $parts[1]) : '';
    return $ext !== '' ? $tel . ',' . $ext : $tel;
  }

}
