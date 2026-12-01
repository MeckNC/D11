<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\Intro;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Edits one Introduction section for a year, written by OMB (1.9.0).
 *
 * Saved in the year's texts JSON (Intro::textKey()); saving marks the
 * section checked. A section with no summary and no body is not shown.
 */
final class IntroForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_intro';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL, $section = NULL): array {
    $y = $this->loadYear($fy);
    if (!isset(Intro::SECTIONS[$section])) {
      throw new NotFoundHttpException();
    }
    $form_state->set('fy', $y['fy']);
    $form_state->set('section', $section);
    $v = Intro::get($y, $section);
    self::wrap($form);
    $form['#title'] = $this->t('@s for @y', ['@s' => Intro::title($y, $section), '@y' => self::label($y)]);
    $form['help'] = ['#markup' => '<p>' . $this->t('Written for the web, in plain words: this is the budget book, not a copy of the PDF. Leave the summary and the body empty to hide this section.') . '</p>'];
    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title'),
      '#maxlength' => 120,
      '#default_value' => $v['title'],
      '#placeholder' => Intro::title(['fy' => $y['fy']], $section),
      '#description' => $this->t('Optional. Empty uses "@d".', ['@d' => Intro::title(['fy' => $y['fy']], $section)]),
    ];
    $form['kicker'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Kicker'),
      '#maxlength' => Intro::KICKER_MAX,
      '#default_value' => $v['kicker'],
      '#placeholder' => Intro::SECTIONS[$section][1],
      '#description' => $this->t('A short line above the title, up to @n characters. Empty uses "@d".', ['@n' => Intro::KICKER_MAX, '@d' => Intro::SECTIONS[$section][1]]),
    ];
    $form['summary'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Summary'),
      '#rows' => 3,
      '#maxlength' => Intro::SUMMARY_MAX,
      '#default_value' => $v['summary'],
      '#description' => $this->t('One or two sentences, up to @n characters. Shown in the Introduction on /budget and at the top of the page.', ['@n' => Intro::SUMMARY_MAX]),
    ];
    $form['facts'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Key facts'),
      '#rows' => 4,
      '#default_value' => implode("\n", $v['facts']),
      '#description' => $this->t('Up to @n short facts, one per line, up to @m characters each (for example "Adopted June 2, 2026"). Shown as chips.', ['@n' => Intro::FACTS, '@m' => Intro::FACT_MAX]),
    ];
    $form['body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Body'),
      '#rows' => 14,
      '#default_value' => $v['body']['value'],
      '#format' => $v['body']['format'] ?: Intro::FORMAT,
      '#allowed_formats' => [Intro::FORMAT],
      '#description' => $this->t('Use Heading 3 for sub-sections: each one becomes an "On this page" link.'),
    ];
    $form['plain'] = [
      '#type' => 'textfield',
      '#title' => $this->t('In plain words'),
      '#maxlength' => 240,
      '#default_value' => $v['plain'],
      '#description' => $this->t('Optional. One sentence a resident would say, shown in a callout under the body.'),
    ];
    $form['actions'] = [
      '#type' => 'actions',
      'submit' => self::primary((string) $this->t('Save section')),
      'cancel' => ['#type' => 'link', '#title' => $this->t('Cancel'), '#url' => Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']]), '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'button']]],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $facts = self::lines((string) $form_state->getValue('facts'));
    if (count($facts) > Intro::FACTS) {
      $form_state->setErrorByName('facts', $this->t('Key facts: up to @n lines.', ['@n' => Intro::FACTS]));
    }
    foreach ($facts as $f) {
      if (mb_strlen($f) > Intro::FACT_MAX) {
        $form_state->setErrorByName('facts', $this->t('Key facts: "@f" is longer than @n characters.', ['@f' => $f, '@n' => Intro::FACT_MAX]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $section = $form_state->get('section');
    $body = (array) $form_state->getValue('body');
    $y['texts'][Intro::textKey($section)] = [
      'title' => trim((string) $form_state->getValue('title')),
      'kicker' => trim((string) $form_state->getValue('kicker')),
      'summary' => trim((string) $form_state->getValue('summary')),
      'facts' => self::lines((string) $form_state->getValue('facts')),
      'body' => ['value' => trim((string) ($body['value'] ?? '')), 'format' => Intro::FORMAT],
      'plain' => trim((string) $form_state->getValue('plain')),
      'checked' => TRUE,
    ];
    $this->store->saveYear($y);
    $shown = Intro::filled($y, $section);
    $this->messenger()->addStatus($shown
      ? $this->t('Section saved and marked checked. <a href=":u">View it</a>.', [':u' => Builder::introUrl($section, $y['status'] === 'published' ? ['fy' => $y['fy']] : ['fy' => $y['fy'], 'preview' => 1])->toString()])
      : $this->t('Section saved. It is empty, so it is not shown.'));
    $form_state->setRedirect('meck_budget_book.wizard', ['fy' => $y['fy']]);
  }

  /**
   * Non-empty trimmed lines.
   */
  private static function lines(string $text): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $text))));
  }

}
