<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\document_list\DocumentListData;
use Drupal\interactive_timeline\TimelineData;
use Drupal\meck_budget_book\ComponentChapters;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Edits a chapter built from a component for a year (1.7.0): Budget
 * documents (Document list) or How this budget was made (Interactive
 * timeline). The form is the component's own editor.
 */
final class ChapterForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_chapter';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL, $chapter = NULL): array {
    $y = $this->loadYear($fy);
    if (!ComponentChapters::available((string) $chapter)) {
      throw new NotFoundHttpException();
    }
    $form_state->set('fy', $y['fy']);
    $form_state->set('chapter', $chapter);
    self::wrap($form);
    $title = ComponentChapters::CHAPTERS[$chapter][1];
    $form['#title'] = $this->t('@c for @y', ['@c' => $title, '@y' => self::label($y)]);
    $form['help'] = [
      '#markup' => '<p>' . ($chapter === 'documents'
        ? $this->t('Pick the documents for this year. The chapter shows right after Budget at a glance on /budget, as Compact cards, with "Budget documents" as its heading; the heading, heading level, style and background set here are not used. Leave it empty to hide the chapter.')
        : $this->t('Write the entries for this year and choose the entry it opens on (Display > Horizontal layout: open on entry). The chapter shows right after Budget documents on /budget as a horizontal timeline on a white background, with "How this budget was made" as its heading; the heading, heading level, layout and background set here are not used. Leave it empty to hide the chapter.')) . '</p>',
    ];
    $form['data'] = [
      '#type' => $chapter === 'documents' ? 'document_list_builder' : 'interactive_timeline_builder',
      '#title' => $title,
      '#default_value' => ComponentChapters::formDefaults($y, $chapter),
    ];
    $form['actions'] = ['#type' => 'actions',
      'submit' => self::primary((string) $this->t('Save chapter')),
      'cancel' => ['#type' => 'link', '#title' => $this->t('Cancel'), '#url' => Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']]), '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'button']]],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $chapter = (string) $form_state->get('chapter');
    $raw = (array) $form_state->getValue('data');
    $data = $chapter === 'documents' ? DocumentListData::normalize($raw) : TimelineData::normalize($raw);
    $list = $chapter === 'documents' ? 'docs' : 'entries';
    $key = ComponentChapters::textKey($chapter);
    if (empty($data[$list])) {
      unset($y['texts'][$key]);
      $msg = $this->t('The chapter is empty, so it is not shown.');
    }
    else {
      $y['texts'][$key] = ['data' => $data, 'checked' => TRUE];
      $msg = $this->t('Chapter saved.');
    }
    $this->store->saveYear($y);
    $this->messenger()->addStatus($msg);
    $form_state->setRedirect('meck_budget_book.wizard', ['fy' => $y['fy']]);
  }

}
