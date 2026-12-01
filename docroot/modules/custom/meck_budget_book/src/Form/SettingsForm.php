<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\Format;
use Drupal\meck_budget_book\RemoteClient;
use Drupal\meck_budget_book\Store;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_colors\Element\ColorPicker;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_page_title_color\Plugin\Field\FieldWidget\PageTitleColorWidget;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Budget data source (1.6.0): this site, or the budget site's JSON feed.
 * Also the stat card bar color (1.7.4) and the page title color (1.10.0).
 *
 * /admin/config/content/budget-book. Only the Department budget block uses
 * the remote source. This site's own budget book pages, blocks and feed are
 * unchanged by this setting.
 */
final class SettingsForm extends ConfigFormBase {

  private RemoteClient $remote;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $f = parent::create($container);
    $f->remote = $container->get('meck_budget_book.remote');
    return $f;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['meck_budget_book.settings'];
  }

  /**
   * Hosts that may use http:// (testing on the same server only).
   */
  public static function isLoopback(string $host): bool {
    return in_array(strtolower($host), ['localhost', '127.0.0.1', '[::1]', '::1'], TRUE) || str_ends_with(strtolower($host), '.localhost');
  }

  /**
   * Checks and tidies a Budget site address. Returns [address, error].
   */
  public static function cleanUrl(string $url): array {
    $url = rtrim(trim($url), '/');
    $p = parse_url($url);
    if ($url === '' || !$p || empty($p['scheme']) || empty($p['host'])) {
      return ['', 'Enter the budget site address, for example https://budget.mecknc.gov'];
    }
    $scheme = strtolower($p['scheme']);
    if ($scheme !== 'https' && !($scheme === 'http' && self::isLoopback($p['host']))) {
      return ['', 'The budget site address must start with https:// (http:// is allowed only for localhost testing).'];
    }
    if (isset($p['query']) || isset($p['fragment']) || isset($p['user']) || isset($p['pass'])) {
      return ['', 'Enter only the site address, without ?, # or a user name, for example https://budget.mecknc.gov'];
    }
    if (isset($p['path']) && str_contains($p['path'], '/budget')) {
      return ['', 'Enter the site address only, without /budget or /budget/api, for example https://budget.mecknc.gov'];
    }
    return [$url, NULL];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $c = $this->config('meck_budget_book.settings');
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('Where the <em>Department budget</em> block (Layout Builder, Mecklenburg Components) gets its budget figures. Use <strong>Remote budget site</strong> on a site that has no budget data of its own, such as the Public Information site, to show the budget site\'s figures. Nothing else on this site changes.') . '</p>',
    ];
    $form['source'] = [
      '#type' => 'radios',
      '#title' => $this->t('Budget data source'),
      '#options' => [
        'local' => $this->t('This site'),
        'remote' => $this->t('Remote budget site'),
      ],
      'local' => ['#description' => $this->t('The budget years imported on this site (Annual budget). The default.')],
      'remote' => ['#description' => $this->t('Another site that runs the budget book, for example budget.mecknc.gov. The block always shows that site\'s newest published year and follows it when a new year is published.')],
      '#default_value' => $c->get('source') ?: 'local',
      '#required' => TRUE,
    ];
    $form['remote_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Budget site address'),
      '#default_value' => (string) $c->get('remote_url'),
      '#placeholder' => 'https://budget.mecknc.gov',
      '#maxlength' => 255,
      '#description' => $this->t('The address of the budget site only, starting with https://, for example https://budget.mecknc.gov. The figures come from its feed: ADDRESS/budget/api/years and one file per year, ADDRESS/budget/api/newest/departments/all, and the View full budget book button goes to ADDRESS/budget?fy=YEAR. For testing on one server, http://localhost is allowed.'),
      '#states' => [
        'visible' => [':input[name="source"]' => ['value' => 'remote']],
        'required' => [':input[name="source"]' => ['value' => 'remote']],
      ],
    ];
    if ($this->remote->isRemote()) {
      $last = (int) \Drupal::state()->get('meck_budget_book.remote_refreshed', 0);
      $years = $this->remote->get('years');
      $form['status'] = [
        '#type' => 'details',
        '#title' => $this->t('Connection'),
        '#open' => TRUE,
        'text' => [
          '#markup' => '<p>' . ($years
            ? $this->t('Connected to @site. Newest published year: FY@fy. Published years: @list.', ['@site' => $this->remote->base(), '@fy' => $years['newest'] ?? '?', '@list' => implode(', ', array_map(fn($y) => 'FY' . $y['fy'], (array) ($years['years'] ?? [])))])
            : $this->t('The budget feed at @url could not be read. Department budget blocks show nothing until it can be read. See Reports > Recent log messages (type meck_budget_book).', ['@url' => $this->remote->url('years')]))
          . '</p><p>' . ($last ? $this->t('Last refresh: @date; cron refreshes the figures every hour. Each copy is kept for 6 hours and the last good copy is shown if the budget site is down.', ['@date' => Format::apDate($last) . ', ' . str_replace([':00 ', 'am', 'pm'], [' ', 'a.m.', 'p.m.'], date('g:i a', $last))]) : $this->t('Not refreshed by cron yet. Cron refreshes the figures every hour.')) . '</p>',
        ],
        'refresh' => [
          '#type' => 'submit',
          '#value' => $this->t('Refresh budget data now'),
          '#submit' => ['::refresh'],
          '#limit_validation_errors' => [],
          '#attributes' => ['class' => ['button--small']],
        ],
      ];
    }
    // 1.7.4: one top bar color for the stat cards (MeckNC Colors Addendum
    // 17). Empty keeps the rotating colors every site had before.
    $bar = Builder::barKey($c->get(Builder::CARD_BAR_KEY));
    $element = [
      '#title' => $this->t('Stat card top bar color'),
      '#description' => $this->t('The bar along the top of the key figure cards (Budget at a glance, department pages, Department budget block). "Rotating colors" keeps each card in a different brand color, as before. A single color needs at least 3:1 against the white card.'),
      '#empty_option' => $this->t('Rotating colors (as before)'),
    ];
    $form[Builder::CARD_BAR_KEY] = ComponentColors::element('accent', $bar, $element, FALSE, Builder::CARD_BAR_NAMES) ?? $element + [
      '#type' => 'select',
      '#options' => ['' => $this->t('Rotating colors (as before)')] + ComponentColors::options('accent', Builder::CARD_BAR_NAMES) + array_map(static fn(array $b): string => $b['label'], Builder::EXTRA_BARS),
      '#default_value' => $bar,
    ];
    // 1.7.5: the two colors that replace gold and green in the rotation can
    // be picked too.
    if (($form[Builder::CARD_BAR_KEY]['#type'] ?? '') === 'meck_color_picker') {
      foreach (Builder::EXTRA_BARS as $name => $extra) {
        $form[Builder::CARD_BAR_KEY]['#refs'][] = $extra['ref'];
        if ($bar === $name) {
          $form[Builder::CARD_BAR_KEY]['#default_value'] = $extra['ref'];
        }
      }
    }
    // 1.10.0: the page title band color on the public budget pages, from
    // the same choices as the standard pages' Page title color.
    if (\Drupal::hasService('meck_page_title_color.colors') && class_exists(PageTitleColorWidget::class)) {
      $refs = \Drupal::service('meck_page_title_color.colors')->allowedRefs();
      $saved = (string) $c->get(Builder::TITLE_BAND_KEY);
      $form[Builder::TITLE_BAND_KEY] = [
        '#type' => 'meck_color_picker',
        '#title' => $this->t('Page title color'),
        '#description' => ($saved !== '' && !in_array($saved, $refs, TRUE)
          ? $this->t('The previous color is unavailable. Choose a color shown here.') . ' '
          : '') . $this->t('The solid band behind the page title and subtitle on /budget, the agency pages and the Introduction pages. "Default" uses the same color as standard pages. Only colors with readable title text are offered.'),
        '#default_value' => in_array($saved, $refs, TRUE) ? $saved : '',
        '#empty_option' => $this->t('Default (same as standard pages)'),
        '#refs' => $refs,
        '#process' => [[ColorPicker::class, 'processPicker'], [PageTitleColorWidget::class, 'showStandaloneShades']],
        '#element_validate' => [[PageTitleColorWidget::class, 'validateSelection']],
      ];
    }
    elseif (($saved = (string) $c->get(Builder::TITLE_BAND_KEY)) !== '') {
      // Keep the saved color when the picker is unavailable.
      $form[Builder::TITLE_BAND_KEY] = ['#type' => 'value', '#value' => $saved];
    }
    $feed = Url::fromRoute('meck_budget_book.api.years', [], ['absolute' => TRUE])->toString();
    $form['feed'] = [
      '#type' => 'details',
      '#title' => $this->t('This site\'s budget feed'),
      '#open' => FALSE,
      'text' => [
        '#markup' => '<p>' . $this->t('Every site with this module also publishes its own published budget years as a read-only feed, which another site can use as its Budget site address. Drafts are never included.') . '</p><ul>'
          . '<li><a href=":y">' . $this->t('Years (newest first)') . '</a>: /budget/api/years</li>'
          . '<li>' . $this->t('Departments with data in a year') . ': /budget/api/fy2027/departments ' . $this->t('or') . ' /budget/api/newest/departments</li>'
          . '<li>' . $this->t('Every department in one file (what remote sites read)') . ': /budget/api/fy2027/departments/all ' . $this->t('or') . ' /budget/api/newest/departments/all; ' . $this->t('add ?download=1 to save it as a file') . '</li>'
          . '<li>' . $this->t('The same as CSV for Excel') . ': /budget/api/fy2027/departments/all.csv</li>'
          . '<li>' . $this->t('One department\'s budget') . ': /budget/api/fy2027/department/public-information-department ' . $this->t('or') . ' /budget/api/newest/department/public-information-department</li></ul>',
      ],
    ];
    $form['feed']['text']['#markup'] = str_replace(':y', htmlspecialchars($feed, ENT_QUOTES), (string) $form['feed']['text']['#markup']);
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    // 1.7.4: a single stat card bar color needs 3:1 on the white card.
    $raw = $form_state->getValue(Builder::CARD_BAR_KEY);
    $bar = Builder::barKey($raw);
    $form_state->setValue(Builder::CARD_BAR_KEY, $bar);
    // 1.7.5: gold and green read as their replacements, but a pick of
    // either is still refused (under 3:1).
    $picked = ComponentColors::key((string) $raw, 'accent', TRUE, Builder::CARD_BAR_NAMES);
    $check = isset(Builder::REPLACED[$picked]) ? $picked : $bar;
    if ($check !== '') {
      $ratio = ButtonStyles::ratio((string) ($check === $bar ? Builder::barHex($bar) : ComponentColors::hex($check)), '#ffffff');
      if ($ratio < 3.0) {
        $form_state->setErrorByName(Builder::CARD_BAR_KEY, $this->t('Stat card top bar color: @color is only @ratio:1 against the card background (#ffffff); pick a color with at least 3:1, or Rotating colors.', [
          '@color' => ComponentColors::label($check),
          '@ratio' => number_format(floor($ratio * 100) / 100, 2),
        ]));
      }
    }
    $source = (string) $form_state->getValue('source');
    if (!in_array($source, ['local', 'remote'], TRUE)) {
      $form_state->setErrorByName('source', $this->t('Choose a budget data source.'));
      return;
    }
    $raw = trim((string) $form_state->getValue('remote_url'));
    if ($source === 'local' && $raw === '') {
      return;
    }
    [$url, $error] = self::cleanUrl($raw);
    if ($error !== NULL && ($source === 'remote' || $raw !== '')) {
      $form_state->setErrorByName('remote_url', $error);
      return;
    }
    $form_state->setValue('remote_url', $url);
    if ($source === 'remote') {
      $t = $this->remote->test($url);
      if (isset($t['error'])) {
        $form_state->setErrorByName('remote_url', $this->t('The budget feed at @url could not be read: @e', ['@url' => $this->remote->url('years', $url), '@e' => $t['error']]));
      }
      elseif (empty($t['data']['newest'])) {
        $this->messenger()->addWarning($this->t('The budget site has no published year yet. Department budget blocks show nothing until it does.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('meck_budget_book.settings')
      ->set('source', (string) $form_state->getValue('source'))
      ->set('remote_url', (string) $form_state->getValue('remote_url'))
      ->set(Builder::CARD_BAR_KEY, (string) $form_state->getValue(Builder::CARD_BAR_KEY))
      ->set(Builder::TITLE_BAND_KEY, (string) $form_state->getValue(Builder::TITLE_BAND_KEY))
      ->save();
    // Blocks rebuild with the new source.
    Cache::invalidateTags([Store::TAG, RemoteClient::TAG]);
    parent::submitForm($form, $form_state);
    if ($this->remote->isRemote()) {
      $n = $this->remote->refreshAll();
      $this->messenger()->addStatus($this->t('Budget data read from @site (@ok feed files).', ['@site' => $this->remote->base(), '@ok' => $n['ok']]));
      if ($n['failed']) {
        $this->messenger()->addWarning($this->t('@n feed files could not be read. See Reports > Recent log messages.', ['@n' => $n['failed']]));
      }
    }
  }

  /**
   * "Refresh budget data now".
   */
  public function refresh(array &$form, FormStateInterface $form_state): void {
    $n = $this->remote->refreshAll();
    Cache::invalidateTags([RemoteClient::TAG]);
    $this->messenger()->addStatus($this->t('Budget data refreshed: @ok feed files read.', ['@ok' => $n['ok']]));
    if ($n['failed']) {
      $this->messenger()->addWarning($this->t('@n feed files could not be read; the last good copies are still shown. See Reports > Recent log messages.', ['@n' => $n['failed']]));
    }
  }

}
