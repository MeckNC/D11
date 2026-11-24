<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Exchange;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Export tab: one button that downloads the JSON file.
 *
 * Shared code (see JsonExchangeBase): a copy of the meck_colors 1.1.3 class
 * with only the namespace changed.
 */
abstract class ExportFormBase extends FormBase {

  /**
   * The exchange service id; set in the subclass.
   */
  const EXCHANGE_SERVICE = '';

  /**
   * The exchange service.
   */
  protected JsonExchangeBase $exchangeService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $form = new static();
    $form->exchangeService = $container->get(static::EXCHANGE_SERVICE);
    return $form;
  }

  /**
   * The exchange service.
   */
  protected function exchange(): JsonExchangeBase {
    return $this->exchangeService;
  }

  /**
   * One sentence on what the file holds.
   */
  abstract protected function intro(): string;

  /**
   * The Drush command name.
   */
  abstract protected function drushCommand(): string;

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $exchange = $this->exchange();
    $form['intro'] = [
      '#markup' => '<p>' . Html::escape($this->intro()) . '</p><p>' . $this->t('Use the file as a backup, or bring it into another site with the Import tab. Downloading changes nothing on this site.') . '</p>',
    ];
    $rows = [];
    foreach ($exchange->sections() as $key => $section) {
      $rows[] = [
        ['data' => (string) $section['label'], 'header' => TRUE, 'scope' => 'row'],
        $exchange->counts()[$key],
      ];
    }
    $rows[] = [
      ['data' => $this->t('Settings'), 'header' => TRUE, 'scope' => 'row'],
      implode(', ', array_keys($exchange->settingsFields())),
    ];
    $rows[] = [
      ['data' => $this->t('Also in the file'), 'header' => TRUE, 'scope' => 'row'],
      $this->t('schema @schema version @v, module version @mv, export date and time', [
        '@schema' => $exchange->schemaId(),
        '@v' => JsonExchangeBase::SCHEMA_VERSION,
        '@mv' => $exchange->moduleVersion(),
      ]),
    ];
    $form['summary'] = [
      '#type' => 'table',
      '#caption' => $this->t('What the file holds'),
      '#header' => [
        ['data' => $this->t('Part'), 'scope' => 'col'],
        ['data' => $this->t('On this site'), 'scope' => 'col'],
      ],
      '#rows' => $rows,
    ];
    $form['drush'] = [
      '#markup' => '<p>' . $this->t('From the command line: <code>drush @cmd /path/to/file.json</code> writes the same file.', ['@cmd' => $this->drushCommand()]) . '</p>',
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['download'] = [
      '#type' => 'submit',
      '#value' => $this->t('Download JSON file'),
      '#button_type' => 'primary',
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $exchange = $this->exchange();
    $json = $exchange->encode($exchange->export());
    $response = new Response($json, 200, [
      'Content-Type' => 'application/json; charset=utf-8',
      'Content-Disposition' => 'attachment; filename="' . $exchange->fileName() . '"',
      'Cache-Control' => 'no-store, private',
      'X-Content-Type-Options' => 'nosniff',
    ]);
    $form_state->setResponse($response);
  }

}
