<?php

declare(strict_types=1);

namespace Drupal\rammer_jammer_panorammer\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\FieldItemInterface;
use Drupal\file\FileInterface;
use Drupal\file\Plugin\Field\FieldType\FileItem;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\media\Plugin\media\Source\Image;
use Drupal\rammer_jammer_panorammer\DamPanoramaSource;

/**
 * Media handling shared by the media formatter and the Panorammer block.
 *
 * Resolves the local image of a media item (core Image source, or a remote
 * source with a local copy such as Acquia DAM with "Download and sync
 * assets"), its alt text and description, and the no-local-file fallback.
 *
 * Classes using this trait must also use PanorammerFormatterTrait and provide
 * $this->entityTypeManager, $this->entityFieldManager, $this->logger and
 * getSetting().
 */
trait PanorammerMediaTrait {

  /**
   * Default settings for the media-specific options.
   */
  protected static function panorammerMediaDefaultSettings(): array {
    return [
      'show_media_name' => FALSE,
      'missing_file' => 'thumbnail',
      'description_field' => '',
    ];
  }

  /**
   * Returns the ids of media types that have a local image.
   *
   * @return string[]
   *   Media type ids keyed by id.
   */
  public static function localImageMediaTypes(): array {
    $ids = [];
    if (!\Drupal::moduleHandler()->moduleExists('media')) {
      return $ids;
    }
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $id => $type) {
      if (static::localImageFieldName($type) !== NULL) {
        $ids[$id] = $id;
      }
    }
    return $ids;
  }

  /**
   * Returns the name of the image field holding a media type's local file.
   *
   * @param \Drupal\media\MediaTypeInterface $type
   *   The media type.
   *
   * @return string|null
   *   The field name, or NULL when the media type has no local image field.
   */
  public static function localImageFieldName(MediaTypeInterface $type): ?string {
    $source = $type->getSource();
    if ($source instanceof Image) {
      return $source->getSourceFieldDefinition($type)?->getName();
    }
    // Remote sources that download a local copy, such as Acquia DAM
    // (\Drupal\acquia_dam\Plugin\media\Source\Asset), expose the local
    // field; for DAM images it is the "acquia_dam_managed_image" field.
    if (method_exists($source, 'getLocalFileAssetField')) {
      // Acquia DAM in embed mode never has a local file.
      $configuration = $source->getConfiguration();
      if (array_key_exists('download_assets', $configuration) && !$configuration['download_assets']) {
        return NULL;
      }
      $field_name = (string) $source->getLocalFileAssetField();
      $definitions = \Drupal::service('entity_field.manager')->getFieldDefinitions('media', $type->id());
      if ($field_name !== '' && isset($definitions[$field_name]) && $definitions[$field_name]->getType() === 'image') {
        return $field_name;
      }
    }
    return NULL;
  }

  /**
   * Media types the DAM picker may list or keep.
   *
   * Includes embed-mode Acquia DAM images and local image files, so a block
   * that already stores a core image can be saved again.
   *
   * @return string[]
   *   Media type ids.
   */
  public static function panoramaMediaTypes(): array {
    $ids = static::localImageMediaTypes();
    if (!\Drupal::moduleHandler()->moduleExists('media')) {
      return $ids;
    }
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $id => $type) {
      if (str_starts_with((string) $type->getSource()->getPluginId(), 'acquia_dam_asset:image')) {
        $ids[$id] = $id;
      }
    }
    return $ids;
  }

  /**
   * Adds the media-specific settings form elements.
   *
   * @param array $element
   *   The settings form built by panorammerSettingsForm().
   * @param array $bundles
   *   Media type ids the description field options are built from.
   * @param string $use_title_selector
   *   The #states selector of the "Show a visible description" checkbox.
   */
  protected function panorammerMediaSettingsForm(array $element, array $bundles, string $use_title_selector): array {
    $element['use_title_as_description']['#title'] = $this->t('Show a visible description');
    $element['use_title_as_description']['#description'] = $this->t('Recommended: the description is the long text alternative for the panorama.');
    $element['description_field'] = [
      '#type' => 'select',
      '#title' => $this->t('Description source'),
      '#description' => $this->t('For Acquia DAM (Widen) media, map the DAM "Description" metadata to a text field on the media type and choose it here. The image Title is ignored when it only repeats the media name, which Acquia DAM puts there.'),
      '#options' => ['' => $this->t('Image "Title" text')] + $this->descriptionFieldOptions($bundles),
      '#default_value' => $this->getSetting('description_field'),
      '#states' => [
        'visible' => [
          $use_title_selector => ['checked' => TRUE],
        ],
      ],
    ];
    $element['show_media_name'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the media name as a visible caption'),
      '#default_value' => $this->getSetting('show_media_name'),
    ];
    $element['missing_file'] = [
      '#type' => 'radios',
      '#title' => $this->t('When a media item has no local image file'),
      '#description' => $this->t('For example an Acquia DAM (Widen) asset whose media type does not use "Download and sync assets". The 360 viewer needs a local copy of the image. A warning is logged either way.'),
      '#options' => [
        'thumbnail' => $this->t('Show the media thumbnail as a still image'),
        'hide' => $this->t('Show nothing'),
      ],
      '#default_value' => $this->getSetting('missing_file'),
    ];
    return $element;
  }

  /**
   * Builds the viewer (or fallback) for one media item.
   *
   * Entity access to the media item itself must be checked by the caller.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media item.
   * @param array $extra_props
   *   Extra or overriding component props (for example caption, alt,
   *   description). Empty values are ignored.
   */
  protected function buildMediaPanorammer(MediaInterface $media, array $extra_props = []): array {
    $cacheability = CacheableMetadata::createFromObject($media);
    $image_item = NULL;
    $file = NULL;
    $type = $this->entityTypeManager->getStorage('media_type')->load($media->bundle());
    $field_name = $type instanceof MediaTypeInterface ? static::localImageFieldName($type) : NULL;
    if ($field_name !== NULL && $media->hasField($field_name)) {
      $item = $media->get($field_name)->first();
      if ($item instanceof FileItem) {
        $image_item = $item;
        $file = $item->entity;
      }
    }
    if (!$file instanceof FileInterface) {
      $remote = DamPanoramaSource::remoteUrl($media);
      if (is_string($remote) && $remote !== '') {
        $alt = trim((string) ($extra_props['alt'] ?? ''));
        unset($extra_props['alt']);
        $element = $this->buildPanorammerUrl(
          $remote,
          $alt !== '' ? $alt : $this->altText($media, NULL),
          $this->descriptionText($media, NULL),
          $extra_props,
        );
        CacheableMetadata::createFromRenderArray($element)->merge($cacheability)->applyTo($element);
        return $element;
      }
      $this->logger->warning('Media @id (@bundle) has no local image file and no Acquia DAM embed URL, so it cannot be shown in the 360 viewer.', [
        '@id' => $media->id(),
        '@bundle' => $media->bundle(),
      ]);
      return $this->buildFallback($media, $cacheability, (string) ($extra_props['alt'] ?? ''));
    }
    $file_access = $file->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($file_access);
    if (!$file_access->isAllowed()) {
      $element = [];
      $cacheability->applyTo($element);
      return $element;
    }

    $alt = trim((string) ($extra_props['alt'] ?? ''));
    unset($extra_props['alt']);
    $element = $this->buildPanorammerElement(
      $file,
      $alt !== '' ? $alt : $this->altText($media, $image_item),
      $this->descriptionText($media, $image_item),
      $extra_props,
    );
    CacheableMetadata::createFromRenderArray($element)->merge($cacheability)->applyTo($element);
    return $element;
  }

  /**
   * Returns the alternative text for a media item.
   *
   * Order: the Acquia DAM alt text field (the DAM's single source of truth for
   * alt text) when present, then the image item's alt, then the media name.
   */
  protected function altText(MediaInterface $media, ?FieldItemInterface $image_item): string {
    if ($media->hasField('acquia_dam_alt_text')) {
      $alt = trim((string) $media->get('acquia_dam_alt_text')->value);
      if ($alt !== '') {
        return $alt;
      }
    }
    $alt = trim((string) ($image_item->alt ?? ''));
    if ($alt !== '') {
      return $alt;
    }
    // Same fallback as Acquia DAM: the media name without a file extension.
    // It is rarely a good text alternative, so tell site builders.
    $this->logger->warning('Media @id (@bundle) has no alternative text; the media name is used instead. Fill in the alt text (for Acquia DAM, map the DAM alt text metadata to the "Alt text" field).', [
      '@id' => $media->id(),
      '@bundle' => $media->bundle(),
    ]);
    return pathinfo((string) $media->label(), PATHINFO_FILENAME);
  }

  /**
   * Returns the visible description for a media item.
   */
  protected function descriptionText(MediaInterface $media, ?FieldItemInterface $image_item): string {
    $field_name = (string) $this->getSetting('description_field');
    if ($field_name !== '') {
      if (!$media->hasField($field_name) || $media->get($field_name)->isEmpty()) {
        return '';
      }
      return trim(strip_tags((string) $media->get($field_name)->value));
    }
    $title = trim((string) ($image_item->title ?? ''));
    // Acquia DAM copies the media name into the image title; that is not a
    // description, so do not show it twice.
    return $title === trim((string) $media->label()) ? '' : $title;
  }

  /**
   * Returns text fields on the referenceable media types, for descriptions.
   */
  protected function descriptionFieldOptions(array $bundles): array {
    $options = [];
    $storage = $this->entityTypeManager->getStorage('media_type');
    $types = $bundles ? $storage->loadMultiple($bundles) : $storage->loadMultiple();
    foreach ($types as $type) {
      foreach ($this->entityFieldManager->getFieldDefinitions('media', $type->id()) as $name => $definition) {
        if (in_array($name, ['name', 'acquia_dam_alt_text'], TRUE) || $definition->getFieldStorageDefinition()->isBaseField()) {
          continue;
        }
        if (in_array($definition->getType(), ['string', 'string_long', 'text', 'text_long', 'text_with_summary'], TRUE)) {
          $options[$name] = $definition->getLabel() . ' (' . $name . ')';
        }
      }
    }
    asort($options);
    return $options;
  }

  /**
   * Builds the fallback for a media item with no local image file.
   */
  protected function buildFallback(MediaInterface $media, CacheableMetadata $cacheability, string $alt = ''): array {
    $element = [];
    $thumbnail = $media->get('thumbnail')->first();
    $file = $thumbnail instanceof FileItem ? $thumbnail->entity : NULL;
    if ($this->getSetting('missing_file') !== 'hide' && $file instanceof FileInterface) {
      $file_access = $file->access('view', NULL, TRUE);
      $cacheability->addCacheableDependency($file_access)->addCacheableDependency($file);
      if ($file_access->isAllowed()) {
        $style = $this->loadStyle($this->getSetting('preview_image_style'));
        $element = [
          '#theme' => $style ? 'image_style' : 'image',
          '#uri' => $file->getFileUri(),
          '#alt' => trim($alt) !== '' ? trim($alt) : $this->altText($media, $thumbnail),
          '#attributes' => ['class' => ['rjp-fallback-thumbnail']],
        ];
        if ($style) {
          $element['#style_name'] = $style->id();
          $cacheability->addCacheableDependency($style);
        }
      }
    }
    $cacheability->applyTo($element);
    return $element;
  }

}
