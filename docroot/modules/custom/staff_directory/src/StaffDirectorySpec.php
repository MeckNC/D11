<?php

declare(strict_types=1);

namespace Drupal\staff_directory;

use Drupal\Component\Utility\Html;
use Drupal\meck_component_base\ImportBox;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Staff directory editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class StaffDirectorySpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      // 1.3.0: the editor form is split into vertical tabs.
      'tabs' => TRUE,
      'help' => 'Add each person below, or import them from an Excel or CSV file. Visitors can filter the people, and see them A to Z by last name, by job title or by division.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'tools' => [
          'title' => 'Organize and filter',
          'open' => FALSE,
          'weight' => 40,
        ],
        'display' => [
          'title' => 'Display',
          'open' => FALSE,
          'weight' => 50,
        ],
        'bulk' => [
          'title' => 'Import from Excel or CSV',
          'open' => FALSE,
          'weight' => -10,
        ],
      ],
      // The six shared heading fields (meck_component_base), then this
      // component's own fields.
      'section' => Heading::specFields('intro', ['maxlength' => 150]) + [
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 600,
          'description' => 'Plain text. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'organize' => [
          'type' => 'select',
          'title' => 'Organize by (default)',
          'options' => [
            'name' => 'Name, A to Z by last name (grouped by letter)',
            'title' => 'Job title (grouped)',
            'division' => 'Division (grouped)',
          ],
          'default' => 'name',
          'description' => 'How the people are grouped when the page opens, and without JavaScript. Within each group, people are listed by last name.',
          'group' => 'tools',
        ],
        'show_org' => [
          'type' => 'checkbox',
          'title' => 'Let visitors change the organization ("Organize by" list)',
          'default' => TRUE,
          'group' => 'tools',
        ],
        'show_az' => [
          'type' => 'checkbox',
          'title' => 'Show A to Z letter links when organized by name',
          'default' => TRUE,
          'description' => 'Jump links to each letter. Letters with no last names are shown as plain text, not links.',
          'group' => 'tools',
        ],
        'show_filter' => [
          'type' => 'checkbox',
          'title' => 'Show the filter box',
          'default' => TRUE,
          'description' => 'A predictive box that filters only the people in this block (it does not search the website). Matching names are suggested as visitors type.',
          'group' => 'tools',
        ],
        'filter_label' => [
          'type' => 'text',
          'title' => 'Filter box label',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Filter people',
          'group' => 'tools',
        ],
        'filter_hint' => [
          'type' => 'text',
          'title' => 'Filter box hint (optional)',
          'maxlength' => 200,
          'default' => 'Type part of a name, job title or division. Matching people are suggested as you type.',
          'group' => 'tools',
        ],
        'match_contact' => [
          'type' => 'checkbox',
          'title' => 'The filter also matches phone numbers and email addresses',
          'default' => FALSE,
          'group' => 'tools',
        ],
        'show_division' => [
          'type' => 'checkbox',
          'title' => 'Show a "Division" list to narrow the people',
          'default' => TRUE,
          'description' => 'Shown only when 2 or more divisions are used below.',
          'group' => 'tools',
        ],
        'no_match' => [
          'type' => 'text',
          'title' => 'Text when nobody matches',
          'maxlength' => 200,
          'default' => 'No people match. Try fewer letters, or clear the filter.',
          'group' => 'tools',
        ],
        'display' => [
          'type' => 'select',
          'title' => 'Display',
          'options' => [
            'cards' => 'Cards (with photo or initials)',
            'list' => 'Compact list (one row per person)',
          ],
          'default' => 'cards',
          'group' => 'display',
        ],
        // 1.4.3: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
        'more_text' => [
          'type' => 'text',
          'title' => 'Button text (optional)',
          'maxlength' => 60,
          'size' => 30,
          'description' => 'For example "See the full county directory". Say where it goes.',
          'group' => 'display',
        ],
        'more_url' => [
          'type' => 'url',
          'title' => 'Button link (optional)',
          'maxlength' => 2048,
          'group' => 'display',
        ],
        'button_style' => [
          'type' => 'select',
          'title' => 'Button style',
          'options' => [
            'secondary' => 'Secondary (outline)',
            'primary' => 'Primary (filled)',
          ],
          'default' => 'secondary',
          'group' => 'display',
        ],
        // 1.4.3: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'button_color' => DisplayOptions::buttonColorField([
          'title' => 'Button color',
          'default' => '',
          'description' => 'Only colors that keep the text easy to read are listed.',
          'group' => 'display',
        ]),
        // 1.4.0: one shared "Import from Excel or CSV" group
        // (meck_component_base ImportBox) replaces "Import people from
        // Excel" and "Paste people from Excel or CSV".
        'bulk' => [
          'type' => 'textarea',
          'title' => 'Or paste cells',
          'rows' => 6,
          'maxlength' => 200000,
          'description' => 'One person per line: First name, Last name, Job title, Division, Phone, Email (optional: Department, Location, LinkedIn URL). Copy the cells in Excel and paste them here (or comma-separated lines). Choosing a file fills this box. Phones need 10 digits.',
          'group' => 'bulk',
        ],
        'bulk_headings' => [
          'type' => 'checkbox',
          'title' => 'First row is headings',
          'default' => TRUE,
          'description' => 'Skips the first row and matches columns by their headings, so the template\'s columns (Division, First name, Last name, Title, Phone, Email) work in any order. Unchecked: columns are read in the order above.',
          'group' => 'bulk',
        ],
        'bulk_mode' => [
          'type' => 'radios',
          'title' => 'When importing',
          'options' => [
            'add' => 'Add to the current list',
            'replace' => 'Replace the current list',
          ],
          'default' => 'add',
          'group' => 'bulk',
        ],
        // 1.4.5: card top bar color (MeckNC Colors Addendum 17).
        CardBar::KEY => CardBar::field(),
      ],
      'lists' => [
        'people' => [
          'label' => 'Person',
          'plural' => 'People',
          'min' => 1,
          'max' => StaffDirectoryData::MAX_PEOPLE,
          'min_used' => 1,
          'fields' => [
            'first' => [
              'type' => 'text',
              'title' => 'First name',
              'maxlength' => 60,
              'size' => 30,
              'required' => TRUE,
            ],
            'last' => [
              'type' => 'text',
              'title' => 'Last name',
              'maxlength' => 60,
              'size' => 30,
              'required' => TRUE,
              'description' => 'Used for the A to Z order.',
            ],
            'title' => [
              'type' => 'text',
              'title' => 'Job title (optional)',
              'maxlength' => 120,
            ],
            'division' => [
              'type' => 'text',
              'title' => 'Division (optional)',
              'maxlength' => 120,
              'description' => 'Type it the same way for everyone in the division; people are grouped by it.',
            ],
            'department' => [
              'type' => 'text',
              'title' => 'Department (optional)',
              'maxlength' => 120,
            ],
            'phone' => [
              'type' => 'tel',
              'title' => 'Phone (optional)',
              'maxlength' => 40,
              'size' => 24,
              'description' => '10 digits, typed any way, for example 704-555-0123 or (704) 555-0123. It is saved as 704-555-0123 and becomes a link that phones can call. Add an extension after ext., for example 704-555-0123 ext. 12.',
            ],
            'email' => [
              'type' => 'email',
              'title' => 'Email (optional)',
              'maxlength' => 254,
            ],
            'location' => [
              'type' => 'text',
              'title' => 'Location or office (optional)',
              'maxlength' => 160,
            ],
            'linkedin' => [
              'type' => 'linkedin',
              'title' => 'LinkedIn profile URL (optional)',
              'maxlength' => 255,
              'size' => 48,
              'description' => 'A public LinkedIn profile link, for example https://www.linkedin.com/in/leslie-rhodes. Anything after "?" (tracking) is removed. Cards then show a LinkedIn icon link next to Save contact.',
            ],
            'photo' => [
              'type' => 'media',
              'title' => 'Photo (optional)',
              'description' => 'A head-and-shoulders photo from the DAM (Acquia DAM / Widen) or the site\'s image media. Without a photo, cards show the person\'s initials.',
            ],
            // 1.4.0: the shared "Alternative text" choice.
            'photo_alt' => [
              'type' => 'radios',
              'title' => 'Alternative text',
              'options' => [
                'media' => "Use the image's own alt text",
                'decorative' => 'Decorative: the text next to it already says it',
                'custom' => 'Write alt text for this block only',
              ],
              'default' => 'media',
              'description' => 'The name is right next to the photo, so Decorative is still a good choice when the name already says who it is.',
            ],
            'photo_alt_text' => [
              'type' => 'text',
              'title' => 'Alt text for this block',
              'maxlength' => 300,
              'description' => 'Say what the photo shows, for example "Leslie Rhodes at the Hal Marshall Center front desk."',
            ],
            // 1.2.0: the photo focus point (the center of the round crop).
            // Set in the "Photo focus" part of the photo picker; there is no
            // field of their own in the form.
            'photo_focus_x' => [
              'type' => 'focus',
              'focus' => 'x',
              'title' => 'Photo focus from left',
              'ignore_empty' => TRUE,
            ],
            'photo_focus_y' => [
              'type' => 'focus',
              'focus' => 'y',
              'title' => 'Photo focus from top',
              'ignore_empty' => TRUE,
            ],
            'photo_focus_mode' => [
              'type' => 'focus',
              'focus' => 'mode',
              'title' => 'How the photo focus was set',
              'ignore_empty' => TRUE,
            ],
          ],
          'summary' => [
            'first',
            'last',
          ],
          'summary_join' => ' ',
          // 1.3.0: the People tab comes right after Title and intro.
          'weight' => -40,
          'description' => 'Up to 500 people. The order here does not matter: visitors see them sorted by last name.',
        ],
      ],
      'import' => [
        'field' => 'bulk',
        'headings' => 'bulk_headings',
        'mode' => 'bulk_mode',
        'list' => 'people',
        'button' => 'Import',
        'preview' => 'Preview',
        'plural' => 'people',
        'template' => 'assets/staff-directory-import-template.xlsx',
      ],
    ];
  }

  /**
   * Extra validation.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Messages keyed by path (section.FIELD or lists.LIST.INDEX.FIELD).
   */
  public static function validate(array $section): array {
    $errors = [];
    // 1.4.5: the card top bar needs 3:1 (a chosen color only).
    if ($bar = CardBar::error($section[CardBar::KEY] ?? '', $section['background'] ?? '')) {
      $errors['section.' . CardBar::KEY] = $bar;
    }
    // 1.4.0: shared "Alternative text": no alt anywhere is an error.
    foreach ($section['people'] ?? [] as $i => $d) {
      if (!is_array($d) || ($d['photo'] ?? '') === '') {
        continue;
      }
      $alt_error = AltText::error((string) ($d['photo_alt'] ?? ''), (string) ($d['photo_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $d['photo'])), TRUE);
      if ($alt_error) {
        $errors["lists.people.$i.photo_alt"] = new TranslatableMarkup('Person @n: @message', [
          '@n' => $i + 1,
          '@message' => $alt_error,
        ]);
      }
    }
    $parsed = static::pastedRows($section);
    if ($parsed['rows']) {
      $problems = [];
      foreach ($parsed['rows'] as $row) {
        foreach (static::rowProblems($row['values']) as $problem) {
          $problems[] = (string) new TranslatableMarkup('line @line: @problem', [
            '@line' => $row['line'],
            '@problem' => Html::decodeEntities($problem),
          ]);
        }
      }
      $max = (int) static::definition()['lists']['people']['max'];
      $total = static::keptCount($section) + count($parsed['rows']);
      if ($total > $max) {
        $problems[] = (string) new TranslatableMarkup('that makes @n people, and a block holds up to @max (use a second block)', ['@n' => $total, '@max' => $max]);
      }
      if ($problems) {
        $more = count($problems) > 6 ? ' …' : '';
        $errors['section.bulk'] = new TranslatableMarkup('Pasted people: @list@more. Fix those lines or delete them, then save again.', ['@list' => implode('; ', array_slice($problems, 0, 6)), '@more' => $more]);
      }
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
    // 1.2.0: hand each person's focus point to their photo picker, which
    // shows the "Photo focus" fieldset and holds the focus values.
    $info = static::definition()['lists']['people'];
    $group = $info['group'] ?? NULL;
    $items = $group ? ($element[$group]['people']['items'] ?? NULL) : ($element['people']['items'] ?? NULL);
    if (!is_array($items)) {
      return;
    }
    foreach ($section['people'] ?? [] as $i => $item) {
      // 1.4.0: the shared "Alternative text" radios under each photo.
      if (isset($items[$i]['photo_alt'], $items[$i]['photo_alt_text'])) {
        $picked = AltText::loadMedia((string) ($item['photo'] ?? ''));
        $box = &$element;
        if ($group) {
          $box = &$element[$group];
        }
        AltText::decorate($box['people']['items'][$i]['photo_alt'], $box['people']['items'][$i]['photo_alt_text'], AltText::mediaAlt($picked), implode('-', $element['#parents'] ?? []) . '-people-' . $i, $picked !== NULL);
        unset($box);
      }
      if (!isset($items[$i]['photo']['#sdir_picker'])) {
        continue;
      }
      $focus = [
        'x' => $item['photo_focus_x'] ?? NULL,
        'y' => $item['photo_focus_y'] ?? NULL,
        'mode' => $item['photo_focus_mode'] ?? '',
        'name' => trim(($item['first'] ?? '') . ' ' . ($item['last'] ?? '')),
        'title' => (string) ($item['title'] ?? ''),
      ];
      if ($group) {
        $element[$group]['people']['items'][$i]['photo']['#sdir_focus'] = $focus;
      }
      else {
        $element['people']['items'][$i]['photo']['#sdir_focus'] = $focus;
      }
    }
  }

  /**
   * Editor notes for the Layout Builder preview.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes; visitors do not see them.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $people = array_filter($section['people'] ?? [], static fn (array $d): bool => !StaffDirectoryData::isEmptyItem('people', $d));
    $examples = array_filter($people, static fn (array $d): bool => str_contains($d['title'] . $d['division'], 'EXAMPLE'));
    if ($examples) {
      $notes[] = new \Drupal\Core\StringTranslation\PluralTranslatableMarkup(count($examples), 'Editor note: 1 example person is still in this block. Replace it with a real person. Visitors see it until you do.', 'Editor note: @count example people are still in this block. Replace them with real people. Visitors see them until you do.');
    }
    if ($section['organize'] === 'division' || !empty($section['show_division'])) {
      $nodiv = array_filter($people, static fn (array $d): bool => trim($d['division']) === '');
      if ($nodiv && count($nodiv) < count($people)) {
        $notes[] = new \Drupal\Core\StringTranslation\PluralTranslatableMarkup(count($nodiv), 'Editor note: 1 person has no division: @list. They are listed under "No division listed". Visitors do not see this note.', 'Editor note: @count people have no division: @list. They are listed under "No division listed". Visitors do not see this note.', ['@list' => implode('; ', array_map(static fn (array $d): string => trim($d['first'] . ' ' . $d['last']), array_slice($nodiv, 0, 10)))]);
      }
    }
    $gone = array_filter($people, static fn (array $d): bool => $d['photo'] !== '' && !StaffDirectoryData::loadMedia($d['photo']));
    if ($gone) {
      $notes[] = new TranslatableMarkup('Editor note: the photo for @list no longer exists, so initials are shown. Pick another photo. Visitors do not see this note.', ['@list' => implode('; ', array_map(static fn (array $d): string => trim($d['first'] . ' ' . $d['last']), $gone))]);
    }
    return $notes;
  }

  /**
   * Columns of a pasted row, in order.
   */
  public const COLUMNS = ['first', 'last', 'title', 'division', 'phone', 'email', 'department', 'location', 'linkedin'];

  /**
   * Whether a value is a 10-digit US phone number (saved as nnn-nnn-nnnn).
   */
  public static function isPhone(string $value): bool {
    return StaffDirectoryPhone::isValid($value);
  }

  /**
   * The template's sample row; skipped when it is left as it is.
   */
  public const SAMPLE = [
    'first' => 'Avery',
    'last' => 'Example',
    'email' => 'avery.example@example.com',
  ];

  /**
   * Import columns with their heading patterns, in paste order.
   *
   * The patterns are those used by meck_component_base ImportBox.
   */
  public static function importColumns(): array {
    $fields = static::definition()['lists']['people']['fields'];
    $columns = [
      'first' => ['label' => 'First name', 'match' => '/^first|^given|^name$/i', 'required' => TRUE],
      'last' => ['label' => 'Last name', 'match' => '/^last|surname|family/i', 'required' => TRUE],
      'title' => ['label' => 'Job title', 'match' => '/title|^position$/i'],
      'division' => ['label' => 'Division', 'match' => '/division/i'],
      'phone' => ['label' => 'Phone', 'match' => '/phone|^tel/i'],
      'email' => ['label' => 'Email', 'match' => '/e-?mail/i'],
      'department' => ['label' => 'Department', 'match' => '/department/i'],
      'location' => ['label' => 'Location', 'match' => '/location|office/i'],
      'linkedin' => ['label' => 'LinkedIn URL', 'match' => '/linkedin/i'],
    ];
    foreach ($columns as $key => &$column) {
      $column['maxlength'] = (int) ($fields[$key]['maxlength'] ?? 120);
    }
    return $columns;
  }

  /**
   * Parses pasted rows: tab-separated (copied from Excel) or CSV.
   *
   * Only plain text is kept. With "First row is headings", the first row is
   * skipped and columns are matched by heading (ImportBox::parse()). The
   * template's untouched sample row is skipped.
   *
   * @return array{rows: list<array{line: int, values: array<string, string>}>, header: bool, notes: string[]}
   *   The rows with their line numbers, whether a header row was skipped,
   *   and notes for the preview.
   */
  public static function parseRows(string $text, bool $headings = TRUE): array {
    $parsed = ImportBox::parse($text, $headings, static::importColumns());
    $rows = [];
    foreach ($parsed['rows'] as $row) {
      if (static::isSample($row['values'])) {
        $parsed['notes'][] = (string) new TranslatableMarkup('The template\'s sample row (Avery Example) was skipped.');
        continue;
      }
      if ($row['values']['linkedin'] !== '') {
        // Saved clean (tracking removed); anything else is flagged.
        $row['values']['linkedin'] = StaffDirectoryLinkedIn::normalize($row['values']['linkedin']) ?? $row['values']['linkedin'];
      }
      $rows[] = $row;
    }
    return ['rows' => $rows, 'header' => $parsed['header'], 'notes' => $parsed['notes']];
  }

  /**
   * The rows of the paste box, as the block's settings say to read them.
   */
  public static function pastedRows(array $section): array {
    return static::parseRows((string) ($section['bulk'] ?? ''), !array_key_exists('bulk_headings', $section) || !empty($section['bulk_headings']));
  }

  /**
   * TRUE for the template's untouched sample row.
   */
  public static function isSample(array $values): bool {
    foreach (self::SAMPLE as $k => $v) {
      if (mb_strtolower($values[$k] ?? '') !== mb_strtolower($v)) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * What is wrong with one imported row (plain text, empty when fine).
   *
   * @return string[]
   *   The problems.
   */
  public static function rowProblems(array $v): array {
    $problems = [];
    if ($v['first'] === '' || $v['last'] === '') {
      $problems[] = (string) new TranslatableMarkup('needs a first and last name');
    }
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
      $problems[] = (string) new TranslatableMarkup('"@v" is not an email address', ['@v' => $v['email']]);
    }
    if ($v['linkedin'] !== '' && StaffDirectoryLinkedIn::normalize($v['linkedin']) === NULL) {
      $problems[] = (string) new TranslatableMarkup('"@v" is not a LinkedIn profile link like https://www.linkedin.com/in/NAME', ['@v' => $v['linkedin']]);
    }
    if ($v['phone'] !== '' && !static::isPhone($v['phone'])) {
      $problems[] = (string) new TranslatableMarkup('"@v" is not a 10-digit phone number, for example 704-555-0123 or 704-555-0123 ext. 12', ['@v' => $v['phone']]);
    }
    return $problems;
  }

  /**
   * The "Preview" of the import group: count, problems, first rows.
   */
  public static function importPreview(array $section, string $list = 'people'): array {
    $parsed = static::pastedRows($section);
    $rows = [];
    $problems = [];
    $warnings = [];
    foreach ($parsed['rows'] as $row) {
      $row_problems = static::rowProblems($row['values']);
      if ($row['values']['first'] === '' || $row['values']['last'] === '') {
        $problems[] = (string) new TranslatableMarkup('Line @line: it needs a first and last name.', ['@line' => $row['line']]);
        continue;
      }
      if ($row_problems) {
        // Imported as typed; the block form flags them before saving.
        $warnings[] = (string) new TranslatableMarkup('Line @line: @list.', [
          '@line' => $row['line'],
          '@list' => Html::decodeEntities(implode('; ', $row_problems)),
        ]);
      }
      $v = $row['values'];
      if ($v['phone'] !== '') {
        $v['phone'] = StaffDirectoryPhone::format($v['phone']) ?? $v['phone'];
      }
      $rows[] = $v;
    }
    $current = count(array_filter($section[$list] ?? [], static fn ($d): bool => is_array($d) && !StaffDirectoryData::isEmptyItem($list, $d)));
    $max = (int) static::definition()['lists'][$list]['max'];
    return ImportBox::preview(static::importColumns(), $rows, $current, (string) ($section['bulk_mode'] ?? 'add'), $problems, $parsed['notes'], (string) new TranslatableMarkup('people'), $max, $warnings);
  }

  /**
   * People already in the block that the paste keeps (none when replacing).
   */
  public static function keptCount(array $section): int {
    if (($section['bulk_mode'] ?? 'add') === 'replace') {
      return 0;
    }
    return count(array_filter($section['people'] ?? [], static fn ($d): bool => is_array($d) && !StaffDirectoryData::isEmptyItem('people', $d)));
  }

  /**
   * Pasted rows that will become people (for the "at least 1 person" check).
   */
  public static function pendingCount(array $section, string $list): int {
    if ($list !== 'people') {
      return 0;
    }
    $rows = static::pastedRows($section)['rows'];
    return count(array_filter($rows, static fn (array $r): bool => $r['values']['first'] !== '' && $r['values']['last'] !== ''));
  }

  /**
   * Adds the pasted rows to the people.
   *
   * @return array{items: list<array<string, mixed>>, added: int, skipped: int[], over: int, first: int}
   *   The new people list, how many were added, the line numbers skipped
   *   (no first or last name), how many did not fit, and the index of the
   *   first added person.
   */
  public static function importRows(array $section, string $list = 'people'): array {
    $info = static::definition()['lists'][$list];
    $items = [];
    if (($section['bulk_mode'] ?? 'add') !== 'replace') {
      foreach ($section[$list] ?? [] as $d) {
        if (is_array($d) && !StaffDirectoryData::isEmptyItem($list, $d)) {
          $items[] = $d;
        }
      }
    }
    $start = count($items);
    $added = 0;
    $over = 0;
    $skipped = [];
    foreach (static::pastedRows($section)['rows'] as $row) {
      $v = $row['values'];
      if ($v['first'] === '' || $v['last'] === '') {
        $skipped[] = $row['line'];
        continue;
      }
      if (count($items) >= (int) $info['max']) {
        $over++;
        continue;
      }
      if ($v['phone'] !== '') {
        // Saved as 704-555-0123; anything else stays as typed and is flagged.
        $v['phone'] = StaffDirectoryPhone::format($v['phone']) ?? $v['phone'];
      }
      $items[] = $v + StaffDirectoryData::emptyItem($list);
      $added++;
    }
    if (!$items) {
      $items[] = StaffDirectoryData::emptyItem($list);
    }
    return ['items' => $items, 'added' => $added, 'skipped' => $skipped, 'over' => $over, 'first' => $start];
  }

  /**
   * The message after an import.
   */
  public static function importMessage(array $result): string {
    $parts = [];
    $parts[] = (string) \Drupal::translation()->formatPlural($result['added'], '1 person imported.', '@count people imported.');
    if ($result['skipped']) {
      $parts[] = (string) new \Drupal\Core\StringTranslation\PluralTranslatableMarkup(count($result['skipped']), 'Skipped line @lines: it needs a first and last name.', 'Skipped lines @lines: they need a first and last name.', ['@lines' => implode(', ', array_slice($result['skipped'], 0, 10))]);
    }
    if ($result['over']) {
      $parts[] = (string) new TranslatableMarkup('@n more did not fit: a block holds up to @max people.', ['@n' => $result['over'], '@max' => StaffDirectoryData::MAX_PEOPLE]);
    }
    if (!$result['added'] && !$result['skipped']) {
      $parts = [(string) new TranslatableMarkup('Nothing to import: choose a file or paste rows first.')];
    }
    return implode(' ', $parts);
  }

}
