<?php

declare(strict_types=1);

namespace Drupal\fee_schedule;

use Drupal\Component\Utility\Html;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\ImportBox;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\ByteSizeMarkup;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Fee schedule editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class FeeScheduleSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'A table of fees grouped by category, with the effective and last reviewed dates, a "Filter fees" box and a category filter. On phones each row becomes a labeled card. Add each fee below, or paste rows from Excel.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'dates' => [
          'title' => 'Dates',
          'open' => TRUE,
          'weight' => -40,
        ],
        // 1.5.0: fees entered in the block (up to 200) or read from a CSV
        // file (no limit).
        'data_source' => [
          'title' => 'Fee data',
          'open' => TRUE,
          'weight' => -30,
        ],
        'bulk' => [
          'title' => 'Import from Excel or CSV',
          'open' => FALSE,
          'weight' => -10,
        ],
        'tools' => [
          'title' => 'Filters, sorting and print',
          'open' => FALSE,
          'weight' => 20,
        ],
        'links' => [
          'title' => 'Note and links',
          'open' => FALSE,
          'weight' => 30,
        ],
        'display' => [
          'title' => 'Colors and background',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      // The six shared heading fields (meck_component_base), then this
      // component's own fields.
      'section' => Heading::specFields('intro', ['maxlength' => 150]) + [
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 500,
          'description' => 'Plain text, shown under the heading. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'effective' => [
          'type' => 'date',
          'title' => 'Effective date',
          'required' => TRUE,
          'description' => 'The date these fees took (or take) effect.',
          'group' => 'dates',
        ],
        'reviewed' => [
          'type' => 'date',
          'title' => 'Last reviewed',
          'required' => TRUE,
          'description' => 'When someone last checked every fee. Editors see a reminder after 12 months.',
          'group' => 'dates',
        ],
        'effective_text' => [
          'type' => 'text',
          'title' => 'Fees effective line (optional)',
          'maxlength' => 80,
          'description' => 'For example "November 2026". Shown under the table and at the end of the printout as "Fees effective November 2026." Leave empty for no line.',
          'group' => 'dates',
        ],
        'reviewed_by' => [
          'type' => 'text',
          'title' => 'Reviewed by (optional)',
          'maxlength' => 120,
          'description' => 'The office that keeps these fees, for example "Budget Office". Shown as "Last reviewed: DATE by OFFICE".',
          'group' => 'dates',
        ],
        'source' => [
          'type' => 'radios',
          'title' => 'Where the fees come from',
          'options' => [
            'block' => 'Entered in this block (up to 200 fees)',
            'file' => 'A CSV file (any number of fees)',
          ],
          'default' => 'block',
          'description' => 'A CSV file suits a long schedule kept in a spreadsheet. Its first row names the columns: Code, Description, Cost, Program, Service area (also Unit and Notes); Description and Cost are required. Rows show in the file\'s order.',
          'group' => 'data_source',
        ],
        'data_file' => [
          'type' => 'media',
          'media_kind' => 'document',
          'title' => 'Fee data file (CSV)',
          'description' => 'A .csv Document in the Media Library (in Excel: File > Save As > "CSV UTF-8"). To change it later, use Download current CSV and Replace document, or Edit rows.',
          'group' => 'data_source',
        ],
        'service_heading' => [
          'type' => 'text',
          'title' => 'Service column heading (optional)',
          'maxlength' => 60,
          'description' => 'For example "Treatment or service". Empty: "Service".',
          'group' => 'data_source',
        ],
        'fee_heading' => [
          'type' => 'text',
          'title' => 'Fee column heading (optional)',
          'maxlength' => 60,
          'description' => 'For example "FY 27 fee". Empty: "Fee".',
          'group' => 'data_source',
        ],
        'show_filter' => [
          'type' => 'checkbox',
          'title' => 'Show the "Filter fees" box',
          'default' => TRUE,
          'description' => 'Shows only the rows that contain every typed word. Needs JavaScript; without it the whole table shows.',
          'group' => 'tools',
        ],
        'filter_label' => [
          'type' => 'text',
          'title' => 'Filter box label',
          'maxlength' => 60,
          'default' => 'Filter fees',
          'group' => 'tools',
        ],
        'filter_hint' => [
          'type' => 'text',
          'title' => 'Filter box hint',
          'maxlength' => 200,
          'default' => 'Filters this table only. Try “permit” or “copy”.',
          'description' => 'Say that this is not a site search.',
          'group' => 'tools',
        ],
        'show_category' => [
          'type' => 'checkbox',
          'title' => 'Show the category filter',
          'default' => TRUE,
          'description' => 'A "Category" drop-down. Shown when the rows have 2 or more categories.',
          'group' => 'tools',
        ],
        'sortable' => [
          'type' => 'checkbox',
          'title' => 'Let visitors sort the table',
          'default' => TRUE,
          // Blocks saved before 1.1.0 have no value; they get the default.
          'default_if_missing' => TRUE,
          'description' => 'The Service, Fee and Unit column headings become sort buttons (Fee sorts by amount). Rows are sorted inside each category. On narrow screens a "Sort by" drop-down is shown instead.',
          'group' => 'tools',
        ],
        'show_print' => [
          'type' => 'checkbox',
          'title' => 'Show a "Print" button',
          'default' => TRUE,
          'default_if_missing' => TRUE,
          'description' => 'Prints the whole table (every row, even when filtered) with the column headings repeated on each page.',
          'group' => 'tools',
        ],
        'print_org' => [
          'type' => 'text',
          'title' => 'Printout: line above the title (optional)',
          'maxlength' => 120,
          'description' => 'For example "Mecklenburg County Public Health". Shown only on paper.',
          'group' => 'tools',
        ],
        'print_count' => [
          'type' => 'checkbox',
          'title' => 'Printout: say how many fees and the date printed',
          'default' => TRUE,
          'description' => 'Adds "Complete schedule — all 472 fees." and "Printed December 11, 2026." under the title on paper.',
          'group' => 'tools',
        ],
        'none_text' => [
          'type' => 'text',
          'title' => 'No match message',
          'maxlength' => 200,
          'default' => 'No fees match. Check the spelling or choose “All categories.”',
          'description' => 'Followed by the contact link below, when there is one.',
          'group' => 'tools',
        ],
        'note' => [
          'type' => 'textarea',
          'title' => 'Note under the table (optional)',
          'rows' => 2,
          'maxlength' => 500,
          'default' => 'Fees may change. The adopted fee schedule is the official source.',
          'group' => 'links',
        ],
        'doc_text' => [
          'type' => 'text',
          'title' => 'Official document link text (optional)',
          'maxlength' => 120,
          'default' => 'Adopted fee schedule (PDF)',
          'description' => 'Say the file type, for example "(PDF)".',
          'group' => 'links',
        ],
        'doc_url' => [
          'type' => 'url',
          'title' => 'Official document link (optional)',
          'maxlength' => 2048,
          'description' => 'For example the adopted fee schedule PDF. Leave empty for no link.',
          'group' => 'links',
        ],
        'contact_text' => [
          'type' => 'text',
          'title' => 'Contact link text (optional)',
          'maxlength' => 120,
          'default' => 'Contact the office about a fee',
          'group' => 'links',
        ],
        'contact_url' => [
          'type' => 'url',
          'title' => 'Contact link (optional)',
          'maxlength' => 2048,
          'description' => 'Pick a page, or paste a full web address.',
          'group' => 'links',
        ],
        // 1.3.2: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'button_color' => DisplayOptions::buttonColorField([
          'title' => 'Button color',
          'default' => '',
          'description' => 'For the contact button and the Clear button. Only colors that keep the text easy to read are listed.',
          'group' => 'display',
        ]),
        // 1.3.2: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
        // 1.3.0: the shared "Import from Excel or CSV" group
        // (meck_component_base ImportBox): file or paste, Sheet, "First row
        // is headings", Preview, Add or Replace, Import.
        'bulk' => [
          'type' => 'textarea',
          'title' => 'Or paste cells',
          'rows' => 6,
          'maxlength' => 50000,
          'description' => 'One fee per line: Category, Service, Fee, Unit, Notes. Copy the cells in Excel and paste them here (or comma-separated lines). Choosing a file fills this box. Only plain text is kept.',
          'group' => 'bulk',
        ],
        'bulk_headings' => [
          'type' => 'checkbox',
          'title' => 'First row is headings',
          'default' => TRUE,
          'description' => 'Skips the first row and matches columns by their headings (Category, Service, Fee, Unit, Notes). Unchecked: columns are read in that order.',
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
      ],
      'lists' => [
        'fees' => [
          'label' => 'Fee',
          'plural' => 'Fees',
          'min' => 1,
          'max' => 200,
          'min_used' => 1,
          'fields' => [
            'category' => [
              'type' => 'text',
              'title' => 'Category (optional)',
              'maxlength' => 100,
              'description' => 'For example "Permits". Type it the same way for every fee in the category; rows are grouped by it, in the order categories first appear.',
            ],
            'service' => [
              'type' => 'text',
              'title' => 'Service',
              'maxlength' => 200,
              'required' => TRUE,
              'description' => 'For example "Residential building permit".',
            ],
            'fee' => [
              'type' => 'text',
              'title' => 'Fee',
              'maxlength' => 60,
              'required' => TRUE,
              'description' => 'For example "$24.00", "$0.25 per page" or "No fee".',
            ],
            'unit' => [
              'type' => 'text',
              'title' => 'Unit (optional)',
              'maxlength' => 80,
              'description' => 'For example "per page", "each" or "per hour".',
            ],
            'notes' => [
              'type' => 'text',
              'title' => 'Notes (optional)',
              'maxlength' => 300,
              'description' => 'For example "Waived for seniors 65 and older".',
            ],
          ],
          'summary' => [
            'category',
            'service',
            'fee',
          ],
          'summary_join' => ' – ',
          'weight' => 0,
          'description' => 'Up to 200 fees. Rows show in this order, grouped by category.',
        ],
      ],
      'import' => [
        'field' => 'bulk',
        'headings' => 'bulk_headings',
        'mode' => 'bulk_mode',
        'list' => 'fees',
        'button' => 'Import',
        'preview' => 'Preview',
        'plural' => 'fees',
        'template' => self::TEMPLATE,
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
    if (($section['source'] ?? 'block') === 'file') {
      // 1.5.0: a CSV file instead of the fees list.
      if (trim((string) ($section['data_file'] ?? '')) === '') {
        $errors['section.data_file'] = new TranslatableMarkup('Fee data file (CSV): choose the .csv document, or choose "Entered in this block".');
      }
      else {
        $read = FeeScheduleCsv::read(FeeScheduleData::loadMedia((string) $section['data_file']));
        if ($read['error'] !== '') {
          $errors['section.data_file'] = new TranslatableMarkup('Fee data file (CSV): @error', ['@error' => $read['error']]);
        }
        elseif (!$read['rows']) {
          $errors['section.data_file'] = new TranslatableMarkup('Fee data file (CSV): the file has no fees under its heading row.');
        }
      }
    }
    $parsed = static::pastedRows($section);
    if ($parsed['rows']) {
      $problems = [];
      foreach ($parsed['rows'] as $row) {
        $v = $row['values'];
        if ($v['service'] === '' || $v['fee'] === '') {
          $problems[] = (string) new TranslatableMarkup('line @line needs a service and a fee (columns 2 and 3)', ['@line' => $row['line']]);
        }
      }
      $max = (int) static::definition()['lists']['fees']['max'];
      $total = static::keptCount($section) + count($parsed['rows']);
      if ($total > $max) {
        $problems[] = (string) new TranslatableMarkup('that makes @n fees, and a block holds up to @max (use a second block)', ['@n' => $total, '@max' => $max]);
      }
      if ($problems) {
        $more = count($problems) > 6 ? ' …' : '';
        $errors['section.bulk'] = new TranslatableMarkup('Pasted fees: @list@more. Fix those lines or delete them, then save again.', ['@list' => implode('; ', array_slice($problems, 0, 6)), '@more' => $more]);
      }
    }
    foreach ([['doc_url', 'doc_text', 'official document'], ['contact_url', 'contact_text', 'contact']] as [$url, $text, $what]) {
      if (trim((string) ($section[$url] ?? '')) !== '' && trim((string) ($section[$text] ?? '')) === '') {
        $errors["section.$text"] = new TranslatableMarkup('Add the @what link text, or clear the @what link.', ['@what' => $what]);
      }
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($section['reviewed'] ?? '')) && $section['reviewed'] > date('Y-m-d', strtotime('+1 day'))) {
      $errors['section.reviewed'] = new TranslatableMarkup('Last reviewed cannot be in the future.');
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
    // 1.5.0: show the fees list and the import group for "Entered in this
    // block", and the file picker and file tools for "A CSV file".
    $parents = $element['#parents'] ?? [];
    if (!$parents || !isset($element['data_source']['source'])) {
      return;
    }
    $name = array_shift($parents) . implode('', array_map(static fn ($p): string => '[' . $p . ']', array_merge($parents, ['data_source', 'source'])));
    $block = ['visible' => [':input[name="' . $name . '"]' => ['value' => 'block']]];
    $file = ['visible' => [':input[name="' . $name . '"]' => ['value' => 'file']]];
    foreach (['fees', 'bulk'] as $key) {
      if (isset($element[$key])) {
        $element[$key]['#states'] = $block;
      }
    }
    foreach (['data_file', 'service_heading', 'fee_heading'] as $key) {
      if (isset($element['data_source'][$key])) {
        $element['data_source'][$key]['#states'] = $file;
      }
    }
    $element['data_source']['file_tools'] = static::fileTools($section) + [
      '#weight' => ($element['data_source']['data_file']['#weight'] ?? 0) + 0.5,
      '#states' => $file,
    ];
  }

  /**
   * The saved fee file: rows read, Download current CSV, Edit rows and the
   * file check (1.5.0).
   */
  public static function fileTools(array $section): array {
    $box = [
      '#type' => 'container',
      '#attributes' => ['class' => ['fee-builder__file']],
    ];
    $media = FeeScheduleData::loadMedia((string) ($section['data_file'] ?? ''));
    if ($media === NULL) {
      $box['none'] = [
        '#markup' => '<p class="mk-builder__help">' . new TranslatableMarkup('Choose the .csv file, then Update. The download link, Edit rows and the file check show here after that.') . '</p>',
      ];
      return $box;
    }
    $read = FeeScheduleCsv::read($media);
    $box['#cache']['tags'] = $media->getCacheTags();
    if ($read['error'] !== '') {
      $box['error'] = [
        '#markup' => '<p class="fee-builder__file-error">' . Html::escape($read['error']) . '</p>',
      ];
      return $box;
    }
    $file = $read['file'];
    $box['status'] = [
      '#markup' => '<p class="fee-builder__file-status">' . new TranslatableMarkup('%name: @count fees read.', ['%name' => $file->getFilename(), '@count' => count($read['rows'])]) . '</p>',
    ];
    $links = [];
    $links[] = Link::fromTextAndUrl(new TranslatableMarkup('Download current CSV'), Url::fromRoute('fee_schedule.download', ['media' => $media->id()], ['attributes' => ['class' => ['meck-button', 'meck-button--solid', 'meck-button--blue', 'fee-builder__btn']]]))->toRenderable();
    $edit = Url::fromRoute('fee_schedule.rows', ['media' => $media->id()], [
      'attributes' => ['class' => ['meck-button', 'meck-button--white', 'meck-button--blue', 'fee-builder__btn'], 'target' => '_blank'],
    ]);
    if ($edit->access()) {
      $links[] = Link::fromTextAndUrl(new TranslatableMarkup('Edit rows (opens in a new tab)'), $edit)->toRenderable();
    }
    $box['links'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['fee-builder__file-links']],
    ] + $links;
    $box['how'] = [
      '#markup' => '<p class="mk-builder__help">' . new TranslatableMarkup('A few changes: Edit rows, then Save new version. Many changes: Download current CSV, edit it in Excel, save it as "CSV UTF-8", then use Replace document above. Either way the page shows the new fees after you save this block (and publish the page).') . '</p>',
    ];
    $box['check'] = static::checkList(FeeScheduleCsv::check($read['rows'], $read['lines']), $read['over']);
    return $box;
  }

  /**
   * The file check as a render array.
   *
   * @param string[] $issues
   *   Messages from FeeScheduleCsv::check().
   */
  public static function checkList(array $issues, int $over = 0): array {
    if ($over > 0) {
      array_unshift($issues, (string) new TranslatableMarkup('@n rows after the first @max were left out.', ['@n' => $over, '@max' => FeeScheduleCsv::MAX_ROWS]));
    }
    if (!$issues) {
      return ['#markup' => '<p class="fee-builder__check-ok">' . new TranslatableMarkup('File check: no problems found.') . '</p>'];
    }
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['fee-builder__check']],
      'title' => [
        '#markup' => '<p class="fee-builder__check-title"><strong>' . \Drupal::translation()->formatPlural(count($issues), 'File check: 1 row to look at', 'File check: @count rows to look at') . '</strong> ' . new TranslatableMarkup('(warnings only; they do not stop a save)') . '</p>',
      ],
      'list' => [
        '#theme' => 'item_list',
        '#items' => array_map(static fn (string $m): array => ['#plain_text' => $m], $issues),
      ],
    ];
  }

  /**
   * Editor notes for the Layout Builder preview.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes; visitors do not see them.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $section['reviewed']) && $section['reviewed'] < date('Y-m-d', strtotime('-12 months'))) {
      $notes[] = new TranslatableMarkup('Editor note: these fees were last reviewed more than 12 months ago (@d). Check every fee, then update Last reviewed. Visitors do not see this note.', ['@d' => $section['reviewed']]);
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $section['effective']) && $section['effective'] > date('Y-m-d')) {
      $notes[] = new TranslatableMarkup('Editor note: the effective date (@d) is in the future. Visitors see these fees now; say so in the intro, or publish this block on that date. Visitors do not see this note.', ['@d' => $section['effective']]);
    }
    $fees = array_filter($section['fees'] ?? [], static fn (array $d): bool => !FeeScheduleData::isEmptyItem('fees', $d));
    $cats = [];
    foreach ($fees as $d) {
      $c = trim((string) $d['category']);
      if ($c !== '') {
        $cats[mb_strtolower($c)][$c] = TRUE;
      }
    }
    foreach ($cats as $variants) {
      if (count($variants) > 1) {
        $notes[] = new TranslatableMarkup('Editor note: a category is typed in different ways (@v). They are grouped under the first one. Visitors do not see this note.', ['@v' => implode(', ', array_keys($variants))]);
      }
    }
    $nocat = array_filter($fees, static fn (array $d): bool => trim((string) $d['category']) === '');
    if ($cats && $nocat) {
      $notes[] = new TranslatableMarkup('Editor note: @n fee(s) have no category, so they show under "Other fees". Visitors do not see this note.', ['@n' => count($nocat)]);
    }
    return $notes;
  }

  /**
   * Columns of a pasted row, in order.
   */
  public const COLUMNS = ['category', 'service', 'fee', 'unit', 'notes'];

  /**
   * Import columns with their heading patterns (meck_component_base ImportBox).
   */
  public static function importColumns(): array {
    $fields = static::definition()['lists']['fees']['fields'];
    $columns = [
      'category' => ['label' => 'Category', 'match' => '/categor|^type$|^group$|^section$|^department$|^division$/i'],
      'service' => ['label' => 'Service', 'match' => '/service|^item|^description$|^name$/i', 'required' => TRUE],
      'fee' => ['label' => 'Fee', 'match' => '/fee|amount|cost|price|charge|rate/i', 'required' => TRUE],
      'unit' => ['label' => 'Unit', 'match' => '/^unit|^per$|^basis$/i'],
      'notes' => ['label' => 'Notes', 'match' => '/note|comment|remark|detail/i'],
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
   * template's untouched sample row is skipped (1.4.4).
   *
   * @return array{rows: list<array{line: int, values: array<string, string>}>, header: bool, notes: string[], sample: int}
   *   The rows with their line numbers, whether a header row was skipped,
   *   notes for the preview and how many sample rows were skipped.
   */
  public static function parseRows(string $text, bool $headings = TRUE): array {
    $parsed = ImportBox::parse($text, $headings, static::importColumns());
    $rows = [];
    $sample = 0;
    foreach ($parsed['rows'] as $row) {
      if (static::isSample($row['values'])) {
        $sample++;
        $parsed['notes'][] = (string) new TranslatableMarkup("The template's sample row (EXAMPLE Residential building permit) was skipped.");
        continue;
      }
      $rows[] = $row;
    }
    return ['rows' => $rows, 'header' => $parsed['header'], 'notes' => $parsed['notes'], 'sample' => $sample];
  }

  /**
   * The template's sample row; skipped when it is left as it is.
   *
   * 1.4.4: assets/fee-schedule-import-template.xlsx, Fees sheet, row 2.
   */
  public const SAMPLE = [
    'category' => 'EXAMPLE Permits',
    'service' => 'EXAMPLE Residential building permit',
    'fee' => '$24.00',
    'unit' => 'per permit',
    'notes' => 'EXAMPLE Plus plan review',
  ];

  /**
   * The import template, relative to the module folder.
   */
  public const TEMPLATE = 'assets/fee-schedule-import-template.xlsx';

  /**
   * The "Download template (.xlsx)" link, with the file type and size.
   *
   * 1.4.4: the link text says what it is ("Download template (.xlsx)"),
   * followed in the same link by "Excel workbook, N KB", so the type and
   * size are part of its accessible name; a short line says what is in it.
   *
   * @return array<string, mixed>
   *   A render array (a paragraph with the link and its description).
   */
  public static function templateLink(): array {
    $path = \Drupal::service('extension.list.module')->getPath('fee_schedule') . '/' . self::TEMPLATE;
    $size = is_file($path) ? (int) filesize($path) : 0;
    $meta = $size > 0
      ? new TranslatableMarkup('Excel workbook, @size', ['@size' => ByteSizeMarkup::create($size)])
      : new TranslatableMarkup('Excel workbook');
    return [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['meck-import__template', 'fee-import__template']],
      'link' => [
        '#type' => 'html_tag',
        '#tag' => 'a',
        '#attributes' => [
          'href' => \Drupal::service('file_url_generator')->generateString($path),
          'download' => basename(self::TEMPLATE),
          'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
          'data-fee-template' => '',
        ],
        'text' => ['#plain_text' => (string) new TranslatableMarkup('Download template (.xlsx)')],
        'meta' => [
          '#type' => 'html_tag',
          '#tag' => 'span',
          '#value' => ', ' . $meta,
          '#attributes' => ['class' => ['meck-import__file-meta']],
        ],
      ],
      'about' => [
        '#type' => 'html_tag',
        '#tag' => 'span',
        '#value' => ' ' . new TranslatableMarkup('A Fees sheet (Category, Service, Fee, Unit, Notes) with one sample row that is skipped if you leave it unchanged, and an Instructions sheet.'),
        '#attributes' => ['class' => ['meck-import__template-about']],
      ],
    ];
  }

  /**
   * TRUE for the template's untouched sample row (every column unchanged).
   *
   * Case and extra spaces are ignored; any other change imports the row.
   */
  public static function isSample(array $values): bool {
    foreach (self::SAMPLE as $k => $v) {
      $value = preg_replace('/\s+/u', ' ', trim((string) ($values[$k] ?? ''))) ?? '';
      if (mb_strtolower($value) !== mb_strtolower($v)) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * The rows of the paste box, as the block's settings say to read them.
   */
  public static function pastedRows(array $section): array {
    return static::parseRows((string) ($section['bulk'] ?? ''), !array_key_exists('bulk_headings', $section) || !empty($section['bulk_headings']));
  }

  /**
   * Fees already in the block that the paste keeps (none when replacing).
   */
  public static function keptCount(array $section): int {
    if (($section['bulk_mode'] ?? 'add') === 'replace') {
      return 0;
    }
    return count(array_filter($section['fees'] ?? [], static fn ($d): bool => is_array($d) && !FeeScheduleData::isEmptyItem('fees', $d)));
  }

  /**
   * Pasted rows that will become fees (for the "at least 1 fee" check).
   */
  public static function pendingCount(array $section, string $list): int {
    if ($list !== 'fees') {
      return 0;
    }
    $rows = static::pastedRows($section)['rows'];
    return count(array_filter($rows, static fn (array $r): bool => $r['values']['service'] !== '' && $r['values']['fee'] !== ''));
  }

  /**
   * Adds the pasted rows to the fees.
   *
   * @return array{items: list<array<string, mixed>>, added: int, skipped: int[], over: int, first: int, sample: int}
   *   The new fee list, how many were added, the line numbers skipped (no
   *   service or fee), how many did not fit, the index of the first added
   *   fee, and how many untouched template sample rows were skipped.
   */
  public static function importRows(array $section, string $list = 'fees'): array {
    $info = static::definition()['lists'][$list];
    $items = [];
    if (($section['bulk_mode'] ?? 'add') !== 'replace') {
      foreach ($section[$list] ?? [] as $d) {
        if (is_array($d) && !FeeScheduleData::isEmptyItem($list, $d)) {
          $items[] = $d;
        }
      }
    }
    $start = count($items);
    $added = 0;
    $over = 0;
    $skipped = [];
    $parsed = static::pastedRows($section);
    foreach ($parsed['rows'] as $row) {
      $v = $row['values'];
      if ($v['service'] === '' || $v['fee'] === '') {
        $skipped[] = $row['line'];
        continue;
      }
      if (count($items) >= (int) $info['max']) {
        $over++;
        continue;
      }
      $items[] = $v + FeeScheduleData::emptyItem($list);
      $added++;
    }
    // Only the untouched template sample row: "Replace" keeps the current
    // fees instead of emptying the list.
    if (!$added && !empty($parsed['sample']) && ($section['bulk_mode'] ?? 'add') === 'replace') {
      foreach ($section[$list] ?? [] as $d) {
        if (is_array($d) && !FeeScheduleData::isEmptyItem($list, $d)) {
          $items[] = $d;
        }
      }
    }
    if (!$items) {
      $items[] = FeeScheduleData::emptyItem($list);
    }
    return [
      'items' => $items,
      'added' => $added,
      'skipped' => $skipped,
      'over' => $over,
      'first' => $start,
      'sample' => (int) ($parsed['sample'] ?? 0),
    ];
  }

  /**
   * One fee as a summary line: "Permits: Residential building permit, $24.00".
   */
  public static function itemSummary(array $item): string {
    $service = trim((string) ($item['service'] ?? ''));
    $fee = trim((string) ($item['fee'] ?? ''));
    $category = trim((string) ($item['category'] ?? ''));
    if ($service === '' && $fee === '') {
      return '';
    }
    $line = $service . ($service !== '' && $fee !== '' ? ', ' : '') . $fee;
    $line = $category !== '' ? $category . ': ' . $line : $line;
    return mb_strimwidth($line, 0, 90, '…');
  }

  /**
   * The "Preview" of the import group: count, skipped lines, first rows.
   */
  public static function importPreview(array $section, string $list = 'fees'): array {
    $parsed = static::pastedRows($section);
    $rows = [];
    $problems = [];
    foreach ($parsed['rows'] as $row) {
      $v = $row['values'];
      if ($v['service'] === '' || $v['fee'] === '') {
        $problems[] = (string) new TranslatableMarkup('Line @line: it needs a service and a fee.', ['@line' => $row['line']]);
        continue;
      }
      $rows[] = $v;
    }
    $current = count(array_filter($section[$list] ?? [], static fn ($d): bool => is_array($d) && !FeeScheduleData::isEmptyItem($list, $d)));
    $max = (int) static::definition()['lists'][$list]['max'];
    return ImportBox::preview(static::importColumns(), $rows, $current, (string) ($section['bulk_mode'] ?? 'add'), $problems, $parsed['notes'], (string) new TranslatableMarkup('fees'), $max);
  }

  /**
   * The message after an import.
   */
  public static function importMessage(array $result): string {
    $parts = [];
    $parts[] = (string) \Drupal::translation()->formatPlural($result['added'], '1 fee imported.', '@count fees imported.');
    if ($result['skipped']) {
      $parts[] = (string) new \Drupal\Core\StringTranslation\PluralTranslatableMarkup(count($result['skipped']), 'Skipped line @lines: it needs a service and a fee.', 'Skipped lines @lines: they need a service and a fee.', ['@lines' => implode(', ', array_slice($result['skipped'], 0, 10))]);
    }
    if ($result['over']) {
      $parts[] = (string) new TranslatableMarkup('@n more did not fit: a block holds up to 200 fees.', ['@n' => $result['over']]);
    }
    if (!empty($result['sample'])) {
      $parts[] = (string) new TranslatableMarkup("The template's sample row was skipped.");
    }
    if (!$result['added'] && !$result['skipped']) {
      $parts = [(string) (empty($result['sample'])
        ? new TranslatableMarkup('Nothing to import: choose a file or paste rows first.')
        : new TranslatableMarkup("Nothing to import: only the template's sample row was found, and it is skipped while it is unchanged. Add your fees below it, or change it."))];
    }
    return implode(' ', $parts);
  }

}
