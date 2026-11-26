<?php

declare(strict_types=1);

namespace Drupal\meck_buttons\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_component_base\LinkField;

/**
 * Meck Button: one or two approved Meck Buttons with their own text and link.
 *
 * Editors pick a button from the approved styles (Solid or White, in the
 * Meck Buttons tones), so every button stays on brand; the colors come from
 * Appearance > Meck Buttons. Links use the shared page autocomplete; outside
 * links open in a new tab and say so to screen readers.
 */
#[Block(
  id: 'meck_button_block',
  admin_label: new TranslatableMarkup('Meck Button'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class MeckButtonBlock extends BlockBase {

  /**
   * How many buttons one block can hold.
   */
  public const BUTTONS = 2;

  /**
   * Alignments: start (left) or center.
   */
  public const ALIGN = ['left' => 'Left', 'center' => 'Center'];

  /**
   * The style a new button starts with ("style:tone").
   */
  public const DEFAULT_CHOICE = 'solid:orange';

  /**
   * An empty button.
   */
  public static function emptyButton(): array {
    return ['text' => '', 'link' => '', 'style' => 'solid', 'tone' => 'orange'];
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'buttons' => array_fill(0, self::BUTTONS, self::emptyButton()),
      'align' => 'left',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * The saved buttons replace the defaults (a deep merge would append them).
   */
  public function setConfiguration(array $configuration) {
    parent::setConfiguration($configuration);
    if (isset($configuration['buttons']) && is_array($configuration['buttons'])) {
      $this->configuration['buttons'] = array_values($configuration['buttons']);
    }
  }

  /**
   * Saved settings with every unknown value replaced by its default.
   */
  public static function normalize(array $c): array {
    $buttons = [];
    foreach (array_slice(array_values((array) ($c['buttons'] ?? [])), 0, self::BUTTONS) as $b) {
      $b = (array) $b + self::emptyButton();
      $buttons[] = [
        'text' => trim((string) $b['text']),
        'link' => trim((string) $b['link']),
        'style' => in_array($b['style'], ['solid', 'white'], TRUE) ? $b['style'] : 'solid',
        'tone' => isset(ButtonStyles::TONES[$b['tone']]) ? $b['tone'] : 'orange',
      ];
    }
    while (count($buttons) < self::BUTTONS) {
      $buttons[] = self::emptyButton();
    }
    return [
      'buttons' => $buttons,
      'align' => isset(self::ALIGN[$c['align'] ?? '']) ? $c['align'] : 'left',
    ];
  }

  /**
   * The approved button choices: "style:tone" => a preview of the button.
   */
  public static function choices(): array {
    $choices = [];
    foreach (['solid' => 'Solid', 'white' => 'White'] as $style => $style_label) {
      foreach (ButtonStyles::TONES as $tone => $tone_label) {
        $name = new TranslatableMarkup('@style @tone', ['@style' => $style_label, '@tone' => $tone_label]);
        $choices["$style:$tone"] = '<span class="meck-button meck-button--' . $style . ' meck-button--' . $tone . ' meck-button-choice" aria-hidden="true">' . Html::escape((string) $tone_label) . '</span><span class="visually-hidden">' . Html::escape((string) $name) . '</span>';
      }
    }
    return $choices;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $c = static::normalize($this->configuration);
    $form['#attached']['library'][] = 'meck_buttons/buttons';
    $form['#attached']['library'][] = 'meck_buttons/button-block-form';
    $form['buttons'] = ['#type' => 'container', '#tree' => TRUE];
    foreach ($c['buttons'] as $i => $b) {
      $form['buttons'][$i] = [
        '#type' => 'details',
        '#title' => $i === 0 ? $this->t('Button') : $this->t('Second button (optional)'),
        '#open' => $i === 0 || $b['text'] !== '',
      ];
      $form['buttons'][$i]['text'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Button text'),
        '#description' => $this->t('Short and specific, for example Apply for a permit.'),
        '#default_value' => $b['text'],
        '#maxlength' => 60,
      ];
      $form['buttons'][$i]['link'] = LinkField::element(['#title' => $this->t('Link')], $b['link']);
      $form['buttons'][$i]['choice'] = [
        '#type' => 'radios',
        '#title' => $this->t('Button style'),
        '#options' => static::choices(),
        '#default_value' => $b['style'] . ':' . $b['tone'],
        '#description' => $this->t('Approved Meck Buttons only. Their colors are set on Appearance > Meck Buttons.'),
        '#attributes' => ['class' => ['meck-button-choices']],
      ];
    }
    $form['align'] = [
      '#type' => 'radios',
      '#title' => $this->t('Alignment'),
      '#options' => ['left' => $this->t('Left'), 'center' => $this->t('Center')],
      '#default_value' => $c['align'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    foreach ((array) $form_state->getValue('buttons') as $i => $b) {
      $text = trim((string) ($b['text'] ?? ''));
      $link = trim((string) ($b['link'] ?? ''));
      if ($i === 0 && $text === '' && $link === '') {
        $form_state->setErrorByName("buttons][0][text", $this->t('Enter the button text.'));
        continue;
      }
      $missing = LinkField::pairMissing($text, $link);
      if ($missing === 'text') {
        $form_state->setErrorByName("buttons][$i][text", $this->t('Enter the button text.'));
      }
      elseif ($missing === 'link') {
        $form_state->setErrorByName("buttons][$i][link", $this->t('Choose a page or enter a link for this button.'));
      }
      elseif ($link !== '' && LinkField::safe($link) === NULL) {
        $form_state->setErrorByName("buttons][$i][link", $this->t('Use a page on this site, a path that starts with /, or an https:// address.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $buttons = [];
    foreach ((array) $form_state->getValue('buttons') as $b) {
      [$style, $tone] = array_pad(explode(':', (string) ($b['choice'] ?? self::DEFAULT_CHOICE), 2), 2, '');
      $buttons[] = [
        'text' => trim((string) ($b['text'] ?? '')),
        'link' => trim((string) ($b['link'] ?? '')),
        'style' => $style,
        'tone' => $tone,
      ];
    }
    $c = static::normalize(['buttons' => $buttons, 'align' => $form_state->getValue('align')]);
    $this->configuration['buttons'] = $c['buttons'];
    $this->configuration['align'] = $c['align'];
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = static::normalize($this->configuration);
    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-button-block', 'meck-button-block--' . $c['align']]],
      '#attached' => ['library' => ['meck_buttons/buttons']],
      '#cache' => ['tags' => [ButtonStyles::CACHE_TAG]],
    ];
    foreach ($c['buttons'] as $i => $b) {
      $safe = $b['link'] !== '' ? LinkField::safe($b['link']) : NULL;
      if ($b['text'] === '' || $safe === NULL) {
        continue;
      }
      $extra = LinkField::attributes($safe);
      $attributes = $extra['attributes'];
      if ($extra['suffix'] !== '') {
        // Starts with the visible text, so voice control still matches it.
        $attributes['aria-label'] = $b['text'] . ' ' . $extra['suffix'];
      }
      $build['button_' . $i] = [
        '#type' => 'meck_button',
        '#label' => $b['text'],
        '#url' => static::url($safe),
        '#style' => $b['style'],
        '#tone' => $b['tone'],
        '#attributes' => $attributes,
      ];
    }
    return isset($build['button_0']) || isset($build['button_1']) ? $build : ['#cache' => $build['#cache']];
  }

  /**
   * A Url for a safe link string.
   */
  protected static function url(string $link): Url {
    if (preg_match('~^(https?:|mailto:|tel:)~i', $link)) {
      return Url::fromUri($link);
    }
    return Url::fromUserInput($link);
  }

}
