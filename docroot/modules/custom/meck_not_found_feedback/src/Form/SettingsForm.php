<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\Form;

use Drupal\Component\Utility\EmailValidatorInterface;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_not_found_feedback\HitRecorder;
use Drupal\meck_not_found_feedback\HitStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Page not found feedback settings (/admin/config/content/404-feedback).
 */
final class SettingsForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config,
    protected EmailValidatorInterface $emailValidator,
    protected HitStorage $storage,
    protected HitRecorder $recorder,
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
      $container->get('email.validator'),
      $container->get('meck_not_found_feedback.storage'),
      $container->get('meck_not_found_feedback.recorder'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_not_found_feedback_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['meck_not_found_feedback.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $c = $this->config('meck_not_found_feedback.settings');
    $form['#attached']['library'][] = 'meck_not_found_feedback/admin';
    $form['notice'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['mnf-notice']],
      '#value' => $this->t('Changes apply to every page that uses the “Page not found” component on this site. <a href=":report">See the Broken links report</a>.', [':report' => Url::fromRoute('meck_not_found_feedback.report')->toString()]),
    ];
    $form['comments_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the “What were you looking for?” comment box'),
      '#default_value' => (bool) $c->get('comments_enabled'),
    ];
    $form['show_path'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show “You tried to open: /path” to visitors'),
      '#default_value' => (bool) $c->get('show_path'),
      '#description' => $this->t('Only the address itself is shown. The page the visitor came from is never shown.'),
    ];
    $form['retention_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Keep data for (days)'),
      '#default_value' => (int) $c->get('retention_days'),
      '#min' => 30,
      '#max' => 730,
      '#step' => 1,
      '#required' => TRUE,
      '#field_suffix' => $this->t('days'),
      '#description' => $this->t('Hits and comments older than this are deleted by cron. 30 to 730 days.'),
    ];
    $form['ignore_patterns'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Ignore these paths (one per line, * allowed)'),
      '#default_value' => (string) $c->get('ignore_patterns'),
      '#rows' => 8,
      '#description' => $this->t('Bot and scanner noise. Matching hits are not saved at all. Start each path with “/”; “*” matches anything, for example /wp-admin* or *.php. Matched without the query string, ignoring upper and lower case.'),
    ];
    $form['skip_bots'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Skip known bots (by user agent)'),
      '#default_value' => (bool) $c->get('skip_bots'),
      '#description' => $this->t('Search engines, uptime monitors, scripts and security scanners. Requests without a user agent are skipped too.'),
    ];
    $form['digest_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email a weekly summary to (optional)'),
      '#default_value' => (string) $c->get('digest_email'),
      '#attributes' => ['placeholder' => 'webteam@example.gov', 'autocomplete' => 'off'],
      '#description' => $this->t('Sent by cron once a week: counts and the top broken addresses only. No comments or referrers.'),
    ];
    $form['advanced'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced'),
      '#open' => FALSE,
    ];
    $form['advanced']['internal_domains'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Our own domains (one per line, * allowed)'),
      '#default_value' => (string) $c->get('internal_domains'),
      '#rows' => 4,
      '#description' => $this->t('Referrers from these hosts count as “Internal” (from our own pages), along with this site’s own host. Example: *.mecknc.gov'),
    ];
    $form['advanced']['contact_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('“Contact us” link'),
      '#default_value' => (string) $c->get('contact_url'),
      '#maxlength' => 255,
      '#description' => $this->t('Shown in the note above the comment box and in the thank-you. A full URL or a path starting with “/”. Blocks can override it.'),
    ];
    $form['advanced']['flood_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Most saves per visitor per hour'),
      '#default_value' => (int) $c->get('flood_limit'),
      '#min' => 5,
      '#max' => 1000,
      '#required' => TRUE,
      '#description' => $this->t('For saved 404 hits and for comments, counted separately. Uses Drupal’s flood table, which keeps the IP address for one hour only and is not part of the report.'),
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    $days = (int) $form_state->getValue('retention_days');
    if ($days < 30 || $days > 730) {
      $form_state->setErrorByName('retention_days', $this->t('Keep data for 30 to 730 days.'));
    }
    $email = trim((string) $form_state->getValue('digest_email'));
    if ($email !== '' && !$this->emailValidator->isValid($email)) {
      $form_state->setErrorByName('digest_email', $this->t('Enter a valid email address.'));
    }
    foreach (self::lines((string) $form_state->getValue('ignore_patterns')) as $line) {
      if ($line[0] !== '/' && $line[0] !== '*') {
        $form_state->setErrorByName('ignore_patterns', $this->t('Ignore patterns must start with “/” or “*”: %line', ['%line' => $line]));
        break;
      }
    }
    foreach (self::lines((string) $form_state->getValue('internal_domains')) as $line) {
      if (!preg_match('/^(\*\.)?[a-z0-9*]([a-z0-9*\-]*[a-z0-9*])?(\.[a-z0-9*]([a-z0-9*\-]*[a-z0-9*])?)*$/i', $line)) {
        $form_state->setErrorByName('internal_domains', $this->t('Enter host names only, such as mecknc.gov or *.mecknc.gov: %line', ['%line' => $line]));
        break;
      }
    }
    $contact = trim((string) $form_state->getValue('contact_url'));
    if ($contact !== '' && !(($contact[0] === '/' && !str_starts_with($contact, '//')) || (preg_match('#^https?://#i', $contact) && UrlHelper::isValid($contact, TRUE)))) {
      $form_state->setErrorByName('contact_url', $this->t('Enter a full URL (https://…) or a path starting with “/”.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('meck_not_found_feedback.settings')
      ->set('comments_enabled', (bool) $form_state->getValue('comments_enabled'))
      ->set('show_path', (bool) $form_state->getValue('show_path'))
      ->set('retention_days', (int) $form_state->getValue('retention_days'))
      ->set('ignore_patterns', implode("\n", self::lines((string) $form_state->getValue('ignore_patterns'))))
      ->set('skip_bots', (bool) $form_state->getValue('skip_bots'))
      ->set('digest_email', trim((string) $form_state->getValue('digest_email')))
      ->set('internal_domains', implode("\n", array_map('strtolower', self::lines((string) $form_state->getValue('internal_domains')))))
      ->set('contact_url', trim((string) $form_state->getValue('contact_url')))
      ->set('flood_limit', (int) $form_state->getValue('flood_limit'))
      ->save();
    // Mark saved addresses that match the new ignore list (and unmark ones
    // that no longer match).
    $this->recorder->resetPatterns();
    $this->storage->syncIgnored(fn (string $path) => $this->recorder->isIgnored($path));
    parent::submitForm($form, $form_state);
  }

  /**
   * Non-empty trimmed lines, without duplicates.
   */
  public static function lines(string $text): array {
    return array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $text)), 'strlen')));
  }

}
