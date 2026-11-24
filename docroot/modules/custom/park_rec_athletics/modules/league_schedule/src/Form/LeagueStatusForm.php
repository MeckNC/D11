<?php

declare(strict_types=1);

namespace Drupal\league_schedule\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\league_schedule\LeagueStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Publish, unpublish or archive a league.
 */
class LeagueStatusForm extends FormBase {

  public function __construct(protected LeagueStorage $storage) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('league_schedule.storage'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'league_schedule_status_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?array $league = NULL): array {
    $form_state->set('league_id', $league['id']);
    $form['#attributes']['class'][] = 'ls-status-form';
    $form['status'] = [
      '#type' => 'select',
      '#title' => $this->t('League status'),
      '#options' => LeagueStorage::statusLabels(),
      '#default_value' => $league['status'],
      '#description' => $this->t('Published leagues show on pages and on sport, age group, season and facility pages.'),
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save status'),
      '#attributes' => ['class' => ['usa-button']],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->storage->setStatus((int) $form_state->get('league_id'), (string) $form_state->getValue('status'));
    $this->messenger()->addStatus($this->t('Status saved.'));
  }

}
