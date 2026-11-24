<?php

declare(strict_types=1);

namespace Drupal\rammer_jammer_panorammer\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\file\FileInterface;

/**
 * Settings and rendering shared by the Rammer Jammer Panorammer formatters.
 *
 * Classes using this trait must provide $this->entityTypeManager
 * (EntityTypeManagerInterface), $this->fileUrlGenerator
 * (FileUrlGeneratorInterface) and getSetting(). Classes that are not field
 * formatters (the block) must override panorammerTypeSelector().
 */
trait PanorammerFormatterTrait {

  /**
   * Default settings shared by both formatters.
   */
  protected static function panorammerDefaultSettings(): array {
    return [
      'image_style' => '',
      'preview_image_style' => '',
      'type' => 'equirectangular',
      'haov' => 360,
      'vaov' => 180,
      'v_offset' => 0,
      'yaw' => 0,
      'pitch' => 0,
      'hfov' => 100,
      'auto_rotate' => 0,
      'auto_load' => TRUE,
      'show_controls' => TRUE,
      'aspect_ratio' => '16 / 9',
      'use_title_as_description' => TRUE,
    ];
  }

  /**
   * Builds the shared settings form elements.
   */
  protected function panorammerSettingsForm(array $element): array {
    $styles = $this->imageStyleOptions();
    $type_selector = $this->panorammerTypeSelector();

    $element['image_style'] = [
      '#type' => 'select',
      '#title' => $this->t('Panorama image style'),
      '#options' => $styles,
      '#empty_option' => $this->t('None (original image)'),
      '#default_value' => $this->getSetting('image_style'),
      '#description' => $this->t('Large originals may exceed the WebGL texture size of phones. A style that scales to 4096 pixels wide (for example "Panorama 360 (4096 wide)") is recommended.'),
    ];
    $element['preview_image_style'] = [
      '#type' => 'select',
      '#title' => $this->t('Preview / fallback image style'),
      '#options' => $styles,
      '#empty_option' => $this->t('Same as panorama'),
      '#default_value' => $this->getSetting('preview_image_style'),
      '#description' => $this->t('Shown while loading, before "Load" is pressed, and when JavaScript or WebGL is unavailable.'),
    ];
    $element['type'] = [
      '#type' => 'select',
      '#title' => $this->t('Panorama type'),
      '#options' => [
        'equirectangular' => $this->t('Full 360° × 180° (equirectangular)'),
        'partial' => $this->t('Partial panorama'),
      ],
      '#default_value' => $this->getSetting('type'),
    ];
    $partial_states = ['visible' => [$type_selector => ['value' => 'partial']]];
    $element['haov'] = $this->numberElement($this->t('Horizontal angle of view (°)'), 'haov', 1, 360) + ['#states' => $partial_states];
    $element['vaov'] = $this->numberElement($this->t('Vertical angle of view (°)'), 'vaov', 1, 180) + ['#states' => $partial_states];
    $element['v_offset'] = $this->numberElement($this->t('Vertical offset (°)'), 'v_offset', -90, 90) + ['#states' => $partial_states];
    $element['yaw'] = $this->numberElement($this->t('Initial yaw (°)'), 'yaw', -180, 180);
    $element['pitch'] = $this->numberElement($this->t('Initial pitch (°)'), 'pitch', -90, 90);
    $element['hfov'] = $this->numberElement($this->t('Initial field of view (°)'), 'hfov', 30, 120);
    $element['auto_rotate'] = $this->numberElement($this->t('Auto-rotation speed (° per second)'), 'auto_rotate', -30, 30) + [
      '#description' => $this->t('0 disables auto-rotation. A pause/play button is always shown when enabled, and rotation never starts for visitors who prefer reduced motion.'),
    ];
    $element['auto_load'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Load the interactive viewer automatically'),
      '#description' => $this->t('If unchecked, visitors press a "Load interactive 360° view" button first (saves bandwidth).'),
      '#default_value' => $this->getSetting('auto_load'),
    ];
    $element['show_controls'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show on-screen control buttons'),
      '#default_value' => $this->getSetting('show_controls'),
    ];
    $element['aspect_ratio'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Aspect ratio'),
      '#default_value' => $this->getSetting('aspect_ratio'),
      '#description' => $this->t('CSS aspect ratio such as "16 / 9" or "2 / 1".'),
      '#pattern' => '[0-9]+(\.[0-9]+)?\s*/\s*[0-9]+(\.[0-9]+)?',
      '#size' => 10,
      '#required' => TRUE,
    ];
    $element['use_title_as_description'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the image "Title" text as a visible description'),
      '#description' => $this->t('Enable the Title field on the image field to let editors write a longer description of the panorama.'),
      '#default_value' => $this->getSetting('use_title_as_description'),
    ];
    return $element;
  }

  /**
   * Returns the #states selector of the "Panorama type" select.
   *
   * Field formatters use the Field UI name; the block overrides this.
   */
  protected function panorammerTypeSelector(): string {
    return ':input[name="fields[' . $this->fieldDefinition->getName() . '][settings_edit_form][settings][type]"]';
  }

  /**
   * Builds a number form element for a setting.
   */
  protected function numberElement(TranslatableMarkup $title, string $key, int $min, int $max): array {
    return [
      '#type' => 'number',
      '#title' => $title,
      '#default_value' => $this->getSetting($key),
      '#min' => $min,
      '#max' => $max,
      '#step' => 'any',
    ];
  }

  /**
   * Builds the shared settings summary.
   */
  protected function panorammerSettingsSummary(): array {
    $summary = [];
    $styles = $this->imageStyleOptions();
    $style = $this->getSetting('image_style');
    $summary[] = $style && isset($styles[$style])
      ? $this->t('Image style: @style', ['@style' => $styles[$style]])
      : $this->t('Original image');
    $summary[] = $this->getSetting('type') === 'partial'
      ? $this->t('Partial panorama (@h° × @v°)', ['@h' => $this->getSetting('haov'), '@v' => $this->getSetting('vaov')])
      : $this->t('Full 360° panorama');
    $summary[] = $this->t('Aspect ratio: @r', ['@r' => $this->getSetting('aspect_ratio')]);
    if ((float) $this->getSetting('auto_rotate') !== 0.0) {
      $summary[] = $this->t('Auto-rotate: @s°/s (with pause button)', ['@s' => $this->getSetting('auto_rotate')]);
    }
    if (!$this->getSetting('auto_load')) {
      $summary[] = $this->t('Load on request');
    }
    return $summary;
  }

  /**
   * Builds the panorammer component render array for one image file.
   *
   * @param \Drupal\file\FileInterface $file
   *   The image file.
   * @param string $alt
   *   Alternative text (required by the component).
   * @param string $title
   *   The image title text, used as the description when enabled.
   * @param array $extra_props
   *   Extra component props (for example a caption).
   */
  protected function buildPanorammerElement(FileInterface $file, string $alt, string $title = '', array $extra_props = []): array {
    $style = $this->loadStyle($this->getSetting('image_style'));
    $preview_style = $this->loadStyle($this->getSetting('preview_image_style'));
    $uri = $file->getFileUri();
    $src = $this->buildUrl($uri, $style);

    $aspect_ratio = (string) $this->getSetting('aspect_ratio');
    if (!preg_match('/^[0-9]+(\.[0-9]+)?\s*\/\s*[0-9]+(\.[0-9]+)?$/', $aspect_ratio)) {
      $aspect_ratio = '16 / 9';
    }
    $alt = trim($alt);
    if ($alt === '') {
      $alt = (string) $this->t('Panoramic image');
    }

    $props = [
      'src' => $src,
      'preview' => $preview_style ? $this->buildUrl($uri, $preview_style) : $src,
      'alt' => $alt,
      'type' => $this->getSetting('type') === 'partial' ? 'partial' : 'equirectangular',
      'haov' => (float) $this->getSetting('haov'),
      'vaov' => (float) $this->getSetting('vaov'),
      'v_offset' => (float) $this->getSetting('v_offset'),
      'yaw' => (float) $this->getSetting('yaw'),
      'pitch' => (float) $this->getSetting('pitch'),
      'hfov' => (float) $this->getSetting('hfov'),
      'auto_rotate' => (float) $this->getSetting('auto_rotate'),
      'auto_load' => (bool) $this->getSetting('auto_load'),
      'show_controls' => (bool) $this->getSetting('show_controls'),
      'aspect_ratio' => $aspect_ratio,
    ];
    $title = trim($title);
    if ($title !== '' && $this->getSetting('use_title_as_description')) {
      $props['description'] = $title;
    }
    $props = array_filter($extra_props, static fn ($v) => $v !== NULL && $v !== '') + $props;

    $element = [
      '#type' => 'component',
      '#component' => 'rammer_jammer_panorammer:panorammer',
      '#props' => $props,
    ];
    $cacheability = CacheableMetadata::createFromObject($file);
    foreach ([$style, $preview_style] as $s) {
      if ($s) {
        $cacheability->addCacheableDependency($s);
      }
    }
    $cacheability->applyTo($element);
    return $element;
  }

  /**
   * Builds the viewer for a remote panorama URL.
   *
   * Used for Acquia DAM embed-mode images. The URL is already the sized JPEG.
   */
  protected function buildPanorammerUrl(string $src, string $alt, string $title = '', array $extra_props = []): array {
    $aspect_ratio = (string) $this->getSetting('aspect_ratio');
    if (!preg_match('/^[0-9]+(\.[0-9]+)?\s*\/\s*[0-9]+(\.[0-9]+)?$/', $aspect_ratio)) {
      $aspect_ratio = '16 / 9';
    }
    $alt = trim($alt);
    if ($alt === '') {
      $alt = (string) $this->t('Panoramic image');
    }
    $props = [
      'src' => $src,
      'preview' => $src,
      'alt' => $alt,
      'type' => $this->getSetting('type') === 'partial' ? 'partial' : 'equirectangular',
      'haov' => (float) $this->getSetting('haov'),
      'vaov' => (float) $this->getSetting('vaov'),
      'v_offset' => (float) $this->getSetting('v_offset'),
      'yaw' => (float) $this->getSetting('yaw'),
      'pitch' => (float) $this->getSetting('pitch'),
      'hfov' => (float) $this->getSetting('hfov'),
      'auto_rotate' => (float) $this->getSetting('auto_rotate'),
      'auto_load' => (bool) $this->getSetting('auto_load'),
      'show_controls' => (bool) $this->getSetting('show_controls'),
      'aspect_ratio' => $aspect_ratio,
    ];
    $title = trim($title);
    if ($title !== '' && $this->getSetting('use_title_as_description')) {
      $props['description'] = $title;
    }
    $props = array_filter($extra_props, static fn ($v) => $v !== NULL && $v !== '') + $props;
    return [
      '#type' => 'component',
      '#component' => 'rammer_jammer_panorammer:panorammer',
      '#props' => $props,
    ];
  }

  /**
   * Loads an image style by id, if set.
   */
  protected function loadStyle(?string $id): ?object {
    return $id ? $this->entityTypeManager->getStorage('image_style')->load($id) : NULL;
  }

  /**
   * Image style select options (machine name => label).
   *
   * Built directly from storage so it works on Drupal 10 and 11 without the
   * image_style_options() function that is deprecated in Drupal 11.4.
   */
  protected function imageStyleOptions(): array {
    $options = [];
    foreach ($this->entityTypeManager->getStorage('image_style')->loadMultiple() as $id => $style) {
      $options[$id] = $style->label();
    }
    asort($options, SORT_NATURAL | SORT_FLAG_CASE);
    return $options;
  }

  /**
   * Builds a root-relative URL for a file URI, optionally via an image style.
   */
  protected function buildUrl(string $uri, ?object $style): string {
    if ($style) {
      /** @var \Drupal\image\ImageStyleInterface $style */
      return $this->fileUrlGenerator->transformRelative($style->buildUrl($uri));
    }
    return $this->fileUrlGenerator->generateString($uri);
  }

  /**
   * Adds image style config dependencies.
   */
  protected function addPanorammerDependencies(array $dependencies): array {
    foreach (['image_style', 'preview_image_style'] as $key) {
      if ($style = $this->loadStyle($this->getSetting($key))) {
        $dependencies[$style->getConfigDependencyKey()][] = $style->getConfigDependencyName();
      }
    }
    return $dependencies;
  }

}
