<?php

namespace Drupal\meck_legistar\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_legistar\LegistarImporter;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Per-site settings for the Legistar meeting import.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * The Legistar importer.
   *
   * @var \Drupal\meck_legistar\LegistarImporter
   */
  protected LegistarImporter $importer;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->importer = $container->get('meck_legistar.importer');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['meck_legistar.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_legistar_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('meck_legistar.settings');
    $value = fn(string $key) => $config->get($key) ?? LegistarImporter::DEFAULTS[$key];

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Import Legistar meetings on this site'),
      '#description' => $this->t('When enabled, meetings are imported as Event content and kept in sync automatically.'),
      '#default_value' => $value('enabled'),
    ];

    $form['source'] = [
      '#type' => 'details',
      '#title' => $this->t('Legistar source'),
      '#open' => TRUE,
    ];
    $form['source']['client'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Legistar client name'),
      '#required' => TRUE,
      '#default_value' => $value('client'),
    ];
    $form['source']['body_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Meeting body'),
      '#description' => $this->t('Only meetings of this body are imported. Must match the name in Legistar exactly.'),
      '#required' => TRUE,
      '#default_value' => $value('body_name'),
    ];
    $form['source']['days_back'] = [
      '#type' => 'number',
      '#title' => $this->t('Days of past meetings to keep in sync'),
      '#description' => $this->t('Past meetings within this window are still updated, for example when an agenda is published late. Upcoming meetings are always included.'),
      '#min' => 0,
      '#required' => TRUE,
      '#default_value' => $value('days_back'),
    ];
    $form['source']['interval_hours'] = [
      '#type' => 'number',
      '#title' => $this->t('Hours between imports'),
      '#min' => 1,
      '#required' => TRUE,
      '#default_value' => $value('interval_hours'),
    ];

    $form['template'] = [
      '#type' => 'details',
      '#title' => $this->t('Event template'),
      '#description' => $this->t('Title, date, summary and details are rewritten whenever Legistar changes a meeting. Category, image and address are only set when an Event is first created. A meeting marked cancelled or postponed in Legistar stays published, with "Will not be held:" or "Postponed:" before its title (the site never says "cancelled"); a meeting deleted from Legistar is unpublished.'),
      '#open' => TRUE,
    ];
    $form['template']['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title'),
      '#maxlength' => 255,
      '#required' => TRUE,
      '#default_value' => $value('title'),
    ];
    $form['template']['summary'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Summary'),
      '#rows' => 2,
      '#required' => TRUE,
      '#default_value' => $value('summary'),
    ];
    $form['template']['details'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Details'),
      '#description' => $this->t('HTML. @token is replaced by a link to the accessible agenda once Legistar publishes it, and by a general note about agendas before then.', ['@token' => LegistarImporter::AGENDA_TOKEN]),
      '#rows' => 14,
      '#required' => TRUE,
      '#default_value' => $value('details'),
    ];
    $form['template']['duration'] = [
      '#type' => 'number',
      '#title' => $this->t('Meeting length'),
      '#description' => $this->t('Legistar only provides a start time, so the end time is the start plus this length.'),
      '#field_suffix' => $this->t('minutes'),
      '#min' => 0,
      '#required' => TRUE,
      '#default_value' => $value('duration'),
    ];

    $form['template']['publish'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Publish new meetings immediately'),
      '#description' => $this->t('When unchecked, new meetings are created as drafts for an editor to review.'),
      '#default_value' => $value('publish'),
    ];

    $options = [];
    foreach ($this->categoryTerms() as $term) {
      $options[$term->id()] = $term->label();
    }
    $form['template']['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Event category'),
      '#description' => $this->t('Also used to recognise a meeting that was already entered by hand: an existing Event in this category on the same day is updated instead of a duplicate being created.'),
      '#options' => $options,
      '#empty_option' => $this->t('- None -'),
      '#default_value' => $value('category'),
    ];
    if ($this->entityTypeManager->hasDefinition('media')) {
      $image_id = $this->importer->imageId();
      $image = $image_id ? $this->entityTypeManager->getStorage('media')->load($image_id) : NULL;
      $bundles = $this->imageBundles();
      if ($bundles && MediaPicker::available()) {
        $form['template']['image'] = [
          '#type' => 'meck_media_picker',
          '#title' => $this->t('Header image'),
          '#description' => $this->t("@help Defaults to the Government Center photo (mc-facility-cmgc-from-plaza3.jpg) when it is in this site's library.", ['@help' => MediaPicker::chooseHelp($bundles, TRUE)]),
          '#allowed_bundles' => $bundles,
          '#media_kind' => 'image',
          '#dam_default' => TRUE,
          '#meck_media_picker' => TRUE,
          '#default_value' => $image?->id(),
        ];
      }
      else {
        // The picker is unavailable: keep the saved image.
        $form['template']['image'] = [
          '#type' => 'value',
          '#value' => ['target_id' => $image ? 'media:' . $image->id() : ''],
        ];
      }
    }
    $form['template']['address_line1'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Street address'),
      '#default_value' => $value('address_line1'),
    ];
    $form['template']['locality'] = [
      '#type' => 'textfield',
      '#title' => $this->t('City'),
      '#default_value' => $value('locality'),
    ];
    $form['template']['administrative_area'] = [
      '#type' => 'textfield',
      '#title' => $this->t('State'),
      '#size' => 4,
      '#maxlength' => 2,
      '#default_value' => $value('administrative_area'),
    ];
    $form['template']['postal_code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('ZIP code'),
      '#size' => 10,
      '#default_value' => $value('postal_code'),
    ];

    $form = parent::buildForm($form, $form_state);
    $form['actions']['import'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save and import now'),
      '#submit' => ['::submitForm', '::importNow'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    $config = $this->config('meck_legistar.settings');
    $text = [
      'client',
      'body_name',
      'title',
      'summary',
      'details',
      'address_line1',
      'locality',
      'administrative_area',
      'postal_code',
    ];
    foreach ($text as $key) {
      $config->set($key, trim((string) $form_state->getValue($key)));
    }
    foreach (['days_back', 'interval_hours', 'duration'] as $key) {
      $config->set($key, (int) $form_state->getValue($key));
    }
    $config->set('category', $form_state->getValue('category') ? (int) $form_state->getValue('category') : NULL);
    if ($this->entityTypeManager->hasDefinition('media')) {
      // The picker gives "media:ID"; the setting holds the media UUID.
      $picked = $form_state->getValue('image');
      $picked = (string) (is_array($picked) ? ($picked['target_id'] ?? '') : $picked);
      $media = preg_match('/(\d+)$/', $picked, $match) ? $this->entityTypeManager->getStorage('media')->load($match[1]) : NULL;
      $config->set('image', $media?->uuid());
    }
    $config
      ->set('enabled', (bool) $form_state->getValue('enabled'))
      ->set('publish', (bool) $form_state->getValue('publish'))
      ->save();
  }

  /**
   * Submit handler: runs the import straight away.
   */
  public function importNow(array &$form, FormStateInterface $form_state) {
    try {
      $counts = $this->importer->import();
      $this->messenger()->addStatus($this->t('Legistar import finished: @created created, @updated updated, @unchanged unchanged, @removed removed, @skipped skipped.', [
        '@created' => $counts['created'],
        '@updated' => $counts['updated'],
        '@unchanged' => $counts['unchanged'],
        '@removed' => $counts['removed'],
        '@skipped' => $counts['skipped'],
      ]));
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($this->t('Legistar import failed: @message', ['@message' => $e->getMessage()]));
    }
  }

  /**
   * Returns the media types the Event image field accepts.
   *
   * @return string[]
   *   Media type IDs.
   */
  protected function imageBundles(): array {
    $field = $this->entityTypeManager->getStorage('field_config')->load('node.' . LegistarImporter::BUNDLE . '.field_image');
    $bundles = $field ? ($field->getSetting('handler_settings')['target_bundles'] ?? []) : [];
    return array_values(array_filter(array_map('strval', (array) $bundles)));
  }

  /**
   * Loads the event category terms offered in the form.
   *
   * @return \Drupal\Core\Entity\EntityInterface[]
   *   Terms of the events_category vocabulary, if it exists.
   */
  protected function categoryTerms(): array {
    if (!$this->entityTypeManager->hasDefinition('taxonomy_term')) {
      return [];
    }
    return $this->entityTypeManager->getStorage('taxonomy_term')->loadByProperties(['vid' => 'events_category']);
  }

}
