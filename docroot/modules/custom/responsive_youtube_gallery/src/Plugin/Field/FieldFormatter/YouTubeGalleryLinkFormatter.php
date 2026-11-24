<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube_gallery\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_youtube_gallery\VideoGalleryBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;

/**
 * Displays a multi-value link field of YouTube links as a video gallery.
 *
 * The link text is the video title. Set the field's "Allow link text" to
 * "Required" so editors must enter one.
 *
 * @phpstan-consistent-constructor
 */
#[FieldFormatter(
  id: 'responsive_youtube_gallery_link',
  label: new TranslatableMarkup('Responsive YouTube gallery'),
  description: new TranslatableMarkup('Click-to-load YouTube videos in a grid, featured player or carousel. The link text is the video title.'),
  field_types: ['link'],
)]
class YouTubeGalleryLinkFormatter extends FormatterBase {

  use HeadingSettingsTrait;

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
    protected VideoGalleryBuilder $galleryBuilder,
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
      $container->get(VideoGalleryBuilder::class),
    );
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    // Field labels are not headings, so video titles sit right under the
    // page title by default. The gallery's own heading_level (video titles)
    // shares these settings, so the shared heading keys sit in
    // heading_settings here.
    return ['gallery_label' => '', 'heading_level' => 'h2', 'heading_settings' => Heading::defaults()] + VideoGalleryBuilder::defaultSettings() + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::settingsForm($form, $form_state);
    $element['gallery_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Gallery name'),
      '#description' => $this->t('Read by screen readers as the name of the gallery or carousel. Leave empty to use the field label (@label).', ['@label' => $this->fieldDefinition->getLabel()]),
      '#default_value' => $this->getSetting('gallery_label'),
      '#maxlength' => 128,
    ];
    $element['heading_settings'] = static::headingForm((array) $this->getSetting('heading_settings'), [
      'label_fallback' => FALSE,
      'title_description' => $this->t('Optional heading shown above the gallery. It also names the gallery for screen readers.'),
      'open' => FALSE,
      'inner' => TRUE,
    ]);
    return $element + $this->galleryBuilder->settingsForm($this->getSettings(), '[settings]');
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = $this->galleryBuilder->settingsSummary($this->getSettings());
    $summary[] = static::headingSummary((array) $this->getSetting('heading_settings'));
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $cacheability = new CacheableMetadata();
    $settings = $this->getSettings();
    $entity = $items->getEntity();
    $where = sprintf('field %s on %s %s', $this->fieldDefinition->getName(), $entity->getEntityTypeId(), (string) $entity->id());
    $gallery = [];
    foreach ($items as $delta => $item) {
      $url = trim((string) $item->get('uri')->getValue());
      $title = trim((string) $item->get('title')->getValue());
      if ($title === '') {
        $this->galleryBuilder->logInvalid($where, 'no link text (video title); a fallback name was used');
        $title = (string) $this->t('YouTube video @n', ['@n' => $delta + 1]);
      }
      $video = $this->galleryBuilder->videoItem($url, $title, '', '', $settings, $cacheability);
      if ($video === NULL) {
        $this->galleryBuilder->logInvalid($where, 'not a YouTube link');
        continue;
      }
      $gallery[] = $video;
    }
    // Length and the CC badge from the YouTube Data API (when a key is set);
    // the formatter has no per-video overrides, so the badge follows YouTube.
    $gallery = $this->galleryBuilder->applyYouTubeDetails($gallery, $cacheability);
    $label = trim((string) $this->getSetting('gallery_label'));
    $id = implode('-', [
      'ryg',
      $entity->getEntityTypeId(),
      (string) ($entity->id() ?? 'new'),
      $this->fieldDefinition->getName(),
      $langcode,
      $this->viewMode,
    ]);
    $heading = static::normalizeHeading((array) $this->getSetting('heading_settings'));
    $titled = $heading['heading'] !== '';
    if ($label === '' && $titled) {
      $label = $heading['heading'];
    }
    $element = $this->galleryBuilder->build($gallery, $settings, $label !== '' ? $label : (string) $this->fieldDefinition->getLabel(), $id, $cacheability, $titled ? (int) $heading['heading_level'] : 0);
    return $element ? static::prependHeadingToItems([0 => $element], $heading) : [];
  }

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition) {
    return $field_definition->getFieldStorageDefinition()->getCardinality() !== 1;
  }

}
