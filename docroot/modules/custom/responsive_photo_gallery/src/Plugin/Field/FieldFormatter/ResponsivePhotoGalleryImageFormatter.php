<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldFormatter\ImageFormatterBase;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\responsive_photo_gallery\GalleryBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Displays a multi-value image field as an accessible photo gallery.
 *
 * @phpstan-consistent-constructor
 */
#[FieldFormatter(
  id: 'responsive_photo_gallery_image',
  label: new TranslatableMarkup('Responsive photo gallery'),
  description: new TranslatableMarkup('Grid, masonry, featured or carousel gallery with an optional lightbox.'),
  field_types: ['image'],
)]
class ResponsivePhotoGalleryImageFormatter extends ImageFormatterBase {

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
   */
  public static function defaultSettings() {
    return ['caption_source' => 'title'] + static::galleryDefaults() + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::settingsForm($form, $form_state);
    $element['caption_source'] = [
      '#type' => 'select',
      '#title' => $this->t('Caption'),
      '#description' => $this->t('Enable the image "Title" field on this field to give each image its own caption.'),
      '#options' => [
        'title' => $this->t('Image "Title" text'),
        'alt' => $this->t('Same as the alt text (not recommended: screen readers hear it twice)'),
        'none' => $this->t('No caption'),
      ],
      '#default_value' => $this->getSetting('caption_source'),
    ];
    return $this->gallerySettingsForm($element);
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = $this->galleryBuilder->settingsSummary($this->getSettings());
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
    foreach ($this->getEntitiesToView($items, $langcode) as $file) {
      if (!$file instanceof FileInterface) {
        continue;
      }
      $item = $file->_referringItem ?? NULL;
      if (!$item instanceof ImageItem) {
        continue;
      }
      $where = sprintf('field %s on %s %s', $this->fieldDefinition->getName(), $items->getEntity()->getEntityTypeId(), $items->getEntity()->id());
      if (!$this->galleryBuilder->fileIsReadable($file)) {
        // Leave it out rather than render a broken image.
        $this->galleryBuilder->logMissingFile($where, (string) $file->getFileUri());
        continue;
      }
      $alt = trim((string) $item->get('alt')->getValue());
      if ($alt === '') {
        // 1.4.4: never the file name. The missing alt is logged; add it on
        // the image field.
        $this->galleryBuilder->logMissingAlt($where);
      }
      $title = trim((string) $item->get('title')->getValue());
      $caption = match ($this->getSetting('caption_source')) {
        'alt' => $alt,
        'none' => '',
        default => $title,
      };
      $width = $item->get('width')->getValue();
      $height = $item->get('height')->getValue();
      $gallery[] = $this->galleryBuilder->imageItem($file, $width ? (int) $width : NULL, $height ? (int) $height : NULL, $alt, $caption, '', $settings, $cacheability);
    }
    $element = $this->galleryBuilder->build($gallery, $settings, $this->galleryLabel(), $this->galleryId($items, $langcode), $cacheability);
    return $this->galleryElements($element);
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    $dependencies = parent::calculateDependencies();
    $dependencies['config'] = array_values(array_unique(array_merge($dependencies['config'] ?? [], $this->galleryBuilder->styleDependencies())));
    return $dependencies;
  }

}
