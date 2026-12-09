<?php

declare(strict_types=1);

namespace Drupal\meck_services_hero\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_fontawesome\Icon;
use Drupal\meck_services_hero\HeroImage;

/**
 * Provides a services hero for Layout Builder.
 */
#[Block(
  id: 'meck_services_hero',
  admin_label: new TranslatableMarkup('Meck services hero'),
  category: new TranslatableMarkup('Meck'),
)]
final class ServicesHeroBlock extends BlockBase {

  private const BACKGROUND = 'county_2027/white';

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'label_display' => '0',
      'eyebrow' => '',
      'headline' => '',
      'heading_tag' => 'h2',
      // 1.1.0: how big the headline looks ('' = the hero's own size).
      'heading_display' => '',
      'lead' => '',
      'link_text' => '',
      'link_url' => '',
      'icon' => ['icon' => '', 'style' => 'solid'],
      'media_uuid' => '',
      'decorative' => FALSE,
      'alt' => '',
      'background' => self::BACKGROUND,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $config = $this->configuration;
    $form['eyebrow'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Eyebrow'),
      '#default_value' => $config['eyebrow'],
      '#maxlength' => 120,
    ];
    $form['headline'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Headline'),
      '#description' => $this->t('Use a new line where you want the headline to break.'),
      '#default_value' => $config['headline'],
      '#rows' => 3,
      '#required' => TRUE,
    ];
    $form['heading_tag'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#description' => $this->t('Pick the level that fits where the block sits on the page: one H1 per page; H2 for a main section; H3 inside an H2 section. H1 is used only when the page title is hidden (the first hero set to H1 replaces it); otherwise an H1 hero prints as H2.'),
      '#options' => self::levels(),
      '#default_value' => isset(self::levels()[$config['heading_tag']]) ? $config['heading_tag'] : 'h2',
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $config['heading_display'] ?? '',
    ];
    $form['lead'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Lead'),
      '#default_value' => $config['lead'],
      '#maxlength' => 255,
    ];
    $form['link_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Link text'),
      '#default_value' => $config['link_text'],
      '#maxlength' => 128,
      '#required' => TRUE,
    ];
    $form['link_url'] = LinkField::element([
      '#title' => $this->t('Link URL'),
      '#description' => $this->t('Start typing a page title and select it, enter a path such as /, or paste a full web address.'),
      '#required' => TRUE,
    ], $config['link_url']);
    $form['icon'] = [
      '#type' => 'meck_fa_icon_picker',
      '#title' => $this->t('Link icon'),
      '#empty_option' => $this->t('Use the circle arrow'),
      '#default_value' => $config['icon'],
    ];
    $bundles = HeroImage::bundles();
    $media = AltText::loadMedia($config['media_uuid']);
    $form['image'] = $bundles ? MediaPicker::damImage([
      '#type' => 'meck_media_picker',
      '#title' => $this->t('Image'),
      '#description' => MediaPicker::chooseHelp($bundles, TRUE),
      '#allowed_bundles' => $bundles,
      '#default_value' => $media?->id(),
      '#meck_media_picker' => TRUE,
    ]) : [
      '#type' => 'item',
      '#title' => $this->t('Image'),
      '#markup' => $this->t('Set up an image media type to choose an image.'),
    ];
    $form['decorative'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Decorative'),
      '#description' => $this->t('Select this if the image adds no information.'),
      '#default_value' => $config['decorative'],
    ];
    $form['alt'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Alternative text override'),
      '#description' => $this->t('Leave blank to use the media item’s alternative text. An informative image needs alternative text.'),
      '#default_value' => $config['alt'],
      '#maxlength' => 512,
    ];
    $form['background'] = [
      '#type' => 'meck_color_picker',
      '#title' => $this->t('Background color'),
      '#description' => $this->t('The palette sets the text and link color for the swatch you choose.'),
      '#default_value' => $config['background'],
      '#shades' => FALSE,
      '#required' => TRUE,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $media = AltText::loadMedia((string) $form_state->getValue(['image', 'target_id'], ''));
    if (!$media || !$media->access('view') || !in_array($media->bundle(), HeroImage::bundles(), TRUE)) {
      $form_state->setError($form['image'], $this->t('Choose an image from the Media Library.'));
    }
    elseif (!$form_state->getValue('decorative') && trim((string) $form_state->getValue('alt')) === '' && AltText::mediaAlt($media) === '') {
      $form_state->setError($form['alt'], $this->t('Enter alternative text or mark the image as decorative.'));
    }
    if (trim((string) $form_state->getValue('headline')) === '') {
      $form_state->setError($form['headline'], $this->t('Enter a headline.'));
    }
    if (trim((string) $form_state->getValue('link_text')) === '') {
      $form_state->setError($form['link_text'], $this->t('Enter link text.'));
    }
    if (!self::linkUrl((string) $form_state->getValue('link_url'))) {
      $form_state->setError($form['link_url'], $this->t('Enter a valid link URL.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    foreach (['eyebrow', 'headline', 'heading_tag', 'lead', 'link_text', 'link_url', 'alt', 'background'] as $key) {
      $this->configuration[$key] = trim((string) $form_state->getValue($key));
    }
    if (!isset(self::levels()[$this->configuration['heading_tag']])) {
      $this->configuration['heading_tag'] = 'h2';
    }
    $display = (string) $form_state->getValue('heading_display');
    $this->configuration['heading_display'] = isset(Heading::displayOptions()[$display]) ? $display : '';
    $this->configuration['icon'] = $form_state->getValue('icon');
    $this->configuration['decorative'] = (bool) $form_state->getValue('decorative');
    $media = AltText::loadMedia((string) $form_state->getValue(['image', 'target_id'], ''));
    $this->configuration['media_uuid'] = $media?->uuid() ?? '';
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $config = $this->configuration;
    $cache = (new BubbleableMetadata())->addCacheTags(Palette::TAGS);
    $palette = \Drupal::service('meck_colors.palette');
    $swatch = $palette->resolve($config['background']) ?? $palette->resolve(self::BACKGROUND);
    $style = $swatch ? '--meck-services-hero-bg: ' . $swatch['css'] . '; --meck-services-hero-fg: ' . $palette->aa($swatch['hex'])['text'] : '';
    $image = HeroImage::build(AltText::loadMedia($config['media_uuid']), $config['decorative'], $config['alt'], $cache);

    $link = self::linkUrl($config['link_url']);
    $url = $link?->toString(TRUE);
    if ($url) {
      $cache = $cache->merge($url);
    }
    $icon = $config['icon'];
    $tag = (string) ($config['heading_tag'] ?? 'h2');
    $tag = isset(self::levels()[$tag]) ? $tag : 'h2';
    $display = (string) ($config['heading_display'] ?? '');
    $display = isset(Heading::displayOptions()[$display]) ? $display : '';
    $build = [
      '#theme' => 'meck_services_hero',
      '#eyebrow' => $config['eyebrow'],
      '#headline' => $config['headline'],
      // 1.1.0: the saved level (it was always h2). A saved h1 prints as h2
      // here; LayoutHeading makes the first such hero the page's h1 when the
      // page title is hidden, so the page keeps exactly one h1.
      '#heading_tag' => $tag === 'h1' ? 'h2' : $tag,
      '#heading_display' => $display,
      '#lead' => $config['lead'],
      '#link_text' => $config['link_text'],
      '#link_url' => $url?->getGeneratedUrl() ?? '',
      '#icon' => empty($icon['icon']) ? [] : Icon::build($icon['icon'], $icon['style']),
      '#image' => $image,
      '#palette_style' => $style,
    ];
    $cache->applyTo($build);
    $build['#attached']['library'][] = 'meck_services_hero/hero';
    return $build;
  }

  /**
   * Heading level options: 'h1' => 'H1' ... 'h6' => 'H6' (1.1.0).
   */
  private static function levels(): array {
    $levels = [];
    foreach (Heading::levelOptions() as $n => $label) {
      $levels['h' . $n] = $label;
    }
    return $levels;
  }

  /**
   * Resolves the link using Drupal's base path and outbound processors.
   */
  private static function linkUrl(string $value): ?Url {
    $value = LinkField::safe($value);
    if ($value === NULL || preg_match('/[\x00-\x20\\\\]/', $value)) {
      return NULL;
    }
    return str_starts_with($value, '/') || str_starts_with($value, '#')
      ? Url::fromUserInput($value)
      : Url::fromUri($value);
  }

}
