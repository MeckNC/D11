<?php

declare(strict_types=1);

namespace Drupal\league_schedule\Form;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\park_rec_athletics\AthleticsLists;
use Drupal\park_rec_athletics\ScorekeeperAccess;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Sport and age-group limits for one scorekeeper (shared with tournaments).
 */
class ScorekeeperLimitsForm extends FormBase {

  public function __construct(
    protected ScorekeeperAccess $scorekeeperAccess,
    protected AthleticsLists $lists,
    protected TimeInterface $time,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('park_rec_athletics.scorekeeper_access'),
      $container->get('park_rec_athletics.lists'),
      $container->get('datetime.time'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'league_schedule_scorekeeper_limits_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?UserInterface $user = NULL): array {
    $limits = $this->scorekeeperAccess->limits((int) $user->id());
    $form_state->set('uid', (int) $user->id());
    $form['#title'] = $this->t('Scorekeeper limits: @name', ['@name' => $user->getDisplayName()]);
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('These limits apply to leagues and tournaments.') . '</p>'
        . (!$user->hasRole(ScorekeeperAccess::ROLE) ? '<p>' . $this->t('This person does not have the "Parks & Rec scorekeeper" role, so these limits have no effect until the role is added.') . '</p>' : ''),
    ];
    $form['all'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Can score every sport and age group'),
      '#default_value' => $limits['all'],
    ];
    $hidden = ['visible' => [':input[name="all"]' => ['checked' => FALSE]]];
    $form['sports'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Sports'),
      '#options' => $this->lists->options(AthleticsLists::SPORT, $limits['sports']),
      '#default_value' => $limits['sports'],
      '#states' => $hidden,
    ];
    $form['age_groups'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Age groups'),
      '#options' => $this->lists->options(AthleticsLists::AGE_GROUP, $limits['age_groups']),
      '#default_value' => $limits['age_groups'],
      '#description' => $this->t('The person can score games that match one of the sports and one of the age groups.'),
      '#states' => $hidden,
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save limits'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['usa-button']],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->scorekeeperAccess->setLimits(
      (int) $form_state->get('uid'),
      (bool) $form_state->getValue('all'),
      array_values(array_map('intval', array_filter((array) $form_state->getValue('sports')))),
      array_values(array_map('intval', array_filter((array) $form_state->getValue('age_groups')))),
      (int) $this->currentUser()->id(),
      $this->time->getRequestTime(),
    );
    $this->messenger()->addStatus($this->t('Limits saved.'));
    $form_state->setRedirect('league_schedule.scorekeepers');
  }

}
