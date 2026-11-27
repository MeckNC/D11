<?php

declare(strict_types=1);

namespace Drupal\meck_global_content\Form;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_global_content\GlobalContent;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Run cron > Global content sync: copy www's shared content here now.
 */
class SyncNowForm extends FormBase {

  public function __construct(protected GlobalContent $global, protected DateFormatterInterface $dateFormatter) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_global_content.sync'), $container->get('date.formatter'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_global_content_sync_now';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    if ($this->global->isSource()) {
      $form['note'] = [
        '#markup' => '<p>' . $this->t('This is www, which shares the content. Choose what is shared in <a href=":url">Appearance &gt; Meck Global Content</a>; every other site copies it when code is deployed or when someone runs Global content sync there.', [
          ':url' => Url::fromRoute('meck_global_content.settings')->toString(),
        ]) . '</p>',
      ];
      return $form;
    }
    $last = $this->global->lastSync();
    $form['note'] = [
      '#markup' => '<p>' . $this->t('Copies the shared blocks and redirects from @host to this site now. It also runs on every deploy; it never runs on a schedule.', ['@host' => $this->global->sourceHost()]) . '</p>',
    ];
    $form['last'] = [
      '#type' => 'item',
      '#title' => $this->t('Last sync'),
      '#markup' => $last['time']
        ? $this->t('@when: @result', [
          '@when' => $this->dateFormatter->format((int) $last['time'], 'short'),
          '@result' => $last['ok'] ? $last['message'] : $this->t('failed (@m); nothing was changed', ['@m' => $last['message']]),
        ])
        : $this->t('Never'),
    ];
    if (!empty($last['report'])) {
      $form['report'] = ['#theme' => 'item_list', '#items' => array_map('strval', (array) $last['report'])];
    }
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Sync now'), '#button_type' => 'primary'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $result = $this->global->sync();
    if (!$result['ok']) {
      $this->messenger()->addError($this->t('Global content sync failed: @m. Nothing was changed.', ['@m' => $result['message']]));
      return;
    }
    $this->messenger()->addStatus($this->t('Synced from www: @m.', ['@m' => $result['message']]));
    foreach ($result['report'] as $line) {
      $this->messenger()->addStatus($line);
    }
    if (!$result['report']) {
      $this->messenger()->addStatus($this->t('Everything was already up to date.'));
    }
  }

}
