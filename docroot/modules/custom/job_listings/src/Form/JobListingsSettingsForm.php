<?php

declare(strict_types=1);

namespace Drupal\job_listings\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\job_listings\JobListingsFeed;

/**
 * Settings for the jobs feed.
 */
final class JobListingsSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'job_listings_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['job_listings.settings'];
  }

  /**
   * Field labels.
   */
  protected function fieldLabels(): array {
    return [
      'title' => $this->t('Job title'),
      'url' => $this->t('Link to the job posting'),
      'department' => $this->t('Department'),
      'salary' => $this->t('Salary'),
      'closes' => $this->t('Closing date'),
      'type' => $this->t('Job type (full time, part time)'),
      'description' => $this->t('Short description (optional, plain text, first 300 characters)'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('job_listings.settings');
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('Job openings blocks set to "From the jobs feed" read this feed. It can be RSS, Atom or JSON; the type is detected. The server fetches it, keeps it for the time below, and keeps the last good copy for when the feed is down. Cron also refreshes it.') . '</p>',
    ];
    $form['feed_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Feed URL'),
      '#maxlength' => 2048,
      '#default_value' => $config->get('feed_url'),
      '#description' => $this->t('Leave empty until the jobs feed is connected. Use https (http only for localhost testing). Redirects are not followed. Responses over 2 MB are refused. Do not put passwords or keys in this URL; if the feed ever needs one, read it from settings.php in custom code.'),
    ];
    $form['timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Timeout (seconds)'),
      '#min' => 1,
      '#max' => 30,
      '#default_value' => $config->get('timeout') ?: 5,
    ];
    $form['cache_ttl'] = [
      '#type' => 'number',
      '#title' => $this->t('Fetch the feed again after (seconds)'),
      '#min' => 60,
      '#max' => 86400,
      '#default_value' => $config->get('cache_ttl') ?: 900,
    ];
    $form['json_items'] = [
      '#type' => 'textfield',
      '#title' => $this->t('JSON only: where the list of jobs is'),
      '#maxlength' => 255,
      '#size' => 40,
      '#default_value' => $config->get('json_items'),
      '#description' => $this->t('A dot path such as <code>jobs</code> or <code>data.items</code>. Leave empty when the JSON is the list itself.'),
    ];
    $form['fields'] = [
      '#type' => 'details',
      '#title' => $this->t('Where each value is'),
      '#open' => TRUE,
      '#tree' => TRUE,
      '#description' => $this->t('For JSON, a dot path inside each job, such as <code>title</code> or <code>org.name</code>. For RSS or Atom, an element name inside each item; a prefix such as <code>job:salary</code> is allowed and ignored. RSS and Atom fall back to <code>title</code>, <code>link</code> and <code>category</code>. Closing dates can be any common date format. Leave a value empty when the feed does not have it.'),
    ];
    $fields = $config->get('fields') ?? [];
    foreach ($this->fieldLabels() as $key => $label) {
      $form['fields'][$key] = [
        '#type' => 'textfield',
        '#title' => $label,
        '#maxlength' => 255,
        '#size' => 40,
        '#default_value' => $fields[$key] ?? '',
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $url = trim((string) $form_state->getValue('feed_url'));
    if ($url !== '' && !JobListingsFeed::urlAllowed($url)) {
      $form_state->setErrorByName('feed_url', $this->t('The feed URL must be a full https:// URL (http only for localhost).'));
    }
    if ($url !== '' && preg_match('/[?&](api[_-]?key|key|token|password|secret)=/i', $url)) {
      $form_state->setErrorByName('feed_url', $this->t('Do not put keys, tokens or passwords in the feed URL. They would be stored in configuration.'));
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $fields = [];
    foreach (array_keys($this->fieldLabels()) as $key) {
      $fields[$key] = trim((string) $form_state->getValue(['fields', $key]));
    }
    $this->config('job_listings.settings')
      ->set('feed_url', trim((string) $form_state->getValue('feed_url')))
      ->set('timeout', (int) $form_state->getValue('timeout'))
      ->set('cache_ttl', (int) $form_state->getValue('cache_ttl'))
      ->set('json_items', trim((string) $form_state->getValue('json_items')))
      ->set('fields', $fields)
      ->save();
    Cache::invalidateTags([JobListingsFeed::TAG]);
    parent::submitForm($form, $form_state);
  }

}
