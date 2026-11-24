<?php

declare(strict_types=1);

namespace Drupal\budget_at_a_glance;

use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Budget at a glance editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class BudgetSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Enter the total and each category amount. Shares and bar lengths are worked out for you. Every bar has a text label with its share and amount, and the same numbers are in a data table.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'numbers' => [
          'title' => 'Fiscal year and total',
          'open' => TRUE,
          'weight' => -40,
        ],
        'chart' => [
          'title' => 'Chart and table',
          'open' => FALSE,
          'weight' => 40,
        ],
        'buttons' => [
          'title' => 'Buttons and display',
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
          'maxlength' => 600,
          'description' => 'Plain text. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'fiscal_year' => [
          'type' => 'text',
          'title' => 'Fiscal year',
          'maxlength' => 60,
          'size' => 30,
          'required' => TRUE,
          'default' => '',
          'description' => 'As it should read in a sentence, for example: fiscal year 2027 (FY2027). Shown as "Total budget, fiscal year 2027".',
          'group' => 'numbers',
        ],
        'units' => [
          'type' => 'select',
          'title' => 'Amounts are entered in',
          'options' => [
            '1' => 'Dollars (800000000)',
            '1000' => 'Thousands of dollars (800000)',
            '1000000' => 'Millions of dollars (800)',
          ],
          'default' => '1000000',
          'description' => 'Applies to the total and every category. You can paste amounts with $ and commas.',
          'group' => 'numbers',
        ],
        'total' => [
          'type' => 'text',
          'title' => 'Total budget (optional)',
          'maxlength' => 30,
          'size' => 20,
          'description' => 'Leave empty to add up the categories. When the categories do not cover the whole budget, enter the total; shares are a percent of this total.',
          'group' => 'numbers',
        ],
        'total_label' => [
          'type' => 'text',
          'title' => 'Total label',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Total budget',
          'group' => 'numbers',
        ],
        'format' => [
          'type' => 'select',
          'title' => 'Number style in the chart',
          'options' => [
            'short' => 'Short ($800M, $2.0B)',
            'full' => 'Full ($800,000,000)',
          ],
          'default' => 'short',
          'description' => 'The data table always shows full amounts. Screen readers hear "800 million dollars" for short amounts.',
          'group' => 'numbers',
        ],
        'chart_heading' => [
          'type' => 'text',
          'title' => 'Chart heading',
          'maxlength' => 120,
          'size' => 40,
          'default' => 'Spending by service area',
          'group' => 'chart',
        ],
        'column_label' => [
          'type' => 'text',
          'title' => 'Category column name',
          'maxlength' => 60,
          'size' => 30,
          'default' => 'Service area',
          'description' => 'The first column header of the data table.',
          'group' => 'chart',
        ],
        'summary' => [
          'type' => 'textarea',
          'title' => 'Chart summary (optional)',
          'rows' => 2,
          'maxlength' => 400,
          'description' => 'One or two sentences with the main point. Leave empty for an automatic one: "Education is the largest share at 40%."',
          'group' => 'chart',
        ],
        'sort' => [
          'type' => 'select',
          'title' => 'Order',
          'options' => [
            'desc' => 'Largest first',
            'manual' => 'As entered',
          ],
          'default' => 'desc',
          'group' => 'chart',
        ],
        'table' => [
          'type' => 'select',
          'title' => 'Data table',
          'options' => [
            'closed' => 'In a closed "Show the data as a table" section',
            'open' => 'In an open "Show the data as a table" section',
            'visible' => 'Always visible',
          ],
          'default' => 'closed',
          'description' => 'The chart already lists every name, share and amount as text; the table adds full amounts.',
          'group' => 'chart',
        ],
        'full_text' => [
          'type' => 'text',
          'title' => 'Full budget button link text',
          'maxlength' => 60,
          'size' => 30,
          'default' => 'Read the full budget',
          'group' => 'buttons',
        ],
        'full_url' => [
          'type' => 'url',
          'title' => 'Full budget link (optional)',
          'maxlength' => 2048,
          'description' => 'The full budget document or page. Starts with /, #, https://, http://. Leave empty for no button.',
          'group' => 'buttons',
        ],
        'csv' => [
          'type' => 'select',
          'title' => 'Data download',
          'options' => [
            'none' => 'No download',
            'auto' => 'Make a CSV file from the categories above',
            'url' => 'Link to a file I give below',
          ],
          'default' => 'none',
          'group' => 'buttons',
        ],
        'csv_url' => [
          'type' => 'url',
          'title' => 'Data file link',
          'maxlength' => 2048,
          'description' => 'The CSV or Excel file to download.',
          'group' => 'buttons',
        ],
        'csv_text' => [
          'type' => 'text',
          'title' => 'Data download text',
          'maxlength' => 60,
          'size' => 30,
          'default' => 'Download the data (CSV)',
          'group' => 'buttons',
        ],
        // 1.1.6: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'button_color' => DisplayOptions::buttonColorField([
          'title' => 'Button color',
          'default' => '',
          'description' => 'The full budget link uses the Primary button; the download uses the Secondary (outline) button. Only colors that keep the text easy to read are listed.',
          'group' => 'buttons',
        ]),
        // 1.1.6: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'buttons',
        ]),
        // 1.1.7: card top bar color (MeckNC Colors Addendum 17).
        CardBar::KEY => CardBar::field('buttons'),
      ],
      'lists' => [
        'categories' => [
          'label' => 'Category',
          'plural' => 'Categories',
          'min' => 1,
          'max' => 16,
          'min_used' => 2,
          'defaults' => [
            [
              'name' => '',
              'amount' => '',
              'pattern' => 'auto',
            ],
            [
              'name' => '',
              'amount' => '',
              'pattern' => 'auto',
            ],
          ],
          'fields' => [
            'name' => [
              'type' => 'text',
              'title' => 'Category',
              'maxlength' => 120,
              'required' => TRUE,
              'description' => 'For example: Public safety',
            ],
            'amount' => [
              'type' => 'text',
              'title' => 'Amount',
              'maxlength' => 30,
              'size' => 20,
              'required' => TRUE,
              'description' => 'In the unit chosen under "Amounts are entered in". For example: 240 or $240,000,000.',
            ],
            'pattern' => [
              'type' => 'select',
              'title' => 'Bar color',
              'options' => [
                '' => 'Automatic (next in order)',
                'p1' => 'Teal',
                'p2' => 'Purple',
                'p3' => 'Poppy red',
                'p4' => 'Adjusted cool gray',
                'p5' => 'Warm gray',
                'p6' => 'Light gray with dark hatch',
                'p7' => 'Green with dark hatch',
                'p8' => 'Light green with dark hatch',
              ],
              'default' => '',
              // 1.2.0: the MeckNC Colors picker (button + dialog) shows the
              // eight chart colors as its "Chart colors" group; values stay
              // p1-p8. Without meck_colors this stays the select.
              'color_role' => 'accent',
              'color_names' => [],
              'color_open' => FALSE,
              'color_empty_label' => 'Automatic (next in order)',
              'color_extra_title' => 'Chart colors',
              'color_extra' => [
                'p1' => 'Teal',
                'p2' => 'Purple',
                'p3' => 'Poppy red',
                'p4' => 'Adjusted cool gray',
                'p5' => 'Warm gray',
                'p6' => 'Light gray with dark hatch',
                'p7' => 'Green with dark hatch',
                'p8' => 'Light green with dark hatch',
              ],
              'color_extra_swatches' => [
                'p1' => ['hex' => '#00768a'],
                'p2' => ['hex' => '#211746'],
                'p3' => ['hex' => '#ef3e3d'],
                'p4' => ['hex' => '#5d594d'],
                'p5' => ['hex' => '#8e8b82'],
                'p6' => ['hex' => '#aeaca6', 'pattern' => '#211746'],
                'p7' => ['hex' => '#b0d239', 'pattern' => '#211746'],
                'p8' => ['hex' => '#c8e074', 'pattern' => '#211746'],
              ],
            ],
          ],
          'summary' => [
            'name',
            'amount',
          ],
          'weight' => 0,
          'description' => 'Two to 16 categories. More than 8 is hard to read; group small ones into "Other". Bar color: brand chart colors in budget book order. The three light colors get a dark hatch so every bar stands out from white, and each bar has its amount and share as text, so color is never the only cue.',
        ],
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
    // 1.1.7: the card top bar needs 3:1 (a chosen color only).
    if ($bar = CardBar::error($section[CardBar::KEY] ?? '', $section['background'] ?? '')) {
      $errors['section.' . CardBar::KEY] = $bar;
    }
    $sum = 0.0;
    $used = 0;
    foreach ($section['categories'] ?? [] as $i => $d) {
      if (BudgetData::isEmptyItem('categories', $d)) {
        continue;
      }
      $used++;
      $n = BudgetRenderer::parseAmount($d['amount']);
      if ($n === NULL) {
        $errors["lists.categories.$i.amount"] = new TranslatableMarkup('Category @n: the amount must be a number, for example 240 or $240,000,000.', ['@n' => $i + 1]);
      }
      else {
        $sum += $n;
      }
    }
    if ($used === 1) {
      $errors['lists.categories.0.name'] = new TranslatableMarkup('Add at least 2 categories. One category is not a comparison.');
    }
    if (trim($section['total'] ?? '') !== '') {
      $total = BudgetRenderer::parseAmount($section['total']);
      if ($total === NULL || $total <= 0) {
        $errors['section.total'] = new TranslatableMarkup('Total budget must be a number above 0, or empty.');
      }
      elseif ($sum > $total * 1.005) {
        $errors['section.total'] = new TranslatableMarkup('The categories add up to more than the total budget. Check the amounts, or leave the total empty.');
      }
    }
    elseif ($used && $sum <= 0) {
      $errors['lists.categories.0.amount'] = new TranslatableMarkup('The amounts add up to 0. Enter the amounts.');
    }
    if (($section['csv'] ?? '') === 'url' && trim($section['csv_url'] ?? '') === '') {
      $errors['section.csv_url'] = new TranslatableMarkup('Add the data file link, or choose another data download option.');
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
    // "Data file link" only for "Link to a file I give below", and the
    // download text only when there is a download.
    if (isset($element['buttons']['csv'], $element['buttons']['csv_url'])) {
      $element['buttons']['#after_build'][] = [static::class, 'csvStates'];
    }
  }

  /**
   * After-build: shows the data file fields only when they apply.
   *
   * The select's name is only known once the form is built.
   *
   * @param array $group
   *   The "buttons" group.
   *
   * @return array
   *   The group.
   */
  public static function csvStates(array $group): array {
    $name = $group['csv']['#name'] ?? '';
    if ($name !== '') {
      $select = ':input[name="' . $name . '"]';
      $group['csv_url']['#states'] = ['visible' => [$select => ['value' => 'url']]];
      if (isset($group['csv_text'])) {
        $group['csv_text']['#states'] = ['invisible' => [$select => ['value' => 'none']]];
      }
    }
    return $group;
  }

  /**
   * Editor notes for the Layout Builder preview.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes; visitors do not see them.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $cats = array_filter($section['categories'] ?? [], static fn (array $d): bool => !BudgetData::isEmptyItem('categories', $d));
    if (count($cats) > 8) {
      $notes[] = new TranslatableMarkup('Editor note: @n categories is a lot to compare. Think about grouping the smallest into "Other". Visitors do not see this note.', ['@n' => count($cats)]);
    }
    $sum = 0.0;
    foreach ($cats as $d) {
      $sum += BudgetRenderer::parseAmount($d['amount']) ?? 0;
    }
    $total = BudgetRenderer::parseAmount($section['total'] ?? '');
    if ($total && $sum < $total * 0.995) {
      $notes[] = new TranslatableMarkup('Editor note: the categories add up to less than the total, so the shares add up to less than 100%. Add an "Other" category if that is not intended. Visitors do not see this note.');
    }
    if (preg_match('/^(click here|here|more|read more|learn more|link|download)$/i', trim($section['full_text'] ?? ''))) {
      $notes[] = new TranslatableMarkup('Editor note: the button says "@t". Say where it goes, for example "Read the full budget". Visitors do not see this note.', ['@t' => $section['full_text']]);
    }
    return $notes;
  }

}
