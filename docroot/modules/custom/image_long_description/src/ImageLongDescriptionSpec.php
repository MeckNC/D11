<?php

declare(strict_types=1);

namespace Drupal\image_long_description;

use Drupal\meck_component_base\ImportBox;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Image with long description editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields.
 */
final class ImageLongDescriptionSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'For charts, maps, diagrams and infographics. Keep the alt text short and put everything the image shows in the long description, so people who cannot see it get the same information.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'picture' => [
          'title' => 'Image',
          'open' => TRUE,
          'weight' => -40,
        ],
        'longdesc' => [
          'title' => 'Long description',
          'open' => TRUE,
          'weight' => -30,
        ],
        'table' => [
          'title' => 'Data table (optional)',
          'open' => FALSE,
          'weight' => -20,
        ],
        'display' => [
          'title' => 'Display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      // The six shared heading fields (meck_component_base), then this
      // component's own fields.
      'section' => Heading::specFields('intro', ['maxlength' => 150]) + [
        'tag' => [
          'type' => 'text',
          'title' => 'Tag next to the title (optional)',
          'description' => 'A short label such as "Example data".',
          'maxlength' => 40,
          'size' => 30,
          'group' => 'intro',
        ],
        'summary' => [
          'type' => 'formatted',
          'title' => 'Intro (optional)',
          'rows' => 3,
          'group' => 'intro',
        ],
        'image' => [
          'type' => 'media',
          'title' => 'Image',
          'required' => TRUE,
          'group' => 'picture',
        ],
        'figure_title' => [
          'type' => 'text',
          'title' => 'Image title (optional)',
          'description' => 'Shown above the image as a heading, for example "Library visits, 2022 to 2026".',
          'maxlength' => 150,
          'group' => 'picture',
        ],
        // 1.1.6: the shared "Alternative text" choice. No Decorative: the
        // image is the content here.
        'alt_mode' => [
          'type' => 'radios',
          'title' => 'Alternative text',
          'options' => [
            'media' => "Use the image's own alt text",
            'custom' => 'Write alt text for this block only',
          ],
          'default' => 'media',
          'description' => 'For a chart or map, write a short alt text that says the full description follows.',
          'group' => 'picture',
        ],
        'alt' => [
          'type' => 'text',
          'title' => 'Alt text for this block',
          'description' => 'Say what the image is and its main point, and that the full description follows. For example: "Bar chart: library visits rose each year from 2022 to 2026. Full description below."',
          'maxlength' => 300,
          'group' => 'picture',
        ],
        'caption' => [
          'type' => 'text',
          'title' => 'Caption (optional)',
          'description' => 'For example the figure number and the source of the data.',
          'maxlength' => 400,
          'group' => 'picture',
        ],
        'desc_label' => [
          'type' => 'text',
          'title' => 'Button text',
          'default' => 'Text description of this image',
          'required' => TRUE,
          'description' => 'The text people select to open the description, for example "Text description of this chart".',
          'maxlength' => 100,
          'group' => 'longdesc',
        ],
        'description' => [
          'type' => 'formatted',
          'title' => 'Long description',
          'required' => TRUE,
          'rows' => 6,
          'description' => 'Describe everything the image shows: the trend, the key numbers and what they mean. Use headings and lists for long descriptions.',
          'group' => 'longdesc',
        ],
        'open' => [
          'type' => 'checkbox',
          'title' => 'Show the description open when the page loads',
          'default' => FALSE,
          'group' => 'longdesc',
        ],
        'table_caption' => [
          'type' => 'text',
          'title' => 'Table title',
          'description' => 'Required when there is table data, for example "Library visits by fiscal year".',
          'maxlength' => 150,
          'group' => 'table',
        ],
        'table_data' => [
          'type' => 'textarea',
          'title' => 'Table data: or paste cells',
          'rows' => 8,
          'maxlength' => 10000,
          'description' => 'Copy the cells in Excel or Google Sheets and paste them here, or choose a file above. The first row is the column headings and the first column labels each row. Number columns are right-aligned. Tables saved before with | between cells keep working.',
          'group' => 'table',
        ],
        'note' => [
          'type' => 'text',
          'title' => 'Footnote (optional)',
          'maxlength' => 255,
          'group' => 'display',
        ],
        // 1.1.8: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
        // 1.1.8: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'accent' => ComponentColors::specField('accent', [
          'title' => 'Accent color',
          'default' => 'primary-color-purple',
          'description' => 'Color of the bars and borders.',
          'group' => 'display',
        ], FALSE, [
          'primary-color-purple',
          'primary-color-teal',
          'primary-color-poppy-red',
          'primary-color-poppy-red-adjusted',
        ]),
      ],
      'lists' => [],
    ];
  }

  /**
   * Most table rows and columns allowed.
   */
  const TABLE_MAX_ROWS = 100;
  const TABLE_MAX_COLS = 10;

  /**
   * Parses the table data into rows of trimmed cells.
   *
   * 1.1.6: cells pasted from a spreadsheet (tab-separated, also what the
   * shared file chooser writes) or CSV lines. Text with "|" between cells
   * (the format before 1.1.6) still works, so saved blocks need no update.
   *
   * @return string[][]
   *   Rows (the first is the header row). Empty lines are skipped.
   */
  public static function parseTable(string $data): array {
    $rows = [];
    $data = str_replace(["\u{00A0}", "\u{FEFF}"], [' ', ''], $data);
    $tabs = str_contains($data, "\t");
    $pipes = !$tabs && str_contains($data, '|');
    foreach (preg_split('/\R/u', $data) as $line) {
      if (trim($line) === '') {
        continue;
      }
      if ($tabs) {
        $cells = explode("\t", rtrim($line, "\t"));
      }
      elseif ($pipes) {
        $cells = explode('|', trim(trim($line), '|'));
      }
      else {
        $cells = str_getcsv($line, ',', '"', '');
      }
      $rows[] = array_map(static fn ($c): string => trim(strip_tags((string) $c)), $cells);
    }
    return $rows;
  }

  /**
   * Extra validation.
   */
  public static function validate(array $section): array {
    $errors = [];
    // Shared "Alternative text": no alt anywhere is an error.
    if (($section['image'] ?? '') !== '' && TRUE) {
      $alt_error = AltText::error((string) ($section['alt_mode'] ?? ''), (string) ($section['alt'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $section['image'])), TRUE);
      if ($alt_error) {
        $errors['section.alt_mode'] = $alt_error;
      }
    }
    $rows = static::parseTable($section['table_data']);
    if ($rows) {
      $cols = count($rows[0]);
      if (count($rows) < 2) {
        $errors['section.table_data'] = new TranslatableMarkup('Table data: add the column headings line and at least one row.');
      }
      elseif ($cols < 2 || $cols > static::TABLE_MAX_COLS) {
        $errors['section.table_data'] = new TranslatableMarkup('Table data: use 2 to @max columns.', ['@max' => static::TABLE_MAX_COLS]);
      }
      elseif (count($rows) - 1 > static::TABLE_MAX_ROWS) {
        $errors['section.table_data'] = new TranslatableMarkup('Table data: use @max rows or fewer.', ['@max' => static::TABLE_MAX_ROWS]);
      }
      else {
        foreach ($rows as $i => $row) {
          if (count($row) !== $cols) {
            $errors['section.table_data'] = new TranslatableMarkup('Table data, line @n: it has @got cells but the headings line has @cols.', [
              '@n' => $i + 1,
              '@got' => count($row),
              '@cols' => $cols,
            ]);
            break;
          }
          if (in_array('', $i === 0 ? $row : [$row[0]], TRUE)) {
            $errors['section.table_data'] = new TranslatableMarkup('Table data, line @n: every column heading and row label needs text.', ['@n' => $i + 1]);
            break;
          }
        }
      }
      if (trim($section['table_caption']) === '') {
        $errors['section.table_caption'] = new TranslatableMarkup('Give the table a title.');
      }
    }
    elseif (trim($section['table_caption']) !== '') {
      $errors['section.table_data'] = new TranslatableMarkup('Add table data, or remove the table title.');
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
    // Shared "Alternative text": the image's own alt in the first label.
    if (isset($element['picture']['alt_mode'], $element['picture']['alt'])) {
      $picked = AltText::loadMedia((string) ($section['image'] ?? ''));
      AltText::decorate($element['picture']['alt_mode'], $element['picture']['alt'], AltText::mediaAlt($picked), implode('-', $element['#parents'] ?? []) . '-image', $picked !== NULL);
    }
    // 1.1.6: the shared file chooser (meck_component_base ImportBox) fills
    // the table data box from an .xlsx, .xls or .csv file in the browser.
    if (isset($element['table']['table_data'])) {
      $weight = (float) ($element['table']['table_data']['#weight'] ?? 0);
      $element['table']['table_file'] = ImportBox::fileChooser([], static::TABLE_MAX_ROWS, (string) new TranslatableMarkup('rows')) + ['#weight' => $weight - 0.5];
      $element['table']['table_data']['#attributes']['data-meck-import-paste'] = 'true';
    }
  }

  /**
   * Editor notes for the Layout Builder preview.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    if ($section['image'] !== '' && !ImageLongDescriptionData::loadMedia($section['image'])) {
      $notes[] = new TranslatableMarkup('Editor note: the selected image no longer exists, so only the description shows. Choose the image again. Visitors do not see this note.');
    }
    if ($section['alt_mode'] === 'custom' && mb_strlen(trim($section['alt'])) > 150) {
      $notes[] = new TranslatableMarkup('Editor note: the short alternative text is long. Keep it to a sentence or two and put the details in the long description. Visitors do not see this note.');
    }
    if ($section['image'] !== '' && $section['alt_mode'] === 'media') {
      $notes[] = new TranslatableMarkup("Editor note: the image uses its own alt text. For a chart or map, choose \"Write alt text for this block only\" and say that the full description follows. Visitors do not see this note.");
    }
    return $notes;
  }

}
