<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\acquia_dam_migration_tools\Traits\MigrationTrait;

/**
 * The acquia dam migration metadata mapping form.
 *
 * Wizard step 2: maps Drupal media fields to Acquia DAM metadata fields so
 * that metadata is applied at upload time. One row is rendered per Drupal
 * field of each included media type; the DAM field column offers the metadata
 * fields enabled for mapping in the acquia_dam.settings allowed_metadata key.
 */
class AcquiaDamMigrationMetadataForm {

  use StringTranslationTrait;
  use MigrationTrait;

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $stored_values = $this->getMigrationConfig();

    $dam_field_options = $this->getDamMetadataFieldOptions();
    $core_media_types = $this->getCoreMediaTypes();

    $form['wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'metadata-mapping-wrapper'],
    ];

    // Group the per-media-type mapping tables under the metadata_mapping key
    // so their inputs are named metadata_mapping[type][field][dam_field].
    $form['wrapper']['metadata_mapping'] = [
      '#tree' => TRUE,
    ];

    $metadata_config_url = Url::fromRoute('acquia_dam.metadata_config')->toString();
    $form['wrapper']['info'] = [
      '#markup' => $this->t('
        <p>
          Optionally map Drupal media fields to <b>Acquia DAM metadata fields</b>
          so that metadata is applied to each asset at upload time. The DAM
          fields offered below are the ones enabled for mapping on the
          <a href="@url">Acquia DAM metadata configuration</a> page. For image
          media types an extra <b>Alt text</b> entry is offered, read from the
          image\'s alt text.
        </p>
        <p>
          Multi-value Drupal fields are sent as multiple metadata values. Fields
          left without a value on an entity are simply skipped for that entity.
        </p>
      ', [
        '@url' => $metadata_config_url,
      ]),
    ];

    if (empty($dam_field_options)) {
      $form['wrapper']['no_dam_fields'] = [
        '#markup' => $this->t('No Acquia DAM metadata fields are enabled for mapping. Enable the fields you want to map on the <a href="@url">Acquia DAM metadata configuration</a> page.', [
          '@url' => $metadata_config_url,
        ]),
      ];
    }

    foreach ($core_media_types as $machine_name => $core_media_type) {
      $has_media = $core_media_type['count'] > 0;
      $is_included = $stored_values['core_media_types'][$machine_name]['include'] ?? $has_media;

      if (!$is_included) {
        $form['wrapper']['not_included'][$machine_name] = [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => $this->t('@label: this media type is not included in the migration, so no metadata mapping is needed.', [
            '@label' => $core_media_type['label'],
          ]),
          '#attributes' => [
            'style' => 'color: gray; font-style: italic;',
          ],
        ];
        continue;
      }

      $drupal_field_options = $this->getDrupalMetadataFieldOptions($machine_name, $core_media_type['media_source_field']);
      $mapping_by_field = $this->getStoredMappingByField($machine_name, $stored_values['core_media_types'][$machine_name]['metadata_mapping'] ?? []);

      $form['wrapper']['metadata_mapping'][$machine_name] = [
        '#type' => 'table',
        '#header' => [
          'drupal_field' => $this->t('Drupal field'),
          'dam_field' => $this->t('Acquia DAM metadata field'),
        ],
        '#attributes' => [
          'id' => 'metadata-mapping-' . $machine_name,
        ],
        '#caption' => $this->t('@label (@machine)', [
          '@label' => $core_media_type['label'],
          '@machine' => $machine_name,
        ]),
      ];

      foreach ($drupal_field_options as $field_name => $label) {
        $form['wrapper']['metadata_mapping'][$machine_name][$field_name] = [
          'drupal_field' => [
            '#plain_text' => (string) $label,
          ],
          'dam_field' => [
            '#type' => 'select',
            '#options' => $dam_field_options,
            '#empty_option' => $this->t('No mapping'),
            '#default_value' => $mapping_by_field[$field_name] ?? '',
          ],
        ];
      }
    }

    return $form;
  }

  /**
   * Gets the Acquia DAM metadata fields enabled for mapping as options.
   *
   * Reads the allowed_metadata key of the acquia_dam.settings config, which
   * the admin populates on the Acquia DAM metadata configuration page. The
   * stored value is a display_key => display_name map.
   *
   * @return array
   *   An array keyed by display key with display names as values.
   */
  protected function getDamMetadataFieldOptions(): array {
    $options = [];
    $allowed = $this->getConfigFactory()->get('acquia_dam.settings')->get('allowed_metadata');

    if (!is_array($allowed)) {
      return $options;
    }

    foreach ($allowed as $display_key => $display_name) {
      if ($display_key === '' || $display_name === '') {
        continue;
      }
      $options[$display_key] = (string) $display_name;
    }

    asort($options);
    return $options;
  }

  /**
   * Indexes the stored metadata mapping for a media type by Drupal field.
   *
   * The stored mapping is already a flat drupal_field => dam_field map, so
   * this only strips rows whose DAM field was left empty.
   *
   * @param string $machine_name
   *   The media type machine name.
   * @param array $stored_mapping
   *   The stored metadata_mapping config value for the media type.
   *
   * @return array
   *   An array keyed by Drupal field name with the mapped DAM field as value.
   */
  protected function getStoredMappingByField(string $machine_name, array $stored_mapping): array {
    return array_filter($stored_mapping, static fn($dam_field): bool => $dam_field !== '');
  }

}
