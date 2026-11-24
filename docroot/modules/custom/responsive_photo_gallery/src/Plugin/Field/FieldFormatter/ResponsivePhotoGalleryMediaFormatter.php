<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\Plugin\Field\FieldFormatter\EntityReferenceFormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;
use Drupal\responsive_photo_gallery\GalleryBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Displays a multi-value media reference field as a photo gallery.
 *
 * Works with core Image media and with media sources that keep a local copy
 * of a remote image, such as Acquia DAM (Widen) images with "Download and
 * sync assets" enabled. No new media type is needed.
 *
 * @phpstan-consistent-constructor
 */
#[FieldFormatter(
  id: 'responsive_photo_gallery_media',
  label: new TranslatableMarkup('Responsive photo gallery'),
  description: new TranslatableMarkup('Grid, masonry, featured or carousel gallery of image media (core Image or Acquia DAM image) with an optional lightbox.'),
  field_types: ['entity_reference'],
)]
class ResponsivePhotoGalleryMediaFormatter extends EntityReferenceFormatterBase {

  use GalleryFormatterTrait;

  /**
   * Constructs the formatter.
   */
  public function __construct(
    $plugin_id,
    $plugin_definition,
    FieldDefinitionInterface $field_definition,
    array $settings,
    $label,
    $view_mode,
    array $third_party_settings,
    protected GalleryBuilder $galleryBuilder,
  ) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $label, $view_mode, $third_party_settings);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $plugin_id,
      $plugin_definition,
      $configuration['field_definition'],
      $configuration['settings'],
      $configuration['label'],
      $configuration['view_mode'],
      $configuration['third_party_settings'],
      $container->get(GalleryBuilder::class),
    );
  }

  /**
   * {@inheritdoc}
   *
   * Offered for media reference fields that can reference at least one image
   * media type (core Image, Acquia DAM image in any mode, ...).
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition) {
    if ($field_definition->getFieldStorageDefinition()->getSetting('target_type') !== 'media') {
      return FALSE;
    }
    $types = \Drupal::service(GalleryBuilder::class)->imageMediaTypes();
    $bundles = $field_definition->getSetting('handler_settings')['target_bundles'] ?? [];
    return $bundles ? (bool) array_intersect_key($types, $bundles) : (bool) $types;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return GalleryBuilder::defaultMediaSettings() + static::galleryDefaults() + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::settingsForm($form, $form_state);
    $bundles = array_values($this->fieldDefinition->getSetting('handler_settings')['target_bundles'] ?? []);
    $element += $this->galleryBuilder->mediaSettingsForm($this->getSettings(), $bundles);
    return $this->gallerySettingsForm($element);
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = $this->galleryBuilder->settingsSummary($this->getSettings());
    if ($this->getSetting('caption_source')) {
      $summary[] = $this->t('Caption: @source', ['@source' => $this->getSetting('caption_source')]);
    }
    $summary[] = static::headingSummary($this->getSettings());
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $cacheability = new CacheableMetadata();
    $gallery = [];
    $settings = $this->getSettings();
    // getEntitiesToView() returns only media the user may view, in the right
    // translation; EntityReferenceFormatterBase::view() adds the access
    // cacheability.
    foreach ($this->getEntitiesToView($items, $langcode) as $media) {
      if ($media instanceof MediaInterface && ($item = $this->galleryBuilder->mediaItem($media, $settings, $cacheability))) {
        $gallery[] = $item;
      }
    }
    $element = $this->galleryBuilder->build($gallery, $settings, $this->galleryLabel(), $this->galleryId($items, $langcode), $cacheability);
    return $this->galleryElements($element);
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    $dependencies = parent::calculateDependencies();
    $dependencies['module'][] = 'media';
    $dependencies['config'] = array_values(array_unique(array_merge($dependencies['config'] ?? [], $this->galleryBuilder->styleDependencies())));
    return $dependencies;
  }

}
