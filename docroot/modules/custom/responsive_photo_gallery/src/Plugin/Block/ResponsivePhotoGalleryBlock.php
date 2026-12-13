<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery\Plugin\Block;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\responsive_photo_gallery\DamBrowserPicker;
use Drupal\responsive_photo_gallery\GalleryBuilder;
use Drupal\responsive_photo_gallery\SharedPickerList;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\BlockWidth;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_dam_collections\CollectionListing;
use Drupal\meck_dam_collections\CollectionValue;

/**
 * A photo gallery of media items chosen in the block form.
 *
 * For Layout Builder and the block layout; no content field needed. Media
 * items are stored by UUID, in order, so the configuration can be exported.
 *
 * @phpstan-consistent-constructor
 */
#[Block(
  id: 'responsive_photo_gallery',
  admin_label: new TranslatableMarkup('Responsive photo gallery'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class ResponsivePhotoGalleryBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use HeadingSettingsTrait;

  /**
   * Constructs the block.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityRepositoryInterface $entityRepository,
    protected GalleryBuilder $galleryBuilder,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('entity.repository'),
      $container->get(GalleryBuilder::class),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'media_uuids' => [],
      'captions' => '',
      'alts' => '',
      'credits' => '',
      'gallery_key' => '',
      'gallery' => GalleryBuilder::defaultMediaSettings() + GalleryBuilder::defaultSettings(),
      // The gallery prints its own heading; hide the core block title.
      'label_display' => '0',
      ...Heading::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * A submitted value from user input, safe to call while building the form.
   *
   * Layout Builder passes a SubformState whose #parents are not set yet in
   * blockForm(), so getValue() would throw. The complete form's user input
   * is already available on rebuild.
   */
  protected function inputValue(FormStateInterface $form_state, string $key): mixed {
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $input = $complete->getUserInput();
    if (is_array($input) && array_key_exists($key, $input)) {
      return $input[$key];
    }
    if (is_array($input['settings'] ?? NULL) && array_key_exists($key, $input['settings'])) {
      return $input['settings'][$key];
    }
    return NULL;
  }

  /**
   * Loads the configured media items that still exist, in order.
   *
   * @return \Drupal\media\MediaInterface[]
   *   Media items keyed by their position in the configuration.
   */
  protected function loadMedia(): array {
    $uuids = array_values(array_filter((array) ($this->configuration['media_uuids'] ?? []), 'is_string'));
    if (!$uuids) {
      return [];
    }
    $found = $this->entityTypeManager->getStorage('media')->loadByProperties(['uuid' => $uuids]);
    $by_uuid = [];
    foreach ($found as $media) {
      $by_uuid[$media->uuid()] = $media;
    }
    $media = [];
    foreach ($uuids as $delta => $uuid) {
      if (isset($by_uuid[$uuid])) {
        $media[$delta] = $by_uuid[$uuid];
      }
    }
    return $media;
  }

  /**
   * Returns the caption overrides, keyed by position.
   *
   * @return string[]
   *   Captions; empty strings mean "use the media caption".
   */
  protected function captionOverrides(): array {
    $lines = preg_split('/\R/', (string) ($this->configuration['captions'] ?? '')) ?: [];
    return array_map('trim', $lines);
  }

  /**
   * Returns the alt text overrides, keyed by position.
   *
   * @return string[]
   *   Alt texts; empty strings mean "use the media alt text".
   */
  protected function altOverrides(): array {
    $lines = preg_split('/\R/', (string) ($this->configuration['alts'] ?? '')) ?: [];
    return array_map('trim', $lines);
  }

  /**
   * Returns the photo credit overrides, keyed by position.
   *
   * @return string[]
   *   Credits; empty strings mean "use the automatic credit".
   */
  protected function creditOverrides(): array {
    $lines = preg_split('/\R/', (string) ($this->configuration['credits'] ?? '')) ?: [];
    return array_map('trim', $lines);
  }

  /**
   * Info callback for the DAM picker: Widen or not, and the automatic credit.
   *
   * @return array{dam: bool, credit: string, credit_source: string}
   *   See DamBrowserPicker::element().
   */
  public static function pickerInfo(MediaInterface $media, array $settings = []): array {
    /** @var \Drupal\responsive_photo_gallery\GalleryBuilder $builder */
    $builder = \Drupal::service(GalleryBuilder::class);
    $type = \Drupal::entityTypeManager()->getStorage('media_type')->load($media->bundle());
    $credit = $builder->mediaCredit($media, $settings);
    return [
      'dam' => $type instanceof MediaTypeInterface && $builder->isDamImageType($type),
      'credit' => $credit['text'],
      'credit_source' => $credit['source'],
    ];
  }

  /**
   * Preview callback for the DAM picker: a small, decorative thumbnail.
   *
   * @return array<string, mixed>
   *   A render array.
   */
  public static function pickerPreview(MediaInterface $media): array {
    /** @var \Drupal\responsive_photo_gallery\GalleryBuilder $builder */
    $builder = \Drupal::service(GalleryBuilder::class);
    $settings = ['aspect' => 'square', 'lightbox' => FALSE, 'columns_wide' => 6] + GalleryBuilder::defaultMediaSettings() + GalleryBuilder::defaultSettings();
    $item = $builder->mediaItem($media, $settings, new CacheableMetadata());
    if (!$item || empty($item['src'])) {
      return ['#markup' => ''];
    }
    return [
      '#type' => 'html_tag',
      '#tag' => 'img',
      '#attributes' => [
        'src' => $item['src'],
        // The media name is printed next to it.
        'alt' => '',
        'width' => 96,
        'height' => 96,
        'loading' => 'lazy',
        'class' => ['dam-picker__thumb'],
      ],
    ];
  }

  /**
   * Alt text callback for the DAM picker: the media item's own alt text.
   */
  public static function pickerAlt(MediaInterface $media): ?string {
    /** @var \Drupal\responsive_photo_gallery\GalleryBuilder $builder */
    $builder = \Drupal::service(GalleryBuilder::class);
    return $builder->mediaAltOrNull($media);
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm(), so it is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component", once
    // responsive_photo_gallery/howto/responsive_photo_gallery.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'responsive_photo_gallery', $this->t('Responsive photo gallery'));
    $form['heading_settings'] = static::headingForm($this->configuration, [
      'title_description' => $this->t('Optional heading above the gallery, for example “Photos from the event”. It also names the gallery for screen readers.'),
    ]);
    $bundles = array_values($this->galleryBuilder->allowedMediaTypes());
    if (!$bundles) {
      $form['media_none'] = [
        '#type' => 'container',
        '#attributes' => ['role' => 'status'],
        'text' => ['#markup' => '<p>' . $this->t('There are no image media types on this site yet, so there is nothing to choose. Add a media type with the Image or Acquia DAM image source first.') . '</p>'],
      ];
      return $form;
    }
    // 1.6.0 (Mike, Dec. 12, 2026): photos picked one by one, or an Acquia
    // DAM collection that the gallery follows (meck_dam_collections).
    $collections = class_exists(CollectionValue::class) && \Drupal::moduleHandler()->moduleExists('meck_dam_collections');
    if ($collections) {
      $form['image_source'] = [
        '#type' => 'radios',
        '#title' => $this->t('Photos'),
        '#options' => [
          'media' => $this->t('Pick photos one by one (below)'),
          'dam_collection' => $this->t('An Acquia DAM collection: the gallery follows the collection'),
        ],
        '#default_value' => ($this->configuration['image_source'] ?? 'media') === 'dam_collection' ? 'dam_collection' : 'media',
        '#description' => $this->t('With a collection, add, remove or replace photos in Widen and the gallery follows within a few minutes. Alt text comes from the DAM Alt Text field (else Description) and the credit from Credit or Photographer, so fill those in Widen.'),
      ];
      $form['dam_collection'] = CollectionValue::element([
        '#title' => $this->t('Acquia DAM collection'),
        '#description' => $this->t('Start typing the collection name and pick it from the list. The gallery remembers the collection itself, so renaming it in Widen does not break it. Only images that are released and not expired are shown.'),
        '#states' => ['visible' => [':input[name$="[image_source]"]' => ['value' => 'dam_collection']]],
      ], (string) ($this->configuration['dam_collection'] ?? ''));
    }
    $media = $this->loadMedia();
    $saved_media = $media;
    if ($form_state->isRebuilding()) {
      // Autocomplete "Refresh photo list": show rows for the names just typed.
      $rebuild_ids = [];
      $value = $this->inputValue($form_state, 'media');
      if (is_array($value)) {
        $rebuild_ids = array_values(array_filter(array_map(fn ($v) => (string) ($v['target_id'] ?? ''), $value)));
      }
      elseif (is_string($value) && $value !== '') {
        $rebuild_ids = array_values(array_filter(array_map('trim', explode(',', $value))));
      }
      if ($rebuild_ids) {
        $loaded = $this->entityTypeManager->getStorage('media')->loadMultiple($rebuild_ids);
        $media = [];
        foreach ($rebuild_ids as $rid) {
          if (isset($loaded[$rid]) && $loaded[$rid] instanceof MediaInterface) {
            $media[] = $loaded[$rid];
          }
        }
      }
    }
    $description = $this->t('Choose image media, for example core Image media or Acquia DAM (Widen) images. Images appear in the order shown here.');
    if (class_exists(MediaPicker::class) && MediaPicker::available()) {
      $captions = $this->captionOverrides();
      $alts = $this->altOverrides();
      $credits = $this->creditOverrides();
      $overrides = [];
      foreach ($saved_media as $delta => $item) {
        $overrides[(string) $item->id()] = [
          'alt' => $alts[$delta] ?? '',
          'caption' => $captions[$delta] ?? '',
          'credit' => $credits[$delta] ?? '',
        ];
      }
      $credit_settings = ['credit_field' => (string) ($this->configuration['gallery']['credit_field'] ?? '')];
      $form['media'] = SharedPickerList::element(
        array_values($saved_media),
        $bundles,
        $overrides,
        $credit_settings,
        $this->inputValue($form_state, 'media'),
        $description . ' ' . $this->t('Use "Choose image" in each row to pick or replace that photo, and "Add another image" for one more. To change the order, drag the rows, or use "Show row weights" and give each image a number (lower numbers come first).'),
      );
    }
    else {
      // When the shared picker is unavailable, accept comma-separated media
      // names in order.
      $form['media'] = [
        '#type' => 'entity_autocomplete',
        '#title' => $this->t('Images'),
        '#target_type' => 'media',
        '#tags' => TRUE,
        '#selection_handler' => 'default:media',
        '#selection_settings' => ['target_bundles' => array_combine($bundles, $bundles)],
        '#required' => TRUE,
        '#default_value' => array_values($media),
        '#maxlength' => 4096,
        '#description' => $description . ' ' . $this->t('Type media names separated by commas. After you change the list, press “Refresh photo list” so each photo has its own alt text, caption and credit boxes.'),
      ];
      $form['#attached']['library'][] = 'responsive_photo_gallery/block_form';

      // Keep the per-photo overrides in the autocomplete form.
      $overrides = [];
      $captions = $this->captionOverrides();
      $alts = $this->altOverrides();
      $credits = $this->creditOverrides();
      foreach ($saved_media as $delta => $item) {
        $overrides[(string) $item->id()] = [
          'alt' => $alts[$delta] ?? '',
          'caption' => $captions[$delta] ?? '',
          'credit' => $credits[$delta] ?? '',
        ];
      }
      foreach ((array) $this->inputValue($form_state, 'media_overrides') as $oid => $row) {
        if (!is_array($row) || !is_scalar($oid) || !ctype_digit((string) $oid)) {
          continue;
        }
        $overrides[(string) $oid] = [
          'alt' => trim((string) ($row['alt'] ?? '')),
          'caption' => trim((string) ($row['caption'] ?? '')),
          'credit' => trim((string) ($row['credit'] ?? '')),
        ];
      }
      $credit_settings = ['credit_field' => (string) ($this->configuration['gallery']['credit_field'] ?? '')];
      $form['media_overrides'] = $this->overrideTable($media, $overrides, $credit_settings);
    }
    if ($collections && isset($form['media'])) {
      $form['media']['#states']['visible'][':input[name$="[image_source]"]'] = ['value' => 'media'];
      if (isset($form['media_overrides'])) {
        $form['media_overrides']['#states']['visible'][':input[name$="[image_source]"]'] = ['value' => 'media'];
      }
    }
    $settings = (array) ($this->configuration['gallery'] ?? []) + GalleryBuilder::defaultMediaSettings() + GalleryBuilder::defaultSettings();
    $form['gallery'] = [
      '#type' => 'details',
      '#title' => $this->t('Gallery settings'),
      '#open' => TRUE,
    ];
    $form['gallery'] += $this->galleryBuilder->settingsForm($settings, '[gallery]');
    $form['gallery'] += $this->galleryBuilder->mediaSettingsForm($settings, $bundles);
    // 1.5.0 (Mike, Dec. 9, 2026): the shared width and placement, as on the
    // Meck Text block.
    $form += BlockWidth::elements($this->configuration['width'] ?? 'full', $this->configuration['place'] ?? NULL, $this->t('gallery'));
    return $form;
  }

  /**
   * Process callback: keyboard reordering and missing alt text warnings.
   *
   * Runs after the media_library element has built its selection.
   */
  public static function processMediaOrder(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    /** @var \Drupal\responsive_photo_gallery\GalleryBuilder $builder */
    $builder = \Drupal::service(GalleryBuilder::class);
    $count = 0;
    $missing = [];
    // Keep typed overrides across an "Add media" or Remove AJAX rebuild.
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $selection = NestedArray::getValue($complete->getUserInput(), array_merge($element['#parents'] ?? ['media'], ['selection']));
    $typed = [];
    if (is_array($selection)) {
      foreach ($selection as $item) {
        if (!is_array($item)) {
          continue;
        }
        $id = (string) ($item['preview']['target_id'] ?? '');
        if ($id !== '' && isset($item['details']) && is_array($item['details'])) {
          $typed[$id] = [
            'alt' => (string) ($item['details']['alt'] ?? ''),
            'caption' => (string) ($item['details']['caption'] ?? ''),
            'credit' => (string) ($item['details']['credit'] ?? ''),
          ];
        }
      }
    }
    $element['#rpg_typed'] = $typed;
    foreach ($element['selection'] ?? [] as $delta => $item) {
      if (!is_int($delta) || !is_array($item)) {
        continue;
      }
      $count++;
      // The items are already in the chosen order (the hidden selection
      // value is kept in sync), so start the weights again from the top;
      // otherwise weights typed before an "Add media" rebuild would stick to
      // the wrong items. The submitted weights are read from the raw input.
      if (isset($item['weight'])) {
        $element['selection'][$delta]['weight']['#value'] = $count - 1;
      }
      $media = $item['preview']['rendered_entity']['#media'] ?? NULL;
      if ($media instanceof MediaInterface) {
        $element['selection'][$delta]['weight']['#title'] = new TranslatableMarkup('Order of @label', ['@label' => $media->label()]);
        static::attachOverrideFields($element, $delta, $media);
        $typed = trim((string) ($element['selection'][$delta]['details']['alt']['#default_value'] ?? ''));
        if ($builder->mediaAltOrNull($media) === NULL && $typed === '') {
          $missing[] = [
            (string) $media->id(),
            new TranslatableMarkup('@n. @label', ['@n' => $count, '@label' => $media->label()]),
          ];
        }
      }
    }
    if ($count > 1) {
      // media_library_form_element ships the behavior for this button but
      // never renders it; it shows the weight fields for keyboard users.
      $element['rpg_toggle_weight'] = [
        '#type' => 'html_tag',
        '#tag' => 'button',
        '#value' => new TranslatableMarkup('Show media item weights'),
        '#attributes' => [
          'type' => 'button',
          'class' => ['link', 'js-media-library-widget-toggle-weight'],
        ],
        '#weight' => -1,
      ];
    }
    if ($missing) {
      $element['rpg_missing_alt'] = [
        '#theme' => 'status_messages',
        '#message_list' => [
          'warning' => [
            \Drupal::translation()->formatPlural(count($missing), '1 photo has no alt text: %names. Alt text is required, so the gallery can’t be saved until it has some. Screen reader users won’t know what it shows. Add it in that photo’s alt text box, or fix it at the source (the media item, or Widen) so every page that uses the photo gets it.', '@count photos have no alt text: %names. Alt text is required, so the gallery can’t be saved until they have some. Screen reader users won’t know what these show. Add it in each photo’s alt text box, or fix it at the source (the media item, or Widen) so every page that uses the photo gets it.', ['%names' => implode(', ', array_map(fn ($row) => (string) $row[1], $missing))]),
          ],
        ],
        '#status_headings' => ['warning' => new TranslatableMarkup('Warning message')],
        '#weight' => -2,
      ];
    }
    return $element;
  }

  /**
   * Adds per-row alt, caption and credit fields to a Media Library item.
   */
  protected static function attachOverrideFields(array &$element, int $delta, MediaInterface $media): void {
    $id = (string) $media->id();
    $saved = (array) (($element['#rpg_overrides'] ?? [])[$id] ?? []);
    $typed = (array) (($element['#rpg_typed'] ?? [])[$id] ?? []);
    $parents = $element['#parents'] ?? ['media'];
    $settings = (array) ($element['#rpg_credit_settings'] ?? []);
    $element['selection'][$delta]['details'] = static::overrideFields($media, $typed + $saved, $parents, $settings);
  }

  /**
   * Alt, caption and credit fields for one photo, matching the DAM picker.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The selected media item.
   * @param array{alt?: string, caption?: string, credit?: string} $values
   *   Current overrides for this photo.
   * @param string[] $parents
   *   The picker element's #parents, used to build a stable alt-text field id.
   * @param array{credit_field?: string} $settings
   *   Settings passed to pickerInfo() for the automatic credit.
   *
   * @return array<string, mixed>
   *   A render array of form fields.
   */
  public static function overrideFields(MediaInterface $media, array $values, array $parents, array $settings = []): array {
    $label = (string) $media->label();
    $own_alt = static::pickerAlt($media);
    $info = static::pickerInfo($media, $settings);
    $alt_id = DamBrowserPicker::altId($parents, (string) $media->id());
    $has_own = $own_alt !== NULL && trim($own_alt) !== '';
    $alt = (string) ($values['alt'] ?? '');
    $fields = [];
    if (!$has_own && trim($alt) === '') {
      $fields['missing_alt'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => (string) (!empty($info['dam'])
          ? new TranslatableMarkup('No alt text: this photo has no description in Widen. Add alt text here, or a description in Widen.')
          : new TranslatableMarkup('No alt text. Add it here or on the media item.')),
        '#attributes' => ['class' => ['rpg-override__warning', 'dam-picker__warning'], 'id' => $alt_id . '--missing'],
      ];
    }
    $fields['alt'] = [
      '#type' => 'textfield',
      '#title' => $has_own
        ? new TranslatableMarkup('Alt text for @label', ['@label' => $label])
        : new TranslatableMarkup('Alt text for @label (required)', ['@label' => $label]),
      // 1.4.7: the field shows the alt text the photo will get, filled in
      // from the Widen description (or the media item) until changed. Kept
      // unchanged, it is saved empty, so the photo keeps following its source.
      '#description' => $has_own
        ? (!empty($info['dam'])
          ? new TranslatableMarkup('From the Widen description. Change it to use different alt text in this gallery only.')
          : new TranslatableMarkup('From the media item. Change it to use different alt text in this gallery only.'))
        : new TranslatableMarkup('Alt text is required, because this photo has none at the source. Describe what the photo shows.'),
      '#default_value' => trim($alt) !== '' ? $alt : ($has_own ? $own_alt : ''),
      '#attributes' => ['class' => ['rpg-override__alt'], 'data-rpg-source-alt' => $has_own ? $own_alt : ''],
      '#maxlength' => 512,
      '#id' => $alt_id,
    ];
    $fields['caption'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Caption override for @label', ['@label' => $label]),
      '#description' => new TranslatableMarkup('Leave empty to use the caption source chosen in Gallery settings.'),
      '#default_value' => (string) ($values['caption'] ?? ''),
      '#maxlength' => 1024,
    ];
    $credit = trim((string) ($info['credit'] ?? ''));
    $fields['credit'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Photo credit for @label', ['@label' => $label]),
      '#description' => match (TRUE) {
        $credit !== '' && ($info['credit_source'] ?? '') === 'widen' => new TranslatableMarkup('Leave empty to use the credit from Widen: %credit', ['%credit' => $credit]),
        $credit !== '' => new TranslatableMarkup('Leave empty to use the credit from the Credit field: %credit', ['%credit' => $credit]),
        default => new TranslatableMarkup('No credit on this media item. Optional.'),
      },
      '#default_value' => (string) ($values['credit'] ?? ''),
      '#maxlength' => 512,
    ];
    return $fields;
  }

  /**
   * A table of per-row override fields (autocomplete fallback).
   *
   * @param \Drupal\media\MediaInterface[] $media
   *   The currently selected media, in order.
   * @param array<string, array{alt?: string, caption?: string, credit?: string}> $overrides
   *   Overrides keyed by media id.
   * @param array{credit_field?: string} $settings
   *   Settings passed to pickerInfo().
   *
   * @return array<string, mixed>
   *   A container with a table of fields and a Refresh button.
   */
  protected function overrideTable(array $media, array $overrides, array $settings): array {
    $element = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#prefix' => '<div id="rpg-media-overrides">',
      '#suffix' => '</div>',
      '#attributes' => ['class' => ['rpg-media-overrides']],
    ];
    if (!$media) {
      $element['empty'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Choose images above, then press “Refresh photo list” to add alt text, a caption or a credit for each one.'),
      ];
    }
    else {
      $element['help'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Each photo has its own alt text, caption and credit boxes. Leave a box empty to keep that photo’s own text.'),
      ];
    }
    foreach ($media as $item) {
      $id = (string) $item->id();
      $element[$id] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['rpg-override-row']],
        'preview' => static::pickerPreview($item) + ['#weight' => -2],
        'name' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => $item->label(),
          '#attributes' => ['class' => ['rpg-override-row__name']],
          '#weight' => -1,
        ],
      ] + static::overrideFields($item, (array) ($overrides[$id] ?? []), ['media_overrides'], $settings);
    }
    $element['refresh'] = [
      '#type' => 'submit',
      '#value' => $this->t('Refresh photo list'),
      '#name' => 'rpg_refresh_overrides',
      '#limit_validation_errors' => [['media'], ['media_overrides']],
      '#submit' => [[static::class, 'refreshOverridesSubmit']],
      '#ajax' => [
        'callback' => [static::class, 'refreshOverridesAjax'],
        'wrapper' => 'rpg-media-overrides',
        'progress' => ['type' => 'throbber', 'message' => $this->t('Updating the photo list')],
      ],
      '#attributes' => ['class' => ['rpg-override-refresh']],
    ];
    return $element;
  }

  /**
   * Rebuilds the autocomplete override list after the image names change.
   */
  public static function refreshOverridesSubmit(array &$form, FormStateInterface $form_state): void {
    $form_state->setRebuild();
  }

  /**
   * Returns the rebuilt override list.
   */
  public static function refreshOverridesAjax(array &$form, FormStateInterface $form_state): array {
    $trigger = $form_state->getTriggeringElement();
    $parents = array_slice((array) ($trigger['#array_parents'] ?? []), 0, -1);
    return NestedArray::getValue($form, $parents) ?: [];
  }

  /**
   * Submitted alt, caption and credit overrides, in the order of $ids.
   *
   * @param array $form
   *   The complete form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   * @param string[] $ids
   *   Media ids in display order.
   *
   * @return array<int, array{id: string, alt: string, caption: string, credit: string}>
   *   One row per saved image.
   */
  protected function submittedOverrideItems(array $form, FormStateInterface $form_state, array $ids): array {
    if (isset($form['media']['#dam_picker'])) {
      $picked = [];
      foreach (DamBrowserPicker::values($form_state->getValue('media')) as $item) {
        $picked[(string) $item['id']] = $item;
      }
    }
    elseif (!empty($form['media']['#rpg_mmp'])) {
      $picked = [];
      foreach (SharedPickerList::values($form_state->getValue('media')) as $item) {
        $picked[$item['id']] = $item;
      }
    }
    else {
      $picked = [];
      $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
      $parents = $form['media']['#parents'] ?? ['media'];
      $selection = NestedArray::getValue($complete->getUserInput(), array_merge($parents, ['selection']));
      if (is_array($selection)) {
        foreach ($selection as $item) {
          if (!is_array($item)) {
            continue;
          }
          $id = (string) ($item['preview']['target_id'] ?? '');
          if ($id === '') {
            continue;
          }
          $details = (array) ($item['details'] ?? []);
          $picked[$id] = [
            'id' => $id,
            'alt' => trim((string) ($details['alt'] ?? '')),
            'caption' => trim((string) ($details['caption'] ?? '')),
            'credit' => trim((string) ($details['credit'] ?? '')),
          ];
        }
      }
      foreach ((array) $form_state->getValue('media_overrides') as $id => $row) {
        if (!is_array($row) || !is_scalar($id) || !ctype_digit((string) $id)) {
          continue;
        }
        $picked[(string) $id] = [
          'id' => (string) $id,
          'alt' => trim((string) ($row['alt'] ?? '')),
          'caption' => trim((string) ($row['caption'] ?? '')),
          'credit' => trim((string) ($row['credit'] ?? '')),
        ];
      }
    }
    $items = [];
    $storage = \Drupal::entityTypeManager()->getStorage('media');
    foreach ($ids as $id) {
      $id = (string) $id;
      $item = $picked[$id] ?? ['id' => $id, 'alt' => '', 'caption' => '', 'credit' => ''];
      // 1.4.7: the alt field starts with the source alt text; unchanged, it
      // is not an override.
      if (($item['alt'] ?? '') !== '' && ($media = $storage->load($id)) instanceof MediaInterface && trim((string) static::pickerAlt($media)) === $item['alt']) {
        $item['alt'] = '';
      }
      $items[] = $item;
    }
    return $items;
  }

  /**
   * Returns the submitted media ids, in the order the editor chose.
   *
   * @return string[]
   *   Media ids.
   */
  protected function submittedMediaIds(array $form, FormStateInterface $form_state): array {
    $value = $form_state->getValue('media');
    if (isset($form['media']['#dam_picker'])) {
      return array_column(DamBrowserPicker::values($value), 'id');
    }
    if (!empty($form['media']['#rpg_mmp'])) {
      return array_column(SharedPickerList::values($value), 'id');
    }
    if (is_array($value)) {
      // entity_autocomplete with #tags.
      return array_values(array_filter(array_map(fn ($v) => (string) ($v['target_id'] ?? ''), $value)));
    }
    $ids = array_values(array_filter(array_map('trim', explode(',', (string) $value))));
    // The media_library element keeps the selection order in a hidden field
    // and the drag and drop/keyboard order in weight fields; apply weights.
    $parents = $form['media']['#parents'] ?? NULL;
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $selection = is_array($parents) ? NestedArray::getValue($complete->getUserInput(), array_merge($parents, ['selection'])) : NULL;
    if (is_array($selection)) {
      $weights = [];
      foreach ($selection as $delta => $item) {
        $id = (string) ($item['preview']['target_id'] ?? '');
        if ($id !== '' && is_numeric($item['weight'] ?? NULL)) {
          $weights[$id] = [(float) $item['weight'], (int) $delta];
        }
      }
      usort($ids, function ($a, $b) use ($weights, $ids) {
        $wa = $weights[$a] ?? [PHP_INT_MAX, array_search($a, $ids, TRUE)];
        $wb = $weights[$b] ?? [PHP_INT_MAX, array_search($b, $ids, TRUE)];
        return $wa <=> $wb;
      });
    }
    return array_values(array_unique($ids));
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    // 1.6.0: a collection gallery needs a collection, not picked photos.
    if ($form_state->getValue('image_source') === 'dam_collection') {
      if (CollectionValue::id($form_state->getValue('dam_collection')) === '') {
        $form_state->setErrorByName('dam_collection', $this->t('Pick an Acquia DAM collection from the suggestions.'));
      }
      return;
    }
    $ids = $this->submittedMediaIds($form, $form_state);
    // Layout Builder passes blockSubmit() a form without #parents, so keep
    // the ordered ids worked out here.
    $form_state->set('responsive_photo_gallery_media_ids', $ids);
    $form_state->set('responsive_photo_gallery_picker_items', $this->submittedOverrideItems($form, $form_state, $ids));
    if (!$ids) {
      $form_state->setErrorByName('media', $this->t('Choose at least one image.'));
      return;
    }
    $allowed = $this->galleryBuilder->allowedMediaTypes();
    $loaded = $this->entityTypeManager->getStorage('media')->loadMultiple($ids);
    foreach ($loaded as $media) {
      if (!isset($allowed[$media->bundle()])) {
        $form_state->setErrorByName('media', $this->t('%name is not an image media type that photo galleries accept.', ['%name' => $media->label()]));
      }
    }
    $this->validateAlt($form, $form_state, $ids, $loaded);
  }

  /**
   * Alt text is required: every photo needs its own alt text or an override.
   *
   * One summary error, then one error per photo on its alt text field, each
   * with a link that moves focus to that field.
   *
   * @param array $form
   *   The block form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param string[] $ids
   *   The chosen media ids, in order.
   * @param \Drupal\media\MediaInterface[] $loaded
   *   The loaded media, keyed by id.
   */
  protected function validateAlt(array $form, FormStateInterface $form_state, array $ids, array $loaded): void {
    $overrides = [];
    foreach ((array) $form_state->get('responsive_photo_gallery_picker_items') as $item) {
      if (is_array($item) && isset($item['id'])) {
        $overrides[(string) $item['id']] = (string) ($item['alt'] ?? '');
      }
    }
    $missing = [];
    $number = 0;
    foreach ($ids as $id) {
      $media = $loaded[$id] ?? NULL;
      if (!$media instanceof MediaInterface) {
        continue;
      }
      $number++;
      $override = trim((string) ($overrides[$id] ?? ''));
      if ($override === '' && $this->galleryBuilder->mediaAltOrNull($media) === NULL) {
        $missing[$id] = [$number, $media];
      }
    }
    if (!$missing) {
      return;
    }
    $parents = $form['media']['#parents'] ?? ['media'];
    $first = DamBrowserPicker::altId($parents, (string) array_key_first($missing));
    // Not on 'media': an error there would mark every row as invalid.
    $form_state->setErrorByName('rpg_alt_summary', $this->formatPlural(count($missing),
      '1 photo has no alt text. Alt text is required: add it before saving. <a href="#@first">Go to the first photo without alt text</a>.',
      '@count photos have no alt text. Alt text is required: add it to each one before saving. <a href="#@first">Go to the first photo without alt text</a>.',
      ['@first' => $first]
    ));
    foreach ($missing as $id => [$n, $media]) {
      $type = $this->entityTypeManager->getStorage('media_type')->load($media->bundle());
      $dam = $type instanceof MediaTypeInterface && $this->galleryBuilder->isDamImageType($type);
      $args = [
        '@n' => $n,
        '%label' => $media->label(),
        '@source' => $dam ? $this->t('Widen') : $this->t('Media Library'),
      ];
      $args['@id'] = DamBrowserPicker::altId($parents, (string) $id);
      if (isset($form['media']['#dam_picker'])) {
        $name = 'media][items][' . $id . '][details][alt';
      }
      elseif (!empty($form['media']['#rpg_mmp'])) {
        $delta = 0;
        foreach ((array) $form_state->get('responsive_photo_gallery_picker_items') as $item) {
          if (is_array($item) && (string) ($item['id'] ?? '') === (string) $id) {
            $delta = (int) ($item['delta'] ?? 0);
          }
        }
        $name = 'media][items][' . $delta . '][image][overrides][' . $id . '][alt';
      }
      elseif (isset($form['media_overrides'])) {
        $name = 'media_overrides][' . $id . '][alt';
      }
      else {
        // Media Library rows are in selection order; find the delta.
        $delta = array_search((string) $id, array_map('strval', $ids), TRUE);
        $name = 'media][selection][' . (int) $delta . '][details][alt';
      }
      $form_state->setErrorByName($name, $this->t('<a href="#@id">Photo @n, %label (@source), needs alt text.</a> Describe what the photo shows.', $args));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    // 1.5.0: width and placement, stored once either is set (a gallery
    // saved without them keeps its configuration as it was).
    $width = BlockWidth::width($form_state->getValue('width'));
    $place = BlockWidth::place($form_state->getValue('place'));
    if ($width !== 'full' || $place !== 'left' || isset($this->configuration['width'])) {
      $this->configuration['width'] = $width;
      $this->configuration['place'] = $place;
    }
    // 1.6.0: an Acquia DAM collection. The photos picked before are kept
    // (unused), so switching back restores them.
    $source = $form_state->getValue('image_source') === 'dam_collection' ? 'dam_collection' : 'media';
    if ($source === 'dam_collection' || ($this->configuration['image_source'] ?? 'media') !== 'media') {
      $this->configuration['image_source'] = $source;
      $this->configuration['dam_collection'] = $source === 'dam_collection' ? CollectionValue::id($form_state->getValue('dam_collection')) : '';
    }
    if ($source === 'dam_collection') {
      if (empty($this->configuration['gallery_key'])) {
        $this->configuration['gallery_key'] = bin2hex(random_bytes(4));
      }
      $values = (array) $form_state->getValue('gallery');
      $media_settings = [];
      foreach (GalleryBuilder::defaultMediaSettings() as $key => $default) {
        $media_settings[$key] = (string) ($values[$key] ?? $default);
      }
      $this->configuration['gallery'] = $media_settings + GalleryBuilder::cleanSettings($values);
      $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
      $this->configuration = static::labelAsHeading($this->configuration);
      $id = $this->configuration['dam_collection'];
      if ($id !== '' && \Drupal::hasService('meck_dam_collections.sync')) {
        \Drupal::service('meck_dam_collections.store')->touch($id);
        if (\Drupal::service('meck_dam_collections.store')->snapshot($id) === NULL) {
          \Drupal::service('meck_dam_collections.sync')->sync($id);
        }
      }
      return;
    }
    $ids = $form_state->get('responsive_photo_gallery_media_ids');
    if (!is_array($ids)) {
      $ids = $this->submittedMediaIds($form, $form_state);
    }
    $loaded = $this->entityTypeManager->getStorage('media')->loadMultiple($ids);
    $uuids = [];
    foreach ($ids as $id) {
      if (isset($loaded[$id])) {
        $uuids[] = $loaded[$id]->uuid();
      }
    }
    $this->configuration['media_uuids'] = $uuids;
    if (empty($this->configuration['gallery_key'])) {
      // Keeps element ids unique when two galleries share a page.
      $this->configuration['gallery_key'] = bin2hex(random_bytes(4));
    }
    $picked = $form_state->get('responsive_photo_gallery_picker_items');
    if (!is_array($picked)) {
      $picked = $this->submittedOverrideItems($form, $form_state, $ids);
    }
    // One line per saved image, so positions match media_uuids.
    $captions = $alts = $credits = [];
    foreach ($picked as $item) {
      if (isset($loaded[$item['id']])) {
        $captions[] = str_replace(["\r", "\n"], ' ', (string) ($item['caption'] ?? ''));
        $alts[] = str_replace(["\r", "\n"], ' ', (string) ($item['alt'] ?? ''));
        $credits[] = str_replace(["\r", "\n"], ' ', (string) ($item['credit'] ?? ''));
      }
    }
    $this->configuration['captions'] = rtrim(implode("\n", array_map('trim', $captions)));
    $this->configuration['alts'] = rtrim(implode("\n", array_map('trim', $alts)));
    $this->configuration['credits'] = rtrim(implode("\n", array_map('trim', $credits)));
    $values = (array) $form_state->getValue('gallery');
    $media_defaults = GalleryBuilder::defaultMediaSettings();
    $media_settings = [];
    foreach ($media_defaults as $key => $default) {
      $media_settings[$key] = (string) ($values[$key] ?? $default);
    }
    $this->configuration['gallery'] = $media_settings + GalleryBuilder::cleanSettings($values);
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    // The heading settings are the title, so the core "Display title" option
    // would print it a second time. When it is checked and the heading is
    // empty, the block Title becomes the heading (as in the other Mecklenburg
    // components); the core title is never printed.
    $this->configuration = static::labelAsHeading($this->configuration);
  }

  /**
   * Moves a displayed block Title into the heading settings.
   *
   * @param array<string, mixed> $configuration
   *   The block configuration.
   *
   * @return array<string, mixed>
   *   The configuration with label_display '0'. When the core title was
   *   displayed and the heading Title is empty, the block Title is the
   *   heading Title.
   */
  public static function labelAsHeading(array $configuration): array {
    $heading = static::normalizeHeading($configuration);
    $label = trim(preg_replace('/\s+/u', ' ', (string) ($configuration['label'] ?? '')) ?? '');
    if (!empty($configuration['label_display']) && $heading['heading'] === '' && $label !== '') {
      $heading['heading'] = mb_substr($label, 0, 255);
      $heading['heading_none'] = FALSE;
    }
    unset($configuration['heading']);
    $configuration = array_merge($configuration, static::normalizeHeading($heading));
    $configuration['label_display'] = '0';
    return $configuration;
  }

  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account) {
    // 1.6.0: a collection gallery shows whatever the collection holds.
    if ($this->isCollection()) {
      return AccessResult::allowed();
    }
    $media = $this->loadMedia();
    if (!$media) {
      // Re-check when media items are added or removed.
      return AccessResult::forbidden('None of the gallery media items exist.')->addCacheTags(['media_list']);
    }
    $result = AccessResult::neutral()->addCacheTags(['media_list']);
    foreach ($media as $item) {
      $result = $result->orIf($item->access('view', $account, TRUE));
    }
    return $result;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $cacheability = (new CacheableMetadata())->addCacheTags(['media_list']);
    $settings = (array) $this->configuration['gallery'] + GalleryBuilder::defaultMediaSettings() + GalleryBuilder::defaultSettings();
    $captions = $this->captionOverrides();
    $alts = $this->altOverrides();
    $credits = $this->creditOverrides();
    $items = [];
    // 1.6.0: photos from the site's copy of an Acquia DAM collection.
    if ($this->isCollection()) {
      foreach (CollectionListing::load((string) $this->configuration['dam_collection'], $cacheability)['items'] as $asset) {
        if ($item = $this->galleryBuilder->collectionItem($asset, $settings, $cacheability)) {
          $items[] = $item;
        }
      }
    }
    foreach ($this->isCollection() ? [] : $this->loadMedia() as $delta => $media) {
      $media = $this->entityRepository->getTranslationFromContext($media);
      $access = $media->access('view', NULL, TRUE);
      $cacheability->addCacheableDependency($access);
      if (!$access->isAllowed()) {
        $cacheability->addCacheableDependency($media);
        continue;
      }
      if ($item = $this->galleryBuilder->mediaItem($media, $settings, $cacheability, $captions[$delta] ?? '', $alts[$delta] ?? '', $credits[$delta] ?? '')) {
        $items[] = $item;
      }
    }
    // A block saved with "Display title" (or imported config) shows its
    // Title once, as the gallery heading; the core title is removed in
    // responsive_photo_gallery_preprocess_block().
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $configuration = static::labelAsHeading($this->configuration);
    $heading = Heading::resolve($configuration, (string) ($this->configuration['label'] ?? ''));
    $heading['heading'] = $heading['text'];
    $label = $heading['heading'] !== '' ? $heading['heading'] : trim((string) ($this->configuration['label'] ?? ''));
    $key = (string) ($this->configuration['gallery_key'] ?? '');
    if ($key === '') {
      $seed = [$this->configuration['media_uuids'] ?? [], $label];
      $key = substr(hash('sha256', serialize($seed)), 0, 8);
    }
    $id = 'rpg-block-' . $key;
    // The "no alt text" note and badges are only for people who can edit
    // the layout: in the Layout Builder preview, or for layout editors.
    $cacheability->addCacheContexts(['route.name', 'user.permissions']);
    $route = (string) \Drupal::routeMatch()->getRouteName();
    $account = \Drupal::currentUser();
    $editor_notes = str_starts_with($route, 'layout_builder.') || $account->hasPermission('configure any layout') || $account->hasPermission('administer blocks');
    return BlockWidth::wrap(static::wrapWithHeading($this->galleryBuilder->build($items, $settings, $label, $id, $cacheability, $editor_notes), $heading), $this->configuration['width'] ?? 'full', $this->configuration['place'] ?? NULL);
  }

  /**
   * Whether the gallery lists an Acquia DAM collection (1.6.0).
   */
  protected function isCollection(): bool {
    return ($this->configuration['image_source'] ?? 'media') === 'dam_collection'
      && (string) ($this->configuration['dam_collection'] ?? '') !== ''
      && class_exists(CollectionListing::class);
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    $dependencies = parent::calculateDependencies();
    $dependencies['module'][] = 'media';
    foreach ($this->loadMedia() as $media) {
      $dependencies[$media->getConfigDependencyKey()][] = $media->getConfigDependencyName();
    }
    $dependencies['config'] = array_merge($dependencies['config'] ?? [], $this->galleryBuilder->styleDependencies());
    foreach ($dependencies as $key => $names) {
      $dependencies[$key] = array_values(array_unique($names));
    }
    return $dependencies;
  }

}
