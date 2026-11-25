<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Plugin\Field\FieldFormatter;

use Drupal\acquia_dam\EmbedCodeFactory;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Field formatter to render media assets with their embed code from the DAM.
 *
 * @FieldFormatter(
 *   id = "acquia_dam_embed_code",
 *   label = @Translation("Embed code"),
 *   field_types = {
 *     "acquia_dam_asset"
 *   }
 * )
 */
#[FieldFormatter(
  id: 'acquia_dam_embed_code',
  label: new TranslatableMarkup('Embed code'),
  field_types: ['acquia_dam_asset'],
)]
final class EmbedCodeFormatter extends FormatterBase {

  /**
   * The media type storage.
   *
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected $mediaTypeStorage;

  /**
   * Cached derivative ID for the field's media type.
   *
   * @var string|null
   */
  protected ?string $derivativeId = NULL;

  /**
   * Whether derivative ID has been loaded.
   *
   * @var bool
   */
  protected bool $derivativeIdLoaded = FALSE;

  /**
   * Constructs an EmbedCodeFormatter object.
   *
   * @param string $plugin_id
   *   The plugin_id for the formatter.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Field\FieldDefinitionInterface $field_definition
   *   The definition of the field to which the formatter is associated.
   * @param array $settings
   *   The formatter settings.
   * @param string|null $label
   *   The formatter label display setting. NULL when the display component
   *   stores no label, which core's FormatterBase also permits.
   * @param string $view_mode
   *   The view mode.
   * @param array $third_party_settings
   *   Any third party settings.
   * @param \Drupal\Core\Entity\EntityStorageInterface $media_type_storage
   *   The media type storage.
   */
  public function __construct(
    string $plugin_id,
    mixed $plugin_definition,
    FieldDefinitionInterface $field_definition,
    array $settings,
    ?string $label,
    string $view_mode,
    array $third_party_settings,
    EntityStorageInterface $media_type_storage,
  ) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $label, $view_mode, $third_party_settings);

    $this->mediaTypeStorage = $media_type_storage;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    // 'label' and 'third_party_settings' are optional in the field formatter
    // config schema, so a display component that omits them must not fatal.
    return new EmbedCodeFormatter(
      $plugin_id,
      $plugin_definition,
      $configuration['field_definition'],
      $configuration['settings'] ?? [],
      $configuration['label'] ?? NULL,
      $configuration['view_mode'],
      $configuration['third_party_settings'] ?? [],
      $container->get('entity_type.manager')->getStorage('media_type'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];

    $media = $items->getEntity();
    assert($media instanceof MediaInterface);
    $embed = $media->getSource()->getMetadata($media, 'embeds');

    if ($embed === NULL) {
      return $elements;
    }

    $image_loading_setting = $this->getSetting('image_loading');
    $image_loading = EmbedCodeFactory::normalizeImageLoadingSetting(
      EmbedCodeFactory::extractImageLoadingAttribute($image_loading_setting)
    );
    $elements[0] = [
      '#type' => 'container',
      '#theme_wrappers' => ['container__acquia_dam_asset'],
      'embed' => EmbedCodeFactory::renderAsset(
        $this->getSetting('embed_style'),
        $media,
        $this->getSetting('thumbnail_width'),
        $image_loading,
      ),
    ];

    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings(): array {
    return [
      'embed_style' => 'remotely_referenced_thumbnail_image',
      'thumbnail_width' => 150,
      'image_loading' => [
        'attribute' => 'lazy',
      ],
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary(): array {
    $build = [];
    $embed_style = $this->getSetting('embed_style');

    foreach (EmbedCodeFactory::getSelectOptions() as $embed_codes) {
      foreach ($embed_codes as $embed_key => $embed_label) {
        if ($embed_key === $embed_style) {
          $build['embed_style'] = $this->t('Embed style: %embed_style_label', [
            '%embed_style_label' => $embed_label,
          ]);
        }
      }
    }

    if ($embed_style === 'remotely_referenced_thumbnail_image' &&
      $thumbnail_width = $this->getSetting('thumbnail_width')) {
      $build['thumbnail_width'] = $this->t('Thumbnail width: %thumbnail_width <em>px</em>', [
        '%thumbnail_width' => $thumbnail_width,
      ]);
    }

    if ($this->shouldShowImageLoadingAttribute()) {
      $image_loading_setting = $this->getSetting('image_loading');
      $image_loading_attr = EmbedCodeFactory::normalizeImageLoadingSetting(
        EmbedCodeFactory::extractImageLoadingAttribute($image_loading_setting)
      );
      $build['image_loading'] = $this->t('Image loading: @attribute', [
        '@attribute' => $image_loading_attr,
      ]);
    }

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state): array {
    $asset_type = $this->getAssetType($form);
    $element['embed_style'] = [
      '#type' => 'select',
      '#title' => $this->t('Embed style'),
      '#default_value' => $this->getSetting('embed_style'),
      '#options' => $this->viewMode != "media_library" ? EmbedCodeFactory::getSelectOptions($asset_type) : EmbedCodeFactory::getSelectOptions("image"),
    ];
    $element['thumbnail_width'] = [
      '#type' => 'number',
      '#title' => $this->t('Thumbnail width'),
      '#default_value' => $this->getSetting('thumbnail_width'),
      '#min' => 100,
      '#max' => 500,
      '#description' => $this->t('DAM assets of various types are visually similar by different levels. To ease their distinguishing, site administrators can customize the size of their thumbnails here.'),
      '#field_suffix' => 'px',
      '#states' => [
        'visible' => [
          'select[name$="embed_style]"]' => ['value' => 'remotely_referenced_thumbnail_image'],
        ],
      ],
    ];
    $image_loading = EmbedCodeFactory::normalizeImageLoadingSetting(
      EmbedCodeFactory::extractImageLoadingAttribute($this->getSetting('image_loading'))
    );
    $element['image_loading'] = [
      '#type' => 'details',
      '#title' => $this->t('Image loading'),
      '#weight' => 10,
      '#description' => $this->t('Lazy render images with native image loading attribute (<em>loading="lazy"</em>). This improves performance by allowing browsers to lazily load images.'),
      '#access' => $this->shouldShowImageLoadingAttribute(),
    ];
    $loading_attribute_options = [
      'lazy' => $this->t('Lazy (<em>loading="lazy"</em>)'),
      'eager' => $this->t('Eager (<em>loading="eager"</em>)'),
    ];
    $element['image_loading']['attribute'] = [
      '#title' => $this->t('Image loading attribute'),
      '#type' => 'radios',
      '#default_value' => $image_loading,
      '#options' => $loading_attribute_options,
      '#description' => $this->t('Select the loading attribute for images. <a href=":link">Learn more about the loading attribute for images.</a>', [
        ':link' => 'https://html.spec.whatwg.org/multipage/urls-and-fetching.html#lazy-loading-attributes',
      ]),
    ];
    $element['image_loading']['attribute']['lazy']['#description'] = $this->t('Delays loading the image until that section of the page is visible in the browser. When in doubt, lazy loading is recommended.');
    $element['image_loading']['attribute']['eager']['#description'] = $this->t('Force browsers to download an image as soon as possible. This is the browser default for legacy reasons. Only use this option when the image is always expected to render.');

    return $element;
  }

  /**
   * Check if image_loading attribute should be shown in the settings UI.
   *
   * Images render as <img> in all view modes. Non-image types (PDF, video,
   * etc.) only produce <img> in media_library. Gates the admin UI only;
   * viewElements() always passes image_loading regardless.
   *
   * @return bool
   *   TRUE if image_loading should be displayed in the settings form/summary.
   */
  protected function shouldShowImageLoadingAttribute(): bool {
    $derivative_id = $this->getCachedDerivativeId();
    // Image type always shows in all view modes.
    if ($derivative_id === 'image') {
      return TRUE;
    }
    // Other types only show in media_library.
    return $this->viewMode === 'media_library';
  }

  /**
   * Returns the DAM asset type from the media type.
   *
   * @param array $form
   *   Form array.
   *
   * @return string
   *   Asset type like "pdf", "video", etc.
   */
  protected function getAssetType(array $form): string {
    $media_type_id = $form['#bundle'] ?? '';
    $media_type = $this->mediaTypeStorage->load($media_type_id);
    // Return an empty string if the media type cannot be determined; this
    // causes getSelectOptions() to return all available options.
    return $media_type ? $media_type->getSource()->getDerivativeId() : '';
  }

  /**
   * Get cached derivative ID from field definition.
   *
   * @return string
   *   Derivative ID or empty string if undetermined.
   */
  private function getCachedDerivativeId(): string {
    if (!$this->derivativeIdLoaded) {
      $this->derivativeIdLoaded = TRUE;
      if ($media_type_id = $this->fieldDefinition->getTargetBundle()) {
        $media_type = $this->mediaTypeStorage->load($media_type_id);
        if ($media_type) {
          $this->derivativeId = $media_type->getSource()->getDerivativeId();
        }
      }
    }
    return $this->derivativeId ?? '';
  }

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition): bool {
    if ($field_definition->getTargetEntityTypeId() !== 'media') {
      return FALSE;
    }

    if (parent::isApplicable($field_definition)) {
      if ($media_type_id = $field_definition->getTargetBundle()) {
        return MediaType::load($media_type_id)->getSource() instanceof Asset;
      }
    }

    return FALSE;
  }

}
