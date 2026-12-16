<?php

declare(strict_types=1);

namespace Drupal\meck_banner_cta\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_banner_cta\BannerCtaData;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_buttons\Plugin\Block\MeckButtonBlock;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;

/**
 * Banner CTA: a heading, an optional subheading and one Meck Button.
 */
#[Block(
  id: 'meck_banner_cta',
  admin_label: new TranslatableMarkup('Banner CTA'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class BannerCtaBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return ['label_display' => '0', 'data' => BannerCtaData::defaults()] + parent::defaultConfiguration();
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
    return BannerCtaData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_buttons/button-block-form';

    $form['text'] = [
      '#type' => 'details',
      '#title' => $this->t('Text'),
      '#open' => TRUE,
      '#description' => $this->t('For a banner from edge to edge, put this block in a Meck full width section with inner spacing None.'),
    ];
    $form['text']['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $d['heading'],
      '#maxlength' => BannerCtaData::MAX_LENGTH['heading'],
    ];
    $form['text']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('The heading in the page outline. Most banners are H2.'),
    ];
    $form['text']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => BannerCtaData::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['text']['subheading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Subheading (optional)'),
      '#default_value' => $d['subheading'],
      '#maxlength' => BannerCtaData::MAX_LENGTH['subheading'],
      '#description' => $this->t('One short line, not a paragraph.'),
    ];

    $form['button'] = [
      '#type' => 'details',
      '#title' => $this->t('Button'),
      '#open' => TRUE,
    ];
    $form['button']['button_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button text'),
      '#default_value' => $d['button_text'],
      '#maxlength' => BannerCtaData::MAX_LENGTH['button_text'],
      '#description' => $this->t('Say what happens, for example Check my registration.'),
    ];
    $form['button']['link'] = LinkField::element(['#title' => $this->t('Button link')], $d['link']);
    $form['button']['choice'] = [
      '#type' => 'radios',
      '#title' => $this->t('Button color'),
      '#options' => MeckButtonBlock::choices(),
      '#default_value' => $d['button_style'] . ':' . $d['button_tone'],
      '#attributes' => ['class' => ['meck-button-choices']],
    ];

    $form['colors'] = [
      '#type' => 'details',
      '#title' => $this->t('Colors'),
      '#open' => TRUE,
    ];
    $form['colors']['bg_color'] = $this->picker($this->t('Background color'), $d['bg_color']);
    $automatic = $this->t('Automatic');
    $help = $this->t('Automatic always reads well: blue on light backgrounds, otherwise white or black.');
    $form['colors']['heading_color'] = $this->picker($this->t('Heading color'), $d['heading_color'], $automatic, $help);
    $form['colors']['subheading_color'] = $this->picker($this->t('Subheading color'), $d['subheading_color'], $automatic, $help);
    return $form;
  }

  /**
   * A Meck color picker, or the saved value when the picker is unavailable.
   *
   * Shades are on: the design's light blue and dark blue are palette shades.
   */
  protected function picker(TranslatableMarkup $title, string $value, TranslatableMarkup|false $empty = FALSE, ?TranslatableMarkup $help = NULL): array {
    if (!\Drupal::service('element_info')->hasDefinition('meck_color_picker')) {
      return ['#type' => 'value', '#value' => $value];
    }
    return [
      '#type' => 'meck_color_picker',
      '#title' => $title,
      '#description' => $help,
      '#groups' => array_keys(\Drupal::service('meck_colors.palette')->groups()),
      '#shades' => TRUE,
      '#empty_option' => $empty,
      '#default_value' => $value,
    ];
  }

  /**
   * The submitted settings, normalized.
   */
  protected function submitted(FormStateInterface $form_state): array {
    $button = (array) $form_state->getValue('button');
    [$style, $tone] = array_pad(explode(':', (string) ($button['choice'] ?? ''), 2), 2, '');
    return BannerCtaData::normalize([
      'button_style' => $style,
      'button_tone' => $tone,
    ] + (array) $form_state->getValue('text') + $button + (array) $form_state->getValue('colors'));
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    foreach (BannerCtaData::errors($this->submitted($form_state)) as $field => $message) {
      foreach (['text', 'button', 'colors'] as $group) {
        if (isset($form[$group][$field])) {
          $form_state->setErrorByName($group . '][' . $field, $message);
        }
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
    $d = $this->data();
    $cache = ['tags' => [...Palette::TAGS, ButtonStyles::CACHE_TAG]];
    $link = LinkField::safe($d['link']);
    if ($d['heading'] === '' || $d['button_text'] === '' || $link === NULL) {
      return ['#cache' => $cache];
    }
    $extra = LinkField::attributes($link);
    $attributes = $extra['attributes'] + ['class' => ['mbcta__button']];
    if ($extra['suffix'] !== '') {
      // Starts with the visible text, so voice control still matches it.
      $attributes['aria-label'] = $d['button_text'] . ' ' . $extra['suffix'];
    }
    return [
      '#type' => 'component',
      '#component' => 'meck_banner_cta:banner-cta',
      '#props' => [
        'heading' => $d['heading'],
        'heading_tag' => 'h' . $d['heading_level'],
        'heading_class' => 'meckco-heading-' . ($d['heading_display'] ?: $d['heading_level']),
        'subheading' => $d['subheading'],
        'background' => BannerCtaData::css($d['bg_color']),
        'heading_color' => BannerCtaData::css(BannerCtaData::textColor($d, 'heading_color')),
        'subheading_color' => BannerCtaData::css(BannerCtaData::textColor($d, 'subheading_color')),
      ],
      '#slots' => [
        'button' => [
          '#type' => 'meck_button',
          '#label' => $d['button_text'],
          '#url' => LinkField::toUrl($link),
          '#style' => $d['button_style'],
          '#tone' => $d['button_tone'],
          '#attributes' => $attributes,
        ],
      ],
      // The banner runs to the edge of its section: no phone side gutter.
      '#meck_full_bleed' => TRUE,
      '#attached' => ['library' => ['meck_component_base/heading']],
      '#cache' => $cache,
    ];
  }

}
