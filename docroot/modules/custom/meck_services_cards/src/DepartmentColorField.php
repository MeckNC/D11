<?php

declare(strict_types=1);

namespace Drupal\meck_services_cards;

use Drupal\Core\Config\FileStorage;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Form\FormStateInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;

/**
 * The Department color field (field_meck_color on Department terms).
 *
 * Stores a Meck palette ref (for example county_2020/poppy_red_adjusted),
 * edited with the Meck color picker. Meck Services Cards uses it for each
 * department's heading bar and card accent lines, as www's department
 * highlight color did.
 */
final class DepartmentColorField {

  public const FIELD = 'field_meck_color';
  public const VOCABULARY = 'department';

  /**
   * Palette groups offered in the picker.
   */
  public const GROUPS = ['county_2027', 'county_2020'];

  /**
   * Creates the field and its form widget when missing.
   */
  public static function install(): void {
    if (!\Drupal::entityTypeManager()->getStorage('taxonomy_vocabulary')->load(self::VOCABULARY)) {
      return;
    }
    // 1.3.2: the field's files live in config/department, not config/install,
    // so installing the module on a site without the Department vocabulary
    // does not fail; the field is added here once the vocabulary exists.
    $install = new FileStorage(\Drupal::service('extension.list.module')->getPath('meck_services_cards') . '/config/department');
    if (!FieldStorageConfig::loadByName('taxonomy_term', self::FIELD)) {
      FieldStorageConfig::create($install->read('field.storage.taxonomy_term.' . self::FIELD))->save();
    }
    if (!FieldConfig::loadByName('taxonomy_term', self::VOCABULARY, self::FIELD)) {
      FieldConfig::create($install->read('field.field.taxonomy_term.' . self::VOCABULARY . '.' . self::FIELD))->save();
    }
    $form = EntityFormDisplay::load('taxonomy_term.' . self::VOCABULARY . '.default')
      ?? EntityFormDisplay::create([
        'targetEntityType' => 'taxonomy_term',
        'bundle' => self::VOCABULARY,
        'mode' => 'default',
        'status' => TRUE,
      ]);
    if (!$form->getComponent(self::FIELD)) {
      $form->setComponent(self::FIELD, ['type' => 'string_textfield', 'weight' => 4])->save();
    }
  }

  /**
   * Swaps the field's text box for the Meck color picker (standing rule).
   */
  public static function alterForm(array &$form, FormStateInterface $form_state): void {
    $element = &$form[self::FIELD]['widget'][0]['value'];
    if (!isset($element) || !\Drupal::hasService('meck_colors.palette')) {
      return;
    }
    $element = [
      '#type' => 'meck_color_picker',
      '#title' => $element['#title'] ?? t('Department color'),
      '#description' => $element['#description'] ?? '',
      '#groups' => self::GROUPS,
      '#shades' => FALSE,
      '#empty_option' => t('None (the card color)'),
      '#default_value' => (string) ($element['#default_value'] ?? ''),
      '#weight' => $element['#weight'] ?? 0,
    ];
  }

}
