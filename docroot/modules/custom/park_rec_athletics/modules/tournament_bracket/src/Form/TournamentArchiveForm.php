<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\tournament_bracket\TournamentStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Archive or restore a stand-alone tournament.
 *
 * Tournaments seeded from a league are archived and restored only with
 * their league.
 */
class TournamentArchiveForm extends ConfirmFormBase {

  /**
   * The tournament.
   */
  protected array $tournament = [];

  /**
   * 'archive' or 'restore'.
   */
  protected string $mode = 'archive';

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
    return 'tournament_bracket_archive_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->mode === 'restore'
      ? $this->t('Restore %name?', ['%name' => $this->tournament['name']])
      : $this->t('Archive %name?', ['%name' => $this->tournament['name']]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->mode === 'restore'
      ? $this->t('Shows this tournament to the public again.')
      : $this->t('Hides this tournament from the public. Data is kept. You can restore it anytime.');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->mode === 'restore' ? $this->t('Restore tournament') : $this->t('Archive tournament');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return Url::fromRoute('tournament_bracket.list', [], $this->mode === 'restore' ? ['query' => ['view' => 'archived']] : []);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $tournament = NULL, string $mode = 'archive'): array {
    $t = $this->storage->load((int) $tournament);
    if (!$t) {
      throw new NotFoundHttpException();
    }
    $this->tournament = $t;
    $this->mode = $mode === 'restore' ? 'restore' : 'archive';
    $form = parent::buildForm($form, $form_state);
    $form['actions']['submit']['#attributes']['class'][] = 'usa-button';
    $form['actions']['cancel']['#attributes']['class'][] = 'usa-button';
    $form['actions']['cancel']['#attributes']['class'][] = 'usa-button--outline';
    $why = NULL;
    if ($t['league_id']) {
      $why = $this->t('This tournament came from a league. It is archived and restored with its league.');
    }
    elseif ($this->mode === 'archive' && $t['archived']) {
      $why = $this->t('This tournament is already archived.');
    }
    elseif ($this->mode === 'archive' && $t['status'] !== 'finished') {
      $why = $this->t('Only finished tournaments can be archived.');
    }
    elseif ($this->mode === 'restore' && !$t['archived']) {
      $why = $this->t('This tournament is not archived.');
    }
    if ($why) {
      $form['description'] = ['#markup' => '<p>' . $why . '</p>'];
      $form['actions']['submit']['#access'] = FALSE;
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $id = (int) $this->tournament['id'];
    if ($this->mode === 'restore') {
      if ($this->storage->restore($id)) {
        $this->messenger()->addStatus($this->t('Restored %name. It is public again.', ['%name' => $this->tournament['name']]));
      }
      $form_state->setRedirect('tournament_bracket.list');
      return;
    }
    if ($this->storage->archive($id)) {
      $this->messenger()->addStatus($this->t('Archived %name. It is hidden from the public.', ['%name' => $this->tournament['name']]));
    }
    $form_state->setRedirect('tournament_bracket.list', [], ['query' => ['view' => 'archived']]);
  }

}
