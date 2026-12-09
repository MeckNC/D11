<?php

declare(strict_types=1);

namespace Drupal\meck_cta\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_cta\CtaColors;
use Drupal\meck_cta\CtaData;
use Drupal\meck_cta\CtaRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * CTA cards: 1, 2 or 3 columns of call-to-action cards.
 *
 * Each card is one link: a click anywhere on the card goes to its URL.
 * Colors are MeckNC Colors swatches (background, trim, button); text colors
 * are set automatically so contrast always passes.
 */
#[Block(
  id: 'meck_cta',
  admin_label: new TranslatableMarkup('CTA cards'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class CtaBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
      'data' => CtaData::defaults(),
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
    return CtaData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_cta/builder';
    $form['#attributes']['class'][] = 'mcta-builder';
    HowtoVideo::addToForm($form, 'meck_cta', $this->t('CTA cards'));

    $form['layout'] = [
      '#type' => 'details',
      '#title' => $this->t('Layout'),
      '#open' => TRUE,
    ];
    $form['layout']['columns'] = [
      '#type' => 'radios',
      '#title' => $this->t('Cards per row'),
      '#options' => [
        '1' => $this->t('1 column'),
        '2' => $this->t('2 columns'),
        '3' => $this->t('3 columns'),
      ],
      '#default_value' => $d['columns'],
      '#description' => $this->t('The cards fill the width of the section or region you put them in. In a narrow region or on a phone they stack into one column (three columns become two, then one).'),
    ];
    $form['layout']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Card heading level'),
      '#options' => Heading::levelOptions(2),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('H2 when the cards sit right under the page title or a section with no heading. Use H3 when they sit under an H2 section heading.'),
    ];
    $form['layout']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Card heading style'),
      '#options' => CtaData::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];

    $form['cards_help'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Up to @max cards. Each card needs a heading, button text and a link; the whole card goes to the link. Clear every field of a card to remove it. Colors are MeckNC Colors only; text is set to white or County black automatically so it is always readable, and colors that cannot carry readable text are not offered.', ['@max' => CtaData::MAX_CARDS]),
    ];
    $form['cards'] = ['#type' => 'container', '#tree' => TRUE];
    $rows = $d['cards'];
    while (count($rows) < CtaData::MAX_CARDS) {
      $rows[] = CtaData::emptyCard();
    }
    foreach ($rows as $i => $card) {
      $n = $i + 1;
      $filled = !CtaData::isEmpty($card);
      $form['cards'][$i] = [
        '#type' => 'details',
        '#title' => $filled ? $this->t('Card @n: @h', ['@n' => $n, '@h' => $card['heading']]) : $this->t('Card @n (empty)', ['@n' => $n]),
        '#open' => $filled || ($i === 0 && $d['cards'] === []),
        '#attributes' => ['class' => ['mcta-card-form'], 'data-mcta-card' => (string) $n],
      ];
      $c = &$form['cards'][$i];
      $c['heading'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Heading'),
        '#default_value' => $card['heading'],
        '#maxlength' => CtaData::MAX_LENGTH['heading'],
      ];
      $c['text'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Short text (optional)'),
        '#default_value' => $card['text'],
        '#rows' => 3,
        '#maxlength' => CtaData::MAX_LENGTH['text'],
        '#description' => $this->t('One or two sentences, up to @max characters.', ['@max' => CtaData::MAX_LENGTH['text']]),
      ];
      $c['button_text'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Button text'),
        '#default_value' => $card['button_text'],
        '#maxlength' => CtaData::MAX_LENGTH['button_text'],
        '#description' => $this->t('Say where it goes, for example "Learn about LIEAP" (not "Click here"). Screen readers hear the heading and this text as one link.'),
      ];
      $c['link'] = LinkField::element([
        '#title' => $this->t('Card link (the whole card goes here)'),
      ], $card['link']);
      $c['icon'] = $this->iconField($n, $card);
      $c['colors'] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Card @n colors', ['@n' => $n]),
        '#attributes' => ['class' => ['mcta-colors']],
      ];
      $c['colors']['bg_color'] = $this->picker($this->t('Background'), $card['bg_color'], 'bg_color');
      $c['colors']['trim_color'] = $this->picker($this->t('Trim (left edge bar)'), $card['trim_color'], 'trim_color');
      $c['colors']['button_color'] = $this->picker($this->t('Button'), $card['button_color'], 'button_color');
      $c['weight'] = [
        '#type' => 'select',
        '#title' => $this->t('Position'),
        '#options' => array_combine(range(1, CtaData::MAX_CARDS), range(1, CtaData::MAX_CARDS)),
        '#default_value' => $n,
        '#description' => $this->t('Cards show in this order (left to right, then down).'),
      ];
      unset($c);
    }
    return $form;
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
        '#title' => $this->t('Card @n icon (optional)', ['@n' => $n]),
        '#default_value' => ['icon' => $card['icon'], 'style' => $card['icon_style']],
        '#description' => $this->t('Pick an icon, or "No icon". Only the icons allowed on www are shown. The icon is decorative; screen readers skip it.'),
      ];
    }
    return [
      '#type' => 'textfield',
      '#title' => $this->t('Card @n icon (optional)', ['@n' => $n]),
      '#default_value' => $card['icon'],
      '#maxlength' => CtaData::MAX_LENGTH['icon'],
      '#size' => 24,
    ];
  }

  /**
   * A palette swatch picker (or a select when meck_colors' picker is missing).
   */
  protected function picker(TranslatableMarkup $title, string $value, string $field): array {
    $refs = CtaColors::refs($field);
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
      $options[$ref] = CtaColors::label($ref) . ' (' . strtoupper((string) CtaColors::hex($ref)) . ')';
    }
    return ['#type' => 'select', '#title' => $title, '#options' => $options, '#default_value' => $value];
  }

  /**
   * The submitted cards, in position order, each with its form index.
   *
   * @return array<int, array>
   *   Form index => normalized card (empty cards dropped).
   */
  protected function submittedCards(FormStateInterface $form_state): array {
    $rows = [];
    foreach ((array) $form_state->getValue('cards') as $i => $row) {
      if (!is_array($row)) {
        continue;
      }
      $card = CtaData::normalizeCard([
        'heading' => $row['heading'] ?? '',
        'text' => $row['text'] ?? '',
        'button_text' => $row['button_text'] ?? '',
        'link' => $row['link'] ?? '',
        'icon' => is_array($row['icon'] ?? NULL) ? ($row['icon']['icon'] ?? '') : ($row['icon'] ?? ''),
        'icon_style' => is_array($row['icon'] ?? NULL) ? ($row['icon']['style'] ?? 'solid') : ($row['icon_style'] ?? 'solid'),
        'bg_color' => $row['colors']['bg_color'] ?? '',
        'trim_color' => $row['colors']['trim_color'] ?? '',
        'button_color' => $row['colors']['button_color'] ?? '',
      ]);
      if (CtaData::isEmpty($card)) {
        continue;
      }
      $rows[(int) $i] = ['card' => $card, 'weight' => (int) ($row['weight'] ?? ((int) $i + 1))];
    }
    uksort($rows, static fn(int $a, int $b): int => [$rows[$a]['weight'], $a] <=> [$rows[$b]['weight'], $b]);
    return array_map(static fn(array $r): array => $r['card'], $rows);
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $cards = $this->submittedCards($form_state);
    if ($cards === []) {
      $form_state->setError($form['cards'][0]['heading'], $this->t('Add at least one card: a heading, button text and a link.'));
      return;
    }
    foreach ($cards as $i => $card) {
      foreach (CtaData::cardErrors($card, $i + 1) as $field => $message) {
        $element = in_array($field, CtaColors::FIELDS, TRUE) ? $form['cards'][$i]['colors'][$field] : $form['cards'][$i][$field];
        $form_state->setError($element, $message);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = CtaData::normalize([
      'columns' => $form_state->getValue(['layout', 'columns']),
      'heading_level' => $form_state->getValue(['layout', 'heading_level']),
      'heading_display' => $form_state->getValue(['layout', 'heading_display']),
      'cards' => array_values($this->submittedCards($form_state)),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $data = $this->data();
    return CtaRenderer::build($data, 'block:' . ($this->configuration['label'] ?? '') . ':' . hash('sha256', serialize($data)));
  }

}
