<?php

declare(strict_types=1);

namespace Drupal\meck_icon_card\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_icon_card\IconCardColors;
use Drupal\meck_icon_card\IconCardData;
use Drupal\meck_icon_card\IconCardRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Icon card: Popular Services cards for Layout Builder or Block layout.
 */
#[Block(
  id: 'meck_icon_card',
  admin_label: new TranslatableMarkup('Icon card (Popular Services)'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class IconCardBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
      'data' => IconCardData::defaults(),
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
    return IconCardData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_icon_card/builder';
    $form['#attributes']['class'][] = 'mic-builder';
    HowtoVideo::addToForm($form, 'meck_icon_card', $this->t('Icon card'));

    $form['text'] = [
      '#type' => 'details',
      '#title' => $this->t('Heading and intro'),
      '#open' => TRUE,
    ];
    $form['text']['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading (optional)'),
      '#default_value' => $d['heading'],
      '#maxlength' => 120,
      '#description' => $this->t('For example "Popular Services". Leave empty for no heading.'),
    ];
    $form['text']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('Default H2.'),
    ];
    $form['text']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $card_options = Heading::displayOptions();
    unset($card_options[Heading::HIDDEN]);
    $form['text']['card_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Card title level'),
      '#options' => ['auto' => $this->t('Automatic (one below the heading level)')] + Heading::levelOptions(2),
      '#default_value' => $d['card_level'],
    ];
    $form['text']['card_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Card title style'),
      '#options' => $card_options,
      '#default_value' => $d['card_display'],
      '#description' => $this->t('How big the card titles look. It does not change the heading level.'),
    ];
    $form['text']['intro'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Intro line (optional)'),
      '#default_value' => $d['intro'],
      '#rows' => 2,
      '#maxlength' => 300,
    ];
    // 1.3.0 (Mike, Dec. 7, 2026): the "view all" link is its own option.
    $form['all'] = [
      '#type' => 'details',
      '#title' => $this->t('"View all" link'),
      '#open' => TRUE,
    ];
    $form['all']['show_all'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show a "view all" link'),
      '#default_value' => $d['show_all'],
      '#description' => $this->t('Shown at the top right, next to the heading, styled like the "Read more news" link on the News and Events tabs.'),
    ];
    $visible = ['visible' => [':input[name="settings[all][show_all]"]' => ['checked' => TRUE]]];
    $form['all']['all_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Link text'),
      '#default_value' => $d['all_text'],
      '#maxlength' => 60,
      '#description' => $this->t('For example "All services and departments".'),
      '#states' => $visible,
    ];
    $form['all']['all_link'] = LinkField::element([
      '#title' => $this->t('Link'),
      '#description' => $this->t('Leave empty for no link. @help', ['@help' => LinkField::HELP]),
      '#states' => $visible,
    ], $d['all_link']);

    $form['layout'] = [
      '#type' => 'details',
      '#title' => $this->t('Columns'),
      '#open' => TRUE,
    ];
    $form['layout']['columns'] = [
      '#type' => 'select',
      '#title' => $this->t('Columns'),
      '#options' => [
        'auto' => $this->t('Auto (fits the section width)'),
        '1' => $this->t('1 column'),
        '2' => $this->t('2 columns'),
        '3' => $this->t('3 columns'),
        '4' => $this->t('4 columns'),
        '5' => $this->t('5 columns'),
        '6' => $this->t('6 columns'),
      ],
      '#default_value' => $d['columns'],
      '#description' => $this->t('The cards fill the section or region they are placed in. A fixed number is the most per row: a narrow region gets fewer so cards are never squeezed. Phones always show 1 column.'),
    ];

    $this->cardsForm($form, $d);
    $this->alsoForm($form, $d);
    return $form;
  }

  /**
   * The cards table.
   */
  protected function cardsForm(array &$form, array $d): void {
    $form['cards'] = [
      '#type' => 'details',
      '#title' => $this->t('Cards'),
      '#open' => TRUE,
      'note' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Each card: a Font Awesome icon, a title, a short description and the page it goes to; the whole card is the link. Icon: pick one of the icons allowed on www. Color: a MeckNC Colors color for the icon circle, top trim and arrow; only colors that pass contrast on the white card are offered. Clear a row or tick Remove to take a card off; drag or use the weights to reorder. Up to @max cards; save and reopen for more empty rows.', [
          '@max' => IconCardData::MAX_CARDS,
        ]),
        '#attributes' => ['class' => ['mic-note']],
      ],
    ];
    $form['cards']['cards'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Card'),
        $this->t('Color'),
        $this->t('Remove'),
        $this->t('Order'),
      ],
      '#tabledrag' => [[
        'action' => 'order',
        'relationship' => 'sibling',
        'group' => 'mic-card-weight',
      ],
      ],
      '#attributes' => ['class' => ['mic-cards']],
    ];
    $count = min(IconCardData::MAX_CARDS, max(8, count($d['cards']) + 2));
    for ($i = 0; $i < $count; $i++) {
      $card = $d['cards'][$i] ?? [
        'icon' => '',
        'icon_style' => 'solid',
        'title' => '',
        'description' => '',
        'link' => '',
        'color' => IconCardColors::defaultFor($i),
      ];
      $n = $i + 1;
      $row = &$form['cards']['cards'][$i];
      $row['#attributes']['class'][] = 'draggable';
      $row['#weight'] = $i;
      $row['card'] = ['#type' => 'container'];
      $row['card']['title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Card @n title', ['@n' => $n]),
        '#default_value' => $card['title'],
        '#maxlength' => 255,
        '#size' => 30,
        '#attributes' => ['class' => ['mic-card-row-title']],
      ];
      $row['card']['description'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Card @n description', ['@n' => $n]),
        '#default_value' => $card['description'],
        '#maxlength' => 200,
        '#size' => 30,
      ];
      $row['card']['link'] = LinkField::element([
        '#title' => $this->t('Card @n link', ['@n' => $n]),
        '#size' => 30,
        '#description' => '',
      ], $card['link']);
      $row['card']['icon'] = $this->iconField($n, $card);
      $row['color'] = $this->picker($this->t('Card @n color', ['@n' => $n]), $card['color']);
      $row['remove'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Remove card @n', ['@n' => $n]),
        '#title_display' => 'invisible',
      ];
      $row['weight'] = [
        '#type' => 'weight',
        '#title' => $this->t('Order of card @n', ['@n' => $n]),
        '#title_display' => 'invisible',
        '#default_value' => $i,
        '#delta' => IconCardData::MAX_CARDS,
        '#attributes' => ['class' => ['mic-card-weight']],
      ];
      unset($row);
    }
  }

  /**
   * The optional "Also popular" links.
   */
  protected function alsoForm(array &$form, array $d): void {
    $form['also'] = [
      '#type' => 'details',
      '#title' => $this->t('Also popular (optional)'),
      '#open' => $d['also_links'] !== [],
    ];
    $form['also']['also_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#default_value' => $d['also_label'],
      '#maxlength' => 80,
      '#description' => $this->t('Default: "Also popular:". The row shows only when it has at least one link.'),
    ];
    $form['also']['links'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Link text'),
        $this->t('Link'),
        $this->t('Remove'),
        $this->t('Order'),
      ],
      '#tabledrag' => [[
        'action' => 'order',
        'relationship' => 'sibling',
        'group' => 'mic-also-weight',
      ],
      ],
      '#attributes' => ['class' => ['mic-also']],
    ];
    $count = min(IconCardData::MAX_ALSO, max(5, count($d['also_links']) + 2));
    for ($i = 0; $i < $count; $i++) {
      $link = $d['also_links'][$i] ?? ['text' => '', 'link' => ''];
      $n = $i + 1;
      $row = &$form['also']['links'][$i];
      $row['#attributes']['class'][] = 'draggable';
      $row['#weight'] = $i;
      $row['text'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Also popular link @n text', ['@n' => $n]),
        '#title_display' => 'invisible',
        '#default_value' => $link['text'],
        '#maxlength' => 80,
        '#size' => 22,
      ];
      $row['link'] = LinkField::element([
        '#title' => $this->t('Also popular link @n', ['@n' => $n]),
        '#title_display' => 'invisible',
        '#size' => 24,
        '#description' => '',
      ], $link['link']);
      $row['remove'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Remove link @n', ['@n' => $n]),
        '#title_display' => 'invisible',
      ];
      $row['weight'] = [
        '#type' => 'weight',
        '#title' => $this->t('Order of link @n', ['@n' => $n]),
        '#title_display' => 'invisible',
        '#default_value' => $i,
        '#delta' => IconCardData::MAX_ALSO,
        '#attributes' => ['class' => ['mic-also-weight']],
      ];
      unset($row);
    }
  }

  /**
   * A card color picker (or a select when meck_colors' picker is missing).
   *
   * Only palette colors that reach 4.5:1 on the white card are offered.
   */
  protected function picker(TranslatableMarkup $title, string $value): array {
    $refs = IconCardColors::refs();
    if ($this->elementInfo->getInfo('meck_color_picker')) {
      return [
        '#type' => 'meck_color_picker',
        '#title' => $title,
        '#default_value' => $value,
        '#refs' => $refs,
        '#shades' => FALSE,
        '#empty_option' => FALSE,
        '#attributes' => ['class' => ['meck-component-color']],
      ];
    }
    $options = [];
    foreach ($refs as $ref) {
      $options[$ref] = IconCardColors::label($ref) . ' (' . strtoupper((string) IconCardColors::hex($ref)) . ')';
    }
    return ['#type' => 'select', '#title' => $title, '#options' => $options, '#default_value' => $value];
  }

  /**
   * The visual icon picker (meck_fontawesome).
   *
   * A name box is shown before the update that turns meck_fontawesome on
   * has run.
   */
  protected function iconField(int $n, array $card): array {
    if ($this->elementInfo->getInfo('meck_fa_icon_picker')) {
      return [
        '#type' => 'meck_fa_icon_picker',
        '#title' => $this->t('Card @n icon', ['@n' => $n]),
        '#default_value' => ['icon' => $card['icon'], 'style' => $card['icon_style']],
        '#empty_option' => FALSE,
      ];
    }
    return [
      '#type' => 'textfield',
      '#title' => $this->t('Card @n icon (Font Awesome name)', ['@n' => $n]),
      '#default_value' => $card['icon'],
      '#maxlength' => 60,
      '#size' => 20,
    ];
  }

  /**
   * Submitted card rows with their table index (removed rows skipped).
   *
   * @return array<int, array>
   *   Row index => raw card values (with weight).
   */
  protected function submittedCards(FormStateInterface $form_state): array {
    $out = [];
    foreach ((array) $form_state->getValue(['cards', 'cards']) as $i => $row) {
      if (!is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $card = (array) ($row['card'] ?? []);
      if (is_array($card['icon'] ?? NULL)) {
        $card['icon_style'] = (string) ($card['icon']['style'] ?? 'solid');
        $card['icon'] = (string) ($card['icon']['icon'] ?? '');
      }
      $out[$i] = $card + [
        'color' => (string) ($row['color'] ?? ''),
        'weight' => (int) ($row['weight'] ?? $i),
      ];
    }
    return $out;
  }

  /**
   * Submitted "Also popular" rows with their table index.
   */
  protected function submittedAlso(FormStateInterface $form_state): array {
    $out = [];
    foreach ((array) $form_state->getValue(['also', 'links']) as $i => $row) {
      if (!is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $out[$i] = [
        'text' => (string) ($row['text'] ?? ''),
        'link' => (string) ($row['link'] ?? ''),
        'weight' => (int) ($row['weight'] ?? $i),
      ];
    }
    return $out;
  }

  /**
   * Flattens the grouped form values into block data.
   */
  protected function submitted(FormStateInterface $form_state): array {
    $v = $form_state->getValues();
    return IconCardData::normalize([
      'heading' => $v['text']['heading'] ?? '',
      'heading_level' => $v['text']['heading_level'] ?? '2',
      'heading_display' => $v['text']['heading_display'] ?? '',
      'card_level' => $v['text']['card_level'] ?? 'auto',
      'card_display' => $v['text']['card_display'] ?? '',
      'intro' => $v['text']['intro'] ?? '',
      'show_all' => (bool) ($v['all']['show_all'] ?? TRUE),
      'all_text' => $v['all']['all_text'] ?? '',
      'all_link' => $v['all']['all_link'] ?? '',
      'columns' => $v['layout']['columns'] ?? 'auto',
      'cards' => array_values($this->submittedCards($form_state)),
      'also_label' => $v['also']['also_label'] ?? '',
      'also_links' => array_values($this->submittedAlso($form_state)),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $data = $this->submitted($form_state);
    foreach (IconCardData::allErrors($data) as $field => $message) {
      $form_state->setError($form['all'][$field], $message);
    }
    $rows = 0;
    foreach ($this->submittedCards($form_state) as $i => $raw) {
      $clean = IconCardData::cleanCards([$raw]);
      if ($clean === []) {
        continue;
      }
      $rows++;
      // The color the editor picked, unchanged (cleanCards fills an empty
      // one with the default).
      $clean[0]['color'] = trim((string) $raw['color']);
      foreach (IconCardData::cardErrors($clean[0], $i + 1) as $field => $message) {
        $target = $field === 'color' ? $form['cards']['cards'][$i]['color'] : $form['cards']['cards'][$i]['card'][$field];
        $form_state->setError($target, $message);
      }
    }
    if ($rows > IconCardData::MAX_CARDS) {
      $form_state->setError($form['cards']['cards'], $this->t('At most @max cards.', ['@max' => IconCardData::MAX_CARDS]));
    }
    foreach ($this->submittedAlso($form_state) as $i => $raw) {
      $clean = IconCardData::cleanAlso([$raw]);
      if ($clean === []) {
        continue;
      }
      foreach (IconCardData::alsoErrors($clean[0], $i + 1) as $field => $message) {
        $form_state->setError($form['also']['links'][$i][$field], $message);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = $this->submitted($form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $data = $this->data();
    return IconCardRenderer::build($data, 'block:' . ($this->configuration['label'] ?? '') . ':' . hash('sha256', serialize($data)));
  }

}
