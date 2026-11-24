<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Confirms deleting a budget year and its data.
 */
final class DeleteYearForm extends ConfirmFormBase {

  private Store $store;
  private array $year = [];

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $f = new static();
    $f->store = $container->get('meck_budget_book.store');
    return $f;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_delete_year';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Delete FY@fy @s and all its imported data?', ['@fy' => $this->year['fy'], '@s' => $this->year['stage']]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('The year disappears from every budget page and from the year picker. The Excel files themselves are not on the site, so keep them if you might import them again. This cannot be undone.');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Delete FY@fy', ['@fy' => $this->year['fy']]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromRoute('meck_budget_book.review', ['fy' => $this->year['fy']]);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL): array {
    $this->year = $this->store->year((int) $fy) ?? throw new NotFoundHttpException();
    $form = parent::buildForm($form, $form_state);
    $form['#attributes']['class'][] = 'mbb-admin';
    $form['#attached']['library'][] = 'meck_budget_book/admin';
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->store->deleteYear($this->year['fy']);
    $this->messenger()->addStatus($this->t('FY@fy deleted.', ['@fy' => $this->year['fy']]));
    $form_state->setRedirect('meck_budget_book.admin.years');
  }

}
