<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\tournament_bracket\TournamentStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Deletes a tournament, its teams, games and change log.
 */
class TournamentDeleteForm extends ConfirmFormBase {

  /**
   * The tournament.
   */
  protected array $tournament = [];

  public function __construct(protected TournamentStorage $storage) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('tournament_bracket.storage'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'tournament_bracket_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->t('Delete %name?', ['%name' => $this->tournament['name'] ?? '']);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): TranslatableMarkup {
    return $this->t('This deletes the tournament, its @n teams, every game and score, and its change log. Pages that show this bracket will show nothing. This cannot be undone.', ['@n' => $this->tournament['team_count'] ?? 0]);
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText(): TranslatableMarkup {
    return $this->t('Delete tournament');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromRoute('tournament_bracket.games', ['tournament' => $this->tournament['id'] ?? 0]);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $tournament = NULL): array {
    $t = $this->storage->load((int) $tournament);
    if (!$t) {
      throw new NotFoundHttpException();
    }
    $this->tournament = $t;
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->storage->delete($this->tournament['id']);
    $this->messenger()->addStatus($this->t('Deleted %name.', ['%name' => $this->tournament['name']]));
    $form_state->setRedirect('tournament_bracket.list');
  }

}
