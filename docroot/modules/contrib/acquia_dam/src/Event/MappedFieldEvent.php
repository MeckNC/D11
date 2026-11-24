<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Event;

use Drupal\Component\EventDispatcher\Event;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\media\MediaInterface;

/**
 * Event dispatched when a mapped field value is being refreshed.
 *
 * Subscribers can inspect or modify the metadata value before it is set on the
 * field. This allows custom resolution of entity references and other
 * transformations during metadata sync.
 */
final class MappedFieldEvent extends Event {

  const EVENT_NAME = 'acquia_dam.mapped_field_refresh';

  /**
   * The media translation.
   *
   * @var \Drupal\media\MediaInterface
   */
  private $translation;

  /**
   * The metadata value.
   *
   * @var mixed
   */
  private $metadata;

  /**
   * The entity field name.
   *
   * @var string
   */
  private $fieldName;

  /**
   * The field definition.
   *
   * @var \Drupal\Core\Field\FieldDefinitionInterface
   */
  private $fieldDefinition;

  /**
   * Constructs a new MappedFieldEvent object.
   *
   * @param \Drupal\media\MediaInterface $translation
   *   The media translation.
   * @param mixed $metadata
   *   The metadata value.
   * @param string $field_name
   *   The entity field name.
   * @param \Drupal\Core\Field\FieldDefinitionInterface $field_definition
   *   The field definition.
   */
  public function __construct(MediaInterface $translation, mixed $metadata, string $field_name, FieldDefinitionInterface $field_definition) {
    $this->translation = $translation;
    $this->metadata = $metadata;
    $this->fieldName = $field_name;
    $this->fieldDefinition = $field_definition;
  }

  /**
   * Gets the media translation.
   *
   * @return \Drupal\media\MediaInterface
   *   The media translation.
   */
  public function getTranslation(): MediaInterface {
    return $this->translation;
  }

  /**
   * Gets the metadata value.
   *
   * @return mixed
   *   The metadata value.
   */
  public function getMetadata(): mixed {
    return $this->metadata;
  }

  /**
   * Sets the metadata value.
   *
   * @param mixed $metadata
   *   The metadata value to set.
   */
  public function setMetadata(mixed $metadata): void {
    $this->metadata = $metadata;
  }

  /**
   * Gets the entity field name.
   *
   * @return string
   *   The field name.
   */
  public function getFieldName(): string {
    return $this->fieldName;
  }

  /**
   * Gets the field definition.
   *
   * @return \Drupal\Core\Field\FieldDefinitionInterface
   *   The field definition.
   */
  public function getFieldDefinition(): FieldDefinitionInterface {
    return $this->fieldDefinition;
  }

}
