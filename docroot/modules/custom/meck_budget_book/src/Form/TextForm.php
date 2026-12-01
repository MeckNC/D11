<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_budget_book\Spec;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Edits one page's intro text for a year (and, for the landing page, the
 * subtitle under the page title, 1.10.0).
 */
final class TextForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_text';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL, $page = NULL): array {
    $y = $this->loadYear($fy);
    if (!isset(Spec::TEXT_PAGES[$page])) {
      throw new NotFoundHttpException();
    }
    $form_state->set('fy', $y['fy']);
    $form_state->set('page', $page);
    self::wrap($form);
    $form['#title'] = $this->t('@p for @y', ['@p' => Spec::TEXT_PAGES[$page], '@y' => self::label($y)]);
    // 1.10.0: the landing page's subtitle, under the title in the page
    // title band on /budget.
    if ($page === 'landing') {
      $form['subtitle'] = [
        '#type' => 'textarea', '#title' => $this->t('Subtitle'), '#rows' => 3,
        '#default_value' => $y['texts'][$page]['subtitle'] ?? '',
        '#description' => $this->t('One or two plain sentences under the page title on /budget, for example the adopted total, the tax rate and the change from last year. Leave empty for no subtitle. Copied from the year before; update any numbers and dates.'),
      ];
    }
    $form['text'] = [
      '#type' => 'textarea', '#title' => $page === 'landing' ? $this->t('"In plain words" text') : $this->t('Intro text'), '#rows' => 8,
      '#default_value' => $y['texts'][$page]['text'] ?? '',
      '#description' => $this->t('Plain text. Leave a blank line between paragraphs. Copied from the year before; update any numbers and dates. Saving marks this text as checked.'),
    ];
    $form['actions'] = ['#type' => 'actions',
      'submit' => self::primary((string) $this->t('Save text')),
      'cancel' => ['#type' => 'link', '#title' => $this->t('Cancel'), '#url' => \Drupal\Core\Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']]), '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'button']]],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $page = $form_state->get('page');
    $y['texts'][$page] = ['text' => trim((string) $form_state->getValue('text')), 'checked' => TRUE];
    if ($page === 'landing') {
      // One paragraph: line breaks become spaces.
      $y['texts'][$page]['subtitle'] = trim((string) preg_replace('/\s+/u', ' ', (string) $form_state->getValue('subtitle')));
    }
    $this->store->saveYear($y);
    $this->messenger()->addStatus($this->t('Text saved and marked checked.'));
    $form_state->setRedirect('meck_budget_book.wizard', ['fy' => $y['fy']]);
  }

}
