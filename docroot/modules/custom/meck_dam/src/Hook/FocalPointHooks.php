<?php

declare(strict_types=1);

namespace Drupal\meck_dam\Hook;

use Drupal\acquia_dam\ImageStyleHelper;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Element;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\meck_component_base\ImageFocus;
use Drupal\media\MediaInterface;

/**
 * One focal point per Acquia DAM image.
 *
 * Acquia DAM's media edit form asks for a focal point once per image style
 * (about 30 pickers). This keeps one picker and saves one point for the whole
 * image, under its source URI, where Acquia DAM looks when a style has no
 * point of its own. Every Focal Point image style and every Meck component
 * that crops in the browser then uses it, including styles added later.
 */
final class FocalPointHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly ImageStyleHelper $imageStyleHelper,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for media_form.
   *
   * Runs after Acquia DAM's own alter (modules run in name order).
   */
  #[Hook('form_media_form_alter')]
  public function mediaFormAlter(array &$form, FormStateInterface $form_state): void {
    $styles = isset($form['focal_points']) ? Element::children($form['focal_points']) : [];
    $media = $form_state->getFormObject()->getEntity();
    $type = (string) $this->configFactory->get('focal_point.settings')->get('crop_type');
    if (!$styles || !$media instanceof MediaInterface || $type === '' || ImageFocus::damUri($media) === '') {
      return;
    }
    $focus = ImageFocus::position($media);
    $position = $focus ? $focus['x'] . ',' . $focus['y'] : $this->imageStyleHelper->getDefaultPosition();
    $form['focal_points'] = [
      '#type' => 'details',
      '#title' => $this->t('Focal point'),
      '#description' => $this->t('Click the most important part of the photo, such as a face. It stays in view wherever the photo is cropped on this site.'),
      '#open' => TRUE,
      '#weight' => $form['focal_points']['#weight'] ?? 50,
      '#tree' => TRUE,
      'image' => [
        '#position' => $position,
        '#description' => $focus ? $this->t('Current position: @pos', ['@pos' => $position]) : $this->t('No focal point set yet.'),
      ] + $form['focal_points'][reset($styles)],
    ];
    // Acquia DAM's submit handler now has no style to save.
    $form_state->set('image_styles_map', []);
    $form_state->set('meck_dam_focal_point', $position);
    $handler = [self::class, 'submit'];
    if (!in_array($handler, $form['actions']['submit']['#submit'] ?? [], TRUE)) {
      $form['actions']['submit']['#submit'][] = $handler;
    }
  }

  /**
   * Saves the focal point after the media item is saved.
   */
  public static function submit(array &$form, FormStateInterface $form_state): void {
    $value = trim((string) $form_state->getValue(['focal_points', 'image', 'focal_point']));
    $media = $form_state->getFormObject()->getEntity();
    if ($value === '' || $value === $form_state->get('meck_dam_focal_point') || !$media instanceof MediaInterface) {
      return;
    }
    [$x, $y] = array_map('intval', explode(',', $value, 2)) + [50, 50];
    self::save($media, $x, $y);
  }

  /**
   * Saves one focal point for an Acquia DAM image, in percent.
   *
   * Points saved earlier for single image styles are removed, because they
   * would win over this one.
   */
  public static function save(MediaInterface $media, int $x, int $y): bool {
    /** @var \Drupal\acquia_dam\ImageStyleHelper $helper */
    $helper = \Drupal::service('acquia_dam.image_style_support');
    $type = (string) \Drupal::config('focal_point.settings')->get('crop_type');
    $uri = ImageFocus::damUri($media);
    $size = $helper->getImageDimensions($media);
    if ($type === '' || $uri === '' || $size === NULL) {
      return FALSE;
    }
    $storage = \Drupal::entityTypeManager()->getStorage('crop');
    $crop = NULL;
    foreach ($storage->loadByProperties(['type' => $type, 'entity_type' => 'media', 'entity_id' => $media->id()]) as $saved) {
      if ($crop === NULL && $saved->get('uri')->value === $uri) {
        $crop = $saved;
      }
      else {
        $saved->delete();
      }
    }
    $crop ??= $storage->create([
      'type' => $type,
      'uri' => $uri,
      'entity_type' => 'media',
      'entity_id' => $media->id(),
    ]);
    $helper->applyAbsoluteToCrop($helper->relativeToAbsoluteEmbed($x, $y, $size[0], $size[1]), $crop);
    Cache::invalidateTags($media->getCacheTagsToInvalidate());
    return TRUE;
  }

}
