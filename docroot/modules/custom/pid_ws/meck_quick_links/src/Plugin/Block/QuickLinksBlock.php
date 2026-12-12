<?php

declare(strict_types=1);

namespace Drupal\meck_quick_links\Plugin\Block;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\BlockWidth;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_quick_links\QuickLinksColors;
use Drupal\meck_quick_links\QuickLinksData;
use Drupal\meck_quick_links\QuickLinksRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Quick links: link tiles with an optional heading and Browse all button.
 */
#[Block(
  id: 'meck_quick_links',
  admin_label: new TranslatableMarkup('Quick links'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class QuickLinksBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Form state key: how many tile rows the form shows.
   */
  private const ROWS_KEY = 'meck_quick_links_rows';

  /**
   * Empty rows shown below the saved tiles.
   */
  private const SPARE_ROWS = 2;

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected ElementInfoManagerInterface $elementInfo,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('element_info'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'label_display' => '0',
      'data' => QuickLinksData::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * The normalized saved settings.
   */
  protected function data(): array {
    return QuickLinksData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * The complete form state (block forms get a SubformState).
   */
  protected static function complete(FormStateInterface $form_state): FormStateInterface {
    return $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_quick_links/builder';
    $form['#attributes']['class'][] = 'mql-builder';
    HowtoVideo::addToForm($form, 'meck_quick_links', $this->t('Quick links'));

    $form['text'] = [
      '#type' => 'details',
      '#title' => $this->t('Heading and intro'),
      '#open' => TRUE,
    ];
    $form['text']['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Section heading (optional)'),
      '#default_value' => $d['heading'],
      '#maxlength' => 120,
      '#description' => $this->t('For example "Find a Department". Leave empty for no heading.'),
    ];
    $form['text']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('Default H2. Pick the level that fits the page outline (one level below the heading above it).'),
    ];
    $form['text']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['text']['intro'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Intro line (optional)'),
      '#default_value' => $d['intro'],
      '#rows' => 2,
      '#maxlength' => 300,
    ];

    $this->tilesForm($form, $form_state, $d);

    $form['look'] = [
      '#type' => 'details',
      '#title' => $this->t('Columns and trim color'),
      '#open' => TRUE,
    ];
    $form['look']['columns'] = [
      '#type' => 'select',
      '#title' => $this->t('Columns'),
      '#options' => [
        'auto' => $this->t('Auto (fits the section width)'),
        '1' => $this->t('1 column'),
        '2' => $this->t('2 columns'),
        '3' => $this->t('3 columns'),
        '4' => $this->t('4 columns'),
      ],
      '#default_value' => $d['columns'],
      '#description' => $this->t('Auto fills the section or region the block is in. Fixed columns still drop to one column on phones, and to fewer columns in a region too narrow for them.'),
    ];
    $form['look']['trim_color'] = $this->picker($d['trim_color']);
    // 1.3.2 (Mike, Dec. 12, 2026, #1020): width in the column, like Meck
    // Text. A new block (no tiles yet) starts at 75%; saved blocks keep
    // their width (100% when none was saved).
    $new = $d['tiles'] === [] && !isset($this->configuration['width']);
    $form['look'] += BlockWidth::elements($new ? '75' : ($this->configuration['width'] ?? 'full'), $this->configuration['place'] ?? NULL, $this->t('quick links block'));

    $form['browse'] = [
      '#type' => 'details',
      '#title' => $this->t('Browse all button'),
      '#open' => TRUE,
    ];
    $form['browse']['browse_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show a "Browse all" button'),
      '#default_value' => $d['browse_enabled'],
      '#description' => $this->t('An outline button under the tiles. Untick to hide it completely.'),
      '#attributes' => ['data-mql-browse-toggle' => 'on'],
    ];
    $visible = ['visible' => [':input[data-mql-browse-toggle="on"]' => ['checked' => TRUE]]];
    $required = ['required' => [':input[data-mql-browse-toggle="on"]' => ['checked' => TRUE]]];
    $form['browse']['fields'] = ['#type' => 'container', '#states' => $visible];
    $form['browse']['fields']['browse_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button text'),
      '#default_value' => $d['browse_label'],
      '#maxlength' => 60,
      '#description' => $this->t('For example "Browse all departments".'),
      '#states' => $required,
    ];
    $form['browse']['fields']['browse_link'] = LinkField::element([
      '#title' => $this->t('Button link'),
      '#states' => $required,
    ], $d['browse_link']);
    return $form;
  }

  /**
   * The tile table: any number of rows, "Add another tile" adds one.
   */
  protected function tilesForm(array &$form, FormStateInterface $form_state, array $d): void {
    $complete = static::complete($form_state);
    $rows = (int) ($complete->get(self::ROWS_KEY) ?? 0);
    if ($rows < 1) {
      $rows = count($d['tiles']) + self::SPARE_ROWS;
      $complete->set(self::ROWS_KEY, $rows);
    }
    $form['tiles'] = [
      '#type' => 'details',
      '#title' => $this->t('Link tiles'),
      '#open' => TRUE,
    ];
    $form['tiles']['wrap'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'mql-tiles-wrap'],
    ];
    $form['tiles']['wrap']['list'] = [
      '#type' => 'table',
      '#caption' => $this->t('Each tile is one link; the whole tile is clickable. Add as many as you need. Drag or use the weights to reorder; clear a row or tick Remove to take a tile off. Empty rows are ignored.'),
      '#header' => [
        $this->t('Tile text'),
        $this->t('Link'),
        $this->t('Icon (optional)'),
        $this->t('Remove'),
        $this->t('Order'),
      ],
      '#tabledrag' => [[
        'action' => 'order',
        'relationship' => 'sibling',
        'group' => 'mql-tile-weight',
      ],
      ],
      '#attributes' => ['class' => ['mql-tiles']],
    ];
    $tiles = array_pad($d['tiles'], $rows, ['label' => '', 'link' => '']);
    foreach ($tiles as $i => $tile) {
      $n = $i + 1;
      $row = &$form['tiles']['wrap']['list'][$i];
      $row['#attributes']['class'][] = 'draggable';
      $row['#weight'] = $i;
      $row['label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Tile @n text', ['@n' => $n]),
        // Shown when the tiles stack in a narrow tray (css/builder.css).
        '#title_display' => 'before',
        '#default_value' => $tile['label'],
        '#size' => 24,
        '#maxlength' => QuickLinksData::LABEL_MAX,
      ];
      $row['link'] = LinkField::element([
        '#title' => $this->t('Tile @n link', ['@n' => $n]),
        '#title_display' => 'before',
        '#size' => 28,
        '#description' => '',
      ], $tile['link']);
      $row['icon'] = $this->iconField($n, $tile);
      $row['remove'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Remove tile @n', ['@n' => $n]),
        '#title_display' => 'after',
      ];
      $row['weight'] = [
        '#type' => 'weight',
        '#title' => $this->t('Order of tile @n', ['@n' => $n]),
        '#title_display' => 'invisible',
        '#default_value' => $i,
        '#delta' => max(10, $rows),
        '#attributes' => ['class' => ['mql-tile-weight']],
      ];
      unset($row);
    }
    $form['tiles']['wrap']['add'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add another tile'),
      '#name' => 'mql_add_tile',
      '#submit' => [[static::class, 'addTileSubmit']],
      '#limit_validation_errors' => [],
      '#ajax' => [
        'callback' => [static::class, 'tilesAjax'],
        'wrapper' => 'mql-tiles-wrap',
        'effect' => 'none',
      ],
    ];
    $form['tiles']['help'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Outside links (another website) open in a new tab and screen readers hear "(opens in a new tab)". An icon is optional: it shows in a circle of the trim color at the left of the tile, and screen readers skip it.'),
      '#attributes' => ['class' => ['description', 'mql-note']],
    ];
  }

  /**
   * A tile's optional icon (1.1.0): the Meck Font Awesome picker, or a name
   * box when meck_fontawesome is off.
   */
  protected function iconField(int $n, array $tile): array {
    $icon = (string) ($tile['icon'] ?? '');
    $style = (string) ($tile['icon_style'] ?? 'solid');
    if ($this->elementInfo->getInfo('meck_fa_icon_picker')) {
      return [
        '#type' => 'meck_fa_icon_picker',
        '#title' => $this->t('Tile @n icon (optional)', ['@n' => $n]),
        '#title_display' => 'before',
        '#default_value' => ['icon' => $icon, 'style' => $style ?: 'solid'],
      ];
    }
    return [
      '#type' => 'textfield',
      '#title' => $this->t('Tile @n icon (Font Awesome name, optional)', ['@n' => $n]),
      '#title_display' => 'before',
      '#default_value' => $icon,
      '#maxlength' => 60,
      '#size' => 16,
    ];
  }

  /**
   * Submit for "Add another tile": one more empty row, keeps what was typed.
   */
  public static function addTileSubmit(array &$form, FormStateInterface $form_state): void {
    $complete = static::complete($form_state);
    $complete->set(self::ROWS_KEY, (int) ($complete->get(self::ROWS_KEY) ?? 1) + 1);
    $complete->setRebuild();
  }

  /**
   * AJAX: the refreshed tile table.
   */
  public static function tilesAjax(array &$form, FormStateInterface $form_state): array {
    $parents = $form_state->getTriggeringElement()['#array_parents'];
    array_pop($parents);
    return NestedArray::getValue($form, $parents);
  }

  /**
   * The trim palette picker (or a select when meck_colors' picker is missing).
   */
  protected function picker(string $value): array {
    $refs = QuickLinksColors::refs();
    $title = $this->t('Trim color (left edge and arrow)');
    $help = $this->t('MeckNC Colors only. The tile is always warm gray #EFEEED and the arrow always matches the trim. Only colors with at least 3:1 contrast against the tile are offered; a failing color cannot be saved.');
    if ($this->elementInfo->getInfo('meck_color_picker')) {
      return [
        '#type' => 'meck_color_picker',
        '#title' => $title,
        '#description' => $help,
        '#default_value' => $value,
        '#refs' => $refs,
        '#shades' => FALSE,
        '#empty_option' => FALSE,
        '#attributes' => ['class' => ['meck-component-color']],
      ];
    }
    $options = [];
    foreach ($refs as $ref) {
      $options[$ref] = QuickLinksColors::label($ref) . ' (' . strtoupper((string) QuickLinksColors::hex($ref)) . ')';
    }
    return [
      '#type' => 'select',
      '#title' => $title,
      '#description' => $help,
      '#options' => $options,
      '#default_value' => $value,
    ];
  }

  /**
   * Flattens the grouped form values into block data.
   */
  protected function submitted(FormStateInterface $form_state): array {
    $v = $form_state->getValues();
    $rows = (array) ($v['tiles']['wrap']['list'] ?? []);
    uasort($rows, static fn($a, $b): int => ((int) ($a['weight'] ?? 0)) <=> ((int) ($b['weight'] ?? 0)));
    $tiles = [];
    foreach ($rows as $row) {
      if (!is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $tiles[] = $row;
    }
    return QuickLinksData::normalize([
      'heading' => $v['text']['heading'] ?? '',
      'heading_level' => $v['text']['heading_level'] ?? '2',
      'heading_display' => $v['text']['heading_display'] ?? '',
      'intro' => $v['text']['intro'] ?? '',
      'columns' => $v['look']['columns'] ?? 'auto',
      'trim_color' => $v['look']['trim_color'] ?? '',
      'tiles' => $tiles,
      'browse_enabled' => !empty($v['browse']['browse_enabled']),
      'browse_label' => $v['browse']['fields']['browse_label'] ?? '',
      'browse_link' => $v['browse']['fields']['browse_link'] ?? '',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    foreach ((array) $form_state->getValue(['tiles', 'wrap', 'list']) as $i => $row) {
      if (!is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $clean = QuickLinksData::cleanTiles([$row]);
      if ($clean === []) {
        continue;
      }
      foreach (QuickLinksData::tileErrors($clean[0], (int) $i + 1) as $field => $message) {
        $form_state->setError($form['tiles']['wrap']['list'][$i][$field], $message);
      }
    }
    $data = $this->submitted($form_state);
    $error = QuickLinksColors::error($data['trim_color']);
    if ($error) {
      $form_state->setError($form['look']['trim_color'], $error);
    }
    foreach (QuickLinksData::browseErrors($data) as $field => $message) {
      $form_state->setError($form['browse']['fields'][$field], $message);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = $this->submitted($form_state);
    $this->configuration['width'] = BlockWidth::width($form_state->getValue(['look', 'width']));
    $this->configuration['place'] = BlockWidth::place($form_state->getValue(['look', 'place']), $this->configuration['width']);
    static::complete($form_state)->set(self::ROWS_KEY, NULL);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $data = $this->data();
    return BlockWidth::wrap(QuickLinksRenderer::build($data, 'block:' . ($this->configuration['label'] ?? '') . ':' . hash('sha256', serialize($data))), $this->configuration['width'] ?? 'full', $this->configuration['place'] ?? NULL);
  }

}
