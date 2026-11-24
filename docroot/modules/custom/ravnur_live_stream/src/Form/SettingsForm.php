<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\ravnur_live_stream\Controller\LiveStatusController;
use Drupal\ravnur_live_stream\RavnurUrl;
use Drupal\ravnur_live_stream\StatusChangeLogger;
use Drupal\ravnur_live_stream\StreamData;
use Drupal\ravnur_live_stream\StreamStyles;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Site-wide settings for Ravnur Live Stream.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * Status-change log writer.
   */
  protected StatusChangeLogger $statusChangeLogger;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->statusChangeLogger = $container->get('ravnur_live_stream.status_change_logger');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ravnur_live_stream_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['ravnur_live_stream.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('ravnur_live_stream.settings');
    $form['allowed_hosts'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Allowed embed hosts'),
      '#default_value' => implode("\n", RavnurUrl::cleanHosts($config->get('allowed_hosts'))),
      '#rows' => 3,
      '#required' => TRUE,
      '#description' => $this->t('One host name per line, each ending in .ravnur.com (for example mecklenburg-embed.ravnur.com). Embed links from other hosts are refused, and existing cards whose host is removed stop showing. Your Content Security Policy needs <code>frame-src https://*.ravnur.com</code> (or these hosts).'),
    ];
    $form['player_page_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Default watch page'),
      '#default_value' => (string) $config->get('player_page_url'),
      '#description' => $this->t('Ravnur page for the live channel, used by the no-JavaScript “Watch on the Ravnur page” text link and print. Ravnur embed links cannot be opened outside an iframe.'),
    ];
    $form['past_meetings_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Default main button link'),
      '#default_value' => (string) $config->get('past_meetings_url'),
      '#description' => $this->t('Used by “Watch Past BOCC Meetings” unless a card sets its own link.'),
    ];
    $form['poster_media_types'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Poster media types'),
      '#default_value' => implode(', ', (array) ($config->get('poster_media_types') ?? [])),
      '#description' => $this->t('Comma-separated media type machine names that may be used as poster images, for example image, acquia_dam_image_asset.'),
    ];

    $form['live_status_endpoint'] = [
      '#type' => 'url',
      '#title' => $this->t('Live status: Ravnur channel list'),
      '#default_value' => LiveStatusController::endpoint((string) $config->get('live_status_endpoint')),
      '#description' => $this->t('Only used by cards with “Show “Live” or “Recorded” automatically” ticked (off by default). The public channel list of the Ravnur portal (an https://….ravnur.com address); a channel is live while it has an active live event. Read by this site at most once a minute. Default: @url.', ['@url' => LiveStatusController::DEFAULT_ENDPOINT]),
    ];

    $form['status_channel'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Live status: channel to watch for Live'),
      '#default_value' => StreamData::channel((string) $config->get('status_channel')) ?: StreamData::DEFAULT_STATUS_CHANNEL,
      '#maxlength' => 2048,
      '#size' => 30,
      '#required' => TRUE,
      '#description' => $this->t('The Ravnur channel whose active live event makes cards show “Live” (cards may override it). A channel id or a link ending in /embed/live/{id}. Default: @id, the Board of County Commissioners channel. Board meetings go live there even when a card embeds the 24/7 MeckTV channel (ny1WRe).', ['@id' => StreamData::DEFAULT_STATUS_CHANNEL]),
    ];

    $form['poll_on_cron'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Also poll live status on cron'),
      '#default_value' => (bool) $config->get('poll_on_cron'),
      '#description' => $this->t('Off by default. When on, cron checks the channel above (and the optional second channel) so Recorded↔Live flips are written to the log even if nobody visits a page with the badge. The same once-a-minute cache still applies. Leave off unless you need the log without page traffic.'),
    ];

    $form['cron_extra_channel'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Optional second channel to poll on cron'),
      '#default_value' => StreamData::channel((string) $config->get('cron_extra_channel')),
      '#maxlength' => 2048,
      '#size' => 30,
      '#description' => $this->t('Empty = only the channel above. Example: ny1WRe (homepage MeckTV) when meetings may also go live there. Used only when “Also poll live status on cron” is on.'),
      '#states' => [
        'visible' => [
          ':input[name="poll_on_cron"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $log_uri = $this->statusChangeLogger->logUri();
    $log_exists = $this->statusChangeLogger->logExists();
    $form['status_log'] = [
      '#type' => 'details',
      '#title' => $this->t('Live-status change log'),
      '#open' => TRUE,
      '#description' => $this->t('When a watched channel flips between Recorded and Live (or on the first successful read, a one-line baseline), this site writes a notice to the Drupal log (channel <code>ravnur_live_stream</code>) and appends a line to a text file. Ordinary polls are not logged. Timestamps use America/New_York. File: @uri (rotated to .1 at about 1&nbsp;MB).', [
        '@uri' => $log_uri !== '' ? $log_uri : $this->t('(not created yet)'),
      ]),
    ];
    $form['status_log']['download'] = [
      '#type' => 'link',
      '#title' => $this->t('Download status change log'),
      '#url' => Url::fromRoute('ravnur_live_stream.status_log_download'),
      '#attributes' => ['class' => ['button']],
      '#access' => $log_exists,
    ];
    $form['status_log']['download_empty'] = [
      '#type' => 'item',
      '#markup' => '<p>' . $this->t('No log file yet. Visit a page whose card has automatic Live/Recorded on, or turn on cron polling and run cron, to write the first baseline.') . '</p>',
      '#access' => !$log_exists,
    ];
    $form['status_log']['clear'] = [
      '#type' => 'link',
      '#title' => $this->t('Clear log'),
      '#url' => Url::fromRoute('ravnur_live_stream.status_log_clear'),
      '#attributes' => [
        'class' => ['button', 'button--danger'],
        'onclick' => 'return confirm("Clear the status change log and remembered baselines?");',
      ],
      '#access' => $log_exists,
    ];

    $rows = [];
    foreach (StreamStyles::STYLES as $key => $style) {
      $fail = StreamStyles::check($style);
      $rows[] = [
        $key,
        $style['label'],
        $style['classes'] ?: '-',
        $style['background'] . ' / ' . $style['text'],
        sprintf('%.2f:1', StreamStyles::ratio($style['text'], $style['background'])),
        $fail ? $this->t('Hidden: @f', ['@f' => implode('; ', $fail)]) : $this->t('Offered'),
      ];
    }
    $form['styles'] = [
      '#type' => 'details',
      '#title' => $this->t('Background palettes (contrast-checked)'),
      'table' => [
        '#type' => 'table',
        '#header' => [
          $this->t('Key'),
          $this->t('Label'),
          $this->t('Theme class'),
          $this->t('Fallback colors'),
          $this->t('Text contrast'),
          $this->t('Status'),
        ],
        '#rows' => $rows,
      ],
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $lines = preg_split('/[\s,]+/', strtolower((string) $form_state->getValue('allowed_hosts'))) ?: [];
    $lines = array_values(array_filter($lines));
    $bad = array_filter($lines, static fn (string $h): bool => !RavnurUrl::isRavnurHost($h));
    if ($bad) {
      $form_state->setErrorByName('allowed_hosts', $this->t('These are not *.ravnur.com host names: %hosts. Enter host names only, without https:// or paths.', ['%hosts' => implode(', ', $bad)]));
    }
    elseif (!$lines) {
      $form_state->setErrorByName('allowed_hosts', $this->t('Enter at least one host.'));
    }
    foreach (['player_page_url', 'past_meetings_url'] as $key) {
      $value = trim((string) $form_state->getValue($key));
      if ($value !== '' && StreamData::safeLink($value) === '') {
        $form_state->setErrorByName($key, $this->t('Enter an http(s) link.'));
      }
    }
    $endpoint = trim((string) $form_state->getValue('live_status_endpoint'));
    if ($endpoint !== '' && LiveStatusController::endpoint($endpoint) !== $endpoint) {
      $form_state->setErrorByName('live_status_endpoint', $this->t('Enter an https:// link on a .ravnur.com host.'));
    }
    if (StreamData::channel((string) $form_state->getValue('status_channel')) === '') {
      $form_state->setErrorByName('status_channel', $this->t('Enter a Ravnur channel id (letters, numbers, - and _), or a link ending in /embed/live/{id}.'));
    }
    $extra = trim((string) $form_state->getValue('cron_extra_channel'));
    if ($extra !== '' && StreamData::channel($extra) === '') {
      $form_state->setErrorByName('cron_extra_channel', $this->t('Enter a Ravnur channel id (letters, numbers, - and _), or a link ending in /embed/live/{id}, or leave empty.'));
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $hosts = RavnurUrl::cleanHosts(preg_split('/[\s,]+/', (string) $form_state->getValue('allowed_hosts')) ?: []);
    $types = array_values(array_filter(array_map('trim', explode(',', (string) $form_state->getValue('poster_media_types'))), static fn (string $t): bool => (bool) preg_match('/^[a-z0-9_]+$/', $t)));
    $this->config('ravnur_live_stream.settings')
      ->set('allowed_hosts', $hosts)
      ->set('player_page_url', StreamData::safeLink((string) $form_state->getValue('player_page_url')))
      ->set('past_meetings_url', StreamData::safeLink((string) $form_state->getValue('past_meetings_url')))
      ->set('poster_media_types', $types)
      ->set('live_status_endpoint', LiveStatusController::endpoint((string) $form_state->getValue('live_status_endpoint')))
      ->set('status_channel', StreamData::channel((string) $form_state->getValue('status_channel')) ?: StreamData::DEFAULT_STATUS_CHANNEL)
      ->set('poll_on_cron', (bool) $form_state->getValue('poll_on_cron'))
      ->set('cron_extra_channel', StreamData::channel((string) $form_state->getValue('cron_extra_channel')))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
