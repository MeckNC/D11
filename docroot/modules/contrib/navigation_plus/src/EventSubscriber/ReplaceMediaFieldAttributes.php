<?php

declare(strict_types=1);

namespace Drupal\navigation_plus\EventSubscriber;

use Drupal\Component\Utility\Bytes;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\navigation_plus\Event\EditableFieldAttributes;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds the required attributes needed to make media replaceable.
 */
class ReplaceMediaFieldAttributes implements EventSubscriberInterface {

  /**
   * Default upload timeout in milliseconds.
   *
   * Used for the per-media `data-timeout` attribute that the client-side
   * uploader applies to its XHR request. Media uploads can be large (videos,
   * high-resolution images), so this allows several minutes before the request
   * is aborted. Formerly sourced from dropzonejs.settings:upload_timeout_ms.
   */
  const DEFAULT_UPLOAD_TIMEOUT_MS = 300000;

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public function onEditableFieldAttributes(EditableFieldAttributes $event) {
    $variables = $event->getVariables();
    $element = &$variables['element'];
    /** @var \Drupal\Core\Entity\ContentEntityInterface $entity */
    $entity = $element['#object'];
    $field_definition = $entity->getFieldDefinition($element['#field_name']);
    $field_storage = $field_definition->getFieldStorageDefinition();
    if ($field_storage->getType() === 'entity_reference' && $field_storage->getSetting('target_type') === 'media') {
      $medias = $entity->get($element['#field_name'])->referencedEntities();
      foreach ($medias as $delta => $media) {
        // Add attributes to media references so user can drop files right on
        // them to replace it.
        $media_type = $this->entityTypeManager->getStorage('media_type')->load($media->bundle());
        $settings = $media->getSource()->getSourceFieldDefinition($media_type)->getSettings();
        $variables['items'][$delta]['content']['edit_mode_wrapper']['#attributes']['data-media-reference'] = $element['#field_name'];
        $variables['items'][$delta]['content']['edit_mode_wrapper']['#attributes']['data-media-bundle'] = $entity->get($element['#field_name'])->entity->bundle();
        $variables['items'][$delta]['content']['edit_mode_wrapper']['#attributes']['data-timeout'] = self::DEFAULT_UPLOAD_TIMEOUT_MS;
        if (!empty($settings['max_filesize'])) {
          $max_size = round(Bytes::toNumber($settings['max_filesize']) / pow(Bytes::KILOBYTE, 2), 2);
          $variables['items'][$delta]['content']['edit_mode_wrapper']['#attributes']['data-max-file-size'] = $max_size;
        }
        if (!empty($settings['file_extensions'])) {
          $variables['items'][$delta]['content']['edit_mode_wrapper']['#attributes']['data-accepted-files'] = '.' . implode(',.', explode(' ', $settings['file_extensions']));
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      EditableFieldAttributes::class => ['onEditableFieldAttributes', 200],
    ];
  }

}
