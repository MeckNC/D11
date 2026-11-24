<?php

declare(strict_types=1);

namespace Drupal\meck_ordinance_listing\Plugin\Block;

use Drupal\meck_ordinance_listing\CardBar;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_ordinance_listing\OrdinanceListingBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * Searchable, filterable list of the site's published ordinances.
 */
#[Block(
  id: 'meck_ordinance_listing',
  admin_label: new TranslatableMarkup('Ordinance listing'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class OrdinanceListingBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The placement's Layout Builder component UUID or block entity id.
   */
  private ?string $instanceId = NULL;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, private readonly OrdinanceListingBuilder $builder) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('meck_ordinance_listing.builder'));
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    // The component prints its own heading; hide the block title.
    return ['label_display' => '0'] + OrdinanceListingBuilder::DEFAULTS + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm() and keeps its own copy, so
   * the field is relabelled here.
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
    // meck_ordinance_listing/howto/meck_ordinance_listing.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'meck_ordinance_listing', $this->t('Ordinance listing'));
    $c = OrdinanceListingBuilder::normalize($this->configuration);
    // Shared Title and intro fields (H1-H6, Hidden display style, Highlight,
    // Text align center, No heading). Values are read back from this group
    // in blockSubmit().
    $form['title_intro'] = Heading::formElements($c, [
      'group' => TRUE,
      'maxlength' => 150,
      'label_fallback' => FALSE,
    ]);
    $form['title_intro']['heading']['#description'] = $this->t('Plain text. Names the listing for screen readers even when the display style is Hidden. Leave blank to use "Ordinance listing" as a hidden name. To show no heading element, check "No heading" below.');
    $form['title_intro']['heading_level']['#description'] = $this->t('Pick the level that fits the page outline, not the size you want: H2 for a main section under the page title (H1). Ordinance titles on the cards use the next level down.');
    $form['search_hint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Search box hint'),
      '#default_value' => $c['search_hint'],
      '#maxlength' => 255,
      '#description' => $this->t('Plain text shown under the "Search ordinances" label. Leave blank for none.'),
    ];
    $form['items_per_page'] = [
      '#type' => 'number',
      '#title' => $this->t('Ordinances per page'),
      '#default_value' => $c['items_per_page'],
      '#min' => 1,
      '#max' => 50,
      '#description' => $this->t('1 to 50. Desktop shows 3 cards per row, so 24, 36 or 48 fill the rows evenly.'),
      '#required' => TRUE,
    ];
    $topics = $this->builder->topicOptions();
    $form['default_topic'] = [
      '#type' => 'select',
      '#title' => $this->t('Default topic'),
      '#options' => ['' => $this->t('- All topics -')] + $topics,
      '#default_value' => isset($topics[$c['default_topic']]) ? $c['default_topic'] : '',
      '#description' => $topics ? $this->t('The Topic filter starts on this topic. Visitors can still choose All topics.') : $this->t('There are no Ordinance topics yet.'),
      '#access' => (bool) $topics || $c['default_topic'] !== '',
    ];
    // 1.0.9: card top bar color (MeckNC Colors Addendum 17).
    $form[CardBar::KEY] = CardBar::element($this->configuration[CardBar::KEY] ?? '');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    // 1.0.9: a chosen card top bar color needs 3:1.
    if ($error = CardBar::error($form_state->getValue(CardBar::KEY))) {
      $form_state->setErrorByName(CardBar::KEY, $error);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $intro = (array) $form_state->getValue('title_intro');
    if (!$intro) {
      $intro = [];
      foreach (Heading::KEYS as $key) {
        $intro[$key] = $form_state->getValue($key);
      }
    }
    $values = Heading::fromForm($intro);
    foreach (['search_hint', 'items_per_page', 'default_topic'] as $key) {
      $values[$key] = $form_state->getValue($key);
    }
    // Drop the legacy hide-heading checkbox once the form has been saved.
    unset($this->configuration['heading_hidden']);
    foreach (OrdinanceListingBuilder::normalize($values) as $key => $value) {
      $this->configuration[$key] = $value;
    }
    // The component prints the heading itself.
    $this->configuration['label_display'] = '0';
    // 1.0.9: the default bar color is not saved (same settings and id).
    $bar = CardBar::toSave($form_state->getValue(CardBar::KEY));
    if ($bar === NULL) {
      unset($this->configuration[CardBar::KEY]);
    }
    else {
      $this->configuration[CardBar::KEY] = $bar;
    }
    // Runtime only (1.0.14); never persist a placement id from a render.
    unset($this->configuration['instance_id']);
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $seed = $this->getPluginId() . ':' . serialize(OrdinanceListingBuilder::normalize($this->configuration)) . ':' . ($this->configuration['label'] ?? '');
    // 1.0.13: two listings with the same settings got the same HTML ids
    // (ADA FAIL, WCAG 1.3.1, 3.3.2, 4.1.2). The seed now includes this
    // placement: the Layout Builder component UUID, or the block config
    // entity id. Both are stable across page loads and in-place updates.
    // Without either (a programmatic render) the id is made unique per page
    // with Html::getUniqueId().
    // 1.0.14: also read a runtime instance_id from block configuration, so
    // unique ids still work if setInstanceId() is missing (stale opcache).
    $placement = $this->placementId();
    if ($placement !== '') {
      return $this->builder->build($this->configuration, $seed . ':' . $placement);
    }
    return $this->builder->build($this->configuration, $seed, TRUE);
  }

  /**
   * The per-placement value used in the HTML id seed (1.0.13, 1.0.14).
   *
   * Prefers setInstanceId(), then the runtime instance_id configuration
   * key. An empty string means the builder should use Html::getUniqueId().
   */
  private function placementId(): string {
    if ($this->instanceId !== NULL && $this->instanceId !== '') {
      return $this->instanceId;
    }
    $from_config = $this->configuration['instance_id'] ?? '';
    return is_string($from_config) ? $from_config : '';
  }

  /**
   * Sets the per-placement value used in the HTML id seed (1.0.13).
   *
   * @param string $instance_id
   *   The Layout Builder component UUID or the block config entity id.
   */
  public function setInstanceId(string $instance_id): void {
    $this->instanceId = $instance_id;
    // Keep the runtime configuration key in sync (1.0.14).
    $this->configuration['instance_id'] = $instance_id;
  }

}
