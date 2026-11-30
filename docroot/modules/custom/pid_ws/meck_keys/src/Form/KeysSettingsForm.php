<?php

declare(strict_types=1);

namespace Drupal\meck_keys\Form;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_keys\KeyStore;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration > Meck Components > Keys and settings.
 *
 * Secret fields are password fields (Drupal never renders their value), so
 * they are always empty when the page is shown;
 * the page says only "Set" or "Not set". Leaving a field empty keeps the
 * saved value; "Clear the saved value" removes it. Nothing on this page
 * echoes a saved or entered secret (form defaults, messages, errors, logs).
 */
final class KeysSettingsForm extends FormBase {

  public function __construct(
    protected KeyStore $store,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_keys.store'),
      $container->get('date.formatter'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_keys_settings';
  }

  /**
   * Form element key for a store id (dots are not allowed in names).
   */
  public static function elementKey(string $id): string {
    return 'k_' . substr(hash('sha256', $id), 0, 16);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#attributes']['autocomplete'] = 'off';
    $form['#attached']['library'][] = 'meck_keys/keys_form';
    $form['intro'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Keys and settings used by Meck components. They are kept in the site database, never in exported configuration, code or the repository. A saved key is never shown again; this page only says whether it is set. Leave a field empty to keep what is saved. A value marked <strong>Set for this environment</strong> comes from the environment\'s secrets.settings.php file, which every site in the environment reads, so it cannot be changed here.'),
    ];
    $definitions = $this->store->definitions();
    if ($definitions === []) {
      $form['none'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('No installed Meck component uses a key or setting yet.'),
      ];
      return $form;
    }
    // 1.2.0: one tab per component (group). Values keep the
    // keys][group][item tree; the tabs only change how the page looks.
    $form['tabs'] = [
      '#type' => 'vertical_tabs',
      '#title' => $this->t('Components'),
    ];
    $form['keys'] = ['#tree' => TRUE];
    foreach ($definitions as $id => $definition) {
      $group = 'g_' . substr(hash('sha256', (string) $definition['group']), 0, 12);
      if (!isset($form['keys'][$group])) {
        $form['keys'][$group] = [
          '#type' => 'details',
          '#title' => (string) $definition['group'],
          '#group' => 'tabs',
        ];
      }
      $key = self::elementKey($id);
      $status = $this->store->status($id);
      $element = [
        '#type' => 'container',
        '#attributes' => ['class' => ['meck-keys-item']],
      ];
      $status_text = $status['environment']
        ? $this->t('<strong>Set for this environment</strong> (secrets.settings.php).')
        : ($status['set']
        ? ($status['updated'] !== NULL
          ? $this->t('<strong>Set</strong> (saved @date).', ['@date' => $this->dateFormatter->format($status['updated'], 'medium')])
          : $this->t('<strong>Set</strong>.'))
        : $this->t('<strong class="meck-keys-not-set">Not set.</strong>'));
      $element['status'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => [
          'class' => ['meck-keys-status', $status['set'] ? 'meck-keys-status--set' : 'meck-keys-status--unset'],
          'id' => 'meck-keys-status-' . $key,
        ],
        '#value' => $this->t('@title: @status', ['@title' => (string) $definition['title'], '@status' => $status_text]),
      ];
      $description = (string) $definition['description'];
      if ($definition['secret']) {
        $element['value'] = [
          '#type' => 'password',
          '#title' => $status['set']
            ? $this->t('Replace @title', ['@title' => (string) $definition['title']])
            : (string) $definition['title'],
          '#size' => 60,
          '#maxlength' => NULL,
          '#default_value' => '',
          '#description' => trim($description . ' ' . $this->t('Write-only: never shown again. Leave empty to keep the saved value.')),
          '#attributes' => [
            'autocomplete' => 'new-password',
            'spellcheck' => 'false',
            'autocapitalize' => 'off',
            'data-meck-keys-write-only' => 'true',
            'aria-describedby' => 'meck-keys-status-' . $key,
          ],
        ];
      }
      else {
        $element['value'] = [
          '#type' => 'textfield',
          '#title' => (string) $definition['title'],
          '#default_value' => (string) $this->store->get($id),
          '#maxlength' => 1024,
          '#description' => trim($description . ' ' . $this->t('Leave empty to keep the saved value.')),
          '#attributes' => ['autocomplete' => 'off'],
        ];
      }
      $element['clear'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Clear the saved value'),
        '#access' => $status['set'] && !$status['environment'],
      ];
      if ($status['environment']) {
        $element['value']['#disabled'] = TRUE;
        $element['value']['#description'] = $this->t('Set in this environment\'s secrets.settings.php, which every site in the environment reads. Change it there.');
      }
      $form['keys'][$group][$key] = $element;
    }
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save keys and settings'),
      '#button_type' => 'primary',
    ];
    return $form;
  }

  /**
   * The entered value and clear box for one id, from the submitted values.
   *
   * @return array{0: string, 1: bool}
   *   The trimmed value and whether Clear is ticked.
   */
  protected function entered(FormStateInterface $form_state, string $id, array $definition): array {
    $group = 'g_' . substr(hash('sha256', (string) $definition['group']), 0, 12);
    $values = (array) $form_state->getValue(['keys', $group, self::elementKey($id)]);
    return [trim((string) ($values['value'] ?? '')), !empty($values['clear'])];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    foreach ($this->store->definitions() as $id => $definition) {
      [$value, $clear] = $this->entered($form_state, $id, $definition);
      if ($value === '' || $clear) {
        continue;
      }
      $error = $this->store->validate($id, $value);
      if ($error !== NULL) {
        $group = 'g_' . substr(hash('sha256', (string) $definition['group']), 0, 12);
        $form_state->setErrorByName('keys][' . $group . '][' . self::elementKey($id) . '][value', $this->t('@title was not saved: @error', [
          '@title' => (string) $definition['title'],
          '@error' => $error,
        ]));
      }
    }
    // Never send an entered secret back to the browser with an error page.
    $input = $form_state->getUserInput();
    foreach ($this->store->definitions() as $id => $definition) {
      if ($definition['secret']) {
        $group = 'g_' . substr(hash('sha256', (string) $definition['group']), 0, 12);
        if (isset($input['keys'][$group][self::elementKey($id)]['value'])) {
          $input['keys'][$group][self::elementKey($id)]['value'] = '';
        }
      }
    }
    $form_state->setUserInput($input);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $saved = [];
    $cleared = [];
    foreach ($this->store->definitions() as $id => $definition) {
      if ($this->store->fromEnvironment($id)) {
        continue;
      }
      [$value, $clear] = $this->entered($form_state, $id, $definition);
      if ($clear) {
        if ($this->store->has($id)) {
          $this->store->clear($id);
          $cleared[] = (string) $definition['title'];
        }
        continue;
      }
      if ($value !== '' && $value !== $this->store->get($id)) {
        $this->store->set($id, $value);
        $saved[] = (string) $definition['title'];
      }
    }
    if ($saved !== []) {
      $this->messenger()->addStatus($this->t('Saved: @list.', ['@list' => implode(', ', $saved)]));
    }
    if ($cleared !== []) {
      $this->messenger()->addStatus($this->t('Cleared: @list.', ['@list' => implode(', ', $cleared)]));
    }
    if ($saved === [] && $cleared === []) {
      $this->messenger()->addStatus($this->t('Nothing changed. Saved keys were kept.'));
    }
  }

}
