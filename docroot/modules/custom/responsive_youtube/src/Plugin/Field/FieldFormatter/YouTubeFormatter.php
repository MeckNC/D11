<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\responsive_youtube\DisplayForm;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_youtube\VideoData;
use Drupal\responsive_youtube\VideoRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;

/**
 * Shows a YouTube video field with the youtube-embed component.
 */
#[FieldFormatter(
  id: 'responsive_youtube',
  label: new TranslatableMarkup('Responsive YouTube player'),
  field_types: ['responsive_youtube'],
)]
class YouTubeFormatter extends FormatterBase {

  use HeadingSettingsTrait;

  /**
   * The renderer for videos.
   */
  protected VideoRenderer $videoRenderer;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->videoRenderer = $container->get('responsive_youtube.renderer');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return VideoData::displayDefaults() + [...Heading::defaults()] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $form = DisplayForm::elements($this->getSettings()) + parent::settingsForm($form, $form_state);
    $form['heading_settings'] = static::headingForm($this->getSettings(), [
      'label_fallback' => FALSE,
      'title_description' => $this->t('Optional heading shown once above the video(s).'),
      'open' => FALSE,
    ]);
    $form['heading_settings']['#element_validate'][] = [Heading::class, 'flattenGroupValues'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $s = VideoData::normalizeDisplay($this->getSettings());
    return [
      $s['facade'] ? $this->t('Click-to-load with a local poster') : $this->t('Player loads with the page'),
      $s['captions'] ? $this->t('Captions on by default') : $this->t('Captions off by default'),
      $s['cc_lang'] !== '' ? $this->t('Language: @lang', ['@lang' => $s['cc_lang']]) : $this->t('Language: chosen by YouTube'),
      $s['skip_link'] ? $this->t('Skip link: yes') : $this->t('Skip link: no'),
      static::headingSummary($this->getSettings()),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $entity = $items->getEntity();
    foreach ($items as $delta => $item) {
      $seed = implode(':', [
        $entity->getEntityTypeId(),
        (string) $entity->id(),
        $items->getFieldDefinition()->getName(),
        (string) $delta,
        $langcode,
      ]);
      $build = $this->videoRenderer->build((array) $item->getValue(), $this->getSettings(), $seed);
      if ($build) {
        $elements[$delta] = $build;
      }
    }
    return static::prependHeadingToItems($elements, $this->getSettings());
  }

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition) {
    return $field_definition->getType() === 'responsive_youtube';
  }

}
