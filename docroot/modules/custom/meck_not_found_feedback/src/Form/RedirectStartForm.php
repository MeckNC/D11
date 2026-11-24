<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\Form;

use Drupal\Core\Entity\Element\EntityAutocomplete;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_not_found_feedback\Controller\ReportController;

/**
 * "Create redirect" on the detail page (only with the Redirect module).
 *
 * Picks the new address, then opens the Redirect module's own add form
 * with From and To filled in, where the editor checks and saves it. The
 * Redirect module's validation and permissions apply.
 */
final class RedirectStartForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_not_found_feedback_redirect_start';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, string $path = '', string $query = '') {
    $form_state->set('source', ['path' => $path, 'query' => $query]);
    $form['#attributes']['class'][] = 'mnf-redir';
    $form['from'] = [
      '#type' => 'textfield',
      '#title' => $this->t('From'),
      '#value' => $path . ($query !== '' ? '?' . $query : ''),
      '#attributes' => ['readonly' => 'readonly'],
      '#size' => 40,
    ];
    $form['to'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('To'),
      '#target_type' => 'node',
      '#process_default_value' => FALSE,
      // Paths and URLs are allowed too: validateForm() checks the value
      // instead of the element's "must be an existing node" check.
      '#element_validate' => [],
      '#maxlength' => 2048,
      '#size' => 40,
      '#attributes' => ['data-autocomplete-first-character-blacklist' => '/#?'],
      '#description' => $this->t('Start typing a page title, or enter a path such as /building-permits. Optional: you can also pick it on the next form.'),
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Create redirect'),
      '#button_type' => 'primary',
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $to = trim((string) $form_state->getValue('to'));
    if ($to !== '' && self::target($to) === NULL) {
      $form_state->setErrorByName('to', $this->t('Enter a page title from the list, a path starting with “/”, or a full URL.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $source = $form_state->get('source');
    $to = self::target(trim((string) $form_state->getValue('to'))) ?? '';
    $back = $this->getRequest()->getPathInfo();
    $url = ReportController::redirectUrl($source['path'], $source['query'], $to, $back);
    // The destination parameter would hijack this redirect; send it on.
    $this->getRequest()->query->remove('destination');
    $form_state->setRedirectUrl($url);
  }

  /**
   * The redirect target for the Redirect form: a path or full URL.
   */
  protected static function target(string $input): ?string {
    if ($input === '') {
      return '';
    }
    $id = EntityAutocomplete::extractEntityIdFromAutocompleteInput($input);
    if ($id !== NULL && ctype_digit((string) $id)) {
      return '/node/' . $id;
    }
    if ($input[0] === '/' && !str_starts_with($input, '//')) {
      return $input;
    }
    if (preg_match('#^https?://\S+$#i', $input)) {
      return $input;
    }
    return NULL;
  }

}
