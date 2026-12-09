<?php

declare(strict_types=1);

namespace Drupal\league_schedule\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\league_schedule\LeagueAccess;
use Drupal\league_schedule\LeagueRenderer;
use Drupal\league_schedule\LeagueStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * Shows one league's schedule, standings or both.
 */
#[Block(
  id: 'league_schedule_block',
  admin_label: new TranslatableMarkup('League schedule and standings'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class LeagueScheduleBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The placement's Layout Builder component UUID or block entity id.
   */
  protected ?string $instanceId = NULL;

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected LeagueStorage $storage,
    protected LeagueRenderer $renderer,
    protected LeagueAccess $access,
    protected RequestStack $requestStack,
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
      $container->get('league_schedule.storage'),
      $container->get('league_schedule.renderer'),
      $container->get('league_schedule.access'),
      $container->get('request_stack'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'league_id' => 0,
      'display' => 'both',
      'heading_level' => 'h2',
      // 1.4.0: '' (same as the level), '1' to '6' or 'hidden'.
      'heading_display' => '',
      'heading_text' => '',
      'hide_rank_column' => FALSE,
      'show_updated' => TRUE,
      'show_filter' => TRUE,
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
  public function blockForm($form, FormStateInterface $form_state): array {
    // "Watch how to update this component", once
    // league_schedule/howto/league_schedule.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'league_schedule', $this->t('League schedule and standings'));
    $c = $this->configuration;
    $league = $c['league_id'] ? $this->storage->load((int) $c['league_id']) : NULL;
    // "Title and intro" first, with the shared labels (saved keys unchanged).
    $form['title_intro'] = [
      '#type' => 'details',
      '#title' => $this->t('Title and intro'),
      '#open' => TRUE,
      '#weight' => -50,
    ];
    $form['title_intro']['heading_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title (optional)'),
      '#maxlength' => 128,
      '#default_value' => $c['heading_text'],
      '#description' => $this->t('Empty: the league name.'),
    ];
    $form['title_intro']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => array_combine(['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], ['H1', 'H2', 'H3', 'H4', 'H5', 'H6']),
      '#default_value' => $c['heading_level'],
      '#description' => $this->t('Pick the level that fits the page outline. Use H2 under the page title. Sub-headings (Standings, Schedule, weeks, days) follow one level down each.'),
    ];
    $form['title_intro']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => static::display($c['heading_display'] ?? ''),
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['league'] = [
      '#type' => 'textfield',
      '#title' => $this->t('League'),
      '#autocomplete_route_name' => 'league_schedule.autocomplete',
      '#default_value' => $league ? $league['name'] . ' (' . $league['id'] . ')' : '',
      '#required' => TRUE,
      '#maxlength' => 200,
      '#description' => $this->t('Start typing the league name and choose it from the list. Draft leagues show only to staff until published.'),
    ];
    $form['display'] = [
      '#type' => 'radios',
      '#title' => $this->t('Show'),
      '#options' => [
        'both' => $this->t('Standings and schedule'),
        'standings' => $this->t('Standings only'),
        'schedule' => $this->t('Schedule only'),
      ],
      '#default_value' => $c['display'],
    ];
    $form['hide_rank_column'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide the rank column'),
      '#default_value' => $c['hide_rank_column'],
    ];
    $form['show_updated'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the "Updated" line'),
      '#default_value' => $c['show_updated'],
    ];
    $form['show_filter'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the team filter above the schedule'),
      '#default_value' => $c['show_filter'],
    ];
    return $form;
  }

  /**
   * A title style: '', '1' to '6' or 'hidden' ('' for anything else).
   */
  public static function display(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    return isset(Heading::displayOptions()[$value]) ? $value : '';
  }

  /**
   * Gets the league ID from "Name (ID)" or a bare ID.
   */
  protected static function parseLeague(string $value): int {
    if (preg_match('/\((\d+)\)\s*$/', $value, $m)) {
      return (int) $m[1];
    }
    return ctype_digit(trim($value)) ? (int) trim($value) : 0;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $id = self::parseLeague((string) $form_state->getValue('league'));
    if (!$id || !$this->storage->load($id)) {
      $form_state->setErrorByName('league', $this->t('Choose a league from the list.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['league_id'] = self::parseLeague((string) $form_state->getValue('league'));
    $this->configuration['display'] = trim((string) $form_state->getValue('display'));
    foreach (['heading_level', 'heading_text'] as $key) {
      $this->configuration[$key] = trim((string) ($form_state->getValue(['title_intro', $key]) ?? $form_state->getValue($key)));
    }
    $this->configuration['heading_display'] = static::display($form_state->getValue(['title_intro', 'heading_display']) ?? $form_state->getValue('heading_display'));
    foreach (['hide_rank_column', 'show_updated', 'show_filter'] as $key) {
      $this->configuration[$key] = (bool) $form_state->getValue($key);
    }
    // Runtime only (1.2.6); never persist a placement id from a render.
    unset($this->configuration['instance_id']);
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = $this->configuration;
    $id = (int) $c['league_id'];
    $league = $id ? $this->storage->load($id) : NULL;
    $cache = new CacheableMetadata();
    $cache->addCacheTags($id ? LeagueStorage::cacheTags($id) : ['league_schedule_list']);
    $cache->addCacheContexts(['user.permissions']);
    if (!$league) {
      $build = [];
      $cache->applyTo($build);
      return $build;
    }
    // Drafts and archived leagues are hidden from the public; editors who can
    // open the admin schedule still see them.
    $isDraft = $league['status'] === 'draft' || !empty($league['archived']);
    if ($isDraft) {
      $cache->addCacheContexts(['user']);
      if (!$this->access->canView($league)) {
        $build = [];
        $cache->applyTo($build);
        return $build;
      }
    }
    $request = $this->requestStack->getCurrentRequest();
    $build = $this->renderer->build($league, [
      'display' => $c['display'],
      'heading_level' => $c['heading_level'],
      'heading_display' => static::display($c['heading_display'] ?? ''),
      'heading_text' => $c['heading_text'],
      'hide_rank_column' => $c['hide_rank_column'],
      'show_updated' => $c['show_updated'],
      'show_filter' => $c['show_filter'],
      'team' => $request ? (int) $request->query->get('ls_team', 0) : 0,
      // 1.2.6: setInstanceId(), or runtime instance_id config, or ''
      // (LeagueRenderer then uses Html::getUniqueId()).
      'instance' => $this->placementId(),
    ], $isDraft);
    $cache->merge(CacheableMetadata::createFromRenderArray($build))->applyTo($build);
    return $build;
  }

  /**
   * The per-placement value used in the HTML id seed (1.2.5, 1.2.6).
   *
   * Prefers setInstanceId(), then the runtime instance_id configuration
   * key. An empty string means LeagueRenderer should use Html::getUniqueId().
   */
  protected function placementId(): string {
    if ($this->instanceId !== NULL && $this->instanceId !== '') {
      return $this->instanceId;
    }
    $from_config = $this->configuration['instance_id'] ?? '';
    return is_string($from_config) ? $from_config : '';
  }

  /**
   * Sets the per-placement value used in the HTML id seed (1.2.5).
   *
   * @param string $instance_id
   *   The Layout Builder component UUID or the block config entity id.
   */
  public function setInstanceId(string $instance_id): void {
    $this->instanceId = $instance_id;
    // Keep the runtime configuration key in sync (1.2.6).
    $this->configuration['instance_id'] = $instance_id;
  }

}
