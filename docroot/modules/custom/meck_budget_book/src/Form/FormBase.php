<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase as CoreFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Shared base for budget book admin forms.
 */
abstract class FormBase extends CoreFormBase {

  protected Store $store;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $f = new static();
    $f->store = $container->get('meck_budget_book.store');
    return $f;
  }

  /**
   * Loads a year or 404s.
   */
  protected function loadYear(mixed $fy): array {
    $y = $this->store->year((int) $fy);
    if (!$y) {
      throw new NotFoundHttpException();
    }
    return $y;
  }

  /**
   * A primary USWDS submit button (purple; poppy red is an accent only).
   */
  protected static function primary(string $label, array $extra = []): array {
    return ['#type' => 'submit', '#value' => $label, '#attributes' => ['class' => ['usa-button']], '#button_type' => 'primary'] + $extra;
  }

  /**
   * Classes for an outline USWDS button.
   */
  protected static function outline(string $label, array $extra = []): array {
    return ['#type' => 'submit', '#value' => $label, '#attributes' => ['class' => ['usa-button', 'usa-button--outline']]] + $extra;
  }

  /**
   * Wraps the form for admin styling.
   */
  protected static function wrap(array &$form): void {
    $form['#attributes']['class'][] = 'mbb-admin';
    $form['#attached']['library'][] = 'meck_budget_book/admin';
  }

  /**
   * "FY2027 Adopted".
   */
  protected static function label(array $y): string {
    return 'FY' . $y['fy'] . ' ' . $y['stage'];
  }

  /**
   * Fills $form['errsum'] with an error summary (1.4.0): a heading and one
   * link per error to the field it belongs to.
   *
   * @param array $ids
   *   Form element name => HTML id of the field to link to.
   */
  protected static function errorSummary(array &$form, FormStateInterface $form_state, array $ids): void {
    $errs = $form_state->getErrors();
    if (!$errs) {
      return;
    }
    $li = '';
    foreach ($errs as $name => $msg) {
      $root = explode('][', (string) $name)[0];
      $li .= '<li><a href="#' . Html::escape($ids[$name] ?? $ids[$root] ?? '') . '">' . Html::escape(strip_tags((string) $msg)) . '</a></li>';
    }
    $n = count($errs);
    $form['errsum']['#markup'] = '<div class="mbb-errsum" role="alert" tabindex="-1"><h2>' . ($n === 1 ? t('There is 1 problem') : t('There are @n problems', ['@n' => $n])) . '</h2><ul>' . $li . '</ul></div>';
  }

  /**
   * "FY2025, FY2026" list.
   */
  protected static function fyList(array $fys): string {
    sort($fys);
    return implode(', ', array_map(fn($f) => 'FY' . $f, $fys));
  }

}
