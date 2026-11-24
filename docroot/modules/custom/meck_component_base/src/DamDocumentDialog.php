<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\OpenModalDialogCommand;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\file\FileInterface;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\MediaInterface;
use Drupal\media_library\MediaLibraryState;
use Drupal\media_library\MediaLibraryUiBuilder;

/**
 * A single document list for the Meck components' DAM-only pickers.
 */
final class DamDocumentDialog {

  /**
   * Opens the combined DAM list or the original library on a no-DAM site.
   */
  public static function open(MediaLibraryState $state, bool $dam_only, string $picker): AjaxResponse {
    $builder = \Drupal::service('media_library.ui_builder');
    $response = new AjaxResponse();
    if (!$builder->checkAccess(\Drupal::currentUser(), $state)->isAllowed()) {
      return $response;
    }
    $options = MediaLibraryUiBuilder::dialogOptions();
    if ($dam_only) {
      $options['title'] = new TranslatableMarkup('Select a document');
    }
    $ui = $dam_only ? self::build($state, $picker) : $builder->buildUi($state);
    return $response->addCommand(new OpenModalDialogCommand($options['title'], $ui, $options));
  }

  /**
   * Builds the list from selectable media across every offered DAM type.
   */
  private static function build(MediaLibraryState $state, string $picker): array {
    $account = \Drupal::currentUser();
    $storage = \Drupal::entityTypeManager()->getStorage('media');
    $ids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('bundle', $state->getAllowedTypeIds(), 'IN')
      ->execute();
    $repository = \Drupal::service('entity.repository');
    $documents = [];
    foreach ($storage->loadMultiple($ids) as $media) {
      $media = $repository->getTranslationFromContext($media);
      if ($media->access('view', $account) && ($type = self::fileType($media))) {
        $name = (string) $media->label();
        // Offer wrapping points in long filenames without changing the label.
        preg_match_all('/\S{1,16}|\s+/u', $name, $segments);
        $documents[] = [
          'id' => $media->id(),
          'name' => $name,
          'segments' => $segments[0],
          'type' => $type,
          'thumbnail' => self::thumbnail($media),
        ];
      }
    }
    usort($documents, static fn (array $a, array $b): int =>
      strnatcasecmp($a['name'], $b['name']) ?: ($a['id'] <=> $b['id']));

    return [
      '#theme' => 'meck_dam_document_dialog',
      '#documents' => $documents,
      '#picker' => $picker,
      '#widget' => $state->getOpenerParameters()['widget'],
      '#attached' => ['library' => ['meck_component_base/dam_document_dialog', 'media_library/view']],
    ];
  }

  /**
   * Renders the DAM preview Drupal already stores on the media entity.
   */
  private static function thumbnail(MediaInterface $media): array {
    $file = $media->get('thumbnail')->entity;
    $uri = $file instanceof FileInterface ? $file->getFileUri() : NULL;
    // Core media uses the source's default icon when it has no thumbnail.
    if ($uri === NULL || !is_file($uri)) {
      $icon = $media->getSource()->getPluginDefinition()['default_thumbnail_filename'] ?? NULL;
      $uri = $icon ? \Drupal::config('media.settings')->get('icon_base_uri') . '/' . $icon : NULL;
    }
    if ($uri === NULL || !is_file($uri)) {
      return [];
    }

    // The tile button already exposes the full document name.
    $style = ImageStyle::load('media_library');
    $build = [
      '#theme' => $style && $style->supportsUri($uri) ? 'image_style' : 'image',
      '#style_name' => 'media_library',
      '#uri' => $uri,
      '#alt' => '',
    ];
    \Drupal::service('renderer')->addCacheableDependency($build, $media);
    return $build;
  }

  /**
   * Uses a local file or the DAM filename to identify PDF and Word assets.
   */
  private static function fileType(MediaInterface $media): ?string {
    $source = $media->getSource();
    $source_field = $source->getConfiguration()['source_field'] ?? '';
    $file = $source_field && $media->hasField($source_field)
      ? $media->get($source_field)->entity : NULL;
    if ($file instanceof FileInterface) {
      return self::typeFromName($file->getFilename());
    }

    $type = self::typeFromName((string) $media->label());
    if ($type !== NULL) {
      return $type;
    }
    try {
      $filename = $source->getMetadata($media, 'filename');
      return is_string($filename) ? self::typeFromName($filename) : NULL;
    }
    catch (\Exception) {
      return NULL;
    }
  }

  /**
   * Returns the filter value for a supported document filename.
   */
  private static function typeFromName(string $filename): ?string {
    return match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
      'pdf' => 'pdf',
      'doc', 'docx', 'docm', 'dot', 'dotx', 'dotm', 'odt', 'rtf' => 'word',
      default => NULL,
    };
  }

}
