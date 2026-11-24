<?php

declare(strict_types=1);

namespace Drupal\road_closures;

use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Road closures editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class RoadClosuresSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'List each road closure or project. The list is the main view and has every detail; a map image with numbered pins is optional. Status always shows as an icon and words, never color alone.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'map' => [
          'title' => 'Map (optional)',
          'open' => FALSE,
          'weight' => -10,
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
          'rows' => 2,
          'maxlength' => 600,
          'description' => 'Plain text. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'map_image' => [
          'type' => 'media',
          'title' => 'Map image (optional)',
          'description' => 'A map of the area (for example a GIS export). Place each closure\'s pin on it with "Pin position on the map image" below.',
          'group' => 'map',
        ],
        // The shared "Alternative text" choice (meck_component_base AltText).
        'map_alt' => [
          'type' => 'radios',
          'title' => 'Alternative text',
          'options' => [
            'media' => "Use the image's own alt text",
            'decorative' => 'Decorative: the text next to it already says it',
            'custom' => 'Write alt text for this block only',
          ],
          'default' => 'media',
          'description' => 'Everything on the map is also in the numbered list, so Decorative is still a good choice when the list already says it.',
          'group' => 'map',
        ],
        'map_alt_text' => [
          'type' => 'text',
          'title' => 'Alt text for this block',
          'maxlength' => 300,
          'description' => 'Say what the image shows and why it is here, in a short sentence.',
          'group' => 'map',
        ],
        'map_show' => [
          'type' => 'select',
          'title' => 'Map',
          'options' => [
            'shown' => 'Show the map, with a "Hide map" button',
            'hidden' => 'Hide the map at first, with a "Show map" button',
            'none' => 'No map (list only)',
          ],
          'default' => 'shown',
          'description' => 'Without JavaScript the map is always shown (when there is one).',
          'group' => 'map',
        ],
        'map_caption' => [
          'type' => 'text',
          'title' => 'Map caption',
          'default' => 'Map pins match the numbered list. The list has all the details.',
          'maxlength' => 200,
          'group' => 'map',
        ],
        'show_legend' => [
          'type' => 'checkbox',
          'title' => 'Show legend',
          'description' => 'A key of the status badges. It lists only the statuses used by the closures shown, for example "Road closed" and "Upcoming".',
          'default' => TRUE,
          'group' => 'display',
        ],
        'hide_ended' => [
          'type' => 'checkbox',
          'title' => 'Hide closures after their end date',
          'default' => TRUE,
          'description' => 'Each closure drops off the day after its end date (site time zone), without editing the page.',
          'group' => 'display',
        ],
        'sort' => [
          'type' => 'select',
          'title' => 'Order',
          'options' => [
            'status' => 'By status (closed first), then start date',
            'start' => 'By start date',
            'manual' => 'As entered',
          ],
          'default' => 'status',
          'group' => 'display',
        ],
        'empty_text' => [
          'type' => 'textarea',
          'title' => 'When there are no closures',
          'rows' => 2,
          'maxlength' => 400,
          'default' => 'There are no road closures or projects right now.',
          'description' => 'Leave empty to hide the block.',
          'group' => 'display',
        ],
        // 1.1.5: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
      ],
      'lists' => [
        'items' => [
          'label' => 'Closure',
          'plural' => 'Closures and projects',
          'min' => 1,
          'max' => 40,
          'min_used' => 1,
          'fields' => [
            'location' => [
              'type' => 'text',
              'title' => 'Street or intersection',
              'maxlength' => 200,
              'required' => TRUE,
              'description' => 'The heading for this closure, for example "Example Rd between Sample Ave and Test St".',
            ],
            'status' => [
              'type' => 'select',
              'title' => 'Status',
              'options' => [
                'closed' => 'Road closed',
                'lane' => 'Lane closure',
                'upcoming' => 'Upcoming',
                'reopened' => 'Reopened',
              ],
              'default' => 'closed',
            ],
            'project' => [
              'type' => 'text',
              'title' => 'Project (optional)',
              'maxlength' => 200,
              'description' => 'For example "Water line replacement".',
            ],
            'start' => [
              'type' => 'date',
              'title' => 'Start date (optional)',
            ],
            'end' => [
              'type' => 'date',
              'title' => 'End date (optional)',
              'description' => 'With "Hide closures after their end date" on, the closure is hidden the day after this date.',
            ],
            'detour' => [
              'type' => 'textarea',
              'title' => 'Detour and details (optional)',
              'rows' => 2,
              'maxlength' => 1000,
              'description' => 'Plain text.',
            ],
            'link_text' => [
              'type' => 'text',
              'title' => 'Link text (optional)',
              'maxlength' => 100,
              'description' => 'For example "Project page". Say where it goes.',
            ],
            'link_url' => [
              'type' => 'url',
              'title' => 'Link (optional)',
              'maxlength' => 2048,
            ],
            'lat' => [
              'type' => 'text',
              'title' => 'Latitude (optional)',
              'maxlength' => 20,
              'size' => 14,
              'description' => 'For example 35.2271. With a longitude, adds an "Open in Google Maps" link.',
              'subgroup' => 'pin',
            ],
            'lng' => [
              'type' => 'text',
              'title' => 'Longitude (optional)',
              'maxlength' => 20,
              'size' => 14,
              'description' => 'For example -80.8431.',
              'subgroup' => 'pin',
            ],
            'pin_x' => [
              'type' => 'number',
              'title' => 'Pin position on the map image: across (%)',
              'min' => 0,
              'max' => 100,
              'description' => '0 is the left edge, 100 the right edge. Leave both empty for no pin.',
              'subgroup' => 'pin',
            ],
            'pin_y' => [
              'type' => 'number',
              'title' => 'Pin position on the map image: down (%)',
              'min' => 0,
              'max' => 100,
              'description' => '0 is the top edge, 100 the bottom edge.',
              'subgroup' => 'pin',
            ],
          ],
          // 1.1.2: latitude, longitude and the pin position are in a closed
          // "Map pin (optional)" group in each closure.
          'subgroups' => [
            'pin' => [
              'title' => 'Map pin (optional)',
              'description' => 'Latitude and longitude add an "Open in Google Maps" link. The pin position places a numbered pin on the map image.',
            ],
          ],
          'summary' => [
            'location',
            'status',
          ],
          'weight' => 0,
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
    // Shared "Alternative text": no alt anywhere is an error.
    if (($section['map_image'] ?? '') !== '' && ($section['map_show'] ?? '') !== 'none') {
      $alt_error = AltText::error((string) ($section['map_alt'] ?? ''), (string) ($section['map_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $section['map_image'])), TRUE);
      if ($alt_error) {
        $errors['section.map_alt'] = $alt_error;
      }
    }
    foreach ($section['items'] ?? [] as $i => $d) {
      if (RoadClosuresData::isEmptyItem('items', $d)) {
        continue;
      }
      $n = ['@n' => $i + 1];
      if ($d['start'] !== '' && $d['end'] !== '' && $d['end'] < $d['start']) {
        $errors["lists.items.$i.end"] = new TranslatableMarkup('Closure @n: the end date is before the start date.', $n);
      }
      if ($d['link_url'] !== '' && $d['link_text'] === '') {
        $errors["lists.items.$i.link_text"] = new TranslatableMarkup('Closure @n: Link text: add the link text, or clear the link.', $n);
      }
      if ($d['link_text'] !== '' && $d['link_url'] === '') {
        $errors["lists.items.$i.link_url"] = new TranslatableMarkup('Closure @n: add the link.', $n);
      }
      foreach (['lat' => 90, 'lng' => 180] as $k => $max) {
        $v = trim($d[$k]);
        if ($v !== '' && (!is_numeric($v) || abs((float) $v) > $max)) {
          $errors["lists.items.$i.$k"] = $k === 'lat'
            ? new TranslatableMarkup('Closure @n: latitude must be a number from -90 to 90, for example 35.2271.', $n)
            : new TranslatableMarkup('Closure @n: longitude must be a number from -180 to 180, for example -80.8431.', $n);
        }
      }
      if ((trim($d['lat']) === '') !== (trim($d['lng']) === '')) {
        $errors["lists.items.$i." . (trim($d['lat']) === '' ? 'lat' : 'lng')] = new TranslatableMarkup('Closure @n: enter both latitude and longitude, or neither.', $n);
      }
      if (($d['pin_x'] === '') !== ($d['pin_y'] === '')) {
        $errors["lists.items.$i." . ($d['pin_x'] === '' ? 'pin_x' : 'pin_y')] = new TranslatableMarkup('Closure @n: enter both pin positions, or neither.', $n);
      }
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
    // Shared "Alternative text": the image's own alt in the first label.
    if (isset($element['map']['map_alt'], $element['map']['map_alt_text'])) {
      $picked = AltText::loadMedia((string) ($section['map_image'] ?? ''));
      AltText::decorate($element['map']['map_alt'], $element['map']['map_alt_text'], AltText::mediaAlt($picked), implode('-', $element['#parents'] ?? []) . '-map_image', $picked !== NULL);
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
    $items = array_filter($section['items'] ?? [], static fn (array $d): bool => !RoadClosuresData::isEmptyItem('items', $d));
    $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
    $ended = array_filter($items, static fn (array $d): bool => $d['end'] !== '' && $d['end'] < $today);
    if ($section['hide_ended'] && $ended) {
      $notes[] = new TranslatableMarkup('Editor note: @count closure(s) ended and are hidden from visitors: @list. Remove them when you next edit. Visitors do not see this note.', ['@count' => count($ended), '@list' => implode('; ', array_map(static fn (array $d): string => $d['location'], $ended))]);
    }
    if ($section['map_show'] !== 'none' && $section['map_image'] !== '') {
      if (!RoadClosuresData::loadMedia($section['map_image'])) {
        $notes[] = new TranslatableMarkup('Editor note: the map image no longer exists, so no map is shown. Pick another one. Visitors do not see this note.');
      }
      $nopin = array_filter($items, static fn (array $d): bool => $d['pin_x'] === '');
      if ($nopin && count($nopin) < count($items)) {
        $notes[] = new TranslatableMarkup('Editor note: @count closure(s) have no pin on the map: @list. They are still in the list. Visitors do not see this note.', ['@count' => count($nopin), '@list' => implode('; ', array_map(static fn (array $d): string => $d['location'], $nopin))]);
      }
      elseif ($nopin) {
        $notes[] = new TranslatableMarkup('Editor note: there is a map image but no closure has a pin position, so the map shows no pins. Visitors do not see this note.');
      }
    }
    return $notes;
  }

}
