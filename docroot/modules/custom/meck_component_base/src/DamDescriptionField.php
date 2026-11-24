<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\MediaTypeInterface;

/**
 * DAM round 2 (1.5.8): the DAM description on "Acquia DAM: Image".
 *
 * Mike's decision B (BATCH-QUEUE line 55, Nov. 19, 2026): the
 * acquia_dam_image_asset media type ("Acquia DAM: Image") gets the same
 * Description field as acquia_dam_image ("Acquia DAM Image"), mapped from the
 * DAM "description" metadata, so its images get alt text from it under the
 * description-only rule (AltText::mediaAlt()).
 *
 * Copied from the site's own acquia_dam_image config: field
 * field_acquiadam_asset_descrip (string_long, label "Description"), field map
 * description => field_acquiadam_asset_descrip, a 5-row textarea in the
 * default edit form and hidden in the Media Library add form.
 *
 * Config only: no media item is written, so saved values do not change.
 * Acquia DAM fills the field when it creates a media item or syncs an asset.
 * A site without the acquia_dam_image_asset type is left alone.
 */
final class DamDescriptionField {

  /**
   * The media type that gets the field.
   */
  const BUNDLE = 'acquia_dam_image_asset';

  /**
   * The DAM metadata attribute mapped into the field.
   */
  const ATTRIBUTE = 'description';

  /**
   * Adds the field, the mapping and the form widget where missing.
   *
   * @return string
   *   What was done, for drush updb.
   */
  public static function apply(): string {
    $etm = \Drupal::entityTypeManager();
    if (!$etm->hasDefinition('media_type')) {
      return 'No media types on this site: nothing changed.';
    }
    $type = $etm->getStorage('media_type')->load(self::BUNDLE);
    if (!$type instanceof MediaTypeInterface) {
      return 'No ' . self::BUNDLE . ' media type on this site: nothing changed.';
    }
    $name = AltText::DESCRIPTION_FIELD;
    $done = [];
    if (!FieldStorageConfig::loadByName('media', $name)) {
      // Same as the site's field.storage.media.field_acquiadam_asset_descrip.
      FieldStorageConfig::create([
        'field_name' => $name,
        'entity_type' => 'media',
        'type' => 'string_long',
        'settings' => ['case_sensitive' => FALSE],
        'cardinality' => 1,
        'translatable' => TRUE,
      ])->save();
      $done[] = 'field storage';
    }
    if (!FieldConfig::loadByName('media', self::BUNDLE, $name)) {
      FieldConfig::create([
        'field_name' => $name,
        'entity_type' => 'media',
        'bundle' => self::BUNDLE,
        'label' => 'Description',
        'description' => 'The asset description from Acquia DAM.',
        'required' => FALSE,
        'translatable' => TRUE,
      ])->save();
      $done[] = 'field';
    }
    $map = $type->getFieldMap();
    $mapped = (string) ($map[self::ATTRIBUTE] ?? '');
    if ($mapped === '' || $mapped === '_none') {
      $map[self::ATTRIBUTE] = $name;
      $type->setFieldMap($map)->save();
      $done[] = 'field map';
    }
    elseif ($mapped !== $name) {
      // Someone mapped the DAM description elsewhere: keep their choice.
      $done[] = 'field map kept (description is mapped to ' . $mapped . ')';
    }
    if (in_array('field', $done, TRUE)) {
      // Only for the field created just now (core lists a new field as
      // hidden in every form display). A field that already existed keeps
      // whatever its displays say.
      $repo = \Drupal::service('entity_display.repository');
      $form = $repo->getFormDisplay('media', self::BUNDLE, 'default');
      if (!$form->isNew()) {
        $form->setComponent($name, [
          'type' => 'string_textarea',
          'weight' => 8,
          'region' => 'content',
          'settings' => ['rows' => 5, 'placeholder' => ''],
          'third_party_settings' => [],
        ])->save();
        $done[] = 'edit form widget';
      }
      $library = $repo->getFormDisplay('media', self::BUNDLE, 'media_library');
      if (!$library->isNew() && $library->getComponent($name)) {
        $library->removeComponent($name)->save();
      }
      if (!$library->isNew()) {
        $done[] = 'hidden in the Media Library form';
      }
    }
    return $done
      ? 'Acquia DAM: Image (' . self::BUNDLE . ') DAM description: ' . implode(', ', $done) . '. No media item changed.'
      : 'Acquia DAM: Image (' . self::BUNDLE . ') already has the DAM description field and mapping: nothing changed.';
  }

  /**
   * Hides both saved DAM fields so the form can show one read-only alt source.
   */
  public static function hideWidgets(): string {
    $etm = \Drupal::entityTypeManager();
    if (!$etm->hasDefinition('media_type') || !$etm->getStorage('media_type')->load(self::BUNDLE)) {
      return 'No ' . self::BUNDLE . ' media type on this site: nothing changed.';
    }
    $displays = $etm->getStorage('entity_form_display')->loadByProperties([
      'targetEntityType' => 'media',
      'bundle' => self::BUNDLE,
    ]);
    foreach ($displays as $display) {
      $changed = FALSE;
      foreach ([AltText::DESCRIPTION_FIELD, 'acquia_dam_alt_text'] as $field) {
        if ($display->getComponent($field) !== NULL) {
          $display->removeComponent($field);
          $changed = TRUE;
        }
      }
      if ($changed) {
        $display->save();
      }
    }
    return 'Acquia DAM: Image uses a single alt text source. DAM mappings and media values kept.';
  }

  /**
   * Whether the type has the field and the mapping (for the installer CHECK).
   */
  public static function status(): string {
    $type = \Drupal::entityTypeManager()->hasDefinition('media_type')
      ? \Drupal::entityTypeManager()->getStorage('media_type')->load(self::BUNDLE)
      : NULL;
    if (!$type instanceof MediaTypeInterface) {
      return 'no-type';
    }
    $field = FieldConfig::loadByName('media', self::BUNDLE, AltText::DESCRIPTION_FIELD) ? 'field' : 'NOFIELD';
    $map = (string) ($type->getFieldMap()[self::ATTRIBUTE] ?? '');
    return $field . '+' . ($map === AltText::DESCRIPTION_FIELD ? 'map' : 'map=' . ($map === '' ? 'none' : $map));
  }

}
