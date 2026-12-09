<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Plugin\Layout;

use Drupal\Core\DependencyInjection\DependencySerializationTrait;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Layout\LayoutDefault;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\PluginFormInterface;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_layouts\DatumSectionSettings;
use Drupal\meck_layouts\SectionAttributes;
use Drupal\meck_layouts\SectionSettings;
use Drupal\meck_layouts\Spacing;
use Drupal\meck_layouts\SpacingNote;
use Drupal\meck_layouts\SpacingOptions;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The six Meck sections (meck_layouts.layouts.yml).
 *
 * Theme independent: the section prints only meck-section* classes and
 * --meck-section-* custom properties. The background is a MeckNC Colors
 * palette color (the shared picker dialog); the text color on it is White
 * or County black, set automatically, and a color that neither can be read
 * on is refused. Width is the region's (full width) or a centered container
 * (the other five); spacing is the Datum steps.
 */
class MeckSection extends LayoutDefault implements PluginFormInterface, ContainerFactoryPluginInterface {

  use DependencySerializationTrait;

  /**
   * The live spacing values (labels such as "Large (46px/32px)").
   */
  protected ?Spacing $spacing = NULL;

  /**
   * The "set on www" note under the settings.
   */
  protected ?SpacingNote $spacingNote = NULL;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static($configuration, $plugin_id, $plugin_definition);
    $instance->spacing = $container->get('meck_layouts.spacing');
    $instance->spacingNote = $container->get('meck_layouts.spacing_note');
    return $instance;
  }

  /**
   * The kind (full_width, one_column, ... card_container).
   *
   * Resolved from the plugin ID first (meck_<kind>, or a stored Datum ID in
   * DatumSectionSettings::ALIASES), so a Full width section never renders
   * as a contained One column when the definition lacks meck_kind. Then
   * meck_kind, then one_column.
   */
  protected function kind(): string {
    $id = (string) $this->getPluginId();
    $kind = DatumSectionSettings::ALIASES[$id]
      ?? (str_starts_with($id, 'meck_') ? substr($id, 5) : '');
    if (!isset(SectionSettings::KINDS[$kind])) {
      $kind = (string) ($this->getPluginDefinition()->get('meck_kind') ?? '');
    }
    return isset(SectionSettings::KINDS[$kind]) ? $kind : 'one_column';
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return parent::defaultConfiguration() + SectionSettings::defaults($this->kind());
  }

  /**
   * {@inheritdoc}
   *
   * A fixed key order (label, context_mapping, then the Meck settings), so
   * Drupal 10 and 11 save byte-identical section settings and a config
   * import never sees a change that is only key order.
   */
  public function getConfiguration() {
    $c = parent::getConfiguration();
    $order = array_merge(['label', 'context_mapping'], array_keys(SectionSettings::defaults($this->kind())));
    $out = [];
    foreach ($order as $key) {
      if (array_key_exists($key, $c)) {
        $out[$key] = $c[$key];
      }
    }
    return $out + $c;
  }

  /**
   * The normalized settings.
   */
  public function settings(): array {
    return SectionSettings::normalize($this->kind(), $this->configuration);
  }

  /**
   * {@inheritdoc}
   */
  public function build(array $regions) {
    $build = parent::build($regions);
    $kind = $this->kind();
    $build['#attributes'] = SectionAttributes::build($kind, $this->settings(), $build['#attributes'] ?? []);
    $build['#attached']['library'][] = 'meck_layouts/sections';
    $build['#meck_kind'] = $kind;
    $build['#cache']['tags'][] = 'meck_colors_tokens';
    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    $kind = $this->kind();
    $s = $this->settings();
    $form['label']['#description'] = $this->t('Only editors see this name.');
    $form['#attributes']['class'][] = 'meck-section-form';
    $form['#attached']['library'][] = 'meck_layouts/editor';
    // The shared MeckNC Colors 1.1.3 picker, with tints (feature 2).
    $picker = ComponentColors::available() ? [
      '#type' => 'meck_color_picker',
      '#empty_option' => $this->t('None (no background)'),
    ] : NULL;
    $form['bg_color'] = ($picker ?? ['#type' => 'textfield', '#size' => 30]) + [
      '#title' => $this->t('Background color'),
      '#default_value' => $s['bg_color'],
    ];
    $form['bg_help'] = [
      '#markup' => '<p class="meck-lb-help meck-lb-help--picker">' . $this->t('Same shared Meck Colors picker as every Meck component. Colors that can’t reach 4.5:1 with white or County black are refused.') . '</p>',
    ];
    $values = $this->spacing?->values() ?? [];
    $form['spacing_outer'] = [
      '#type' => 'select',
      '#title' => $this->t('Space above and below the section (outer)'),
      '#options' => $values ? SpacingOptions::selectOptions($values, 'section_outer') : $this->translated(SectionSettings::SPACING),
      '#default_value' => $s['spacing_outer'],
    ];
    $form['spacing_inner'] = [
      '#type' => 'select',
      '#title' => $this->t('Space inside the section (inner)'),
      '#options' => $values ? SpacingOptions::selectOptions($values, 'section_inner') : $this->translated(SectionSettings::SPACING),
      '#default_value' => $s['spacing_inner'],
    ];
    if ($kind === 'full_width') {
      $form['spacing_inner']['#description'] = $this->t('Also sets the side padding: any size lines the content up with the navigation bar; None runs it edge to edge (for heroes and full-bleed images).');
    }
    if (isset(SectionSettings::COLUMNS[$kind])) {
      // 2.0.41: two and three columns offer their widths as radios (core's
      // column_widths); a section saved with another split keeps it.
      $two = isset(SectionSettings::COLUMN_CHOICES[$kind]);
      $form['columns'] = [
        '#type' => $two ? 'radios' : 'select',
        '#title' => $two ? $this->t('Column widths') : $this->t('Column widths (percent, left to right)'),
        '#options' => $this->translated(SectionSettings::columnOptions($kind, (string) $s['columns'])),
        '#default_value' => $s['columns'],
        '#description' => $this->t('On phones the columns stack, first column on top.'),
      ];
      $form['gap'] = [
        '#type' => 'select',
        '#title' => $this->t('Space between columns'),
        '#options' => $this->translated(SectionSettings::GAPS),
        '#default_value' => $s['gap'],
      ];
    }
    if ($kind === 'card_container') {
      $form['header_align'] = [
        '#type' => 'radios',
        '#title' => $this->t('Header alignment'),
        '#options' => $this->translated(SectionSettings::HEADER_ALIGN),
        '#default_value' => $s['header_align'],
      ];
      $form['width'] = [
        '#type' => 'select',
        '#title' => $this->t('Container width'),
        '#options' => $this->translated(SectionSettings::WIDTHS),
        '#default_value' => $s['width'],
      ];
      $form['cards_per_row'] = [
        '#type' => 'select',
        '#title' => $this->t('Cards per row on a wide screen'),
        '#options' => SectionSettings::CARDS_PER_ROW,
        '#default_value' => $s['cards_per_row'],
        '#description' => $this->t('Put Meck card components (CTA cards, Icon Card...) in the Cards region. Fewer cards fit per row on tablets, and one per row on phones.'),
      ];
    }
    if ($this->spacingNote) {
      $form['meck_spacing_note'] = $this->spacingNote->build();
    }
    return $form;
  }

  /**
   * Options with translated labels.
   */
  protected function translated(array $options): array {
    // The labels are the fixed strings in SectionSettings.
    // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
    return array_map(fn(string $label) => $this->t($label), $options);
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {
    $bg = (string) $form_state->getValue('bg_color');
    if ($bg === '') {
      return;
    }
    $hex = SectionSettings::isRef($bg) ? ComponentColors::hex($bg) : NULL;
    if ($hex === NULL) {
      $form_state->setErrorByName('bg_color', $this->t('Pick a MeckNC Colors palette color, or None.'));
    }
    elseif (SectionSettings::textOn($hex) === NULL) {
      $form_state->setErrorByName('bg_color', $this->t('@c (@hex): neither white nor County black text reaches 4.5:1 on it. Pick a darker or lighter color.', [
        '@c' => ComponentColors::label($bg),
        '@hex' => strtoupper($hex),
      ]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $values = [];
    foreach (array_keys(SectionSettings::defaults($this->kind())) as $key) {
      $values[$key] = $form_state->getValue($key);
    }
    $this->configuration = SectionSettings::normalize($this->kind(), $values) + $this->configuration;
  }

}
