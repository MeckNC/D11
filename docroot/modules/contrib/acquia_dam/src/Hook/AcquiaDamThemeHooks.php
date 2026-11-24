<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Hook;

use Drupal\acquia_dam\EmbedCodeFactory;
use Drupal\acquia_dam\Entity\ImageAltTextField;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\acquia_dam\StreamWrapper\AcquiaDamStreamWrapper;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;

/**
 * Theme and preprocess hook implementations for the Acquia DAM module.
 */
class AcquiaDamThemeHooks {

  /**
   * Constructs an AcquiaDamThemeHooks object.
   *
   * @param \Drupal\Core\StreamWrapper\StreamWrapperManagerInterface $streamWrapperManager
   *   The stream wrapper manager.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   */
  public function __construct(
    private readonly StreamWrapperManagerInterface $streamWrapperManager,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(array $existing, string $type, string $theme, string $path): array {
    return [
      'acquia_dam_embed_select_form' => [
        'render element' => 'form',
      ],
      'acquia_dam_iframe_responsive' => [
        'variables' => [
          'src' => NULL,
        ],
      ],
      'acquia_dam_video_stream' => [
        'variables' => [
          'attributes' => NULL,
          'source_attributes' => NULL,
        ],
      ],
      'availability_publishing_status_comparison' => [
        'variables' => [
          'sync_message' => NULL,
          'sync_status' => NULL,
          'dam_status' => NULL,
          'drupal_status' => NULL,
        ],
        'template' => 'availability-publishing-status-comparison',
      ],
    ];
  }

  /**
   * Implements hook_preprocess_HOOK().
   */
  #[Hook('preprocess_media')]
  public function preprocessMedia(array &$variables): void {
    if ($variables['view_mode'] === 'media_library') {
      $variables['attributes']['class'][] = 'contextual-region';
    }
    $media = $variables['media'];
    // Acquia DAM stores image alt text in a dedicated field.
    // For asset images previously served via embed and now served locally,
    // we need to dynamically assign the alt text value.
    if ($media->hasField(ImageAltTextField::IMAGE_ALT_TEXT_FIELD_NAME)) {
      $alt_field = $media->get(ImageAltTextField::IMAGE_ALT_TEXT_FIELD_NAME)->first();
      if (isset($variables['content'][ManagedImageField::MANAGED_IMAGE_FIELD_NAME][0]['#item'])) {
        $variables['content'][ManagedImageField::MANAGED_IMAGE_FIELD_NAME][0]['#item']->alt = $alt_field ? $alt_field->getValue() : '';
      }
    }
    // We change how to render only if 'data-embed-code-id' attribute is set.
    // Otherwise, we let the view mode configuration handle rendering.
    if (isset($variables['attributes']['data-embed-code-id'])) {
      assert($media instanceof MediaInterface);
      $media_type = MediaType::load($media->bundle());
      assert($media_type instanceof MediaTypeInterface);
      $source = $media_type->getSource();

      // If the source is not an Asset, we do not need to render it.
      if (!($source instanceof Asset)) {
        return;
      }

      // If the embed code is missing, we do not need to render it.
      $embeds = $source->getMetadata($media, 'embeds');
      if (empty($embeds)) {
        return;
      }

      // Check if the download and sync is enabled.
      $download_assets = $media_type->get('source_configuration')['download_assets'] ?? FALSE;

      // If the embed code is available, render media using embed code factory.
      if (!$download_assets) {
        // Read thumbnail_width and image_loading from the EmbedCodeFormatter
        // settings on the view display, so CKEditor-embedded media respects
        // the same configuration as field-referenced media.
        $thumbnail_width = 150;
        $image_loading = 'lazy';
        $view_mode = $variables['view_mode'] ?? 'default';
        $view_display = $this->entityTypeManager
          ->getStorage('entity_view_display')
          ->load("media.{$media->bundle()}.{$view_mode}");
        if ($view_display) {
          $component = $view_display->getComponent(MediaSourceField::SOURCE_FIELD_NAME);
          if ($component && isset($component['settings'])) {
            if (isset($component['settings']['thumbnail_width'])) {
              $thumbnail_width = $component['settings']['thumbnail_width'];
            }
            if (isset($component['settings']['image_loading'])) {
              $image_loading = EmbedCodeFactory::extractImageLoadingAttribute(
                $component['settings']['image_loading']
              ) ?? $image_loading;
            }
          }
        }

        $variables['content'][MediaSourceField::SOURCE_FIELD_NAME][0] =
          EmbedCodeFactory::renderAsset(
            $variables['attributes']['data-embed-code-id'],
            $media,
            $thumbnail_width,
            EmbedCodeFactory::normalizeImageLoadingSetting($image_loading),
          );
        unset($variables['attributes']['data-embed-code-id']);
      }
      // If download & sync option is selected for media type,
      // then use the default rendering system.
      else {
        $source = $media_type->get('source');
        // For image media types, set the image style from core. If `original`
        // or `remotely_referenced_thumbnail_image` is selected (used for
        // embedded media), it will default to `original` since these styles do
        // not have corresponding image styles in core.
        if ($source === 'acquia_dam_asset:image') {
          $embed_code_id = $variables['attributes']['data-embed-code-id'];
          if (!in_array($embed_code_id, ['original', 'remotely_referenced_thumbnail_image'], TRUE)) {
            $variables['content'][$media_type->getSource()->getLocalFileAssetField()][0]['#image_style'] = $variables['attributes']['data-embed-code-id'];
          }
        }
        unset($variables['attributes']['data-embed-code-id']);
      }
    }
  }

  /**
   * Implements hook_theme_suggestions_HOOK().
   *
   * Each theme in Drupal core provides a template for the view provided by
   * Media Library based on its identifier. We need to provide that theme hook
   * suggestion for our own view so that it is templated correctly.
   */
  #[Hook('theme_suggestions_views_view_unformatted')]
  public function themeSuggestionsViewsViewUnformatted(array $variables): array {
    $suggestions = [];
    if ($variables['view']->id() === 'acquia_dam_asset_library') {
      $suggestions[] = 'views_view_unformatted__media_library';
    }
    return $suggestions;
  }

  /**
   * Implements hook_theme_suggestions_HOOK().
   */
  #[Hook('theme_suggestions_views_view')]
  public function themeSuggestionsViewsView(array $variables): array {
    $suggestions = [];
    if ($variables['view']->id() === 'acquia_dam_asset_library') {
      $suggestions[] = 'views_view__media_library';
    }
    return $suggestions;
  }

  /**
   * Implements hook_preprocess_views_view_fields().
   *
   * This will take care of necessary classes which is added by the media_library
   * to its view is extended to `acquia_dam_assest_library` as well.
   */
  #[Hook('preprocess_views_view_fields')]
  public function preprocessViewsViewFields(array &$variables): void {
    // Add classes to media rendered entity field so it can be targeted for
    // JavaScript mouseover and click events.
    if ($variables['view']->id() === 'acquia_dam_asset_library' && isset($variables['fields']['rendered_entity'])) {
      if (isset($variables['fields']['rendered_entity']->wrapper_attributes)) {
        $variables['fields']['rendered_entity']->wrapper_attributes->addClass('js-click-to-select-trigger');
        // @see function claro_preprocess_views_view_fields__media_library(array &$variables).
        $variables['fields']['rendered_entity']->wrapper_attributes->addClass('media-library-item__click-to-select-trigger');
      }
    }
  }

  /**
   * Implements hook_preprocess_media_library_wrapper().
   */
  #[Hook('preprocess_media_library_wrapper')]
  public function preprocessMediaLibraryWrapper(array &$variables): void {
    $variables['attributes']['class'][] = 'acquia-dam-media-library';
  }

  /**
   * Implements hook_preprocess_links__media_library_menu().
   *
   * This targets the menu of available media types in the media library's modal
   * dialog.
   *
   * @todo Do this in the relevant template once
   *   https://www.drupal.org/project/drupal/issues/3088856 is resolved.
   */
  #[Hook('preprocess_links__media_library_menu')]
  public function preprocessLinksMediaLibraryMenu(array &$variables): void {
    foreach ($variables['links'] as &$link) {
      // Add a class to the Media Library menu items.
      $link['attributes']->addClass('media-library-menu__item');

      // This conditional exists because the media-library-menu__link class is
      // currently added by Classy, but Claro will eventually not use Classy as
      // a base theme.
      // @todo remove conditional, keep class addition in
      //   https://drupal.org/node/3110137
      // @see classy_preprocess_links__media_library_menu()
      if (!isset($link['link']['#options']['attributes']['class']) || !in_array('media-library-menu__link', $link['link']['#options']['attributes']['class'])) {
        $link['link']['#options']['attributes']['class'][] = 'media-library-menu__link';
      }
    }
  }

  /**
   * Implements hook_preprocess_responsive_image().
   */
  #[Hook('preprocess_responsive_image')]
  public function preprocessResponsiveImage(array &$variables): void {
    $wrapper = $this->streamWrapperManager->getViaUri($variables['uri']);
    if ($wrapper instanceof AcquiaDamStreamWrapper) {
      // The `acquia-dam://` URI does not append an extension, since the format
      // may be optimized on the CDN (`web` format.) We need to remove the
      // default `type` attribute when uses `application/octet-stream` when an
      // extension is not part of the URI.
      foreach ($variables['sources'] as $source) {
        /** @var \Drupal\Core\Template\Attribute $source */
        $source->removeAttribute('type');
      }
    }
  }

  /**
   * Implements hook_gin_ignore_sticky_form_actions().
   *
   *  Prevents Gin's sticky action buttons from being applied to Acquia DAM
   *  forms loaded via AJAX inside dialogs. When the Navigation module is
   *  active, Gin force-enables sticky action buttons for all forms with
   *  actions. The Acquia DAM embed form uses dialogType: 'ajax' (sending
   *  _wrapper_format=drupal_ajax), which bypasses Gin's isModalOrOffcanvas()
   *  guard (it only checks for drupal_modal and drupal_dialog). This causes
   *  Gin's more_actions.js to process the DAM form's submit button and
   *  overwrite the parent content form's sticky button attributes, breaking
   *  form submissions.
   */
  #[Hook('gin_ignore_sticky_form_actions')]
  public function ginIgnoreStickyFormActions(): array {
    return [
      'acquia_dam_embed_select_form',
      'editor_media_revision_dialog',
      'field_media_revision_dialog',
    ];
  }


}
