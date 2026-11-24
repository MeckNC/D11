<?php

declare(strict_types=1);

namespace Drupal\meck_buttons\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_buttons\ButtonStyles;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Appearance > Meck Buttons on www (lock Q1, Q2, Q6).
 *
 * The Figma variant matrix (the styles in force), then one fieldset per
 * tone with three Meck Colors swatch pickers (fill, hover fill, White-style
 * label); a pick that fails contrast is not saved and the message names the
 * failing pair. Every other site gets the read-only page instead
 * (\Drupal\meck_buttons\Controller\ButtonStylesPage, lock Q15).
 */
final class ButtonStylesForm extends FormBase {

  public function __construct(
    protected ButtonStyles $styles,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_buttons.styles'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_buttons_styles';
  }

  /**
   * The field titles and descriptions (also used by the read-only page).
   */
  public static function fieldInfo(): array {
    return [
      'bg' => [
        new TranslatableMarkup('Fill'),
        new TranslatableMarkup('Solid button, White button outline and White button on hover. White text on it needs 4.5:1.'),
      ],
      'bg_hover' => [
        new TranslatableMarkup('Hover fill'),
        new TranslatableMarkup('Solid button on hover. White text on it needs 4.5:1.'),
      ],
      'label' => [
        new TranslatableMarkup('White button text'),
        new TranslatableMarkup('Text of the White button. It needs 4.5:1 on white.'),
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $current = $this->styles->current();
    // The styles live in State and are re-read from www: never cache this.
    $form['#cache'] = ['tags' => [ButtonStyles::CACHE_TAG], 'max-age' => 0];
    $form['#attached']['library'][] = 'meck_buttons/admin';

    $form['matrix'] = [
      '#theme' => 'meck_buttons_matrix',
      '#tones' => ButtonStyles::TONES,
    ];

    $info = $this->fieldInfo();
    $form['tones'] = ['#tree' => TRUE];
    foreach (ButtonStyles::TONES as $tone => $name) {
      $form['tones'][$tone] = [
        '#type' => 'fieldset',
        '#title' => $this->t('@tone buttons', ['@tone' => $name]),
      ];
      foreach (ButtonStyles::FIELDS as $field) {
        $form['tones'][$tone][$field] = [
          '#type' => 'meck_color_picker',
          '#title' => $this->t('@tone: @field', ['@tone' => $name, '@field' => $info[$field][0]]),
          '#description' => $info[$field][1],
          '#default_value' => (string) ($current['tones'][$tone][$field] ?? ButtonStyles::DEFAULTS[$tone][$field]),
          '#required' => TRUE,
        ];
      }
    }

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save')];
    return $form;
  }

  /**
   * The picks from the form: tone => field => ref.
   */
  protected function picks(FormStateInterface $form_state): array {
    $out = [];
    foreach (ButtonStyles::TONES as $tone => $name) {
      foreach (ButtonStyles::FIELDS as $field) {
        $out[$tone][$field] = (string) $form_state->getValue(['tones', $tone, $field], '');
      }
    }
    return $out;
  }

  /**
   * {@inheritdoc}
   *
   * Every failing pair is shown on its own picker (Q1).
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (!$this->styles->isSource()) {
      $form_state->setErrorByName('', $this->t('These button styles are managed on @host.', ['@host' => $this->styles->sourceHost()]));
      return;
    }
    if ($form_state->getErrors()) {
      return;
    }
    foreach ($this->styles->problems($this->picks($form_state)) as $tone => $fields) {
      foreach ($fields as $field => $message) {
        $form_state->setErrorByName('tones][' . $tone . '][' . $field, $message);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    if ($this->styles->save($this->picks($form_state))) {
      $this->messenger()->addStatus($this->t('Saved. Every county site gets these button styles within 10 minutes.'));
    }
    else {
      $this->messenger()->addError($this->t('The button styles were not saved.'));
    }
  }

}
