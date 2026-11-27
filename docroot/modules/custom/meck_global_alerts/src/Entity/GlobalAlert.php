<?php

declare(strict_types=1);

namespace Drupal\meck_global_alerts\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_global_alerts\AlertAccessControlHandler;
use Drupal\meck_global_alerts\AlertListBuilder;
use Drupal\meck_global_alerts\Form\AlertForm;

/**
 * A global alert: shown across the top of every page on every site.
 */
#[ContentEntityType(
  id: 'meck_global_alert',
  label: new TranslatableMarkup('Global alert'),
  label_collection: new TranslatableMarkup('Global alerts'),
  label_singular: new TranslatableMarkup('global alert'),
  label_plural: new TranslatableMarkup('global alerts'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'label',
    'published' => 'status',
  ],
  handlers: [
    'list_builder' => AlertListBuilder::class,
    'access' => AlertAccessControlHandler::class,
    'form' => [
      'default' => AlertForm::class,
      'add' => AlertForm::class,
      'edit' => AlertForm::class,
      'delete' => ContentEntityDeleteForm::class,
    ],
    'route_provider' => ['html' => AdminHtmlRouteProvider::class],
  ],
  links: [
    'collection' => '/admin/content/global-alerts',
    'add-form' => '/admin/content/global-alerts/add',
    'edit-form' => '/admin/content/global-alerts/{meck_global_alert}',
    'delete-form' => '/admin/content/global-alerts/{meck_global_alert}/delete',
  ],
  admin_permission: 'post global alerts',
  base_table: 'meck_global_alert',
  label_count: [
    'singular' => '@count global alert',
    'plural' => '@count global alerts',
  ],
)]
class GlobalAlert extends ContentEntityBase {

  use EntityChangedTrait;

  /**
   * Colors (Figma Global Alert): key => label.
   */
  public const TONES = [
    'red' => 'Red: emergency or closure (cannot be closed)',
    'yellow' => 'Yellow: warning',
    'blue' => 'Blue: information',
    'green' => 'Green: good news',
  ];

  /**
   * The icon each color starts with ("style:name").
   */
  public const DEFAULT_ICONS = [
    'red' => 'solid:triangle-exclamation',
    'yellow' => 'solid:triangle-exclamation',
    'blue' => 'solid:circle-exclamation',
    'green' => 'solid:circle-check',
  ];

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['label'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Name'))
      ->setDescription(new TranslatableMarkup('For the alert list only, for example "Snow closure - offices". Visitors never see it.'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 120)
      ->setDisplayOptions('form', ['type' => 'string_textfield', 'weight' => -10])
      ->setDisplayConfigurable('form', TRUE);
    $fields['status'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Active'))
      ->setDescription(new TranslatableMarkup('Shows on every county site within about a minute (between the start and end times, when set). Switch off to hide it everywhere.'))
      ->setDefaultValue(FALSE)
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'weight' => 20,
        'settings' => ['display_label' => TRUE],
      ])
      ->setDisplayConfigurable('form', TRUE);
    $fields['tone'] = BaseFieldDefinition::create('list_string')
      ->setLabel(new TranslatableMarkup('Color'))
      ->setRequired(TRUE)
      ->setDefaultValue('blue')
      ->setSetting('allowed_values', self::TONES)
      ->setDisplayOptions('form', ['type' => 'options_buttons', 'weight' => -5])
      ->setDisplayConfigurable('form', TRUE);
    $fields['icon'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Icon'))
      ->setDescription(new TranslatableMarkup('Font Awesome icon, saved as "style:name".'))
      ->setSetting('max_length', 100)
      ->setDefaultValue('');
    $fields['heading'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Heading'))
      ->setDescription(new TranslatableMarkup('Optional, short, for example "Closure".'))
      ->setSetting('max_length', 80)
      ->setDisplayOptions('form', ['type' => 'string_textfield', 'weight' => 0])
      ->setDisplayConfigurable('form', TRUE);
    $fields['text'] = BaseFieldDefinition::create('text_long')
      ->setLabel(new TranslatableMarkup('Message'))
      ->setDescription(new TranslatableMarkup('One or two sentences. Bold, italic and links only; link to a news story or any page.'))
      ->setRequired(TRUE)
      ->setDisplayOptions('form', ['type' => 'text_textarea', 'weight' => 5, 'settings' => ['rows' => 3]])
      ->setDisplayConfigurable('form', TRUE);
    $fields['button'] = BaseFieldDefinition::create('link')
      ->setLabel(new TranslatableMarkup('Button'))
      ->setDescription(new TranslatableMarkup('Optional, for example "Read more". Start typing a page title (such as a news story) or paste an address.'))
      ->setSetting('link_type', 17)
      ->setSetting('title', 2)
      ->setDisplayOptions('form', ['type' => 'link_default', 'weight' => 8])
      ->setDisplayConfigurable('form', TRUE);
    $fields['start'] = BaseFieldDefinition::create('timestamp')
      ->setLabel(new TranslatableMarkup('Start'))
      ->setDescription(new TranslatableMarkup('Optional: an active alert shows from this time.'))
      ->setDisplayOptions('form', ['type' => 'datetime_timestamp', 'weight' => 21])
      ->setDisplayConfigurable('form', TRUE);
    $fields['end'] = BaseFieldDefinition::create('timestamp')
      ->setLabel(new TranslatableMarkup('End'))
      ->setDescription(new TranslatableMarkup('Optional: the alert hides itself at this time.'))
      ->setDisplayOptions('form', ['type' => 'datetime_timestamp', 'weight' => 22])
      ->setDisplayConfigurable('form', TRUE);
    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'));
    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('Changed'));
    return $fields;
  }

  /**
   * TRUE when the alert shows at the given time.
   */
  public function isShowing(int $now): bool {
    if (!(bool) $this->get('status')->value) {
      return FALSE;
    }
    $start = (int) $this->get('start')->value;
    $end = (int) $this->get('end')->value;
    return ($start === 0 || $start <= $now) && ($end === 0 || $end > $now);
  }

  /**
   * The color key.
   */
  public function tone(): string {
    $tone = (string) $this->get('tone')->value;
    return isset(self::TONES[$tone]) ? $tone : 'blue';
  }

  /**
   * The icon ("style:name"), or the color's default.
   */
  public function icon(): string {
    $icon = trim((string) $this->get('icon')->value);
    return $icon !== '' ? $icon : self::DEFAULT_ICONS[$this->tone()];
  }

}
