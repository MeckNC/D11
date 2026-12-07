<?php

declare(strict_types=1);

namespace Drupal\meck_shared_terms\Form;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_shared_terms\SharedTerms;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration > Meck Components > Shared terms.
 */
final class StatusForm extends FormBase {

  public function __construct(private readonly SharedTerms $terms, private readonly DateFormatterInterface $dates) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_shared_terms.sync'), $container->get('date.formatter'));
  }

  public function getFormId(): string {
    return 'meck_shared_terms_status';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $lists = $this->t('Department, Service type, Program type, Age group, News category, Events category and Facility category');
    if ($this->terms->isSource()) {
      $form['note'] = [
        '#markup' => '<p>' . $this->t('This is County: @lists are edited here (Structure > Taxonomy), and every other site follows within about 10 minutes, keeping the same IDs. Feed: <a href=":feed">@feed</a>.', [
          '@lists' => $lists,
          ':feed' => \Drupal\meck_shared_terms\SharedTerms::FEED_PATH,
          '@feed' => \Drupal\meck_shared_terms\SharedTerms::FEED_PATH,
        ]) . '</p>',
      ];
      return $form;
    }
    $status = $this->terms->status();
    $form['note'] = [
      '#markup' => '<p>' . $this->t('@lists come from County (@host) and are read-only here. This site checks for changes on cron, at most every 10 minutes.', ['@lists' => $lists, '@host' => $this->terms->sourceHost()]) . '</p>',
    ];
    $form['status'] = [
      '#theme' => 'item_list',
      '#items' => [
        $this->t('Last check: @when', ['@when' => $status['checked'] ? $this->dates->format((int) $status['checked'], 'medium') : $this->t('never')]),
        $this->t('Result: @ok @message', ['@ok' => $status['ok'] === FALSE ? $this->t('failed:') : '', '@message' => $status['message']]),
      ],
    ];
    // 1.2.0: local terms County doesn't have (kept, never deleted).
    foreach ($this->terms->localOnly() as $vid => $names) {
      if ($names) {
        $form['local_' . $vid] = [
          '#type' => 'details',
          '#title' => $this->t('@list: @count local term(s) County does not have', [
            '@list' => \Drupal\taxonomy\Entity\Vocabulary::load($vid)?->label() ?? $vid,
            '@count' => count($names),
          ]),
          '#open' => TRUE,
          'text' => ['#markup' => '<p>' . $this->t('These were made on this site before the list came from County. They are kept, so content tagged with them keeps them. Add them on County if they are still needed, or retag the content.') . '</p>'],
          'list' => ['#theme' => 'item_list', '#items' => array_values($names)],
        ];
      }
    }
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['load'] = ['#type' => 'submit', '#value' => $this->t('Load now')];
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->terms->refresh(TRUE);
    $status = $this->terms->status();
    $status['ok'] === FALSE
      ? $this->messenger()->addError($this->t('County could not be read: @m. The terms here are unchanged.', ['@m' => $status['message']]))
      : $this->messenger()->addStatus($this->t('Shared terms loaded: @m.', ['@m' => $status['message']]));
  }

}
