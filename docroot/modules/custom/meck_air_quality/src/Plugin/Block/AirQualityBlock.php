<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_air_quality\AirQualityFetcher;
use Drupal\meck_air_quality\Builder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * Current AQI and today/tomorrow forecast.
 */
#[Block(
  id: 'meck_air_quality',
  admin_label: new TranslatableMarkup('Air quality'),
  category: new TranslatableMarkup('AQ Widgets'),
)]
final class AirQualityBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Shared widget builder.
   *
   * @var \Drupal\meck_air_quality\Builder
   */
  protected Builder $builder;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $b = new static($configuration, $plugin_id, $plugin_definition);
    $b->builder = $container->get('meck_air_quality.builder');
    return $b;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'heading' => 'Air Quality Data',
      'heading_level' => '2',
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_center' => FALSE,
      'refresh' => TRUE,
      'label_display' => '0',
    ];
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
    // meck_air_quality/howto/meck_air_quality.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'meck_air_quality', $this->t('Air quality'));
    // Grouped like the other Meck components; blockSubmit() reads the values
    // back out of the group, so the saved keys are the same as before.
    // The shared "Title and intro" fields (meck_component_base). Levels H2 to
    // H5, because the day cards use the next level down and the refresh
    // address only takes 2 to 5. There is always a heading, so no
    // "No heading".
    $form['title_intro'] = Heading::formElements($this->configuration, [
      'group' => TRUE,
      'min_level' => 2,
      'maxlength' => 80,
      'title_help' => (string) $this->t('Empty: "Air Quality Data".'),
      'label_fallback' => FALSE,
    ]);
    unset($form['title_intro']['heading_none'], $form['title_intro']['heading_level']['#options']['6']);
    $form['title_intro']['heading_level']['#description'] = $this->t('Choose the level that fits the page outline. Card headings use the next level down.');
    $form['refresh'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Quietly refresh readings in the browser after the page loads'),
      '#description' => $this->t('Keeps cached pages current. No announcements, no focus changes.'),
      '#default_value' => $this->configuration['refresh'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $get = static fn (string $key) => $form_state->getValue(['title_intro', $key]) ?? $form_state->getValue($key);
    $heading = Heading::fromForm((array) $form_state->getValue('title_intro'));
    unset($heading['heading_none']);
    $heading['heading_level'] = (string) max(2, min(5, (int) $heading['heading_level']));
    $this->configuration = $heading + $this->configuration;
    $this->configuration['refresh'] = (bool) $form_state->getValue('refresh');
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $props = Heading::props(['heading_none' => FALSE] + $this->configuration);
    return $this->builder->build((string) $this->configuration['heading'], (int) $this->configuration['heading_level'], (bool) $this->configuration['refresh'], FALSE, $props['classes']);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge(): int {
    return AirQualityFetcher::FRESH_SECONDS;
  }

}
