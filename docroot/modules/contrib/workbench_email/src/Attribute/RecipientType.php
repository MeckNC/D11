<?php

namespace Drupal\workbench_email\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a Recipient type attribute object.
 *
 * Plugin Namespace: Plugin\workbench_email\RecipientType.
 *
 * @see \Drupal\workbench_email\RecipientTypePluginManager
 * @see \Drupal\workbench_email\Plugin\RecipientTypeInterface
 * @see \Drupal\workbench_email\Plugin\RecipientTypeBase
 * @see plugin_api
 *
 * @Attribute
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class RecipientType extends Plugin {

  /**
   * Constructs a new RecipientType.
   *
   * @param string $id
   *   Plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $title
   *   Plugin title.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $description
   *   Plugin description.
   * @param class-string|null $deriver
   *   (optional) Deriver class.
   * @param array $settings
   *   The default settings for the recipient type.
   * @param bool $status
   *   Whether this recipient type is enabled or disabled by default.
   */
  public function __construct(
    string $id,
    public TranslatableMarkup $title,
    public TranslatableMarkup $description,
    ?string $deriver = NULL,
    public array $settings = [],
    public bool $status = FALSE,
  ) {
    parent::__construct($id, $deriver);
  }

}
