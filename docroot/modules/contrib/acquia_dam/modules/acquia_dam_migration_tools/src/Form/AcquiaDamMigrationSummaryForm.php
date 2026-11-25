<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Form;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\acquia_dam_migration_tools\Traits\MigrationTrait;

/**
 * The class defines the form for displaying migration summary.
 */
class AcquiaDamMigrationSummaryForm {

  use StringTranslationTrait;
  use MigrationTrait;

  /**
   * The client factory.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory
   */
  protected $clientFactory;

  /**
   * Constructs a new AcquiaDamMigrationSummaryForm.
   *
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory|null $client_factory
   *   The client factory, or NULL if not available.
   */
  public function __construct(?AcquiaDamClientFactory $client_factory = NULL) {
    $this->clientFactory = $client_factory;
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $stored_values = $this->getMigrationConfig();

    // Add form elements for displaying migration summary.
    $form['summary'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('As part of this migration process, we are migrating existing Drupal core media entities
       to Acquia DAM media types. Each media entity will have its bundle changed from the core type (e.g., <em>Image</em>)
       to the corresponding Acquia DAM media type (e.g., <em>Acquia DAM: Image</em>), preserving the entity ID and all
       existing references. The core media types themselves remain untouched and available for future use.'),
    ];

    // Get the media counts for core media types.
    $counts = [];
    foreach ($this->getCoreMediaTypes() as $bundle_id => $core_media_type) {
      $counts[$bundle_id] = $core_media_type['count'];
    }

    // Media type mapping.
    if (isset($stored_values['core_media_types']) && $stored_values['core_media_types']) {
      $form['media_bundle_update_info'] = [
        '#type' => 'table',
        '#header' => [
          $this->t('Include in Migration'),
          $this->t('Media type label and name'),
          $this->t('Profile'),
          $this->t('Target media type'),
          $this->t('Number of Media Items'),
        ],
        '#caption' => $this->t('This table lists the media bundles that will be updated during the migration process.'),
        '#rows' => [],
      ];
      $profiles = $this->clientFactory->getSiteClient()->getUploadProfileList();
      foreach ($stored_values['core_media_types'] as $media_type_id => $bundle_data) {
        $form['media_bundle_update_info']['#rows'][] = [
          $bundle_data['include'] ? $this->t('Yes') : $this->t('No'),
          $bundle_data['media_type_label'],
          $bundle_data['include'] ? $profiles[$bundle_data['profile']] : $this->t('N/A'),
          $bundle_data['include'] && !empty($bundle_data['target_media_type'])
            ? $this->getEntityTypeManager()->getStorage('media_type')->load($bundle_data['target_media_type'])->label()
            : $this->t('N/A'),
          $bundle_data['include'] ? ($counts[$media_type_id] ?? 0) : 0,
        ];
      }
    }

    // Key points to consider.
    $summary_data = [
      '<strong>Include in Migration:</strong>' => 'Indicates whether the media type is included in the migration process.',
      '<strong>Media type label and name:</strong>' => 'Core media types label which are mapped for migration.',
      '<strong>Profile:</strong>' => 'Asset upload profile for handling media files.',
      '<strong>Target media type:</strong>' => 'Acquia DAM media type bundle that core media entities will be migrated to.',
      '<strong>Number of Media Items:</strong>' => 'Total number of media items in the media type being migrated.',
    ];

    // Metadata field mapping summary.
    $mapping_rows = [];
    foreach ($stored_values['core_media_types'] ?? [] as $media_type_id => $entry) {
      $label = $entry['media_type_label'] ?? $media_type_id;
      foreach ($entry['metadata_mapping'] ?? [] as $drupal_field => $dam_field) {
        $mapping_rows[] = [
          $label,
          $drupal_field,
          $dam_field,
        ];
      }
    }

    if ($mapping_rows) {
      $form['metadata_mapping_info'] = [
        '#type' => 'table',
        '#header' => [
          $this->t('Media type'),
          $this->t('Drupal field'),
          $this->t('Acquia DAM metadata field'),
        ],
        '#caption' => $this->t('Metadata field mapping — applied to each asset at upload time.'),
        '#rows' => $mapping_rows,
      ];
    }

    $form['summary']['key_points_h6'] = [
      '#type' => 'html_tag',
      '#tag' => 'h6',
      '#value' => $this->t('Key points to consider:'),
    ];
    $form['summary']['key_points'] = [
      '#type' => 'html_tag',
      '#tag' => 'ul',
    ];
    foreach ($summary_data as $key => $summary_item) {
      $form['summary']['key_points'][] = [
        '#type' => 'html_tag',
        '#tag' => 'li',
        '#value' => $key . ' ' . $this->t('@summary', ['@summary' => $summary_item]),
      ];
    }

    return $form;
  }

}
