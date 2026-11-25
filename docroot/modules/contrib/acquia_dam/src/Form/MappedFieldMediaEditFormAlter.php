<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Form;

use Drupal\acquia_dam\Entity\ManagedFileField;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Alters the media edit form to lock metadata-mapped fields.
 *
 * Fields mapped from DAM metadata via the media type's "Map Fields" UI are
 * owned by the DAM. They are only ever updated by the metadata sync paths
 * (manual "Sync metadata" action, drush commands, cron, webhooks), which write
 * to the media entity directly and never go through an edit form. The edit
 * form therefore renders mapped fields disabled so editors cannot change them
 * locally.
 *
 * @see \Drupal\acquia_dam\MetadataRefreshTrait::forceMappedFieldRefresh()
 */
final class MappedFieldMediaEditFormAlter implements ContainerInjectionInterface {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = new self();
    $instance->setStringTranslation($container->get('string_translation'));
    return $instance;
  }

  /**
   * Alters the media edit form to disable metadata-mapped field widgets.
   *
   * Only applies to media of an Acquia DAM asset type. Every widget rendered
   * in the form whose field is a target in the media type's field map gets
   * disabled; a form-level notice explains that DAM is the source. Synthetic
   * mapping targets (e.g. the downloaded file's description) are not real
   * entity fields and are skipped.
   *
   * @param array $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public function formAlter(array &$form, FormStateInterface $form_state): void {
    $media = $form_state->getFormObject()->getEntity();
    if (!$media instanceof MediaInterface) {
      return;
    }

    $source = $media->getSource();
    if (!$source instanceof Asset) {
      return;
    }

    $bundle = $media->bundle->entity;
    if (!$bundle instanceof MediaTypeInterface) {
      return;
    }

    $fields_to_lock = [];
    foreach ($bundle->getFieldMap() as $entity_field_name) {
      // Synthetic targets are not real field names and are never rendered.
      if ($entity_field_name !== ManagedFileField::DESCRIPTION_MAP_KEY) {
        $fields_to_lock[] = $entity_field_name;
      }
    }

    // In download-and-sync mode the locally stored asset image/file is owned
    // by the DAM download process, so it is exposed read-only like a mapped
    // field.
    if (!empty($source->getConfiguration()['download_assets'])) {
      if ($media->hasField(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)) {
        $fields_to_lock[] = ManagedImageField::MANAGED_IMAGE_FIELD_NAME;
      }
      if ($media->hasField(ManagedFileField::MANAGED_FILE_FIELD_NAME)) {
        $fields_to_lock[] = ManagedFileField::MANAGED_FILE_FIELD_NAME;
      }
    }

    $locked_fields = [];
    foreach (array_unique($fields_to_lock) as $field_name) {
      if (!isset($form[$field_name])) {
        continue;
      }

      $element = &$form[$field_name];
      if (isset($element['widget'])) {
        $element = &$element['widget'];
      }

      // The parent's #disabled is inherited by its sub-elements, so a single
      // flag covers widgets with nested value elements (textfields, dates,
      // references, text_format, ...).
      $element['#disabled'] = TRUE;
      $locked_fields[] = $field_name;
    }

    // A single form-level notice explains why some fields are read-only. A
    // per-widget help text would repeat the same message; this keeps the form
    // clean and the copy in one translatable place.
    if (!empty($locked_fields)) {
      $has_managed_asset = in_array(ManagedImageField::MANAGED_IMAGE_FIELD_NAME, $locked_fields, TRUE)
        || in_array(ManagedFileField::MANAGED_FILE_FIELD_NAME, $locked_fields, TRUE);

      if ($has_managed_asset) {
        $message = $this->t('Some fields and the downloaded asset file are managed by Acquia DAM and cannot be edited here. Edit the asset in Acquia DAM and run "Sync metadata" to update its metadata and download the latest version.');
      }
      else {
        $message = $this->t('Some fields are managed by Acquia DAM and cannot be edited here. Edit the asset in Acquia DAM and run "Sync metadata" to update its metadata.');
      }

      $form['acquia_dam_managed_fields_notice'] = [
        '#type' => 'container',
        '#attributes' => [
          'class' => ['acquia-dam-managed-fields-note'],
          'role' => 'note',
        ],
        '#weight' => -100,
        'message' => [
          '#markup' => $message,
        ],
      ];
    }
  }

}
