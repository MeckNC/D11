<?php

declare(strict_types=1);

namespace Drupal\office_hours_card;

use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Office hours and contact card editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class OfficeHoursCardSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      // 1.3.0: the editor form is split into vertical tabs.
      'tabs' => TRUE,
      'help' => 'Add each office with its address, phone and weekly hours. The Open now / Closing soon / Closed badge is worked out in the visitor’s browser in Eastern time (America/New_York), so cached pages stay correct. Without JavaScript visitors see the hours table.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'layout' => [
          'title' => 'Layout',
          'open' => TRUE,
          'weight' => -40,
        ],
        'map' => [
          'title' => 'Map',
          'open' => FALSE,
          'weight' => -35,
          'description' => 'For the Single card and Compact sidebar layouts. Each location gets its own map; fill in the map fields under Locations. On a wide Single card the map runs down the left side with the details on the right; on phones and in the Compact sidebar it sits across the top of the card.',
        ],
        // 1.3.2: "Status badge" and "Closed days" are one tab.
        'status' => [
          'title' => 'Status badge and closed days',
          'open' => FALSE,
          'weight' => 20,
        ],
        'display' => [
          'title' => 'Directions button and display',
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
        'variant' => [
          'type' => 'select',
          'title' => 'Layout',
          'options' => [
            'single' => 'Single card (contact details and the full hours table)',
            'compact' => 'Compact sidebar (status, one-line hours and a link or disclosure for full hours)',
            'grid' => 'Multi-location grid (cards with a Town filter and "Open now only")',
          ],
          'default' => 'single',
          'group' => 'layout',
        ],
        'group_days' => [
          'type' => 'checkbox',
          'title' => 'Group days with the same hours',
          'default' => TRUE,
          'description' => 'For example one "Monday to Friday" row instead of five rows with the same hours.',
          'group' => 'layout',
        ],
        'show_filter' => [
          'type' => 'checkbox',
          'title' => 'Show the Town filter (grid)',
          'default' => TRUE,
          'description' => 'Shown when the locations have two or more different towns.',
          'group' => 'layout',
        ],
        'show_open_only' => [
          'type' => 'checkbox',
          'title' => 'Show the "Open now only" checkbox (grid)',
          'default' => TRUE,
          'group' => 'layout',
        ],
        'details_text' => [
          'type' => 'text',
          'title' => 'Details button text (grid)',
          'default' => 'Details',
          'maxlength' => 80,
          'size' => 20,
          'description' => 'Shown on each card that has a Details page link. Screen readers also hear the location name.',
          'group' => 'layout',
        ],
        'full_hours_text' => [
          'type' => 'text',
          'title' => 'Full hours link text (compact)',
          'default' => 'See full hours',
          'maxlength' => 80,
          'size' => 40,
          'group' => 'layout',
        ],
        'full_hours_url' => [
          'type' => 'url',
          'title' => 'Full hours link (compact, optional)',
          'maxlength' => 2048,
          'description' => 'For example the office page. Leave empty to show the full hours in an expandable "Full hours" section instead.',
          'group' => 'layout',
        ],
        'map_type' => [
          'type' => 'radios',
          'title' => 'Map type',
          'options' => [
            'none' => 'None',
            'image' => 'Map image',
            'google' => 'Embedded Google map',
          ],
          'option_descriptions' => [
            'none' => 'No map. This is the default, so cards that are already on pages do not change.',
            'image' => 'A map or site plan image for each location, from Acquia DAM (Widen) or the Media Library.',
            'google' => 'An interactive Google map of each location’s address. No upload needed.',
          ],
          'default' => 'none',
          'group' => 'map',
        ],
        'map_zoom' => [
          'type' => 'select',
          'title' => 'Zoom',
          'options' => [
            '' => 'Automatic (Google decides)',
            '12' => 'City (12)',
            '14' => 'Neighborhood (14)',
            '16' => 'Streets (16)',
            '17' => 'Block (17)',
            '18' => 'Building (18)',
          ],
          'default' => '',
          'description' => 'How close the map starts. Visitors can still zoom in and out.',
          'group' => 'map',
          'map_types' => ['google'],
        ],
        'map_click_to_load' => [
          'type' => 'checkbox',
          'title' => 'Click to load',
          'default' => FALSE,
          'description' => 'Show a placeholder with a "Load interactive map" button, so nothing loads from Google until a visitor asks. Off by default (the map loads with the page); when the Responsive Google Map module is enabled, new blocks take its "click to load" default.',
          'group' => 'map',
          'map_types' => ['google'],
        ],
        'soon_minutes' => [
          'type' => 'select',
          'title' => 'Show "Closing soon" this long before closing',
          'options' => [
            '15' => '15 minutes',
            '30' => '30 minutes',
            '60' => '60 minutes',
          ],
          'default' => '30',
          'group' => 'status',
        ],
        'label_open' => [
          'type' => 'text',
          'title' => 'Open label',
          'default' => 'Open now',
          'maxlength' => 40,
          'size' => 24,
          'group' => 'status',
        ],
        'label_soon' => [
          'type' => 'text',
          'title' => 'Closing soon label',
          'default' => 'Closing soon',
          'maxlength' => 40,
          'size' => 24,
          'group' => 'status',
        ],
        'label_closed' => [
          'type' => 'text',
          'title' => 'Closed label',
          'default' => 'Closed now',
          'maxlength' => 40,
          'size' => 24,
          'group' => 'status',
        ],
        'label_holiday' => [
          'type' => 'text',
          'title' => 'Holiday label',
          'default' => 'Closed today (holiday)',
          'maxlength' => 40,
          'size' => 24,
          'group' => 'status',
        ],
        'label_special' => [
          'type' => 'text',
          'title' => 'Special closure label',
          'default' => 'Closed today',
          'maxlength' => 40,
          'size' => 24,
          'description' => 'For closures that are not holidays, such as weather or training days.',
          'group' => 'status',
        ],
        'hs_source' => [
          'type' => 'text',
          'title' => 'Holiday schedule page (optional)',
          'maxlength' => 255,
          'size' => 40,
          'description' => 'The path or node ID of a page with a Holiday and Closure Schedule block, for example /holidays. Days marked Closed in the chosen column switch the status badge to "Closed today"; they are not shown on the card.',
          'group' => 'status',
        ],
        'hs_service' => [
          'type' => 'select',
          'title' => 'Holiday schedule column',
          'options' => [
            '1' => 'Service 1 (first column)',
            '2' => 'Service 2',
            '3' => 'Service 3',
            '4' => 'Service 4',
            '5' => 'Service 5',
            '6' => 'Service 6',
          ],
          'default' => '1',
          'description' => 'The column of the holiday table that matches these offices, for example "County offices".',
          'group' => 'status',
        ],
        'directions_text' => [
          'type' => 'text',
          'title' => 'Directions button link text',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Get directions',
          'description' => 'The button under each address. It opens Google Maps directions to the address (or the Map address, or the location’s own Directions link) in a new tab. Screen readers also hear "to LOCATION NAME (opens in a new tab)".',
          'group' => 'display',
        ],
        // 1.3.4: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'button_color' => DisplayOptions::buttonColorField([
          'title' => 'Button color',
          'default' => '',
          'description' => 'Get directions and Load interactive map use the theme Primary button; the grid Details buttons use the Secondary (outline) button. Only colors that keep the text easy to read are listed.',
          'group' => 'display',
        ]),
        // 1.3.4: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
        // 1.3.6: card top bar color (MeckNC Colors Addendum 17).
        CardBar::KEY => CardBar::field(),
      ],
      'lists' => [
        'locations' => [
          'label' => 'Location',
          'plural' => 'Locations',
          'min' => 1,
          'max' => 30,
          'min_used' => 1,
          'fields' => [
            'name' => [
              'type' => 'text',
              'title' => 'Location name',
              'maxlength' => 150,
              'required' => TRUE,
              'description' => 'For example: Example Services Center',
            ],
            'town' => [
              'type' => 'text',
              'title' => 'Town (optional)',
              'maxlength' => 60,
              'size' => 30,
              'description' => 'Used by the grid Town filter, for example Charlotte, Matthews or Huntersville.',
            ],
            'street' => [
              'type' => 'text',
              'title' => 'Street address (optional)',
              'maxlength' => 150,
            ],
            'city' => [
              'type' => 'text',
              'title' => 'City, state and ZIP (optional)',
              'maxlength' => 100,
              'size' => 40,
              'description' => 'For example: Charlotte, NC 28202',
            ],
            'map_url' => [
              'type' => 'url',
              'title' => 'Directions link (optional)',
              'maxlength' => 2048,
              'description' => 'Leave empty for Google Maps directions to the address. A link to another site opens in a new tab.',
            ],
            'phone' => [
              'type' => 'tel',
              'title' => 'Phone (optional)',
              'maxlength' => 30,
              'size' => 20,
              'description' => 'For example 704-555-0100 or 704-555-0100 x123. Linked so phones can call it.',
            ],
            'email' => [
              'type' => 'email',
              'title' => 'Email (optional)',
              'maxlength' => 254,
            ],
            'tty' => [
              'type' => 'text',
              'title' => 'TTY / relay (optional)',
              'maxlength' => 60,
              'size' => 30,
              'description' => 'For example: Dial 711 (NC Relay). A number alone is linked.',
            ],
            'fax' => [
              'type' => 'tel',
              'title' => 'Fax (optional)',
              'maxlength' => 30,
              'size' => 20,
            ],
            'hours_weekdays' => [
              'type' => 'text',
              'title' => 'Monday to Friday hours',
              'maxlength' => 120,
              'size' => 40,
              'description' => 'For example: 8 a.m. to 5 p.m. For a lunch break: 8 a.m. to noon, 1 p.m. to 5 p.m. Used for each weekday you leave empty below. Type Closed if closed on weekdays.',
            ],
            'mon' => [
              'type' => 'text',
              'title' => 'Monday (only if different)',
              'maxlength' => 120,
              'size' => 40,
            ],
            'tue' => [
              'type' => 'text',
              'title' => 'Tuesday (only if different)',
              'maxlength' => 120,
              'size' => 40,
            ],
            'wed' => [
              'type' => 'text',
              'title' => 'Wednesday (only if different)',
              'maxlength' => 120,
              'size' => 40,
            ],
            'thu' => [
              'type' => 'text',
              'title' => 'Thursday (only if different)',
              'maxlength' => 120,
              'size' => 40,
            ],
            'fri' => [
              'type' => 'text',
              'title' => 'Friday (only if different)',
              'maxlength' => 120,
              'size' => 40,
            ],
            'sat' => [
              'type' => 'text',
              'title' => 'Saturday',
              'maxlength' => 120,
              'size' => 40,
              'description' => 'Leave empty if closed.',
            ],
            'sun' => [
              'type' => 'text',
              'title' => 'Sunday',
              'maxlength' => 120,
              'size' => 40,
              'description' => 'Leave empty if closed.',
            ],
            'notes' => [
              'type' => 'textarea',
              'title' => 'Notes (optional)',
              'rows' => 2,
              'maxlength' => 600,
              'description' => 'Plain text shown under the hours, for example "Last appointment is 30 minutes before closing." A blank line starts a new paragraph.',
            ],
            'details_url' => [
              'type' => 'url',
              'title' => 'Details page link (optional)',
              'maxlength' => 2048,
              'description' => 'The grid card Details button, and in the single and compact layouts a link on the location name.',
            ],
            'map_address' => [
              'type' => 'text',
              'title' => 'Map address (optional)',
              'maxlength' => 255,
              'size' => 40,
              'description' => 'Leave empty to map the Street address and City above. Fill it in when the pin should go somewhere else, such as a parking deck entrance, or when Google can’t find the suite address.',
              'map_types' => ['google'],
            ],
            'map_image' => [
              'type' => 'media',
              'title' => 'Map image',
              'description' => 'A map or site plan of this location.',
              'map_types' => ['image'],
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
              'description' => 'What a screen reader says for the map. The map description is always shown as text.',
              'map_types' => ['image'],
            ],
            'map_alt_text' => [
              'type' => 'text',
              'title' => 'Alt text for this block',
              'maxlength' => 300,
              'description' => 'Say what the image shows and why it is here, in a short sentence.',
              'map_types' => ['image'],
            ],
            'map_description' => [
              'type' => 'textarea',
              'title' => 'Map description',
              'rows' => 3,
              'maxlength' => 800,
              'description' => 'Required when a map is shown. Say in words where the building is and how to find the entrance. Shown under the map, so people who cannot see or use the map get the same facts. The Skip map link jumps here.',
              'map_types' => ['image', 'google'],
              'required_with_map' => TRUE,
            ],
          ],
          'summary' => [
            'name',
            'town',
          ],
          'weight' => 0,
          'description' => 'Up to 30 per block. Times are Eastern time.',
        ],
        'closures' => [
          'label' => 'Closure',
          'plural' => 'Other closed days',
          'min' => 0,
          'max' => 40,
          'min_used' => 0,
          // 1.3.2: in the merged "Status badge and closed days" tab.
          'group' => 'status',
          'weight' => 100,
          'fields' => [
            'name' => [
              'type' => 'text',
              'title' => 'Closure name',
              'maxlength' => 100,
              'required' => TRUE,
              'description' => 'For example: Thanksgiving, or Staff training.',
            ],
            'kind' => [
              'type' => 'select',
              'title' => 'Type',
              'options' => [
                'holiday' => 'Holiday',
                'special' => 'Special closure (weather, training, repairs)',
              ],
              'default' => 'holiday',
            ],
            'start' => [
              'type' => 'date',
              'title' => 'First day closed',
              'required' => TRUE,
            ],
            'end' => [
              'type' => 'date',
              'title' => 'Last day closed (optional)',
              'description' => 'For closures longer than one day.',
            ],
            'locations' => [
              'type' => 'text',
              'title' => 'Locations (optional)',
              'maxlength' => 600,
              'description' => 'Location names separated by commas. Leave empty for all locations in this block.',
            ],
            'message' => [
              'type' => 'text',
              'title' => 'Message (optional)',
              'maxlength' => 200,
              'description' => 'For your records; not shown on the card.',
            ],
          ],
          'summary' => [
            'name',
            'start',
          ],
          'weight' => 10,
          'description' => 'Holidays and special closures. These dates are not shown on the card; they only switch the status badge to "Closed today" on those days, so no one is told an office is open when it is closed. Past dates are ignored.',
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
    // 1.3.6: the card top bar needs 3:1 (a chosen color only).
    if ($bar = CardBar::error($section[CardBar::KEY] ?? '', $section['background'] ?? '')) {
      $errors['section.' . CardBar::KEY] = $bar;
    }
    // 1.3.2: shared "Alternative text": no alt anywhere is an error.
    if (($section['map_type'] ?? '') === 'image') {
      foreach ($section['locations'] ?? [] as $i => $loc) {
        if (!is_array($loc) || ($loc['map_image'] ?? '') === '') {
          continue;
        }
        $alt_error = AltText::error((string) ($loc['map_alt'] ?? ''), (string) ($loc['map_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $loc['map_image'])), TRUE);
        if ($alt_error) {
          $errors["lists.locations.$i.map_alt"] = new TranslatableMarkup('Location @n: @message', [
            '@n' => $i + 1,
            '@message' => $alt_error,
          ]);
        }
      }
    }
    $names = [];
    foreach ($section['locations'] ?? [] as $i => $loc) {
      if (OfficeHoursCardData::isEmptyItem('locations', $loc)) {
        continue;
      }
      $names[] = mb_strtolower(trim($loc['name']));
      $any = FALSE;
      foreach (OfficeHoursCardHours::FIELDS as $field => $day) {
        $error = NULL;
        $ranges = OfficeHoursCardHours::parse((string) ($loc[$field] ?? ''), $error);
        if ($ranges === FALSE) {
          $errors["lists.locations.$i.$field"] = new TranslatableMarkup('Location @n, @day: @why Type times like 8 a.m. to 5 p.m., separate a lunch break with a comma, or type Closed.', ['@n' => $i + 1, '@day' => new TranslatableMarkup($day), '@why' => $error]);
        }
        elseif ($ranges !== NULL) {
          $any = TRUE;
        }
      }
      if (!$any) {
        $errors["lists.locations.$i.hours_weekdays"] = new TranslatableMarkup('Location @n: add its hours (Monday to Friday hours, or the days it is open).', ['@n' => $i + 1]);
      }
    }
    foreach ($section['closures'] ?? [] as $i => $c) {
      if (OfficeHoursCardData::isEmptyItem('closures', $c)) {
        continue;
      }
      if ($c['end'] !== '' && $c['start'] !== '' && $c['end'] < $c['start']) {
        $errors["lists.closures.$i.end"] = new TranslatableMarkup('Closure @n: the last day closed is before the first day.', ['@n' => $i + 1]);
      }
      foreach (OfficeHoursCardRenderer::names($c['locations']) as $name) {
        if (!in_array($name, $names, TRUE)) {
          $errors["lists.closures.$i.locations"] = new TranslatableMarkup('Closure @n: there is no location named "@name" in this block. Use the location names separated by commas, or leave the field empty for all locations.', ['@n' => $i + 1, '@name' => $name]);
          break;
        }
      }
    }
    if (trim($section['hs_source']) !== '' && OfficeHoursCardHolidays::available()) {
      $hs = OfficeHoursCardHolidays::load($section['hs_source'], (int) $section['hs_service']);
      if ($hs['error'] !== '') {
        $errors['section.hs_source'] = OfficeHoursCardHolidays::message($hs['error']);
      }
    }
    if (static::mapShown($section)) {
      foreach ($section['locations'] ?? [] as $i => $loc) {
        if (OfficeHoursCardData::isEmptyItem('locations', $loc)) {
          continue;
        }
        if (trim((string) ($loc['map_description'] ?? '')) === '') {
          $errors["lists.locations.$i.map_description"] = new TranslatableMarkup('Location @n: add a Map description (where the building is and how to find the entrance), or set Map type to None.', ['@n' => $i + 1]);
        }
        if ($section['map_type'] === 'image' && ($loc['map_image'] ?? '') === '') {
          $errors["lists.locations.$i.map_image"] = new TranslatableMarkup('Location @n: choose a Map image, or choose another Map type.', ['@n' => $i + 1]);
        }
        if ($section['map_type'] === 'google' && OfficeHoursCardRenderer::mapPlace($loc) === '') {
          $errors["lists.locations.$i.map_address"] = new TranslatableMarkup('Location @n: add a Map address or a Street address, or choose another Map type.', ['@n' => $i + 1]);
        }
      }
    }
    return $errors;
  }

  /**
   * Whether the block shows a map (Map type set, and not the grid layout).
   */
  public static function mapShown(array $section): bool {
    return in_array($section['map_type'] ?? 'none', ['image', 'google'], TRUE)
      && in_array($section['variant'] ?? 'single', ['single', 'compact'], TRUE);
  }

  /**
   * Alters the editor form.
   *
   * Shows the map fields for the chosen Map type (#states; without
   * JavaScript every field shows) and adds the read-only map titles.
   */
  public static function alterElement(array &$element, array $section): void {
    $parents = $element['#parents'] ?? [];
    $name = static function (array $path) use ($parents): string {
      $all = array_merge($parents, $path);
      $first = array_shift($all);
      return $first . ($all ? '[' . implode('][', $all) . ']' : '');
    };
    $type = ':input[name="' . $name(['map', 'map_type']) . '"]';
    $visible = static function (array $types) use ($type): array {
      $conditions = [];
      foreach ($types as $value) {
        $conditions[] = [$type => ['value' => $value]];
      }
      return count($conditions) === 1 ? $conditions[0] : $conditions;
    };
    $definition = static::definition();
    foreach ($definition['section'] as $field => $def) {
      if (!empty($def['map_types']) && isset($element['map'][$field])) {
        $element['map'][$field]['#states']['visible'] = $visible($def['map_types']);
      }
    }
    if (isset($element['map']) && ($section['map_type'] ?? 'none') !== 'none') {
      $element['map']['#open'] = TRUE;
    }
    if (isset($element['map']['map_click_to_load'])) {
      $names = [];
      foreach ($section['locations'] ?? [] as $loc) {
        if (trim((string) ($loc['name'] ?? '')) !== '') {
          $names[] = '<li>' . Html::escape(OfficeHoursCardRenderer::mapTitle(trim((string) $loc['name']))) . '</li>';
        }
      }
      $element['map']['map_title'] = [
        '#type' => 'item',
        '#title' => new TranslatableMarkup('Map title for screen readers'),
        // The value is a child, not #markup: core applies #states to an
        // item's wrapper only when its #markup is empty.
        'value' => [
          '#markup' => $names ? '<ul class="ohc-builder__readonly">' . implode('', $names) . '</ul>' : '<p class="ohc-builder__readonly">' . Html::escape(OfficeHoursCardRenderer::mapTitle((string) new TranslatableMarkup('LOCATION NAME'))) . '</p>',
        ],
        '#description' => new TranslatableMarkup('Built from each Location name. Screen readers hear it on the map and on its Skip map link. Saved changes to a name show here the next time the form opens.'),
        '#weight' => $element['map']['map_click_to_load']['#weight'] + 0.1,
        '#states' => ['visible' => [$type => ['value' => 'google']]],
      ];
      $element['map']['map_kept'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['mk-builder__help']],
        '#weight' => $element['map']['map_click_to_load']['#weight'] + 0.2,
        '#states' => ['visible' => [$type => ['value' => 'google']]],
        'text' => [
          '#markup' => new TranslatableMarkup('Each location’s Map image is hidden while "Embedded Google map" is selected. The chosen images are kept, so switching back restores them.'),
        ],
      ];
    }
    foreach ($element['locations']['items'] ?? [] as $i => $box) {
      if (!is_int($i)) {
        continue;
      }
      foreach ($definition['lists']['locations']['fields'] as $field => $def) {
        if (empty($def['map_types']) || !isset($box[$field])) {
          continue;
        }
        $element['locations']['items'][$i][$field]['#states']['visible'] = $visible($def['map_types']);
        if (!empty($def['required_with_map'])) {
          // The field is only visible while a map type is chosen, and it is
          // required then, so the asterisk and aria-required always match
          // what the editor sees. Validation checks it (no HTML5 required,
          // which would block the hidden field and the grid layout).
          $element['locations']['items'][$i][$field]['#label_attributes']['class'] = ['js-form-required', 'form-required'];
          $element['locations']['items'][$i][$field]['#attributes']['aria-required'] = 'true';
        }
      }
    }
    // 1.3.2: the shared "Alternative text" radios under each map image.
    foreach ($element['locations']['items'] ?? [] as $i => $box) {
      if (is_int($i) && isset($box['map_alt'], $box['map_alt_text'])) {
        $picked = AltText::loadMedia((string) ($section['locations'][$i]['map_image'] ?? ''));
        AltText::decorate($element['locations']['items'][$i]['map_alt'], $element['locations']['items'][$i]['map_alt_text'], AltText::mediaAlt($picked), implode('-', $parents) . '-loc-' . $i, $picked !== NULL);
      }
    }
    if (isset($element['status']['hs_source'])) {
      // A sub-heading for the closed days part of the merged tab.
      $element['status']['closed_days_heading'] = [
        '#type' => 'html_tag',
        '#tag' => 'h3',
        '#value' => new TranslatableMarkup('Closed days from a Holiday schedule page'),
        '#attributes' => ['class' => ['mk-builder__subheading']],
        '#weight' => (float) ($element['status']['hs_source']['#weight'] ?? 0) - 0.5,
      ];
    }
    if (!OfficeHoursCardHolidays::available() && isset($element['status']['hs_source'])) {
      $element['status']['hs_source']['#access'] = FALSE;
      $element['status']['hs_service']['#access'] = FALSE;
      $element['status']['hs_off'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => new TranslatableMarkup('The Holiday and Closure Schedule module is not enabled on this site, so closures come only from the list below.'),
        '#attributes' => ['class' => ['mk-builder__help']],
        '#weight' => (float) ($element['status']['closed_days_heading']['#weight'] ?? 0) + 0.1,
      ];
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
    $locs = array_values(array_filter($section['locations'] ?? [], static fn (array $l): bool => !OfficeHoursCardData::isEmptyItem('locations', $l)));
    foreach ($locs as $loc) {
      if ($loc['name'] === 'EXAMPLE Services Center' && $loc['phone'] === '704-555-0100') {
        $notes[] = new TranslatableMarkup('Editor note: the example location is still here. Replace it with a real office. Visitors do not see this note.');
      }
    }
    if ($section['variant'] === 'grid' && in_array($section['map_type'], ['image', 'google'], TRUE)) {
      $notes[] = new TranslatableMarkup('Editor note: the Multi-location grid does not show maps. Each card keeps its Get directions link. Use the Single card or Compact sidebar layout to show a map. Visitors do not see this note.');
    }
    if ($section['variant'] === 'grid' && count($locs) === 1) {
      $notes[] = new TranslatableMarkup('Editor note: the grid is meant for several locations. For one office, the Single card layout shows the full hours table. Visitors do not see this note.');
    }
    if ($section['variant'] === 'compact' && count($locs) > 3) {
      $notes[] = new TranslatableMarkup('Editor note: the compact layout is meant for a sidebar with one to three offices. For @n locations, the grid is easier to scan. Visitors do not see this note.', ['@n' => count($locs)]);
    }
    if (trim($section['hs_source']) !== '') {
      if (!OfficeHoursCardHolidays::available()) {
        $notes[] = new TranslatableMarkup('Editor note: a Holiday schedule page is set, but the Holiday and Closure Schedule module is not enabled, so it is ignored. Visitors do not see this note.');
      }
      else {
        $hs = OfficeHoursCardHolidays::load($section['hs_source'], (int) $section['hs_service']);
        $notes[] = $hs['error'] !== ''
          ? new TranslatableMarkup('Editor note: @msg Visitors do not see this note.', ['@msg' => OfficeHoursCardHolidays::message($hs['error'])])
          : new TranslatableMarkup('Editor note: holidays come from "@page" (column "@col"): @n closed days. Visitors do not see this note.', ['@page' => $hs['page'], '@col' => $hs['column'] ?: '-', '@n' => count($hs['items'])]);
      }
    }
    $today = (new \DateTimeImmutable('now', new \DateTimeZone(OfficeHoursCardRenderer::TZ)))->format('Y-m-d');
    $all = array_filter($section['closures'] ?? [], static fn (array $c): bool => !OfficeHoursCardData::isEmptyItem('closures', $c));
    $past = array_filter($all, static fn (array $c): bool => ($c['end'] ?: $c['start']) < $today);
    if ($past) {
      $notes[] = new TranslatableMarkup('Editor note: @n closed days have passed and no longer affect the status badge. You can remove them. Visitors do not see this note.', ['@n' => count($past)]);
    }
    foreach (['directions_text', 'details_text', 'full_hours_text'] as $k) {
      if (preg_match('/^(click here|here|more|read more|learn more|link)$/i', trim($section[$k]))) {
        $notes[] = new TranslatableMarkup('Editor note: a link says "@t". Say where it goes, for example "See full hours". Visitors do not see this note.', ['@t' => $section[$k]]);
      }
    }
    return $notes;
  }

}
