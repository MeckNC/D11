<?php

declare(strict_types=1);

namespace Drupal\meck_facility_cards\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_facility_cards\FacilitySource;
use Drupal\meck_fontawesome\Icon;
use Drupal\meck_services_cards\Plugin\Block\MeckServicesCardsBlock;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Meck Facility Cards: Meck Services Cards for facilities.
 *
 * The same settings, cards and template as Meck Services Cards, with
 * facilities in place of services (every county site's facilities from the
 * shared index, one card per building) and Category in place of Department.
 * Each card adds the facility's own details: its address with a Directions
 * link, its place (for example "Freedom Park"), its categories, and the
 * services offered there (services whose Facility field names it).
 */
#[Block(
  id: 'meck_facility_cards',
  admin_label: new TranslatableMarkup('Meck Facility Listing'),
  category: new TranslatableMarkup('Meck Listings'),
)]
class MeckFacilityCardsBlock extends MeckServicesCardsBlock {

  /**
   * Settings this block adds to Meck Services Cards', with defaults.
   */
  public const FACILITY_DEFAULTS = [
    'show_address' => TRUE,
    'show_tags' => TRUE,
    'include_projects' => FALSE,
    'include_partners' => FALSE,
    // 1.2.0: grid / list icons visitors can switch with, as on Park Search.
    'view_switch' => FALSE,
  ];

  /**
   * 1.4.0: Filters > Parent location: '' (any), 'current' (the page the
   * listing is on) or a page's node UUID.
   */
  public const PARENT_DEFAULT = '';

  /**
   * 1.3.0: filters by Amenities and Region (term names; empty = all), and
   * the vocabularies their options come from when this site has them.
   */
  public const TERM_FILTERS = [
    'amenities' => ['Amenities', ['meck_facility_amenity', 'meck_park_amenity'], 'Shows facilities with any of these amenities.'],
    'regions' => ['Region', ['meck_region'], 'Shows facilities in any of these regions.'],
  ];

  /**
   * Most category tags on a card.
   */
  public const MAX_TAGS = 3;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('meck_facility_cards.source'),
      $container->get('meck_news_listing.term_options'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return static::FACILITY_DEFAULTS + ['show_facilities' => TRUE, 'parent_location' => static::PARENT_DEFAULT] + parent::defaultConfiguration();
  }

  /**
   * Settings: services' plus this block's; service-only ones off or empty.
   *
   * "Show where each service is available" becomes "Show the services
   * offered here" (on by default).
   */
  public static function normalize(array $c): array {
    if (!array_key_exists('show_facilities', $c)) {
      $c['show_facilities'] = TRUE;
    }
    $out = parent::normalize($c);
    foreach (static::FACILITY_DEFAULTS as $key => $default) {
      $out[$key] = (bool) ($c[$key] ?? $default);
    }
    foreach (array_keys(static::TERM_FILTERS) as $key) {
      $out[$key] = array_values(array_unique(array_filter(array_map(static fn($v): string => trim((string) $v), (array) ($c[$key] ?? [])), 'strlen')));
    }
    $parent = trim((string) ($c['parent_location'] ?? ''));
    $out['parent_location'] = ($parent === 'current' || preg_match('/^[0-9a-f-]{36}$/i', $parent)) ? $parent : '';
    $out['show_department_description'] = FALSE;
    $out['show_department_image'] = FALSE;
    foreach ([...array_keys(self::VOCABULARIES), 'facilities'] as $key) {
      $out[$key] = [];
    }
    return $out;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $c = static::normalize($this->configuration);
    $this->source->projects = $c['include_projects'];
    $this->source->partners = $c['include_partners'];
    $this->source->amenities = $c['amenities'];
    $this->source->regions = $c['regions'];
    $form = parent::blockForm($form, $form_state);
    $form['title']['#description'] = $this->t('Optional, for example "Facilities". Leave blank for no heading.');
    $form['source']['#title'] = $this->t('Facilities shown');
    $form['source']['#options'] = [
      'filters' => $this->t('By filters: every facility that matches the Filters below'),
      'list' => $this->t('Hand-picked: the rows below, in order'),
    ];
    $form['group_by']['#options'] = [
      'none' => $this->t('None: one list, A to Z'),
      'department' => $this->t('Category: a heading for each category, A to Z'),
    ];
    $form['department']['#title'] = $this->t('Category headings');
    $form['department']['group_title_tag']['#title'] = $this->t('Category heading level');
    $form['department']['show_department_description']['#access'] = FALSE;
    $form['department']['show_department_image']['#access'] = FALSE;
    $form['layout']['#options']['list'] = $this->t('Wide (list): one facility per row');
    // Right after Card type and Cards per row.
    $switch = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show grid and list icons'),
      '#description' => $this->t('Visitors can switch between regular cards (a grid) and wide rows (a list), as on Park Search. The page opens with the Card type chosen above.'),
      '#default_value' => $c['view_switch'],
    ];
    $at = array_search('columns', array_keys($form), TRUE);
    $form = $at === FALSE ? $form + ['view_switch' => $switch] : array_slice($form, 0, $at + 1, TRUE) + ['view_switch' => $switch] + array_slice($form, $at + 1, NULL, TRUE);
    // Cards per row also matters when visitors can switch to the grid.
    $form['columns']['#states'] = ['visible' => [
      [':input[name="settings[layout]"]' => ['value' => 'cards']],
      'or',
      [':input[name="settings[view_switch]"]' => ['checked' => TRUE]],
    ]];
    $form['limit']['#title'] = $this->t('Number of facilities');
    $form['limit']['#description'] = '';
    $form['summary']['#options']['full'] = $this->t('Whole summary');
    $form['display_images']['#title'] = $this->t('Display facility image');
    $form['display_images']['#description'] = $this->t("Shows each facility's Image, including facilities from other county sites.");
    if (($form['default_image']['#type'] ?? '') === 'meck_media_picker') {
      $form['default_image']['#description'] = str_replace((string) $this->t('whose service has no image'), (string) $this->t('whose facility has no image'), (string) $form['default_image']['#description']);
    }
    $form['show_facilities']['#title'] = $this->t('Show the services offered here');
    $form['show_facilities']['#description'] = $this->t('Adds "Services offered here:" and a link to each service whose Facility field names this facility, on any county site.');
    $form['show_address'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the address, with a Directions link'),
      '#default_value' => $c['show_address'],
      '#weight' => ($form['show_facilities']['#weight'] ?? 0),
    ];
    $form['show_tags'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show categories as tags'),
      '#default_value' => $c['show_tags'],
    ];
    $form['accent']['#description'] = $this->t('Card borders, card titles, the accent line on each card, category headings and the See More link.');
    $form['department_colors']['#title'] = $this->t('Category colors');
    $form['department_colors']['#description'] = $this->t("A category's own color for its heading bar and the accent line on its cards. Others use the Card color.");
    foreach (array_keys($form['department_colors']) as $i) {
      if (is_int($i)) {
        $form['department_colors'][$i]['department']['#title'] = $this->t('Category @n', ['@n' => $i + 1]);
        $form['department_colors'][$i]['color']['#title'] = $this->t('Color for category @n', ['@n' => $i + 1]);
      }
    }
    $form['filters']['#description'] = $this->t("Leave a filter empty for every facility. Facilities come from every county site (the same building on several sites shows once); hl.mecknc.gov's historic landmarks are in Meck Historic Property Cards instead.");
    $form['filters']['departments']['#title'] = $this->t('Category');
    $form['filters']['departments']['#description'] = $this->t('Shows facilities with any of these categories. The list is the Facility category taxonomy (County\'s shared categories and this site\'s own), plus any other category a county site\'s facilities use.');
    // 1.3.1 (Mike, Dec. 13, 2026): the options were only the categories
    // found on facilities in the search index, so a new category (Park and
    // Rec and its children) was missing until facilities were tagged and
    // re-indexed. The taxonomy comes first, as a tree; names found on other
    // sites' facilities follow. Matching is by name, as before.
    $tree = static::categoryTree();
    $found = (array) ($form['filters']['departments']['#options'] ?? []);
    $options = $tree;
    foreach ($found as $name => $label) {
      if (!isset($options[$name]) && !isset(array_change_key_case($options)[mb_strtolower((string) $name)])) {
        $options[$name] = $label;
      }
    }
    foreach ($c['departments'] as $saved) {
      $options[$saved] ??= $saved;
    }
    $form['filters']['departments']['#options'] = $options;
    $form['filters']['departments']['#access'] = (bool) $options;
    foreach ([...array_keys(self::VOCABULARIES), 'facilities'] as $key) {
      $form['filters'][$key]['#access'] = FALSE;
    }
    $form['filters']['include_projects'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Include projects and studies'),
      '#default_value' => $c['include_projects'],
      '#description' => $this->t('Facilities whose only categories are Park Project, Greenway Project, Planning Study or Facility Project. They are left out by default: they are plans, not places to visit.'),
    ];
    $form['filters']['include_partners'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Include partner sites'),
      '#default_value' => $c['include_partners'],
      '#description' => $this->t('Facilities whose only category is Ryan White Part A Subrecipients (partner clinics, not county facilities). They are left out by default: list them with the Location directory and map block instead.'),
    ];
    foreach (static::TERM_FILTERS as $key => [$label, $vocabularies, $description]) {
      $options = static::termNames($vocabularies);
      // Keep saved names that are not offered right now.
      foreach ($c[$key] as $saved) {
        $options[$saved] ??= $saved;
      }
      uksort($options, 'strnatcasecmp');
      $form['filters'][$key] = [
        '#type' => 'select',
        '#multiple' => TRUE,
        '#title' => $this->t($label),
        '#options' => $options,
        '#default_value' => $c[$key],
        '#description' => $this->t($description) . ' ' . $this->t('Options come from www (the same on every county site) and, for Amenities on Park and Recreation, its Park amenities.'),
        '#access' => (bool) $options,
        '#size' => min(10, max(4, count($options))),
      ];
    }
    $parents = static::parentOptions();
    if ($c['parent_location'] !== '' && $c['parent_location'] !== 'current' && !static::inOptions($parents, $c['parent_location'])) {
      $parents[(string) $this->t('Saved')][$c['parent_location']] = (string) $this->t('A page no longer found (@uuid)', ['@uuid' => $c['parent_location']]);
    }
    $form['filters']['parent_location'] = [
      '#type' => 'select',
      '#title' => $this->t('Parent location'),
      '#options' => ['' => $this->t('Any (no filter)'), 'current' => $this->t('This page (the page this listing is on)')] + $parents,
      '#default_value' => $c['parent_location'],
      '#description' => $this->t('Shows only the facilities whose Parent location is this page (for example, the dog park on a park\'s page) or the page picked here. The list offers pages that facilities on this site name as their parent location.'),
    ];
    $form['filters']['#open'] = (bool) ($c['departments'] || $c['include_projects'] || $c['include_partners'] || $c['amenities'] || $c['regions'] || $c['parent_location'] !== '');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    parent::blockSubmit($form, $form_state);
    $this->configuration['show_address'] = (bool) $form_state->getValue('show_address');
    $this->configuration['show_tags'] = (bool) $form_state->getValue('show_tags');
    $this->configuration['include_projects'] = (bool) $form_state->getValue(['filters', 'include_projects']);
    $this->configuration['include_partners'] = (bool) $form_state->getValue(['filters', 'include_partners']);
    foreach (array_keys(static::TERM_FILTERS) as $key) {
      $this->configuration[$key] = array_values(array_filter((array) $form_state->getValue(['filters', $key]), 'is_string'));
    }
    $this->configuration['view_switch'] = (bool) $form_state->getValue('view_switch');
    $this->configuration['parent_location'] = (string) $form_state->getValue(['filters', 'parent_location']);
    $this->configuration = static::normalize($this->configuration) + $this->configuration;
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = static::normalize($this->configuration);
    $this->source->projects = $c['include_projects'];
    $this->source->partners = $c['include_partners'];
    $this->source->amenities = $c['amenities'];
    $this->source->regions = $c['regions'];
    $this->source->parent = NULL;
    $contexts = [];
    if ($c['parent_location'] === 'current') {
      // The page the listing is on; with no page (a block preview, a view),
      // nothing matches.
      $node = \Drupal::routeMatch()->getParameter('node');
      $this->source->parent = is_object($node) && method_exists($node, 'uuid') ? (string) $node->uuid() : 'none';
      $contexts[] = 'route';
    }
    elseif ($c['parent_location'] !== '') {
      $this->source->parent = $c['parent_location'];
    }
    $build = parent::build();
    if ($this->source->parent !== NULL) {
      $build['#cache']['contexts'] = array_values(array_unique([...($build['#cache']['contexts'] ?? []), ...$contexts]));
      $build['#cache']['tags'] = array_values(array_unique([...($build['#cache']['tags'] ?? []), 'node_list:meck_facility']));
    }
    if (isset($build['#markup'])) {
      $build['#markup'] = '<div>' . $this->t('Meck Facility Cards placeholder. No facilities match these settings yet. This message will not show on the published page.') . '</div>';
    }
    if (!isset($build['#theme'])) {
      return $build;
    }
    $icons = [
      'address' => Markup::create(Icon::markup('location-dot', 'solid')),
      'location' => Markup::create(Icon::markup('tree', 'solid')),
    ];
    $build['#cards'] = array_map(fn(array $card): array => $this->facilityCard($card, $c, $icons), $build['#cards']);
    foreach ($build['#groups'] as &$group) {
      $group['cards'] = array_map(fn(array $card): array => $this->facilityCard($card, $c, $icons, $group['name']), $group['cards']);
    }
    unset($group);
    $build['#switcher'] = $c['view_switch'];
    $build['#label'] = (string) $this->t('Facilities');
    $build['#facilities_label'] = (string) $this->t('Services offered here:');
    $build['#cache']['tags'] = array_values(array_diff($build['#cache']['tags'], ['config:views.view.services_listing']));
    return $build;
  }

  /**
   * Pages facilities on this site name as their Parent location, by type.
   *
   * @return array<string, array<string, string>>
   *   Type label => [node UUID => title].
   */
  protected static function parentOptions(): array {
    if (!\Drupal::entityTypeManager()->getStorage('field_storage_config')->load('node.field_parent_location')) {
      return [];
    }
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $ids = [];
    foreach ($storage->loadMultiple($storage->getQuery()->accessCheck(FALSE)->condition('type', 'meck_facility')->exists('field_parent_location')->execute()) as $facility) {
      if ($id = $facility->get('field_parent_location')->target_id) {
        $ids[(int) $id] = (int) $id;
      }
    }
    $labels = ['meck_facility' => 'Facility', 'meck_park' => 'Park', 'meck_historic_property' => 'Historic Property'];
    $out = [];
    foreach ($storage->loadMultiple($ids) as $page) {
      $out[$labels[$page->bundle()] ?? $page->bundle()][(string) $page->uuid()] = (string) $page->label();
    }
    foreach ($out as &$pages) {
      natcasesort($pages);
    }
    unset($pages);
    ksort($out);
    return $out;
  }

  /**
   * Whether a value is among grouped select options.
   */
  protected static function inOptions(array $options, string $value): bool {
    foreach ($options as $group) {
      if (isset($group[$value])) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * A card with its facility details and tags for the template.
   *
   * @param array $card
   *   Card data from FacilitySource (manual hand-picked cards have none).
   * @param array $c
   *   Normalized settings.
   * @param array $icons
   *   Icon markup: address, location.
   * @param string $group
   *   The category heading the card is under ('' when not grouped).
   */
  public function facilityCard(array $card, array $c, array $icons, string $group = ''): array {
    $details = [];
    $address = (string) ($card['address'] ?? '');
    // 1.1.3 (Mike, Dec. 13, 2026): no "At <place>" line from the Location
    // field: it repeated the title or the address.
    if ($c['show_address']) {
      if ($address !== '') {
        $details[] = [
          'text' => $address,
          'icon' => $icons['address'],
          'url' => FacilitySource::directionsUrl($address),
          'link_text' => (string) $this->t('Directions'),
          'link_suffix' => (string) $this->t('to @name (opens Google Maps)', ['@name' => $card['title']]),
        ];
      }
    }
    $tags = [];
    if ($c['show_tags']) {
      foreach ((array) ($card['categories'] ?? []) as $name) {
        if (!in_array($name, FacilitySource::GENERIC_CATEGORIES, TRUE) && mb_strtolower($name) !== mb_strtolower($group)) {
          $tags[] = $name;
        }
      }
    }
    $card['details'] = $details;
    $card['tags'] = array_slice($tags, 0, self::MAX_TAGS);
    return $card;
  }

  /**
   * {@inheritdoc}
   */
  public function htmlId(): string {
    return str_replace('meck-sc-', 'meck-fc-', parent::htmlId());
  }


  /**
   * Published term names of the vocabularies this site has: name => name.
   *
   * @param string[] $vocabularies
   *   Vocabulary IDs.
   *
   * @return array<string, string>
   *   The names.
   */
  protected static function termNames(array $vocabularies): array {
    $out = [];
    $types = \Drupal::entityTypeManager();
    if (!$types->hasDefinition('taxonomy_term')) {
      return $out;
    }
    $existing = array_filter($vocabularies, static fn(string $vid): bool => (bool) $types->getStorage('taxonomy_vocabulary')->load($vid));
    if (!$existing) {
      return $out;
    }
    foreach ($types->getStorage('taxonomy_term')->loadByProperties(['vid' => array_values($existing), 'status' => 1]) as $term) {
      $name = trim((string) $term->label());
      if ($name !== '') {
        $out[$name] = $name;
      }
    }
    return $out;
  }


  /**
   * Published Facility category terms as a tree: name => indented label.
   *
   * @return array<string, string>
   *   Children follow their parent, indented ("– Dog Parks").
   */
  protected static function categoryTree(): array {
    $out = [];
    $types = \Drupal::entityTypeManager();
    if (!$types->hasDefinition('taxonomy_term') || !$types->getStorage('taxonomy_vocabulary')->load('facility_category')) {
      return $out;
    }
    foreach ($types->getStorage('taxonomy_term')->loadTree('facility_category', 0, NULL, FALSE) as $term) {
      $name = trim((string) $term->name);
      if ($name === '' || empty($term->status) || isset($out[$name])) {
        continue;
      }
      $out[$name] = str_repeat('– ', (int) $term->depth) . $name;
    }
    return $out;
  }

}
