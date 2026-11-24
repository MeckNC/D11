<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\responsive_photo_gallery\GalleryBuilder;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\meck_component_base\Heading;

/**
 * Shared settings and helpers for the photo gallery formatters.
 *
 * @property \Drupal\responsive_photo_gallery\GalleryBuilder $galleryBuilder
 */
trait GalleryFormatterTrait {

  use HeadingSettingsTrait;

  /**
   * Defaults shared by both formatters.
   */
  protected static function galleryDefaults(): array {
    return ['gallery_label' => '', ...Heading::defaults()] + GalleryBuilder::defaultSettings();
  }

  /**
   * The shared settings form.
   */
  protected function gallerySettingsForm(array $element): array {
    $element['gallery_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Gallery name'),
      '#description' => $this->t('Read by screen readers as the name of the gallery or carousel. Leave empty to use the field label (@label).', ['@label' => $this->fieldDefinition->getLabel()]),
      '#default_value' => $this->getSetting('gallery_label'),
      '#maxlength' => 128,
    ];
    $element['heading_settings'] = static::headingForm($this->getSettings(), [
      'label_fallback' => FALSE,
      'title_description' => $this->t('Optional heading above the gallery, for example “Photos from the event”. It also names the gallery for screen readers when "Gallery name" is empty.'),
      'open' => FALSE,
    ]);
    $element['heading_settings']['#element_validate'][] = [Heading::class, 'flattenGroupValues'];
    return $element + $this->galleryBuilder->settingsForm($this->getSettings(), '[settings]');
  }

  /**
   * Adds the heading (if any) above the gallery render array.
   *
   * @param array<string, mixed> $element
   *   The gallery, or an empty array when there is nothing to show.
   *
   * @return array<int|string, mixed>
   *   The formatter elements.
   */
  protected function galleryElements(array $element): array {
    return $element ? static::prependHeadingToItems([0 => $element], $this->getSettings()) : [];
  }

  /**
   * A stable id prefix for one gallery on a page.
   */
  protected function galleryId(FieldItemListInterface $items, string $langcode): string {
    $entity = $items->getEntity();
    return implode('-', [
      'rpg',
      $entity->getEntityTypeId(),
      (string) ($entity->id() ?? 'new'),
      $this->fieldDefinition->getName(),
      $langcode,
      $this->viewMode,
    ]);
  }

  /**
   * The accessible name of the gallery.
   */
  protected function galleryLabel(): string {
    $label = trim((string) $this->getSetting('gallery_label'));
    if ($label === '') {
      $label = static::normalizeHeading($this->getSettings())['heading'];
    }
    return $label !== '' ? $label : (string) $this->fieldDefinition->getLabel();
  }

}
