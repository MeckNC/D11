<?php

declare(strict_types=1);

namespace Drupal\meck_service_categories\Form;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\RouteProviderInterface;
use Drupal\Core\Url;
use Drupal\meck_service_categories\CategoryLists;
use Drupal\meck_service_categories\TermSync;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Appearance > Meck Service Categories.
 *
 * On www: one table per list (Departments, Categories, Audiences) to add,
 * rename, reorder, hide or remove options. On every other site: the same
 * lists, read-only, with "Load now".
 */
class ServiceCategoriesForm extends FormBase {

  /**
   * Empty rows offered for new options in each list.
   */
  public const NEW_ROWS = 3;

  public function __construct(
    protected CategoryLists $lists,
    protected TermSync $sync,
    protected DateFormatterInterface $dateFormatter,
    protected RouteProviderInterface $routeProvider,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_service_categories.lists'),
      $container->get('meck_service_categories.sync'),
      $container->get('date.formatter'),
      $container->get('router.route_provider'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_service_categories_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $source = $this->lists->isSource();
    $current = $this->lists->current(!$source);

    $form['intro'] = [
      '#markup' => '<p>' . $this->t('The Departments, Categories and Audiences that services are tagged with and that the service search filters by. They are the same on every county site: www sets them and every other site follows. Each option has a fixed key, so renaming a label never breaks the services tagged with it.') . '</p>',
    ];
    if ($this->routeExists('meck_listing_filter.settings')) {
      $form['intro']['#markup'] .= '<p>' . $this->t('Search page refresh times and synonyms are in <a href=":url">Appearance &gt; Meck Listing Filter</a>.', [
        ':url' => Url::fromRoute('meck_listing_filter.settings')->toString(),
      ]) . '</p>';
    }

    if (!$source) {
      $status = $this->lists->status();
      $form['source'] = [
        '#type' => 'item',
        '#title' => $this->t('Managed on @host', ['@host' => $this->lists->sourceHost()]),
        '#markup' => $current['origin'] === 'none'
          ? $this->t('Not read from www yet.')
          : $this->t('Last read from www: @when (@result).', [
            '@when' => $status['checked'] ? $this->dateFormatter->format((int) $status['checked'], 'short') : $this->t('never'),
            '@result' => $status['ok'] ? $this->t('OK') : $this->t('failed: @m; the last good copy is kept', ['@m' => $status['message']]),
          ]),
      ];
      $form['load'] = [
        '#type' => 'submit',
        '#value' => $this->t('Load now'),
        '#submit' => ['::loadNow'],
      ];
    }
    elseif ($current['origin'] === 'starter') {
      $this->messenger()->addWarning($this->t('These are the starting lists. Nothing is shared with other sites until you save.'));
    }

    $departments = [];
    foreach ((array) ($current['lists']['departments'] ?? []) as $option) {
      if (empty($option['hidden'])) {
        $departments[$option['key']] = $option['label'];
      }
    }
    $form['site'] = [
      '#type' => 'details',
      '#title' => $this->t('This site'),
      '#open' => TRUE,
    ];
    $form['site']['department'] = [
      '#type' => 'select',
      '#title' => $this->t('Department new services start with'),
      '#options' => $departments,
      '#empty_option' => $this->t('- None -'),
      '#default_value' => (string) $this->config('meck_service_categories.site')->get('department'),
      '#description' => $this->t('New Meck Service pages on this site get this department; editors can change it. Each site sets its own.'),
    ];
    $form['site']['save_site'] = [
      '#type' => 'submit',
      '#value' => $this->t("Save this site's department"),
      '#submit' => ['::saveSite'],
      '#limit_validation_errors' => [['department']],
    ];

    $form['lists'] = ['#tree' => TRUE];
    foreach (CategoryLists::LISTS as $id => $info) {
      $options = (array) ($current['lists'][$id] ?? []);
      $form['lists'][$id] = [
        '#type' => 'details',
        '#title' => $this->t('@label (@count)', ['@label' => $info['label'], '@count' => count($options)]),
        '#open' => TRUE,
      ];
      $header = [$this->t('Label'), $this->t('Key')];
      if ($info['url']) {
        $header[] = $this->t('Web page');
      }
      $header[] = $this->t('Hidden');
      if ($source) {
        $header[] = $this->t('Remove');
        $header[] = $this->t('Weight');
      }
      $table = [
        '#type' => 'table',
        '#header' => $header,
        '#empty' => $this->t('No options yet.'),
      ];
      if ($source) {
        $table['#tabledrag'] = [
          [
            'action' => 'order',
            'relationship' => 'sibling',
            'group' => 'msc-weight-' . $id,
          ],
        ];
      }
      $rows = $options;
      if ($source) {
        for ($i = 0; $i < self::NEW_ROWS; $i++) {
          $rows[] = ['key' => '', 'label' => '', 'hidden' => FALSE, 'url' => '', 'new' => TRUE];
        }
      }
      foreach ($rows as $delta => $option) {
        $new = !empty($option['new']);
        $row = [];
        if ($source) {
          $row['#attributes']['class'][] = 'draggable';
          $row['#weight'] = $delta;
          $row['label'] = [
            '#type' => 'textfield',
            '#title' => $this->t('Label'),
            '#title_display' => 'invisible',
            '#default_value' => $option['label'],
            '#maxlength' => 120,
            '#size' => 40,
            '#placeholder' => $new ? $this->t('New option') : '',
          ];
          $row['key'] = $new ? [
            '#type' => 'textfield',
            '#title' => $this->t('Key'),
            '#title_display' => 'invisible',
            '#maxlength' => 64,
            '#size' => 24,
            '#placeholder' => $this->t('made from the label'),
          ] : [
            '#type' => 'item',
            '#markup' => '<code>' . $option['key'] . '</code>',
            'value' => ['#type' => 'value', '#value' => $option['key']],
          ];
          if ($info['url']) {
            $row['url'] = [
              '#type' => 'textfield',
              '#title' => $this->t('Web page'),
              '#title_display' => 'invisible',
              '#default_value' => $option['url'],
              '#maxlength' => 500,
              '#size' => 30,
              '#placeholder' => 'https://',
            ];
          }
          $row['hidden'] = [
            '#type' => 'checkbox',
            '#title' => $this->t('Hidden'),
            '#title_display' => 'invisible',
            '#default_value' => !empty($option['hidden']),
          ];
          $row['remove'] = $new ? ['#markup' => ''] : [
            '#type' => 'checkbox',
            '#title' => $this->t('Remove'),
            '#title_display' => 'invisible',
          ];
          $row['weight'] = [
            '#type' => 'weight',
            '#title' => $this->t('Weight'),
            '#title_display' => 'invisible',
            '#delta' => 200,
            '#default_value' => $delta,
            '#attributes' => ['class' => ['msc-weight-' . $id]],
          ];
        }
        else {
          $row['label'] = ['#plain_text' => $option['label']];
          $row['key'] = ['#markup' => '<code>' . $option['key'] . '</code>'];
          if ($info['url']) {
            $row['url'] = ['#plain_text' => $option['url']];
          }
          $row['hidden'] = ['#plain_text' => !empty($option['hidden']) ? (string) $this->t('Hidden') : ''];
        }
        $table[$delta] = $row;
      }
      $form['lists'][$id]['options'] = $table;
      if ($source) {
        $form['lists'][$id]['bulk'] = [
          '#type' => 'textarea',
          '#title' => $this->t('Add several at once'),
          '#rows' => 3,
          '#description' => $this->t('One per line: a label, or "key,label" (for example the --departments list from scripts/meck-service-terms-report.php). Added at the end; keys already in the list are skipped.'),
        ];
      }
      if ($source) {
        $form['lists'][$id]['help'] = [
          '#markup' => '<p class="description">' . $this->t('Hidden options stay on services that already have them but cannot be chosen or filtered by. Removed options are taken off every site (their terms are unpublished, not deleted).') . '</p>',
        ];
      }
    }

    if ($source) {
      $form['actions'] = ['#type' => 'actions'];
      $form['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Save and share with every site'),
        '#button_type' => 'primary',
      ];
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (!$this->lists->isSource() || !empty($form_state->getTriggeringElement()['#submit'])) {
      return;
    }
    foreach (array_keys(CategoryLists::LISTS) as $id) {
      $keys = [];
      foreach ((array) $form_state->getValue(['lists', $id, 'options']) as $delta => $row) {
        $label = trim((string) ($row['label'] ?? ''));
        $key = static::rowKey($row);
        if ($label === '' && $key === '') {
          continue;
        }
        if ($label === '') {
          $form_state->setErrorByName("lists][$id][options][$delta][label", $this->t('Give every option a label.'));
          continue;
        }
        if ($key === '') {
          $key = CategoryLists::keyFor($label);
        }
        if (!preg_match(CategoryLists::KEY_PATTERN, $key)) {
          $form_state->setErrorByName("lists][$id][options][$delta][key", $this->t('Keys use lower-case letters, numbers and dashes.'));
        }
        elseif (isset($keys[$key])) {
          $form_state->setErrorByName("lists][$id][options][$delta][key", $this->t('The key %key is used twice.', ['%key' => $key]));
        }
        $keys[$key] = TRUE;
        $url = trim((string) ($row['url'] ?? ''));
        if ($url !== '' && !preg_match('#^(https://|/)[^\s<>"]*$#i', $url)) {
          $form_state->setErrorByName("lists][$id][options][$delta][url", $this->t('A web page starts with https:// or /.'));
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $lists = [];
    foreach (array_keys(CategoryLists::LISTS) as $id) {
      $rows = (array) $form_state->getValue(['lists', $id, 'options']);
      uasort($rows, static fn(array $a, array $b): int => ((int) ($a['weight'] ?? 0)) <=> ((int) ($b['weight'] ?? 0)));
      $lists[$id] = [];
      foreach ($rows as $row) {
        $label = trim((string) ($row['label'] ?? ''));
        if ($label === '' || !empty($row['remove'])) {
          continue;
        }
        $key = static::rowKey($row);
        $lists[$id][] = [
          'key' => $key !== '' ? $key : CategoryLists::keyFor($label),
          'label' => $label,
          'hidden' => !empty($row['hidden']),
          'url' => trim((string) ($row['url'] ?? '')),
        ];
      }
      $lists[$id] = array_merge($lists[$id], static::bulk((string) $form_state->getValue(['lists', $id, 'bulk']), array_column($lists[$id], 'key')));
    }
    if ($this->lists->save($lists)) {
      $done = $this->sync->sync($this->lists->current()['lists']);
      $this->messenger()->addStatus($this->t('Saved. Every county site picks up the change within about 10 minutes. On this site: @c added, @u changed, @n taken off.', [
        '@c' => $done['created'],
        '@u' => $done['updated'],
        '@n' => $done['unpublished'],
      ]));
    }
  }

  /**
   * Submit handler: saves this site's department.
   */
  public function saveSite(array &$form, FormStateInterface $form_state): void {
    $key = (string) $form_state->getValue('department');
    if ($key !== '' && !preg_match(CategoryLists::KEY_PATTERN, $key)) {
      return;
    }
    $this->configFactory()->getEditable('meck_service_categories.site')->set('department', $key)->save();
    $this->messenger()->addStatus($this->t("This site's department is saved."));
  }

  /**
   * Submit handler for "Load now": reads www's lists and applies them.
   */
  public function loadNow(array &$form, FormStateInterface $form_state): void {
    $this->lists->refresh();
    $status = $this->lists->status();
    if (!$status['ok']) {
      $this->messenger()->addError($this->t('Could not read the lists from www: @m. The last good copy is kept.', ['@m' => $status['message']]));
      return;
    }
    $done = $this->sync->sync($this->lists->current()['lists']);
    $this->messenger()->addStatus($this->t('Loaded from www: @m. @c added, @u changed, @n taken off.', [
      '@m' => $status['message'],
      '@c' => $done['created'],
      '@u' => $done['updated'],
      '@n' => $done['unpublished'],
    ]));
  }

  /**
   * Options from the "Add several at once" box, skipping known keys.
   *
   * @return array[]
   *   New options.
   */
  public static function bulk(string $text, array $known): array {
    $out = [];
    $seen = array_flip($known);
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
      $line = trim($line);
      if ($line === '' || preg_match('/^key\s*,\s*label/i', $line)) {
        continue;
      }
      $parts = str_getcsv($line);
      if (count($parts) >= 2 && preg_match(CategoryLists::KEY_PATTERN, trim((string) $parts[0]))) {
        $key = trim((string) $parts[0]);
        $label = trim((string) $parts[1]);
      }
      else {
        $label = $line;
        $key = CategoryLists::keyFor($label);
      }
      if ($label === '' || $key === '' || isset($seen[$key])) {
        continue;
      }
      $seen[$key] = TRUE;
      $out[] = ['key' => $key, 'label' => $label, 'hidden' => FALSE, 'url' => ''];
    }
    return $out;
  }

  /**
   * The key of a submitted row: the saved key, else the typed one.
   */
  protected static function rowKey(array $row): string {
    $key = $row['key'] ?? '';
    if (is_array($key)) {
      $key = $key['value'] ?? '';
    }
    return trim(mb_strtolower((string) $key));
  }

  /**
   * TRUE when a route exists.
   */
  protected function routeExists(string $name): bool {
    try {
      $this->routeProvider->getRouteByName($name);
      return TRUE;
    }
    catch (\Throwable) {
      return FALSE;
    }
  }

}
