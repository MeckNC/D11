<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Element;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\responsive_google_map\MapData;
use Drupal\responsive_google_map\MapInput;
use GuzzleHttp\RequestOptions;

/**
 * Form element for entering one Google map.
 *
 * Shared by the Layout Builder block and the field widget. The editor pastes
 * a Google Maps link, short share link, "Embed a map" code or an address; the
 * input is validated on the server and stored in a normalized form (embed
 * code is reduced to its validated map data, short links to the full link),
 * so nothing pasted is ever output as HTML.
 *
 * Usage:
 * @code
 * $form['map'] = [
 *   '#type' => 'responsive_google_map',
 *   '#default_value' => $map,
 *   '#require_map' => TRUE,
 * ];
 * @endcode
 *
 * The submitted value is a flat, normalized map array (see MapData).
 */
#[FormElement('responsive_google_map')]
class ResponsiveGoogleMap extends FormElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return [
      '#input' => TRUE,
      '#tree' => TRUE,
      '#default_value' => [],
      '#require_map' => FALSE,
      '#theme_wrappers' => ['container'],
      '#process' => [
        [static::class, 'processMap'],
      ],
      '#element_validate' => [
        [static::class, 'validateMap'],
      ],
      '#attached' => [
        'library' => ['responsive_google_map/form'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state) {
    if ($input === FALSE) {
      return MapData::normalize(($element['#default_value'] ?? []) + MapData::defaults());
    }
    return is_array($input) ? $input : [];
  }

  /**
   * Builds the child elements.
   */
  public static function processMap(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $map = MapData::normalize(($element['#default_value'] ?? []) + MapData::defaults());
    $required = !empty($element['#require_map']);
    $element['#attributes']['class'][] = 'rgm-form';

    $element['source'] = [
      '#type' => 'textarea',
      '#title' => new TranslatableMarkup('Google Maps link, embed code, or address'),
      '#description' => new TranslatableMarkup('Paste one of: a link from Google Maps (Share &gt; Copy link, or the address bar), the code from Share &gt; Embed a map, or an address or place name such as "600 E 4th St, Charlotte, NC 28202". Only Google Maps is allowed. Embed code is checked and only the map location is kept.'),
      '#default_value' => $map['source'],
      '#rows' => 3,
      '#required' => $required,
      '#maxlength' => MapInput::MAX_INPUT,
      '#attributes' => ['spellcheck' => 'false', 'autocomplete' => 'off'],
    ];
    $element['title'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Map title'),
      '#description' => $required
        ? new TranslatableMarkup('Describes the map for screen reader users, e.g. "Map of Charlotte-Mecklenburg Government Center". Not shown on the page.')
        : new TranslatableMarkup('Required when a map is added. Describes the map for screen reader users, e.g. "Map of Charlotte-Mecklenburg Government Center". Not shown on the page.'),
      '#default_value' => $map['title'],
      '#maxlength' => 255,
      '#required' => $required,
    ];
    $element['location'] = [
      '#type' => 'textarea',
      '#title' => new TranslatableMarkup('Location text shown below the map'),
      '#description' => new TranslatableMarkup('The address or place name as text, for people who cannot see or use the map. Leave empty to use the place name or address from the link. Required when the link only has coordinates.'),
      '#default_value' => $map['location'],
      '#rows' => 2,
      '#maxlength' => 1000,
    ];
    $element['directions'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Show a "Get directions" link'),
      '#default_value' => $map['directions'],
    ];
    $element['click_to_load'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Click to load'),
      '#description' => new TranslatableMarkup('Show a placeholder with a "Load interactive map" button instead of the map. Nothing is loaded from Google until the button is pressed (privacy and page speed).'),
      '#default_value' => $map['click_to_load'],
    ];

    $element['display'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Map size and options'),
      '#open' => FALSE,
    ];
    $element['display']['aspect'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Shape'),
      '#description' => new TranslatableMarkup('The map always fills the width of its column and keeps this shape.'),
      '#options' => [
        '16x9' => new TranslatableMarkup('Widescreen (16:9)'),
        '4x3' => new TranslatableMarkup('Standard (4:3)'),
        '1x1' => new TranslatableMarkup('Square (1:1)'),
        '21x9' => new TranslatableMarkup('Panorama (21:9)'),
        'fixed' => new TranslatableMarkup('Fixed height'),
      ],
      '#default_value' => $map['aspect'],
    ];
    $element['display']['height'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Height'),
      '#description' => new TranslatableMarkup('Shrinks on short screens.'),
      '#options' => array_combine(MapData::HEIGHTS, array_map(static fn(int $h) => new TranslatableMarkup('@h pixels', ['@h' => $h]), MapData::HEIGHTS)),
      '#default_value' => $map['height'],
    ];
    // #states needs the final name of the shape select.
    $name = self::childName($element, ['display', 'aspect']);
    $element['display']['height']['#states'] = [
      'visible' => [':input[name="' . $name . '"]' => ['value' => 'fixed']],
    ];
    $zoom_options = [0 => new TranslatableMarkup('Automatic')];
    foreach (range(1, 21) as $level) {
      $zoom_options[$level] = match ($level) {
        3 => new TranslatableMarkup('3 (continent)'),
        10 => new TranslatableMarkup('10 (city)'),
        15 => new TranslatableMarkup('15 (streets)'),
        18 => new TranslatableMarkup('18 (buildings)'),
        default => (string) $level,
      };
    }
    $element['display']['zoom'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Zoom'),
      '#options' => $zoom_options,
      '#default_value' => $map['zoom'],
    ];
    $element['display']['map_type'] = [
      '#type' => 'radios',
      '#title' => new TranslatableMarkup('Map type'),
      '#options' => [
        'roadmap' => new TranslatableMarkup('Map'),
        'satellite' => new TranslatableMarkup('Satellite'),
      ],
      '#default_value' => $map['map_type'],
    ];
    $element['display']['note'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => new TranslatableMarkup('Zoom and map type apply to links and addresses. Embed code keeps the view chosen on Google Maps.'),
      '#attributes' => ['class' => ['description']],
    ];
    return $element;
  }

  /**
   * Validates the input and stores the normalized map.
   */
  public static function validateMap(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $value = is_array($element['#value'] ?? NULL) ? $element['#value'] : [];
    $map = MapData::normalize($value);
    $raw_source = trim(is_string($value['source'] ?? NULL) ? $value['source'] : '');

    if ($raw_source === '') {
      // Empty map: allowed unless required (core's #required already flagged
      // the empty source field in that case).
      $form_state->setValueForElement($element, ['source' => ''] + $map);
      return;
    }

    $parsed = MapInput::parse($raw_source, [static::class, 'resolveShortLink']);
    if (isset($parsed['error'])) {
      $form_state->setError($element['source'], new TranslatableMarkup('@field: @error', [
        '@field' => $element['source']['#title'],
        '@error' => $parsed['error'],
      ]));
      return;
    }

    if ($map['title'] === '') {
      $form_state->setError($element['title'], new TranslatableMarkup('Enter a map title. Screen readers use it to describe the map.'));
    }
    elseif (MapData::isVagueTitle($map['title'])) {
      $form_state->setError($element['title'], new TranslatableMarkup('Map title: "@title" does not say what the map shows. Use a title like "Map of Charlotte-Mecklenburg Government Center".', ['@title' => $map['title']]));
    }
    if (MapData::visibleLocation($map, $parsed) === '') {
      $form_state->setError($element['location'], new TranslatableMarkup('Enter the location text (address or place name). This map has no place name to show as text below the map.'));
    }

    $map['source'] = $parsed['canonical'];
    $form_state->setValueForElement($element, $map);
  }

  /**
   * Looks up where a short share link redirects to (one hop, no content).
   */
  public static function resolveShortLink(string $url): ?string {
    try {
      $response = \Drupal::httpClient()->request('GET', $url, [
        RequestOptions::ALLOW_REDIRECTS => FALSE,
        RequestOptions::TIMEOUT => 5,
        RequestOptions::CONNECT_TIMEOUT => 3,
        RequestOptions::HTTP_ERRORS => FALSE,
        RequestOptions::HEADERS => ['Accept' => 'text/html'],
      ]);
    }
    catch (\Throwable $e) {
      \Drupal::logger('responsive_google_map')->warning('Could not resolve the short link @url: @message', [
        '@url' => $url,
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
    $status = $response->getStatusCode();
    $location = $response->getHeaderLine('Location');
    return $status >= 300 && $status < 400 && $location !== '' ? $location : NULL;
  }

  /**
   * Returns the HTML name of a child element before it is built.
   */
  private static function childName(array $element, array $children): string {
    $parents = array_merge($element['#parents'], $children);
    $first = array_shift($parents);
    return $first . ($parents ? '[' . implode('][', $parents) . ']' : '');
  }

}
