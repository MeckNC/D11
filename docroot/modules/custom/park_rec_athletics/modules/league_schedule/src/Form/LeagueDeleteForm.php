<?php

declare(strict_types=1);

namespace Drupal\league_schedule\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\league_schedule\LeagueStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Deletes a league with its teams, games and change log.
 */
class LeagueDeleteForm extends ConfirmFormBase {

  /**
   * The league.
   */
  protected array $league = [];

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
    return 'league_schedule_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->t('Delete the league %name?', ['%name' => $this->league['name']]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): TranslatableMarkup {
    return $this->t('This deletes its @t teams, @g games, all scores and the change log. Pages that show this league will show nothing. This cannot be undone. To keep the results, set the status to Archived instead.', [
      '@t' => count($this->league['teams']),
      '@g' => count($this->league['games']),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromRoute('league_schedule.schedule', ['league_schedule_league' => $this->league['id']]);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?array $league_schedule_league = NULL): array {
    $this->league = $league_schedule_league;
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->storage->delete($this->league['id']);
    $this->messenger()->addStatus($this->t('League %name deleted.', ['%name' => $this->league['name']]));
    $form_state->setRedirect('league_schedule.list');
  }

}
