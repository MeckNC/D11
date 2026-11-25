<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Form;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\acquia_dam_migration_tools\Traits\MigrationTrait;

/**
 * The acquia dam migration map form.
 */
class AcquiaDamMigrationMapForm {

  use StringTranslationTrait;
  use MigrationTrait;

  /**
   * The client factory.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory
   */
  protected $clientFactory;

  /**
   * Constructs a new AcquiaDamMigrationMapForm.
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
  public function buildForm($form, FormStateInterface $form_state) {

    $stored_values = $this->getMigrationConfig();

    $form['wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'form-table-wrapper'],
    ];
    $form['wrapper']['info'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('
      <p>
        This dashboard helps migrate Drupal core media types to Acquia DAM by
        providing a mapping between <b>Drupal core media types</b> and
        their corresponding media source in Acquia DAM. This
        dashboard allows you to track the progress of the migration and its
        completion.
        See <a href="https://docs.acquia.com/acquia-dam/how-migrate-drupal-local-media-acquia-dam" target="_blank" rel="noopener noreferrer">how to migrate from Drupal local media to Acquia DAM</a> for details.
      </p>
      <p>The following outlines the details of each column:</p>
      <ul>
        <li>
          <b>Include in Migration:</b> Check this box to include the media type in migration.
          Unchecked types will be skipped entirely.
        </li>
        <li>
          <b>Media type label and name:</b> displays the names of Drupal local media types.
        </li>
        <li>
          <b>Number of media items:</b> count of DAM assets in each media type that require migration.
        </li>
        <li>
          <b>Profile:</b> Select the asset upload profile for handling media.
        </li>
        <li>
          <b>Target media type:</b> A list of Acquia DAM media types from which
          you can select the desired target bundle for migrating the asset.
          The method for handling media files (sync/embed) is determined by
          the <em>download_assets</em> setting of the selected target media type.
        </li>
      </ul>
    '),
    ];
    $form['wrapper']['core_media_types'] = [
      '#type' => 'table',
      '#header' => [
        'include' => $this->t('Include in Migration'),
        'media_type_label' => $this->t('Media type label and name'),
        'media_count' => $this->t('Number of media items'),
        'separator' => '',
        'profile' => $this->t('Profile'),
        'target_media_type' => $this->t('Target media type'),
      ],
      '#attributes' => [
        'id' => 'media_acquiadam_migration_table',
        'class' => ['table'],
      ],
    ];

    $core_media_types = $this->getCoreMediaTypes();
    $media_source_plugins = $this->getAcquiaDamMediaTypesAsOptions();
    $profiles = $this->clientFactory->getSiteClient()->getUploadProfileList();

    foreach ($core_media_types as $key => $core_media_type) {
      $has_media = $core_media_type['count'] > 0;
      $is_included = $stored_values['core_media_types'][$core_media_type['machine_name']]['include'] ?? $has_media;

      $form['wrapper']['core_media_types'][$key] = [
        'media_source_type' => [
          '#type' => 'hidden',
          '#value' => $core_media_type['media_source_type'],
          '#wrapper_attributes' => ['style' => 'display: none;'],
        ],
        'media_source_field' => [
          '#type' => 'hidden',
          '#value' => $core_media_type['media_source_field'],
          '#wrapper_attributes' => ['style' => 'display: none;'],
        ],
        'include' => [
          '#type' => 'checkbox',
          '#default_value' => $has_media ? $is_included : 0,
          '#disabled' => !$has_media,
          '#attributes' => [
            'data-media-type' => $core_media_type['machine_name'],
          ],
        ],
        'media_type_label' => [
          '#type' => 'textfield',
          '#default_value' => $stored_values['core_media_types'][$core_media_type['machine_name']]['media_type_label'] ?? $core_media_type['label'],
          '#description' => $this->t('Machine name: <code>@media-type-machine-name</code>', [
            '@media-type-machine-name' => $core_media_type['machine_name'],
          ]),
          '#maxlength' => 128,
          '#size' => 20,
          '#attributes' => [
            'placeholder' => $this->t('e.g. @suggested_media_bundle_label', [
              '@suggested_media_bundle_label' => $core_media_type['label'],
            ]),
            'disabled' => TRUE,
            'class' => ['migration-media-type-label'],
          ],
        ],
        'media_count' => $has_media ? [
          '#type' => 'html_tag',
          '#tag' => 'h6',
          '#value' => $core_media_type['count'],
          '#wrapper_attributes' => [
            'style' => 'text-align: center;',
          ],
        ] : [
          '#type' => 'html_tag',
          '#tag' => 'h6',
          '#value' => 0,
          '#attributes' => [
            'style' => 'color: gray; font-style: italic; text-align: center;',
          ],
        ],
        'separator' => [
          '#type' => 'html_tag',
          '#tag' => 'span',
          '#value' => $has_media ? "\u{2794}" : "",
          '#wrapper_attributes' => [
            'style' => 'text-align: center; color: rgba(0, 0, 0, 0.33); font-size: 22px;',
          ],
        ],
        'profile' => $has_media ? [
          '#type' => 'select',
          '#options' => $profiles,
          '#empty_option' => $this->t('Select a upload profile'),
          '#default_value' => $stored_values['core_media_types'][$core_media_type['machine_name']]['profile'] ?? '',
          '#required' => FALSE,
          '#attributes' => [
            'class' => ['migration-profile'],
          ],
          '#states' => [
            'disabled' => [
              ':input[data-media-type="' . $core_media_type['machine_name'] . '"]' => ['checked' => FALSE],
            ],
            'required' => [
              ':input[data-media-type="' . $core_media_type['machine_name'] . '"]' => ['checked' => TRUE],
            ],
          ],
        ] : [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => $this->t('N/A'),
          '#attributes' => [
            'style' => 'color: gray; font-style: italic;',
          ],
        ],
        'target_media_type' => $has_media ? [
          '#type' => 'select',
          '#options' => $media_source_plugins,
          '#empty_option' => $this->t('Select a target media type'),
          '#default_value' => $stored_values['core_media_types'][$core_media_type['machine_name']]['target_media_type'] ?? '',
          '#required' => FALSE,
          '#attributes' => [
            'class' => ['migration-target-media-type'],
          ],
          '#states' => [
            'disabled' => [
              ':input[data-media-type="' . $core_media_type['machine_name'] . '"]' => ['checked' => FALSE],
            ],
            'required' => [
              ':input[data-media-type="' . $core_media_type['machine_name'] . '"]' => ['checked' => TRUE],
            ],
          ],
        ] : [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => $this->t('Since there are no media items in this media type, it will be skipped during migration.'),
        ],
      ];
    }

    return $form;
  }

}
