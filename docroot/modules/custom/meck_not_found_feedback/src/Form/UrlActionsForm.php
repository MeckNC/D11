<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_not_found_feedback\HitRecorder;
use Drupal\meck_not_found_feedback\HitStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * "Mark as fixed" and "Ignore this URL" on the detail page.
 *
 * Mark as fixed (anyone who can view the report) hides the address from
 * the Open list until a newer hit arrives. Ignore (administer 404 feedback)
 * adds the exact path to the ignore list in the settings, so new hits for
 * it are no longer saved.
 */
final class UrlActionsForm extends FormBase {

  public function __construct(
    protected HitStorage $storage,
    protected HitRecorder $recorder,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('meck_not_found_feedback.storage'),
      $container->get('meck_not_found_feedback.recorder'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_not_found_feedback_url_actions';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, string $hash = '', string $path = '', string $query = '', string $status = 'open') {
    $form_state->set('url', ['hash' => $hash, 'path' => $path, 'query' => $query]);
    $form['#attributes']['class'][] = 'mnf-actions';
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['export'] = [
      '#type' => 'link',
      '#title' => $this->t('Export this URL (CSV)'),
      '#url' => Url::fromRoute('meck_not_found_feedback.detail_export', ['hash' => $hash]),
      '#attributes' => ['class' => ['button', 'button--primary']],
      '#weight' => -10,
    ];
    if ($status !== 'ignored') {
      $form['actions']['fixed'] = [
        '#type' => 'submit',
        '#value' => $status === 'fixed' ? $this->t('Reopen') : $this->t('Mark as fixed'),
        '#name' => 'fixed',
        '#submit' => ['::toggleFixed'],
      ];
    }
    if ($this->currentUser()->hasPermission('administer 404 feedback')) {
      $form['actions']['ignore'] = [
        '#type' => 'submit',
        '#value' => $status === 'ignored' ? $this->t('Stop ignoring this URL') : $this->t('Ignore this URL'),
        '#name' => 'ignore',
        '#submit' => ['::toggleIgnored'],
      ];
    }
    $form['status_note'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['mnf-meta']],
      '#value' => match ($status) {
        'fixed' => $this->t('Marked as fixed. It moves back to the Open list when it gets a new hit.'),
        'ignored' => $this->t('Ignored: the path is on the ignore list, so new hits are not saved.'),
        default => $this->t('“Mark as fixed” hides this address from the list until it gets a new hit. “Ignore” stops saving hits for this path (any query string).'),
      },
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {}

  /**
   * Marks fixed, or reopens.
   */
  public function toggleFixed(array &$form, FormStateInterface $form_state): void {
    $u = $form_state->get('url');
    $state = $this->storage->urlState($u['hash']);
    $status = HitStorage::status((int) ($state->ignored ?? 0), (int) ($state->fixed ?? 0), $this->storage->lastHit($u['hash']));
    $fix = $status !== 'fixed';
    $this->storage->setFixed($u['hash'], $u['path'], $u['query'], $fix);
    $this->messenger()->addStatus($fix
      ? $this->t('Marked %path as fixed.', ['%path' => $u['path']])
      : $this->t('%path is open again.', ['%path' => $u['path']]));
  }

  /**
   * Adds the path to the ignore list, or takes it off.
   */
  public function toggleIgnored(array &$form, FormStateInterface $form_state): void {
    if (!$this->currentUser()->hasPermission('administer 404 feedback')) {
      return;
    }
    $u = $form_state->get('url');
    $config = $this->configFactory()->getEditable('meck_not_found_feedback.settings');
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $config->get('ignore_patterns')))));
    $state = $this->storage->urlState($u['hash']);
    $ignore = !($state && $state->ignored);
    if ($ignore) {
      if (!in_array($u['path'], $lines, TRUE)) {
        $lines[] = $u['path'];
      }
    }
    else {
      $lines = array_values(array_filter($lines, static fn ($l) => $l !== $u['path']));
    }
    $config->set('ignore_patterns', implode("\n", $lines))->save();
    $this->recorder->resetPatterns();
    $this->storage->setIgnored($u['hash'], $u['path'], $u['query'], $ignore);
    // Other addresses with the same path follow the list.
    $this->storage->syncIgnored(fn (string $p) => $this->recorder->isIgnored($p));
    if ($ignore) {
      $this->messenger()->addStatus($this->t('%path was added to the ignore list. New hits for it are not saved.', ['%path' => $u['path']]));
    }
    elseif ($this->recorder->isIgnored($u['path'])) {
      $this->messenger()->addWarning($this->t('%path was taken off the ignore list, but it still matches another pattern in the <a href=":url">settings</a>.', ['%path' => $u['path'], ':url' => Url::fromRoute('meck_not_found_feedback.settings')->toString()]));
    }
    else {
      $this->messenger()->addStatus($this->t('%path is no longer ignored.', ['%path' => $u['path']]));
    }
  }

}
