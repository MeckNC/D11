<?php

namespace Drupal\acquia_dam\Form;

use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\ImageStyleHelper;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityDisplayRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\media\MediaInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Alters the media edit form to add a focal point element on DAM images.
 *
 * The custom focal point UI only applies to embed-only media types
 * (download_assets = FALSE). Media types that download and sync assets use
 * the native image field widget with its own focal point support.
 */
final class FocalPointMediaEditFormAlter implements ContainerInjectionInterface {

  use StringTranslationTrait;

  /**
   * Acquia DAM image helper service.
   *
   * @var \Drupal\acquia_dam\ImageStyleHelper
   */
  protected $imageStyleHelper;

  /**
   * Entity display repository service.
   *
   * @var \Drupal\Core\Entity\EntityDisplayRepositoryInterface
   */
  protected $entityDisplayRepository;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new FocalPointMediaEditFormAlter object.
   *
   * @param \Drupal\acquia_dam\ImageStyleHelper $image_style_helper
   *   Acquia DAM image helper service.
   * @param \Drupal\Core\Entity\EntityDisplayRepositoryInterface $entity_display_repository
   *   Entity display repository service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(ImageStyleHelper $image_style_helper, EntityDisplayRepositoryInterface $entity_display_repository, EntityTypeManagerInterface $entity_type_manager) {
    $this->imageStyleHelper = $image_style_helper;
    $this->entityDisplayRepository = $entity_display_repository;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = new self(
      $container->get('acquia_dam.image_style_support'),
      $container->get('entity_display.repository'),
      $container->get('entity_type.manager')
    );
    $instance->setStringTranslation($container->get('string_translation'));
    return $instance;
  }

  /**
   * Alters the media edit form to add the focal point element.
   *
   * Only shown in embed mode for image assets whose single active image style
   * (resolved from the default view display) contains a focal point effect.
   *
   * @param array $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public function formAlter(array &$form, FormStateInterface $form_state): void {
    $media = $form_state->getFormObject()->getEntity();
    assert($media instanceof MediaInterface);
    $source = $media->getSource();
    assert($source instanceof Asset);

    // Download-and-sync mode uses the native image widget; only register the
    // handler that mirrors a focal point set there onto Embed mode's styles.
    if ((bool) ($source->getConfiguration()['download_assets'] ?? FALSE)) {
      $submit_handler = [$this, 'syncFileFocalPointToEmbedStyles'];
      if (isset($form['actions']['submit']) && !in_array($submit_handler, $form['actions']['submit']['#submit'] ?? [], TRUE)) {
        $form['actions']['submit']['#submit'][] = $submit_handler;
      }
      return;
    }

    if ($source->getDerivativeId() !== 'image') {
      return;
    }

    // Get image properties and thumbnail.
    $image_properties = $source->getMetadata($media, 'image_properties');
    $thumbnail_uri = $source->getMetadata($media, 'thumbnail_uri');

    if (empty($image_properties) || empty($thumbnail_uri)) {
      return;
    }

    // Resolve the styles to expose. Prefer the single active style from the
    // default view display whenever it carries a focal point effect. When no
    // focal-point style is collected — unresolvable display, an
    // "original"-type sentinel, or an active style without a focal point
    // effect — fall back to every allowed style that does, matching the
    // historic multi-style behavior that editors and tests rely on.
    $focal_styles = [];
    $active_style_id = $this->getActiveEmbedStyle($media);
    if ($active_style_id !== NULL) {
      $crop_type = $this->imageStyleHelper->getCropTypeOfFocalPointEffect($active_style_id);
      if ($crop_type && $image_style = $this->entityTypeManager->getStorage('image_style')->load($active_style_id)) {
        $focal_styles[$active_style_id] = [
          'label' => $image_style->label(),
          'crop_type' => $crop_type,
        ];
      }
    }
    if (!$focal_styles) {
      foreach ($this->imageStyleHelper->getAllowedImageStyles() as $image_style) {
        if ($crop_type = $this->imageStyleHelper->getCropTypeOfFocalPointEffect($image_style->id())) {
          $focal_styles[$image_style->id()] = [
            'label' => $image_style->label(),
            'crop_type' => $crop_type,
          ];
        }
      }
    }
    if (!$focal_styles) {
      return;
    }

    // Map existing crops to their styles. Crop entities do not store the
    // style id directly; it is encoded in the derivative URI path segment
    // ("/styles/{style_id}/") written by buildUriForCrop(). A crop whose
    // bundle matches the style's focal crop type always wins over a
    // foreign-bundle crop sharing the segment, regardless of load order.
    $crops_by_style = [];
    foreach ($this->imageStyleHelper->getCrops($media) as $crop) {
      $uri = (string) ($crop->get('uri')->value ?? '');
      if (preg_match('/\/styles\/([\w-]+)\//', $uri, $matches)) {
        $style_id = $matches[1];
        $crop_type = $focal_styles[$style_id]['crop_type'] ?? NULL;
        if (!isset($crops_by_style[$style_id]) || ($crop_type && $crop->bundle() === $crop_type)) {
          $crops_by_style[$style_id] = $crop;
        }
      }
    }

    // Resolve a file id for the preview link. Prefer the full-resolution
    // managed image field when present, otherwise fall back to the media
    // thumbnail file. Without a file id the element renders without the
    // preview link; the focal point field still works.
    $fid = NULL;
    if ($media->hasField(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)) {
      $managed_image = $media->get(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)->first();
      if ($managed_image && !$managed_image->isEmpty()) {
        $fid = (int) $managed_image->target_id;
      }
    }
    if (!$fid && $media->hasField('thumbnail')) {
      $thumbnail = $media->get('thumbnail')->first();
      if ($thumbnail && !$thumbnail->isEmpty()) {
        $fid = (int) $thumbnail->target_id;
      }
    }

    $single = count($focal_styles) === 1;
    $form['focal_points'] = [
      '#type' => 'details',
      '#title' => $this->t('Focal Point Settings'),
      '#description' => $single
        ? $this->t('Set the focal point for the "@style" image style. The focal point determines which part of the image stays in focus when cropped.', [
          '@style' => reset($focal_styles)['label'],
        ])
        : $this->t('Set focal points for different image styles. The focal point determines which part of the image stays in focus when cropped to different sizes.'),
      '#open' => TRUE,
      '#weight' => 50,
      '#tree' => TRUE,
    ];

    $image_styles_map = [];
    foreach ($focal_styles as $style_id => $style_info) {
      // Only adopt crops of the style's own crop type; foreign crop bundles
      // sharing the URI segment must not leak their coordinates into this
      // widget or get rewritten on save.
      $crop = $crops_by_style[$style_id] ?? NULL;
      if ($crop && $crop->bundle() !== $style_info['crop_type']) {
        $crop = NULL;
      }

      $crop_id = NULL;
      $default_position = $this->imageStyleHelper->getDefaultPosition();
      if ($crop) {
        $absolute_position = $crop->position();
        $relative_position = $this->imageStyleHelper->absoluteToRelativeEmbed(
          (int) $absolute_position['x'],
          (int) $absolute_position['y'],
          (float) $image_properties['width'],
          (float) $image_properties['height']
        );
        $default_position = $relative_position['x'] . ',' . $relative_position['y'];
        $crop_id = (int) $crop->id();
      }

      $form['focal_points'][$style_id] = [
        '#type' => 'acquia_dam_focal_point',
        '#tree' => TRUE,
        '#description' => $crop_id
          ? $this->t('Current position: @pos', ['@pos' => $default_position])
          : $this->t('No focal point set yet.'),
        '#description_display' => 'after',
        '#position' => $default_position,
        '#thumbnail_uri' => $thumbnail_uri,
        '#style_name' => 'media_library',
        '#fid' => $fid,
      ];

      $image_styles_map[$style_id] = [
        'crop_id' => $crop_id,
        'crop_type' => $style_info['crop_type'],
        'default_position' => $default_position,
      ];
    }

    $form_state->set('image_styles_map', $image_styles_map);

    // De-duplicate so AJAX rebuilds never register the handler twice.
    $submit_handler = [$this, 'updateCrop'];
    if (!in_array($submit_handler, $form['actions']['submit']['#submit'] ?? [], TRUE)) {
      $form['actions']['submit']['#submit'][] = $submit_handler;
    }
  }

  /**
   * Resolves the single active image style from the default view display.
   *
   * Reads the formatter of the source field on the default view mode:
   * - acquia_dam_embed_code formatter -> settings:embed_style
   * - image formatter -> settings:image_style.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   *
   * @return string|null
   *   The image style id, or NULL when there is no usable styled output.
   */
  private function getActiveEmbedStyle(MediaInterface $media): ?string {
    $source = $media->getSource();
    assert($source instanceof Asset);
    $field_name = $source->getActiveFieldName();

    if (!$field_name) {
      return NULL;
    }

    $display = $this->entityDisplayRepository->getViewDisplay('media', $media->bundle(), 'default');
    assert($display instanceof EntityViewDisplayInterface);

    if (!$display->status()) {
      return NULL;
    }

    $component = $display->getComponent($field_name);
    if ($component === NULL) {
      return NULL;
    }

    $style = match ($component['type']) {
      'acquia_dam_embed_code' => $component['settings']['embed_style'] ?? '',
      'image' => $component['settings']['image_style'] ?? '',
      default => '',
    };

    // Sentinel values meaning "no derivative style".
    if ($style === '' || in_array($style, ['original', 'remotely_referenced_thumbnail_image'], TRUE)) {
      return NULL;
    }

    return $style;
  }

  /**
   * Handler that persists focal point crop data after the media form saves.
   *
   * Without this, the focal point UI changes would be discarded on form
   * submission. It also flushes the relevant image style so the updated crop
   * position takes effect immediately in rendered output.
   *
   * @param array $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function updateCrop(array &$form, FormStateInterface $form_state): void {
    $storage = $form_state->getStorage();
    $media = $form_state->getFormObject()->getEntity();
    assert($media instanceof MediaInterface);

    if (!isset($storage['image_styles_map'])) {
      return;
    }

    $last_changed_position = NULL;

    foreach ($storage['image_styles_map'] as $image_style_id => $crop_info) {
      $new_position = $form_state->getValue(['focal_points', $image_style_id, 'focal_point']);
      // Skip if no position value was submitted. This happens if the user did
      // not interact with the focal point element for this style.
      if ($new_position === NULL || $new_position === '') {
        continue;
      }

      // Skip styles whose focal point was not changed.
      if (isset($crop_info['default_position']) && $new_position === $crop_info['default_position']) {
        continue;
      }

      [$x, $y] = array_map('intval', explode(',', $new_position, 2));
      $last_changed_position = [$x, $y];

      if (!empty($crop_info['crop_id'])) {
        // Update existing crop.
        $this->imageStyleHelper->updateCrop($x, $y, $media, $crop_info['crop_id']);
      }
      else {
        // Create new crop.
        $this->imageStyleHelper->saveCropEntity($x, $y, $media, $image_style_id);
      }

      // Flush using the same .png source form buildUriForCrop() derives from,
      // otherwise ImageStyle::flush() targets a path that never exists.
      $asset_id = $media->get('acquia_dam_asset_id')->asset_id;
      $version_id = $media->get('acquia_dam_asset_id')->version_id;
      $image_style = $this->entityTypeManager->getStorage('image_style')->load($image_style_id);
      if ($image_style && $asset_id && $version_id) {
        $original_uri = "acquia-dam://$asset_id/$version_id.png";
        $image_style->flush($original_uri);
      }
    }

    // Carry the last changed position onto Download and sync mode (single
    // write, deterministic).
    if ($last_changed_position !== NULL) {
      [$x, $y] = $last_changed_position;
      $this->imageStyleHelper->setFocalPointOnFile($x, $y, $media);
    }
  }

  /**
   * Submit handler: mirrors a Download and sync focal point onto Embed mode.
   */
  public function syncFileFocalPointToEmbedStyles(array &$form, FormStateInterface $form_state): void {
    $media = $form_state->getFormObject()->getEntity();
    assert($media instanceof MediaInterface);
    $this->imageStyleHelper->mirrorSyncFocalPointOntoEmbed($media);
  }

}
