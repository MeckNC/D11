<?php

namespace Drupal\property_map\Element;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\property_map\CategoryColors;
use Drupal\property_map\DirectoryCsv;
use Drupal\property_map\DirectoryData;

/**
 * The property map editor (1.1.0), laid out like the spec builders.
 *
 * Groups: "Title and intro" (open), "Categories", "Locations" (each location
 * a collapsible item with a summary line, Move up, Move down and Remove
 * buttons) and a closed "Advanced (site staff)" group. Coordinates sit in a
 * closed "Map pin (site staff)" group in each location. Values keep their
 * 1.0 names (#parents), so saved data, the value callback and the
 * location_exchange JSON page are unchanged; 1.1.0 adds alt_mode per
 * location (the shared "Alternative text" radios).
 */
#[FormElement('property_map_editor')]
final class DirectoryEditor extends FormElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo(): array {
    return [
      '#input' => TRUE,
      '#tree' => TRUE,
      '#process' => [[self::class, 'processEditor']],
      '#element_validate' => [[self::class, 'validateEditor']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state): array {
    return DirectoryData::normalize(is_array($input) ? $input : (array) ($element['#default_value'] ?? []));
  }

  /**
   * The image media types offered by the picker.
   *
   * @return string[]
   *   Media type IDs.
   */
  public static function imageBundles(): array {
    $bundles = [];
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $type) {
      $source = $type->getSource();
      if ($source->getPluginId() === 'acquia_dam_asset:image' || $source->getSourceFieldDefinition($type)?->getType() === 'image') {
        $bundles[] = $type->id();
      }
    }
    return $bundles;
  }

  /**
   * Builds the groups, the categories and the location items.
   */
  public static function processEditor(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $data = DirectoryData::normalize($element['#value']);
    $parents = $element['#parents'];
    $wrapper = 'pm-editor-' . substr(hash('sha256', implode('-', $parents)), 0, 12);
    $focus = (string) ($form_state->get(['pm_focus', $wrapper]) ?? '');
    $element['#pm_wrapper'] = $wrapper;
    $element['#prefix'] = '<div id="' . $wrapper . '" class="pm-editor">';
    $element['#suffix'] = '</div>';
    $element['#attached']['library'][] = 'property_map/editor';
    $at = static fn (string ...$keys): array => array_merge($parents, $keys);

    // Title and intro.
    $element['title_intro'] = [
      '#type' => 'details',
      '#title' => t('Title and intro'),
      '#open' => TRUE,
      '#weight' => -100,
    ];
    foreach (Heading::formElements($data) as $key => $field) {
      $element['title_intro'][$key] = $field + ['#parents' => $at($key)];
    }
    // Keep the shared Title field first (#weight -10), then add the map note.
    // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
    $element['title_intro']['heading']['#description'] = t('@help Its visible heading also names the map region.', ['@help' => t(Heading::HELP['heading'])]);
    $element['title_intro']['map_title'] = [
      '#type' => 'textfield',
      '#title' => t('Map name for screen readers (optional)'),
      '#default_value' => $data['map_title'],
      '#maxlength' => 200,
      '#description' => t('Leave empty to use the Title. Not used when the map has its own heading. For example: "Map of county recycling centers".'),
      '#parents' => $at('map_title'),
      '#weight' => 50,
    ];

    // Map heading (1.4.0): a visible heading above the map, optional.
    $element['map_heading_group'] = [
      '#type' => 'details',
      '#title' => t('Map heading'),
      '#open' => $data['map_heading'] !== '',
      '#weight' => -97,
    ];
    $element['map_heading_group']['map_heading'] = [
      '#type' => 'textfield',
      '#title' => t('Map heading (optional)'),
      '#default_value' => $data['map_heading'],
      '#maxlength' => 200,
      '#description' => t('Shows above the map, and names the map for screen readers. For example: "Clinic map". Leave empty for no heading.'),
      '#parents' => $at('map_heading'),
    ];
    $element['map_heading_group']['map_heading_level'] = [
      '#type' => 'select',
      '#title' => t('Map heading level'),
      '#options' => Heading::levelOptions(2),
      '#default_value' => $data['map_heading_level'],
      '#description' => t('Usually one level below the Title: if the Title is H2, choose H3.'),
      '#parents' => $at('map_heading_level'),
    ];

    // Layout and printing (1.4.0).
    $element['layout_group'] = [
      '#type' => 'details',
      '#title' => t('Layout and printing'),
      '#open' => TRUE,
      '#weight' => -95,
    ];
    $element['layout_group']['layout'] = [
      '#type' => 'radios',
      '#title' => t('Where the listings go'),
      '#options' => [
        DirectoryData::LAYOUT_COLUMNS => t('Beside the map'),
        DirectoryData::LAYOUT_SCROLL => t('Beside the map, in a scrolling list'),
        DirectoryData::LAYOUT_BELOW => t('Below the map'),
      ],
      '#default_value' => $data['layout'],
      '#parents' => $at('layout'),
      DirectoryData::LAYOUT_COLUMNS => ['#description' => t('The page scrolls and the map stays in view. Good for short lists.')],
      DirectoryData::LAYOUT_SCROLL => ['#description' => t('The list has its own scroll bar and shows up to 100 locations at once. Good for long lists.')],
      DirectoryData::LAYOUT_BELOW => ['#description' => t('The map is full width, with the listings under it in two columns.')],
    ];
    $element['layout_group']['show_print'] = [
      '#type' => 'checkbox',
      '#title' => t('Show a "Print or save as PDF" button'),
      '#default_value' => $data['show_print'],
      '#description' => t('Prints every location that matches the visitor\'s search as a table, without the map.'),
      '#parents' => $at('show_print'),
    ];
    $show_print_name = $at('show_print');
    $show_print_name = array_shift($show_print_name) . '[' . implode('][', $show_print_name) . ']';
    $element['layout_group']['print_title'] = [
      '#type' => 'textfield',
      '#title' => t('Title of the printed list (optional)'),
      '#default_value' => $data['print_title'],
      '#maxlength' => 200,
      '#description' => t('The heading on the printed page, and the title of the PDF. For example: "Free and Reduced-Cost Clinics in Mecklenburg County". Leave empty to use the Title.'),
      '#parents' => $at('print_title'),
      '#states' => ['visible' => [':input[name="' . $show_print_name . '"]' => ['checked' => TRUE]]],
    ];
    $element['layout_group']['show_directions'] = [
      '#type' => 'checkbox',
      '#title' => t('Show a Directions button on each location'),
      '#default_value' => $data['show_directions'],
      '#description' => t('Opens Google Maps directions to the address. Leave this off when some addresses are not places people can visit.'),
      '#parents' => $at('show_directions'),
    ];

    // Where the locations come from (1.4.0). The block's own categories and
    // locations are kept while a file is used.
    $input_name = static fn(string $key): string => $parents[0] . '[' . implode('][', array_merge(array_slice($parents, 1), [$key])) . ']';
    $from_block = ['visible' => [':input[name="' . $input_name('source') . '"]' => ['value' => DirectoryData::SOURCE_BLOCK]]];
    $from_file = ['visible' => [':input[name="' . $input_name('source') . '"]' => ['value' => DirectoryData::SOURCE_FILE]]];
    $saved_file = (string) ($element['#default_value']['data_file'] ?? '');
    $file_media = DirectoryCsv::loadMedia(DirectoryCsv::pickedUuid($data, $saved_file));
    $element['data_source'] = [
      '#type' => 'details',
      '#title' => t('Location data'),
      '#open' => TRUE,
      '#weight' => -92,
    ];
    $element['data_source']['source'] = [
      '#type' => 'radios',
      '#title' => t('Where the locations come from'),
      '#options' => [
        DirectoryData::SOURCE_BLOCK => t('Entered in this block'),
        DirectoryData::SOURCE_FILE => t('A CSV file (up to @max locations)', ['@max' => DirectoryCsv::MAX_ROWS]),
      ],
      '#default_value' => $data['source'],
      '#description' => t('A CSV file suits a long list kept in a spreadsheet. Its first row names the columns, in any order: Name and Address (both required), Phone, Category, Description and Web address. Latitude and Longitude are optional: pins are found from the address. Categories come from the Category column. Images cannot come from a file.'),
      '#parents' => $at('source'),
    ];
    $file_types = DirectoryCsv::mediaTypes();
    if ($file_types && MediaPicker::available()) {
      $element['data_source']['data_file_pick'] = MediaPicker::specElement([
        'title' => 'Location file (CSV)',
        'description' => 'A .csv document in the Media Library (in Excel: File > Save As > "CSV UTF-8").',
      ], $file_types, $file_media?->id(), 'document') + ['#parents' => $at('data_file_pick')];
    }
    else {
      // The saved file is kept (blockSubmit()) when it cannot be picked.
      $element['data_source']['data_file_pick'] = [
        '#type' => 'item',
        '#markup' => t('The Media Library, or a document type that allows .csv files, is not available on this site, so the file cannot be changed here.'),
        '#input' => FALSE,
      ];
    }
    $element['data_source']['data_file_pick']['#states'] = $from_file;
    $element['data_source']['file_tools'] = DirectoryCsv::tools($file_media) + ['#states' => $from_file];

    // Categories: the location menus follow this box as soon as it changes.
    $categories = DirectoryData::categories($data['categories']);
    $element['categories_group'] = [
      '#type' => 'details',
      '#title' => t('Categories'),
      '#open' => $categories === [],
      '#weight' => -90,
    ];
    $element['categories_group']['from_file'] = [
      '#type' => 'container',
      '#states' => $from_file,
      'text' => ['#markup' => '<p class="mk-builder__help">' . t('These are the categories in the file. Choose a color for each one here. Categories from a new file show after you save the block.') . '</p>'],
    ];
    $element['categories_group']['categories'] = [
      '#states' => $from_block,
      '#type' => 'textarea',
      '#title' => t('Categories, one per line'),
      '#default_value' => $data['categories'],
      '#rows' => 4,
      '#description' => t('Each location gets one category. Visitors can filter by category, and each one gets a number on the map. For example: "Recycling center".'),
      '#parents' => $at('categories'),
      '#ajax' => [
        'callback' => [self::class, 'categoriesAjax'],
        'event' => 'change',
        'disable-refocus' => TRUE,
        'progress' => ['type' => 'none'],
      ],
      '#submit' => [[self::class, 'rebuild']],
      '#limit_validation_errors' => [],
      '#pm_action' => 'categories',
      '#pm_depth' => 1,
      '#pm_adepth' => 2,
    ];
    // Without JavaScript the menus update with this button.
    $element['categories_group']['refresh'] = self::action(t('Update category menus'), 'refresh', $wrapper, -1, ['js-hide'], 2);
    // 1.1.4: a MeckNC Colors picker per category (Addendum 18).
    $element['categories_group']['colors'] = self::colorElements($data, self::colorCategories($data, $file_media), $at, $wrapper);

    // Locations.
    $locations = $data['locations'];
    if (!$locations) {
      $locations = [['id' => \Drupal::service('uuid')->generate()]];
    }
    $count = count($locations);
    $element['locations_group'] = [
      '#type' => 'details',
      '#title' => t('Locations (@count)', ['@count' => $count]),
      '#states' => $from_block,
      '#open' => TRUE,
      '#weight' => -80,
      '#description' => t('Visitors see the locations in A–Z order. Open a location to edit it.'),
    ];
    $element['locations_group']['locations'] = [
      '#type' => 'container',
      '#parents' => $at('locations'),
      '#tree' => TRUE,
    ];
    $bundles = self::imageBundles();
    $picker = $bundles && MediaPicker::available();
    $category_options = ['' => t('- Choose a category -')] + $categories;
    foreach (array_values($locations) as $i => $location) {
      $location += [
        'id' => \Drupal::service('uuid')->generate(),
        'name' => '',
        'address' => '',
        'phone' => '',
        'description' => '',
        'category' => '',
        'node_uuid' => '',
        'url' => '',
        'media_uuid' => '',
        'alt_mode' => '',
        'alt' => '',
        'latitude' => '',
        'longitude' => '',
        'coordinate_source' => '',
      ];
      $n = $i + 1;
      $item_parents = $at('locations', (string) $i);
      $name = trim((string) $location['name']);
      $summary = array_filter([$name, $categories[$location['category']] ?? '']);
      $empty = $name === '' && trim((string) $location['address']) === '';
      $item = [
        '#type' => 'details',
        '#title' => $summary ? t('@n. @summary', ['@n' => $n, '@summary' => implode(' · ', $summary)]) : t('Location @n', ['@n' => $n]),
        // Closed, except a new or empty location and the one the last
        // button pointed to; validateEditor() opens one with an error.
        '#open' => $empty || (bool) preg_match('/-(?:up|down|remove|locations)-' . $i . '(?:-name)?$/', $focus),
        '#attributes' => ['class' => ['mk-builder__item']],
        '#parents' => $item_parents,
      ];
      $item['id'] = ['#type' => 'hidden', '#value' => $location['id'], '#parents' => array_merge($item_parents, ['id'])];
      foreach ([
        'name' => [
          t('Location name'),
          255,
          t('Names the map pin and the card. For example: "North Mecklenburg Recycling Center".'),
        ],
        'address' => [
          t('Address'),
          500,
          t('The street address, so people can find it even when the map does not load. For example: "600 Sunset Road, Charlotte, NC 28216".'),
        ],
      ] as $key => [$title, $max, $help]) {
        $item[$key] = [
          '#type' => 'textfield',
          '#title' => $title,
          '#default_value' => $location[$key],
          '#maxlength' => $max,
          '#description' => $help,
          // Required for a location that is used; an empty one is left out.
          '#label_attributes' => ['class' => ['js-form-required', 'form-required']],
          '#attributes' => ['aria-required' => 'true'],
          '#parents' => array_merge($item_parents, [$key]),
        ];
      }
      $item['phone'] = [
        '#type' => 'textfield',
        '#title' => t('Phone (optional)'),
        '#default_value' => $location['phone'],
        '#maxlength' => 60,
        '#description' => t('Shown on the card and in the printed list. For example: "704-336-4700".'),
        '#parents' => array_merge($item_parents, ['phone']),
      ];
      $item['category'] = [
        '#type' => 'select',
        '#title' => t('Category'),
        '#options' => $category_options,
        '#default_value' => isset($categories[$location['category']]) ? $location['category'] : '',
        '#description' => $categories ? t('From the Categories list above.') : t('Add categories in the Categories group first.'),
        '#label_attributes' => ['class' => ['js-form-required', 'form-required']],
        '#attributes' => ['aria-required' => 'true'],
        '#parents' => array_merge($item_parents, ['category']),
        // Replaced on its own when the Categories box changes.
        '#prefix' => '<div id="' . $wrapper . '-cat-' . $i . '">',
        '#suffix' => '</div>',
        // Options can change in the browser between builds.
        '#validated' => TRUE,
      ];
      $item['description'] = [
        '#type' => 'textarea',
        '#title' => t('Short description (optional)'),
        '#default_value' => $location['description'],
        '#rows' => 2,
        '#maxlength' => 2000,
        '#description' => t('One or two sentences. For example: "Drop off recycling, yard waste and old electronics."'),
        '#parents' => array_merge($item_parents, ['description']),
      ];
      $node = $location['node_uuid'] ? \Drupal::service('entity.repository')->loadEntityByUuid('node', $location['node_uuid']) : NULL;
      $item['node'] = [
        '#type' => 'entity_autocomplete',
        '#title' => t('Details page on this site (optional)'),
        '#target_type' => 'node',
        '#default_value' => $node && $node->access('view') ? $node : NULL,
        '#description' => t('Start typing the page title. Or use a web address below, not both.'),
        '#parents' => array_merge($item_parents, ['node']),
      ];
      $item['url'] = [
        '#type' => 'textfield',
        '#title' => t('Or a web address (optional)'),
        '#default_value' => $location['url'],
        '#maxlength' => 500,
        '#description' => t('For example: "https://www.mecknc.gov/recycling" or "/recycling".'),
        '#parents' => array_merge($item_parents, ['url']),
      ];
      // Image: the shared picker and the shared "Alternative text" radios.
      $selected = (string) ($location['image']['target_id'] ?? '');
      $media = $selected !== '' ? AltText::loadMedia($selected) : ($location['media_uuid'] ? AltText::loadMedia($location['media_uuid']) : NULL);
      if ($selected === '' && is_array($location['image'] ?? NULL)) {
        // Removed in this form.
        $media = NULL;
      }
      $media = $media && $media->access('view') ? $media : NULL;
      if ($picker) {
        $item['image'] = MediaPicker::specElement(['title' => 'Image (optional)'], $bundles, $media?->id(), 'image', TRUE);
      }
      else {
        $item['image'] = [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => t('Images need the Media Library module and an image media type.'),
        ];
      }
      $item['image']['#parents'] = array_merge($item_parents, ['image']);
      $alt = AltText::elements('alt_mode', 'alt', DirectoryData::altMode($location), (string) $location['alt'], AltText::mediaAlt($media), [
        'picked' => $media !== NULL,
        'id' => $wrapper . '-alt-' . $i,
        'help' => t('What a screen reader says for the image on the card. Choose Decorative when the name and description already say what it shows.'),
      ]);
      $alt['alt_mode']['#parents'] = array_merge($item_parents, ['alt_mode']);
      $alt['alt']['#parents'] = array_merge($item_parents, ['alt']);
      $item += $alt;
      // Map pin: site staff only; most locations are looked up from the address.
      $has_coordinates = DirectoryData::coordinatesValid($location['latitude'], $location['longitude']);
      $item['pin'] = [
        '#type' => 'details',
        '#title' => t('Map pin (site staff)'),
        '#open' => FALSE,
        '#attributes' => ['class' => ['mk-builder__subgroup']],
        '#description' => t('The pin is found from the address when you save. Change these only to fix a wrong pin.'),
      ];
      $cached = !$has_coordinates && trim((string) $location['address']) !== '' ? \Drupal::service('property_map.geocoder')->coordinates($location['address']) : NULL;
      $item['pin']['status'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $has_coordinates ? t('This pin uses the latitude and longitude below.') : ($cached ? t('This pin was found from the address.') : t('No pin yet. It is looked up when you save.')),
        '#attributes' => ['class' => ['mk-builder__help']],
      ];
      foreach ([
        'latitude' => [
          t('Latitude (optional)'),
          90,
          t('For example: 35.2271. Leave both empty to use the address.'),
        ],
        'longitude' => [
          t('Longitude (optional)'),
          180,
          t('For example: -80.8431.'),
        ],
      ] as $key => [$title, $bound, $help]) {
        $item['pin'][$key] = [
          '#type' => 'number',
          '#title' => $title,
          '#min' => -$bound,
          '#max' => $bound,
          '#step' => 'any',
          '#default_value' => $location[$key],
          '#description' => $help,
          '#parents' => array_merge($item_parents, [$key]),
        ];
      }
      $item['pin']['coordinate_source'] = [
        '#type' => 'textfield',
        '#title' => t('Where the latitude and longitude come from (optional)'),
        '#maxlength' => 1000,
        '#default_value' => $location['coordinate_source'],
        '#description' => t('For example: "County GIS parcel layer". Do not copy them from Google Maps.'),
        '#parents' => array_merge($item_parents, ['coordinate_source']),
      ];
      $item['pin']['retry'] = [
        '#type' => 'checkbox',
        '#title' => t('Look up the pin from the address again when saving'),
        '#parents' => array_merge($item_parents, ['retry']),
      ];
      // Move and Remove.
      $item_name = $name !== '' ? $name : (string) t('Location @n', ['@n' => $n]);
      $item['ops'] = ['#type' => 'container', '#attributes' => ['class' => ['mk-builder__ops']]];
      if ($i > 0) {
        $item['ops']['up'] = self::action(
          t('Move up'),
          'up',
          $wrapper,
          $i,
          [],
          4,
          t('Move up: location @n, @name', ['@n' => $n, '@name' => $item_name]),
          5,
        );
      }
      if ($i < $count - 1) {
        $item['ops']['down'] = self::action(
          t('Move down'),
          'down',
          $wrapper,
          $i,
          [],
          4,
          t('Move down: location @n, @name', ['@n' => $n, '@name' => $item_name]),
          5,
        );
      }
      $item['ops']['remove'] = self::action(
        t('Remove'),
        'remove',
        $wrapper,
        $i,
        ['mk-builder__op--remove'],
        4,
        t('Remove: location @n, @name', ['@n' => $n, '@name' => $item_name]),
        5,
      );
      $element['locations_group']['locations'][$i] = $item;
    }
    $element['locations_group']['add'] = self::action(t('Add another location'), 'add', $wrapper, -1, ['mk-builder__op--add'], 2);

    // Advanced (site staff).
    $element['advanced'] = [
      '#type' => 'details',
      '#title' => t('Advanced (site staff)'),
      '#open' => FALSE,
      '#weight' => 100,
    ];
    $element['advanced']['batch_size'] = [
      '#type' => 'number',
      '#title' => t('Locations per page'),
      '#min' => 1,
      '#max' => 100,
      '#required' => TRUE,
      '#default_value' => $data['batch_size'],
      '#description' => t('How many cards show before "Load more". For example: 10. The scrolling list always shows up to 100.'),
      '#parents' => $at('batch_size'),
    ];
    if (\Drupal::currentUser()->hasPermission('administer location exchange') && \Drupal::service('router.route_provider')->getRoutesByNames(['location_exchange.manage'])) {
      $element['advanced']['exchange'] = [
        '#type' => 'link',
        '#title' => t('Import or export saved locations as JSON (opens in a new tab)'),
        '#url' => Url::fromRoute('location_exchange.manage'),
        '#attributes' => ['target' => '_blank', 'rel' => 'noopener'],
        '#prefix' => '<p>',
        '#suffix' => ' ' . t('Save this block and the layout first.') . '</p>',
      ];
    }
    return $element;
  }

  /**
   * An editor button (AJAX, no validation).
   */
  private static function action($label, string $action, string $wrapper, int $index, array $classes = [], int $depth = 2, $aria = NULL, int $adepth = 2): array {
    $button = [
      '#type' => 'submit',
      '#name' => $wrapper . '-' . $action . ($index >= 0 ? '-' . $index : ''),
      '#value' => $label,
      '#pm_action' => $action,
      '#pm_index' => $index,
      '#pm_depth' => $depth,
      '#pm_adepth' => $adepth,
      '#submit' => [[self::class, 'rebuild']],
      '#limit_validation_errors' => [],
      '#attributes' => ['class' => array_merge(['mk-builder__op'], $classes)],
      '#ajax' => [
        'callback' => [self::class, 'refresh'],
        'wrapper' => $wrapper,
        'disable-refocus' => TRUE,
      ],
    ];
    if ($aria !== NULL) {
      $button['#attributes']['aria-label'] = (string) $aria;
    }
    return $button;
  }

  /**
   * The editor's user input and its #parents, from a triggering element.
   */
  private static function editorParents(array $trigger): array {
    return array_slice($trigger['#parents'], 0, -1 * (int) ($trigger['#pm_depth'] ?? 2));
  }

  /**
   * Adds, moves or removes a location, or refreshes the category menus.
   */
  public static function rebuild(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    $action = (string) $trigger['#pm_action'];
    $index = (int) ($trigger['#pm_index'] ?? -1);
    $parents = self::editorParents($trigger);
    $input = &$form_state->getUserInput();
    $data = (array) NestedArray::getValue($input, $parents);
    $locations = array_values(array_filter((array) ($data['locations'] ?? []), 'is_array'));
    $wrapper = 'pm-editor-' . substr(hash('sha256', implode('-', $parents)), 0, 12);
    $focus = '';
    $message = '';
    switch ($action) {
      case 'add':
        $locations[] = ['id' => \Drupal::service('uuid')->generate()];
        $index = count($locations) - 1;
        $focus = "$wrapper-locations-$index-name";
        $message = t('Location @n added.', ['@n' => $index + 1]);
        break;

      case 'up':
      case 'down':
        $to = $action === 'up' ? $index - 1 : $index + 1;
        if (isset($locations[$index], $locations[$to])) {
          [$locations[$index], $locations[$to]] = [$locations[$to], $locations[$index]];
          $focus = "$wrapper-$action-$to";
          $message = t('Moved to position @n.', ['@n' => $to + 1]);
        }
        break;

      case 'remove':
        if (isset($locations[$index])) {
          array_splice($locations, $index, 1);
          if (!$locations) {
            $locations[] = ['id' => \Drupal::service('uuid')->generate()];
          }
          $to = min($index, count($locations) - 1);
          $focus = "$wrapper-remove-$to";
          $message = t('Location @n removed.', ['@n' => $index + 1]);
        }
        break;

      default:
        // Category menus: rebuilt from the input as it is.
        break;
    }
    $data['locations'] = $locations;
    NestedArray::setValue($input, $parents, $data);
    $form_state->set(['pm_focus', $wrapper], $focus);
    $form_state->set(['pm_message', $wrapper], (string) $message);
    $form_state->setRebuild();
  }

  /**
   * The categories that get a color: the file's, or the block's own.
   */
  private static function colorCategories(array $data, $file_media): array {
    $text = $data['source'] === DirectoryData::SOURCE_FILE && $file_media
      ? DirectoryCsv::toData(DirectoryCsv::read($file_media)['rows'])['categories']
      : $data['categories'];
    return DirectoryData::categories((string) $text);
  }

  /**
   * Returns the rebuilt editor, focuses the right control and announces.
   */
  public static function refresh(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $element = NestedArray::getValue($form, array_slice($trigger['#array_parents'], 0, -1 * (int) ($trigger['#pm_adepth'] ?? 2)));
    $response = new AjaxResponse();
    if (!is_array($element) || empty($element['#pm_wrapper'])) {
      return $response;
    }
    $wrapper = $element['#pm_wrapper'];
    $response->addCommand(new ReplaceCommand('#' . $wrapper, $element));
    $focus = (string) ($form_state->get(['pm_focus', $wrapper]) ?? '');
    if ($focus !== '') {
      if (preg_match('/-locations-(\d+)-name$/', $focus, $m)) {
        $selector = '#' . $wrapper . ' [name$="[locations][' . $m[1] . '][name]"]';
      }
      else {
        // A Move button at the list's end is gone: the other Move button,
        // then Remove.
        $name = $focus;
        if (preg_match('/^(.*)-(up|down|remove)-(\d+)$/', $focus, $m)) {
          $ops = $element['locations_group']['locations'][(int) $m[3]]['ops'] ?? [];
          foreach ([$m[2], $m[2] === 'up' ? 'down' : 'up', 'remove'] as $op) {
            if (isset($ops[$op])) {
              $name = $m[1] . '-' . $op . '-' . $m[3];
              break;
            }
          }
        }
        $selector = '[name="' . $name . '"]';
      }
      $response->addCommand(new InvokeCommand($selector, 'trigger', ['focus']));
    }
    $message = (string) ($form_state->get(['pm_message', $wrapper]) ?? '');
    if ($message !== '') {
      $response->addCommand(new AnnounceCommand($message));
    }
    return $response;
  }

  /**
   * The category color pickers (1.1.4) and the editor warnings.
   *
   * Palette colors only. From 1.1.5 the six legacy colors open on their
   * nearest palette colors (CategoryColors::REMAP); "Keep legacy color
   * #hex" is only offered when the palette cannot draw that color.
   * Warnings never block saving.
   */
  public static function colorElements(array $data, array $categories, callable $at, string $wrapper): array {
    $colors = [
      '#type' => 'fieldset',
      '#title' => t('Category colors'),
      '#description' => t("The color of each category's map markers, number badges and card top bar. Pick from the MeckNC Colors palette. Use a different color for each category, dark enough for the white number (markers are measured against their white outline ring, #ffffff)."),
      '#prefix' => '<div id="' . $wrapper . '-colors">',
      '#suffix' => '</div>',
      '#weight' => 5,
      '#access' => ComponentColors::available(),
      '#attributes' => ['class' => ['pm-category-colors']],
      '#attached' => ['library' => ['property_map/category-colors']],
    ];
    if (!$categories || !ComponentColors::available()) {
      $colors['#access'] = FALSE;
      return $colors;
    }
    $refs = CategoryColors::refs();
    $saved = CategoryColors::saved($data);
    $values = $saved ? $data[CategoryColors::KEY] : [];
    $i = 0;
    foreach ($categories as $key => $label) {
      $c = CategoryColors::resolve($data, (string) $key, $i++);
      $stored = $values[$key] ?? NULL;
      // Kept legacy color: saved as one, or a map from before 1.1.4.
      $legacy = $c['legacy'] && ($stored !== NULL || !$saved);
      if ($legacy) {
        $default = '';
      }
      elseif (!$c['legacy']) {
        $default = $c['value'];
        if (!in_array($default, $refs, TRUE)) {
          $refs[] = $default;
        }
      }
      else {
        // A category added after 1.1.4 gets a palette color, never legacy.
        $default = CategoryColors::suggest($values);
        $values[$key] = $default;
      }
      $colors[$key] = [
        '#type' => 'meck_color_picker',
        '#title' => t('@label', ['@label' => $label]),
        '#default_value' => $default,
        '#refs' => $refs,
        '#shades' => FALSE,
        '#empty_option' => $legacy ? t('Keep legacy color @hex (not in the palette)', ['@hex' => $c['hex']]) : FALSE,
        '#parents' => $at(CategoryColors::KEY, (string) $key),
        '#attributes' => [
          'class' => ['meck-component-color', 'pm-category-color'],
          'data-pm-label' => $label,
        ] + ($legacy ? ['data-pm-legacy' => $c['hex']] : []),
      ];
    }
    $warnings = CategoryColors::warnings([CategoryColors::KEY => $values] + $data, $categories);
    if ($warnings) {
      $items = array_map(static fn($w) => ['#markup' => $w], $warnings);
      $colors['warnings'] = [
        '#theme' => 'item_list',
        '#items' => $items,
        '#title' => t('Check the category colors'),
        '#prefix' => '<div class="messages messages--warning pm-color-warnings" role="status">',
        '#suffix' => '</div>',
        '#weight' => -10,
      ];
    }
    return $colors;
  }

  /**
   * Replaces only the category menus, so focus stays where the editor is.
   */
  public static function categoriesAjax(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $element = NestedArray::getValue($form, array_slice($trigger['#array_parents'], 0, -1 * (int) ($trigger['#pm_adepth'] ?? 2)));
    $response = new AjaxResponse();
    if (!is_array($element) || empty($element['#pm_wrapper'])) {
      return $response;
    }
    foreach ($element['locations_group']['locations'] as $i => $item) {
      if (is_int($i) && isset($item['category'])) {
        $response->addCommand(new ReplaceCommand('#' . $element['#pm_wrapper'] . '-cat-' . $i, $item['category']));
      }
    }
    // 1.1.4: the category color pickers follow the list too.
    if (isset($element['categories_group']['colors'])) {
      $response->addCommand(new ReplaceCommand('#' . $element['#pm_wrapper'] . '-colors', $element['categories_group']['colors']));
    }
    $count = count(DirectoryData::categories((string) ($element['categories_group']['categories']['#value'] ?? '')));
    $response->addCommand(new AnnounceCommand((string) new TranslatableMarkup('Category menus updated: @count categories.', ['@count' => $count])));
    return $response;
  }

  /**
   * Validates each used location; empty ones are left out on save.
   */
  public static function validateEditor(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $data = $form_state->getValue($element['#parents']);
    $categories = DirectoryData::categories((string) ($data['categories'] ?? ''));
    if (($data['source'] ?? '') === DirectoryData::SOURCE_FILE) {
      // The block's own locations are hidden and not used.
      $uuid = DirectoryCsv::pickedUuid((array) $data, (string) ($element['#default_value']['data_file'] ?? ''));
      $read = DirectoryCsv::read(DirectoryCsv::loadMedia($uuid));
      if ($uuid === '') {
        $form_state->setError($element['data_source']['data_file_pick'], t('Location file (CSV): choose the .csv document, or choose "Entered in this block".'));
      }
      elseif ($read['error'] !== '') {
        $form_state->setError($element['data_source']['data_file_pick'], t('Location file (CSV): @error', ['@error' => $read['error']]));
      }
      elseif (!$read['rows']) {
        $form_state->setError($element['data_source']['data_file_pick'], t('Location file (CSV): the file has no locations under its heading row.'));
      }
      return;
    }
    $boxes = &$element['locations_group']['locations'];
    foreach ((array) ($data['locations'] ?? []) as $i => $item) {
      if (!is_array($item) || (trim($item['name'] ?? '') === '' && trim($item['address'] ?? '') === '')) {
        continue;
      }
      $n = $i + 1;
      $errors = [];
      if (trim($item['name'] ?? '') === '') {
        $errors['name'] = t('Location @n: enter a location name.', ['@n' => $n]);
      }
      if (trim($item['address'] ?? '') === '') {
        $errors['address'] = t('Location @n: enter an address.', ['@n' => $n]);
      }
      if (!isset($categories[$item['category'] ?? ''])) {
        $errors['category'] = $categories ? t('Location @n: choose a category.', ['@n' => $n]) : t('Location @n: add categories in the Categories group, then choose one.', ['@n' => $n]);
      }
      if (($item['url'] ?? '') !== '' && !DirectoryData::safeUrl($item['url'])) {
        $errors['url'] = t('Location @n: the web address must start with https://, http:// or one slash, for example "/recycling".', ['@n' => $n]);
      }
      elseif (!empty($item['url']) && !empty($item['node'])) {
        $errors['url'] = t('Location @n: choose a page on this site or a web address, not both.', ['@n' => $n]);
      }
      $media = AltText::loadMedia((string) ($item['image']['target_id'] ?? ''));
      $mode = DirectoryData::altMode($item);
      $alt_error = AltText::error($mode, (string) ($item['alt'] ?? ''), AltText::mediaAlt($media), $media !== NULL);
      if ($alt_error) {
        $errors[$mode === AltText::CUSTOM ? 'alt' : 'alt_mode'] = t('Location @n: @message', [
          '@n' => $n,
          '@message' => $alt_error,
        ]);
      }
      if ((($item['latitude'] ?? '') !== '' || ($item['longitude'] ?? '') !== '') && !DirectoryData::coordinatesValid($item['latitude'] ?? NULL, $item['longitude'] ?? NULL)) {
        $key = !is_numeric($item['latitude'] ?? '') || abs((float) $item['latitude']) > 90 ? 'latitude' : 'longitude';
        $errors[$key] = t('Location @n: enter both latitude and longitude, or leave both empty.', ['@n' => $n]);
      }
      foreach ($errors as $field => $error) {
        if (!isset($boxes[$i])) {
          $form_state->setError($element, $error);
          continue;
        }
        $boxes[$i]['#open'] = TRUE;
        $element['locations_group']['#open'] = TRUE;
        if (in_array($field, ['latitude', 'longitude'], TRUE)) {
          $boxes[$i]['pin']['#open'] = TRUE;
          $form_state->setError($boxes[$i]['pin'][$field], $error);
        }
        else {
          $form_state->setError($boxes[$i][$field], $error);
        }
      }
    }
  }

}
