<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_webhooks\Form;

use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin UI for Acquia DAM webhook configuration.
 *
 * Available at /admin/config/acquia-dam/webhooks.
 */
class AcquiaDamWebhookConfigForm extends ConfigFormBase {

  /**
   * Human-readable labels and descriptions for each DAM event type.
   */
  const EVENT_TYPE_INFO = [
    'asset_deleted' => [
      'label'        => 'Asset deleted',
      'description'  => 'Unpublish Drupal media entities when their DAM asset is deleted.',
      'group'        => 'essential',
      'render_group' => 'essential',
    ],
    'asset_metadata_value_updated' => [
      'label'        => 'Asset metadata value updated',
      'description'  => 'Re-sync media metadata when field values are changed in DAM.',
      'group'        => 'essential',
      'render_group' => 'essential',
    ],
    'asset_version_added' => [
      'label'        => 'Asset version added',
      'description'  => 'Re-sync media when a new file version is uploaded to DAM.',
      'group'        => 'essential',
      'render_group' => 'essential',
    ],
    'asset_expiration_date_updated' => [
      'label'        => 'Asset expiration date updated',
      'description'  => 'Re-sync media in real time when the expiration date of a DAM asset changes. <em>Optional</em> — when disabled, expiration changes are still applied by the parent module\'s cron polling; enable this only if you need sub-cron latency.',
      'group'        => 'optional',
      'render_group' => 'optional',
    ],
    'asset_release_date_updated' => [
      'label'        => 'Asset release date updated',
      'description'  => 'Re-sync media in real time when the release date of a DAM asset changes. <em>Optional</em> — when disabled, release changes are still applied by the parent module\'s cron polling; enable this only if you need sub-cron latency.',
      'group'        => 'optional',
      'render_group' => 'optional',
    ],
    'asset_created' => [
      'label'        => 'Asset created',
      'description'  => 'React when a new asset is uploaded to DAM. <em>Optional</em> — fires for every upload in the DAM account and is processed via the background queue. Enable only if you want Drupal to react to all new DAM assets automatically.',
      'group'        => 'optional',
      'render_group' => 'optional',
    ],
  ];

  /**
   * The webhook manager service.
   *
   * @var \Drupal\acquia_dam_webhooks\Webhook\WebhookManager
   */
  protected $webhookManager;

  /**
   * The DAM client factory, used to fetch available asset groups.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory
   */
  protected $clientFactory;

  /**
   * The entity type manager, used to list DAM-sourced media bundles.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance                    = parent::create($container);
    $instance->webhookManager    = $container->get('acquia_dam_webhooks.webhook_manager');
    $instance->clientFactory     = $container->get('acquia_dam.client.factory');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'acquia_dam_webhooks_config';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['acquia_dam_webhooks.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config        = $this->config('acquia_dam_webhooks.settings');
    $stored_ids    = $this->webhookManager->getStoredWebhookIds();
    $delivery_url  = $this->webhookManager->getDeliveryUrl();
    $enabled_types = array_filter((array) ($config->get('webhook_event_types') ?? []));

    if ($this->isPrivateDeliveryUrl($delivery_url)) {
      $form['dev_warning'] = [
        '#type'       => 'html_tag',
        '#tag'        => 'div',
        '#attributes' => ['class' => ['messages', 'messages--warning']],
        '#value'      => $this->t(
          '<strong>Development / private-network environment detected.</strong> The delivery URL <code>@url</code> is not publicly accessible. Acquia DAM cannot push events to this address.',
          ['@url' => $delivery_url]
        ),
      ];
    }

    $dam_username = $this->clientFactory->getSiteClient()->getUser();

    $permission_text = $dam_username
      ? $this->t('The API token used by this site is authenticated as DAM user <strong>%username</strong>, which must have the <strong>Administrate Webhooks</strong> permission to create, modify, or delete webhook configurations.', [
        '%username' => $dam_username,
      ])
      : $this->t('The API token used by this site must have the <strong>Administrate Webhooks</strong> permission to create, modify, or delete webhook configurations.');

    $form['prerequisites'] = [
      '#type'  => 'details',
      '#title' => $this->t('Prerequisites'),
      '#open'  => TRUE,
      'note'   => [
        '#type'  => 'html_tag',
        '#tag'   => 'p',
        '#value' => $this->t('Ensure your DAM administrator has enabled the <strong>Webhooks</strong> feature under <em>DAM Admin → Global Settings</em>. See <a href=":url" target="_blank" rel="noopener noreferrer">use webhooks in Acquia DAM</a> for details.', [
          ':url' => 'https://docs.acquia.com/acquia-dam/how-can-i-use-webhooks-acquia-dam',
        ]),
      ],
      'user_permission_note' => [
        '#type'  => 'html_tag',
        '#tag'   => 'p',
        '#value' => $dam_username
          ? $this->t('@permission_text', [
            '@permission_text' => $permission_text,
          ])
          : $this->t('Unable to determine the DAM user this site is currently authenticated as. Make sure that account has permission to administrate webhooks.'),
      ],
      'delivery_url_note' => [
        '#type'  => 'html_tag',
        '#tag'   => 'p',
        '#value' => $this->t('The delivery URL must be publicly accessible before registering webhooks; DAM will not be able to reach a local or firewalled endpoint.'),
      ],
      'public_doc_link' => [
        '#type'  => 'html_tag',
        '#tag'   => 'p',
        '#value' => $this->t('See <a href=":url" target="_blank" rel="noopener noreferrer">how do I use the webhooks feature in the Acquia DAM Drupal module</a> for details.', [
          ':url' => 'https://docs.acquia.com/acquia-dam/how-do-i-use-webhooks-feature-acquia-dam-drupal-module',
        ]),
      ],
    ];

    // General settings.
    $form['general_settings'] = [
      '#type'        => 'details',
      '#title'       => $this->t('General settings'),
      '#open'        => TRUE,
    ];
    $form['general_settings']['webhook_enabled'] = [
      '#type'          => 'checkbox',
      '#title'         => $this->t('Enable webhook management'),
      '#description'   => $this->t('When enabled, Drupal will perform automatic health checks for registered webhooks. Disabling this does NOT deregister existing webhooks — use "Deregister All Webhooks" for that.'),
      '#default_value' => (bool) $config->get('webhook_enabled'),
    ];
    $form['general_settings']['webhook_sync_frequency'] = [
      '#type'          => 'select',
      '#title'         => $this->t('Webhook health check frequency'),
      '#description'   => $this->t('How often Drupal should verify and repair webhook registrations. Default is 1 day. Increase for low-risk environments or shared DAM accounts with API limits. Performed on cron execution.'),
      '#options'       => [
        86400   => $this->t('1 day (recommended)'),
        604800  => $this->t('7 days'),
        1296000 => $this->t('15 days'),
        2592000 => $this->t('30 days'),
      ],
      '#default_value' => $config->get('webhook_sync_frequency') ?? 86400,
      '#states'        => [
        'visible' => [
          ':input[name="webhook_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];
    $form['general_settings']['delivery_url'] = [
      '#type'   => 'item',
      '#title'  => $this->t('Webhook delivery URL'),
      '#markup' => '<code>' . htmlspecialchars($delivery_url) . '</code>',
    ];

    // Essential webhooks.
    $form['essential'] = [
      '#type'        => 'details',
      '#title'       => $this->t('Essential webhooks'),
      '#description' => $this->t('These three events directly affect content already in Drupal and process synchronously in real time. Strongly recommended to keep all three enabled.'),
      '#open'        => TRUE,
    ];

    // Optional webhooks — opt-in events.
    // Contains two inline events (release/expiration date changes, processed
    // synchronously when enabled) and the queued asset_created event.
    $form['optional'] = [
      '#type'        => 'details',
      '#title'       => $this->t('Optional webhooks'),
      '#description' => $this->t("Opt-in events, disabled by default. <em>Asset release date updated</em> and <em>asset expiration date updated</em> affect media already in Drupal and are processed <strong>synchronously in real time</strong> when enabled — when disabled, those changes are still applied by the parent module's cron polling. <em>Asset created</em> fires for every upload in your entire DAM account and is processed via the <strong>background queue</strong>; use the import configuration below to control what enters Drupal."),
      '#open'        => TRUE,
    ];

    foreach (self::EVENT_TYPE_INFO as $event_type => $info) {
      $is_registered = isset($stored_ids[$event_type]);
      $group         = $info['render_group'];

      $form[$group][$event_type] = [
        '#type'          => 'checkbox',
        '#title'         => $this->t('@label', ['@label' => $info['label']]),
        '#description'   => ['#markup' => $this->t('@desc', ['@desc' => $info['description']])],
        '#default_value' => in_array($event_type, $enabled_types, TRUE) ? 1 : 0,
        '#suffix'        => $is_registered
          ? '<span class="badge badge--success">' . $this->t('Registered (ID: @id)', ['@id' => $stored_ids[$event_type]]) . '</span>'
          : '<span class="badge badge--warning">' . $this->t('Not registered') . '</span>',
      ];
    }

    // asset_created import configuration — nested inside optional
    // Wrap the checkbox + config together so the config section sits directly
    // below the checkbox and is only visible when asset_created is enabled.
    $form['optional']['asset_created_wrapper'] = [
      '#type'       => 'container',
      '#attributes' => ['id' => 'asset-created-config-wrapper'],
    ];

    // Move the asset_created checkbox inside the wrapper.
    $form['optional']['asset_created_wrapper']['asset_created'] = $form['optional']['asset_created'];
    unset($form['optional']['asset_created']);

    $allow_all     = (bool) $config->get('webhook_asset_created_allow_all');
    $stored_groups = (array) ($form_state->get('asset_created_groups')
      ?? $config->get('webhook_asset_created_groups')
      ?? []);

    $form['optional']['asset_created_wrapper']['asset_created_config'] = [
      '#type'   => 'details',
      '#title'  => $this->t('Asset created — import configuration'),
      '#open'   => TRUE,
      '#states' => [
        'visible' => [
          ':input[name="asset_created"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['optional']['asset_created_wrapper']['asset_created_config']['webhook_asset_created_allow_all'] = [
      '#type'          => 'checkbox',
      '#title'         => $this->t('Allow all asset processing'),
      '#description'   => $this->t('When checked, every <em>asset_created</em> event creates a Drupal media entity regardless of asset group or media type. Use with caution — this fires for every upload in your DAM account.'),
      '#default_value' => $allow_all,
    ];

    // Group selection table — hidden when allow_all is checked.
    $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper'] = [
      '#type'       => 'container',
      '#attributes' => ['id' => 'asset-created-groups-wrapper'],
      '#states'     => [
        'visible' => [
          ':input[name="webhook_asset_created_allow_all"]' => ['unchecked' => TRUE],
        ],
      ],
    ];

    // Load asset groups from DAM (cached in form state).
    $asset_groups = $this->getAssetGroups($form_state);
    $bundle_options = $this->getDamMediaBundleOptions();

    $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['description'] = [
      '#markup' => '<p>' . $this->t('Select which DAM asset groups should trigger Drupal media creation, and optionally restrict to specific media types per group.') . '</p>',
    ];

    // Add-group sub-form.
    $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group'] = [
      '#type'       => 'fieldset',
      '#title'      => $this->t('Add asset group'),
      '#attributes' => ['id' => 'asset-created-add-group'],
    ];

    // After an add/remove action, group_uuid is reset to '' in form state and
    // user input so the sub-form appears blank for the next entry.
    $selected_group_uuid   = $form_state->getValue('group_uuid', '');
    $existing_group_config = $stored_groups[$selected_group_uuid] ?? NULL;
    $preselected_types     = $existing_group_config ? array_values((array) ($existing_group_config['media_types'] ?? [])) : [];
    $has_filter            = $existing_group_config ? !empty($existing_group_config['media_types']) : FALSE;

    $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group']['group_uuid'] = [
      '#type'         => 'select',
      '#title'        => $this->t('Asset group'),
      '#options'      => $asset_groups,
      '#empty_option' => $this->t('Please choose one...'),
      '#empty_value'  => '',
      '#ajax'         => [
        'callback' => '::ajaxUpdateGroupFilter',
        'wrapper'  => 'asset-created-add-group',
        'event'    => 'change',
      ],
    ];

    // "Filter assets" toggle and media types — only visible after a group is
    // selected, matching BulkImportConfigForm behaviour.
    $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group']['enable_filter'] = [
      '#type'          => 'checkbox',
      '#title'         => $this->t('Filter assets by media type'),
      '#description'   => $this->t('When unchecked, all media types are allowed for this group.'),
      '#default_value' => $has_filter,
      '#states'        => [
        'visible' => [
          ':input[name="group_uuid"]' => ['!value' => ''],
        ],
      ],
    ];

    $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group']['group_media_types'] = [
      '#type'          => 'checkboxes',
      '#title'         => $this->t('Import only assets assigned to these media types'),
      '#options'       => $bundle_options,
      '#default_value' => $preselected_types,
      '#states'        => [
        'visible' => [
          ':input[name="group_uuid"]'    => ['!value' => ''],
          ':input[name="enable_filter"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $is_update = isset($stored_groups[$selected_group_uuid]) && !empty($selected_group_uuid);
    $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group']['add_group_submit'] = [
      '#type'                    => 'submit',
      '#value'                   => $is_update ? $this->t('Update group') : $this->t('+ Add group'),
      '#submit'                  => ['::addGroupToConfig'],
      '#limit_validation_errors' => [['group_uuid'], ['enable_filter'], ['group_media_types']],
      '#ajax'                    => [
        'callback' => '::ajaxGroupsWrapper',
        'wrapper'  => 'asset-created-groups-wrapper',
      ],
      '#states'                  => [
        'visible' => [
          ':input[name="group_uuid"]' => ['!value' => ''],
        ],
      ],
    ];

    // Table of already-configured groups.
    $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['configured_groups'] = [
      '#type'       => 'table',
      '#header'     => [
        $this->t('Asset group'),
        $this->t('Allowed media types'),
        $this->t('Operations'),
      ],
      '#empty'      => $this->t('No asset groups configured. Add a group above or enable "Allow all asset processing".'),
    ];

    foreach ($stored_groups as $uuid => $group_config) {
      $name  = $group_config['name'] ?? $uuid;
      $types = array_filter((array) ($group_config['media_types'] ?? []));
      // Show human-readable bundle labels.
      $type_labels = empty($types)
        ? [$this->t('All types')]
        : array_map(fn($id) => $bundle_options[$id] ?? $id, $types);

      $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['configured_groups'][$uuid] = [
        'name'        => ['#markup' => htmlspecialchars($name)],
        'media_types' => ['#markup' => implode(', ', $type_labels)],
        'remove'      => [
          '#type'                    => 'submit',
          '#value'                   => $this->t('Remove'),
          '#name'                    => 'remove_group_' . $uuid,
          '#submit'                  => ['::removeGroupFromConfig'],
          '#limit_validation_errors' => [],
          '#ajax'                    => [
            'callback' => '::ajaxGroupsWrapper',
            'wrapper'  => 'asset-created-groups-wrapper',
          ],
          '#attributes' => ['class' => ['button--danger']],
        ],
      ];
    }

    // Registered webhook status table.
    $form['status'] = [
      '#type'  => 'details',
      '#title' => $this->t('Current registration status'),
      '#open'  => TRUE,
    ];

    $rows = [];
    foreach ($this->webhookManager->getEventTypes() as $event_type) {
      $id      = $stored_ids[$event_type] ?? NULL;
      $enabled = in_array($event_type, $enabled_types, TRUE);
      $rows[]  = [
        self::EVENT_TYPE_INFO[$event_type]['label'] ?? $event_type,
        $enabled ? $this->t('Yes') : $this->t('No'),
        $id ?? $this->t('Not registered'),
        $id ? $this->t('✓ Registered') : $this->t('–'),
      ];
    }

    $form['status']['table'] = [
      '#type'   => 'table',
      '#header' => [
        $this->t('Event type'),
        $this->t('Enabled'),
        $this->t('Webhook configuration ID'),
        $this->t('Status'),
      ],
      '#rows'   => $rows,
    ];

    // Actions.
    $form['actions_group'] = [
      '#type'  => 'details',
      '#title' => $this->t('Webhook actions'),
      '#open'  => TRUE,
    ];
    // Disable the quick-registration button while all essential webhooks are
    // already registered so it cannot be clicked accidentally and override the
    // stored configuration.
    $essential_types      = $this->webhookManager->getEssentialEventTypes();
    $essential_registered = empty(array_diff($essential_types, array_keys((array) $stored_ids)));

    $form['actions_group']['register_essential'] = [
      '#type'                  => 'submit',
      '#value'                 => $this->t('Register essential webhooks'),
      '#submit'                => ['::submitRegisterEssential'],
      '#button_type'           => 'primary',
      '#disabled'              => $essential_registered,
      '#limit_validation_errors' => [],
      '#description'           => $essential_registered
        ? $this->t('All essential webhooks are already registered.')
        : $this->t('Registers asset_deleted, asset_metadata_value_updated, and asset_version_added.'),
    ];
    $form['actions_group']['register_selected'] = [
      '#type'   => 'submit',
      '#value'  => $this->t('Register selected webhooks'),
      '#submit' => ['::submitRegisterSelected'],
    ];
    $form['actions_group']['sync'] = [
      '#type'                  => 'submit',
      '#value'                 => $this->t('Sync from DAM'),
      '#submit'                => ['::submitSync'],
      '#limit_validation_errors' => [],
    ];
    $form['actions_group']['ping'] = [
      '#type'                  => 'submit',
      '#value'                 => $this->t('Ping all webhooks'),
      '#submit'                => ['::submitPing'],
      '#limit_validation_errors' => [],
    ];
    $form['actions_group']['deregister'] = [
      '#type'                  => 'submit',
      '#value'                 => $this->t('Deregister all webhooks'),
      '#submit'                => ['::submitDeregister'],
      '#limit_validation_errors' => [],
      '#attributes'            => ['class' => ['button--danger']],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    // Validate asset_created config only when asset_created is enabled.
    if (!$form_state->getValue('asset_created')) {
      return;
    }

    $allow_all = (bool) $form_state->getValue('webhook_asset_created_allow_all');
    $groups    = (array) ($this->config('acquia_dam_webhooks.settings')->get('webhook_asset_created_groups') ?? []);
    // Also check groups being built in form state.
    $groups_in_state = (array) ($form_state->get('asset_created_groups') ?? []);
    $all_groups = array_merge($groups, $groups_in_state);

    if (!$allow_all && empty($all_groups)) {
      $form_state->setError(
        $form['optional']['asset_created_wrapper']['asset_created_config'],
        $this->t('When "Allow all asset processing" is unchecked, at least one asset group must be configured.')
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $selected = $this->extractSelectedEventTypes($form_state);

    // Persist asset_created import config.
    $allow_all = (bool) $form_state->getValue('webhook_asset_created_allow_all');
    $groups    = (array) ($form_state->get('asset_created_groups')
      ?? $this->config('acquia_dam_webhooks.settings')->get('webhook_asset_created_groups')
      ?? []);

    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_enabled', (bool) $form_state->getValue('webhook_enabled'))
      ->set('webhook_sync_frequency', (int) $form_state->getValue('webhook_sync_frequency'))
      ->set('webhook_event_types', $selected)
      ->set('webhook_asset_created_allow_all', $allow_all)
      ->set('webhook_asset_created_groups', $groups)
      ->save();

    $this->messenger()->addStatus($this->t('Webhook settings saved.'));
  }

  /**
   * Saves settings and registers only the essential event types.
   */
  public function submitRegisterEssential(array &$form, FormStateInterface $form_state): void {
    $this->submitForm($form, $form_state);

    // Persist the essential event types as enabled in the stored configuration
    // so it stays in sync with what is registered. Health checks, cron sync,
    // the status table, and the checkbox defaults all key off the
    // webhook_event_types setting, so a button click must update it rather than
    // only registering remotely. The user's checked selection is preserved.
    $essential  = $this->webhookManager->getEssentialEventTypes();
    $configured = array_filter((array) ($this->config('acquia_dam_webhooks.settings')->get('webhook_event_types') ?? []));
    $merged     = array_values(array_unique(array_merge($configured, $essential)));
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', $merged)
      ->save();

    $this->registerTypes($essential);
  }

  /**
   * Saves settings and registers only the checked event types.
   */
  public function submitRegisterSelected(array &$form, FormStateInterface $form_state): void {
    $this->submitForm($form, $form_state);
    $selected = $this->extractSelectedEventTypes($form_state);

    if (empty($selected)) {
      $this->messenger()->addWarning($this->t('No event types selected. Check the event types you want to register first.'));
      return;
    }

    $this->registerTypes($selected);
  }

  /**
   * Triggers a health-check sync and reports results via messenger.
   */
  public function submitSync(array &$form, FormStateInterface $form_state): void {
    $summary = $this->webhookManager->syncFromDam();
    if (!empty($summary['ok'])) {
      $this->messenger()->addStatus($this->t('OK: @list', ['@list' => implode(', ', $summary['ok'])]));
    }
    if (!empty($summary['repaired'])) {
      $this->messenger()->addStatus($this->t('Re-registered: @list', ['@list' => implode(', ', $summary['repaired'])]));
    }
    if (!empty($summary['failed'])) {
      $this->messenger()->addError($this->t('Failed: @list', ['@list' => implode(', ', $summary['failed'])]));
    }
  }

  /**
   * Pings all registered webhooks and reports per-event results via messenger.
   */
  public function submitPing(array &$form, FormStateInterface $form_state): void {
    $results = $this->webhookManager->pingAll();
    if (empty($results)) {
      $this->messenger()->addWarning($this->t('No registered webhooks to ping.'));
      return;
    }
    foreach ($results as $type => $ok) {
      $label = self::EVENT_TYPE_INFO[$type]['label'] ?? $type;
      $ok
        ? $this->messenger()->addStatus($this->t('Ping OK for <em>@type</em>.', ['@type' => $label]))
        : $this->messenger()->addError($this->t('Ping FAILED for <em>@type</em>.', ['@type' => $label]));
    }
  }

  /**
   * Deregisters all webhooks from DAM and clears stored State.
   */
  public function submitDeregister(array &$form, FormStateInterface $form_state): void {
    $this->webhookManager->deregisterAll();

    // Deregistering must also clear the enabled event types from config, or
    // the cron health check and sync commands would silently re-register them
    // on the next run.
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', [])
      ->save();

    $this->messenger()->addStatus($this->t('All webhooks deregistered and cleared from State and configuration.'));
  }

  /**
   * AJAX callback: returns the groups wrapper after add/remove.
   */
  public function ajaxGroupsWrapper(array &$form, FormStateInterface $form_state): array {
    return $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper'];
  }

  /**
   * AJAX callback: rebuilds the add-group fieldset when group_uuid changes.
   *
   * Pre-populates enable_filter and group_media_types with the stored values
   * for the newly selected group, or resets them when none is selected.
   * Matches BulkImportConfigForm::updateAssetsContainer() behaviour.
   */
  public function ajaxUpdateGroupFilter(array &$form, FormStateInterface $form_state): array {
    $uuid          = $form_state->getValue('group_uuid', '');
    $stored_groups = (array) ($form_state->get('asset_created_groups')
      ?? $this->config('acquia_dam_webhooks.settings')->get('webhook_asset_created_groups')
      ?? []);

    $existing    = $stored_groups[$uuid] ?? NULL;
    $preselected = $existing ? array_values((array) ($existing['media_types'] ?? [])) : [];
    $has_filter  = !empty($preselected);

    // Reset all media type checkboxes then apply stored state.
    $add_group = &$form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group'];
    if (isset($add_group['group_media_types']['#options'])) {
      foreach (array_keys($add_group['group_media_types']['#options']) as $key) {
        $add_group['group_media_types'][$key]['#checked'] = in_array($key, $preselected, TRUE);
      }
    }
    $add_group['enable_filter']['#checked'] = $has_filter;

    return $add_group;
  }

  /**
   * Submit handler: adds or updates a group in the in-progress config.
   */
  public function addGroupToConfig(array &$form, FormStateInterface $form_state): void {
    $uuid = $form_state->getValue('group_uuid');
    if (empty($uuid)) {
      return;
    }

    $asset_groups  = $this->getAssetGroups($form_state);
    $name          = $asset_groups[$uuid] ?? $uuid;
    $enable_filter = (bool) $form_state->getValue('enable_filter');
    $media_types   = $enable_filter
      ? array_keys(array_filter((array) $form_state->getValue('group_media_types', [])))
      : [];

    $groups = (array) ($form_state->get('asset_created_groups')
      ?? $this->config('acquia_dam_webhooks.settings')->get('webhook_asset_created_groups')
      ?? []);

    $groups[$uuid] = ['name' => $name, 'media_types' => $media_types];
    $form_state->set('asset_created_groups', $groups);

    // Reset both form state values AND user input so the AJAX rebuild renders
    // the add-group sub-form blank (same behaviour as BulkImportConfigForm).
    $form_state->setValue('group_uuid', '');
    $form_state->setValue('enable_filter', FALSE);
    $form_state->setValue('group_media_types', []);

    $user_input                      = $form_state->getUserInput();
    $user_input['group_uuid']        = '';
    $user_input['enable_filter']     = FALSE;
    $user_input['group_media_types'] = [];
    $form_state->setUserInput($user_input);

    $form_state->setRebuild();
  }

  /**
   * Submit handler: removes a group from the in-progress config.
   */
  public function removeGroupFromConfig(array &$form, FormStateInterface $form_state): void {
    $triggering = $form_state->getTriggeringElement();
    $uuid       = str_replace('remove_group_', '', $triggering['#name'] ?? '');
    if (empty($uuid)) {
      return;
    }

    $groups = (array) ($form_state->get('asset_created_groups')
      ?? $this->config('acquia_dam_webhooks.settings')->get('webhook_asset_created_groups')
      ?? []);

    unset($groups[$uuid]);
    $form_state->set('asset_created_groups', $groups);

    // If the removed group was selected in the add-group sub-form, reset it.
    if ($form_state->getValue('group_uuid') === $uuid) {
      $form_state->setValue('group_uuid', '');
      $form_state->setValue('enable_filter', FALSE);
      $form_state->setValue('group_media_types', []);

      $user_input                      = $form_state->getUserInput();
      $user_input['group_uuid']        = '';
      $user_input['enable_filter']     = FALSE;
      $user_input['group_media_types'] = [];
      $form_state->setUserInput($user_input);
    }

    $form_state->setRebuild();
  }

  /**
   * Returns asset groups as [uuid => name], cached in form state.
   */
  private function getAssetGroups(FormStateInterface $form_state): array {
    if ($form_state->has('asset_group_options')) {
      return $form_state->get('asset_group_options');
    }

    $options = [];
    try {
      $response = $this->clientFactory->getSiteClient()->getAssetGroups();
      if (!empty($response['items'])) {
        $options = array_column($response['items'], 'name', 'uuid');
      }
    }
    catch (\Exception $e) {
      // Fail gracefully — the select will be empty but form still renders.
    }

    $form_state->set('asset_group_options', $options);
    return $options;
  }

  /**
   * Returns DAM-sourced Drupal media bundle options as [id => label].
   */
  private function getDamMediaBundleOptions(): array {
    $media_types = $this->entityTypeManager->getStorage('media_type')->loadMultiple();
    $options     = [];
    foreach ($media_types as $id => $media_type) {
      if ($media_type->getSource() instanceof Asset) {
        $options[$id] = $media_type->label();
      }
    }
    return $options;
  }

  /**
   * Extracts the checked event types from the form state.
   */
  private function extractSelectedEventTypes(FormStateInterface $form_state): array {
    $selected = [];
    foreach (array_keys(self::EVENT_TYPE_INFO) as $event_type) {
      if ($form_state->getValue($event_type)) {
        $selected[] = $event_type;
      }
    }
    return $selected;
  }

  /**
   * Calls register() restricted to $types, then shows messenger feedback.
   */
  private function registerTypes(array $types): void {
    // Temporarily override webhook_event_types so register() only
    // processes the requested types.
    $original = $this->config('acquia_dam_webhooks.settings')->get('webhook_event_types');
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', $types)
      ->save();

    try {
      $registered = $this->webhookManager->register();
    }
    finally {
      // Always restore original selection, even if register() throws.
      $this->config('acquia_dam_webhooks.settings')
        ->set('webhook_event_types', $original)
        ->save();
    }

    $errors = $this->webhookManager->getLastErrors();

    if (empty($registered)) {
      if (!empty($errors)) {
        foreach ($errors as $type => $message) {
          $label = self::EVENT_TYPE_INFO[$type]['label'] ?? $type;
          $this->messenger()->addError($this->t('Could not register webhook for <em>@type</em>: @message', [
            '@type'    => $label,
            '@message' => $message,
          ]));
        }
      }
      else {
        $this->messenger()->addWarning($this->t('No webhooks were registered. See the log for details.'));
      }
      return;
    }

    foreach ($registered as $type => $id) {
      $label = self::EVENT_TYPE_INFO[$type]['label'] ?? $type;
      $this->messenger()->addStatus($this->t('Registered webhook for <em>@type</em> (ID: @id).', [
        '@type' => $label,
        '@id' => $id,
      ]));
    }
  }

  /**
   * Returns TRUE when the delivery URL resolves to a private/loopback address.
   *
   * Used to display a warning banner on dev/staging environments where
   * Acquia DAM cannot reach the site to push webhook events.
   *
   * @param string $url
   *   The absolute delivery URL built from the webhook receiver route.
   *
   * @return bool
   *   TRUE if the host resolves to a private or loopback address.
   */
  private function isPrivateDeliveryUrl(string $url): bool {
    $host = parse_url($url, PHP_URL_HOST);
    if (!$host) {
      return TRUE;
    }
    $host = trim($host, '[]');
    if (in_array(strtolower($host), ['localhost', 'localhost.localdomain'], TRUE)) {
      return TRUE;
    }
    if (strpos($host, '.') === FALSE && !filter_var($host, FILTER_VALIDATE_IP)) {
      return TRUE;
    }
    $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
      return FALSE;
    }
    foreach ([
      '127.0.0.0/8',
      '10.0.0.0/8',
      '172.16.0.0/12',
      '192.168.0.0/16',
      '169.254.0.0/16',
      '::1/128',
      'fc00::/7',
      'fe80::/10',
    ] as $cidr) {
      [$range, $prefix] = explode('/', $cidr);
      if ($this->ipInCidr($ip, $range, (int) $prefix)) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * Checks whether a given IP address falls within a CIDR range.
   *
   * Supports both IPv4 and IPv6 by using inet_pton for binary comparison.
   *
   * @param string $ip
   *   The IP address to test (dotted-decimal or colon-hex notation).
   * @param string $range
   *   The base IP of the CIDR range.
   * @param int $prefix
   *   The CIDR prefix length (e.g. 8, 16, 24, 128).
   *
   * @return bool
   *   TRUE if $ip falls within the $range/$prefix block.
   */
  private function ipInCidr(string $ip, string $range, int $prefix): bool {
    $ip_bin = inet_pton($ip);
    $range_bin = inet_pton($range);
    if ($ip_bin === FALSE || $range_bin === FALSE || strlen($ip_bin) !== strlen($range_bin)) {
      return FALSE;
    }
    $bits = strlen($ip_bin) * 8;
    $mask = str_repeat("\xFF", (int) ($prefix / 8));
    if ($prefix % 8) {
      $mask .= chr(0xFF & (0xFF << (8 - ($prefix % 8))));
    }
    $mask = str_pad($mask, (int) ($bits / 8), "\x00");
    return ($ip_bin & $mask) === ($range_bin & $mask);
  }

}
