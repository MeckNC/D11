<?php

declare(strict_types=1);

namespace Drupal\trash_lookup;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Trash and recycling day lookup editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields.
 */
final class TrashLookupSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Visitors type a street address and get their pickup days. The pickup data comes from the service set at Configuration > Web services > Trash and recycling day lookup. Until that is connected, demo mode shows EXAMPLE data only.',
      'groups' => [
        'intro' => [
          'title' => 'Heading and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'form' => [
          'title' => 'Search form',
          'open' => TRUE,
          'weight' => -40,
        ],
        'results' => [
          'title' => 'Result labels and notice',
          'open' => FALSE,
          'weight' => 10,
        ],
        'links' => [
          'title' => 'Links under the results',
          'open' => FALSE,
          'weight' => 20,
        ],
        'messages' => [
          'title' => 'Messages',
          'open' => FALSE,
          'weight' => 30,
        ],
        'display' => [
          'title' => 'Display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      'section' => [
        'heading' => [
          'type' => 'text',
          'title' => 'Heading (optional)',
          'description' => 'Leave empty to use the block Title (the Title field at the top of this form) as the heading. To show no heading, check "No heading" below.',
          'maxlength' => 150,
          'group' => 'intro',
        ],
        'heading_level' => [
          'type' => 'select',
          'title' => 'Heading level',
          'options' => [
            '1' => 'H1',
            '2' => 'H2',
            '3' => 'H3',
            '4' => 'H4',
            '5' => 'H5',
            '6' => 'H6',
          ],
          'default' => '2',
          'description' => 'For the page outline (the page title is H1). The form heading uses the next level down (or this level when there is no heading).',
          'group' => 'intro',
        ],
        'heading_display' => [
          'type' => 'select',
          'title' => 'Display heading style',
          'options' => [
            '' => '- Same as the heading level -',
            '1' => 'H1',
            '2' => 'H2',
            '3' => 'H3',
            '4' => 'H4',
            '5' => 'H5',
            '6' => 'H6',
          ],
          'default' => '',
          'description' => 'Select a heading type if you want to display this heading with a different style from the current heading type',
          'group' => 'intro',
        ],
        'heading_highlight' => [
          'type' => 'select',
          'title' => 'Highlight',
          'options' => [
            '' => 'None',
            'primary-color-teal' => 'Teal',
            'primary-color-poppy-red' => 'Poppy red',
            'primary-color-poppy-red-adjusted' => 'Poppy red adjusted',
            'primary-color-purple' => 'Purple',
            'text-color-black' => 'Black',
            'text-color-adjusted-cool-gray' => 'Adjusted cool gray',
            'text-color-white' => 'White',
            'secondary-color-cool-gray' => 'Cool gray',
            'secondary-color-gold' => 'Gold',
            'secondary-color-blue' => 'Blue',
            'secondary-color-green' => 'Green',
            'secondary-color-logo-blue' => 'Logo blue',
          ],
          'default' => '',
          'group' => 'intro',
        ],
        'heading_center' => [
          'type' => 'checkbox',
          'title' => 'Text align center',
          'default' => FALSE,
          'group' => 'intro',
        ],
        'heading_none' => [
          'type' => 'checkbox',
          'title' => 'No heading (the page title already says it)',
          'description' => 'When checked and the heading field is empty, no heading is shown, not even the block Title.',
          'default' => FALSE,
          'group' => 'intro',
        ],
        'tag' => [
          'type' => 'text',
          'title' => 'Tag next to the heading (optional)',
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
        'form_heading' => [
          'type' => 'text',
          'title' => 'Form heading',
          'default' => 'Find your pickup days',
          'required' => TRUE,
          'maxlength' => 100,
          'group' => 'form',
        ],
        'label' => [
          'type' => 'text',
          'title' => 'Address field label',
          'default' => 'Street address',
          'required' => TRUE,
          'maxlength' => 60,
          'size' => 30,
          'group' => 'form',
        ],
        'hint' => [
          'type' => 'text',
          'title' => 'Hint under the label (optional)',
          'default' => 'For example: 123 Main St. Do not include city or ZIP.',
          'maxlength' => 150,
          'group' => 'form',
        ],
        'button' => [
          'type' => 'text',
          'title' => 'Button text',
          'default' => 'Look up',
          'required' => TRUE,
          'maxlength' => 30,
          'size' => 20,
          'group' => 'form',
        ],
        'trash_label' => [
          'type' => 'text',
          'title' => 'Trash card label',
          'default' => 'Trash',
          'required' => TRUE,
          'maxlength' => 40,
          'size' => 30,
          'group' => 'results',
        ],
        'recycling_label' => [
          'type' => 'text',
          'title' => 'Recycling card label',
          'default' => 'Recycling',
          'required' => TRUE,
          'maxlength' => 40,
          'size' => 30,
          'group' => 'results',
        ],
        'yard_label' => [
          'type' => 'text',
          'title' => 'Yard waste card label',
          'default' => 'Yard waste',
          'required' => TRUE,
          'maxlength' => 40,
          'size' => 30,
          'group' => 'results',
        ],
        'holiday_label' => [
          'type' => 'text',
          'title' => 'Holiday card label',
          'default' => 'Next holiday change',
          'required' => TRUE,
          'maxlength' => 40,
          'size' => 30,
          'group' => 'results',
        ],
        'alert_heading' => [
          'type' => 'text',
          'title' => 'Notice label (optional)',
          'description' => 'Bold words at the start of the notice, for example "Holiday notice:".',
          'maxlength' => 60,
          'size' => 30,
          'group' => 'results',
        ],
        'alert' => [
          'type' => 'text',
          'title' => 'Notice shown with every result (optional)',
          'description' => 'For example a holiday delay. A notice from the data service is shown as well.',
          'maxlength' => 300,
          'group' => 'results',
        ],
        'calendar_text' => [
          'type' => 'text',
          'title' => 'Calendar link text',
          'default' => 'Add pickup days to my calendar (ICS)',
          'maxlength' => 100,
          'group' => 'links',
        ],
        'calendar_url' => [
          'type' => 'text',
          'title' => 'Calendar link URL (optional)',
          'description' => 'Use {address} where the address goes, for example https://example.gov/pickup.ics?address={address}. Shown only with a result.',
          'maxlength' => 2048,
          'group' => 'links',
        ],
        'missed_text' => [
          'type' => 'text',
          'title' => 'Missed pickup link text',
          'default' => 'Report a missed pickup',
          'maxlength' => 100,
          'group' => 'links',
        ],
        'missed_url' => [
          'type' => 'text',
          'title' => 'Missed pickup link URL (optional)',
          'description' => 'A page or form. {address} may be used.',
          'maxlength' => 2048,
          'group' => 'links',
        ],
        'not_found' => [
          'type' => 'text',
          'title' => 'Address not found message',
          'default' => 'We could not find that address. Check the spelling and leave out the city and ZIP code.',
          'required' => TRUE,
          'maxlength' => 300,
          'group' => 'messages',
        ],
        'error' => [
          'type' => 'text',
          'title' => 'Service unavailable message',
          'default' => 'Pickup days cannot be looked up right now. Please try again later.',
          'required' => TRUE,
          'maxlength' => 300,
          'group' => 'messages',
        ],
        'note' => [
          'type' => 'text',
          'title' => 'Footnote (optional)',
          'maxlength' => 255,
          'group' => 'display',
        ],
        'background' => [
          'type' => 'select',
          'title' => 'Background',
          'options' => [
            'faded-purple' => 'Faded purple (bg-meckco-color-faded-purple)',
            'white' => 'White',
            'none' => 'None (use the section background)',
          ],
          'default' => 'faded-purple',
          'group' => 'display',
        ],
      ],
      'lists' => [],
    ];
  }

  /**
   * Extra validation.
   */
  public static function validate(array $section): array {
    $errors = [];
    foreach (['calendar' => 'Calendar', 'missed' => 'Missed pickup'] as $key => $name) {
      $url = $section[$key . '_url'];
      if ($url === '') {
        continue;
      }
      if (TrashLookupData::safeUrl(str_replace('{address}', 'x', $url)) === NULL) {
        $errors["section.{$key}_url"] = new TranslatableMarkup('@name link URL must start with /, https:// or http:// (use {address} for the address).', ['@name' => $name]);
      }
      elseif ($section[$key . '_text'] === '') {
        $errors["section.{$key}_text"] = new TranslatableMarkup('Give the @name link some text.', ['@name' => mb_strtolower($name)]);
      }
    }
    if ($section['alert_heading'] !== '' && $section['alert'] === '') {
      $errors['section.alert'] = new TranslatableMarkup('Add the notice text, or clear the notice label.');
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
  }

  /**
   * Editor notes for the Layout Builder preview.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $config = \Drupal::config('trash_lookup.settings');
    if ($config->get('mode') !== 'live') {
      $notes[] = new TranslatableMarkup('Editor note: demo mode is on, so every lookup shows EXAMPLE pickup days, not real ones. A site administrator connects the county data service at Configuration > Web services > Trash and recycling day lookup. Visitors see an "Example data" label, not this note.');
    }
    elseif (trim((string) $config->get('endpoint')) === '') {
      $notes[] = new TranslatableMarkup('Editor note: live mode is on but no lookup URL is set, so visitors get the "service unavailable" message. Visitors do not see this note.');
    }
    return $notes;
  }

}
