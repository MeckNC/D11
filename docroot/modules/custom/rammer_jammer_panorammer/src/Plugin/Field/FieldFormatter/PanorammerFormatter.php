<?php

declare(strict_types=1);

namespace Drupal\rammer_jammer_panorammer\Plugin\Field\FieldFormatter;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\image\Plugin\Field\FieldFormatter\ImageFormatterBase;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;

/**
 * Renders image field items with the Rammer Jammer Panorammer component.
 *
 * @phpstan-consistent-constructor
 */
#[FieldFormatter(
  id: 'rammer_jammer_panorammer',
  label: new TranslatableMarkup('Rammer Jammer Panorammer (360 viewer)'),
  description: new TranslatableMarkup('Displays panoramic / 360° images in an accessible interactive viewer.'),
  field_types: ['image'],
)]
class PanorammerFormatter extends ImageFormatterBase {

  use HeadingSettingsTrait;
  use PanorammerFormatterTrait;

  /**
   * Constructs a PanorammerFormatter.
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
    );
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [...Heading::defaults()] + static::panorammerDefaultSettings() + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = $this->panorammerSettingsForm(parent::settingsForm($form, $form_state));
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
    $summary[] = static::headingSummary($this->getSettings());
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    // getEntitiesToView() checks file access and records its cacheability.
    foreach ($this->getEntitiesToView($items, $langcode) as $delta => $file) {
      /** @var \Drupal\file\FileInterface $file */
      $item = $file->_referringItem;
      $elements[$delta] = $this->buildPanorammerElement(
        $file,
        (string) ($item->alt ?? ''),
        (string) ($item->title ?? ''),
      );
    }
    return static::prependHeadingToItems($elements, $this->getSettings());
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    return $this->addPanorammerDependencies(parent::calculateDependencies());
  }

}
