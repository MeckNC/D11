<?php

declare(strict_types=1);

namespace Drupal\meck_tabs\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\MessageCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_tabs\AllowedComponents;
use Drupal\meck_tabs\TabsContent;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Appearance > Meck Tabs settings (1.3.0).
 *
 * On www: tick the components editors can put in a Meck Tabbed tab; every
 * county site follows. On any other site: the same list, read-only (boxes
 * turned off), when it was last read from www, and a "Load list" button.
 * Admin theme form parts only: no CSS from meck_tabs (Mike's lock Q19).
 */
final class AllowedComponentsForm extends FormBase {

  /**
   * The id of the part "Load list" refreshes.
   */
  public const WRAPPER = 'meck-tabs-settings-list';

  public function __construct(
    protected AllowedComponents $allowed,
    protected TabsContent $content,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_tabs.allowed'),
      $container->get('meck_tabs.content'),
      $container->get('date.formatter'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_tabs_allowed_components';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $source = $this->allowed->isSource();
    $list = $this->allowed->current(TRUE);
    $disallowed = $list['disallowed'];
    // The list lives in State and is re-read from www: never cache this page.
    $form['#cache'] = ['tags' => [AllowedComponents::CACHE_TAG], 'max-age' => 0];

    $form['wrap'] = [
      '#type' => 'container',
      '#attributes' => ['id' => self::WRAPPER],
    ];
    if (!$source) {
      $form['wrap']['about'] = [
        '#markup' => '<p>' . $this->t('This list is managed on @host. Changes made there reach this site within 10 minutes.', ['@host' => $this->allowed->sourceHost()]) . '</p><p>' . $this->lastRead($list['origin']) . '</p>',
      ];
    }

    $types = $this->content->types();
    if ($types === []) {
      $form['wrap']['none'] = [
        '#markup' => '<p>' . $this->t('There are no listings or reusable blocks to show yet. Create one in the Custom block library or Views first.') . '</p>',
      ];
      return $form;
    }
    $form['wrap']['list'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Components editors can put in a tab'),
      '#tree' => TRUE,
    ];
    if ($source) {
      // Select all / Clear all: real buttons, shown by JavaScript only (they
      // do nothing without it; the boxes still work one by one).
      $form['#attached']['library'][] = 'meck_tabs/settings';
      $form['wrap']['list']['tools'] = [
        '#type' => 'container',
        '#attributes' => ['data-meck-tabs-select' => '', 'hidden' => 'hidden'],
        'all' => [
          '#type' => 'html_tag',
          '#tag' => 'button',
          '#value' => $this->t('Select all'),
          '#attributes' => ['type' => 'button', 'class' => ['button'], 'data-meck-tabs-select-all' => ''],
        ],
        'none' => [
          '#type' => 'html_tag',
          '#tag' => 'button',
          '#value' => $this->t('Clear all'),
          '#attributes' => ['type' => 'button', 'class' => ['button'], 'data-meck-tabs-clear-all' => ''],
        ],
      ];
    }
    $groups = TabsContent::groupLabels();
    foreach ($types as $group => $items) {
      $form['wrap']['list'][$group] = [
        '#type' => 'checkboxes',
        '#title' => $groups[$group],
        '#options' => $items,
        '#default_value' => array_values(array_diff(array_keys($items), $disallowed)),
        '#disabled' => !$source,
        '#attributes' => ['data-meck-tabs-allow' => ''],
      ];
    }

    $form['actions'] = ['#type' => 'actions'];
    if ($source) {
      $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save')];
    }
    else {
      $form['actions']['load'] = [
        '#type' => 'submit',
        '#value' => $this->t('Load list'),
        '#submit' => ['::loadList'],
        '#limit_validation_errors' => [],
        '#ajax' => [
          'callback' => '::ajaxLoadList',
        ],
      ];
    }
    return $form;
  }

  /**
   * The last-read line: "Last read from www: <time>." or "Not read..." (Q7).
   */
  protected function lastRead(string $origin): string {
    $status = $this->allowed->status();
    $copy = $this->allowed->current();
    $fetched = (int) ($copy['fetched'] ?? 0);
    $text = $origin === 'feed' && $fetched > 0
      ? (string) $this->t('Last read from www: @when.', ['@when' => $this->dateFormatter->format($fetched, 'short')])
      : (string) $this->t('Not read from www yet. Until it is, editors can put every component in a tab.');
    if ($status['ok'] === FALSE) {
      $text .= ' ' . $this->t('The last try (@when) could not read it: @m. The last good list is kept.', [
        '@when' => $this->dateFormatter->format((int) $status['checked'], 'short'),
        '@m' => $status['message'],
      ]);
    }
    return $text;
  }

  /**
   * The ticked type keys, from all groups.
   */
  protected function ticked(FormStateInterface $form_state): array {
    $out = [];
    foreach ((array) $form_state->getValue('list') as $group => $values) {
      if ($group === 'tools' || !is_array($values)) {
        continue;
      }
      foreach ($values as $key => $value) {
        if ($value !== 0 && $value !== '0' && $value !== NULL && $value !== '') {
          $out[] = (string) $key;
        }
      }
    }
    return $out;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (!$this->allowed->isSource() || !empty($form_state->getTriggeringElement()['#submit'])) {
      return;
    }
    if ($this->ticked($form_state) === []) {
      $form_state->setError($form['wrap']['list'], $this->t("Check at least one component, or editors can't fill any tab."));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    if (!$this->allowed->isSource()) {
      return;
    }
    $listed = [];
    foreach ($this->content->types() as $items) {
      $listed += $items;
    }
    $ticked = array_intersect($this->ticked($form_state), array_keys($listed));
    // Types saved as not allowed that this site does not have stay saved
    // (another county site may have them).
    $keep = array_diff($this->allowed->disallowed(), array_keys($listed));
    $this->allowed->save(array_merge(array_diff(array_keys($listed), $ticked), $keep));
    $this->messenger()->addStatus($this->t('Saved. Editors can put @x of @y components in a tab. Other county sites get this list within 10 minutes.', [
      '@x' => count($ticked),
      '@y' => count($listed),
    ]));
  }

  /**
   * Submit handler for "Load list" on other sites: reads www's list now.
   */
  public function loadList(array &$form, FormStateInterface $form_state): void {
    if ($this->allowed->refresh()) {
      $this->messenger()->addStatus($this->t('Loaded the list from www.'));
    }
    else {
      $this->messenger()->addWarning($this->t('Could not load the list from www: @m. The last good list is kept.', ['@m' => $this->allowed->status()['message']]));
    }
    $form_state->setRebuild();
  }

  /**
   * AJAX for "Load list": the refreshed list, the result as a message.
   *
   * The admin theme's message area shows it and Drupal announces it to
   * screen readers. The button is not replaced, so focus stays on it.
   */
  public function ajaxLoadList(array &$form, FormStateInterface $form_state): AjaxResponse {
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#' . self::WRAPPER, $form['wrap']));
    $first = TRUE;
    foreach ($this->messenger()->deleteAll() as $type => $messages) {
      foreach ($messages as $message) {
        $response->addCommand(new MessageCommand($message, NULL, ['type' => $type], $first));
        $first = FALSE;
      }
    }
    return $response;
  }

}
