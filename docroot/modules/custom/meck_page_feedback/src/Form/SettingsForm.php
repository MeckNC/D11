<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback\Form;

use Drupal\Component\Utility\EmailValidatorInterface;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Page feedback settings (/admin/config/content/page-feedback).
 */
final class SettingsForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config,
    protected EntityTypeBundleInfoInterface $bundleInfo,
    protected StateInterface $state,
    protected EmailValidatorInterface $emailValidator,
  ) {
    parent::__construct($config_factory, $typed_config);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('entity_type.bundle.info'),
      $container->get('state'),
      $container->get('email.validator'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_page_feedback_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['meck_page_feedback.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $c = $this->config('meck_page_feedback.settings');
    $types = [];
    foreach ($this->bundleInfo->getBundleInfo('node') as $bundle => $info) {
      $types[$bundle] = $info['label'];
    }

    $form['placement'] = [
      '#type' => 'details',
      '#title' => $this->t('Where the widget shows'),
      '#open' => TRUE,
    ];
    $form['placement']['auto_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add the widget to the bottom of pages automatically'),
      '#default_value' => (bool) $c->get('auto_enabled'),
      '#description' => $this->t('Shows after the page content, above the footer, on every page of the content types below, including new pages, and on other public pages. Paths listed below, and pages that already have the Page feedback block, do not get a second one.'),
    ];
    $form['placement']['node_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Content types'),
      '#options' => $types,
      '#default_value' => (array) $c->get('node_types'),
      '#states' => ['visible' => [':input[name="auto_enabled"]' => ['checked' => TRUE]]],
    ];
    $form['placement']['exclude_paths'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Paths to leave out'),
      '#default_value' => (string) $c->get('exclude_paths'),
      '#rows' => 5,
      '#description' => $this->t('One path per line, starting with “/”. Use * as a wildcard, for example /elections/* . Checked against the page’s alias and its /node/123 path.'),
      '#states' => ['visible' => [':input[name="auto_enabled"]' => ['checked' => TRUE]]],
    ];

    $form['widget'] = [
      '#type' => 'details',
      '#title' => $this->t('Widget text and style'),
      '#open' => FALSE,
      '#tree' => TRUE,
      '#description' => $this->t('Used by automatic placement, and by blocks that leave a setting empty.'),
    ];
    $form['widget'] += WidgetSettingsElements::elements([
      'heading' => $c->get('question'),
      'heading_level' => $c->get('heading_level'),
      'heading_display' => $c->get('heading_display'),
      'heading_highlight' => $c->get('heading_highlight'),
      'heading_center' => $c->get('heading_center'),
      'button_color' => $c->get('button_color'),
      'text_size' => $c->get('text_size'),
    ]);
    $form['widget']['contact_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('“Contact us” link'),
      '#default_value' => (string) $c->get('contact_url'),
      '#maxlength' => 255,
      '#description' => $this->t('Where people go for help or an answer (for example CharMeck 311). A full URL or a path starting with “/”. Empty: no link.'),
    ];

    $form['report'] = [
      '#type' => 'details',
      '#title' => $this->t('Report'),
      '#open' => FALSE,
    ];
    $form['report']['threshold'] = [
      '#type' => 'number',
      '#title' => $this->t('Flag pages below this helpful %'),
      '#default_value' => (int) $c->get('threshold'),
      '#min' => 1,
      '#max' => 100,
      '#field_suffix' => '%',
    ];
    $form['report']['min_responses'] = [
      '#type' => 'number',
      '#title' => $this->t('Minimum responses before a page can be flagged'),
      '#default_value' => (int) $c->get('min_responses'),
      '#min' => 1,
      '#max' => 1000,
    ];

    $form['data'] = [
      '#type' => 'details',
      '#title' => $this->t('Data and limits'),
      '#open' => FALSE,
    ];
    $form['data']['purge_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Delete responses older than (days)'),
      '#default_value' => (int) $c->get('purge_days'),
      '#min' => 0,
      '#max' => 3650,
      '#description' => $this->t('Checked once a day by cron. 0 keeps responses until you delete them (drush meck-feedback:purge).'),
    ];
    $form['data']['flood_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Most responses per visitor per hour'),
      '#default_value' => (int) $c->get('flood_limit'),
      '#min' => 1,
      '#max' => 1000,
      '#description' => $this->t('Uses core flood control. A visitor can also respond at most 3 times an hour on the same page.'),
    ];

    $form['digest'] = [
      '#type' => 'details',
      '#title' => $this->t('Weekly email'),
      '#open' => FALSE,
    ];
    $form['digest']['digest_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send a weekly summary email'),
      '#default_value' => (bool) $c->get('digest_enabled'),
      '#description' => $this->t('Counts and the pages below the flag threshold. Comment text is not included. Sent by cron.'),
    ];
    $form['digest']['digest_email'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Send to'),
      '#default_value' => (string) $c->get('digest_email'),
      '#maxlength' => 255,
      '#description' => $this->t('One or more email addresses, separated by commas.'),
      '#states' => ['visible' => [':input[name="digest_enabled"]' => ['checked' => TRUE]]],
    ];

    $form['links'] = [
      '#markup' => '<p>' . $this->t('<a href=":report">Open the Page feedback report</a>', [':report' => Url::fromRoute('meck_page_feedback.report')->toString()]) . '</p>',
      '#weight' => 100,
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    $types = array_filter((array) $form_state->getValue('node_types'));
    if ($form_state->getValue('auto_enabled') && !$types) {
      $form_state->setErrorByName('node_types', $this->t('Choose at least one content type for automatic placement.'));
    }
    foreach (preg_split('/\R/', (string) $form_state->getValue('exclude_paths')) as $line) {
      $line = trim($line);
      if ($line !== '' && $line[0] !== '/' && $line !== '<front>') {
        $form_state->setErrorByName('exclude_paths', $this->t('Paths must start with “/”: %path', ['%path' => $line]));
      }
    }
    $contact = trim((string) $form_state->getValue(['widget', 'contact_url']));
    if ($contact !== '' && !str_starts_with($contact, '/') && !(UrlHelper::isValid($contact, TRUE) && preg_match('#^https?://#i', $contact))) {
      $form_state->setErrorByName('widget][contact_url', $this->t('Enter a full URL (https://…) or a path starting with “/”.'));
    }
    if ($form_state->getValue('digest_enabled')) {
      $emails = array_filter(array_map('trim', explode(',', (string) $form_state->getValue('digest_email'))));
      if (!$emails) {
        $form_state->setErrorByName('digest_email', $this->t('Enter an email address for the weekly email.'));
      }
      foreach ($emails as $email) {
        if (!$this->emailValidator->isValid($email)) {
          $form_state->setErrorByName('digest_email', $this->t('%email is not a valid email address.', ['%email' => $email]));
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $widget = WidgetSettingsElements::normalize((array) $form_state->getValue('widget'));
    $config = $this->config('meck_page_feedback.settings');
    $was_on = (bool) $config->get('auto_enabled');
    $on = (bool) $form_state->getValue('auto_enabled');
    $emails = implode(', ', array_filter(array_map('trim', explode(',', (string) $form_state->getValue('digest_email')))));
    $config
      ->set('auto_enabled', $on)
      ->set('node_types', array_values(array_keys(array_filter((array) $form_state->getValue('node_types')))))
      ->set('exclude_paths', trim(str_replace("\r\n", "\n", (string) $form_state->getValue('exclude_paths'))))
      ->set('question', $widget['heading'] ?: 'Was this page helpful?')
      ->set('heading_level', $widget['heading_level'])
      ->set('heading_display', $widget['heading_display'])
      ->set('heading_highlight', $widget['heading_highlight'])
      ->set('heading_center', $widget['heading_center'])
      ->set('button_color', $widget['button_color'])
      ->set('text_size', $widget['text_size'])
      ->set('contact_url', trim((string) $form_state->getValue(['widget', 'contact_url'])))
      ->set('threshold', (int) $form_state->getValue('threshold'))
      ->set('min_responses', (int) $form_state->getValue('min_responses'))
      ->set('purge_days', (int) $form_state->getValue('purge_days'))
      ->set('flood_limit', (int) $form_state->getValue('flood_limit'))
      ->set('digest_enabled', (bool) $form_state->getValue('digest_enabled'))
      ->set('digest_email', $emails)
      ->save();
    if ($on && !$was_on) {
      $this->state->set('meck_page_feedback.enabled_since', \Drupal::time()->getRequestTime());
    }
    // Node render caches carry the settings tag; tabs show where it is.
    Cache::invalidateTags(['meck_page_feedback:node']);
    parent::submitForm($form, $form_state);
  }

}
