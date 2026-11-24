<?php

declare(strict_types=1);

namespace Drupal\step_by_step_guide;

use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Component\Utility\Html;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Step-by-step guide editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields. Every text
 * field here is plain text (textarea or text), so pasted Word or Outlook
 * formatting is dropped.
 */
final class StepGuideSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'List the steps in order. Keep each step to one task, start step titles with a verb, and put documents to bring in "What you\'ll need".',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'glance' => [
          'title' => 'At a glance',
          'open' => TRUE,
          'weight' => -40,
          'description' => 'Optional summary shown above the steps.',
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
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 3,
          'maxlength' => 1000,
          'description' => 'Plain text. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'meta_time' => [
          'type' => 'text',
          'title' => 'Total time (optional)',
          'maxlength' => 80,
          'size' => 40,
          'description' => 'For example: About 2 weeks',
          'group' => 'glance',
        ],
        'meta_cost' => [
          'type' => 'text',
          'title' => 'Cost (optional)',
          'maxlength' => 80,
          'size' => 40,
          'description' => 'For example: $45 permit fee',
          'group' => 'glance',
        ],
        'meta_who' => [
          'type' => 'text',
          'title' => 'Who it\'s for (optional)',
          'maxlength' => 120,
          'size' => 40,
          'description' => 'For example: Homeowners in Mecklenburg County',
          'group' => 'glance',
        ],
        'layout' => [
          'type' => 'select',
          'title' => 'Layout',
          'options' => [
            'stepper' => 'Vertical stepper (all steps open)',
            'expandable' => 'Expandable steps (each step opens and closes)',
          ],
          'default' => 'stepper',
          'description' => 'Expandable steps have an "Expand all steps" button. Without JavaScript every step is shown open.',
          'group' => 'display',
        ],
        // 1.1.4: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'number_color' => ComponentColors::specField('accent', [
          'title' => 'Step number color',
          'default' => 'primary-color-purple',
          'description' => 'Only colors that keep the text easy to read are listed.',
          'group' => 'display',
        ], FALSE, [
          'primary-color-purple',
          'primary-color-teal',
          'primary-color-poppy-red-adjusted',
          'secondary-color-logo-blue',
          'secondary-color-blue',
          'secondary-color-gold',
          'secondary-color-green',
          'secondary-color-cool-gray',
          'text-color-black',
          'text-color-adjusted-cool-gray',
        ]),
        // 1.1.4: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'button_color' => DisplayOptions::buttonColorField(['group' => 'display']),
        'show_done' => [
          'type' => 'checkbox',
          'title' => 'Show "Mark step done" checkboxes and a progress count',
          'default' => FALSE,
          'group' => 'display',
        ],
        'remember_done' => [
          'type' => 'checkbox',
          'title' => 'Remember checked steps in the visitor\'s browser',
          'description' => 'Only used with the checkboxes above. Uses localStorage on the visitor\'s device only; nothing is sent to the site.',
          'default' => FALSE,
          'group' => 'display',
        ],
        // 1.1.4: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
      ],
      'lists' => [
        'steps' => [
          'label' => 'Step',
          'plural' => 'Steps',
          'min' => 1,
          'max' => 15,
          'min_used' => 1,
          'fields' => [
            'title' => [
              'type' => 'text',
              'title' => 'Step title',
              'maxlength' => 150,
              'required' => TRUE,
            ],
            'body' => [
              'type' => 'textarea',
              'title' => 'What to do (optional)',
              'rows' => 3,
              'maxlength' => 2000,
              'description' => 'Plain text. A blank line starts a new paragraph.',
            ],
            'checklist' => [
              'type' => 'textarea',
              'title' => 'What you\'ll need (optional)',
              'rows' => 3,
              'maxlength' => 1500,
              'description' => 'One item per line. Shown as a checklist box.',
            ],
            'time' => [
              'type' => 'text',
              'title' => 'Time (optional)',
              'maxlength' => 80,
              'size' => 30,
            ],
            'location_type' => [
              'type' => 'radios',
              'title' => 'Location type',
              'options' => [
                'none' => 'None (no location)',
                'physical' => 'Physical location',
                'online' => 'Online',
              ],
              'default' => 'none',
            ],
            'place_name' => [
              'type' => 'text',
              'title' => 'Building name',
              'maxlength' => 150,
              'size' => 40,
              'description' => 'Shown as the link to Google Maps. For example: Valerie C. Woodard Center.',
              'required_for' => 'physical',
            ],
            'place_address' => [
              'type' => 'text',
              'title' => 'Address',
              'maxlength' => 200,
              'size' => 40,
              'description' => 'Street, city, state and ZIP. Shown as plain text under the building name.',
              'required_for' => 'physical',
            ],
            'online_text' => [
              'type' => 'text',
              'title' => 'Link text',
              'maxlength' => 100,
              'size' => 40,
              'description' => 'The words visitors click. For example: Permit portal.',
              'required_for' => 'online',
            ],
            'online_url' => [
              // Checked by locationErrors() only when Online is chosen.
              'type' => 'url',
              'title' => 'Online link',
              'maxlength' => 2048,
              'description' => 'Pick a page, or paste a full web address. For example: https://www.mecknc.gov/permits.',
              'required_for' => 'online',
            ],
            // Plain-text location from 1.0.x. Kept and shown as plain text
            // until the editor chooses a location type; not editable.
            'where' => [
              'type' => 'text',
              'title' => 'Old location text',
              'maxlength' => 150,
            ],
            'where_remove' => [
              'type' => 'checkbox',
              'title' => 'Remove the old location text',
              'default' => FALSE,
              'description' => 'The old location text will be removed when you save.',
            ],
            'fee' => [
              'type' => 'text',
              'title' => 'Fee (optional)',
              'maxlength' => 80,
              'size' => 30,
            ],
            'button_text' => [
              'type' => 'text',
              'title' => 'Button text (optional)',
              'maxlength' => 60,
              'size' => 30,
            ],
            'button_url' => [
              'type' => 'url',
              'title' => 'Button link (optional)',
              'maxlength' => 2048,
              'description' => 'Pick a page, or paste a full web address.',
            ],
            'button_style' => [
              'type' => 'select',
              'title' => 'Button style',
              'options' => [
                'primary' => 'Primary (filled)',
                'secondary' => 'Secondary (outline)',
              ],
              'default' => 'primary',
            ],
          ],
          'summary' => [
            'title',
          ],
          'weight' => 0,
        ],
      ],
    ];
  }

  /**
   * Extra validation.
   */
  public static function validate(array $section): array {
    $errors = [];
    foreach ($section['steps'] ?? [] as $i => $step) {
      if (StepGuideData::isEmptyItem('steps', $step)) {
        continue;
      }
      if ($step['button_url'] !== '' && $step['button_text'] === '') {
        $errors["lists.steps.$i.button_text"] = new TranslatableMarkup('Step @n: Button link text: add the link text, or clear the link.', ['@n' => $i + 1]);
      }
      if ($step['button_text'] !== '' && $step['button_url'] === '') {
        $errors["lists.steps.$i.button_url"] = new TranslatableMarkup('Step @n: Button link: add the link, or clear the link text.', ['@n' => $i + 1]);
      }
      foreach (static::locationErrors($step) as $field => $message) {
        $errors["lists.steps.$i.$field"] = new TranslatableMarkup('Step @n @what: @message', ['@n' => $i + 1, '@what' => $message[0], '@message' => $message[1]]);
      }
      if ($step['title'] === '') {
        $errors["lists.steps.$i.title"] = new TranslatableMarkup('Step @n: Step title is required.', ['@n' => $i + 1]);
      }
    }
    return $errors;
  }

  /**
   * Location checks for the chosen location type only.
   *
   * @return array<string, array{0: \Drupal\Core\StringTranslation\TranslatableMarkup, 1: \Drupal\Core\StringTranslation\TranslatableMarkup}>
   *   [field name in messages, message], keyed by field.
   */
  public static function locationErrors(array $step): array {
    $errors = [];
    $type = $step['location_type'] ?? 'none';
    if ($type === 'physical') {
      if (($step['place_name'] ?? '') === '') {
        $errors['place_name'] = [new TranslatableMarkup('building name'), new TranslatableMarkup('Enter the building name.')];
      }
      if (($step['place_address'] ?? '') === '') {
        $errors['place_address'] = [new TranslatableMarkup('address'), new TranslatableMarkup('Enter the address, with street, city, state and ZIP.')];
      }
    }
    elseif ($type === 'online') {
      if (($step['online_text'] ?? '') === '') {
        $errors['online_text'] = [new TranslatableMarkup('link text'), new TranslatableMarkup('Enter the link text, for example Permit portal.')];
      }
      if (StepGuideData::safeUrl((string) ($step['online_url'] ?? '')) === NULL) {
        $errors['online_url'] = [
          new TranslatableMarkup('online link'),
          new TranslatableMarkup('Pick a page, or enter a full web address starting with https://.'),
        ];
      }
    }
    return $errors;
  }

  /**
   * TRUE for a valid absolute https:// URL with a host.
   */
  public static function isHttps(string $url): bool {
    return preg_match('#^https://[^\s/?\#]+\.[^\s/?\#]+#i', $url) === 1
      && filter_var($url, FILTER_VALIDATE_URL) !== FALSE
      && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https';
  }

  /**
   * Alters the editor form: location type toggles, legacy location note.
   */
  public static function alterElement(array &$element, array $section): void {
    $spec = static::definition();
    $fields = $spec['lists']['steps']['fields'];
    $parents = $element['#parents'] ?? [];
    $base = $parents ? array_shift($parents) . ($parents ? '[' . implode('][', $parents) . ']' : '') : '';
    $types = $fields['location_type']['options'];
    foreach ($section['steps'] ?? [] as $i => $step) {
      if (!isset($element['steps']['items'][$i])) {
        continue;
      }
      $box = &$element['steps']['items'][$i];
      $name = $base === '' ? "steps[items][$i][location_type]" : $base . "[steps][items][$i][location_type]";
      $selector = ':input[name="' . $name . '"]';
      foreach ($fields as $field => $def) {
        if (empty($def['required_for'])) {
          continue;
        }
        $for = $def['required_for'];
        // Required only for its type: says so in the label, checked on save.
        // Without JavaScript every field shows, so the label names the type.
        $box[$field]['#title'] = Markup::create(Html::escape((string) new TranslatableMarkup($def['title']))
          . ' <span class="mk-req mk-req--js">' . Html::escape((string) new TranslatableMarkup('(required)')) . '</span>'
          . '<span class="mk-req mk-req--nojs">' . Html::escape((string) new TranslatableMarkup('(required for @type)', ['@type' => new TranslatableMarkup($types[$for])])) . '</span>');
        unset($box[$field]['#label_attributes'], $box[$field]['#attributes']['aria-required']);
        $box[$field]['#states'] = ['visible' => [$selector => ['value' => $for]]];
        $box[$field]['#wrapper_attributes']['class'][] = 'mk-loc-field';
      }
      $box['online_url']['#attributes'] = ($box['online_url']['#attributes'] ?? []) + ['placeholder' => 'https://portal.example.com/permits', 'inputmode' => 'url', 'spellcheck' => 'false'];
      $legacy = $step['where'] ?? '';
      if ($legacy === '') {
        $box['where'] = ['#type' => 'value', '#value' => ''];
        unset($box['where_remove']);
        continue;
      }
      // Legacy plain-text location: keep it, show it read-only, explain.
      $box['location_type']['#prefix'] = '<div class="mk-editor-warning" role="note"><p>' . Html::escape((string) new TranslatableMarkup('Editor note: step @n still uses the old location text "@t". It shows on the page as plain text with no link. Choose Physical location or Online to replace it, or check "Remove the old location text". Visitors do not see this note.', ['@n' => $i + 1, '@t' => $legacy])) . '</p></div>';
      $box['where'] = ['#type' => 'value', '#value' => $legacy];
      $box['where_show'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['mk-legacy-where']],
        '#states' => ['visible' => [$selector => ['value' => 'none']]],
        'text' => [
          '#type' => 'item',
          '#title' => new TranslatableMarkup('Old location text (read only)'),
          '#markup' => Html::escape($legacy),
        ],
      ];
      $box['where_remove']['#states'] = ['visible' => [$selector => ['value' => 'none']]];
      // Keep the read-only text and checkbox right after the radios' fields.
      $ordered = [];
      foreach ($box as $k => $v) {
        if ($k === 'where_show') {
          continue;
        }
        if ($k === 'where_remove') {
          $ordered['where_show'] = $box['where_show'];
        }
        $ordered[$k] = $v;
      }
      $box = $ordered;
    }
    unset($box);
  }

  /**
   * Editor notes for the Layout Builder preview.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $steps = array_values(array_filter($section['steps'] ?? [], static fn (array $s): bool => !StepGuideData::isEmptyItem('steps', $s)));
    if (count($steps) === 1) {
      $notes[] = new TranslatableMarkup('Editor note: this guide has one step. A step-by-step guide works best with 2 to 9 steps. Visitors do not see this note.');
    }
    if (count($steps) > 9) {
      $notes[] = new TranslatableMarkup('Editor note: this guide has @n steps. Consider splitting it, or use the expandable layout. Visitors do not see this note.', ['@n' => count($steps)]);
    }
    foreach ($steps as $i => $step) {
      if (preg_match('/^(click here|here|more|read more|learn more|link)$/i', trim($step['button_text']))) {
        $notes[] = new TranslatableMarkup('Editor note: the step @n button says "@t". Say where it goes, for example "Apply online". Visitors do not see this note.', ['@n' => $i + 1, '@t' => $step['button_text']]);
      }
    }
    return $notes;
  }

}
