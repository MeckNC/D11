<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\tournament_bracket\BracketRenderer;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\tournament_bracket\TournamentStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * A public tournament bracket for Layout Builder and the block layout.
 */
#[Block(
  id: 'tournament_bracket',
  admin_label: new TranslatableMarkup('Tournament Bracket'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class TournamentBracketBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use HeadingSettingsTrait;

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected TournamentStorage $storage,
    protected BracketRenderer $renderer,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('tournament_bracket.storage'),
      $container->get('tournament_bracket.renderer'),
    );
  }

  /**
   * Accent options. Accents color bars and icons only, never text areas.
   */
  protected function accentOptions(): array {
    // 1.2.3: theme names from the MeckNC Colors palette (same five colors).
    return [
      'primary-color-poppy-red' => $this->t('Poppy red'),
      'primary-color-teal' => $this->t('Teal'),
      'secondary-color-gold' => $this->t('Gold'),
      'primary-color-purple' => $this->t('Purple'),
      'secondary-color-logo-blue' => $this->t('Logo blue'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The heading settings are the title; hide the core block title.
      'label_display' => '0',
      'tournament_id' => 0,
      ...Heading::defaults(),
      'show' => BracketRenderer::SHOW_DEFAULTS,
      'mobile' => 'tabs',
      'accent' => 'primary-color-poppy-red',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm(), so it is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component", once
    // tournament_bracket/howto/tournament_bracket.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'tournament_bracket', $this->t('Tournament Bracket'));
    $id = (int) ($this->configuration['tournament_id'] ?? 0);
    $t = $id ? $this->storage->load($id) : NULL;
    $form['tournament'] = [
      '#type' => 'details',
      '#title' => $this->t('Tournament'),
      '#open' => TRUE,
      'tournament_id' => [
        '#type' => 'textfield',
        '#title' => $this->t('Which tournament'),
        '#required' => TRUE,
        '#maxlength' => 300,
        '#autocomplete_route_name' => 'tournament_bracket.autocomplete',
        '#default_value' => $t ? $t['name'] . ' (' . $t['id'] . ')' : '',
        '#description' => $this->t('Type part of a name. Each match shows sport, age group, season and status. Teams and scores are managed at <a href=":url" target="_blank" rel="noopener">Tournaments (opens in a new tab)</a>.', [
          ':url' => Url::fromRoute('tournament_bracket.list')->toString(),
        ]),
      ],
    ];
    $form['heading_settings'] = static::headingForm($this->configuration, [
      'title_description' => $this->t('Empty: the tournament name.'),
      'inner' => TRUE,
      'open' => TRUE,
      'color_picker' => TRUE,
    ]);
    $show = (array) ($this->configuration['show'] ?? []) + BracketRenderer::SHOW_DEFAULTS;
    $labels = [
      'next_up' => $this->t('“Next up” card'),
      'champion' => $this->t('Champion card'),
      'scores' => $this->t('Scores'),
      'seeds' => $this->t('Seeds'),
      'schedule' => $this->t('Date, time and court on each game'),
      'maps' => $this->t('Google Maps link on facility names'),
      'updated' => $this->t('“Updated” date and time'),
      'legend' => $this->t('“How to read the bracket” legend'),
    ];
    $form['display'] = [
      '#type' => 'details',
      '#title' => $this->t('What to show'),
      '#open' => TRUE,
      'show' => [
        '#type' => 'checkboxes',
        '#title' => $this->t('Show'),
        '#title_display' => 'invisible',
        '#options' => $labels,
        '#default_value' => array_keys(array_filter($show)),
      ],
      'mobile' => [
        '#type' => 'select',
        '#title' => $this->t('On phones, show'),
        '#options' => [
          'tabs' => $this->t('One round at a time, with round buttons'),
          'list' => $this->t('All rounds, one below the other'),
        ],
        '#default_value' => $this->configuration['mobile'] ?? 'tabs',
        '#description' => $this->t('Phones open on the current round.'),
      ],
      'accent' => ComponentColors::element('accent', $this->configuration['accent'] ?? 'primary-color-poppy-red', [
        '#title' => $this->t('Accent color (bars and icons only)'),
        '#description' => $this->t('Accent colors are never used behind text.'),
      ], FALSE, BracketRenderer::ACCENT_NAMES, FALSE) ?? [
        '#type' => 'select',
        '#title' => $this->t('Accent color (bars and icons only)'),
        '#options' => $this->accentOptions(),
        '#default_value' => ComponentColors::key($this->configuration['accent'] ?? '', 'accent', TRUE, BracketRenderer::ACCENT_NAMES, FALSE) ?: 'primary-color-poppy-red',
        '#description' => $this->t('Accent colors are never used behind text.'),
      ],
    ];
    return $form;
  }

  /**
   * Reads an ID from "Name (12)" or "12".
   */
  public static function parseId(string $value): int {
    $value = trim($value);
    if (preg_match('/\((\d+)\)\s*$/', $value, $m) || preg_match('/^(\d+)$/', $value, $m)) {
      return (int) $m[1];
    }
    return 0;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $value = (string) $form_state->getValue(['tournament', 'tournament_id']);
    $id = self::parseId($value);
    if (!$id || !$this->storage->load($id)) {
      $form_state->setErrorByName('tournament][tournament_id', $this->t('Choose a tournament from the list. Start typing its name.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['tournament_id'] = self::parseId((string) $form_state->getValue(['tournament', 'tournament_id']));
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    $checked = array_filter((array) $form_state->getValue(['display', 'show']));
    $show = [];
    foreach (array_keys(BracketRenderer::SHOW_DEFAULTS) as $key) {
      $show[$key] = isset($checked[$key]);
    }
    $this->configuration['show'] = $show;
    $mobile = (string) $form_state->getValue(['display', 'mobile']);
    $this->configuration['mobile'] = $mobile === 'list' ? 'list' : 'tabs';
    $accent = (string) $form_state->getValue(['display', 'accent']);
    $this->configuration['accent'] = ComponentColors::key($accent, 'accent', TRUE, BracketRenderer::ACCENT_NAMES, FALSE) ?: 'primary-color-poppy-red';
    // The heading is the title, so never print the core block title too.
    $this->configuration['label_display'] = '0';
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $id = (int) ($this->configuration['tournament_id'] ?? 0);
    $t = $id ? $this->storage->load($id) : NULL;
    if (!$t || !$t['rounds']) {
      return [
        '#cache' => ['tags' => $id ? TournamentStorage::cacheTags($id) : ['tournament_bracket_list']],
      ];
    }
    // Archived tournaments are hidden from the public; tournament admins
    // still see them.
    if (!empty($t['archived']) && !\Drupal::currentUser()->hasPermission('administer tournaments')) {
      return [
        '#cache' => ['tags' => TournamentStorage::cacheTags($id), 'contexts' => ['user.permissions']],
      ];
    }
    $heading = static::normalizeHeading($this->configuration);
    $titleId = Html::getUniqueId('tb-title-' . $t['id']);
    // "No heading" means no heading, even with an empty Title.
    $headingBuild = empty($heading['heading_none']) ? static::buildHeading($heading, $titleId, ['tb-title'], $heading['heading'] !== '' ? NULL : $t['name']) : [];
    return $this->renderer->build($t, [
      'heading' => $headingBuild ?: NULL,
      'title_id' => $headingBuild ? $titleId : '',
      'level' => static::innerHeadingLevel($heading),
      'show' => (array) ($this->configuration['show'] ?? []),
      'mobile' => (string) ($this->configuration['mobile'] ?? 'tabs'),
      'accent' => (string) ($this->configuration['accent'] ?? 'primary-color-poppy-red'),
      'id' => Html::getUniqueId('tb-' . $t['id']),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    $id = (int) ($this->configuration['tournament_id'] ?? 0);
    return Cache::mergeTags(parent::getCacheTags(), $id ? TournamentStorage::cacheTags($id) : []);
  }

}
