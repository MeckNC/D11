<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery\Plugin\Block;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\BlockWidth;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\meck_dam_collections\CollectionValue;
use Drupal\responsive_photo_gallery\CollectionGridBuilder;
use Drupal\staff_directory\StaffDirectoryData;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Photo collection grid (responsive_photo_gallery 1.7.0).
 *
 * One to 30 Acquia DAM collections as tiles (cover, title, photo count); a
 * tile opens its collection in the gallery overlay. Replaces embedded Widen
 * portal iframes such as the photos site's "Latest Photo Collections".
 */
#[Block(
  id: 'responsive_photo_collection_grid',
  admin_label: new TranslatableMarkup('Photo collection grid'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class PhotoCollectionGridBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use HeadingSettingsTrait;

  /**
   * Rows shown in a new block's form.
   */
  protected const START_ROWS = 3;

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected CollectionGridBuilder $grid,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('responsive_photo_gallery.collection_grid'));
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'items' => [],
      'columns_wide' => 3,
      'show_count' => TRUE,
      'download' => FALSE,
      'credits' => 'overlay',
      'grid_key' => '',
      'label_display' => '0',
      ...Heading::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form['heading_settings'] = static::headingForm($this->configuration, [
      'title_description' => $this->t('Optional heading above the grid, for example “Latest photo collections”. It also names the grid for screen readers.'),
    ]);
    if (!class_exists(CollectionValue::class) || !\Drupal::moduleHandler()->moduleExists('meck_dam_collections')) {
      $form['none'] = [
        '#type' => 'container',
        '#attributes' => ['role' => 'status'],
        'text' => ['#markup' => '<p>' . $this->t('This component needs the Meck DAM Collections module, which is not turned on for this site.') . '</p>'],
      ];
      return $form;
    }
    $items = CollectionGridBuilder::cleanItems($this->configuration['items'] ?? []);
    $rows = $form_state->get('rpg_cg_rows');
    if ($rows === NULL) {
      $rows = max(count($items), static::START_ROWS);
      $form_state->set('rpg_cg_rows', $rows);
    }
    $rows = min(CollectionGridBuilder::MAX_ITEMS, (int) $rows);
    $bundles = static::staffDirectory() ? StaffDirectoryData::imageMediaTypes() : [];

    $form['collections'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Collections'),
      '#description' => $this->t('Add 1 to @max Acquia DAM collections, in the order they should appear. Each becomes a tile; clicking it opens the collection’s photos. Photos, alt text and credits come from Widen, and the grid follows each collection within a few minutes of a change there.', ['@max' => CollectionGridBuilder::MAX_ITEMS]),
      '#prefix' => '<div id="rpg-cg-collections">',
      '#suffix' => '</div>',
      '#tree' => TRUE,
    ];
    for ($delta = 0; $delta < $rows; $delta++) {
      $item = $items[$delta] ?? ['collection' => '', 'title' => '', 'cover' => '', 'section' => ''];
      $name = $item['collection'] !== '' ? CollectionValue::label($item['collection']) : '';
      $form['collections'][$delta] = [
        '#type' => 'details',
        '#title' => $name !== ''
          ? $this->t('Collection @n: @name', ['@n' => $delta + 1, '@name' => $item['title'] !== '' ? $item['title'] : preg_replace('/\s*\[[^\]]+\]$/', '', $name)])
          : $this->t('Collection @n', ['@n' => $delta + 1]),
        '#open' => $item['collection'] === '' && $delta === count($items),
      ];
      $form['collections'][$delta]['section'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Section heading above this collection (optional)'),
        '#description' => $this->t('Starts a new group, for example “Events” or “Parks”. The collections after it are in that group until the next section heading.'),
        '#default_value' => $item['section'],
        '#maxlength' => 255,
      ];
      $form['collections'][$delta]['collection'] = CollectionValue::element([
        '#title' => $this->t('Acquia DAM collection'),
        '#description' => $this->t('Start typing the collection name and pick it from the list. The grid remembers the collection itself, so renaming it in Widen does not break it. Only images that are released and not expired are shown.'),
      ], $item['collection']);
      $form['collections'][$delta]['title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title on the tile (optional)'),
        '#description' => $this->t('Leave empty to use the collection’s name.'),
        '#default_value' => $item['title'],
        '#maxlength' => 255,
      ];
      $form['collections'][$delta]['cover'] = $this->coverField($bundles, $item['cover']);
      $form['collections'][$delta]['remove'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Remove this collection when saving'),
        '#access' => $item['collection'] !== '',
      ];
    }
    if ($rows < CollectionGridBuilder::MAX_ITEMS) {
      $form['collections']['add'] = [
        '#type' => 'submit',
        '#value' => $this->t('Add another collection'),
        '#name' => 'rpg_cg_add',
        '#submit' => [[static::class, 'addRow']],
        '#limit_validation_errors' => [],
        '#ajax' => [
          'callback' => [static::class, 'rowsAjax'],
          'wrapper' => 'rpg-cg-collections',
        ],
      ];
    }

    $form['display'] = [
      '#type' => 'details',
      '#title' => $this->t('Display'),
    ];
    $form['display']['columns_wide'] = [
      '#type' => 'select',
      '#title' => $this->t('Tiles per row on wide screens'),
      '#options' => [2 => '2', 3 => '3', 4 => '4'],
      '#default_value' => (int) ($this->configuration['columns_wide'] ?? 3),
      '#description' => $this->t('Phones show one tile per row and tablets two.'),
    ];
    $form['display']['show_count'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the number of photos on each tile'),
      '#default_value' => !empty($this->configuration['show_count']),
    ];
    $form['display']['credits'] = [
      '#type' => 'radios',
      '#title' => $this->t('Photo credits in the photo viewer'),
      '#options' => ['overlay' => $this->t('Show (from Widen Credit or Photographer)'), 'none' => $this->t('Hide')],
      '#default_value' => ($this->configuration['credits'] ?? 'overlay') === 'none' ? 'none' : 'overlay',
    ];
    $form['display']['download'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Offer a “Download full size” link in the photo viewer'),
      '#default_value' => !empty($this->configuration['download']),
    ];
    $form += BlockWidth::elements($this->configuration['width'] ?? 'full', $this->configuration['place'] ?? NULL, $this->t('grid'));
    return $form;
  }

  /**
   * The cover picker (Meck media picker, DAM first), or the kept value.
   */
  protected function coverField(array $bundles, string $uuid): array {
    $id = ($uuid !== '' && static::staffDirectory()) ? StaffDirectoryData::mediaIdFromUuid($uuid) : NULL;
    if ($bundles && class_exists(MediaPicker::class) && MediaPicker::available()) {
      return [
        '#type' => 'meck_media_picker',
        '#title' => $this->t('Cover image (optional)'),
        '#description' => $this->t('Leave empty to use the collection’s first photo. @how', ['@how' => MediaPicker::chooseHelp($bundles, TRUE)]),
        '#allowed_bundles' => $bundles,
        '#dam_default' => TRUE,
        '#default_value' => $id,
      ];
    }
    return [
      '#type' => 'item',
      '#title' => $this->t('Cover image'),
      '#markup' => $this->t('The cover picker needs the Media Library module and an image media type on this site; the collection’s first photo is used.'),
      'keep' => ['#type' => 'value', '#value' => $uuid],
    ];
  }

  /**
   * Whether Staff Directory (image media types, StaffDirectoryMedia) is on.
   */
  protected static function staffDirectory(): bool {
    return class_exists(StaffDirectoryData::class) && \Drupal::moduleHandler()->moduleExists('staff_directory');
  }

  /**
   * Submit handler for "Add another collection": one more row.
   */
  public static function addRow(array &$form, FormStateInterface $form_state): void {
    $rows = (int) $form_state->get('rpg_cg_rows');
    $form_state->set('rpg_cg_rows', min(CollectionGridBuilder::MAX_ITEMS, $rows + 1));
    $form_state->setRebuild();
  }

  /**
   * Returns the collections fieldset after a row is added.
   */
  public static function rowsAjax(array &$form, FormStateInterface $form_state): array {
    $parents = $form_state->getTriggeringElement()['#array_parents'];
    array_pop($parents);
    return NestedArray::getValue($form, $parents) ?? [];
  }

  /**
   * The media UUID from a picker value ("media:ID") or a kept UUID.
   */
  protected static function coverUuid(mixed $value): string {
    if (is_array($value) && isset($value['keep'])) {
      return (string) $value['keep'];
    }
    $target = is_array($value) ? (string) ($value['target_id'] ?? '') : (string) $value;
    if (preg_match('/^media:(\d+)$/', $target, $m)) {
      $media = \Drupal::entityTypeManager()->getStorage('media')->load((int) $m[1]);
      return $media ? (string) $media->uuid() : '';
    }
    return '';
  }

  /**
   * The submitted rows as items (removed and empty rows left out).
   */
  protected function submittedItems(FormStateInterface $form_state): array {
    $items = [];
    foreach ((array) $form_state->getValue('collections') as $delta => $row) {
      if (!is_int($delta) || !is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $items[] = [
        'collection' => class_exists(CollectionValue::class) ? CollectionValue::id($row['collection'] ?? '') : '',
        'title' => (string) ($row['title'] ?? ''),
        'cover' => static::coverUuid($row['cover'] ?? ''),
        'section' => (string) ($row['section'] ?? ''),
      ];
    }
    return $items;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    foreach ((array) $form_state->getValue('collections') as $delta => $row) {
      if (!is_int($delta) || !is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $typed = trim((string) ($row['collection'] ?? ''));
      if ($typed !== '' && CollectionValue::id($typed) === '') {
        $form_state->setErrorByName('collections][' . $delta . '][collection', $this->t('Collection @n: pick the collection from the list as you type, so its ID is saved.', ['@n' => $delta + 1]));
      }
    }
    if (!CollectionGridBuilder::cleanItems($this->submittedItems($form_state))) {
      $form_state->setErrorByName('collections][0][collection', $this->t('Add at least one Acquia DAM collection.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $items = CollectionGridBuilder::cleanItems($this->submittedItems($form_state));
    $this->configuration['items'] = $items;
    $display = (array) $form_state->getValue('display');
    $this->configuration['columns_wide'] = max(2, min(4, (int) ($display['columns_wide'] ?? 3)));
    $this->configuration['show_count'] = !empty($display['show_count']);
    $this->configuration['credits'] = ($display['credits'] ?? 'overlay') === 'none' ? 'none' : 'overlay';
    $this->configuration['download'] = !empty($display['download']);
    $width = BlockWidth::width($form_state->getValue('width'));
    $place = BlockWidth::place($form_state->getValue('place'));
    if ($width !== 'full' || $place !== 'left' || isset($this->configuration['width'])) {
      $this->configuration['width'] = $width;
      $this->configuration['place'] = $place;
    }
    if (empty($this->configuration['grid_key'])) {
      // Keeps element ids (and address hashes) unique and stable.
      $this->configuration['grid_key'] = bin2hex(random_bytes(4));
    }
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    $this->configuration = ResponsivePhotoGalleryBlock::labelAsHeading($this->configuration);
    // Mark each collection as used, so cron and the DAM webhooks keep it
    // fresh, and read the ones this site has no copy of yet.
    if (\Drupal::hasService('meck_dam_collections.store')) {
      $store = \Drupal::service('meck_dam_collections.store');
      foreach ($items as $item) {
        $store->touch($item['collection']);
        if ($store->snapshot($item['collection']) === NULL) {
          \Drupal::service('meck_dam_collections.sync')->sync($item['collection']);
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account) {
    return AccessResult::allowed();
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $cacheability = new CacheableMetadata();
    $configuration = ResponsivePhotoGalleryBlock::labelAsHeading($this->configuration);
    $heading = Heading::resolve($configuration, (string) ($this->configuration['label'] ?? ''));
    $heading['heading'] = $heading['text'];
    $label = $heading['heading'] !== '' ? $heading['heading'] : '';
    $level = $label !== '' ? static::innerHeadingLevel($configuration) : (int) Heading::normalize($configuration)['heading_level'];
    $key = (string) ($this->configuration['grid_key'] ?? '');
    if ($key === '') {
      $key = substr(hash('sha256', serialize($this->configuration['items'] ?? [])), 0, 8);
    }
    // Editor notes (collection not read yet, missing or empty) only for
    // people who can edit the layout.
    $cacheability->addCacheContexts(['route.name', 'user.permissions']);
    $route = (string) \Drupal::routeMatch()->getRouteName();
    $account = \Drupal::currentUser();
    $editor_notes = str_starts_with($route, 'layout_builder.') || $account->hasPermission('configure any layout') || $account->hasPermission('administer blocks');
    $build = $this->grid->build(CollectionGridBuilder::cleanItems($this->configuration['items'] ?? []), [
      'columns_wide' => (int) ($this->configuration['columns_wide'] ?? 3),
      'show_count' => !empty($this->configuration['show_count']),
      'download' => !empty($this->configuration['download']),
      'credits' => (string) ($this->configuration['credits'] ?? 'overlay'),
      'section_level' => $level,
      'editor_notes' => $editor_notes,
    ], $label, 'rpg-cg-' . $key, $cacheability);
    if (!$build) {
      $cacheability->applyTo($build);
      return $build;
    }
    return BlockWidth::wrap(static::wrapWithHeading($build, $heading), $this->configuration['width'] ?? 'full', $this->configuration['place'] ?? NULL);
  }

}
