<?php

declare(strict_types=1);

namespace Drupal\rammer_jammer_panorammer\Plugin\Field\FieldFormatter;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\Plugin\Field\FieldFormatter\EntityReferenceFormatterBase;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;

/**
 * Renders referenced image media with the Rammer Jammer Panorammer component.
 *
 * Works with:
 * - any media type that uses the core Image source;
 * - media sources that keep a local copy of a remote asset in an image field
 *   and expose that field's name through getLocalFileAssetField(), such as
 *   the Acquia DAM (Widen) image source with "Download and sync assets"
 *   enabled. This is duck-typed, so the module has no dependency on
 *   acquia_dam.
 *
 * Media items without a local image file (for example Acquia DAM assets in
 * embed mode) cannot be shown in the WebGL viewer, because the viewer needs a
 * same-origin image. They fall back to the media thumbnail, or to nothing,
 * and a warning is logged.
 *
 * @phpstan-consistent-constructor
 */
#[FieldFormatter(
  id: 'rammer_jammer_panorammer_media',
  label: new TranslatableMarkup('Rammer Jammer Panorammer (360 viewer)'),
  description: new TranslatableMarkup('Displays referenced image media (core Image or Acquia DAM image with download and sync) in an accessible interactive 360° viewer.'),
  field_types: ['entity_reference'],
)]
class PanorammerMediaFormatter extends EntityReferenceFormatterBase {

  use HeadingSettingsTrait;
  use PanorammerFormatterTrait;
  use PanorammerMediaTrait;

  /**
   * Constructs a PanorammerMediaFormatter.
   */
  public function __construct(
    $plugin_id,
    $plugin_definition,
    FieldDefinitionInterface $field_definition,
    array $settings,
    $label,
    $view_mode,
    array $third_party_settings,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
    protected LoggerChannelInterface $logger,
    protected EntityFieldManagerInterface $entityFieldManager,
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
      $container->get('entity_type.manager'),
      $container->get('file_url_generator'),
      $container->get('logger.factory')->get('rammer_jammer_panorammer'),
      $container->get('entity_field.manager'),
    );
  }

  /**
   * {@inheritdoc}
   *
   * Only offered for media reference fields that can reference at least one
   * media type with a local image (core Image source, or a remote source with
   * a local image copy such as Acquia DAM image).
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition) {
    if ($field_definition->getFieldStorageDefinition()->getSetting('target_type') !== 'media') {
      return FALSE;
    }
    $bundles = $field_definition->getSetting('handler_settings')['target_bundles'] ?? [];
    $storage = \Drupal::entityTypeManager()->getStorage('media_type');
    /** @var \Drupal\media\MediaTypeInterface[] $types */
    $types = $bundles ? $storage->loadMultiple($bundles) : $storage->loadMultiple();
    foreach ($types as $type) {
      if (static::localImageFieldName($type) !== NULL) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [...Heading::defaults()] + static::panorammerMediaDefaultSettings() + static::panorammerDefaultSettings() + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = $this->panorammerSettingsForm(parent::settingsForm($form, $form_state));
    $bundles = $this->fieldDefinition->getSetting('handler_settings')['target_bundles'] ?? [];
    $element = $this->panorammerMediaSettingsForm($element, $bundles, ':input[name$="[settings][use_title_as_description]"]');
    $element['heading_settings'] = static::headingForm($this->getSettings(), [
      'label_fallback' => FALSE,
      'title_description' => $this->t('Optional heading shown above the panorama (once, above the first one). The accessible label of the viewer is separate.'),
      'open' => FALSE,
    ]);
    $element['heading_settings']['#element_validate'][] = [Heading::class, 'flattenGroupValues'];
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = $this->panorammerSettingsSummary();
    if ($this->getSetting('show_media_name')) {
      $summary[] = $this->t('Media name shown as caption');
    }
    if ($this->getSetting('use_title_as_description') && $this->getSetting('description_field')) {
      $summary[] = $this->t('Description from @field', ['@field' => $this->getSetting('description_field')]);
    }
    $summary[] = $this->getSetting('missing_file') === 'hide'
      ? $this->t('No local file: show nothing')
      : $this->t('No local file: show thumbnail');
    $summary[] = static::headingSummary($this->getSettings());
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    // getEntitiesToView() only returns media the current user may view, in
    // the right translation, and records the access cacheability on each
    // item; EntityReferenceFormatterBase::view() bubbles it.
    foreach ($this->getEntitiesToView($items, $langcode) as $delta => $media) {
      if (!$media instanceof MediaInterface) {
        continue;
      }
      $elements[$delta] = $this->buildMediaPanorammer($media, [
        'caption' => $this->getSetting('show_media_name') ? (string) $media->label() : NULL,
      ]);
    }
    return static::prependHeadingToItems($elements, $this->getSettings());
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    $dependencies = parent::calculateDependencies();
    $dependencies['module'][] = 'media';
    return $this->addPanorammerDependencies($dependencies);
  }

}
